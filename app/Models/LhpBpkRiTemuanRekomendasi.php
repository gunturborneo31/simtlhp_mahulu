<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class LhpBpkRiTemuanRekomendasi extends Model
{
    /**
     * Status tindak lanjut rekomendasi BPK (kolom DRTLHP & Rekapitulasi BPK, manual p45-46).
     *
     * @var array<string, string>
     */
    public const STATUS = [
        'sesuai' => 'Sesuai dengan Rekomendasi',
        'belum_sesuai' => 'Belum Sesuai dan Dalam Proses Tindak Lanjut',
        'belum_ditindaklanjuti' => 'Belum Ditindaklanjuti',
        'tddas' => 'Tidak Dapat Ditindaklanjuti dengan Alasan yang Sah',
    ];

    /**
     * Kolom nilai hasil pemantauan per status (Matriks Pemantauan Tindak Lanjut, kolom 10/12/14/16).
     *
     * @var array<string, string>
     */
    public const KOLOM_NILAI_STATUS = [
        'sesuai' => 'nilai_sesuai',
        'belum_sesuai' => 'nilai_belum_sesuai',
        'belum_ditindaklanjuti' => 'nilai_belum_ditindaklanjuti',
        'tddas' => 'nilai_tddas',
    ];

    /**
     * Kolom "Jml" hasil pemantauan per status, diisi manual (Matriks Pemantauan Tindak Lanjut, kolom 9/11/13/15).
     *
     * @var array<string, string>
     */
    public const KOLOM_JML_STATUS = [
        'sesuai' => 'jml_sesuai',
        'belum_sesuai' => 'jml_belum_sesuai',
        'belum_ditindaklanjuti' => 'jml_belum_ditindaklanjuti',
        'tddas' => 'jml_tddas',
    ];

    protected $table = 'lhp_bpk_ri_temuan_rekomendasis';

    protected $fillable = [
        'lhp_bpk_ri_sub_objek_temuan_id',
        'uraian_rekomendasi',
        'jumlah_rekomendasi',
        'jml_sesuai',
        'jml_belum_sesuai',
        'jml_belum_ditindaklanjuti',
        'jml_tddas',
        'nilai_rekomendasi',
        'opd_id',
        'status',
        'tindak_lanjut',
        'nilai_sesuai',
        'nilai_belum_sesuai',
        'nilai_belum_ditindaklanjuti',
        'nilai_tddas',
        'kesimpulan',
        'nilai_penyetoran',
        'tanggal_setor',
        'rencana_aksi',
        'waktu_pelaksanaan',
        'keterangan',
    ];

    protected $casts = [
        'nilai_rekomendasi' => 'decimal:2',
        'nilai_sesuai' => 'decimal:2',
        'nilai_belum_sesuai' => 'decimal:2',
        'nilai_belum_ditindaklanjuti' => 'decimal:2',
        'nilai_tddas' => 'decimal:2',
        'nilai_penyetoran' => 'decimal:2',
        'tanggal_setor' => 'date',
        'jumlah_rekomendasi' => 'integer',
        'jml_sesuai' => 'integer',
        'jml_belum_sesuai' => 'integer',
        'jml_belum_ditindaklanjuti' => 'integer',
        'jml_tddas' => 'integer',
    ];

    public function temuan(): BelongsTo
    {
        return $this->belongsTo(LhpBpkRiSubObjekTemuan::class, 'lhp_bpk_ri_sub_objek_temuan_id');
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    /**
     * Status menurut kolom Jml pertama yang terisi; null bila semua Jml masih 0.
     */
    public function statusDariJml(): ?string
    {
        foreach (self::KOLOM_JML_STATUS as $status => $kolom) {
            if ((int) $this->{$kolom} > 0) {
                return $status;
            }
        }

        return null;
    }

    /**
     * Kolom Jml yang sesuai dengan status pilihan halaman Rekomendasi. Jml dari Matriks yang sudah
     * sejalan dengan status itu (termasuk yang terbagi ke beberapa status) dibiarkan.
     *
     * @return array<string, int>
     */
    public function jmlUntukStatus(string $status): array
    {
        if ($this->statusDariJml() === $status) {
            return [];
        }

        return [
            ...array_fill_keys(array_values(self::KOLOM_JML_STATUS), 0),
            self::KOLOM_JML_STATUS[$status] => max(1, (int) $this->jumlah_rekomendasi),
        ];
    }

    /** Batas ukuran per berkas tindak lanjut BPK (kolom 19), dalam KB: 20 MB. */
    public const BATAS_BERKAS_KB = 20480;

    /**
     * Batas berkas yang benar-benar bisa diterima server (KB): 20 MB, atau lebih kecil bila setelan PHP lebih kecil.
     */
    public static function batasBerkasKb(): int
    {
        return LhpInspektoratRekomendasi::batasDokumenKb(self::BATAS_BERKAS_KB);
    }

    /**
     * Batas berkas untuk ditampilkan, mis. "20 MB".
     */
    public static function batasBerkasTeks(): string
    {
        return LhpInspektoratRekomendasi::batasDokumenTeks(self::BATAS_BERKAS_KB);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Berkas tindak lanjut (kolom 19 Matriks Pemantauan): banyak file, masing-masing dengan keterangan.
     */
    public function berkasTindakLanjut(): MorphMany
    {
        return $this->documents()->where('document_type', Document::JENIS_TL_BPK)->orderBy('id');
    }

    /**
     * Aturan validasi baris-baris unggahan berkas: "{prefix}.*.berkas.*" dan "{prefix}.*.keterangan".
     *
     * @return array<string, array<int, string>>
     */
    public static function aturanBerkas(string $prefix): array
    {
        return [
            $prefix => ['nullable', 'array'],
            "{$prefix}.*.berkas" => ['nullable', 'array'],
            "{$prefix}.*.berkas.*" => ['file', 'max:'.self::batasBerkasKb(), 'mimes:'.implode(',', LhpInspektoratRekomendasi::EKSTENSI_DOKUMEN)],
            "{$prefix}.*.keterangan" => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Simpan file dari baris-baris unggahan; keterangan baris berlaku untuk setiap file di baris itu.
     *
     * @param  array<int|string, array{berkas?: array<int, UploadedFile>}>  $fileBaris
     * @param  array<int|string, array{keterangan?: ?string}>  $isianBaris
     * @return int jumlah file yang disimpan
     */
    public function simpanBerkas(array $fileBaris, array $isianBaris, int $userId): int
    {
        $jumlah = 0;

        foreach ($fileBaris as $kunci => $baris) {
            $keterangan = trim((string) ($isianBaris[$kunci]['keterangan'] ?? '')) ?: null;

            foreach ((array) ($baris['berkas'] ?? []) as $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }
                $this->documents()->create([
                    'document_type' => Document::JENIS_TL_BPK,
                    'file_name' => $file->getClientOriginalName(),
                    'keterangan' => $keterangan,
                    'file_path' => $file->store('bpk-tindak-lanjut'),
                    'mime_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                    'disk' => 'local',
                    'created_by' => $userId,
                ]);
                $jumlah++;
            }
        }

        return $jumlah;
    }

    /**
     * Hapus berkas tindak lanjut yang rekomendasinya sudah tidak ada (terhapus bersama LHP/temuan).
     */
    public static function hapusBerkasYatim(): void
    {
        Document::where('document_type', Document::JENIS_TL_BPK)
            ->where('documentable_type', (new self)->getMorphClass())
            ->whereNotIn('documentable_id', self::query()->select('id'))
            ->get()
            ->each(function (Document $berkas): void {
                Storage::delete($berkas->file_path);
                $berkas->delete();
            });
    }
}
