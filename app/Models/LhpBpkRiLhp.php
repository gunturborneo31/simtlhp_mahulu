<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LhpBpkRiLhp extends Model
{
    protected $table = 'lhp_bpk_ri_lhps';

    protected $fillable = [
        'lhp_bpk_ri_id',
        'nomor_lhp',
        'tanggal_lhp',
        'opd_id',
        'judul_laporan',
        'tahun_pemeriksaan',
    ];

    protected $casts = [
        'tanggal_lhp' => 'date',
    ];

    public function lhpBpkRi(): BelongsTo
    {
        return $this->belongsTo(LhpBpkRi::class, 'lhp_bpk_ri_id');
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class);
    }

    public function subObjeks(): HasMany
    {
        return $this->hasMany(LhpBpkRiSubObjek::class, 'lhp_bpk_ri_lhp_id');
    }
}
