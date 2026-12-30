<?php

namespace App\Http\Controllers;

use App\Imports\MatriksPemantauanBpkImport;
use App\Models\Document;
use App\Models\LhpBpkRi;
use App\Models\LhpBpkRiLhp;
use App\Models\LhpBpkRiRekomendasiPaket;
use App\Models\LhpBpkRiSubObjekTemuan;
use App\Models\LhpBpkRiTemuanRekomendasi;
use App\Models\Opd;
use App\Services\LaporanBpkRi;
use App\Services\Rupiah;
use App\Services\VersiData;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Data LHP BPK RI (2.1), manual p36-43.
 * Hierarki: Surat Tugas → banyak LHP → banyak Sub Objek Pemeriksaan → banyak Temuan.
 * LHP BPK RI tidak melalui alur validasi (PRD §12).
 */
class LhpBpkRiController extends Controller
{
    public function index(Request $request): View
    {
        $tahunAktif = $this->tahunAktif($request);

        $suratTugas = LhpBpkRi::query()
            ->whereHas('lhps', fn ($query) => $query->where('tahun_pemeriksaan', $tahunAktif))
            ->with(['lhps' => fn ($query) => $query->orderBy('id')->with('opd')->withCount('subObjeks')])
            ->latest('id')
            ->get();

        return view('lhp_bpk_ri.index', ['suratTugas' => $suratTugas, 'tahunAktif' => $tahunAktif, 'opdUnduh' => LaporanBpkRi::pilihanOpd($tahunAktif)]);
    }

    public function create(): View
    {
        return view('lhp_bpk_ri.form', ['st' => null, 'opdOptions' => $this->opdOptions()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->bukaMatriks($request);

        $data = $this->lengkapiSuratTugas($request->validate($this->rulesFormMatriks($request), LhpBpkRiTemuanRekomendasi::pesanTanggal(), $this->atributMatriks()));
        $data['lhp'] = $this->opdLhpDariMatriks($data['lhp'], $data['temuan'] ?? []);

        DB::transaction(function () use ($data, $request): void {
            $st = LhpBpkRi::create([...$this->stAttributes($data), 'created_by' => $request->user()->id]);

            $this->sinkronAnggota($st, $data['anggota'] ?? []);
            $lhpPerBaris = $this->sinkronLhp($st, $data['lhp']);
            $this->sinkronMatriks($st, $lhpPerBaris, $data['temuan'] ?? [], $request);
        });

        return redirect()->route('lhp-bpk-ri.index')
            ->with('success', 'Data LHP BPK RI berhasil ditambahkan!');
    }

    /**
     * Baca file Matriks Pemantauan Tindak Lanjut (.xlsx) untuk mengisi tabel matriks
     * di form tambah; belum ada yang disimpan sampai form dikirim.
     */
    public function imporMatriks(Request $request, MatriksPemantauanBpkImport $import): JsonResponse
    {
        $request->validate([
            'file_matriks' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ], [], ['file_matriks' => 'File Matriks']);

        $hasil = $import->baca($request->file('file_matriks'));

        if ($hasil['temuan'] === []) {
            return response()->json(['message' => 'Tidak ada temuan yang terbaca. Pastikan file memakai format Matriks Pemantauan Tindak Lanjut (kolom 1-18).'], 422);
        }

        return response()->json($hasil);
    }

    public function edit(int $id): View
    {
        $st = LhpBpkRi::with(['anggotas', 'lhps' => fn ($query) => $query->orderBy('id')->with([
            'subObjeks' => fn ($q) => $q->orderBy('id')->with(['temuans' => fn ($t) => $t->orderBy('id')->with([
                'rekomendasis' => fn ($r) => $r->orderBy('id')->with(['berkasTindakLanjut', 'pakets.setorans', 'tindakLanjuts']),
            ])]),
        ])])->findOrFail($id);

        $opdTerpakai = $st->lhps->flatMap(fn (LhpBpkRiLhp $lhp) => $lhp->subObjeks->flatMap->temuans->flatMap->rekomendasis)->pluck('opd_id');

        return view('lhp_bpk_ri.form', [
            'st' => $st,
            'opdOptions' => $this->opdOptions([...$st->lhps->pluck('opd_id')->all(), ...$opdTerpakai->all()]),
            'versi' => VersiData::bpk($st),
            'matriksTersimpan' => $this->matriksTersimpan($st),
            'berkasTersimpan' => $st->lhps->flatMap(fn (LhpBpkRiLhp $lhp) => $lhp->subObjeks->flatMap->temuans->flatMap->rekomendasis)
                ->mapWithKeys(fn (LhpBpkRiTemuanRekomendasi $rekomendasi) => [$rekomendasi->id => $rekomendasi->berkasTindakLanjut]),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $st = LhpBpkRi::with('lhps')->findOrFail($id);

        // Matriks hanya disinkronkan bila ikut dikirim (form Edit selalu mengirimnya; kosong = semua temuan dihapus).
        $adaMatriks = $request->filled('matriks');
        $this->bukaMatriks($request);

        $data = $request->validate($this->rulesFormMatriks($request), LhpBpkRiTemuanRekomendasi::pesanTanggal(), $this->atributMatriks());

        // OPD LHP tidak ditampilkan di form: LHP lama tetap memakai OPD-nya, LHP baru mengambil OPD dari matriks.
        foreach ($data['lhp'] as $kunci => $baris) {
            $data['lhp'][$kunci]['opd_id'] = ($baris['opd_id'] ?? null) ?: $st->lhps->firstWhere('id', $baris['id'] ?? null)?->opd_id;
        }
        $data['lhp'] = $this->opdLhpDariMatriks($data['lhp'], $data['temuan'] ?? []);

        DB::transaction(function () use ($st, $data, $request, $adaMatriks): void {
            LhpBpkRi::whereKey($st->id)->lockForUpdate()->first();
            VersiData::pastikanSama($request, VersiData::bpk($st));

            // Isian Surat Tugas tidak ada di form: hanya kolom yang dikirim yang diubah.
            $st->update(array_filter($this->stAttributes($data), fn ($nilai) => $nilai !== null));

            if ($request->has('anggota')) {
                $this->sinkronAnggota($st, $data['anggota'] ?? []);
            }
            $lhpPerBaris = $this->sinkronLhp($st, $data['lhp']);

            if ($adaMatriks) {
                $this->sinkronMatriks($st, $lhpPerBaris, $data['temuan'] ?? [], $request);
                $this->hapusBerkasTerpilih($st, (array) ($data['hapus_berkas_matriks'] ?? []));
                $this->aturPaketBerkas($st, (array) ($data['paket_berkas'] ?? []));
            }

            // Setelah matriks, agar temuan yang dipindah dari LHP yang dibuang tidak ikut terhapus.
            $st->lhps()->whereNotIn('id', collect($lhpPerBaris)->pluck('id'))->delete();
        });

        LhpBpkRiTemuanRekomendasi::hapusBerkasYatim();

        return redirect()->route('lhp-bpk-ri.index')
            ->with('success', 'Data LHP BPK RI berhasil diubah!');
    }

    public function destroy(int $id): RedirectResponse
    {
        LhpBpkRi::findOrFail($id)->delete();
        LhpBpkRiTemuanRekomendasi::hapusBerkasYatim();

        return redirect()->route('lhp-bpk-ri.index')
            ->with('success', 'Data LHP BPK RI berhasil dihapus!');
    }

    /**
     * Halaman "Data Sub Objek Pemeriksaan" sebuah LHP (manual p38-41).
     */
    public function subObjek(int $lhpId): View
    {
        $lhp = LhpBpkRiLhp::with(['opd', 'subObjeks' => fn ($query) => $query->orderBy('id')->with(['temuans' => fn ($q) => $q->orderBy('id')->withCount('rekomendasis')])])
            ->findOrFail($lhpId);

        return view('lhp_bpk_ri.sub_objek', ['lhp' => $lhp]);
    }

    /**
     * Simpan halaman Sub Objek: nama kelompok diubah, kelompok & temuan baru ditambahkan.
     * Temuan yang sudah tersimpan juga tampil di Matriks form Edit LHP, jadi hanya diubah/dihapus di sana:
     * halaman ini tidak pernah menimpa atau menghapusnya.
     */
    public function subObjekSimpan(Request $request, int $lhpId): RedirectResponse
    {
        $lhp = LhpBpkRiLhp::findOrFail($lhpId);

        $this->normalisasiRupiah($request, ['sub_objek.*.temuan.*.nilai_temuan']);
        $request->merge(['sub_objek' => $this->hanyaTemuanBaru((array) $request->input('sub_objek', []))]);

        $data = $request->validate([
            'sub_objek' => ['nullable', 'array'],
            'sub_objek.*.id' => ['nullable', 'integer'],
            'sub_objek.*.nama_sub_objek' => ['required', 'string', 'max:255'],
            'sub_objek.*.temuan' => ['nullable', 'array'],
            'sub_objek.*.temuan.*.judul_temuan' => ['required', 'string', 'max:255'],
            'sub_objek.*.temuan.*.nilai_temuan' => ['required', 'numeric', 'min:0'],
            'sub_objek.*.temuan.*.paket_pekerjaan' => ['required', 'string', 'max:255'],
        ], [], [
            'sub_objek.*.nama_sub_objek' => 'Sub Objek Pemeriksaan',
            'sub_objek.*.temuan.*.judul_temuan' => 'Judul Temuan',
            'sub_objek.*.temuan.*.nilai_temuan' => 'Nilai Temuan',
            'sub_objek.*.temuan.*.paket_pekerjaan' => 'Paket Pekerjaan',
        ]);

        DB::transaction(function () use ($lhp, $data): void {
            $dipertahankan = [];

            foreach ($data['sub_objek'] ?? [] as $baris) {
                $subObjek = $this->simpanBaris($lhp->subObjeks(), $baris['id'] ?? null, ['nama_sub_objek' => $baris['nama_sub_objek']]);
                $dipertahankan[] = $subObjek->id;

                foreach ($baris['temuan'] ?? [] as $temuan) {
                    $subObjek->temuans()->create($temuan);
                }
            }

            $dibuang = $lhp->subObjeks()->whereNotIn('id', $dipertahankan)->withCount('temuans')->get();
            $masihBerisi = $dibuang->where('temuans_count', '>', 0);
            if ($masihBerisi->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'sub_objek' => 'Sub Objek "'.$masihBerisi->pluck('nama_sub_objek')->join('", "').'" masih memiliki temuan sehingga tidak dihapus. Hapus temuannya lebih dulu lewat Edit LHP, lalu buka ulang halaman ini.',
                ]);
            }
            $dibuang->each->delete();
        });

        return redirect()->route('lhp-bpk-ri.sub-objek', $lhp->id)
            ->with('success', 'Data Sub Objek Pemeriksaan berhasil disimpan!');
    }

    /**
     * Buang baris temuan ber-id (temuan tersimpan) dari kiriman halaman Sub Objek.
     *
     * @param  array<int|string, mixed>  $barisSubObjek
     * @return array<int|string, mixed>
     */
    private function hanyaTemuanBaru(array $barisSubObjek): array
    {
        foreach ($barisSubObjek as $kunci => $baris) {
            if (is_array($baris) && is_array($baris['temuan'] ?? null)) {
                $barisSubObjek[$kunci]['temuan'] = array_filter($baris['temuan'], fn ($temuan) => empty($temuan['id']));
            }
        }

        return $barisSubObjek;
    }

    private function tahunAktif(Request $request): int
    {
        return (int) $request->session()->get('tahun_aktif', $request->user()->tahun_aktif ?? now()->year);
    }

    /**
     * @param  array<int, int|null>  $tetapTampil
     * @return Collection<int, string>
     */
    private function opdOptions(array $tetapTampil = []): Collection
    {
        return Opd::aktifAtau($tetapTampil)->orderBy('kode')->get()->pluck('kode_nama', 'id');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(): array
    {
        return [
            'nomor_st' => ['required', 'string', 'max:255'],
            'tanggal_st' => ['required', 'date'],
            'tanggal_mulai_st' => ['required', 'date'],
            'tanggal_berakhir_st' => ['required', 'date', 'after_or_equal:tanggal_mulai_st'],
            'perihal_surat_tugas' => ['required', 'string', 'max:255'],
            'objek_pemeriksaan' => ['nullable', 'string', 'max:255'],
            'penanggung_jawab' => ['nullable', 'string', 'max:255'],
            'pengendali_teknis' => ['nullable', 'string', 'max:255'],
            'ketua_tim' => ['nullable', 'string', 'max:255'],
            'anggota' => ['nullable', 'array'],
            'anggota.*' => ['nullable', 'string', 'max:255'],
            'lhp' => ['required', 'array', 'min:1'],
            'lhp.*.id' => ['nullable', 'integer'],
            'lhp.*.nomor_lhp' => ['required', 'string', 'max:255'],
            'lhp.*.tanggal_lhp' => ['required', 'date'],
            'lhp.*.opd_id' => ['required', 'exists:opds,id'],
            'lhp.*.judul_laporan' => ['nullable', 'string', 'max:255'],
            'lhp.*.tahun_pemeriksaan' => ['required', 'integer', 'between:2000,2100'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function stAttributes(array $data): array
    {
        return collect($data)->except(['anggota', 'lhp', 'temuan', 'berkas_matriks', 'hapus_berkas_matriks', 'berkas_paket', 'paket_berkas'])->all();
    }

    /**
     * Form Tambah tidak lagi memuat isian Surat Tugas (format Matriks Pemantauan Tindak Lanjut):
     * kolom ST yang wajib di database diisi dari LHP pertama dan bisa dilengkapi lewat Edit.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function lengkapiSuratTugas(array $data): array
    {
        $lhpPertama = reset($data['lhp']);

        $data['nomor_st'] ??= $lhpPertama['nomor_lhp'];
        $data['tanggal_st'] ??= $lhpPertama['tanggal_lhp'];
        $data['tanggal_mulai_st'] ??= $data['tanggal_st'];
        $data['tanggal_berakhir_st'] ??= $data['tanggal_mulai_st'];
        $data['perihal_surat_tugas'] ??= ($lhpPertama['judul_laporan'] ?? null) ?: 'Pemeriksaan BPK RI';

        return $data;
    }

    /**
     * Form Tambah tidak memuat pilihan OPD per LHP: OPD LHP diisi dengan OPD
     * rekomendasi pertama yang dipilih pada Matriks untuk LHP tersebut (bisa diubah lewat Edit).
     *
     * @param  array<int|string, array<string, mixed>>  $barisLhp
     * @param  array<int, array<string, mixed>>  $barisTemuan
     * @return array<int|string, array<string, mixed>>
     */
    private function opdLhpDariMatriks(array $barisLhp, array $barisTemuan): array
    {
        foreach ($barisLhp as $kunci => $lhp) {
            if (! empty($lhp['opd_id'])) {
                continue;
            }

            $barisLhp[$kunci]['opd_id'] = collect($barisTemuan)
                ->filter(fn ($temuan) => (string) $temuan['lhp'] === (string) $kunci)
                ->flatMap(fn ($temuan) => $temuan['rekomendasi'] ?? [])
                ->pluck('opd_id')
                ->filter()
                ->first();
        }

        return $barisLhp;
    }

    /**
     * Status rekomendasi mengikuti kolom Jml hasil pemantauan pertama yang terisi
     * (Sesuai, Belum Sesuai, Belum Ditindaklanjuti, TDTL), seperti membaca file Excel.
     *
     * @param  array<string, mixed>  $rekomendasi
     */
    private function statusDariJml(array $rekomendasi): string
    {
        foreach (LhpBpkRiTemuanRekomendasi::KOLOM_JML_STATUS as $status => $kolom) {
            if ((int) ($rekomendasi[$kolom] ?? 0) > 0) {
                return $status;
            }
        }

        return $rekomendasi['status'] ?? 'belum_ditindaklanjuti';
    }

    /**
     * Isian matriks dikirim sebagai satu field JSON "matriks" (oleh JS form) agar
     * ratusan isian rekomendasi tidak terpotong batas max_input_vars PHP.
     */
    private function bukaMatriks(Request $request): void
    {
        if ($request->filled('matriks')) {
            $temuan = json_decode((string) $request->input('matriks'), true);
            if (! is_array($temuan)) {
                throw ValidationException::withMessages(['temuan' => 'Isi matriks tidak terbaca sehingga belum ada yang disimpan. Muat ulang halaman lalu coba lagi.']);
            }

            // Sama seperti middleware ConvertEmptyStringsToNull untuk isian biasa.
            array_walk_recursive($temuan, function (&$nilai): void {
                $nilai = is_string($nilai) && trim($nilai) === '' ? null : $nilai;
            });

            $request->merge(['temuan' => $temuan]);
        }

        $request->offsetUnset('matriks');

        $this->normalisasiRupiah($request, [
            'temuan.*.nilai_temuan',
            'temuan.*.rekomendasi.*.nilai_rekomendasi',
            'temuan.*.rekomendasi.*.nilai_sesuai',
            'temuan.*.rekomendasi.*.nilai_belum_sesuai',
            'temuan.*.rekomendasi.*.nilai_belum_ditindaklanjuti',
            'temuan.*.rekomendasi.*.nilai_tddas',
            'temuan.*.rekomendasi.*.nilai_penyetoran',
            'temuan.*.rekomendasi.*.paket.*.nilai',
            'temuan.*.rekomendasi.*.paket.*.sesuai',
            'temuan.*.rekomendasi.*.paket.*.setor',
            'temuan.*.rekomendasi.*.paket.*.setoran.*.nilai',
        ]);

        if (is_array($request->input('temuan'))) {
            $request->merge(['temuan' => $this->rapikanTindakLanjut($this->rapikanPaket($request->input('temuan'), (array) $request->file('berkas_paket', [])))]);
        }
    }

    /**
     * Buang baris paket yang kosong, lalu hitung nilai & setoran rekomendasi dari rincian paketnya (bila ada).
     * Kunci baris paket dipertahankan karena dipakai untuk mencocokkan bukti yang diunggah.
     *
     * @param  array<int|string, mixed>  $barisTemuan
     * @param  array<int|string, mixed>  $berkasPaket
     * @return array<int|string, mixed>
     */
    private function rapikanPaket(array $barisTemuan, array $berkasPaket): array
    {
        foreach ($barisTemuan as $t => $temuan) {
            foreach ((array) ($temuan['rekomendasi'] ?? []) as $r => $rekomendasi) {
                if (! is_array($rekomendasi) || ! (isset($rekomendasi['paket_dikirim']) || is_array($rekomendasi['paket'] ?? null))) {
                    continue;
                }

                $adaNilai = fn (mixed $nilai): bool => ! in_array($nilai, [null, '', '0', '0.00', 0], true);
                // Kunci bukti: "{paket}-{setoran}".
                $paketBerbukti = collect((array) ($berkasPaket[$t][$r] ?? []))->filter(fn ($isi): bool => ! empty($isi['berkas']))
                    ->keys()->map(fn ($kunci): string => explode('-', (string) $kunci)[0])->all();
                $paket = array_filter(
                    array_map(fn ($baris) => is_array($baris) ? $this->rapikanSetoran($baris) : $baris, (array) ($rekomendasi['paket'] ?? [])),
                    fn ($baris, $p): bool => is_array($baris) && (
                        filled($baris['nama_paket'] ?? null) || filled($baris['nama_penyedia'] ?? null) || filled($baris['tgl_setor'] ?? null)
                        || $adaNilai($baris['nilai'] ?? null) || $adaNilai($baris['sesuai'] ?? null) || $adaNilai($baris['setor'] ?? null)
                        || ! empty($baris['setoran']) || in_array((string) $p, $paketBerbukti, true)
                    ),
                    ARRAY_FILTER_USE_BOTH,
                );
                $barisTemuan[$t]['rekomendasi'][$r]['paket'] = $paket;

                $angkaSah = collect($paket)->every(fn (array $baris): bool => collect(['nilai', 'sesuai', 'setor'])
                    ->every(fn (string $kolom): bool => blank($baris[$kolom] ?? null) || is_numeric($baris[$kolom])));
                if ($angkaSah) {
                    $barisTemuan[$t]['rekomendasi'][$r] = [...$barisTemuan[$t]['rekomendasi'][$r], ...LhpBpkRiTemuanRekomendasi::turunanPaket($paket)];
                }
            }
        }

        return $barisTemuan;
    }

    /**
     * Buang baris setoran yang kosong, lalu isi Setor (jumlah) dan Tgl Setor (terakhir) paket dari rincian cicilannya.
     *
     * @param  array<string, mixed>  $paket
     * @return array<string, mixed>
     */
    private function rapikanSetoran(array $paket): array
    {
        if (! is_array($paket['setoran'] ?? null)) {
            return $paket;
        }

        $setoran = collect($paket['setoran'])->filter(fn ($baris): bool => is_array($baris)
            && (filled($baris['tanggal'] ?? null) || ! in_array($baris['nilai'] ?? null, [null, '', '0', '0.00', 0], true)));
        $jumlah = round((float) $setoran->sum(fn (array $baris): float => is_numeric($baris['nilai'] ?? null) ? (float) $baris['nilai'] : 0), 2);

        return [
            ...$paket,
            'setoran' => $setoran->all(),
            'setor' => $jumlah > 0 ? number_format($jumlah, 2, '.', '') : null,
            'tgl_setor' => $setoran->pluck('tanggal')->filter()->max(),
        ];
    }

    /**
     * Isian "riwayat_tl" selalu ada bila form mengirim penandanya, agar baris terakhir yang dihapus ikut terhapus.
     *
     * @param  array<int|string, mixed>  $barisTemuan
     * @return array<int|string, mixed>
     */
    private function rapikanTindakLanjut(array $barisTemuan): array
    {
        foreach ($barisTemuan as $t => $temuan) {
            foreach ((array) ($temuan['rekomendasi'] ?? []) as $r => $rekomendasi) {
                if (is_array($rekomendasi) && (isset($rekomendasi['riwayat_tl_dikirim']) || is_array($rekomendasi['riwayat_tl'] ?? null))) {
                    $barisTemuan[$t]['rekomendasi'][$r]['riwayat_tl'] = LhpBpkRiTemuanRekomendasi::rapikanTindakLanjut((array) ($rekomendasi['riwayat_tl'] ?? []));
                }
            }
        }

        return $barisTemuan;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rulesMatriks(Request $request): array
    {
        $rules = [
            'temuan' => ['nullable', 'array'],
            'temuan.*.id' => ['nullable', 'integer'],
            'temuan.*.rekomendasi.*.id' => ['nullable', 'integer'],
            'temuan.*.lhp' => ['required', Rule::in(array_map('strval', array_keys((array) $request->input('lhp', []))))],
            'temuan.*.judul_temuan' => ['required', 'string', 'max:255'],
            'temuan.*.jumlah_temuan' => ['nullable', 'integer', 'min:0'],
            'temuan.*.nilai_temuan' => ['required', 'numeric', 'min:0'],
            'temuan.*.paket_pekerjaan' => ['nullable', 'string', 'max:255'],
            'temuan.*.rekomendasi' => ['nullable', 'array'],
            'temuan.*.rekomendasi.*.uraian_rekomendasi' => ['required', 'string'],
            'temuan.*.rekomendasi.*.jumlah_rekomendasi' => ['nullable', 'integer', 'min:0'],
            'temuan.*.rekomendasi.*.nilai_rekomendasi' => ['required', 'numeric', 'min:0'],
            'temuan.*.rekomendasi.*.opd_id' => ['nullable', 'exists:opds,id'],
            'temuan.*.rekomendasi.*.tindak_lanjut' => ['nullable', 'string'],
            'temuan.*.rekomendasi.*.status' => ['nullable', Rule::in(array_keys(LhpBpkRiTemuanRekomendasi::STATUS))],
            'temuan.*.rekomendasi.*.kesimpulan' => ['nullable', 'string'],
            'temuan.*.rekomendasi.*.nilai_penyetoran' => ['nullable', 'numeric', 'min:0'],
            'temuan.*.rekomendasi.*.tanggal_setor' => LhpBpkRiTemuanRekomendasi::aturanTanggal(),
            'temuan.*.rekomendasi.*.riwayat_tl' => ['nullable', 'array'],
            'temuan.*.rekomendasi.*.riwayat_tl.*.tanggal' => LhpBpkRiTemuanRekomendasi::aturanTanggal(),
            'temuan.*.rekomendasi.*.riwayat_tl.*.uraian' => ['required', 'string'],
            'temuan.*.rekomendasi.*.paket' => ['nullable', 'array'],
            'temuan.*.rekomendasi.*.paket.*.nama_paket' => ['required', 'string', 'max:500'],
            'temuan.*.rekomendasi.*.paket.*.nama_penyedia' => ['nullable', 'string', 'max:255'],
            'temuan.*.rekomendasi.*.paket.*.id' => ['nullable', 'integer'],
            'temuan.*.rekomendasi.*.paket.*.nilai' => ['nullable', 'numeric', 'min:0'],
            'temuan.*.rekomendasi.*.paket.*.sesuai' => ['nullable', 'numeric', 'min:0'],
            'temuan.*.rekomendasi.*.paket.*.setor' => ['nullable', 'numeric', 'min:0'],
            'temuan.*.rekomendasi.*.paket.*.tgl_setor' => LhpBpkRiTemuanRekomendasi::aturanTanggal(),
            'temuan.*.rekomendasi.*.paket.*.setoran' => ['nullable', 'array', function (string $atribut, mixed $setoran, Closure $gagal): void {
                // Setor kosong berarti sama dengan Sesuai; itu hanya berlaku bila setorannya satu.
                if (is_array($setoran) && count($setoran) > 1 && collect($setoran)->contains(fn ($baris): bool => blank($baris['nilai'] ?? null) || $baris['nilai'] == 0)) {
                    $gagal('Isi nilai Setor pada setiap cicilan paket, atau hapus baris cicilan yang tidak dipakai.');
                }
            }],
            'temuan.*.rekomendasi.*.paket.*.setoran.*.nilai' => ['nullable', 'numeric', 'min:0'],
            'temuan.*.rekomendasi.*.paket.*.setoran.*.tanggal' => LhpBpkRiTemuanRekomendasi::aturanTanggal(),
        ];

        foreach (LhpBpkRiTemuanRekomendasi::KOLOM_NILAI_STATUS as $kolom) {
            $rules['temuan.*.rekomendasi.*.'.$kolom] = ['nullable', 'numeric', 'min:0'];
        }

        foreach (LhpBpkRiTemuanRekomendasi::KOLOM_JML_STATUS as $kolom) {
            $rules['temuan.*.rekomendasi.*.'.$kolom] = ['nullable', 'integer', 'min:0'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    private function atributMatriks(): array
    {
        return [
            'temuan.*.lhp' => 'LHP Temuan',
            'temuan.*.judul_temuan' => 'Judul Temuan',
            'temuan.*.nilai_temuan' => 'Nilai Temuan',
            'temuan.*.paket_pekerjaan' => 'Nama Paket Pekerjaan',
            'temuan.*.rekomendasi.*.uraian_rekomendasi' => 'Uraian Rekomendasi',
            'temuan.*.rekomendasi.*.tanggal_setor' => 'Tanggal Setor',
            'temuan.*.rekomendasi.*.riwayat_tl.*.tanggal' => 'Tanggal Tindak Lanjut',
            'temuan.*.rekomendasi.*.riwayat_tl.*.uraian' => 'Tindak Lanjut Entitas',
            'temuan.*.rekomendasi.*.paket.*.nama_paket' => 'Nama Paket Pekerjaan',
            'temuan.*.rekomendasi.*.paket.*.nama_penyedia' => 'Nama Penyedia',
            'temuan.*.rekomendasi.*.paket.*.nilai' => 'Nilai Rekomendasi Paket',
            'temuan.*.rekomendasi.*.paket.*.sesuai' => 'Nilai Sesuai Paket',
            'temuan.*.rekomendasi.*.paket.*.setor' => 'Nilai Setor Paket',
            'temuan.*.rekomendasi.*.paket.*.tgl_setor' => 'Tanggal Setor Paket',
            'temuan.*.rekomendasi.*.paket.*.setoran.*.nilai' => 'Nilai Setor Paket',
            'temuan.*.rekomendasi.*.paket.*.setoran.*.tanggal' => 'Tanggal Setor Paket',
            'temuan.*.rekomendasi.*.nilai_rekomendasi' => 'Nilai Rekomendasi',
            'temuan.*.rekomendasi.*.status' => 'Hasil Pemantauan',
            'temuan.*.rekomendasi.*.opd_id' => 'OPD Penanggung Jawab',
            'berkas_matriks.*.*.*.berkas.*' => 'Berkas Tindak Lanjut',
            'berkas_matriks.*.*.*.keterangan' => 'Keterangan Berkas',
            'berkas_paket.*.*.*.berkas.*' => 'Bukti Setor Paket',
            'berkas_paket.*.*.*.keterangan' => 'Keterangan Bukti Paket',
        ];
    }

    /**
     * Aturan form Tambah/Edit yang memakai Matriks: Surat Tugas & OPD LHP tidak wajib (tidak ada di form).
     *
     * @return array<string, array<int, mixed>>
     */
    private function rulesFormMatriks(Request $request): array
    {
        $rules = [
            ...$this->rules(),
            ...$this->rulesMatriks($request),
            ...LhpBpkRiTemuanRekomendasi::aturanBerkas('berkas_matriks.*.*'),
            ...LhpBpkRiTemuanRekomendasi::aturanBerkas('berkas_paket.*.*'),
            'paket_berkas' => ['nullable', 'array'],
            'paket_berkas.*' => ['nullable', 'integer'],
            'hapus_berkas_matriks' => ['nullable', 'array'],
            'hapus_berkas_matriks.*' => ['integer'],
        ];
        foreach (['nomor_st', 'tanggal_st', 'tanggal_mulai_st', 'tanggal_berakhir_st', 'perihal_surat_tugas'] as $kolom) {
            $rules[$kolom][0] = 'nullable';
        }
        $rules['lhp.*.opd_id'][0] = 'nullable';

        return $rules;
    }

    /**
     * Isi Matriks form Edit dari data tersimpan: semua temuan milik ST ini (urut LHP lalu id),
     * nilai ditulis dengan format Indonesia agar sen tidak hilang.
     *
     * @return array<int, array<string, mixed>>
     */
    private function matriksTersimpan(LhpBpkRi $st): array
    {
        $rupiah = Rupiah::format(...);
        $baris = [];

        foreach ($st->lhps->values() as $kunciLhp => $lhp) {
            foreach ($lhp->subObjeks->flatMap->temuans->sortBy('id') as $temuan) {
                $baris[] = [
                    'id' => $temuan->id,
                    'lhp' => (string) $kunciLhp,
                    'judul_temuan' => $temuan->judul_temuan,
                    'jumlah_temuan' => $temuan->jumlah_temuan ?: 1,
                    'nilai_temuan' => $rupiah($temuan->nilai_temuan),
                    // Nama paket lama (satu per temuan) tampil sebagai paket pertama selama belum ada rincian paket.
                    'paket_pekerjaan' => $temuan->paket_pekerjaan === '-' || $temuan->rekomendasis->flatMap->pakets->isNotEmpty() ? null : $temuan->paket_pekerjaan,
                    'rekomendasi' => $temuan->rekomendasis->map(fn (LhpBpkRiTemuanRekomendasi $rekomendasi): array => [
                        'id' => $rekomendasi->id,
                        'uraian_rekomendasi' => $rekomendasi->uraian_rekomendasi,
                        'jumlah_rekomendasi' => $rekomendasi->jumlah_rekomendasi ?: 1,
                        'nilai_rekomendasi' => $rupiah($rekomendasi->nilai_rekomendasi),
                        'opd_id' => $rekomendasi->opd_id,
                        'riwayat_tl' => $rekomendasi->isianTindakLanjut(),
                        'kesimpulan' => $rekomendasi->kesimpulan,
                        'nilai_penyetoran' => $rupiah($rekomendasi->nilai_penyetoran),
                        'tanggal_setor' => $rekomendasi->tanggal_setor?->format('Y-m-d'),
                        'paket' => $rekomendasi->pakets->map(fn (LhpBpkRiRekomendasiPaket $paket): array => [
                            'id' => $paket->id,
                            'nama_paket' => $paket->nama_paket,
                            'nama_penyedia' => $paket->nama_penyedia,
                            'nilai' => (float) $paket->nilai > 0 ? $rupiah($paket->nilai) : '',
                            'sesuai' => (float) $paket->nilai_sesuai > 0 ? $rupiah($paket->nilai_sesuai) : '',
                            'setoran' => array_map(fn (array $setoran): array => [
                                'nilai' => $setoran['nilai'] > 0 ? $rupiah($setoran['nilai']) : '',
                                'tanggal' => $setoran['tanggal'],
                            ], $paket->isianSetoran()),
                        ])->all(),
                        ...collect(LhpBpkRiTemuanRekomendasi::KOLOM_JML_STATUS)->mapWithKeys(fn ($kolom) => [$kolom => (int) $rekomendasi->{$kolom}])->all(),
                        ...collect(LhpBpkRiTemuanRekomendasi::KOLOM_NILAI_STATUS)->mapWithKeys(fn ($kolom) => [$kolom => $rupiah($rekomendasi->{$kolom})])->all(),
                    ])->values()->all(),
                ];
            }
        }

        return $baris;
    }

    /**
     * Simpan isi Matriks untuk ST ini: temuan/rekomendasi ber-id diperbarui, yang baru dibuat
     * (di Sub Objek "Matriks Pemantauan Tindak Lanjut" LHP-nya), dan yang tidak ada lagi di matriks dihapus.
     * Berkas kolom 19 yang diunggah ditambahkan ke rekomendasinya.
     *
     * @param  array<int|string, LhpBpkRiLhp>  $lhpPerBaris
     * @param  array<int|string, array<string, mixed>>  $barisTemuan
     */
    private function sinkronMatriks(LhpBpkRi $st, array $lhpPerBaris, array $barisTemuan, Request $request): void
    {
        $temuanLama = LhpBpkRiSubObjekTemuan::with(['subObjek', 'rekomendasis'])
            ->whereHas('subObjek.lhp', fn ($query) => $query->where('lhp_bpk_ri_id', $st->id))
            ->get()
            ->keyBy('id');
        $subObjekMatriks = [];
        $temuanDipertahankan = [];

        foreach ($barisTemuan as $kunciTemuan => $baris) {
            $lhp = $lhpPerBaris[$baris['lhp']];
            $temuan = $temuanLama->get($baris['id'] ?? null);
            $atributTemuan = [
                'judul_temuan' => $baris['judul_temuan'],
                'jumlah_temuan' => $baris['jumlah_temuan'] ?? 1,
                'nilai_temuan' => $baris['nilai_temuan'],
            ];
            if (array_key_exists('paket_pekerjaan', $baris)) {
                $atributTemuan['paket_pekerjaan'] = $baris['paket_pekerjaan'];
            }

            if ($temuan && $temuan->subObjek->lhp_bpk_ri_lhp_id === $lhp->id) {
                $temuan->update($atributTemuan);
            } else {
                // Temuan baru, atau dipindah ke LHP lain lewat pilihan LHP.
                // Temuan yang dipindah tetap berada di kelompok (Sub Objek) bernama sama.
                $namaSubObjek = $temuan?->subObjek->nama_sub_objek ?? 'Matriks Pemantauan Tindak Lanjut';
                $subObjek = $subObjekMatriks[$lhp->id][$namaSubObjek] ??= $lhp->subObjeks()->firstOrCreate(['nama_sub_objek' => $namaSubObjek]);
                $temuan
                    ? $temuan->update([...$atributTemuan, 'lhp_bpk_ri_sub_objek_id' => $subObjek->id])
                    : $temuan = $subObjek->temuans()->create([...$atributTemuan, 'paket_pekerjaan' => $baris['paket_pekerjaan'] ?? '-']);
            }
            $temuanDipertahankan[] = $temuan->id;

            $rekomendasiLama = $temuan->rekomendasis()->get()->keyBy('id');
            $rekomendasiDipertahankan = [];
            $adaRincianPaket = false;

            foreach ($baris['rekomendasi'] ?? [] as $kunciRekomendasi => $rekomendasi) {
                $atribut = collect($rekomendasi)->only([
                    'uraian_rekomendasi', 'jumlah_rekomendasi', 'nilai_rekomendasi', 'opd_id', 'tindak_lanjut', 'kesimpulan', 'nilai_penyetoran', 'tanggal_setor',
                    ...array_values(LhpBpkRiTemuanRekomendasi::KOLOM_NILAI_STATUS),
                    ...array_values(LhpBpkRiTemuanRekomendasi::KOLOM_JML_STATUS),
                ])->map(fn ($nilai, $kolom) => match (true) {
                    (bool) preg_match('/^(nilai|jml)_/', $kolom) => $nilai ?? 0,
                    $kolom === 'tanggal_setor' => $nilai ?: null,
                    default => $nilai,
                })->all();
                $model = $rekomendasiLama->get($rekomendasi['id'] ?? null);
                // Jml yang memang belum pernah diisi tidak mengubah status yang dipilih di halaman Rekomendasi.
                if ($model && $model->statusDariJml() === null) {
                    $rekomendasi['status'] ??= $model->status;
                }
                $atribut = [...$atribut, 'jumlah_rekomendasi' => $atribut['jumlah_rekomendasi'] ?? 1, 'status' => $this->statusDariJml($rekomendasi)];
                // Tgl Setor hanya diisi per paket: tanggal yang berasal dari paket ikut kosong bila tanggal paketnya dihapus.
                if ($model?->tanggal_setor && array_key_exists('paket', $rekomendasi) && ! array_key_exists('tanggal_setor', $atribut)
                    && (LhpBpkRiTemuanRekomendasi::turunanPaket($model->pakets)['tanggal_setor'] ?? null) === $model->tanggal_setor->format('Y-m-d')) {
                    $atribut['tanggal_setor'] = null;
                }

                $model ? $model->update($atribut) : $model = $temuan->rekomendasis()->create($atribut);
                $rekomendasiDipertahankan[] = $model->id;

                if (array_key_exists('riwayat_tl', $rekomendasi)) {
                    $model->sinkronTindakLanjut($rekomendasi['riwayat_tl'] ?? []);
                }
                if (array_key_exists('paket', $rekomendasi)) {
                    $idPaket = $model->sinkronPaket($rekomendasi['paket'] ?? []);
                    $adaRincianPaket = true;
                    // Bukti setor per paket; kunci barisnya "{paket}-{setoran}".
                    $buktiPaket = (array) $request->file("berkas_paket.{$kunciTemuan}.{$kunciRekomendasi}", []);
                    $idPaketBukti = collect($buktiPaket)
                        ->map(fn ($isi, $kunci): ?int => $idPaket[explode('-', (string) $kunci)[0]] ?? null)->filter()->all();
                    $model->simpanBerkas(
                        array_intersect_key($buktiPaket, $idPaketBukti),
                        (array) $request->input("berkas_paket.{$kunciTemuan}.{$kunciRekomendasi}", []),
                        $request->user()->id,
                        $idPaketBukti,
                    );
                }

                // Kolom 19: berkas tindak lanjut beserta keterangannya.
                $model->simpanBerkas(
                    (array) $request->file("berkas_matriks.{$kunciTemuan}.{$kunciRekomendasi}", []),
                    (array) $request->input("berkas_matriks.{$kunciTemuan}.{$kunciRekomendasi}", []),
                    $request->user()->id,
                );
            }

            $temuan->rekomendasis()->whereNotIn('id', $rekomendasiDipertahankan)->delete();

            if ($adaRincianPaket) {
                $temuan->ringkasPaket();
            }
        }

        LhpBpkRiSubObjekTemuan::whereIn('id', $temuanLama->keys()->diff($temuanDipertahankan))->delete();
    }

    /**
     * Hapus berkas kolom 19 yang dicentang, hanya bila milik rekomendasi di ST ini.
     *
     * @param  array<int, int|string>  $idBerkas
     */
    private function hapusBerkasTerpilih(LhpBpkRi $st, array $idBerkas): void
    {
        if ($idBerkas === []) {
            return;
        }

        $idRekomendasi = LhpBpkRiTemuanRekomendasi::whereHas('temuan.subObjek.lhp', fn ($query) => $query->where('lhp_bpk_ri_id', $st->id))->pluck('id');

        Document::where('document_type', Document::JENIS_TL_BPK)
            ->where('documentable_type', (new LhpBpkRiTemuanRekomendasi)->getMorphClass())
            ->whereIn('documentable_id', $idRekomendasi)
            ->whereIn('id', $idBerkas)
            ->get()
            ->each(function (Document $berkas): void {
                Storage::delete($berkas->file_path);
                $berkas->delete();
            });
    }

    /**
     * Tetapkan berkas tersimpan sebagai bukti paket tertentu (kosong = untuk semua paket). Hanya berkas milik ST ini,
     * dan hanya ke paket pada rekomendasi yang sama.
     *
     * @param  array<int|string, int|string|null>  $paketPerBerkas  id paket per id berkas
     */
    private function aturPaketBerkas(LhpBpkRi $st, array $paketPerBerkas): void
    {
        if ($paketPerBerkas === []) {
            return;
        }

        LhpBpkRiTemuanRekomendasi::with(['berkasTindakLanjut', 'pakets'])
            ->whereHas('temuan.subObjek.lhp', fn ($query) => $query->where('lhp_bpk_ri_id', $st->id))
            ->get()
            ->each(fn (LhpBpkRiTemuanRekomendasi $rekomendasi) => $rekomendasi->berkasTindakLanjut
                ->filter(fn (Document $berkas): bool => array_key_exists($berkas->id, $paketPerBerkas))
                ->each(fn (Document $berkas) => $berkas->update([
                    'lhp_bpk_ri_rekomendasi_paket_id' => $rekomendasi->pakets->firstWhere('id', (int) $paketPerBerkas[$berkas->id])?->id,
                ])));
    }

    /**
     * @param  array<int, string|null>  $namaAnggota
     */
    private function sinkronAnggota(LhpBpkRi $st, array $namaAnggota): void
    {
        $st->anggotas()->delete();

        foreach (array_filter(array_map('trim', array_map('strval', $namaAnggota))) as $nama) {
            $st->anggotas()->create(['nama' => $nama]);
        }
    }

    /**
     * Baris LHP lama diperbarui (berdasarkan id milik ST ini), baris baru dibuat,
     * baris yang dibuang dari form dihapus oleh update() setelah matriks disinkronkan.
     *
     * @param  array<int|string, array<string, mixed>>  $barisLhp
     * @return array<int|string, LhpBpkRiLhp> LHP tersimpan per kunci baris form.
     */
    private function sinkronLhp(LhpBpkRi $st, array $barisLhp): array
    {
        $lhpPerBaris = [];

        foreach ($barisLhp as $kunci => $baris) {
            $lhpPerBaris[$kunci] = $this->simpanBaris($st->lhps(), $baris['id'] ?? null, collect($baris)->except('id')->all());
        }

        return $lhpPerBaris;
    }

    /**
     * Perbarui baris milik relasi bila id-nya ditemukan di relasi tersebut,
     * selain itu buat baris baru (id dari luar relasi tidak bisa diubah).
     *
     * @param  HasMany<Model, Model>  $relasi
     * @param  array<string, mixed>  $atribut
     */
    private function simpanBaris(HasMany $relasi, mixed $id, array $atribut): Model
    {
        $baris = $id ? (clone $relasi)->find($id) : null;

        if ($baris) {
            $baris->update($atribut);

            return $baris;
        }

        return $relasi->create($atribut);
    }
}
