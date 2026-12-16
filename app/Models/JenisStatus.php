<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisStatus extends Model
{
    protected $table = 'jenis_statuses';

    protected $fillable = [
        'kode_status',
        'jenis_status',
        'description',
        'is_active',
    ];

    public function lhpInspektoratRekomendasis(): HasMany
    {
        return $this->hasMany(LhpInspektoratRekomendasi::class);
    }
}
