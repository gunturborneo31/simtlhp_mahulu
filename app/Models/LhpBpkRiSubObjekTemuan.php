<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
