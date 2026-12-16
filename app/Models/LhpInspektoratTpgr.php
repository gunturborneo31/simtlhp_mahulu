<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LhpInspektoratTpgr extends Model
{
    protected $table = 'lhp_inspektorat_tpgrs';

    protected $fillable = [
        'lhp_inspektorat_rekomendasi_id',
        'nama',
        'nilai',
        'ditarik',
        'tgl_sts',
        'sisa',
        'created_by',
    ];

    protected $casts = [
        'tgl_sts' => 'date',
        'nilai' => 'decimal:2',
        'ditarik' => 'decimal:2',
        'sisa' => 'decimal:2',
    ];

    public function lhpInspektoratRekomendasi(): BelongsTo
    {
        return $this->belongsTo(LhpInspektoratRekomendasi::class, 'lhp_inspektorat_rekomendasi_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
