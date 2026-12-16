<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Satu setoran (riwayat Nilai Selesai/Setoran) penanggung jawab beserta dokumen buktinya.
 * status_validasi null = setoran bagian LHP utama (ikut validasi LHP). Setoran susulan, yaitu yang ditambahkan
 * setelah LHP disetujui, diverifikasi sendiri: menunggu_validasi → setuju/tolak. Hanya setoran yang terhitung
 * (null atau setuju) masuk ke Nilai Selesai/Setoran penanggung jawab dan laporan.
 */
class LhpInspektoratPenanggungJawabSetoran extends Model
{
    public const STATUS_MENUNGGU_VALIDASI = 'menunggu_validasi';

    public const STATUS_SETUJU = 'setuju';

    public const STATUS_TOLAK = 'tolak';

    protected $fillable = [
        'lhp_inspektorat_penanggung_jawab_id',
        'nilai_selesai',
        'status_validasi',
        'keterangan_validasi',
        'diajukan_oleh',
        'diajukan_at',
        'divalidasi_oleh',
        'divalidasi_at',
    ];

    protected $casts = [
        'nilai_selesai' => 'decimal:2',
        'diajukan_at' => 'datetime',
        'divalidasi_at' => 'datetime',
    ];

    /**
     * Setoran yang dihitung ke Nilai Selesai/Setoran: bagian LHP utama atau setoran susulan yang disetujui.
     *
     * @param  Builder<self>  $query
     */
    public function scopeTerhitung(Builder $query): void
    {
        $query->where(fn (Builder $kueri) => $kueri->whereNull('status_validasi')->orWhere('status_validasi', self::STATUS_SETUJU));
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeMenungguValidasi(Builder $query): void
    {
        $query->where('status_validasi', self::STATUS_MENUNGGU_VALIDASI);
    }

    /**
     * Jumlah setoran susulan per LHP untuk satu status (bawaan: menunggu verifikasi).
     *
     * @return Collection<int, int> lhp_inspektorat_id => jumlah
     */
    public static function jumlahPerLhp(string $status = self::STATUS_MENUNGGU_VALIDASI): Collection
    {
        return self::query()
            ->join('lhp_inspektorat_penanggung_jawabs', 'lhp_inspektorat_penanggung_jawabs.id', '=', 'lhp_inspektorat_penanggung_jawab_setorans.lhp_inspektorat_penanggung_jawab_id')
            ->join('lhp_inspektorat_temuans', 'lhp_inspektorat_temuans.id', '=', 'lhp_inspektorat_penanggung_jawabs.lhp_inspektorat_temuan_id')
            ->where('lhp_inspektorat_penanggung_jawab_setorans.status_validasi', $status)
            ->groupBy('lhp_inspektorat_temuans.lhp_inspektorat_id')
            ->selectRaw('lhp_inspektorat_temuans.lhp_inspektorat_id, COUNT(*) as jumlah')
            ->pluck('jumlah', 'lhp_inspektorat_id')
            ->map(fn ($jumlah): int => (int) $jumlah);
    }

    public function adalahSusulan(): bool
    {
        return $this->status_validasi !== null;
    }

    public function terhitung(): bool
    {
        return in_array($this->status_validasi, [null, self::STATUS_SETUJU], true);
    }

    /**
     * Setoran susulan yang belum disetujui masih boleh dibatalkan (dihapus) oleh pengelola.
     */
    public function bisaDibatalkan(): bool
    {
        return in_array($this->status_validasi, [self::STATUS_MENUNGGU_VALIDASI, self::STATUS_TOLAK], true);
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'divalidasi_oleh');
    }

    public function penanggungJawab(): BelongsTo
    {
        return $this->belongsTo(LhpInspektoratPenanggungJawab::class, 'lhp_inspektorat_penanggung_jawab_id');
    }

    public function berkasDokumen(): HasMany
    {
        return $this->hasMany(Document::class, 'lhp_inspektorat_penanggung_jawab_setoran_id')
            ->where('document_type', Document::JENIS_PENANGGUNG_JAWAB)
            ->orderBy('id');
    }
}
