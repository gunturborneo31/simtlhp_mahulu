<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu paket pekerjaan pada rekomendasi BPK RI: nama paket, penyedia/pelaku, nilai, serta tindak lanjut & setorannya.
 */
class LhpBpkRiRekomendasiPaket extends Model
{
    protected $table = 'lhp_bpk_ri_rekomendasi_pakets';

    protected $fillable = [
        'lhp_bpk_ri_temuan_rekomendasi_id',
        'nama_paket',
        'nama_penyedia',
        'nilai',
        'nilai_sesuai',
        'nilai_setor',
        'tanggal_setor',
    ];

    protected $casts = [
        'nilai' => 'decimal:2',
        'nilai_sesuai' => 'decimal:2',
        'nilai_setor' => 'decimal:2',
        'tanggal_setor' => 'date',
    ];

    /**
     * Setoran paket: Nilai Setor, atau Nilai Sesuai bila Nilai Setor belum diisi (aturan yang sama dengan rekomendasi).
     */
    public function nilaiSetoran(): float
    {
        return (float) $this->nilai_setor > 0 ? (float) $this->nilai_setor : (float) $this->nilai_sesuai;
    }

    /**
     * Rincian setoran (cicilan). nilai_setor adalah jumlahnya dan tanggal_setor tanggal terakhirnya.
     */
    public function setorans(): HasMany
    {
        return $this->hasMany(LhpBpkRiPaketSetoran::class, 'lhp_bpk_ri_rekomendasi_paket_id')->orderBy('id');
    }

    /**
     * Baris isian setoran untuk form. Setoran lama (sebelum ada cicilan) tampil sebagai baris pertama.
     *
     * @return array<int, array{nilai: float, tanggal: ?string}>
     */
    public function isianSetoran(): array
    {
        if ($this->setorans->isEmpty()) {
            return [['nilai' => (float) $this->nilai_setor, 'tanggal' => $this->tanggal_setor?->format('Y-m-d')]];
        }

        return $this->setorans
            ->map(fn (LhpBpkRiPaketSetoran $setoran): array => ['nilai' => (float) $setoran->nilai, 'tanggal' => $setoran->tanggal?->format('Y-m-d')])
            ->all();
    }

    public function rekomendasi(): BelongsTo
    {
        return $this->belongsTo(LhpBpkRiTemuanRekomendasi::class, 'lhp_bpk_ri_temuan_rekomendasi_id');
    }
}
