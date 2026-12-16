<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LhpBpkRi extends Model
{
    protected $table = 'lhp_bpk_ris';

    protected $fillable = [
        'nomor_st',
        'tanggal_st',
        'tanggal_mulai_st',
        'tanggal_berakhir_st',
        'perihal_surat_tugas',
        'objek_pemeriksaan',
        'penanggung_jawab',
        'pengendali_teknis',
        'ketua_tim',
        'created_by',
    ];

    protected $casts = [
        'tanggal_st' => 'date',
        'tanggal_mulai_st' => 'date',
        'tanggal_berakhir_st' => 'date',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function anggotas(): HasMany
    {
        return $this->hasMany(LhpBpkRiAnggota::class, 'lhp_bpk_ri_id');
    }

    public function lhps(): HasMany
    {
        return $this->hasMany(LhpBpkRiLhp::class, 'lhp_bpk_ri_id');
    }
}
