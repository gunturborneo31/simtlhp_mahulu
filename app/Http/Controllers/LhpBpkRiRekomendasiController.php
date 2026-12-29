<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\LhpBpkRiSubObjekTemuan;
use App\Models\LhpBpkRiTemuanRekomendasi;
use App\Services\VersiData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rekomendasi, status tindak lanjut & rencana aksi per Temuan BPK RI.
 * Manual tidak mendokumentasikan form ini; isiannya mengikuti kolom laporan
 * Matrik Temuan (2.2), DRTLHP, Rekapitulasi & Matriks Rencana Aksi (PRD Open Question #2).
 */
class LhpBpkRiRekomendasiController extends Controller
{
    public function index(int $temuanId): View
    {
        $temuan = LhpBpkRiSubObjekTemuan::with(['subObjek.lhp.opd', 'rekomendasis' => fn ($query) => $query->orderBy('id')->with(['berkasTindakLanjut', 'pakets', 'tindakLanjuts'])])
            ->findOrFail($temuanId);

        return view('lhp_bpk_ri.rekomendasi', ['temuan' => $temuan]);
    }

    public function store(Request $request, int $temuanId): RedirectResponse
    {
        $temuan = LhpBpkRiSubObjekTemuan::findOrFail($temuanId);

        $data = $this->validasi($request);
        $this->validasiBerkas($request);

        $rekomendasi = DB::transaction(function () use ($temuan, $data): LhpBpkRiTemuanRekomendasi {
            $baru = $temuan->rekomendasis()->create([...Arr::except($data, 'riwayat_tl'), ...(new LhpBpkRiTemuanRekomendasi)->jmlUntukStatus($data['status'])]);
            if (isset($data['riwayat_tl'])) {
                $baru->sinkronTindakLanjut($data['riwayat_tl']);
            }

            return $baru;
        });
        $this->simpanBerkas($rekomendasi, $request);

        return redirect()->route('lhp-bpk-ri.rekomendasi.index', $temuan->id)
            ->with('success', 'Data Rekomendasi BPK berhasil ditambahkan!');
    }

    public function update(Request $request, int $temuanId, int $rekomendasiId): RedirectResponse
    {
        $temuan = LhpBpkRiSubObjekTemuan::findOrFail($temuanId);

        $rekomendasi = $temuan->rekomendasis()->findOrFail($rekomendasiId);
        $data = $this->validasi($request);
        $this->validasiBerkas($request);

        // Status & kolom Jml di Matriks adalah data yang sama, jadi diubah bersama.
        DB::transaction(function () use ($request, $rekomendasi, $data): void {
            $terkini = LhpBpkRiTemuanRekomendasi::whereKey($rekomendasi->id)->lockForUpdate()->firstOrFail();
            VersiData::pastikanSama($request, VersiData::baris($terkini));
            // Bila rincian paket bernilai, Nilai Rekomendasi = jumlah nilai paket (diubah lewat Matriks).
            $data['nilai_rekomendasi'] = LhpBpkRiTemuanRekomendasi::nilaiDariPaket($terkini->pakets) ?? $data['nilai_rekomendasi'];
            // Teks tindak lanjut adalah ringkasan riwayatnya, jadi tidak ditimpa langsung bila riwayat sudah ada.
            $tanpa = $terkini->tindakLanjuts()->exists() ? ['riwayat_tl', 'tindak_lanjut'] : ['riwayat_tl'];
            $terkini->update([...Arr::except($data, $tanpa), ...$terkini->jmlUntukStatus($data['status'])]);
            if (isset($data['riwayat_tl'])) {
                $terkini->sinkronTindakLanjut($data['riwayat_tl']);
            }
        });
        $this->simpanBerkas($rekomendasi, $request);

        // Berkas lama yang dicentang "Hapus" (hanya milik rekomendasi ini).
        $rekomendasi->berkasTindakLanjut()->whereIn('id', (array) $request->input('hapus_berkas', []))->get()
            ->each(function (Document $berkas): void {
                Storage::delete($berkas->file_path);
                $berkas->delete();
            });

        return redirect()->route('lhp-bpk-ri.rekomendasi.index', $temuan->id)
            ->with('success', 'Data Rekomendasi BPK berhasil diubah!');
    }

    public function destroy(int $temuanId, int $rekomendasiId): RedirectResponse
    {
        $temuan = LhpBpkRiSubObjekTemuan::findOrFail($temuanId);

        $rekomendasi = $temuan->rekomendasis()->findOrFail($rekomendasiId);
        $adaPaket = $rekomendasi->pakets()->exists();
        $rekomendasi->delete();
        if ($adaPaket) {
            $temuan->ringkasPaket();
        }
        LhpBpkRiTemuanRekomendasi::hapusBerkasYatim();

        return redirect()->route('lhp-bpk-ri.rekomendasi.index', $temuan->id)
            ->with('success', 'Data Rekomendasi BPK berhasil dihapus!');
    }

    /**
     * Unduh satu berkas tindak lanjut rekomendasi BPK.
     */
    public function unduhBerkas(int $dokumenId): StreamedResponse
    {
        $berkas = Document::where('document_type', Document::JENIS_TL_BPK)->findOrFail($dokumenId);

        abort_unless(Storage::exists($berkas->file_path), 404);

        return Storage::download($berkas->file_path, $berkas->file_name);
    }

    public function pratinjauBerkas(int $dokumenId): StreamedResponse
    {
        $berkas = Document::where('document_type', Document::JENIS_TL_BPK)->findOrFail($dokumenId);

        abort_unless(Storage::exists($berkas->file_path), 404);

        $mimeType = $berkas->mime_type;
        if (! in_array($mimeType, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            return Storage::download($berkas->file_path, $berkas->file_name);
        }

        return Storage::response($berkas->file_path, $berkas->file_name, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    private function validasiBerkas(Request $request): void
    {
        $request->validate([
            ...LhpBpkRiTemuanRekomendasi::aturanBerkas('berkas'),
            'hapus_berkas' => ['nullable', 'array'],
            'hapus_berkas.*' => ['integer'],
        ], [], ['berkas.*.berkas.*' => 'Berkas Tindak Lanjut', 'berkas.*.keterangan' => 'Keterangan Berkas']);
    }

    private function simpanBerkas(LhpBpkRiTemuanRekomendasi $rekomendasi, Request $request): void
    {
        $rekomendasi->simpanBerkas((array) $request->file('berkas', []), (array) $request->input('berkas', []), $request->user()->id);
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request): array
    {
        $this->normalisasiRupiah($request, ['nilai_rekomendasi', 'nilai_sesuai', 'nilai_belum_sesuai', 'nilai_belum_ditindaklanjuti', 'nilai_tddas', 'nilai_penyetoran']);

        if ($request->has('riwayat_tl_dikirim') || $request->has('riwayat_tl')) {
            $request->merge(['riwayat_tl' => LhpBpkRiTemuanRekomendasi::rapikanTindakLanjut((array) $request->input('riwayat_tl', []))]);
        }

        $data = $request->validate([
            'uraian_rekomendasi' => ['required', 'string'],
            'nilai_rekomendasi' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(array_keys(LhpBpkRiTemuanRekomendasi::STATUS))],
            'tindak_lanjut' => ['nullable', 'string'],
            'riwayat_tl' => ['sometimes', 'array'],
            'riwayat_tl.*.tanggal' => LhpBpkRiTemuanRekomendasi::aturanTanggal(),
            'riwayat_tl.*.uraian' => ['required', 'string'],
            'nilai_sesuai' => ['nullable', 'numeric', 'min:0'],
            'nilai_belum_sesuai' => ['nullable', 'numeric', 'min:0'],
            'nilai_belum_ditindaklanjuti' => ['nullable', 'numeric', 'min:0'],
            'nilai_tddas' => ['nullable', 'numeric', 'min:0'],
            'kesimpulan' => ['nullable', 'string'],
            'nilai_penyetoran' => ['nullable', 'numeric', 'min:0'],
            'tanggal_setor' => LhpBpkRiTemuanRekomendasi::aturanTanggal(),
            'rencana_aksi' => ['nullable', 'string'],
            'waktu_pelaksanaan' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string'],
        ], LhpBpkRiTemuanRekomendasi::pesanTanggal(), ['tanggal_setor' => 'Tanggal Setor', 'riwayat_tl.*.tanggal' => 'Tanggal Tindak Lanjut', 'riwayat_tl.*.uraian' => 'Tindak Lanjut Entitas']);

        // Kolom nilai hasil pemantauan tidak boleh NULL di database: kosong berarti 0.
        foreach (['nilai_sesuai', 'nilai_belum_sesuai', 'nilai_belum_ditindaklanjuti', 'nilai_tddas', 'nilai_penyetoran'] as $kolom) {
            $data[$kolom] ??= 0;
        }

        return $data;
    }
}
