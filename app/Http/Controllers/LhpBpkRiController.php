<?php

namespace App\Http\Controllers;

use App\Imports\MatriksPemantauanBpkImport;
use App\Models\LhpBpkRi;
use App\Models\LhpBpkRiLhp;
use App\Models\LhpBpkRiSubObjek;
use App\Models\LhpBpkRiTemuanRekomendasi;
use App\Models\Opd;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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

        return view('lhp_bpk_ri.index', ['suratTugas' => $suratTugas]);
    }

    public function create(): View
    {
        return view('lhp_bpk_ri.form', ['st' => null, 'opdOptions' => $this->opdOptions()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->bukaMatriks($request);

        $rules = [...$this->rules(), ...$this->rulesMatriks($request), ...LhpBpkRiTemuanRekomendasi::aturanBerkas('berkas_matriks.*.*')];
        foreach (['nomor_st', 'tanggal_st', 'tanggal_mulai_st', 'tanggal_berakhir_st', 'perihal_surat_tugas'] as $kolom) {
            $rules[$kolom][0] = 'nullable';
        }
        $rules['lhp.*.opd_id'][0] = 'nullable';

        $data = $this->lengkapiSuratTugas($request->validate($rules, [], $this->atributMatriks()));
        $data['lhp'] = $this->opdLhpDariMatriks($data['lhp'], $data['temuan'] ?? []);

        DB::transaction(function () use ($data, $request): void {
            $st = LhpBpkRi::create([...$this->stAttributes($data), 'created_by' => $request->user()->id]);

            $this->sinkronAnggota($st, $data['anggota'] ?? []);
            $lhpPerBaris = $this->sinkronLhp($st, $data['lhp']);
            $this->simpanMatriks($lhpPerBaris, $data['temuan'] ?? [], $request);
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
        $st = LhpBpkRi::with(['anggotas', 'lhps' => fn ($query) => $query->orderBy('id')])->findOrFail($id);

        return view('lhp_bpk_ri.form', ['st' => $st, 'opdOptions' => $this->opdOptions($st->lhps->pluck('opd_id')->all())]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $st = LhpBpkRi::findOrFail($id);

        $data = $request->validate($this->rules());

        DB::transaction(function () use ($st, $data): void {
            $st->update($this->stAttributes($data));

            $this->sinkronAnggota($st, $data['anggota'] ?? []);
            $this->sinkronLhp($st, $data['lhp']);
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
     * Simpan seluruh isian halaman Sub Objek sekaligus (tombol "Simpan" di bawah):
     * baris yang dihapus dari halaman ikut terhapus, baris baru dibuat.
     */
    public function subObjekSimpan(Request $request, int $lhpId): RedirectResponse
    {
        $lhp = LhpBpkRiLhp::findOrFail($lhpId);

        $this->normalisasiRupiah($request, ['sub_objek.*.temuan.*.nilai_temuan']);

        $data = $request->validate([
            'sub_objek' => ['nullable', 'array'],
            'sub_objek.*.id' => ['nullable', 'integer'],
            'sub_objek.*.nama_sub_objek' => ['required', 'string', 'max:255'],
            'sub_objek.*.temuan' => ['nullable', 'array'],
            'sub_objek.*.temuan.*.id' => ['nullable', 'integer'],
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

                $this->sinkronTemuan($subObjek, $baris['temuan'] ?? []);
            }

            $lhp->subObjeks()->whereNotIn('id', $dipertahankan)->delete();
        });

        LhpBpkRiTemuanRekomendasi::hapusBerkasYatim();

        return redirect()->route('lhp-bpk-ri.sub-objek', $lhp->id)
            ->with('success', 'Data Sub Objek Pemeriksaan berhasil disimpan!');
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
        return collect($data)->except(['anggota', 'lhp', 'temuan'])->all();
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
            $temuan = is_array($temuan) ? $temuan : [];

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
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rulesMatriks(Request $request): array
    {
        $rules = [
            'temuan' => ['nullable', 'array'],
            'temuan.*.lhp' => ['required', Rule::in(array_map('strval', array_keys((array) $request->input('lhp', []))))],
            'temuan.*.judul_temuan' => ['required', 'string', 'max:255'],
            'temuan.*.jumlah_temuan' => ['nullable', 'integer', 'min:0'],
            'temuan.*.nilai_temuan' => ['required', 'numeric', 'min:0'],
            'temuan.*.rekomendasi' => ['nullable', 'array'],
            'temuan.*.rekomendasi.*.uraian_rekomendasi' => ['required', 'string'],
            'temuan.*.rekomendasi.*.jumlah_rekomendasi' => ['nullable', 'integer', 'min:0'],
            'temuan.*.rekomendasi.*.nilai_rekomendasi' => ['required', 'numeric', 'min:0'],
            'temuan.*.rekomendasi.*.opd_id' => ['nullable', 'exists:opds,id'],
            'temuan.*.rekomendasi.*.tindak_lanjut' => ['nullable', 'string'],
            'temuan.*.rekomendasi.*.status' => ['nullable', Rule::in(array_keys(LhpBpkRiTemuanRekomendasi::STATUS))],
            'temuan.*.rekomendasi.*.kesimpulan' => ['nullable', 'string'],
            'temuan.*.rekomendasi.*.nilai_penyetoran' => ['nullable', 'numeric', 'min:0'],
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
            'temuan.*.rekomendasi.*.uraian_rekomendasi' => 'Uraian Rekomendasi',
            'temuan.*.rekomendasi.*.nilai_rekomendasi' => 'Nilai Rekomendasi',
            'temuan.*.rekomendasi.*.status' => 'Hasil Pemantauan',
            'temuan.*.rekomendasi.*.opd_id' => 'OPD Penanggung Jawab',
            'berkas_matriks.*.*.*.berkas.*' => 'Berkas Tindak Lanjut',
            'berkas_matriks.*.*.*.keterangan' => 'Keterangan Berkas',
        ];
    }

    /**
     * Temuan dari matriks disimpan di satu Sub Objek per LHP (bisa diganti namanya
     * di halaman Sub Objek), beserta rekomendasi & hasil pemantauannya.
     *
     * @param  array<int|string, LhpBpkRiLhp>  $lhpPerBaris
     * @param  array<int, array<string, mixed>>  $barisTemuan
     */
    private function simpanMatriks(array $lhpPerBaris, array $barisTemuan, Request $request): void
    {
        $subObjekPerLhp = [];

        foreach ($barisTemuan as $kunciTemuan => $baris) {
            $lhp = $lhpPerBaris[$baris['lhp']];

            $subObjekPerLhp[$lhp->id] ??= $lhp->subObjeks()->create(['nama_sub_objek' => 'Matriks Pemantauan Tindak Lanjut']);

            $temuan = $subObjekPerLhp[$lhp->id]->temuans()->create([
                'judul_temuan' => $baris['judul_temuan'],
                'jumlah_temuan' => $baris['jumlah_temuan'] ?? 1,
                'nilai_temuan' => $baris['nilai_temuan'],
                'paket_pekerjaan' => '-',
            ]);

            foreach ($baris['rekomendasi'] ?? [] as $kunciRekomendasi => $rekomendasi) {
                $atribut = collect($rekomendasi)->only([
                    'uraian_rekomendasi', 'jumlah_rekomendasi', 'nilai_rekomendasi', 'opd_id', 'tindak_lanjut', 'kesimpulan', 'nilai_penyetoran',
                    ...array_values(LhpBpkRiTemuanRekomendasi::KOLOM_NILAI_STATUS),
                    ...array_values(LhpBpkRiTemuanRekomendasi::KOLOM_JML_STATUS),
                ])->map(fn ($nilai, $kolom) => preg_match('/^(nilai|jml)_/', $kolom) ? ($nilai ?? 0) : $nilai)->all();

                $baru = $temuan->rekomendasis()->create([
                    ...$atribut,
                    'jumlah_rekomendasi' => $atribut['jumlah_rekomendasi'] ?? 1,
                    'status' => $this->statusDariJml($rekomendasi),
                ]);

                // Kolom 19: berkas tindak lanjut beserta keterangannya.
                $baru->simpanBerkas(
                    (array) $request->file("berkas_matriks.{$kunciTemuan}.{$kunciRekomendasi}", []),
                    (array) $request->input("berkas_matriks.{$kunciTemuan}.{$kunciRekomendasi}", []),
                    $request->user()->id,
                );
            }
        }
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
     * dan baris yang dihapus dari form ikut terhapus beserta sub objek & temuannya.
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

        $st->lhps()->whereNotIn('id', collect($lhpPerBaris)->pluck('id'))->delete();

        return $lhpPerBaris;
    }

    /**
     * @param  array<int, array<string, mixed>>  $barisTemuan
     */
    private function sinkronTemuan(LhpBpkRiSubObjek $subObjek, array $barisTemuan): void
    {
        $dipertahankan = [];

        foreach ($barisTemuan as $baris) {
            $temuan = $this->simpanBaris($subObjek->temuans(), $baris['id'] ?? null, collect($baris)->except('id')->all());
            $dipertahankan[] = $temuan->id;
        }

        $subObjek->temuans()->whereNotIn('id', $dipertahankan)->delete();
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
