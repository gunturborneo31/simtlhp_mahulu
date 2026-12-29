<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu tindak lanjut entitas atas rekomendasi BPK RI, beserta tanggalnya.
 */
class LhpBpkRiTindakLanjut extends Model
{
    protected $table = 'lhp_bpk_ri_tindak_lanjuts';

    protected $fillable = [
        'lhp_bpk_ri_temuan_rekomendasi_id',
        'tanggal',
        'uraian',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function rekomendasi(): BelongsTo
    {
        return $this->belongsTo(LhpBpkRiTemuanRekomendasi::class, 'lhp_bpk_ri_temuan_rekomendasi_id');
    }
}
