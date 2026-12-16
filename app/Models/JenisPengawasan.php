<?php

namespace App\Models;

use App\Models\Concerns\PunyaStatusAktif;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisPengawasan extends Model
{
    use PunyaStatusAktif;

    protected $table = 'jenis_pengawasans';

    protected $fillable = [
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function lhpInspektorats(): HasMany
    {
        return $this->hasMany(LhpInspektorat::class);
    }
}
