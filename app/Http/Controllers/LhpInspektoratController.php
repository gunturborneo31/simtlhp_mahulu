<?php

namespace App\Http\Controllers;

use App\Models\BidangWilayahKerja;
use App\Models\Document;
use App\Models\JenisKerugian;
use App\Models\JenisPengawasan;
use App\Models\JenisStatus;
use App\Models\LhpInspektorat;
use App\Models\LhpInspektoratPenanggungJawab;
use App\Models\LhpInspektoratPenanggungJawabSetoran;
use App\Models\LhpInspektoratRekomendasi;
use App\Models\LhpInspektoratTemuan;
use App\Models\LhpSubmission;
use App\Models\Opd;
use App\Models\Penomoran;
use App\Models\Rekomendasi;
use App\Models\Temuan;
use App\Services\Rupiah;
use App\Services\VersiData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LhpInspektoratController extends Controller
{
    public function index(Request $request): View
    {
        $tahunAktif = $this->tahunAktif($request);
        $tahunTerpilih = $request->query('tahun', (string) $tahunAktif);

        if ($tahunTerpilih !== 'semua') {
            $validated = $request->validate([
                'tahun' => ['sometimes', 'integer', 'between:2000,2100'],
            ]);
            $tahunTerpilih = (int) ($validated['tahun'] ?? $tahunAktif);
        }

        $kueriLhp = LhpInspektorat::with(['jenisPengawasan', 'opd', 'temuans.rekomendasis.rekomendasi', 'temuans.rekomendasis.jenisStatus', 'temuans.rekomendasis.jenisKerugian', 'temuans.rekomendasis.tpgrs', 'temuans.rekomendasis.berkasDokumen']);

        if ($tahunTerpilih !== 'semua') {
            $kueriLhp->where('tahun_pemeriksaan', $tahunTerpilih);
        }

        $lhps = $kueriLhp
            ->latest('id')
            ->get();

        $tahunOptions = LhpInspektorat::query()
            ->distinct()
            ->orderByDesc('tahun_pemeriksaan')
            ->pluck('tahun_pemeriksaan')
            ->map(fn ($tahun): int => (int) $tahun);

        if ($tahunTerpilih !== 'semua') {
            $tahunOptions->push($tahunTerpilih);
        }

        return view('lhp_inspektorat.index', [
            'lhps' => $lhps,
            'setoranMenunggu' => LhpInspektoratPenanggungJawabSetoran::jumlahPerLhp(),
            'setoranDitolak' => LhpInspektoratPenanggungJawabSetoran::jumlahPerLhp(LhpInspektoratPenanggungJawabSetoran::STATUS_TOLAK),
            'tahunOptions' => $tahunOptions->unique()->sortDesc()->values(),
            'tahunTerpilih' => $tahunTerpilih,
        ]);
    }

    public function create(): View
    {
        return view('lhp_inspektorat.form', ['lhp' => null, ...$this->formOptions()]);
    }

    /**
     * Menyimpan kepala LHP sekaligus satu atau lebih temuan (tombol "+ Temuan") beserta rekomendasinya.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->isiNomorDariRegister($request);
        $this->normalisasiRupiah($request, ['pagu_anggaran', 'temuan.*.nilai_temuan', 'temuan.*.nilai_selesai', 'temuan.*.nilai_dalam_proses', 'temuan.*.nilai_belum_ditindaklanjuti', 'temuan.*.rekomendasi.*.penanggung_jawab.*.nilai_*', 'temuan.*.rekomendasi.*.penanggung_jawab.*.setoran.*.nilai_selesai']);

        $data = $request->validate(
            [
                ...$this->lhpRules(),
                ...$this->tlhpRules(),
                'temuan' => ['required', 'array', 'min:1'],
                ...$this->temuanRules('temuan.*.'),
                'temuan.*.rekomendasi' => ['required', 'array', 'min:1'],
                ...$this->rekomendasiRules('temuan.*.rekomendasi.*.'),
                ...$this->penanggungJawabRules('temuan.*.rekomendasi.*.'),
                ...$this->tlhpRules('temuan.*.rekomendasi.*.'),
            ],
            $this->pesanTemuan(),
            $this->namaIsianFormLhp(),
        );
        $this->pastikanNomorTerdaftar($data);
        $this->pastikanNominalPenanggungJawab($data['temuan']);
        $this->pastikanSetoranDalamBatas($data['temuan']);

        $lhp = DB::transaction(function () use ($data, $request): LhpInspektorat {
            $lhp = LhpInspektorat::create([
                ...$this->lhpAttributes($data),
                'status' => LhpInspektorat::STATUS_DRAFT,
                'created_by' => $request->user()->id,
            ]);

            $this->simpanBerkasTlhp($lhp, $request);

            foreach ($data['temuan'] as $kunci => $isianTemuan) {
                $this->simpanTemuan($lhp, $isianTemuan, $request, "temuan.$kunci.");
            }

            return $lhp;
        });

        return redirect()->route('lhp-inspektorat.temuan', $lhp->id)
            ->with('success', 'Data LHP Inspektorat berhasil ditambahkan beserta '.count($data['temuan']).' temuan! Temuan lain masih bisa ditambahkan di bawah tanpa mengisi ulang data LHP.');
    }

    public function show(int $id): View
    {
        $lhp = LhpInspektorat::with(['bidangWilayahKerja', 'jenisPengawasan', 'opd', 'berkasTlhp', 'temuans.berkasTlhp', 'temuans.penanggungJawabs.berkasDokumen', 'temuans.temuan', 'temuans.rekomendasis.rekomendasi', 'temuans.rekomendasis.jenisStatus', 'temuans.rekomendasis.jenisKerugian', 'temuans.rekomendasis.berkasDokumen', 'temuans.rekomendasis.berkasTlhp', 'temuans.rekomendasis.penanggungJawabs.berkasDokumen'])
            ->findOrFail($id);

        return view('lhp_inspektorat.show', ['lhp' => $lhp]);
    }

    /**
     * Form Edit memakai tampilan yang sama dengan Tambah LHP: data LHP, Upload LHP, dan semua temuan
     * beserta rekomendasi, Upload TLHP, dan rekapnya langsung tampil dan bisa diubah sekaligus.
     */
    public function edit(int $id): View
    {
        $lhp = $this->lhpYangBisaDiubah($id);
        $lhp->load([
            'berkasTlhp',
            'temuans.berkasTlhp',
            'temuans.rekomendasis.jenisStatus',
            'temuans.rekomendasis.berkasDokumen',
            'temuans.rekomendasis.berkasTlhp',
            'temuans.rekomendasis.penanggungJawabs.berkasDokumenTanpaSetoran',
            'temuans.rekomendasis.penanggungJawabs.setorans.berkasDokumen',
        ]);

        return view('lhp_inspektorat.form', [
            'lhp' => $lhp,
            'versi' => VersiData::inspektorat($lhp),
            'peringatanKategori' => $lhp->temuans->flatMap->rekomendasis
                ->mapWithKeys(fn (LhpInspektoratRekomendasi $rekomendasi): array => [$rekomendasi->id => $rekomendasi->peringatanKategori()]),
            ...$this->formOptions($lhp),
        ]);
    }

    /**
     * Menyimpan form Edit. Bila form memuat bagian temuan (_kelola_temuan), temuan & rekomendasi
     * disinkronkan: yang ada diubah, yang baru ditambah, dan yang dibuang dari form dihapus.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);
        $this->isiNomorDariRegister($request, $lhp);
        $kelolaTemuan = $request->boolean('_kelola_temuan');

        $this->normalisasiRupiah($request, ['pagu_anggaran', 'temuan.*.nilai_temuan', 'temuan.*.nilai_selesai', 'temuan.*.nilai_dalam_proses', 'temuan.*.nilai_belum_ditindaklanjuti', 'temuan.*.rekomendasi.*.penanggung_jawab.*.nilai_*', 'temuan.*.rekomendasi.*.penanggung_jawab.*.setoran.*.nilai_selesai']);

        $aturan = $this->lhpRules($lhp);
        if ($kelolaTemuan) {
            $aturan = [
                ...$aturan,
                ...$this->tlhpRules(),
                'hapus_berkas' => ['nullable', 'array'],
                'hapus_berkas.*' => ['integer'],
                'keterangan_berkas' => ['nullable', 'array'],
                'keterangan_berkas.*' => ['nullable', 'string', 'max:1000'],
                'temuan' => ['required', 'array', 'min:1'],
                'temuan.*.id' => ['nullable', 'integer', 'distinct', Rule::in($lhp->temuans()->pluck('id')->all())],
                ...$this->temuanRules('temuan.*.'),
                'temuan.*.rekomendasi' => ['required', 'array', 'min:1'],
                'temuan.*.rekomendasi.*.id' => ['nullable', 'integer', 'distinct', Rule::in($lhp->rekomendasis()->pluck('lhp_inspektorat_rekomendasis.id')->all())],
                ...$this->rekomendasiRules('temuan.*.rekomendasi.*.'),
                ...$this->penanggungJawabRules('temuan.*.rekomendasi.*.'),
                'temuan.*.rekomendasi.*.penanggung_jawab.*.id' => ['nullable', 'integer', 'distinct', Rule::in(
                    LhpInspektoratPenanggungJawab::whereIn('lhp_inspektorat_temuan_id', $lhp->temuans()->select('id'))->pluck('id')->all()
                )],
                'temuan.*.rekomendasi.*.penanggung_jawab.*.setoran.*.id' => ['nullable', 'integer', 'distinct', Rule::in(
                    LhpInspektoratPenanggungJawabSetoran::whereIn(
                        'lhp_inspektorat_penanggung_jawab_id',
                        LhpInspektoratPenanggungJawab::whereIn('lhp_inspektorat_temuan_id', $lhp->temuans()->select('id'))->select('id')
                    )->pluck('id')->all()
                )],
                ...$this->tlhpRules('temuan.*.rekomendasi.*.'),
            ];
        }

        $data = $request->validate($aturan, $this->pesanTemuan(), $this->namaIsianFormLhp());
        $this->pastikanNomorTerdaftar($data);
        if ($kelolaTemuan) {
            $this->pastikanNominalPenanggungJawab($data['temuan']);
            $this->pastikanSetoranDalamBatas($data['temuan']);
        }

        DB::transaction(function () use ($lhp, $data, $request, $kelolaTemuan): void {
            LhpInspektorat::whereKey($lhp->id)->lockForUpdate()->first();
            VersiData::pastikanSama($request, VersiData::inspektorat($lhp));

            $lhp->update([...$this->lhpAttributes($data), 'updated_by' => $request->user()->id]);

            if ($kelolaTemuan) {
                $this->sinkronkanTemuan($lhp, $data, $request);
            }
        });

        return redirect()->route('lhp-inspektorat.index')
            ->with('success', 'Data LHP Inspektorat berhasil diubah!');
    }

    public function destroy(int $id): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);

        Storage::delete($lhp->rekomendasis()->whereNotNull('dokumen_path')->pluck('dokumen_path')->all());
        $this->hapusDokumen(Document::where('documentable_type', (new LhpInspektoratRekomendasi)->getMorphClass())
            ->whereIn('documentable_id', $lhp->rekomendasis()->select('lhp_inspektorat_rekomendasis.id')));
        $this->hapusDokumen(Document::where('documentable_type', (new LhpInspektoratPenanggungJawab)->getMorphClass())
            ->whereIn('documentable_id', LhpInspektoratPenanggungJawab::whereIn('lhp_inspektorat_temuan_id', $lhp->temuans()->select('id'))->select('id')));
        $this->hapusDokumen($lhp->documents());
        $this->hapusDokumen(Document::where('documentable_type', (new LhpInspektoratTemuan)->getMorphClass())
            ->whereIn('documentable_id', $lhp->temuans()->select('id')));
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

        $tidakCocok = $lhp->temuans()->get()->filter(function (LhpInspektoratTemuan $temuan): bool {
            $penanggungJawab = $temuan->penanggungJawabUang()->get();

            return $penanggungJawab->isNotEmpty()
                && $this->dalamSen($penanggungJawab->sum('nilai_temuan')) !== $this->dalamSen($temuan->nilai_temuan);
        })->pluck('judul_temuan');

        if ($tidakCocok->isNotEmpty()) {
            return redirect()->route('lhp-inspektorat.index')
                ->with('error', 'Total Nilai Temuan penanggung jawab rekomendasi Uang belum sama dengan Nilai Temuan pada: '.$tidakCocok->map(fn (string $judul): string => '"'.Str::limit($judul, 60).'"')->join(', ').'. Perbaiki lewat Edit LHP sebelum diajukan.');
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
        $lhp = LhpInspektorat::with(['opd', 'berkasTlhp', 'temuans.berkasTlhp', 'temuans.penanggungJawabs.berkasDokumen', 'temuans.temuan', 'temuans.rekomendasis.rekomendasi', 'temuans.rekomendasis.jenisStatus', 'temuans.rekomendasis.jenisKerugian', 'temuans.rekomendasis.berkasDokumen', 'temuans.rekomendasis.berkasTlhp', 'temuans.rekomendasis.penanggungJawabs.berkasDokumen'])->findOrFail($id);

        abort_unless($this->bisaDiubah($lhp), 403);

        return view('lhp_inspektorat.temuan', ['lhp' => $lhp, ...$this->formOptions($lhp)]);
    }

    public function temuanStore(Request $request, int $id): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);

        $this->normalisasiRupiah($request, ['nilai_temuan', 'nilai_selesai', 'nilai_dalam_proses', 'nilai_belum_ditindaklanjuti']);
        $data = $request->validate([...$this->temuanRules(), ...$this->rekomendasiBaruRules(), ...$this->tlhpRules()], [], $this->namaIsianTlhp('', 'TLHP Temuan'));

        DB::transaction(function () use ($lhp, $data, $request): void {
            $temuan = $this->simpanTemuan($lhp, $data, $request);
            $this->simpanBerkasTlhp($temuan, $request);
        });

        return redirect()->route('lhp-inspektorat.temuan', $lhp->id)
            ->with('success', 'Data Temuan berhasil ditambahkan!');
    }

    public function temuanUpdate(Request $request, int $id, int $temuanId): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);
        $temuan = $lhp->temuans()->findOrFail($temuanId);

        $this->normalisasiRupiah($request, ['nilai_temuan', 'nilai_selesai', 'nilai_dalam_proses', 'nilai_belum_ditindaklanjuti']);
        $data = $request->validate($this->temuanRules());
        VersiData::pastikanSama($request, VersiData::baris($temuan));

        $penanggungJawabUang = $temuan->penanggungJawabUang();
        $totalPenanggungJawab = (float) $penanggungJawabUang->sum('nilai_temuan');
        if ($penanggungJawabUang->exists() && $this->dalamSen($totalPenanggungJawab) !== $this->dalamSen($data['nilai_temuan'])) {
            throw ValidationException::withMessages([
                'nilai_temuan' => 'Nilai Temuan harus sama dengan total Nilai Temuan penanggung jawab (Rp '.$this->rupiah($totalPenanggungJawab).'). Ubah nilai beserta daftar penanggung jawabnya lewat Edit LHP.',
            ]);
        }

        $isian = $this->isianTemuan($data);
        if ($temuan->penanggungJawabs()->exists()) {
            $isian = [...$isian, ...$this->rekapNominalPenanggungJawab($temuan)];
        }

        $temuan->update($isian);
        $lhp->hitungUlangRekap();

        return redirect()->route('lhp-inspektorat.temuan', $lhp->id)
            ->with('success', 'Data Temuan berhasil diubah!');
    }

    public function temuanDestroy(int $id, int $temuanId): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);
        $temuan = $lhp->temuans()->findOrFail($temuanId);

        $this->hapusTemuan($temuan);
        $lhp->hitungUlangRekap();

        return redirect()->route('lhp-inspektorat.temuan', $lhp->id)
            ->with('success', 'Data Temuan berhasil dihapus!');
    }

    public function rekomendasiStore(Request $request, int $id, int $temuanId): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);
        $temuan = $lhp->temuans()->findOrFail($temuanId);

        $data = $request->validate($this->rekomendasiRules(), [], ['dokumen.*' => 'Dokumen']);

        $this->simpanRekomendasi($temuan, $data, $request->file('dokumen'), $request->user()->id);
        $lhp->hitungUlangRekap();

        return redirect()->route('lhp-inspektorat.temuan', $lhp->id)
            ->with('success', 'Data Rekomendasi berhasil ditambahkan!');
    }

    public function rekomendasiUpdate(Request $request, int $id, int $rekomendasiId): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);
        $baris = $lhp->rekomendasis()->findOrFail($rekomendasiId);

        $data = $request->validate($this->rekomendasiRules(), [], ['dokumen.*' => 'Dokumen']);

        VersiData::pastikanSama($request, VersiData::baris($baris));

        $this->ubahRekomendasi($baris, $data, $request->file('dokumen'), $request->user()->id);
        // Jenis Uang/Administrasi menentukan penanggung jawab mana yang dihitung ke nominal temuan.
        $this->perbaruiNominalDariPenanggungJawab($baris->lhpInspektoratTemuan);
        $lhp->hitungUlangRekap();

        return redirect()->route('lhp-inspektorat.temuan', $lhp->id)
            ->with('success', 'Data Rekomendasi berhasil diubah!');
    }

    public function rekomendasiDestroy(int $id, int $rekomendasiId): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);
        $baris = $lhp->rekomendasis()->findOrFail($rekomendasiId);
        $adaPenanggungJawab = $baris->penanggungJawabs()->exists();

        $this->hapusRekomendasi($baris);
        if ($adaPenanggungJawab) {
            $this->perbaruiNominalDariPenanggungJawab($baris->lhpInspektoratTemuan, true);
        }
        $lhp->hitungUlangRekap();

        return redirect()->route('lhp-inspektorat.temuan', $lhp->id)
            ->with('success', 'Data Rekomendasi berhasil dihapus!');
    }

    /**
     * Menambah kumpulan berkas "Upload LHP" pada LHP (halaman Kelola Temuan & Rekomendasi).
     */
    public function tlhpStore(Request $request, int $id): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);

        $request->validate($this->tlhpRules(), [], $this->namaIsianTlhp());

        $jumlah = $this->simpanBerkasTlhp($lhp, $request);
        if ($jumlah === 0) {
            return back()->withInput()->withErrors(['tlhp' => 'Pilih minimal satu file untuk Upload LHP.']);
        }

        return redirect()->route('lhp-inspektorat.temuan', $lhp->id)
            ->with('success', "{$jumlah} file LHP berhasil diunggah!");
    }

    /**
     * Menambah berkas "Upload TLHP" pada satu temuan (halaman Kelola Temuan & Rekomendasi).
     */
    public function temuanTlhpStore(Request $request, int $id, int $temuanId): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);
        $temuan = $lhp->temuans()->findOrFail($temuanId);

        $request->validate($this->tlhpRules(), [], $this->namaIsianTlhp('', 'TLHP Temuan'));

        $jumlah = $this->simpanBerkasTlhp($temuan, $request);
        if ($jumlah === 0) {
            return back()->withInput()->withErrors(['tlhp' => 'Pilih minimal satu file untuk Upload TLHP temuan.']);
        }

        return redirect()->route('lhp-inspektorat.temuan', $lhp->id)
            ->with('success', "{$jumlah} file TLHP temuan berhasil diunggah!");
    }

    /**
     * Menghapus satu berkas upload milik LHP ini atau milik salah satu temuannya.
     */
    public function tlhpDestroy(int $id, int $dokumenId): RedirectResponse
    {
        $lhp = $this->lhpYangBisaDiubah($id);
        $berkas = $this->berkasMilikLhp($lhp)->findOrFail($dokumenId);

        Storage::delete($berkas->file_path);
        $berkas->delete();

        return redirect()->route('lhp-inspektorat.temuan', $lhp->id)
            ->with('success', 'File berhasil dihapus!');
    }

    public function tlhpUnduh(int $dokumenId): StreamedResponse
    {
        $berkas = $this->berkasTindakLanjut($dokumenId);

        abort_unless(Storage::exists($berkas->file_path), 404);

        return Storage::download($berkas->file_path, $berkas->file_name);
    }

    /**
     * Pratinjau berkas tindak lanjut di browser (PDF/JPG/PNG); format lain diunduh.
     */
    public function tlhpPratinjau(int $dokumenId): StreamedResponse
    {
        $berkas = $this->berkasTindakLanjut($dokumenId);

        abort_unless(Storage::exists($berkas->file_path), 404);

        if (! in_array($berkas->mime_type, Document::MIME_PRATINJAU, true)) {
            return Storage::download($berkas->file_path, $berkas->file_name);
        }

        return Storage::response($berkas->file_path, $berkas->file_name, [
            'Content-Type' => $berkas->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    /**
     * Berkas TLHP (LHP/temuan/rekomendasi), Upload dokumen rekomendasi, atau dokumen penanggung jawab LHP Inspektorat.
     */
    private function berkasTindakLanjut(int $dokumenId): Document
    {
        return Document::where(fn (Builder $query) => $query
            ->where(fn (Builder $tlhp) => $tlhp->where('document_type', Document::JENIS_TLHP)
                ->whereIn('documentable_type', [(new LhpInspektorat)->getMorphClass(), (new LhpInspektoratTemuan)->getMorphClass()]))
            ->orWhere(fn (Builder $rekomendasi) => $rekomendasi->whereIn('document_type', [Document::JENIS_REKOMENDASI, Document::JENIS_TLHP])
                ->where('documentable_type', (new LhpInspektoratRekomendasi)->getMorphClass()))
            ->orWhere(fn (Builder $penanggungJawab) => $penanggungJawab->where('document_type', Document::JENIS_PENANGGUNG_JAWAB)
                ->where('documentable_type', (new LhpInspektoratPenanggungJawab)->getMorphClass())))
            ->findOrFail($dokumenId);
    }

    public function dokumen(int $rekomendasiId): StreamedResponse
    {
        $baris = LhpInspektoratRekomendasi::findOrFail($rekomendasiId);

        if ($baris->dokumen_path) {
            abort_unless(Storage::exists($baris->dokumen_path), 404);

            return Storage::download($baris->dokumen_path);
        }

        $berkas = $baris->berkasDokumen()->firstOrFail();
        abort_unless(Storage::exists($berkas->file_path), 404);

        return Storage::download($berkas->file_path, $berkas->file_name);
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
            'registerOptions' => Penomoran::tersediaUntukLhp($lhp?->id)->orderByDesc('tahun')->orderByDesc('nomor_urut')->get(),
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
     * Nomor & Tanggal LHP yang dipilih dari register selalu diambil dari register, bukan dari ketikan di form.
     */
    private function isiNomorDariRegister(Request $request, ?LhpInspektorat $lhp = null): void
    {
        // Kiriman tanpa isian register tidak melepaskan nomor yang sudah terpasang.
        if (! $request->has('penomoran_id') && $lhp?->penomoran_id) {
            $request->merge(['penomoran_id' => $lhp->penomoran_id]);
        }

        $register = is_numeric($request->input('penomoran_id'))
            ? Penomoran::tersediaUntukLhp($lhp?->id)->find((int) $request->input('penomoran_id'))
            : null;
        if ($register) {
            $request->merge(['nomor_lhp' => $register->nomor, 'tanggal_lhp' => $register->tanggal_terbit->toDateString()]);
        }
    }

    /**
     * LHP yang terbit sejak penomoran lewat aplikasi berlaku wajib memakai nomor dari register.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    private function pastikanNomorTerdaftar(array $data): void
    {
        if (! empty($data['penomoran_id'])) {
            return;
        }

        $tahunMulai = config('penomoran.tahun_mulai');
        if (Carbon::parse($data['tanggal_lhp'])->year >= $tahunMulai || Penomoran::where('nomor', trim($data['nomor_lhp']))->exists()) {
            throw ValidationException::withMessages([
                'penomoran_id' => "LHP tahun {$tahunMulai} ke atas harus memakai nomor dari Register Penomoran. Pilih nomornya pada isian Nomor dari Register; bila belum ada, ajukan lewat menu Penomoran.",
            ]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function lhpRules(?LhpInspektorat $lhp = null): array
    {
        return [
            'penomoran_id' => ['nullable', 'integer', Rule::in(Penomoran::tersediaUntukLhp($lhp?->id)->pluck('id')->all())],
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
            'nomor_st' => ['required', 'string', 'max:255'],
            'tanggal_st' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function temuanRules(string $prefix = ''): array
    {
        return [
            "{$prefix}judul_temuan" => ['required', 'string', 'max:255'],
            "{$prefix}temuan_id" => ['required', 'exists:temuans,id'],
            "{$prefix}nilai_temuan" => ['required', 'numeric', 'min:0'],
            "{$prefix}uraian_ringkas_penyebab" => ['required', 'string'],
            "{$prefix}nilai_selesai" => ['nullable', 'numeric', 'min:0'],
            "{$prefix}nilai_dalam_proses" => ['nullable', 'numeric', 'min:0'],
            "{$prefix}nilai_belum_ditindaklanjuti" => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * Daftar penanggung jawab temuan (opsional): setiap baris berisi nama, nilai temuan, nilai selesai/setoran,
     * dan "Upload dokumen" (beberapa kotak file, masing-masing boleh banyak file dengan satu keterangan).
     * Nilai belum tidak diisi, melainkan dihitung = nilai temuan - nilai selesai/setoran.
     *
     * @return array<string, array<int, mixed>>
     */
    private function penanggungJawabRules(string $prefix = ''): array
    {
        return [
            "{$prefix}penanggung_jawab" => ['nullable', 'array'],
            "{$prefix}penanggung_jawab.*.nama" => ['required', 'string', 'max:255'],
            "{$prefix}penanggung_jawab.*.nilai_temuan" => ['required', 'numeric', 'min:0'],
            "{$prefix}penanggung_jawab.*.nilai_selesai" => ['nullable', 'numeric', 'min:0', "lte:{$prefix}penanggung_jawab.*.nilai_temuan"],
            "{$prefix}penanggung_jawab.*.setoran_dikirim" => ['nullable', 'boolean'],
            "{$prefix}penanggung_jawab.*.setoran" => ['nullable', 'array'],
            "{$prefix}penanggung_jawab.*.setoran.*" => ['array'],
            "{$prefix}penanggung_jawab.*.setoran.*.nilai_selesai" => ['nullable', 'numeric', 'min:0'],
            "{$prefix}penanggung_jawab.*.setoran.*.dokumen" => ['nullable', 'array'],
            "{$prefix}penanggung_jawab.*.setoran.*.dokumen.*.berkas" => ['nullable', 'array', "required_with:{$prefix}penanggung_jawab.*.setoran.*.dokumen.*.keterangan"],
            "{$prefix}penanggung_jawab.*.setoran.*.dokumen.*.berkas.*" => ['file', 'max:'.LhpInspektoratRekomendasi::batasDokumenKb(), 'mimes:'.implode(',', LhpInspektoratRekomendasi::EKSTENSI_DOKUMEN)],
            "{$prefix}penanggung_jawab.*.setoran.*.dokumen.*.keterangan" => ['nullable', 'string', 'max:1000'],
            "{$prefix}penanggung_jawab.*.dokumen" => ['nullable', 'array'],
            "{$prefix}penanggung_jawab.*.dokumen.*.berkas" => ['nullable', 'array', "required_with:{$prefix}penanggung_jawab.*.dokumen.*.keterangan"],
            "{$prefix}penanggung_jawab.*.dokumen.*.berkas.*" => ['file', 'max:'.LhpInspektoratRekomendasi::batasDokumenKb(), 'mimes:'.implode(',', LhpInspektoratRekomendasi::EKSTENSI_DOKUMEN)],
            "{$prefix}penanggung_jawab.*.dokumen.*.keterangan" => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Bila sebuah temuan memiliki penanggung jawab rekomendasi Uang, total Nilai Temuan mereka
     * wajib sama dengan Nilai Temuan temuan. Administrasi tidak ikut pemeriksaan nominal.
     *
     * @param  array<int|string, array<string, mixed>>  $daftarTemuan
     *
     * @throws ValidationException
     */
    private function pastikanNominalPenanggungJawab(array $daftarTemuan): void
    {
        $pesan = [];
        $nomor = 0;

        foreach ($daftarTemuan as $kunci => $isianTemuan) {
            $nomor++;
            $daftar = collect($isianTemuan['rekomendasi'] ?? [])
                ->filter(fn (array $rekomendasi): bool => ($rekomendasi['jenis_rekomendasi'] ?? LhpInspektoratRekomendasi::JENIS_UANG) === LhpInspektoratRekomendasi::JENIS_UANG)
                ->flatMap(fn (array $rekomendasi) => $rekomendasi['penanggung_jawab'] ?? [])
                ->all();
            if ($daftar === []) {
                continue;
            }

            $total = $this->dalamSen(array_sum(array_map(fn (array $baris) => (float) $baris['nilai_temuan'], $daftar)));
            $nilaiTemuan = $this->dalamSen($isianTemuan['nilai_temuan']);

            if ($total !== $nilaiTemuan) {
                $pesan["temuan.$kunci.penanggung_jawab"] = "Temuan $nomor: total Nilai Temuan penanggung jawab (Rp ".$this->rupiah($total / 100).') harus sama dengan Nilai Temuan (Rp '.$this->rupiah($nilaiTemuan / 100).'). Selisih Rp '.$this->rupiah(abs($nilaiTemuan - $total) / 100).'.';
            }
        }

        if ($pesan !== []) {
            throw ValidationException::withMessages($pesan);
        }
    }

    /**
     * The combined settlements for one responsible person cannot exceed their finding amount.
     *
     * @param  array<int|string, array<string, mixed>>  $daftarTemuan
     *
     * @throws ValidationException
     */
    private function pastikanSetoranDalamBatas(array $daftarTemuan): void
    {
        $pesan = [];

        foreach ($daftarTemuan as $kunciTemuan => $temuan) {
            foreach ($temuan['rekomendasi'] ?? [] as $kunciRekomendasi => $rekomendasi) {
                foreach ($rekomendasi['penanggung_jawab'] ?? [] as $kunciPenanggungJawab => $penanggungJawab) {
                    if (array_key_exists('setoran_dikirim', $penanggungJawab)) {
                        $daftarSetoran = $penanggungJawab['setoran'] ?? [];
                    } else {
                        $daftarSetoran = $penanggungJawab['setoran'] ?? [[
                            'nilai_selesai' => $penanggungJawab['nilai_selesai'] ?? 0,
                        ]];
                    }

                    $totalSetoran = array_sum(array_map(
                        fn (array $setoran): int => $this->dalamSen($setoran['nilai_selesai'] ?? 0),
                        $daftarSetoran
                    ));

                    if ($totalSetoran > $this->dalamSen($penanggungJawab['nilai_temuan'])) {
                        $pesan["temuan.$kunciTemuan.rekomendasi.$kunciRekomendasi.penanggung_jawab.$kunciPenanggungJawab.setoran"] =
                            'Total Nilai Selesai/Setoran tidak boleh melebihi Nilai Temuan penanggung jawab.';
                    }
                }
            }
        }

        if ($pesan !== []) {
            throw ValidationException::withMessages($pesan);
        }
    }

    /**
     * Replaces responsible persons and synchronizes their settlement history and evidence.
     *
     * @param  array<int|string, array<string, mixed>>  $daftar
     * @param  string  $awalanFile  awalan kunci file rekomendasi di request, mis. "temuan.0.rekomendasi.1."
     */
    private function simpanPenanggungJawab(LhpInspektoratRekomendasi $rekomendasi, array $daftar, Request $request, string $awalanFile): void
    {
        $ada = $rekomendasi->penanggungJawabs()->get()->keyBy('id');
        $idDipertahankan = collect($daftar)->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();
        $ada->except($idDipertahankan)->each(fn (LhpInspektoratPenanggungJawab $penanggungJawab) => $this->hapusPenanggungJawab($penanggungJawab));

        foreach ($daftar as $i => $baris) {
            $isian = [
                'nama' => $baris['nama'],
                'nilai_temuan' => $baris['nilai_temuan'],
                'nilai_selesai' => 0,
                'nilai_belum' => $baris['nilai_temuan'],
            ];

            if (empty($baris['id'])) {
                $penanggungJawab = $rekomendasi->penanggungJawabs()->create([...$isian, 'lhp_inspektorat_temuan_id' => $rekomendasi->lhp_inspektorat_temuan_id]);
            } else {
                $penanggungJawab = $ada->get((int) $baris['id']) ?? abort(422, 'Penanggung jawab tidak termasuk dalam rekomendasi ini.');
                $penanggungJawab->update($isian);
            }

            $this->simpanBerkasTlhp($penanggungJawab, $request, "{$awalanFile}penanggung_jawab.$i.dokumen", Document::JENIS_PENANGGUNG_JAWAB);
            $daftarSetoran = array_key_exists('setoran_dikirim', $baris)
                ? ($baris['setoran'] ?? [])
                : ($baris['setoran'] ?? [['nilai_selesai' => $baris['nilai_selesai'] ?? 0]]);
            $setoranAda = $penanggungJawab->setorans()->get()->keyBy('id');
            $idSetoranDipertahankan = collect($daftarSetoran)->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();
            $setoranAda->except($idSetoranDipertahankan)->each(fn (LhpInspektoratPenanggungJawabSetoran $setoran) => $this->hapusSetoran($setoran));

            foreach ($daftarSetoran as $j => $isianSetoran) {
                $kunciDokumen = "{$awalanFile}penanggung_jawab.$i.setoran.$j.dokumen";
                $berkasSetoran = (array) $request->file($kunciDokumen, []);
                $adaBerkasSetoran = collect($berkasSetoran)->contains(fn (mixed $dokumen): bool => is_array($dokumen) && ! empty($dokumen['berkas'] ?? []));
                $adaNilaiSetoran = trim((string) ($isianSetoran['nilai_selesai'] ?? '')) !== '';

                if (empty($isianSetoran['id']) && ! $adaNilaiSetoran && ! $adaBerkasSetoran) {
                    continue;
                }

                $nilaiSetoran = $isianSetoran['nilai_selesai'] ?? 0;
                if (empty($isianSetoran['id'])) {
                    $setoran = $penanggungJawab->setorans()->create(['nilai_selesai' => $nilaiSetoran]);
                } else {
                    $setoran = $setoranAda->get((int) $isianSetoran['id'])
                        ?? abort(422, 'Setoran tidak termasuk dalam penanggung jawab ini.');
                    $setoran->update(['nilai_selesai' => $nilaiSetoran]);
                }

                $this->simpanBerkasTlhp(
                    $penanggungJawab,
                    $request,
                    $kunciDokumen,
                    Document::JENIS_PENANGGUNG_JAWAB,
                    ['lhp_inspektorat_penanggung_jawab_setoran_id' => $setoran->id]
                );
            }

            $penanggungJawab->hitungUlangSetoran();
        }
    }

    private function hapusSetoran(LhpInspektoratPenanggungJawabSetoran $setoran): void
    {
        $this->hapusDokumen($setoran->berkasDokumen());
        $setoran->delete();
    }

    /**
     * Menyimpan isian bagian dalam satu rekomendasi dari form Tambah/Edit LHP: daftar penanggung jawab dan "Upload TLHP".
     *
     * @param  array<string, mixed>  $data
     * @param  string  $awalanFile  awalan kunci rekomendasi di request, mis. "temuan.0.rekomendasi.1."
     */
    private function simpanIsiRekomendasi(LhpInspektoratRekomendasi $rekomendasi, array $data, Request $request, string $awalanFile): void
    {
        $this->simpanPenanggungJawab($rekomendasi, $data['penanggung_jawab'] ?? [], $request, $awalanFile);
        $this->simpanBerkasTlhp($rekomendasi, $request, "{$awalanFile}tlhp");
    }

    /**
     * Nominal tindak lanjut temuan = total kolom penanggung jawab semua rekomendasinya (lihat KOLOM_REKAP_TEMUAN).
     * Temuan yang tidak pernah memiliki penanggung jawab tetap memakai nominal tersimpannya.
     */
    private function perbaruiNominalDariPenanggungJawab(LhpInspektoratTemuan $temuan, bool $pernahAdaPenanggungJawab = false): void
    {
        if ($pernahAdaPenanggungJawab || $temuan->penanggungJawabs()->exists()) {
            $temuan->update($this->rekapNominalPenanggungJawab($temuan));
        }
    }

    /**
     * Nominal tindak lanjut temuan yang memiliki penanggung jawab, dari total kolom penanggung jawab rekomendasi Uang:
     * Selesai = total Nilai Temuan, Dalam Proses = total Nilai Selesai/Setoran, Belum = total Nilai Belum.
     *
     * @return array<string, float>
     */
    private function rekapNominalPenanggungJawab(LhpInspektoratTemuan $temuan): array
    {
        return collect(LhpInspektoratPenanggungJawab::KOLOM_REKAP_TEMUAN)
            ->map(fn (string $kolomPenanggungJawab) => $this->dalamSen($temuan->penanggungJawabUang()->sum($kolomPenanggungJawab)) / 100)
            ->all();
    }

    private function dalamSen(mixed $angka): int
    {
        return (int) round((float) $angka * 100);
    }

    private function rupiah(float|int $angka): string
    {
        return Rupiah::format($angka);
    }

    /**
     * Kolom temuan dari data tervalidasi; nominal tindak lanjut yang dikosongkan berarti Rp 0.
     * Dengan $isiNominalKosong = false, nominal yang tidak dikirim form (Edit LHP) tidak diubah.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function isianTemuan(array $data, bool $isiNominalKosong = true): array
    {
        $isian = collect($data)->only(array_keys($this->temuanRules()))->all();

        foreach (array_keys(LhpInspektorat::LABEL_NILAI_TINDAK_LANJUT) as $kolom) {
            if ($isiNominalKosong || array_key_exists($kolom, $isian)) {
                $isian[$kolom] = $isian[$kolom] ?? 0;
            }
        }

        return $isian;
    }

    /**
     * Baris "Upload LHP": setiap baris berisi beberapa file sekaligus dan satu keterangan (semuanya opsional).
     *
     * @return array<string, array<int, mixed>>
     */
    private function tlhpRules(string $prefix = ''): array
    {
        return [
            "{$prefix}tlhp" => ['nullable', 'array'],
            "{$prefix}tlhp.*.berkas" => ['nullable', 'array', "required_with:{$prefix}tlhp.*.keterangan"],
            "{$prefix}tlhp.*.berkas.*" => ['file', 'max:'.LhpInspektoratRekomendasi::batasDokumenKb(), 'mimes:'.implode(',', LhpInspektoratRekomendasi::EKSTENSI_DOKUMEN)],
            "{$prefix}tlhp.*.keterangan" => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function namaIsianTlhp(string $prefix = '', string $label = 'LHP'): array
    {
        return [
            "{$prefix}tlhp.*.berkas" => "File {$label}",
            "{$prefix}tlhp.*.berkas.*" => "File {$label}",
            "{$prefix}tlhp.*.keterangan" => "Keterangan {$label}",
        ];
    }

    /**
     * Menyimpan semua file dari baris-baris berketerangan ("Upload LHP", "Upload TLHP Temuan", atau
     * "Upload dokumen" penanggung jawab); keterangan baris berlaku untuk setiap file di baris itu.
     *
     * @return int jumlah file yang disimpan
     */
    private function simpanBerkasTlhp(LhpInspektorat|LhpInspektoratTemuan|LhpInspektoratRekomendasi|LhpInspektoratPenanggungJawab $pemilik, Request $request, string $kunciInput = 'tlhp', string $jenis = Document::JENIS_TLHP, array $atributTambahan = []): int
    {
        $jumlah = 0;

        $kunciBaris = array_keys((array) $request->input($kunciInput, []) + (array) $request->file($kunciInput, []));

        foreach ($kunciBaris as $kunci) {
            $keterangan = trim((string) $request->input("$kunciInput.$kunci.keterangan", '')) ?: null;

            foreach ((array) $request->file("$kunciInput.$kunci.berkas", []) as $file) {
                $pemilik->documents()->create([
                    'document_type' => $jenis,
                    'file_name' => $file->getClientOriginalName(),
                    'keterangan' => $keterangan,
                    'file_path' => $file->store($jenis === Document::JENIS_TLHP ? 'lhp-tlhp' : 'lhp-dokumen'),
                    'mime_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                    'disk' => 'local',
                    'created_by' => $request->user()->id,
                    ...$atributTambahan,
                ]);
                $jumlah++;
            }
        }

        return $jumlah;
    }

    /**
     * Berkas "Upload LHP" milik LHP ini, "Upload TLHP" milik temuan dan rekomendasinya, serta "Upload dokumen" milik
     * rekomendasi dan penanggung jawabnya.
     *
     * @return Builder<Document>
     */
    private function berkasMilikLhp(LhpInspektorat $lhp): Builder
    {
        return Document::where(function (Builder $query) use ($lhp): void {
            $query->where(fn (Builder $milikLhp) => $milikLhp->where('document_type', Document::JENIS_TLHP)
                ->where('documentable_type', $lhp->getMorphClass())->where('documentable_id', $lhp->id))
                ->orWhere(fn (Builder $milikTemuan) => $milikTemuan->where('document_type', Document::JENIS_TLHP)
                    ->where('documentable_type', (new LhpInspektoratTemuan)->getMorphClass())
                    ->whereIn('documentable_id', $lhp->temuans()->select('id')))
                ->orWhere(fn (Builder $milikRekomendasi) => $milikRekomendasi->whereIn('document_type', [Document::JENIS_REKOMENDASI, Document::JENIS_TLHP])
                    ->where('documentable_type', (new LhpInspektoratRekomendasi)->getMorphClass())
                    ->whereIn('documentable_id', $lhp->rekomendasis()->select('lhp_inspektorat_rekomendasis.id')))
                ->orWhere(fn (Builder $milikPenanggungJawab) => $milikPenanggungJawab->where('document_type', Document::JENIS_PENANGGUNG_JAWAB)
                    ->where('documentable_type', (new LhpInspektoratPenanggungJawab)->getMorphClass())
                    ->whereIn('documentable_id', LhpInspektoratPenanggungJawab::whereIn('lhp_inspektorat_temuan_id', $lhp->temuans()->select('id'))->select('id')));
        });
    }

    /**
     * Menghapus file fisik lalu baris dokumen dari query yang diberikan.
     *
     * @param  Builder<Document>|HasMany<Document, *>|MorphMany<Document, *>  $query
     */
    private function hapusDokumen(Builder|HasMany|MorphMany $query): void
    {
        Storage::delete($query->pluck('file_path')->all());
        $query->delete();
    }

    /**
     * Pesan validasi khusus form banyak temuan (Tambah & Edit LHP).
     *
     * @return array<string, string>
     */
    private function pesanTemuan(): array
    {
        return [
            'temuan.required' => 'LHP harus memiliki minimal satu temuan.',
            'temuan.*.rekomendasi.required' => 'Setiap temuan harus memiliki minimal satu rekomendasi. Tambahkan rekomendasi atau hapus temuannya.',
        ];
    }

    /**
     * Nama isian yang mudah dibaca untuk pesan validasi form Tambah LHP (banyak temuan).
     *
     * @return array<string, string>
     */
    private function namaIsianTemuanBaru(): array
    {
        return [
            'temuan' => 'Temuan',
            'temuan.*.judul_temuan' => 'Judul Temuan',
            'temuan.*.temuan_id' => 'Kode Temuan',
            'temuan.*.nilai_temuan' => 'Nilai Temuan',
            'temuan.*.uraian_ringkas_penyebab' => 'Uraian Ringkas Penyebab',
            'temuan.*.nilai_selesai' => 'Jumlah Nominal Selesai',
            'temuan.*.nilai_dalam_proses' => 'Jumlah Nominal Dalam Proses',
            'temuan.*.nilai_belum_ditindaklanjuti' => 'Jumlah Nominal Belum Ditindaklanjuti',
            'temuan.*.rekomendasi.*.penanggung_jawab.*.nama' => 'Nama Penanggung Jawab',
            'temuan.*.rekomendasi.*.penanggung_jawab.*.dokumen.*.berkas' => 'Dokumen Penanggung Jawab',
            'temuan.*.rekomendasi.*.penanggung_jawab.*.dokumen.*.berkas.*' => 'Dokumen Penanggung Jawab',
            'temuan.*.rekomendasi.*.penanggung_jawab.*.dokumen.*.keterangan' => 'Keterangan Dokumen Penanggung Jawab',
            'temuan.*.rekomendasi.*.penanggung_jawab.*.nilai_temuan' => 'Nilai Temuan Penanggung Jawab',
            'temuan.*.rekomendasi.*.penanggung_jawab.*.nilai_selesai' => 'Nilai Selesai/Setoran Penanggung Jawab',
            'temuan.*.rekomendasi.*.penanggung_jawab.*.setoran.*.nilai_selesai' => 'Nilai Selesai/Setoran',
            'temuan.*.rekomendasi.*.penanggung_jawab.*.setoran.*.dokumen.*.berkas' => 'Dokumen Setoran',
            'temuan.*.rekomendasi.*.penanggung_jawab.*.setoran.*.dokumen.*.berkas.*' => 'Dokumen Setoran',
            'temuan.*.rekomendasi.*.penanggung_jawab.*.setoran.*.dokumen.*.keterangan' => 'Keterangan Dokumen Setoran',
            'temuan.*.rekomendasi' => 'Rekomendasi',
            'temuan.*.rekomendasi.*.uraian_rekomendasi' => 'Uraian Rekomendasi',
            'temuan.*.rekomendasi.*.rekomendasi_id' => 'Kode Rekomendasi',
            'temuan.*.rekomendasi.*.jenis_status_id' => 'Kategori',
            'temuan.*.rekomendasi.*.jenis_kerugian_id' => 'Jenis Kerugian',
            'temuan.*.rekomendasi.*.dokumen' => 'Dokumen',
            'temuan.*.rekomendasi.*.dokumen.*' => 'Dokumen',
        ];
    }

    /**
     * Semua nama isian form Tambah/Edit LHP untuk pesan validasi.
     *
     * @return array<string, string>
     */
    private function namaIsianFormLhp(): array
    {
        return [...$this->namaIsianTemuanBaru(), ...$this->namaIsianTlhp(), ...$this->namaIsianTlhp('temuan.*.rekomendasi.*.', 'TLHP')];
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
            "{$prefix}jenis_rekomendasi" => ['sometimes', 'required', Rule::in([
                LhpInspektoratRekomendasi::JENIS_UANG,
                LhpInspektoratRekomendasi::JENIS_ADMINISTRASI,
            ])],
            "{$prefix}dokumen_bahan_tl" => ['nullable', 'string'],
            "{$prefix}rekomendasi_id" => ['required', 'exists:rekomendasis,id'],
            "{$prefix}jenis_status_id" => ['required', 'exists:jenis_statuses,id'],
            "{$prefix}jenis_kerugian_id" => ['required', 'exists:jenis_kerugians,id'],
            "{$prefix}dokumen" => ['nullable', 'array'],
            "{$prefix}dokumen.*" => ['file', 'max:'.LhpInspektoratRekomendasi::batasDokumenKb(), 'mimes:'.implode(',', LhpInspektoratRekomendasi::EKSTENSI_DOKUMEN)],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function lhpAttributes(array $data): array
    {
        return collect($data)->only(array_keys($this->lhpRules()))->all();
    }

    /**
     * Menyimpan satu temuan beserta baris-baris rekomendasinya (dan penanggung jawab serta Upload TLHP tiap rekomendasi),
     * lalu memperbarui rekap LHP.
     *
     * @param  array<string, mixed>  $data
     * @param  string  $awalanFile  awalan kunci file di request, mis. "temuan.0." pada form Tambah LHP
     */
    private function simpanTemuan(LhpInspektorat $lhp, array $data, Request $request, string $awalanFile = ''): LhpInspektoratTemuan
    {
        $temuan = $lhp->temuans()->create([
            ...$this->isianTemuan($data),
            'created_by' => $request->user()->id,
        ]);

        foreach ($data['rekomendasi'] as $i => $rekomendasi) {
            $baris = $this->simpanRekomendasi($temuan, $rekomendasi, $request->file("{$awalanFile}rekomendasi.$i.dokumen"), $request->user()->id);
            $this->simpanIsiRekomendasi($baris, $rekomendasi, $request, "{$awalanFile}rekomendasi.$i.");
        }

        $this->perbaruiNominalDariPenanggungJawab($temuan);
        $lhp->hitungUlangRekap();

        return $temuan;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function simpanRekomendasi(LhpInspektoratTemuan $temuan, array $data, mixed $dokumen, int $userId): LhpInspektoratRekomendasi
    {
        $baris = $temuan->rekomendasis()->create([
            'lhp_inspektorat_id' => $temuan->lhp_inspektorat_id,
            'uraian_rekomendasi' => $data['uraian_rekomendasi'],
            'jenis_rekomendasi' => $data['jenis_rekomendasi'] ?? LhpInspektoratRekomendasi::JENIS_UANG,
            'dokumen_bahan_tl' => $data['dokumen_bahan_tl'] ?? null,
            'rekomendasi_id' => $data['rekomendasi_id'],
            'jenis_status_id' => $data['jenis_status_id'],
            'jenis_kerugian_id' => $data['jenis_kerugian_id'],
            'created_by' => $userId,
        ]);

        $this->simpanDokumenUnggahan($baris, $dokumen, Document::JENIS_REKOMENDASI, $userId);

        return $baris;
    }

    /**
     * Menambah berkas "Upload dokumen" milik rekomendasi atau penanggung jawab (satu file atau beberapa sekaligus).
     *
     * @param  UploadedFile|array<int, UploadedFile>|null  $dokumen
     */
    private function simpanDokumenUnggahan(LhpInspektoratRekomendasi|LhpInspektoratPenanggungJawab $pemilik, mixed $dokumen, string $jenis, int $userId): void
    {
        foreach (array_filter(Arr::wrap($dokumen)) as $file) {
            $pemilik->documents()->create([
                'document_type' => $jenis,
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $file->store('lhp-dokumen'),
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
                'disk' => 'local',
                'created_by' => $userId,
            ]);
        }
    }

    /**
     * Sinkronisasi temuan & rekomendasi dari form Edit LHP.
     *
     * @param  array<string, mixed>  $data
     */
    private function sinkronkanTemuan(LhpInspektorat $lhp, array $data, Request $request): void
    {
        $userId = $request->user()->id;

        foreach ($data['keterangan_berkas'] ?? [] as $idBerkas => $keterangan) {
            $this->berkasMilikLhp($lhp)->whereKey((int) $idBerkas)->update(['keterangan' => trim((string) $keterangan) ?: null]);
        }

        $idBerkasDihapus = array_map('intval', $data['hapus_berkas'] ?? []);
        if ($idBerkasDihapus !== []) {
            $this->hapusDokumen($this->berkasMilikLhp($lhp)->whereIn('id', $idBerkasDihapus));
        }
        $this->simpanBerkasTlhp($lhp, $request);

        $temuanAda = $lhp->temuans()->with('rekomendasis')->get()->keyBy('id');
        $idTemuanDipertahankan = collect($data['temuan'])->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();
        $temuanAda->except($idTemuanDipertahankan)->each(fn (LhpInspektoratTemuan $temuan) => $this->hapusTemuan($temuan));

        foreach ($data['temuan'] as $kunci => $isianTemuan) {
            $temuan = empty($isianTemuan['id'])
                ? $lhp->temuans()->create([...$this->isianTemuan($isianTemuan), 'created_by' => $userId])
                : tap($temuanAda->get((int) $isianTemuan['id']))->update($this->isianTemuan($isianTemuan, false));
            $pernahAdaPenanggungJawab = $temuan->penanggungJawabs()->exists();

            $rekomendasiAda = $temuan->rekomendasis()->get()->keyBy('id');
            $idRekomendasiDipertahankan = collect($isianTemuan['rekomendasi'])->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();
            $rekomendasiAda->except($idRekomendasiDipertahankan)->each(fn (LhpInspektoratRekomendasi $baris) => $this->hapusRekomendasi($baris));

            foreach ($isianTemuan['rekomendasi'] as $i => $rekomendasi) {
                $dokumen = $request->file("temuan.$kunci.rekomendasi.$i.dokumen");
                $baris = empty($rekomendasi['id']) ? null : $rekomendasiAda->get((int) $rekomendasi['id']);

                if ($baris === null && ! empty($rekomendasi['id'])) {
                    abort(422, 'Rekomendasi tidak termasuk dalam temuan ini.');
                }

                if ($baris === null) {
                    $baris = $this->simpanRekomendasi($temuan, $rekomendasi, $dokumen, $userId);
                } else {
                    $this->ubahRekomendasi($baris, $rekomendasi, $dokumen, $userId);
                }
                $this->simpanIsiRekomendasi($baris, $rekomendasi, $request, "temuan.$kunci.rekomendasi.$i.");
            }

            $this->perbaruiNominalDariPenanggungJawab($temuan, $pernahAdaPenanggungJawab);
        }

        $lhp->hitungUlangRekap();
    }

    /**
     * Mengubah satu rekomendasi; file yang dipilih ditambahkan ke dokumen yang sudah ada.
     *
     * @param  array<string, mixed>  $data
     * @param  UploadedFile|array<int, UploadedFile>|null  $dokumen
     */
    private function ubahRekomendasi(LhpInspektoratRekomendasi $baris, array $data, mixed $dokumen, int $userId): void
    {
        $isian = collect($data)->only(['uraian_rekomendasi', 'jenis_rekomendasi', 'dokumen_bahan_tl', 'rekomendasi_id', 'jenis_status_id', 'jenis_kerugian_id'])->all();
        $isian['dokumen_bahan_tl'] ??= null;

        $baris->update($isian);
        $this->simpanDokumenUnggahan($baris, $dokumen, Document::JENIS_REKOMENDASI, $userId);
    }

    /**
     * Menghapus rekomendasi beserta semua file dokumen, Upload TLHP, dan penanggung jawabnya
     * (TPGR ikut terhapus lewat foreign key).
     */
    private function hapusRekomendasi(LhpInspektoratRekomendasi $baris): void
    {
        if ($baris->dokumen_path) {
            Storage::delete($baris->dokumen_path);
        }

        $baris->penanggungJawabs()->get()->each(fn (LhpInspektoratPenanggungJawab $penanggungJawab) => $this->hapusPenanggungJawab($penanggungJawab));

        $this->hapusDokumen($baris->documents());
        $baris->delete();
    }

    /**
     * Menghapus temuan beserta rekomendasi, penanggung jawab, dokumen keduanya, dan file Upload TLHP-nya.
     */
    private function hapusTemuan(LhpInspektoratTemuan $temuan): void
    {
        $temuan->rekomendasis()->get()->each(fn (LhpInspektoratRekomendasi $baris) => $this->hapusRekomendasi($baris));
        $temuan->penanggungJawabs()->get()->each(fn (LhpInspektoratPenanggungJawab $penanggungJawab) => $this->hapusPenanggungJawab($penanggungJawab));
        $this->hapusDokumen($temuan->documents());
        $temuan->delete();
    }

    /**
     * Menghapus penanggung jawab beserta file "Upload dokumen"-nya.
     */
    private function hapusPenanggungJawab(LhpInspektoratPenanggungJawab $penanggungJawab): void
    {
        $this->hapusDokumen($penanggungJawab->documents());
        $penanggungJawab->delete();
    }
}
