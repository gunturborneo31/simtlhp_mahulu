<?php

namespace App\Models;

use App\Services\Rupiah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\UploadedFile;

class LhpInspektoratRekomendasi extends Model
{
    public const JENIS_UANG = 'uang';

    public const JENIS_ADMINISTRASI = 'administrasi';

    /** Ekstensi dokumen rekomendasi yang boleh diunggah. */
    public const EKSTENSI_DOKUMEN = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];

    /** Batas ukuran dokumen yang diinginkan aplikasi (KB). */
    public const BATAS_DOKUMEN_KB = 5120;

    protected $table = 'lhp_inspektorat_rekomendasis';

    /**
     * Batas ukuran dokumen yang benar-benar bisa diterima server (KB): yang terkecil
     * antara batas aplikasi ($batasAplikasiKb, bawaan 5 MB) dan upload_max_filesize / post_max_size PHP.
     */
    public static function batasDokumenKb(int $batasAplikasiKb = self::BATAS_DOKUMEN_KB): int
    {
        $batasPhp = array_filter([
            UploadedFile::getMaxFilesize(),
            self::keByte((string) ini_get('post_max_size')),
        ]);

        return (int) min($batasAplikasiKb, ...array_map(fn (int|float $byte): int => (int) floor($byte / 1024), $batasPhp));
    }

    /**
     * Batas ukuran dokumen untuk ditampilkan, mis. "5 MB" atau "1,5 MB".
     */
    public static function batasDokumenTeks(int $batasAplikasiKb = self::BATAS_DOKUMEN_KB): string
    {
        return rtrim(rtrim(number_format(self::batasDokumenKb($batasAplikasiKb) / 1024, 1, ',', '.'), '0'), ',').' MB';
    }

    /**
     * Pesan saat kiriman form melebihi batas server (ditampilkan di layout lewat ?kiriman=terlalu-besar).
     */
    public static function pesanKirimanTerlaluBesar(): string
    {
        return 'Ukuran berkas yang dikirim terlalu besar. Maksimal '.self::batasDokumenTeks()
            .' per pengiriman; silakan pilih berkas yang lebih kecil lalu isi ulang form.';
    }

    private static function keByte(string $nilai): int
    {
        $angka = (int) $nilai;

        return match (strtolower(substr(trim($nilai), -1))) {
            'g' => $angka * 1024 ** 3,
            'm' => $angka * 1024 ** 2,
            'k' => $angka * 1024,
            default => $angka,
        };
    }

    protected $fillable = [
        'lhp_inspektorat_id',
        'lhp_inspektorat_temuan_id',
        'uraian_rekomendasi',
        'jenis_rekomendasi',
        'dokumen_bahan_tl',
        'rekomendasi_id',
        'jenis_status_id',
        'jenis_kerugian_id',
        'dokumen_path',
        'created_by',
    ];

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Berkas "Upload dokumen" rekomendasi ini (boleh lebih dari satu), urut sesuai unggahan.
     */
    public function berkasDokumen(): MorphMany
    {
        return $this->documents()->where('document_type', Document::JENIS_REKOMENDASI)->orderBy('id');
    }

    /**
     * Kumpulan berkas "Upload TLHP" rekomendasi ini.
     */
    public function berkasTlhp(): MorphMany
    {
        return $this->documents()->where('document_type', Document::JENIS_TLHP)->orderBy('id');
    }

    /**
     * Daftar penanggung jawab rekomendasi ini beserta nominalnya (urut sesuai input).
     */
    public function penanggungJawabs(): HasMany
    {
        return $this->hasMany(LhpInspektoratPenanggungJawab::class, 'lhp_inspektorat_rekomendasi_id')->orderBy('id');
    }

    /**
     * Kode Kategori yang sejalan dengan setoran bila Kategori sekarang tertinggal: S bila sudah lunas,
     * DP bila baru sebagian; null bila tidak ada yang perlu diubah.
     *
     * @param  float  $tambahanSetoran  setoran yang belum dihitung, mis. yang sedang diverifikasi
     */
    public function kategoriSeharusnya(float $tambahanSetoran = 0): ?string
    {
        $kode = $this->jenisStatus?->kode_status;
        $total = round((float) $this->penanggungJawabs->sum('nilai_temuan'), 2);
        $setor = round((float) $this->penanggungJawabs->sum('nilai_selesai') + $tambahanSetoran, 2);

        return match (true) {
            $total <= 0 || ! in_array($kode, ['DP', 'B'], true) => null,
            $setor >= $total => 'S',
            $setor > 0 && $kode === 'B' => 'DP',
            default => null,
        };
    }

    /**
     * Peringatan bila Kategori (dipilih manual) tidak sejalan dengan setoran penanggung jawabnya; null bila sejalan.
     */
    public function peringatanKategori(): ?string
    {
        $kode = $this->jenisStatus?->kode_status;
        $satuan = $this->jenis_rekomendasi === self::JENIS_UANG ? 'Rp ' : '';
        $sisa = round((float) $this->penanggungJawabs->sum('nilai_belum'), 2);

        return match (true) {
            $this->kategoriSeharusnya() === 'S' => "Setoran sudah lunas, tetapi Kategori masih {$kode}. Seharusnya S (Selesai)?",
            $this->kategoriSeharusnya() === 'DP' => 'Sudah ada setoran '.$satuan.Rupiah::format((float) $this->penanggungJawabs->sum('nilai_selesai')).', tetapi Kategori masih B. Seharusnya DP (Dalam Proses)?',
            $kode === 'S' && $sisa > 0 => 'Kategori S (Selesai), tetapi masih ada sisa '.$satuan.Rupiah::format($sisa).' yang belum disetor.',
            default => null,
        };
    }

    public function lhpInspektorat(): BelongsTo
    {
        return $this->belongsTo(LhpInspektorat::class);
    }

    public function lhpInspektoratTemuan(): BelongsTo
    {
        return $this->belongsTo(LhpInspektoratTemuan::class);
    }

    public function rekomendasi(): BelongsTo
    {
        return $this->belongsTo(Rekomendasi::class);
    }

    /**
     * Kolom "Kategori" pada form (kode Jenis Status: S/DP/B/TDDAS).
     */
    public function jenisStatus(): BelongsTo
    {
        return $this->belongsTo(JenisStatus::class);
    }

    public function jenisKerugian(): BelongsTo
    {
        return $this->belongsTo(JenisKerugian::class);
    }

    public function tpgrs(): HasMany
    {
        return $this->hasMany(LhpInspektoratTpgr::class, 'lhp_inspektorat_rekomendasi_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
