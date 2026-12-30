<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu setoran (cicilan) atas paket pekerjaan pada rekomendasi BPK RI.
 */
class LhpBpkRiPaketSetoran extends Model
{
    protected $table = 'lhp_bpk_ri_paket_setorans';

    protected $fillable = [
        'lhp_bpk_ri_rekomendasi_paket_id',
        'nilai',
        'tanggal',
    ];

    protected $casts = [
        'nilai' => 'decimal:2',
        'tanggal' => 'date',
    ];

    public function paket(): BelongsTo
    {
        return $this->belongsTo(LhpBpkRiRekomendasiPaket::class, 'lhp_bpk_ri_rekomendasi_paket_id');
    }
}
