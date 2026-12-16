<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Satu temuan di dalam sebuah LHP Inspektorat; memiliki rekomendasi dan rencana aksinya sendiri.
 */
class LhpInspektoratTemuan extends Model
{
    protected $fillable = [
        'lhp_inspektorat_id',
        'judul_temuan',
        'temuan_id',
        'nilai_temuan',
        'uraian_ringkas_penyebab',
        'jumlah_rekomendasi',
        'jumlah_selesai',
        'jumlah_dalam_proses',
        'jumlah_belum_ditindaklanjuti',
        'jumlah_tidak_dapat_ditindaklanjuti',
        'jumlah_sisa',
        'nilai_selesai',
        'nilai_dalam_proses',
        'nilai_belum_ditindaklanjuti',
        'created_by',
    ];

    protected $casts = [
        'nilai_temuan' => 'decimal:2',
        'jumlah_rekomendasi' => 'integer',
        'jumlah_selesai' => 'integer',
        'jumlah_dalam_proses' => 'integer',
        'jumlah_belum_ditindaklanjuti' => 'integer',
        'jumlah_tidak_dapat_ditindaklanjuti' => 'integer',
        'jumlah_sisa' => 'integer',
        'nilai_selesai' => 'decimal:2',
        'nilai_dalam_proses' => 'decimal:2',
        'nilai_belum_ditindaklanjuti' => 'decimal:2',
    ];

    /**
     * Label kolom jumlah rekomendasi per status beserta kode Kategori (Jenis Status) yang dihitung.
     * Kode null berarti dihitung khusus (semua rekomendasi / sisa).
     *
     * @var array<string, array{0: string, 1: ?string}>
     */
    public const LABEL_JUMLAH = [
        'jumlah_rekomendasi' => ['Jumlah Rekomendasi', null],
        'jumlah_selesai' => ['Jumlah Selesai', 'S'],
        'jumlah_dalam_proses' => ['Jumlah Dalam Proses', 'DP'],
        'jumlah_belum_ditindaklanjuti' => ['Jumlah Belum Ditindaklanjuti', 'B'],
        'jumlah_tidak_dapat_ditindaklanjuti' => ['Jumlah Tidak Dapat Ditindak Lanjuti dengan alasan yang Sah', 'TDDAS'],
        'jumlah_sisa' => ['Jumlah Sisa yang belum ditindaklanjuti', null],
    ];

    /**
     * Jumlah rekomendasi per status diturunkan dari Kategori setiap rekomendasi temuan ini.
     */
    public function hitungUlangJumlah(): void
    {
        $perKategori = $this->rekomendasis()
            ->reorder()
            ->join('jenis_statuses', 'jenis_statuses.id', '=', 'lhp_inspektorat_rekomendasis.jenis_status_id')
            ->selectRaw('jenis_statuses.kode_status, COUNT(*) as total')
            ->groupBy('jenis_statuses.kode_status')
            ->pluck('total', 'kode_status');

        $jumlah = fn (string $kode): int => (int) ($perKategori[$kode] ?? 0);

        $this->update([
            'jumlah_rekomendasi' => $this->rekomendasis()->count(),
            'jumlah_selesai' => $jumlah('S'),
            'jumlah_dalam_proses' => $jumlah('DP'),
            'jumlah_belum_ditindaklanjuti' => $jumlah('B'),
            'jumlah_tidak_dapat_ditindaklanjuti' => $jumlah('TDDAS'),
            'jumlah_sisa' => $jumlah('DP') + $jumlah('B'),
        ]);
    }

    /**
     * Nominal tindak lanjut dari total kolom penanggung jawab rekomendasi Uang (lihat KOLOM_REKAP_TEMUAN).
     * Penanggung jawab rekomendasi Administrasi tidak bernilai rupiah sehingga tidak ikut dijumlah.
     */
    public function perbaruiNominalDariPenanggungJawab(): void
    {
        $this->update(collect(LhpInspektoratPenanggungJawab::KOLOM_REKAP_TEMUAN)
            ->map(fn (string $kolom) => (int) round((float) $this->penanggungJawabUang()->sum($kolom) * 100) / 100)
            ->all());
    }

    public function lhp(): BelongsTo
    {
        return $this->belongsTo(LhpInspektorat::class, 'lhp_inspektorat_id');
    }

    /**
     * Kolom "Kode Temuan" (master Temuan).
     */
    public function temuan(): BelongsTo
    {
        return $this->belongsTo(Temuan::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Kumpulan berkas "Upload TLHP" milik temuan ini.
     */
    public function berkasTlhp(): MorphMany
    {
        return $this->documents()->where('document_type', Document::JENIS_TLHP)->orderBy('id');
    }

    public function rekomendasis(): HasMany
    {
        return $this->hasMany(LhpInspektoratRekomendasi::class)->orderBy('id');
    }

    /**
     * Daftar penanggung jawab temuan beserta nominalnya (urut sesuai input).
     */
    public function penanggungJawabs(): HasMany
    {
        return $this->hasMany(LhpInspektoratPenanggungJawab::class)->orderBy('id');
    }

    /**
     * Penanggung jawab milik rekomendasi berjenis Uang (yang nominalnya dihitung ke temuan, LHP, dan laporan).
     */
    public function penanggungJawabUang(): HasMany
    {
        return $this->penanggungJawabs()->whereHas(
            'rekomendasi',
            fn (Builder $query): Builder => $query->where('jenis_rekomendasi', LhpInspektoratRekomendasi::JENIS_UANG),
        );
    }

    public function rencanaAksi(): HasMany
    {
        return $this->hasMany(LhpInspektoratRencanaAksi::class)->orderBy('id');
    }
}
