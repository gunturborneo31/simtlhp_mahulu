<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LhpBpkRiSubObjek extends Model
{
    protected $table = 'lhp_bpk_ri_sub_objeks';

    protected $fillable = [
        'lhp_bpk_ri_lhp_id',
        'nama_sub_objek',
    ];

    public function lhp(): BelongsTo
    {
        return $this->belongsTo(LhpBpkRiLhp::class, 'lhp_bpk_ri_lhp_id');
    }

    public function temuans(): HasMany
    {
        return $this->hasMany(LhpBpkRiSubObjekTemuan::class, 'lhp_bpk_ri_sub_objek_id');
    }
}
