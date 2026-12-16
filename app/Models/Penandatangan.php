<?php

namespace App\Models;

use App\Models\Concerns\PunyaStatusAktif;
use Database\Factories\PenandatanganFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Pejabat penandatangan laporan. Laporan memakai satu penandatangan aktif per posisi (yang terbaru).
 */
class Penandatangan extends Model
{
    /** @use HasFactory<PenandatanganFactory> */
    use HasFactory, PunyaStatusAktif;

    public const POSISI = [
        'kiri' => 'Kiri (Mengetahui)',
        'kanan' => 'Kanan',
    ];

    protected $fillable = [
        'posisi',
        'keterangan_atas',
        'jabatan',
        'nama',
        'nip',
        'is_active',
    ];

    public function getPosisiLabelAttribute(): string
    {
        return self::POSISI[$this->posisi] ?? $this->posisi;
    }

    /**
     * Penandatangan aktif untuk blok tanda tangan laporan, per posisi.
     *
     * @return array{kiri: ?self, kanan: ?self}
     */
    public static function untukLaporan(): array
    {
        $aktif = self::where('is_active', true)->latest('id')->get();

        return [
            'kiri' => $aktif->firstWhere('posisi', 'kiri'),
            'kanan' => $aktif->firstWhere('posisi', 'kanan'),
        ];
    }
}
