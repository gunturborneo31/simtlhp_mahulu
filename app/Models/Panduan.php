<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Panduan extends Model
{
    protected $fillable = [
        'judul',
        'url',
        'hak_akses',
        'isi_panduan',
    ];

    protected $casts = [
        'hak_akses' => 'array',
    ];

    /**
     * Admin selalu dapat melihat seluruh panduan; role lain sesuai "Hak Akses".
     */
    public function bisaDilihatOleh(User $user): bool
    {
        return $user->hasRole('Admin') || in_array($user->role?->name, $this->hak_akses ?? [], true);
    }

    /**
     * @return Attribute<string, never>
     */
    protected function hakAksesLabel(): Attribute
    {
        return Attribute::get(fn (): string => implode(', ', $this->hak_akses ?? []));
    }
}
