<?php

namespace App\Http\Controllers;

use App\Models\BidangWilayahKerja;
use App\Models\JenisKerugian;
use App\Models\JenisPengawasan;
use App\Models\JenisStatus;
use App\Models\LhpInspektorat;
use App\Models\LhpInspektoratRekomendasi;
use App\Models\LhpInspektoratTemuan;
use App\Models\LhpSubmission;
use App\Models\Opd;
use App\Models\Rekomendasi;
use App\Models\Temuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LhpInspektoratController extends Controller
{
    public function index(Request $request): View
    {
        $lhps = LhpInspektorat::with(['jenisPengawasan', 'opd', 'temuans.rekomendasis.rekomendasi', 'temuans.rekomendasis.jenisStatus', 'temuans.rekomendasis.jenisKerugian', 'temuans.rekomendasis.tpgrs'])
            ->where('tahun_pemeriksaan', $this->tahunAktif($request))
            ->latest('id')
            ->get();

        return view('lhp_inspektorat.index', ['lhps' => $lhps]);
    }

    public function create(): View
    {
        return view('lhp_inspektorat.form', ['lhp' => null, ...$this->formOptions()]);
    }

    /**
     * Menyimpan kepala LHP sekaligus temuan pertamanya; temuan berikutnya ditambah di halaman Kelola Temuan.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->normalisasiRupiah($request, ['pagu_anggaran', 'nilai_temuan', ...array_keys(LhpInspektorat::LABEL_NILAI_TINDAK_LANJUT)]);

        $data = $request->validate([...$this->lhpRules(), ...$this->temuanRules(), ...$this->rekomendasiBaruRules()]);

        $lhp = DB::transaction(function () use ($data, $request): LhpInspektorat {
            $lhp = LhpInspektorat::create([
                ...$this->lhpAttributes($data),
                'status' => LhpInspektorat::STATUS_DRAFT,
                'created_by' => $request->user()->id,
            ]);

            $this->simpanTemuan($lhp, $data, $request);

            return $lhp;
        });

        return redirect()->route('lhp-inspektorat.temuan', $lhp->id)
            ->with('success', 'Data LHP Inspektorat berhasil ditambahkan! Bila LHP ini memiliki temuan lain, tambahkan di bawah tanpa mengisi ulang data LHP.');
    }

    public function show(int $id): View
    {
        $lhp = LhpInspektorat::with(['bidangWilayahKerja', 'jenisPengawasan', 'opd', 'temuans.temuan', 'temuans.rekomendasis.rekomendasi', 'temuans.rekomendasis.jenisStatus', 'temuans.rekomendasis.jenisKerugian'])
            ->findOrFail($id);

        return view('lhp_inspektorat.show', ['lhp' => $lhp]);
    }

    public function edit(int $id): View
    {
        $lhp = $this->lhpYangBisaDiubah($id);

        return view('lhp_inspektorat.form', ['lhp' => $lhp, ...$this->formOptions($lhp)]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);

        $this->normalisasiRupiah($request, ['pagu_anggaran', ...array_keys(LhpInspektorat::LABEL_NILAI_TINDAK_LANJUT)]);
        $data = $request->validate($this->lhpRules());

        $lhp->update([...$this->lhpAttributes($data), 'updated_by' => $request->user()->id]);

        return redirect()->route('lhp-inspektorat.index')
            ->with('success', 'Data LHP Inspektorat berhasil diubah!');
    }

    public function destroy(int $id): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);

        Storage::delete($lhp->rekomendasis()->whereNotNull('dokumen_path')->pluck('dokumen_path')->all());
        $lhp->delete();

        return redirect()->route('lhp-inspektorat.index')
            ->with('success', 'Data LHP Inspektorat berhasil dihapus!');
    }

    public function ajukan(Request $request, int $id): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);

        if (! $lhp->temuans()->exists()) {
            return redirect()->route('lhp-inspektorat.index')
                ->with('error', 'LHP belum memiliki temuan. Tambahkan minimal satu temuan sebelum diajukan.');
        }

        $tanpaRekomendasi = $lhp->temuans()->doesntHave('rekomendasis')->pluck('judul_temuan');

        if ($tanpaRekomendasi->isNotEmpty()) {
            return redirect()->route('lhp-inspektorat.index')
                ->with('error', 'Temuan berikut belum memiliki rekomendasi: '.$tanpaRekomendasi->map(fn (string $judul): string => '"'.Str::limit($judul, 60).'"')->join(', ').'. Tambahkan minimal satu rekomendasi pada setiap temuan sebelum diajukan.');
        }

        $lhp->update([
            'status' => LhpInspektorat::STATUS_MENUNGGU_VALIDASI,
            'submitted_at' => now(),
        ]);

        LhpSubmission::create([
            'lhp_type' => 'lhp_inspektorat',
            'lhp_id' => $lhp->id,
            'submitted_by' => $request->user()->id,
            'validation_status' => 'menunggu_validasi',
            'submitted_at' => now(),
        ]);

        return redirect()->route('lhp-inspektorat.index')
            ->with('success', 'Data LHP berhasil diajukan!');
    }

    public function validasi(Request $request, int $id): RedirectResponse
    {
        $lhp = LhpInspektorat::findOrFail($id);

        abort_unless($lhp->status === LhpInspektorat::STATUS_MENUNGGU_VALIDASI, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:setuju,tolak'],
            'keterangan_validasi' => ['nullable', 'string', 'max:1000'],
        ]);

        $status = $validated['status'];

        $lhp->update([
            'status' => $status,
            'keterangan_validasi' => $validated['keterangan_validasi'] ?? null,
            'validated_by' => $request->user()->id,
            'validated_at' => now(),
        ]);

        $submission = $lhp->submissions()
            ->where('validation_status', LhpInspektorat::STATUS_MENUNGGU_VALIDASI)
            ->latest('id')
            ->first();

        if ($submission) {
            $submission->update([
                'validated_by' => $request->user()->id,
                'validation_status' => $status,
                'keterangan' => $validated['keterangan_validasi'] ?? null,
                'validated_at' => now(),
            ]);
        } else {
            LhpSubmission::create([
                'lhp_type' => 'lhp_inspektorat',
                'lhp_id' => $lhp->id,
                'submitted_by' => $lhp->created_by,
                'validated_by' => $request->user()->id,
                'validation_status' => $status,
                'keterangan' => $validated['keterangan_validasi'] ?? null,
                'submitted_at' => $lhp->submitted_at ?? now(),
                'validated_at' => now(),
            ]);
        }

        $message = $status === LhpInspektorat::STATUS_SETUJU
            ? 'LHP berhasil disetujui.'
            : 'LHP ditolak untuk diperbaiki.';

        return redirect()->route('validasi.index')
            ->with('success', $message);
    }

    /**
     * Halaman Kelola Temuan: daftar temuan LHP beserta rekomendasinya, dan form tambah temuan.
     */
    public function temuan(int $id): View
    {
        $lhp = LhpInspektorat::with(['opd', 'temuans.temuan', 'temuans.rekomendasis.rekomendasi', 'temuans.rekomendasis.jenisStatus', 'temuans.rekomendasis.jenisKerugian'])->findOrFail($id);

        abort_unless($this->bisaDiubah($lhp), 403);

        return view('lhp_inspektorat.temuan', ['lhp' => $lhp, ...$this->formOptions($lhp)]);
    }

    public function temuanStore(Request $request, int $id): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);

        $this->normalisasiRupiah($request, ['nilai_temuan']);
        $data = $request->validate([...$this->temuanRules(), ...$this->rekomendasiBaruRules()]);

        DB::transaction(fn () => $this->simpanTemuan($lhp, $data, $request));

        return redirect()->route('lhp-inspektorat.temuan', $lhp->id)
            ->with('success', 'Data Temuan berhasil ditambahkan!');
    }

    public function temuanUpdate(Request $request, int $id, int $temuanId): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);
        $temuan = $lhp->temuans()->findOrFail($temuanId);

        $this->normalisasiRupiah($request, ['nilai_temuan']);
        $temuan->update($request->validate($this->temuanRules()));

        return redirect()->route('lhp-inspektorat.temuan', $lhp->id)
            ->with('success', 'Data Temuan berhasil diubah!');
    }

    public function temuanDestroy(int $id, int $temuanId): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);
        $temuan = $lhp->temuans()->findOrFail($temuanId);

        Storage::delete($temuan->rekomendasis()->whereNotNull('dokumen_path')->pluck('dokumen_path')->all());
        $temuan->delete();
        $lhp->hitungUlangRekap();

        return redirect()->route('lhp-inspektorat.temuan', $lhp->id)
            ->with('success', 'Data Temuan berhasil dihapus!');
    }

    public function rekomendasiStore(Request $request, int $id, int $temuanId): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);
        $temuan = $lhp->temuans()->findOrFail($temuanId);

        $data = $request->validate($this->rekomendasiRules());

        $this->simpanRekomendasi($temuan, $data, $request->file('dokumen'), $request->user()->id);
        $lhp->hitungUlangRekap();

        return redirect()->route('lhp-inspektorat.temuan', $lhp->id)
            ->with('success', 'Data Rekomendasi berhasil ditambahkan!');
    }

    public function rekomendasiUpdate(Request $request, int $id, int $rekomendasiId): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);
        $baris = $lhp->rekomendasis()->findOrFail($rekomendasiId);

        $data = $request->validate($this->rekomendasiRules());

        if ($request->hasFile('dokumen')) {
            $dokumenLama = $baris->dokumen_path;
            $data['dokumen_path'] = $request->file('dokumen')->store('lhp-dokumen');
        }

        unset($data['dokumen']);
        $baris->update($data);

        if (isset($dokumenLama)) {
            Storage::delete($dokumenLama);
        }

        $lhp->hitungUlangRekap();

        return redirect()->route('lhp-inspektorat.temuan', $lhp->id)
            ->with('success', 'Data Rekomendasi berhasil diubah!');
    }

    public function rekomendasiDestroy(int $id, int $rekomendasiId): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);
        $baris = $lhp->rekomendasis()->findOrFail($rekomendasiId);

        if ($baris->dokumen_path) {
            Storage::delete($baris->dokumen_path);
        }

        $baris->delete();
        $lhp->hitungUlangRekap();

        return redirect()->route('lhp-inspektorat.temuan', $lhp->id)
            ->with('success', 'Data Rekomendasi berhasil dihapus!');
    }

    public function dokumen(int $rekomendasiId): StreamedResponse
    {
        $baris = LhpInspektoratRekomendasi::findOrFail($rekomendasiId);

        abort_unless($baris->dokumen_path && Storage::exists($baris->dokumen_path), 404);

        return Storage::download($baris->dokumen_path);
    }

    private function tahunAktif(Request $request): int
    {
        return (int) $request->session()->get('tahun_aktif', $request->user()->tahun_aktif ?? now()->year);
    }

    private function bisaDiubah(LhpInspektorat $lhp): bool
    {
        return in_array($lhp->status, [LhpInspektorat::STATUS_DRAFT, LhpInspektorat::STATUS_TOLAK], true);
    }

    private function lhpYangBisaDiubah(int $id): LhpInspektorat
    {
        $lhp = LhpInspektorat::findOrFail($id);

        abort_unless($this->bisaDiubah($lhp), 403);

        return $lhp;
    }

    /**
     * Pilihan dropdown form; master nonaktif disembunyikan kecuali sudah dipakai LHP ini.
     *
     * @return array<string, mixed>
     */
    private function formOptions(?LhpInspektorat $lhp = null): array
    {
        $kerugianTerpakai = $lhp?->rekomendasis()->pluck('jenis_kerugian_id')->all() ?? [];
        $rekomendasiTerpakai = $lhp?->rekomendasis()->pluck('rekomendasi_id')->all() ?? [];

        return [
            'bidangOptions' => BidangWilayahKerja::aktifAtau([$lhp?->bidang_wilayah_kerja_id])->orderBy('name')->pluck('name', 'id'),
            'jenisPengawasanOptions' => JenisPengawasan::aktifAtau([$lhp?->jenis_pengawasan_id])->orderBy('id')->pluck('name', 'id'),
            'opdOptions' => Opd::aktifAtau([$lhp?->opd_id])->orderBy('kode')->get()->pluck('kode_nama', 'id'),
            'temuanOptions' => Temuan::aktifAtau($lhp?->temuans()->pluck('temuan_id')->all() ?? [])->orderBy('kode_kelompok')->orderBy('kode_sub_kelompok')->orderBy('kode_jenis')->get()
                ->mapWithKeys(fn (Temuan $temuan): array => [$temuan->id => $temuan->kode_lengkap.' - '.Str::limit($temuan->deskripsi_jenis, 80)]),
            'rekomendasiOptions' => Rekomendasi::aktifAtau($rekomendasiTerpakai)->orderBy('kode_rekomendasi')->get()
                ->mapWithKeys(fn (Rekomendasi $rekomendasi): array => [$rekomendasi->id => $rekomendasi->kode_rekomendasi.' - '.Str::limit($rekomendasi->uraian, 60)]),
            'kategoriOptions' => JenisStatus::orderBy('id')->get()
                ->mapWithKeys(fn (JenisStatus $status): array => [$status->id => "{$status->kode_status} - {$status->jenis_status}"]),
            'kategoriKode' => JenisStatus::orderBy('id')->pluck('kode_status', 'id'),
            'jenisKerugianOptions' => JenisKerugian::aktifAtau($kerugianTerpakai)->orderBy('id')->pluck('name', 'id'),
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function lhpRules(): array
    {
        return [
            'nomor_lhp' => ['required', 'string', 'max:255'],
            'tanggal_lhp' => ['required', 'date'],
            'judul_laporan' => ['required', 'string', 'max:255'],
            'tahun_pemeriksaan' => ['required', 'integer', 'between:2000,2100'],
            'pagu_anggaran' => ['required', 'numeric', 'min:0'],
            'tahun_anggaran_diawasi' => ['required', 'integer', 'between:2000,2100'],
            'bidang_wilayah_kerja_id' => ['required', 'exists:bidang_wilayah_kerjas,id'],
            'jenis_pengawasan_id' => ['required', 'exists:jenis_pengawasans,id'],
            'jumlah_laporan' => ['required', 'integer', 'min:0'],
            'opd_id' => ['required', 'exists:opds,id'],
            'nilai_selesai' => ['nullable', 'numeric', 'min:0'],
            'nilai_dalam_proses' => ['nullable', 'numeric', 'min:0'],
            'nilai_belum_ditindaklanjuti' => ['nullable', 'numeric', 'min:0'],
            'nomor_st' => ['required', 'string', 'max:255'],
            'tanggal_st' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function temuanRules(): array
    {
        return [
            'judul_temuan' => ['required', 'string', 'max:255'],
            'temuan_id' => ['required', 'exists:temuans,id'],
            'nilai_temuan' => ['required', 'numeric', 'min:0'],
            'uraian_ringkas_penyebab' => ['required', 'string'],
        ];
    }

    /**
     * Baris-baris rekomendasi yang diisi bersama temuan baru (minimal satu).
     *
     * @return array<string, array<int, mixed>>
     */
    private function rekomendasiBaruRules(): array
    {
        return [
            'rekomendasi' => ['required', 'array', 'min:1'],
            ...$this->rekomendasiRules('rekomendasi.*.'),
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rekomendasiRules(string $prefix = ''): array
    {
        return [
            "{$prefix}uraian_rekomendasi" => ['required', 'string'],
            "{$prefix}dokumen_bahan_tl" => ['nullable', 'string'],
            "{$prefix}rekomendasi_id" => ['required', 'exists:rekomendasis,id'],
            "{$prefix}jenis_status_id" => ['required', 'exists:jenis_statuses,id'],
            "{$prefix}jenis_kerugian_id" => ['required', 'exists:jenis_kerugians,id'],
            "{$prefix}dokumen" => ['nullable', 'file', 'max:'.LhpInspektoratRekomendasi::batasDokumenKb(), 'mimes:'.implode(',', LhpInspektoratRekomendasi::EKSTENSI_DOKUMEN)],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function lhpAttributes(array $data): array
    {
        $attributes = collect($data)->only(array_keys($this->lhpRules()))->all();

        // Nominal tindak lanjut boleh dikosongkan; kosong berarti Rp 0.
        foreach (array_keys(LhpInspektorat::LABEL_NILAI_TINDAK_LANJUT) as $kolom) {
            if (array_key_exists($kolom, $attributes)) {
                $attributes[$kolom] ??= 0;
            }
        }

        return $attributes;
    }

    /**
     * Menyimpan satu temuan beserta baris-baris rekomendasinya, lalu memperbarui rekap LHP.
     *
     * @param  array<string, mixed>  $data
     */
    private function simpanTemuan(LhpInspektorat $lhp, array $data, Request $request): LhpInspektoratTemuan
    {
        $temuan = $lhp->temuans()->create([
            ...collect($data)->only(array_keys($this->temuanRules()))->all(),
            'created_by' => $request->user()->id,
        ]);

        foreach ($data['rekomendasi'] as $i => $rekomendasi) {
            $this->simpanRekomendasi($temuan, $rekomendasi, $request->file("rekomendasi.$i.dokumen"), $request->user()->id);
        }

        $lhp->hitungUlangRekap();

        return $temuan;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function simpanRekomendasi(LhpInspektoratTemuan $temuan, array $data, mixed $dokumen, int $userId): void
    {
        $temuan->rekomendasis()->create([
            'lhp_inspektorat_id' => $temuan->lhp_inspektorat_id,
            'uraian_rekomendasi' => $data['uraian_rekomendasi'],
            'dokumen_bahan_tl' => $data['dokumen_bahan_tl'] ?? null,
            'rekomendasi_id' => $data['rekomendasi_id'],
            'jenis_status_id' => $data['jenis_status_id'],
            'jenis_kerugian_id' => $data['jenis_kerugian_id'],
            'dokumen_path' => $dokumen?->store('lhp-dokumen'),
            'created_by' => $userId,
        ]);
    }
}
