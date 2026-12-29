<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu paket pekerjaan pada rekomendasi BPK RI: nama paket, penyedia/pelaku, dan nilainya.
 */
class LhpBpkRiRekomendasiPaket extends Model
{
    protected $table = 'lhp_bpk_ri_rekomendasi_pakets';

    protected $fillable = [
        'lhp_bpk_ri_temuan_rekomendasi_id',
        'nama_paket',
        'nama_penyedia',
        'nilai',
    ];

    protected $casts = [
        'nilai' => 'decimal:2',
    ];

    public function rekomendasi(): BelongsTo
    {
        return $this->belongsTo(LhpBpkRiTemuanRekomendasi::class, 'lhp_bpk_ri_temuan_rekomendasi_id');
    }
}
