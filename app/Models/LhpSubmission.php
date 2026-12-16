<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LhpSubmission extends Model
{
    protected $table = 'lhp_submissions';

    protected $fillable = [
        'lhp_type',
        'lhp_id',
        'submitted_by',
        'validated_by',
        'validation_status',
        'keterangan',
        'submitted_at',
        'validated_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'validated_at' => 'datetime',
    ];

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
