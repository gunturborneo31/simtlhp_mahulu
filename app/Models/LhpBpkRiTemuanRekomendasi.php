<?php

namespace App\Models;

use App\Services\Rupiah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    /**
     * Rincian paket pekerjaan: satu rekomendasi bisa berisi banyak paket dengan penyedia & nilai berbeda.
     */
    public function pakets(): HasMany
    {
        return $this->hasMany(LhpBpkRiRekomendasiPaket::class, 'lhp_bpk_ri_temuan_rekomendasi_id')->orderBy('id');
    }

    /**
     * Nilai Rekomendasi menurut rincian paket; null bila belum ada paket yang diberi nilai (nilai diisi manual).
     *
     * @param  iterable<int|string, array{nilai?: mixed}|LhpBpkRiRekomendasiPaket>  $pakets
     */
    public static function nilaiDariPaket(iterable $pakets): ?float
    {
        $total = round((float) collect($pakets)->sum(fn ($paket): float => (float) ($paket['nilai'] ?? 0)), 2);

        return $total > 0 ? $total : null;
    }

    /**
     * Kolom rekomendasi yang dihitung dari rincian paket. Hanya memuat kolom yang memang sudah dirinci per paket;
     * kolom lain tetap diisi manual. Aturan yang sama dipakai saat mengetik (hitungNilaiPaket() pada matriks-bpk.js).
     *
     * @param  iterable<int|string, array<string, mixed>|LhpBpkRiRekomendasiPaket>  $pakets  isian form (sesuai, setor, tgl_setor) atau data tersimpan
     * @return array{nilai_rekomendasi?: string, nilai_sesuai?: string, nilai_penyetoran?: string, tanggal_setor?: string}
     */
    public static function turunanPaket(iterable $pakets): array
    {
        $pakets = collect($pakets)->map(fn ($paket): array => $paket instanceof LhpBpkRiRekomendasiPaket
            ? ['nilai' => $paket->nilai, 'sesuai' => $paket->nilai_sesuai, 'setor' => $paket->nilai_setor, 'tgl_setor' => $paket->tanggal_setor?->format('Y-m-d')]
            : $paket);
        $jumlah = [
            'nilai_rekomendasi' => self::nilaiDariPaket($pakets) ?? 0,
            'nilai_sesuai' => $pakets->sum(fn (array $paket): float => (float) ($paket['sesuai'] ?? 0)),
            'nilai_penyetoran' => $pakets->sum(fn (array $paket): float => (float) ($paket['setor'] ?? 0) ?: (float) ($paket['sesuai'] ?? 0)),
        ];
        $tanggal = $pakets->pluck('tgl_setor')->filter()->max();

        return [
            ...array_map(fn ($nilai): string => number_format($nilai, 2, '.', ''), array_filter($jumlah, fn ($nilai): bool => $nilai > 0)),
            ...($tanggal ? ['tanggal_setor' => $tanggal] : []),
        ];
    }

    /**
     * Samakan rincian paket dengan isian form. Paket lama dikenali dari id-nya (bukan urutannya) agar setoran dan
     * bukti tidak berpindah ke paket lain saat ada paket yang dihapus.
     *
     * @param  array<int|string, array{id?: mixed, nama_paket: string, nama_penyedia?: ?string, nilai?: mixed, sesuai?: mixed, setor?: mixed, tgl_setor?: ?string, setoran?: array<int|string, array{nilai?: mixed, tanggal?: ?string}>}>  $barisPaket
     * @return array<int|string, int> id paket per kunci baris isian
     */
    public function sinkronPaket(array $barisPaket): array
    {
        $lama = $this->pakets()->get()->keyBy('id');
        $idPaket = [];

        foreach ($barisPaket as $kunci => $baris) {
            $atribut = [
                'nama_paket' => $baris['nama_paket'],
                'nama_penyedia' => $baris['nama_penyedia'] ?? null,
                'nilai' => $baris['nilai'] ?? 0,
                'nilai_sesuai' => $baris['sesuai'] ?? 0,
                'nilai_setor' => $baris['setor'] ?? 0,
                'tanggal_setor' => ($baris['tgl_setor'] ?? null) ?: null,
            ];
            $paket = empty($baris['id']) ? null : $lama->pull((int) $baris['id']);
            $paket ? $paket->update($atribut) : $paket = $this->pakets()->create($atribut);
            $idPaket[$kunci] = $paket->id;

            // Tanpa rincian cicilan: Setor & Tgl Setor paket adalah satu setoran.
            $setoran = $baris['setoran'] ?? ($atribut['nilai_setor'] > 0 || $atribut['tanggal_setor'] ? [['nilai' => $atribut['nilai_setor'], 'tanggal' => $atribut['tanggal_setor']]] : []);
            $this->sinkronRincian($paket->setorans(), array_map(fn (array $isi): array => [
                'nilai' => $isi['nilai'] ?? 0,
                'tanggal' => ($isi['tanggal'] ?? null) ?: null,
            ], $setoran));
        }

        $lama->each(fn (LhpBpkRiRekomendasiPaket $paket) => $paket->delete());

        return $idPaket;
    }

    /**
     * Riwayat tindak lanjut entitas: bisa lebih dari satu, masing-masing dengan tanggal.
     */
    public function tindakLanjuts(): HasMany
    {
        return $this->hasMany(LhpBpkRiTindakLanjut::class, 'lhp_bpk_ri_temuan_rekomendasi_id')->orderBy('id');
    }

    /**
     * Baris isian tindak lanjut untuk form. Teks lama (sebelum ada riwayat) tampil sebagai baris pertama tanpa tanggal.
     *
     * @return array<int, array{tanggal: ?string, uraian: string}>
     */
    public function isianTindakLanjut(): array
    {
        if ($this->tindakLanjuts->isEmpty()) {
            return filled($this->tindak_lanjut) ? [['tanggal' => null, 'uraian' => $this->tindak_lanjut]] : [];
        }

        return $this->tindakLanjuts
            ->map(fn (LhpBpkRiTindakLanjut $baris): array => ['tanggal' => $baris->tanggal?->format('Y-m-d'), 'uraian' => $baris->uraian])
            ->all();
    }

    /**
     * Buang baris tindak lanjut yang uraiannya kosong (tanggalnya terisi otomatis).
     *
     * @param  array<int|string, mixed>  $baris
     * @return array<int, array<string, mixed>>
     */
    public static function rapikanTindakLanjut(array $baris): array
    {
        return array_values(array_filter($baris, fn ($isi): bool => is_array($isi) && filled($isi['uraian'] ?? null)));
    }

    /**
     * Samakan riwayat tindak lanjut dengan isian form. Kolom tindak_lanjut (dipakai laporan) menjadi
     * ringkasannya: satu baris per tindak lanjut, diawali tanggal bila ada.
     *
     * @param  array<int|string, array{tanggal?: ?string, uraian: string}>  $barisTindakLanjut
     */
    public function sinkronTindakLanjut(array $barisTindakLanjut): void
    {
        $this->sinkronRincian($this->tindakLanjuts(), array_map(fn (array $baris): array => [
            'tanggal' => ($baris['tanggal'] ?? null) ?: null,
            'uraian' => $baris['uraian'],
        ], $barisTindakLanjut));

        $this->update(['tindak_lanjut' => $this->tindakLanjuts()->get()
            ->map(fn (LhpBpkRiTindakLanjut $baris): string => ($baris->tanggal ? $baris->tanggal->format('d-m-Y').': ' : '').$baris->uraian)
            ->implode("\n") ?: null]);
    }

    /**
     * Samakan baris relasi dengan isian form menurut urutan. Baris yang tidak berubah tidak ditulis ulang.
     *
     * @param  HasMany<Model, Model>  $relasi
     * @param  array<int|string, array<string, mixed>>  $barisIsian
     */
    private function sinkronRincian(HasMany $relasi, array $barisIsian): void
    {
        $lama = (clone $relasi)->get()->values();

        foreach (array_values($barisIsian) as $urutan => $atribut) {
            $lama->has($urutan) ? $lama[$urutan]->update($atribut) : $relasi->create($atribut);
        }

        $lama->slice(count($barisIsian))->each(fn (Model $baris) => $baris->delete());
    }

    /**
     * Setoran rekomendasi: Nilai Penyetoran (kolom 18), atau Nilai Sesuai (kolom 10) bila kolom 18 belum diisi.
     */
    public function nilaiSetoran(): float
    {
        return (float) $this->nilai_penyetoran > 0 ? (float) $this->nilai_penyetoran : (float) $this->nilai_sesuai;
    }

    /**
     * Ketidakcocokan kolom Jml & Nilai per status (kolom 9–16) dengan rekomendasinya. Hanya peringatan: isian tetap
     * bisa disimpan. Aturan yang sama dipakai saat mengetik di Matriks (periksaBaris() pada matriks-bpk.js).
     *
     * @return array<int, string>
     */
    public function peringatanPemantauan(): array
    {
        $sen = fn (mixed $nilai): int => (int) round((float) $nilai * 100);
        $jml = array_map(fn (string $kolom): int => (int) $this->{$kolom}, self::KOLOM_JML_STATUS);
        $nilai = array_map(fn (string $kolom): int => $sen($this->{$kolom}), self::KOLOM_NILAI_STATUS);
        $jumlahRekomendasi = $this->jumlah_rekomendasi ?: 1;
        $peringatan = [];

        if (array_sum($jml) > 0 && array_sum($jml) !== $jumlahRekomendasi) {
            $peringatan[] = 'Total Jml per status ('.array_sum($jml).') tidak sama dengan Jml Rekomendasi ('.$jumlahRekomendasi.').';
        }
        if (array_sum($nilai) > 0) {
            if (array_sum($nilai) !== $sen($this->nilai_rekomendasi)) {
                $peringatan[] = 'Total Nilai per status (Rp '.Rupiah::format(array_sum($nilai) / 100).') tidak sama dengan Nilai Rekomendasi (Rp '.Rupiah::format($this->nilai_rekomendasi).').';
            }
            foreach (self::STATUS as $status => $label) {
                if ($jml[$status] > 0 && $nilai[$status] === 0) {
                    $peringatan[] = "Jml \"{$label}\" terisi, tetapi nilainya 0 dan nilai rekomendasi ada di status lain.";
                }
            }
        }

        return $peringatan;
    }

    /**
     * Aturan tanggal isian: tahun yang belum selesai diketik (mis. 0001) ditolak.
     *
     * @return array<int, string>
     */
    public static function aturanTanggal(): array
    {
        return ['nullable', 'date', 'after_or_equal:2000-01-01', 'before:2100-01-01'];
    }

    /**
     * @return array<string, string>
     */
    public static function pesanTanggal(): array
    {
        return [
            'after_or_equal' => ':attribute tidak benar. Periksa tahunnya (harus 4 angka, mis. 2026).',
            'before' => ':attribute tidak benar. Periksa tahunnya (harus 4 angka, mis. 2026).',
        ];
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
     * @param  array<int|string, int>  $idPaket  id paket per kunci baris, bila berkas adalah bukti paket tertentu
     * @return int jumlah file yang disimpan
     */
    public function simpanBerkas(array $fileBaris, array $isianBaris, int $userId, array $idPaket = []): int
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
                    'lhp_bpk_ri_rekomendasi_paket_id' => $idPaket[$kunci] ?? null,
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
