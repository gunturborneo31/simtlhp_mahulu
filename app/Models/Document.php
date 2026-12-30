<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Document extends Model
{
    /** Jenis dokumen untuk kumpulan berkas "Upload LHP" pada LHP Inspektorat. */
    public const JENIS_TLHP = 'tlhp';

    /** Jenis dokumen untuk "Upload dokumen" rekomendasi LHP Inspektorat (boleh lebih dari satu). */
    public const JENIS_REKOMENDASI = 'rekomendasi';

    /** Jenis dokumen untuk "Upload dokumen" per penanggung jawab temuan LHP Inspektorat (boleh lebih dari satu). */
    public const JENIS_PENANGGUNG_JAWAB = 'penanggung_jawab';

    /** Jenis dokumen untuk berkas tindak lanjut rekomendasi BPK RI (kolom 19 Matriks Pemantauan). */
    public const JENIS_TL_BPK = 'tl_bpk';

    /** Jenis dokumen untuk syarat pengajuan nomor LHP/NHP: halaman depan draf final dan Surat Tugas. */
    public const JENIS_PENOMORAN_DRAF = 'penomoran_draf';

    public const JENIS_PENOMORAN_ST = 'penomoran_st';

    /**
     * Jenis berkas yang dapat dipratinjau langsung di browser.
     *
     * @var array<int, string>
     */
    public const MIME_PRATINJAU = ['application/pdf', 'image/jpeg', 'image/png'];

    protected $fillable = [
        'documentable_type',
        'documentable_id',
        'lhp_inspektorat_penanggung_jawab_setoran_id',
        'lhp_bpk_ri_rekomendasi_paket_id',
        'document_type',
        'file_name',
        'keterangan',
        'file_path',
        'mime_type',
        'file_size',
        'disk',
        'created_by',
    ];

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Ukuran berkas yang mudah dibaca, mis. "1,2 MB" atau "350 KB".
     */
    public function ukuranTeks(): string
    {
        $byte = (int) $this->file_size;

        return $byte >= 1048576
            ? rtrim(rtrim(number_format($byte / 1048576, 1, ',', '.'), '0'), ',').' MB'
            : max(1, (int) round($byte / 1024)).' KB';
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
