<?php

namespace App\Models;

use App\Models\Concerns\PunyaStatusAktif;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Opd extends Model
{
    use PunyaStatusAktif;

    protected $fillable = [
        'kode',
        'nama',
        'kecamatan',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Format tampilan dropdown: "1.01.0.00.0.00.01.0000 - DINAS PENDIDIKAN".
     */
    public function getKodeNamaAttribute(): string
    {
        return "{$this->kode} - {$this->nama}";
    }

    public function lhpInspektorats(): HasMany
    {
        return $this->hasMany(LhpInspektorat::class);
    }

    public function lhpBpkRiLhps(): HasMany
    {
        return $this->hasMany(LhpBpkRiLhp::class);
    }
}
