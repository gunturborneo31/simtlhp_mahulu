<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LhpBpkRiAnggota extends Model
{
    protected $table = 'lhp_bpk_ri_anggotas';

    protected $fillable = [
        'lhp_bpk_ri_id',
        'nama',
    ];

    public function lhpBpkRi(): BelongsTo
    {
        return $this->belongsTo(LhpBpkRi::class, 'lhp_bpk_ri_id');
    }
}
