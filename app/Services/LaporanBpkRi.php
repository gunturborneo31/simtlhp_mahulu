<?php

namespace App\Services;

use App\Exports\BukuLaporan;
use App\Exports\LembarAcuan;
use App\Exports\LembarDrtlhp;
use App\Exports\LembarMatriksPemantauanBpk;
use App\Models\Document;
use App\Models\LhpBpkRi;
use App\Models\LhpBpkRiLhp;
use App\Models\LhpBpkRiPaketSetoran;
use App\Models\LhpBpkRiRekomendasiPaket;
use App\Models\LhpBpkRiSubObjek;
use App\Models\LhpBpkRiSubObjekTemuan;
use App\Models\LhpBpkRiTemuanRekomendasi;
use App\Models\Opd;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Penyusun data Laporan LHP BPK RI (PRD §9.2, manual p35, p44–47).
 *
 * Aturan yang dipakai seluruh laporan:
 * - Kelompok baris ("kategori") = nama Sub Objek Pemeriksaan.
 * - Nilai Temuan = nilai_temuan; Nilai Rekomendasi = nilai_rekomendasi.
 * - Status tindak lanjut = kolom Jml & Nilai per status pada Matriks (Sesuai / Belum Sesuai / Belum Ditindaklanjuti / TDDAS).
 * - Setoran = nilaiSetoran() rekomendasi di semua laporan.
 * - Tahun & semester mengikuti Tahun Pemeriksaan dan Tanggal LHP.
 */
class LaporanBpkRi implements PenyusunLaporan
{
    /** Rupiah sampai sen; minus dalam kurung dan nol ditulis "-", seperti rekap kerugian Inspektorat. */
    private const FORMAT_RUPIAH = '#,##0.00;(#,##0.00);"-"';

    /**
     * @var array<string, array{menu: string, filter: array<int, string>, lebar_kolom?: array<string, int>, format_kolom?: array<string, string>}>
     */
    public const DAFTAR = [
        'matrik-temuan' => ['menu' => 'Matrik Temuan (2.2)', 'filter' => ['nama_sub_objek', 'tahun', 'opd_id', 'status_tl'], 'label_filter' => ['opd_id' => 'OPD Penanggung Jawab'], 'lebar_kolom' => ['A' => 5, 'B' => 38, 'C' => 6, 'D' => 18, 'E' => 42, 'F' => 6, 'G' => 18, 'H' => 34, 'I' => 24]],
        'daftar-kerugian' => ['menu' => 'Daftar Kerugian Negara dan Daerah Per Laporan', 'filter' => ['objek_pemeriksaan', 'nama_sub_objek', 'opd_id', 'status_tl'], 'label_filter' => ['opd_id' => 'OPD Penanggung Jawab'], 'lebar_kolom' => ['A' => 5, 'B' => 26, 'C' => 40, 'D' => 26, 'E' => 34, 'F' => 26, 'G' => 18, 'H' => 18, 'I' => 18, 'J' => 18, 'K' => 18, 'L' => 14, 'M' => 40], 'format_kolom' => ['G' => self::FORMAT_RUPIAH, 'H' => self::FORMAT_RUPIAH, 'I' => self::FORMAT_RUPIAH, 'J' => self::FORMAT_RUPIAH]],
        'drtlhp' => ['menu' => 'DRTLHP', 'filter' => ['tahun', 'semester']],
        'rekapitulasi' => ['menu' => 'Rekapitulasi Hasil Pemantauan TLHP BPK', 'filter' => []],
        'matriks-rencana-aksi' => ['menu' => 'Matriks Rencana Aksi', 'filter' => ['nama_sub_objek', 'tahun'], 'lebar_kolom' => ['A' => 5, 'B' => 38, 'C' => 42, 'D' => 42, 'E' => 18, 'F' => 24]],
    ];

    /**
     * Pilihan status saat menampilkan/mencetak laporan (tanpa pilihan = semua status).
     *
     * @var array<string, string>
     */
    public const PILIHAN_STATUS = [
        'sesuai' => 'Selesai',
        'belum_sesuai' => 'Dalam Proses',
        'belum_ditindaklanjuti' => 'Belum Ditindaklanjuti',
        'tddas' => 'Sulit Ditindaklanjuti',
    ];

    private const PEMDA = 'PEMERINTAH KABUPATEN MAHAKAM ULU';

    public function daftar(): array
    {
        return self::DAFTAR;
    }

    public function susun(string $laporan, array $filter): array
    {
        return match ($laporan) {
            'matrik-temuan' => $this->matrikTemuan($filter),
            'daftar-kerugian' => $this->daftarKerugian($filter),
            'drtlhp' => $this->drtlhp($filter),
            'rekapitulasi' => $this->rekapitulasi(),
            'matriks-rencana-aksi' => $this->matriksRencanaAksi($filter),
        };
    }

    public function ekspor(string $laporan, array $hasil, array $filter, array $tandaTangan): ?BukuLaporan
    {
        $data = $hasil['data'];
        $judul = fn (string $periode): array => ['DAFTAR REKAPITULASI HASIL PEMANTAUAN TINDAK LANJUT HASIL PEMERIKSAAN BPK RI (DRTLHP)', 'PADA PEMERINTAH KABUPATEN MAHAKAM ULU', $periode];

        return match ($laporan) {
            'matrik-temuan' => new BukuLaporan($this->lembarMatriks($data['lhp'], $filter)),
            'drtlhp' => new BukuLaporan([new LembarDrtlhp(
                $judul(([1 => 'SEMESTER I ', 2 => 'SEMESTER II '][$filter['semester'] ?? 1] ?? '').(isset($filter['tahun']) ? 'TAHUN '.$filter['tahun'] : 'SEMUA TAHUN')),
                ['No.', 'Pemeriksaan'],
                $data['baris']->values()->map(fn (array $baris, int $i): array => [[$i + 1, $baris['objek']], $baris['ringkas']])->all(),
                LhpBpkRiTemuanRekomendasi::STATUS, $filter, $tandaTangan,
            )]),
            'rekapitulasi' => new BukuLaporan([new LembarDrtlhp(
                $judul('SELURUH TAHUN'),
                ['Tahun'],
                collect($data['baris'])->map(fn (array $ringkas, int|string $tahun): array => [[(int) $tahun], $ringkas])->values()->all(),
                LhpBpkRiTemuanRekomendasi::STATUS, $filter, $tandaTangan,
            )]),
            default => null,
        };
    }

    public function pilihanFilter(?int $tahun): array
    {
        return [
            'tahun' => collect(range(now()->year, 2014))->mapWithKeys(fn (int $tahun): array => [$tahun => $tahun]),
            'semester' => collect([1 => 'Semester I', 2 => 'Semester II', 0 => 'Setahun']),
            'objek_pemeriksaan' => $this->daftarObjekPemeriksaan()->mapWithKeys(fn (string $objek): array => [$objek => $objek]),
            'nama_sub_objek' => LhpBpkRiSubObjek::query()
                ->when($tahun, fn (Builder $query) => $query->whereHas('lhp', fn (Builder $q) => $q->where('tahun_pemeriksaan', $tahun)))
                ->orderBy('nama_sub_objek')
                ->distinct()
                ->pluck('nama_sub_objek', 'nama_sub_objek'),
            'opd_id' => self::pilihanOpd($tahun),
            'status_tl' => collect(self::PILIHAN_STATUS),
        ];
    }

    /**
     * OPD penanggung jawab yang punya rekomendasi (atau LHP) pada tahun tersebut, urut kode.
     *
     * @return Collection<int, string>
     */
    public static function pilihanOpd(?int $tahun): Collection
    {
        $lhp = fn (Builder $query) => $query->when($tahun, fn (Builder $q) => $q->where('tahun_pemeriksaan', $tahun));
        $dariRekomendasi = LhpBpkRiTemuanRekomendasi::query()
            ->whereHas('temuan.subObjek.lhp', $lhp)
            ->whereNotNull('opd_id')
            ->pluck('opd_id');
        $dariLhp = LhpBpkRiLhp::query()->tap($lhp)->whereNotNull('opd_id')->pluck('opd_id');

        return Opd::whereIn('id', $dariRekomendasi->merge($dariLhp)->unique())->orderBy('kode')->get()->pluck('kode_nama', 'id');
    }

    /**
     * OPD penanggung jawab rekomendasi: OPD pada rekomendasi, atau OPD LHP bila rekomendasi belum diberi OPD.
     */
    private static function opdRekomendasi(LhpBpkRiTemuanRekomendasi $rekomendasi, LhpBpkRiSubObjek $sub): ?int
    {
        return $rekomendasi->opd_id ?? $sub->lhp->opd_id;
    }

    /**
     * @param  array<string, mixed>  $filter
     */
    private function matrikTemuan(array $filter): array
    {
        return [
            'judul' => [
                'MATRIKS PEMANTAUAN TINDAK LANJUT',
                'LAPORAN HASIL PEMERIKSAAN BPK RI ATAS LAPORAN KEUANGAN '.self::PEMDA.(isset($filter['tahun']) ? ' TAHUN '.$filter['tahun'] : ' SEMUA TAHUN'),
                ...self::judulStatus($filter),
            ],
            'ringkasan' => [],
            'data' => ['grup' => $grup = $this->grupSubObjek($filter), 'lhp' => $this->grupLhp($grup)],
        ];
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array<int, string>
     */
    private static function judulStatus(array $filter): array
    {
        return isset($filter['status_tl']) ? ['STATUS TINDAK LANJUT: '.strtoupper(self::PILIHAN_STATUS[$filter['status_tl']])] : [];
    }

    /**
     * Temuan yang sama dikelompokkan ulang per LHP, seperti satu file "Matriks Pemantauan Tindak Lanjut" BPK.
     *
     * @param  Collection<string, Collection<int, LhpBpkRiSubObjekTemuan>>  $grup
     * @return Collection<int, array{lhp: LhpBpkRiLhp, temuans: Collection<int, LhpBpkRiSubObjekTemuan>}>
     */
    private function grupLhp(Collection $grup): Collection
    {
        return $grup->flatten(1)
            ->groupBy(fn (LhpBpkRiSubObjekTemuan $temuan): int => $temuan->subObjek->lhp_bpk_ri_lhp_id)
            ->sortKeys()
            ->map(fn (Collection $temuans): array => ['lhp' => $temuans->first()->subObjek->lhp, 'temuans' => $temuans->sortBy('id')->values()])
            ->values();
    }

    /**
     * Satu lembar per LHP; nama lembar dari nomor LHP dan dibuat unik.
     *
     * @param  Collection<int, array{lhp: LhpBpkRiLhp, temuans: Collection<int, LhpBpkRiSubObjekTemuan>}>  $daftar
     * @param  array<string, mixed>  $filter
     * @return array<int, LembarMatriksPemantauanBpk>
     */
    private function lembarMatriks(Collection $daftar, array $filter): array
    {
        if ($daftar->isEmpty()) {
            return [new LembarMatriksPemantauanBpk(null, 'Matriks Pemantauan', $filter)];
        }

        $terpakai = [];

        return $daftar->map(function (array $isi) use (&$terpakai, $filter): LembarMatriksPemantauanBpk {
            $dasar = LembarAcuan::judulSheet($isi['lhp']->nomor_lhp ?: 'Matriks Pemantauan');
            $judul = $dasar;
            for ($i = 2; in_array(mb_strtolower($judul), $terpakai, true); $i++) {
                $judul = mb_substr($dasar, 0, 31 - mb_strlen(" ({$i})"))." ({$i})";
            }
            $terpakai[] = mb_strtolower($judul);

            return new LembarMatriksPemantauanBpk($isi, $judul, $filter);
        })->all();
    }

    /**
     * Isi kolom 9–16 (Jml & Nilai per status). Data lama yang belum punya Jml/Nilai per status
     * memakai status rekomendasi dengan Jml & Nilai rekomendasinya.
     *
     * @return array<string, array{jml: int, nilai: float}>
     */
    public static function hasilPemantauan(LhpBpkRiTemuanRekomendasi $rekomendasi): array
    {
        $hasil = [];
        foreach (array_keys(LhpBpkRiTemuanRekomendasi::STATUS) as $status) {
            $hasil[$status] = [
                'jml' => (int) $rekomendasi->{LhpBpkRiTemuanRekomendasi::KOLOM_JML_STATUS[$status]},
                'nilai' => (float) $rekomendasi->{LhpBpkRiTemuanRekomendasi::KOLOM_NILAI_STATUS[$status]},
            ];
        }

        $status = $rekomendasi->status;
        if (isset($hasil[$status])) {
            if (array_sum(array_column($hasil, 'jml')) === 0) {
                $hasil[$status]['jml'] = max(1, (int) $rekomendasi->jumlah_rekomendasi);
            }
            if (array_sum(array_column($hasil, 'nilai')) == 0) {
                $hasil[$status]['nilai'] = (float) $rekomendasi->nilai_rekomendasi;
            }
        }

        return $hasil;
    }

    /**
     * Per Sub Objek → per temuan → per paket pekerjaan: Nilai Rekomendasi, Nilai Sesuai, setoran, dan sisanya
     * (Nilai Rekomendasi − Setor). Rekomendasi administrasi (tanpa nilai rupiah) bukan kerugian sehingga tidak ditampilkan.
     *
     * @param  array<string, mixed>  $filter
     */
    private function daftarKerugian(array $filter): array
    {
        $grup = $this->grupSubObjek($filter)->map(function (Collection $temuans): array {
            $baris = $temuans
                // Temuan dengan LHP yang sama diletakkan berurutan agar sel "Nomor & Tgl LHP" bisa digabung.
                ->sortBy(fn (LhpBpkRiSubObjekTemuan $temuan): array => [$temuan->subObjek->lhp_bpk_ri_lhp_id, $temuan->id])
                ->map(function (LhpBpkRiSubObjekTemuan $temuan): array {
                    $rekomendasis = $temuan->rekomendasis->toBase()
                        ->filter(fn (LhpBpkRiTemuanRekomendasi $rekomendasi): bool => (float) $rekomendasi->nilai_rekomendasi > 0 || $rekomendasi->nilaiSetoran() > 0);

                    return [
                        'temuan' => $temuan,
                        'lhp' => $temuan->subObjek->lhp,
                        'opd' => $rekomendasis->map(fn (LhpBpkRiTemuanRekomendasi $rekomendasi): ?string => $rekomendasi->opd?->nama ?? $temuan->subObjek->lhp->opd?->nama)
                            ->filter()->unique()->values(),
                        'rincian' => $rekomendasis->flatMap(fn (LhpBpkRiTemuanRekomendasi $rekomendasi): array => $this->rincianKerugian($rekomendasi, $temuan))->values(),
                    ];
                })
                ->filter(fn (array $isi): bool => $isi['rincian']->isNotEmpty())
                ->values();

            // Banyak baris tabel berurutan dengan LHP yang sama (untuk rowspan); 0 = sudah tergabung dengan baris di atasnya.
            $baris = $baris->map(function (array $isi, int $i) use ($baris): array {
                $sebelumnya = $baris[$i - 1] ?? null;
                $isi['rentang_lhp'] = $sebelumnya && $sebelumnya['lhp']->is($isi['lhp'])
                    ? 0
                    : $baris->slice($i)->takeWhile(fn (array $lain): bool => $lain['lhp']->is($isi['lhp']))
                        ->sum(fn (array $lain): int => $lain['rincian']->count());

                return $isi;
            });
            $rincian = $baris->flatMap(fn (array $isi): Collection => $isi['rincian']);

            return [
                'baris' => $baris,
                'jumlah' => collect(['nilai', 'tindak_lanjut', 'setor', 'sisa'])
                    ->mapWithKeys(fn (string $kunci): array => [$kunci => round((float) $rincian->sum($kunci), 2)])->all(),
            ];
        })->filter(fn (array $grup): bool => $grup['baris']->isNotEmpty());

        return [
            'judul' => [
                'DAFTAR KERUGIAN NEGARA/DAERAH',
                'HASIL PEMERIKSAAN BPK RI PERWAKILAN PROVINSI KALIMANTAN TIMUR',
                'PADA PEMERINTAHAN KABUPATEN MAHAKAM ULU',
                strtoupper($filter['objek_pemeriksaan'] ?? 'SEMUA OBJEK PEMERIKSAAN'),
                ...(($opd = Opd::find($filter['opd_id'] ?? null)) ? ['OPD PENANGGUNG JAWAB: '.strtoupper($opd->nama)] : []),
                ...self::judulStatus($filter),
            ],
            'ringkasan' => [],
            'data' => ['grup' => $grup],
        ];
    }

    /**
     * Baris Daftar Kerugian satu rekomendasi: satu baris per paket. Setoran yang tercatat di rekomendasi tetapi belum
     * dirinci ke paketnya ditulis di baris tersendiri, supaya tidak hilang dan tidak ditebak milik paket yang mana.
     *
     * @return array<int, array<string, mixed>>
     */
    private function rincianKerugian(LhpBpkRiTemuanRekomendasi $rekomendasi, LhpBpkRiSubObjekTemuan $temuan): array
    {
        $pakets = $rekomendasi->pakets;
        $nilai = (float) $rekomendasi->nilai_rekomendasi;
        $sesuai = self::hasilPemantauan($rekomendasi)['sesuai']['nilai'];
        $setor = $rekomendasi->nilaiSetoran();
        $berkas = $rekomendasi->berkasTindakLanjut->toBase();

        // Satu paket atau nilai paket belum diisi: angka rekomendasi berlaku untuk seluruh paketnya.
        if ($pakets->count() < 2 || LhpBpkRiTemuanRekomendasi::nilaiDariPaket($pakets) === null) {
            $namaPaket = $pakets->pluck('nama_paket')->all()
                // Ringkasan nama paket pada temuan bisa berasal dari paket milik rekomendasi lain.
                ?: [$temuan->pakets()->exists() ? '-' : $temuan->paket_pekerjaan];

            return [self::barisKerugian($namaPaket, $pakets->pluck('nama_penyedia')->all(), $nilai, $sesuai, $setor, $rekomendasi->tanggal_setor, $berkas, $pakets->toBase()->flatMap(fn (LhpBpkRiRekomendasiPaket $paket): Collection => $paket->setorans->toBase()))];
        }

        // Sudah selesai seluruhnya tanpa rincian: setiap paket pasti selesai sebesar nilainya.
        $bagi = fn (float $total, Collection $isian): Collection => $isian->sum() == 0 && $total > 0 && round($total - $nilai, 2) == 0
            ? $pakets->toBase()->map(fn (LhpBpkRiRekomendasiPaket $paket): float => (float) $paket->nilai)
            : $isian;
        $sesuaiPaket = $bagi($sesuai, $pakets->toBase()->map(fn (LhpBpkRiRekomendasiPaket $paket): float => (float) $paket->nilai_sesuai));
        $setorPaket = $bagi($setor, $pakets->toBase()->map(fn (LhpBpkRiRekomendasiPaket $paket): float => $paket->nilaiSetoran()));
        $tanggalUmum = $pakets->pluck('tanggal_setor')->filter()->isEmpty() ? $rekomendasi->tanggal_setor : null;
        $berkasPaket = $berkas->groupBy(fn (Document $dokumen): int => (int) $dokumen->lhp_bpk_ri_rekomendasi_paket_id);

        $baris = $pakets->toBase()->map(fn (LhpBpkRiRekomendasiPaket $paket, int $i): array => self::barisKerugian(
            [$paket->nama_paket], [$paket->nama_penyedia], (float) $paket->nilai, $sesuaiPaket[$i], $setorPaket[$i],
            $paket->tanggal_setor ?? ($setorPaket[$i] > 0 ? $tanggalUmum : null),
            $berkasPaket->get($paket->id, collect()), $paket->setorans->toBase(),
        ))->all();

        $sisaSesuai = round($sesuai - $sesuaiPaket->sum(), 2);
        $sisaSetor = round($setor - $setorPaket->sum(), 2);
        $berkasUmum = $berkasPaket->get(0, collect());
        if ($sisaSesuai != 0 || $sisaSetor != 0) {
            $baris[] = self::barisKerugian(['Setoran belum dirinci per paket'], [], 0, $sisaSesuai, $sisaSetor, $tanggalUmum, $berkasUmum);
        } elseif ($berkasUmum->isNotEmpty()) {
            $baris[0]['bukti_umum'] = $berkasUmum;
        }

        return $baris;
    }

    /**
     * @param  array<int, ?string>  $paket
     * @param  array<int, ?string>  $penyedia
     * @param  Collection<int, Document>  $bukti
     * @param  ?Collection<int, LhpBpkRiPaketSetoran>  $setoran  rincian cicilan; ditulis satu per satu bila lebih dari satu
     * @return array<string, mixed>
     */
    private static function barisKerugian(array $paket, array $penyedia, float $nilai, float $sesuai, float $setor, ?CarbonInterface $tanggal, Collection $bukti, ?Collection $setoran = null): array
    {
        $cicilan = $setoran?->count() > 1
            ? $setoran->sortBy(fn (LhpBpkRiPaketSetoran $baris): string => $baris->tanggal?->format('Y-m-d') ?? '9999')->values()
            : collect();
        $semester = fn (CarbonInterface $tgl): string => 'Semester '.($tgl->month <= 6 ? 'I' : 'II').' '.$tgl->year;

        return [
            'paket' => $paket,
            'penyedia' => $penyedia,
            'nilai' => $nilai,
            'tindak_lanjut' => $sesuai,
            'setor' => $setor,
            'sisa' => round($nilai - $setor, 2),
            'tanggal_setor' => $tanggal,
            'cicilan' => $cicilan,
            'semester' => $cicilan->pluck('tanggal')->filter()->map($semester)->unique()->implode("\n") ?: ($tanggal ? $semester($tanggal) : null),
            'bukti' => $bukti,
            'bukti_umum' => collect(),
        ];
    }

    /**
     * DRTLHP per Obyek Pemeriksaan (Surat Tugas) untuk satu semester.
     *
     * @param  array<string, mixed>  $filter
     */
    private function drtlhp(array $filter): array
    {
        $temuans = $this->grupSubObjek($filter)->flatten(1);
        $semester = [1 => 'SEMESTER I ', 2 => 'SEMESTER II '][$filter['semester'] ?? 1] ?? '';

        $baris = $this->daftarObjekPemeriksaan()->map(fn (string $objek): array => [
            'objek' => $objek,
            'ringkas' => $this->ringkasStatus($temuans->filter(fn (LhpBpkRiSubObjekTemuan $temuan): bool => $this->objekPemeriksaan($temuan) === $objek)),
        ]);
        $total = $this->ringkasStatus($temuans);

        return [
            'judul' => [
                'DAFTAR REKAPITULASI HASIL PEMANTAUAN TINDAK LANJUT HASIL PEMERIKSAAN (DRTLHP)',
                'PADA PEMERINTAHAN KABUPATEN MAHAKAM ULU',
                $semester.(isset($filter['tahun']) ? 'TAHUN '.$filter['tahun'] : 'SEMUA TAHUN'),
            ],
            'ringkasan' => [],
            'data' => ['baris' => $baris, 'total' => $total, 'persentase' => $this->persentase($total)],
        ];
    }

    /**
     * Rekap seluruh tahun, satu baris per Tahun Pemeriksaan.
     */
    private function rekapitulasi(): array
    {
        $temuans = $this->grupSubObjek([])->flatten(1);

        $baris = $temuans->groupBy(fn (LhpBpkRiSubObjekTemuan $temuan) => $temuan->subObjek->lhp->tahun_pemeriksaan)
            ->sortKeysDesc()
            ->map(fn (Collection $temuanTahun): array => $this->ringkasStatus($temuanTahun));
        $total = $this->ringkasStatus($temuans);

        return [
            'judul' => ['REKAPITULASI HASIL PEMANTAUAN TINDAK LANJUT HASIL PEMERIKSAAN BPK'],
            'ringkasan' => [],
            'data' => ['baris' => $baris, 'total' => $total, 'persentase' => $this->persentase($total)],
        ];
    }

    /**
     * @param  array<string, mixed>  $filter
     */
    private function matriksRencanaAksi(array $filter): array
    {
        return [
            'judul' => [
                'RENCANA AKSI (ACTION PLAN) TINDAK LANJUT REKOMENDASI DALAM LAPORAN HASIL PEMERIKSAAN',
                'ATAS LAPORAN KEUANGAN '.self::PEMDA.(isset($filter['tahun']) ? ' TAHUN ANGGARAN '.$filter['tahun'] : ' SEMUA TAHUN ANGGARAN'),
                'DI UJOH BILANG',
                'BPK PERWAKILAN PROVINSI KALIMANTAN TIMUR',
            ],
            'ringkasan' => [],
            'data' => ['grup' => $this->grupSubObjek($filter)],
        ];
    }

    /**
     * Temuan dikelompokkan per nama Sub Objek. Sub objek tanpa temuan tetap
     * menjadi kelompok (kosong) seperti tampilan laporan di manual.
     *
     * @param  array<string, mixed>  $filter
     * @return Collection<string, Collection<int, LhpBpkRiSubObjekTemuan>>
     */
    private function grupSubObjek(array $filter): Collection
    {
        $subObjeks = LhpBpkRiSubObjek::query()
            ->whereHas('lhp', function (Builder $query) use ($filter): void {
                $query->when($filter['tahun'] ?? null, fn (Builder $q, $tahun) => $q->where('tahun_pemeriksaan', $tahun))
                    ->when($filter['objek_pemeriksaan'] ?? null, fn (Builder $q, $objek) => $q->whereHas('lhpBpkRi', fn (Builder $st) => $st->where('objek_pemeriksaan', $objek)));
            })
            ->when($filter['nama_sub_objek'] ?? null, fn (Builder $query, $nama) => $query->where('nama_sub_objek', $nama))
            ->with(['lhp.lhpBpkRi', 'lhp.opd', 'temuans' => fn ($query) => $query->orderBy('id')->with(['rekomendasis' => fn ($q) => $q->orderBy('id')->with(['opd', 'berkasTindakLanjut', 'pakets.setorans'])])])
            ->orderBy('id')
            ->get();

        $semester = $filter['semester'] ?? null;
        if ($semester) {
            $subObjeks = $subObjeks->filter(fn (LhpBpkRiSubObjek $sub): bool => $semester == 1
                ? $sub->lhp->tanggal_lhp->month <= 6
                : $sub->lhp->tanggal_lhp->month > 6);
        }

        // Filter OPD & status: hanya rekomendasi yang cocok; temuan tanpa rekomendasi yang cocok tidak ditampilkan.
        $opd = $filter['opd_id'] ?? null;
        $status = $filter['status_tl'] ?? null;
        if ($opd || $status) {
            $subObjeks->each(function (LhpBpkRiSubObjek $sub) use ($opd, $status): void {
                $sub->setRelation('temuans', $sub->temuans
                    ->each(fn (LhpBpkRiSubObjekTemuan $temuan) => $temuan->setRelation('rekomendasis', $temuan->rekomendasis
                        ->filter(fn (LhpBpkRiTemuanRekomendasi $rekomendasi): bool => (! $opd || self::opdRekomendasi($rekomendasi, $sub) === $opd)
                            && (! $status || self::hasilPemantauan($rekomendasi)[$status]['jml'] > 0))
                        ->values()))
                    ->filter(fn (LhpBpkRiSubObjekTemuan $temuan): bool => $temuan->rekomendasis->isNotEmpty())
                    ->values());
            });
            $subObjeks = $subObjeks->filter(fn (LhpBpkRiSubObjek $sub): bool => $sub->temuans->isNotEmpty());
        }

        return $subObjeks
            ->groupBy('nama_sub_objek')
            ->map(fn (Collection $subs) => $subs->flatMap(fn (LhpBpkRiSubObjek $sub) => $sub->temuans->each(fn ($temuan) => $temuan->setRelation('subObjek', $sub)))->values());
    }

    /**
     * @return Collection<int, string>
     */
    private function daftarObjekPemeriksaan(): Collection
    {
        return LhpBpkRi::orderBy('tanggal_st')->orderBy('id')->get()
            ->map(fn (LhpBpkRi $st): string => $st->objek_pemeriksaan ?: $st->perihal_surat_tugas)
            ->unique()
            ->values();
    }

    private function objekPemeriksaan(LhpBpkRiSubObjekTemuan $temuan): string
    {
        $st = $temuan->subObjek->lhp->lhpBpkRi;

        return $st->objek_pemeriksaan ?: $st->perihal_surat_tugas;
    }

    /**
     * Jumlah & nilai dibaca dari kolom Jml/Nilai Matriks (lihat hasilPemantauan) agar sama dengan Matrik Temuan (2.2).
     *
     * @param  Collection<int, LhpBpkRiSubObjekTemuan>  $temuans
     * @return array{temuan_jumlah: int, temuan_nilai: float, rekomendasi_jumlah: int, rekomendasi_nilai: float, status: array<string, array{jumlah: int, nilai: float}>}
     */
    private function ringkasStatus(Collection $temuans): array
    {
        $rekomendasi = $temuans->flatMap->rekomendasis->toBase();
        $hasil = $rekomendasi->map(fn (LhpBpkRiTemuanRekomendasi $baris): array => self::hasilPemantauan($baris));

        return [
            'temuan_jumlah' => (int) $temuans->sum(fn (LhpBpkRiSubObjekTemuan $temuan): int => $temuan->jumlah_temuan ?: 1),
            'temuan_nilai' => (float) $temuans->sum('nilai_temuan'),
            'rekomendasi_jumlah' => (int) $rekomendasi->sum(fn (LhpBpkRiTemuanRekomendasi $baris): int => $baris->jumlah_rekomendasi ?: 1),
            'rekomendasi_nilai' => (float) $rekomendasi->sum('nilai_rekomendasi'),
            'status' => collect(LhpBpkRiTemuanRekomendasi::STATUS)->map(fn (string $label, string $kode): array => [
                'jumlah' => (int) $hasil->sum("{$kode}.jml"),
                'nilai' => round((float) $hasil->sum("{$kode}.nilai"), 2),
            ])->all(),
        ];
    }

    /**
     * @param  array{rekomendasi_jumlah: int, status: array<string, array{jumlah: int, nilai: float}>}  $total
     * @return array<string, float>
     */
    private function persentase(array $total): array
    {
        return collect($total['status'])->map(fn (array $status): float => $total['rekomendasi_jumlah'] > 0
            ? round($status['jumlah'] / $total['rekomendasi_jumlah'] * 100, 2)
            : 0.0)->all();
    }
}
