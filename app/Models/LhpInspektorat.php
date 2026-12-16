<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class LhpInspektorat extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_MENUNGGU_VALIDASI = 'menunggu_validasi';

    public const STATUS_SETUJU = 'setuju';

    public const STATUS_TOLAK = 'tolak';

    /**
     * Nominal tindak lanjut (Rp) yang diinput manual, berlabel untuk form & detail.
     *
     * @var array<string, string>
     */
    public const LABEL_NILAI_TINDAK_LANJUT = [
        'nilai_selesai' => 'Jumlah Nominal Selesai',
        'nilai_dalam_proses' => 'Jumlah Nominal Dalam Proses',
        'nilai_belum_ditindaklanjuti' => 'Jumlah Nominal Belum Ditindaklanjuti',
    ];

    protected $fillable = [
        'nomor_lhp',
        'tanggal_lhp',
        'judul_laporan',
        'tahun_pemeriksaan',
        'pagu_anggaran',
        'tahun_anggaran_diawasi',
        'bidang_wilayah_kerja_id',
        'jenis_pengawasan_id',
        'jumlah_laporan',
        'opd_id',
        'jumlah_rekomendasi',
        'jumlah_selesai',
        'jumlah_dalam_proses',
        'jumlah_belum_ditindaklanjuti',
        'jumlah_tidak_dapat_ditindaklanjuti',
        'jumlah_sisa',
        'nilai_selesai',
        'nilai_dalam_proses',
        'nilai_belum_ditindaklanjuti',
        'nomor_st',
        'tanggal_st',
        'status',
        'keterangan_validasi',
        'created_by',
        'updated_by',
        'validated_by',
        'submitted_at',
        'validated_at',
    ];

    protected $casts = [
        'tanggal_st' => 'date',
        'tanggal_lhp' => 'date',
        'pagu_anggaran' => 'decimal:2',
        'nilai_selesai' => 'decimal:2',
        'nilai_dalam_proses' => 'decimal:2',
        'nilai_belum_ditindaklanjuti' => 'decimal:2',
        'submitted_at' => 'datetime',
        'validated_at' => 'datetime',
    ];

    /**
     * Total nilai seluruh temuan dalam LHP ini.
     */
    public function totalNilaiTemuan(): float
    {
        return (float) ($this->relationLoaded('temuans') ? $this->temuans->sum('nilai_temuan') : $this->temuans()->sum('nilai_temuan'));
    }

    /**
     * Jumlah rekomendasi per status diturunkan dari Kategori (kode Jenis Status)
     * setiap baris rekomendasi, sehingga selalu konsisten dengan datanya.
     */
    public function hitungUlangRekap(): void
    {
        $perKategori = $this->rekomendasis()
            ->reorder()
            ->join('jenis_statuses', 'jenis_statuses.id', '=', 'lhp_inspektorat_rekomendasis.jenis_status_id')
            ->selectRaw('jenis_statuses.kode_status, COUNT(*) as total')
            ->groupBy('jenis_statuses.kode_status')
            ->pluck('total', 'kode_status');

        $jumlah = fn (string $kode): int => (int) ($perKategori[$kode] ?? 0);

        $this->update([
            'jumlah_rekomendasi' => $this->rekomendasis()->count(),
            'jumlah_selesai' => $jumlah('S'),
            'jumlah_dalam_proses' => $jumlah('DP'),
            'jumlah_belum_ditindaklanjuti' => $jumlah('B'),
            'jumlah_tidak_dapat_ditindaklanjuti' => $jumlah('TDDAS'),
            'jumlah_sisa' => $jumlah('DP') + $jumlah('B'),
        ]);
    }

    public function bidangWilayahKerja(): BelongsTo
    {
        return $this->belongsTo(BidangWilayahKerja::class);
    }

    public function jenisPengawasan(): BelongsTo
    {
        return $this->belongsTo(JenisPengawasan::class);
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class);
    }

    /**
     * Temuan-temuan dalam LHP ini, berurutan sesuai input.
     */
    public function temuans(): HasMany
    {
        return $this->hasMany(LhpInspektoratTemuan::class)->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    /**
     * Seluruh rekomendasi dari semua temuan LHP ini.
     */
    public function rekomendasis(): HasMany
    {
        return $this->hasMany(LhpInspektoratRekomendasi::class)->orderBy('id');
    }

    public function rencanaAksi(): HasMany
    {
        return $this->hasMany(LhpInspektoratRencanaAksi::class)->orderBy('id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(LhpSubmission::class, 'lhp_id')->where('lhp_type', 'lhp_inspektorat');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }
}
