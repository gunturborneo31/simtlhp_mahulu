<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu temuan di dalam sebuah LHP Inspektorat; memiliki rekomendasi dan rencana aksinya sendiri.
 */
class LhpInspektoratTemuan extends Model
{
    protected $fillable = [
        'lhp_inspektorat_id',
        'judul_temuan',
        'temuan_id',
        'nilai_temuan',
        'uraian_ringkas_penyebab',
        'created_by',
    ];

    protected $casts = [
        'nilai_temuan' => 'decimal:2',
    ];

    public function lhp(): BelongsTo
    {
        return $this->belongsTo(LhpInspektorat::class, 'lhp_inspektorat_id');
    }

    /**
     * Kolom "Kode Temuan" (master Temuan).
     */
    public function temuan(): BelongsTo
    {
        return $this->belongsTo(Temuan::class);
    }

    public function rekomendasis(): HasMany
    {
        return $this->hasMany(LhpInspektoratRekomendasi::class)->orderBy('id');
    }

    public function rencanaAksi(): HasMany
    {
        return $this->hasMany(LhpInspektoratRencanaAksi::class)->orderBy('id');
    }
}
