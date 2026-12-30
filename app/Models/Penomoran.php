<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu baris register penomoran LHP/NHP: pengajuan auditor beserta nomor yang ditetapkan petugas
 * (Pedoman Penomoran LHP dan NHP). Nomor yang sudah ditetapkan tidak bisa diubah atau dihapus.
 */
class Penomoran extends Model
{
    public const LHP = 'LHP';

    public const NHP = 'NHP';

    /**
     * @var array<string, string>
     */
    public const JENIS_DOKUMEN = [
        self::LHP => 'LHP (Laporan Hasil Pengawasan)',
        self::NHP => 'NHP (Naskah Hasil Pengawasan)',
    ];

    /**
     * Kode jenis kegiatan pengawasan (Pedoman bagian IV).
     *
     * @var array<string, string>
     */
    public const KODE_JENIS = [
        'AUD' => 'Audit',
        'REV' => 'Reviu',
        'EVA' => 'Evaluasi',
        'MON' => 'Monitoring/Pemantauan',
        'PL' => 'Pengawasan Lainnya',
    ];

    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_DITETAPKAN = 'ditetapkan';

    public const STATUS_DIKEMBALIKAN = 'dikembalikan';

    /**
     * Berkas wajib pengajuan: nama isian form => jenis dokumen (Pedoman bagian V).
     *
     * @var array<string, string>
     */
    public const BERKAS = [
        'berkas_draf' => Document::JENIS_PENOMORAN_DRAF,
        'berkas_st' => Document::JENIS_PENOMORAN_ST,
    ];

    /**
     * @var array<string, string>
     */
    public const LABEL_BERKAS = [
        'berkas_draf' => 'Halaman Depan Draf Final',
        'berkas_st' => 'Surat Tugas',
    ];

    private const BULAN_ROMAWI = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    protected $fillable = [
        'jenis_dokumen',
        'kode_jenis',
        'judul',
        'opd_id',
        'nomor_st',
        'tanggal_st',
        'status',
        'catatan',
        'tahun',
        'nomor_urut',
        'nomor',
        'tanggal_terbit',
        'tanggal_diserahkan',
        'diajukan_oleh',
        'ditetapkan_oleh',
        'ditetapkan_at',
    ];

    protected $casts = [
        'tanggal_st' => 'date',
        'tanggal_terbit' => 'date',
        'tanggal_diserahkan' => 'date',
        'ditetapkan_at' => 'datetime',
        'tahun' => 'integer',
        'nomor_urut' => 'integer',
    ];

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class);
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditetapkan_oleh');
    }

    /**
     * Data LHP Inspektorat yang memakai nomor ini (paling banyak satu).
     */
    public function lhpInspektorat(): HasOne
    {
        return $this->hasOne(LhpInspektorat::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Nomor LHP yang bisa dipilih pada form LHP Inspektorat: sudah ditetapkan dan belum dipakai LHP lain.
     */
    public function scopeTersediaUntukLhp(Builder $query, ?int $lhpId = null): void
    {
        $query->where('jenis_dokumen', self::LHP)
            ->where('status', self::STATUS_DITETAPKAN)
            ->whereDoesntHave('lhpInspektorat', fn (Builder $lhp) => $lhp->when($lhpId, fn (Builder $q) => $q->whereKeyNot($lhpId)));
    }

    /**
     * Tanggal hari ini di Mahakam Ulu (WITA); jam aplikasi memakai UTC sehingga tanggalnya bisa berbeda.
     */
    public static function hariIni(): Carbon
    {
        return Carbon::parse(now(config('app.timezone_tampilan'))->toDateString());
    }

    public static function susunNomor(string $jenisDokumen, string $kodeJenis, int $nomorUrut, CarbonInterface $tanggalTerbit): string
    {
        return sprintf(
            '%s/%03d/%s/%s/%s/%s/%d',
            config('penomoran.kode'), $nomorUrut, $jenisDokumen, $kodeJenis, config('penomoran.unit'),
            self::BULAN_ROMAWI[$tanggalTerbit->month], $tanggalTerbit->year,
        );
    }

    /**
     * Nomor urut berikutnya: satu urutan untuk semua jenis kegiatan, terpisah antara LHP dan NHP, mulai 1 setiap tahun terbit.
     */
    public static function urutBerikutnya(string $jenisDokumen, int $tahun): int
    {
        return (int) self::where('jenis_dokumen', $jenisDokumen)->where('tahun', $tahun)->max('nomor_urut') + 1;
    }

    public function bisaDiubahOleh(User $user): bool
    {
        return $this->status !== self::STATUS_DITETAPKAN
            && ($user->hasRole('Admin') || ($user->hasRole('Pengelola Data') && $this->diajukan_oleh === $user->id));
    }

    /**
     * Tetapkan nomor pengajuan ini.
     *
     * @throws ValidationException
     */
    public function tetapkan(CarbonInterface $tanggalTerbit, User $petugas): void
    {
        DB::transaction(function () use ($tanggalTerbit, $petugas): void {
            // Diubah lebih dulu agar database terkunci: dua petugas yang menekan Tetapkan bersamaan tidak mendapat urutan yang sama.
            $terkunci = self::whereKey($this->id)->where('status', self::STATUS_MENUNGGU)->update(['status' => self::STATUS_DITETAPKAN]);
            if ($terkunci === 0) {
                throw ValidationException::withMessages(['tanggal_terbit' => 'Pengajuan ini sudah diproses. Muat ulang halaman untuk melihat hasilnya.']);
            }
            $this->refresh();

            $terakhir = self::where('jenis_dokumen', $this->jenis_dokumen)->where('tahun', $tanggalTerbit->year)->orderByDesc('nomor_urut')->first();
            if ($terakhir && $tanggalTerbit->lt($terakhir->tanggal_terbit)) {
                throw ValidationException::withMessages([
                    'tanggal_terbit' => 'Penomoran harus berurutan menurut tanggal terbit. Nomor terakhir ('.$terakhir->nomor.') terbit '.$terakhir->tanggal_terbit->format('d-m-Y').', jadi tanggal terbit tidak boleh sebelum itu.',
                ]);
            }

            $nomorUrut = ($terakhir?->nomor_urut ?? 0) + 1;
            $this->update([
                'tahun' => $tanggalTerbit->year,
                'nomor_urut' => $nomorUrut,
                'nomor' => self::susunNomor($this->jenis_dokumen, $this->kode_jenis, $nomorUrut, $tanggalTerbit),
                'tanggal_terbit' => $tanggalTerbit,
                'catatan' => null,
                'ditetapkan_oleh' => $petugas->id,
                'ditetapkan_at' => now(),
            ]);
        });
    }
}
