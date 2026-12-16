<?php

namespace App\Models;

use App\Models\Concerns\PunyaStatusAktif;
use Illuminate\Database\Eloquent\Model;

class Temuan extends Model
{
    use PunyaStatusAktif;

    protected $fillable = [
        'kode_kelompok',
        'deskripsi_kelompok',
        'kode_sub_kelompok',
        'deskripsi_sub_kelompok',
        'kode_jenis',
        'deskripsi_jenis',
    ];

    /**
     * Kode gabungan seperti tampilan dropdown "Kode Temuan" (mis. "1.01.01").
     */
    public function getKodeLengkapAttribute(): string
    {
        return "{$this->kode_kelompok}.{$this->kode_sub_kelompok}.{$this->kode_jenis}";
    }
}
