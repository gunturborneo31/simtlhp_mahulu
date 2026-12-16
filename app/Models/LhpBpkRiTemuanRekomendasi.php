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

    /**
     * Kolom nilai hasil pemantauan per status (Matriks Pemantauan Tindak Lanjut, kolom 10/12/14/16).
     *
     * @var array<string, string>
     */
    public const KOLOM_NILAI_STATUS = [
        'sesuai' => 'nilai_sesuai',
        'belum_sesuai' => 'nilai_belum_sesuai',
        'belum_ditindaklanjuti' => 'nilai_belum_ditindaklanjuti',
        'tddas' => 'nilai_tddas',
    ];

    /**
     * Kolom "Jml" hasil pemantauan per status, diisi manual (Matriks Pemantauan Tindak Lanjut, kolom 9/11/13/15).
     *
     * @var array<string, string>
     */
    public const KOLOM_JML_STATUS = [
        'sesuai' => 'jml_sesuai',
        'belum_sesuai' => 'jml_belum_sesuai',
        'belum_ditindaklanjuti' => 'jml_belum_ditindaklanjuti',
        'tddas' => 'jml_tddas',
    ];

    protected $table = 'lhp_bpk_ri_temuan_rekomendasis';

    protected $fillable = [
        'lhp_bpk_ri_sub_objek_temuan_id',
        'uraian_rekomendasi',
        'jumlah_rekomendasi',
        'jml_sesuai',
        'jml_belum_sesuai',
        'jml_belum_ditindaklanjuti',
        'jml_tddas',
        'nilai_rekomendasi',
        'opd_id',
        'status',
        'tindak_lanjut',
        'nilai_sesuai',
        'nilai_belum_sesuai',
        'nilai_belum_ditindaklanjuti',
        'nilai_tddas',
        'kesimpulan',
        'nilai_penyetoran',
        'rencana_aksi',
        'waktu_pelaksanaan',
        'keterangan',
    ];

    protected $casts = [
        'nilai_rekomendasi' => 'decimal:2',
        'nilai_sesuai' => 'decimal:2',
        'nilai_belum_sesuai' => 'decimal:2',
        'nilai_belum_ditindaklanjuti' => 'decimal:2',
        'nilai_tddas' => 'decimal:2',
        'nilai_penyetoran' => 'decimal:2',
        'jumlah_rekomendasi' => 'integer',
        'jml_sesuai' => 'integer',
        'jml_belum_sesuai' => 'integer',
        'jml_belum_ditindaklanjuti' => 'integer',
        'jml_tddas' => 'integer',
    ];

    public function temuan(): BelongsTo
    {
        return $this->belongsTo(LhpBpkRiSubObjekTemuan::class, 'lhp_bpk_ri_sub_objek_temuan_id');
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
