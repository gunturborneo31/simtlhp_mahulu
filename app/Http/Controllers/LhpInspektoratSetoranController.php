<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\JenisStatus;
use App\Models\LhpInspektorat;
use App\Models\LhpInspektoratPenanggungJawab;
use App\Models\LhpInspektoratPenanggungJawabSetoran;
use App\Models\LhpInspektoratRekomendasi;
use App\Services\Rupiah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Setoran susulan LHP Inspektorat yang sudah disetujui: pengelola menambah riwayat Nilai Selesai/Setoran
 * beserta dokumen buktinya per penanggung jawab, lalu verifikator menyetujui/menolak setiap setoran baru itu saja.
 * Data LHP lain yang sudah disetujui tidak berubah dan tidak divalidasi ulang.
 */
class LhpInspektoratSetoranController extends Controller
{
    public function index(int $id): View
    {
        $lhp = $this->lhpDisetujui($id);
        $lhp->load([
            'opd',
            'temuans.rekomendasis.jenisStatus',
            'temuans.rekomendasis.penanggungJawabs.setorans.berkasDokumen',
            'temuans.rekomendasis.penanggungJawabs.setorans.pengaju',
            'temuans.rekomendasis.penanggungJawabs.setorans.validator',
        ]);

        return view('lhp_inspektorat.setoran', ['lhp' => $lhp]);
    }

    /**
     * Pengelola mengajukan satu setoran susulan; statusnya Menunggu Verifikasi dan belum dihitung.
     */
    public function store(Request $request, int $id, int $penanggungJawabId): RedirectResponse
    {
        $lhp = $this->lhpDisetujui($id);
        $penanggungJawab = $this->penanggungJawabMilikLhp($lhp, $penanggungJawabId);
        $bag = 'setoran_'.$penanggungJawab->id;

        $this->normalisasiRupiah($request, ['nilai_selesai']);
        $data = $request->validateWithBag($bag, [
            'nilai_selesai' => ['required', 'numeric', 'gt:0'],
            'dokumen' => ['required', 'array'],
            'dokumen.*.berkas' => ['nullable', 'array', 'required_with:dokumen.*.keterangan'],
            'dokumen.*.berkas.*' => ['file', 'max:'.LhpInspektoratRekomendasi::batasDokumenKb(), 'mimes:'.implode(',', LhpInspektoratRekomendasi::EKSTENSI_DOKUMEN)],
            'dokumen.*.keterangan' => ['nullable', 'string', 'max:1000'],
        ], [
            'dokumen.required' => 'Unggah minimal satu dokumen bukti setoran.',
        ], [
            'nilai_selesai' => 'Nilai Setoran',
            'dokumen.*.berkas' => 'Dokumen Bukti',
            'dokumen.*.berkas.*' => 'Dokumen Bukti',
            'dokumen.*.keterangan' => 'Keterangan Dokumen',
        ]);

        $adaBerkas = collect((array) $request->file('dokumen', []))
            ->contains(fn (mixed $kotak): bool => is_array($kotak) && ! empty($kotak['berkas'] ?? []));
        if (! $adaBerkas) {
            throw ValidationException::withMessages(['dokumen' => 'Unggah minimal satu dokumen bukti setoran.'])->errorBag($bag);
        }

        DB::transaction(function () use ($request, $penanggungJawab, $data, $bag): void {
            // Dikunci agar dua pengajuan bersamaan tidak sama-sama lolos pemeriksaan sisa.
            $penanggungJawab = LhpInspektoratPenanggungJawab::whereKey($penanggungJawab->id)->lockForUpdate()->firstOrFail();
            $sisaSen = $this->sen($penanggungJawab->nilai_belum) - $this->sen($penanggungJawab->setorans()->menungguValidasi()->sum('nilai_selesai'));
            if ($this->sen($data['nilai_selesai']) > $sisaSen) {
                throw ValidationException::withMessages([
                    'nilai_selesai' => 'Nilai Setoran melebihi sisa yang belum disetor ('.$this->angka($sisaSen / 100).', sudah dikurangi setoran yang menunggu verifikasi).',
                ])->errorBag($bag);
            }

            $setoran = $penanggungJawab->setorans()->create([
                'nilai_selesai' => $data['nilai_selesai'],
                'status_validasi' => LhpInspektoratPenanggungJawabSetoran::STATUS_MENUNGGU_VALIDASI,
                'diajukan_oleh' => $request->user()->id,
                'diajukan_at' => now(),
            ]);

            foreach ((array) $request->file('dokumen', []) as $kunci => $kotak) {
                $keterangan = trim((string) $request->input("dokumen.$kunci.keterangan", '')) ?: null;

                foreach ((array) ($kotak['berkas'] ?? []) as $file) {
                    $penanggungJawab->documents()->create([
                        'document_type' => Document::JENIS_PENANGGUNG_JAWAB,
                        'lhp_inspektorat_penanggung_jawab_setoran_id' => $setoran->id,
                        'file_name' => $file->getClientOriginalName(),
                        'keterangan' => $keterangan,
                        'file_path' => $file->store('lhp-dokumen'),
                        'mime_type' => $file->getClientMimeType(),
                        'file_size' => $file->getSize(),
                        'disk' => 'local',
                        'created_by' => $request->user()->id,
                    ]);
                }
            }
        });

        return redirect()->to(route('lhp-inspektorat.setoran.index', $lhp->id).'#pj-'.$penanggungJawab->id)
            ->with('success', 'Setoran untuk '.$penanggungJawab->nama.' berhasil diajukan dan menunggu verifikasi.');
    }

    /**
     * Pengelola membatalkan setoran susulan yang belum disetujui (menunggu atau ditolak).
     */
    public function destroy(int $id, int $setoranId): RedirectResponse
    {
        $lhp = $this->lhpDisetujui($id);
        $setoran = $this->setoranMilikLhp($lhp, $setoranId);

        abort_unless($setoran->bisaDibatalkan(), 403);

        DB::transaction(function () use ($setoran): void {
            Storage::delete($setoran->berkasDokumen()->pluck('file_path')->all());
            $setoran->berkasDokumen()->delete();
            $setoran->delete();
        });

        return redirect()->to(route('lhp-inspektorat.setoran.index', $lhp->id).'#pj-'.$setoran->lhp_inspektorat_penanggung_jawab_id)
            ->with('success', 'Setoran susulan berhasil dibatalkan.');
    }

    /**
     * Verifikator menyetujui/menolak satu setoran susulan. Setoran yang disetujui langsung dihitung
     * ke Nilai Selesai/Setoran penanggung jawab, nominal temuan, dan rekap LHP.
     */
    public function validasi(Request $request, int $id, int $setoranId): RedirectResponse
    {
        $lhp = $this->lhpDisetujui($id);
        $setoran = $this->setoranMilikLhp($lhp, $setoranId);

        abort_unless($setoran->status_validasi === LhpInspektoratPenanggungJawabSetoran::STATUS_MENUNGGU_VALIDASI, 403);

        $data = $request->validateWithBag('validasi_'.$setoran->id, [
            'status' => ['required', 'in:setuju,tolak'],
            'keterangan_validasi' => ['nullable', 'required_if:status,tolak', 'string', 'max:1000'],
            'ubah_kategori' => ['nullable', 'boolean'],
        ], [
            'keterangan_validasi.required_if' => 'Isi keterangan alasan penolakan setoran.',
        ]);

        $kategoriBaru = DB::transaction(function () use ($request, $lhp, $setoran, $data): ?string {
            $setoran = LhpInspektoratPenanggungJawabSetoran::whereKey($setoran->id)->lockForUpdate()->firstOrFail();
            abort_unless($setoran->status_validasi === LhpInspektoratPenanggungJawabSetoran::STATUS_MENUNGGU_VALIDASI, 403);

            $setoran->update([
                'status_validasi' => $data['status'],
                'keterangan_validasi' => $data['keterangan_validasi'] ?? null,
                'divalidasi_oleh' => $request->user()->id,
                'divalidasi_at' => now(),
            ]);

            if ($data['status'] === LhpInspektoratPenanggungJawabSetoran::STATUS_SETUJU) {
                $penanggungJawab = $setoran->penanggungJawab;
                $penanggungJawab->hitungUlangSetoran();
                $penanggungJawab->temuan->perbaruiNominalDariPenanggungJawab();
                $kategoriBaru = $request->boolean('ubah_kategori') ? $this->sesuaikanKategori($penanggungJawab->rekomendasi()->first()) : null;
                $lhp->hitungUlangRekap();
            }

            return $kategoriBaru ?? null;
        });

        return redirect()->to(route('lhp-inspektorat.setoran.index', $lhp->id).'#pj-'.$setoran->lhp_inspektorat_penanggung_jawab_id)
            ->with('success', $data['status'] === LhpInspektoratPenanggungJawabSetoran::STATUS_SETUJU
                ? 'Setoran disetujui dan sudah dihitung ke Nilai Selesai/Setoran.'.($kategoriBaru ? " Kategori rekomendasi diubah menjadi {$kategoriBaru}." : '')
                : 'Setoran ditolak. Pengelola dapat membatalkan lalu mengajukan setoran yang benar.');
    }

    /**
     * Verifikator menyesuaikan Kategori rekomendasi yang tertinggal dari setorannya. LHP yang sudah Setuju tidak bisa
     * diedit, jadi hanya Kategori ini yang berubah dan hanya ke kategori yang sejalan dengan setoran.
     */
    public function kategori(int $id, int $rekomendasiId): RedirectResponse
    {
        $lhp = $this->lhpDisetujui($id);
        $rekomendasi = $lhp->rekomendasis()->findOrFail($rekomendasiId);

        $kategoriBaru = DB::transaction(function () use ($lhp, $rekomendasi): ?string {
            $kategoriBaru = $this->sesuaikanKategori($rekomendasi);
            $lhp->hitungUlangRekap();

            return $kategoriBaru;
        });

        return redirect()->route('lhp-inspektorat.setoran.index', $lhp->id)
            ->with('success', $kategoriBaru
                ? "Kategori rekomendasi diubah menjadi {$kategoriBaru}."
                : 'Kategori rekomendasi sudah sejalan dengan setorannya.');
    }

    /**
     * @return string|null kode Kategori baru, atau null bila tidak berubah
     */
    private function sesuaikanKategori(?LhpInspektoratRekomendasi $rekomendasi): ?string
    {
        $kode = $rekomendasi?->kategoriSeharusnya();
        if ($kode === null) {
            return null;
        }

        $rekomendasi->update(['jenis_status_id' => JenisStatus::where('kode_status', $kode)->firstOrFail()->id]);

        return $kode;
    }

    private function lhpDisetujui(int $id): LhpInspektorat
    {
        $lhp = LhpInspektorat::findOrFail($id);

        abort_unless($lhp->status === LhpInspektorat::STATUS_SETUJU, 403, 'Setoran susulan hanya untuk LHP yang sudah disetujui.');

        return $lhp;
    }

    private function penanggungJawabMilikLhp(LhpInspektorat $lhp, int $penanggungJawabId): LhpInspektoratPenanggungJawab
    {
        return LhpInspektoratPenanggungJawab::whereIn('lhp_inspektorat_temuan_id', $lhp->temuans()->select('id'))
            ->findOrFail($penanggungJawabId);
    }

    private function setoranMilikLhp(LhpInspektorat $lhp, int $setoranId): LhpInspektoratPenanggungJawabSetoran
    {
        return LhpInspektoratPenanggungJawabSetoran::whereIn(
            'lhp_inspektorat_penanggung_jawab_id',
            LhpInspektoratPenanggungJawab::whereIn('lhp_inspektorat_temuan_id', $lhp->temuans()->select('id'))->select('id')
        )->findOrFail($setoranId);
    }

    private function sen(mixed $angka): int
    {
        return (int) round((float) $angka * 100);
    }

    private function angka(float $angka): string
    {
        return Rupiah::format($angka);
    }
}
