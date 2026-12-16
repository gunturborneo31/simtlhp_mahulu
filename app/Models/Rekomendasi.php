<?php

namespace App\Models;

use App\Models\Concerns\PunyaStatusAktif;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rekomendasi extends Model
{
    use PunyaStatusAktif;

    protected $table = 'rekomendasis';

    protected $fillable = [
        'kode_rekomendasi',
        'uraian',
    ];

    public function lhpInspektoratRekomendasis(): HasMany
    {
        return $this->hasMany(LhpInspektoratRekomendasi::class);
    }
}
