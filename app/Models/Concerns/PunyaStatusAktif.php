<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Master dengan kolom is_active (Aktif/Nonaktif).
 */
trait PunyaStatusAktif
{
    public function initializePunyaStatusAktif(): void
    {
        $this->mergeCasts(['is_active' => 'boolean']);
        $this->mergeFillable(['is_active']);
    }

    /**
     * Data aktif, ditambah id tertentu yang sudah terpakai (agar data lama
     * yang merujuk master nonaktif tetap tampil terpilih di form edit).
     *
     * @param  Builder<static>  $query
     * @param  array<int, int|null>  $tetapTampil
     */
    public function scopeAktifAtau(Builder $query, array $tetapTampil = []): void
    {
        $query->where(fn (Builder $q) => $q->where('is_active', true)->orWhereIn('id', array_filter($tetapTampil)));
    }
}
