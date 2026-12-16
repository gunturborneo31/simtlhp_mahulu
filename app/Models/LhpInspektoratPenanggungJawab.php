<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Satu penanggung jawab sebuah rekomendasi beserta nilai temuan, nilai selesai/setoran, dan nilai belum.
 * Kolom temuan tetap diisi agar nominal bisa dijumlah per temuan: total Nilai Temuan semua penanggung jawab
 * (dari semua rekomendasi) satu temuan sama dengan Nilai Temuan temuannya.
 */
class LhpInspektoratPenanggungJawab extends Model
{
    /**
     * Kolom nilai (Rp) per penanggung jawab beserta labelnya. Nilai Belum dihitung otomatis
     * = Nilai Temuan - Nilai Selesai/Setoran (lihat KOLOM_OTOMATIS).
     *
     * @var array<string, string>
     */
    public const LABEL_NILAI = [
        'nilai_temuan' => 'Nilai Temuan',
        'nilai_selesai' => 'Nilai Selesai/Setoran',
        'nilai_belum' => 'Nilai Belum',
    ];

    public const KOLOM_OTOMATIS = 'nilai_belum';

    /**
     * Nominal tindak lanjut temuan yang diambil dari total kolom penanggung jawab
     * (kolom temuan => kolom penanggung jawab) bila temuan memiliki penanggung jawab.
     *
     * @var array<string, string>
     */
    public const KOLOM_REKAP_TEMUAN = [
        'nilai_selesai' => 'nilai_temuan',
        'nilai_dalam_proses' => 'nilai_selesai',
        'nilai_belum_ditindaklanjuti' => 'nilai_belum',
    ];

    protected $fillable = [
        'lhp_inspektorat_temuan_id',
        'lhp_inspektorat_rekomendasi_id',
        'nama',
        'nilai_temuan',
        'nilai_selesai',
        'nilai_belum',
    ];

    protected $casts = [
        'nilai_temuan' => 'decimal:2',
        'nilai_selesai' => 'decimal:2',
        'nilai_belum' => 'decimal:2',
    ];

    /**
     * Nilai Selesai/Setoran = total setoran yang terhitung (lihat LhpInspektoratPenanggungJawabSetoran::scopeTerhitung),
     * Nilai Belum = Nilai Temuan - Nilai Selesai/Setoran.
     */
    public function hitungUlangSetoran(): void
    {
        $nilaiSelesaiSen = (int) round((float) $this->setorans()->terhitung()->sum('nilai_selesai') * 100);

        $this->update([
            'nilai_selesai' => $nilaiSelesaiSen / 100,
            'nilai_belum' => ((int) round((float) $this->nilai_temuan * 100) - $nilaiSelesaiSen) / 100,
        ]);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Berkas "Upload dokumen" penanggung jawab ini (boleh lebih dari satu), urut sesuai unggahan.
     */
    public function berkasDokumen(): MorphMany
    {
        return $this->documents()->where('document_type', Document::JENIS_PENANGGUNG_JAWAB)->orderBy('id');
    }

    public function berkasDokumenTanpaSetoran(): MorphMany
    {
        return $this->berkasDokumen()->whereNull('lhp_inspektorat_penanggung_jawab_setoran_id');
    }

    public function setorans(): HasMany
    {
        return $this->hasMany(LhpInspektoratPenanggungJawabSetoran::class, 'lhp_inspektorat_penanggung_jawab_id')->orderBy('id');
    }

    public function temuan(): BelongsTo
    {
        return $this->belongsTo(LhpInspektoratTemuan::class, 'lhp_inspektorat_temuan_id');
    }

    public function rekomendasi(): BelongsTo
    {
        return $this->belongsTo(LhpInspektoratRekomendasi::class, 'lhp_inspektorat_rekomendasi_id');
    }
}
