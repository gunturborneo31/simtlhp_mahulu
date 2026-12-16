<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LhpInspektoratRencanaAksi extends Model
{
    protected $table = 'lhp_inspektorat_rencana_aksi';

    protected $fillable = [
        'lhp_inspektorat_id',
        'keterangan',
        'created_by',
    ];

    public function lhpInspektorat(): BelongsTo
    {
        return $this->belongsTo(LhpInspektorat::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
