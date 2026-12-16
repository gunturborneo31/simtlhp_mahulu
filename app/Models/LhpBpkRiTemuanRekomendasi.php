<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LhpBpkRiTemuanRekomendasi extends Model
{
    /**
     * Status tindak lanjut rekomendasi BPK (kolom DRTLHP & Rekapitulasi BPK, manual p45-46).
     *
     * @var array<string, string>
     */
    public const STATUS = [
        'sesuai' => 'Sesuai dengan Rekomendasi',
        'belum_sesuai' => 'Belum Sesuai dan Dalam Proses Tindak Lanjut',
        'belum_ditindaklanjuti' => 'Belum Ditindaklanjuti',
        'tddas' => 'Tidak Dapat Ditindaklanjuti dengan Alasan yang Sah',
    ];

    protected $table = 'lhp_bpk_ri_temuan_rekomendasis';

    protected $fillable = [
        'lhp_bpk_ri_sub_objek_temuan_id',
        'uraian_rekomendasi',
        'nilai_rekomendasi',
        'status',
        'tindak_lanjut',
        'rencana_aksi',
        'waktu_pelaksanaan',
        'keterangan',
    ];

    protected $casts = [
        'nilai_rekomendasi' => 'decimal:2',
    ];

    public function temuan(): BelongsTo
    {
        return $this->belongsTo(LhpBpkRiSubObjekTemuan::class, 'lhp_bpk_ri_sub_objek_temuan_id');
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
