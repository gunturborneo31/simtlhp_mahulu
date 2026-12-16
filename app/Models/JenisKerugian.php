<?php

namespace App\Models;

use App\Models\Concerns\PunyaStatusAktif;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisKerugian extends Model
{
    use PunyaStatusAktif;

    protected $table = 'jenis_kerugians';

    protected $fillable = [
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function lhpInspektoratRekomendasis(): HasMany
    {
        return $this->hasMany(LhpInspektoratRekomendasi::class);
    }
}
