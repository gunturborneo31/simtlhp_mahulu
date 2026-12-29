<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Str;

class LhpBpkRiSubObjekTemuan extends Model
{
    protected $table = 'lhp_bpk_ri_sub_objek_temuans';

    protected $fillable = [
        'lhp_bpk_ri_sub_objek_id',
        'judul_temuan',
        'jumlah_temuan',
        'nilai_temuan',
        'paket_pekerjaan',
    ];

    protected $casts = [
        'nilai_temuan' => 'decimal:2',
        'jumlah_temuan' => 'integer',
    ];

    public function subObjek(): BelongsTo
    {
        return $this->belongsTo(LhpBpkRiSubObjek::class, 'lhp_bpk_ri_sub_objek_id');
    }

    public function rekomendasis(): HasMany
    {
        return $this->hasMany(LhpBpkRiTemuanRekomendasi::class, 'lhp_bpk_ri_sub_objek_temuan_id');
    }

    public function pakets(): HasManyThrough
    {
        return $this->hasManyThrough(
            LhpBpkRiRekomendasiPaket::class,
            LhpBpkRiTemuanRekomendasi::class,
            'lhp_bpk_ri_sub_objek_temuan_id',
            'lhp_bpk_ri_temuan_rekomendasi_id',
        )->orderBy('lhp_bpk_ri_rekomendasi_pakets.id');
    }

    /**
     * Kolom paket_pekerjaan (tampil di halaman Sub Objek) = ringkasan nama paket seluruh rekomendasi temuan ini.
     */
    public function ringkasPaket(): void
    {
        $nama = $this->pakets()->pluck('nama_paket')->unique()->implode('; ');

        $this->update(['paket_pekerjaan' => $nama === '' ? '-' : Str::limit($nama, 250)]);
    }
}
