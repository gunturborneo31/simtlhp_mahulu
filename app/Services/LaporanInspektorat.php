<?php

namespace App\Services;

use App\Exports\BukuLaporan;
use App\Exports\LembarAcuan;
use App\Exports\LembarDataTemuan;
use App\Exports\LembarDrtlhp;
use App\Exports\LembarIkhtisarKerugian;
use App\Exports\LembarMatrikTemuan;
use App\Exports\LembarRekapTemuan;
use App\Exports\LembarRekapTindakLanjut;
use App\Models\Document;
use App\Models\JenisPengawasan;
use App\Models\LhpInspektorat;
use App\Models\LhpInspektoratPenanggungJawab;
use App\Models\LhpInspektoratPenanggungJawabSetoran;
use App\Models\LhpInspektoratRekomendasi;
use App\Models\LhpInspektoratTemuan;
use App\Models\Opd;
use App\Models\Rekomendasi;
use App\Models\Temuan;
use Illuminate\Support\Collection;

/**
 * Penyusun data Laporan LHP Inspektorat 1.2–1.7 (PRD §8.4, manual p29–33).
 *
 * Aturan yang dipakai seluruh laporan:
 * - Hanya LHP berstatus Setuju (sudah divalidasi) yang dilaporkan.
 * - Satu LHP memiliki banyak temuan; setiap temuan memiliki Nilai Temuan dan rekomendasinya sendiri.
 * - Nilai sebuah rekomendasi = jumlah Nilai TPGR pada rekomendasi tersebut.
 * - Status tindak lanjut rekomendasi = Kategori (S/DP/B/TDDAS).
 * - Kerugian Negara/Daerah/Kampung mengikuti Jenis Kerugian rekomendasi.
 */
class LaporanInspektorat implements PenyusunLaporan
{
    public const STATUS = ['S', 'DP', 'B', 'TDDAS'];

    public const JENIS_KERUGIAN = ['negara', 'daerah', 'kampung'];

    public const LABEL_STATUS = [
        'S' => 'Selesai',
        'DP' => 'Dalam Proses',
        'B' => 'Belum Ditindaklanjuti',
        'TDDAS' => 'Tidak Dapat Ditindaklanjuti dengan Alasan yang Sah',
    ];

    /**
     * Pilihan status saat menampilkan/mencetak laporan (tanpa pilihan = semua status).
     *
     * @var array<string, string>
     */
    public const PILIHAN_STATUS = [
        'S' => 'Selesai',
        'DP' => 'Dalam Proses',
        'B' => 'Belum Ditindaklanjuti',
        'TDDAS' => 'Sulit Ditindaklanjuti',
    ];

    /**
     * @var array<string, array{menu: string, filter: array<int, string>}>
     */
    public const DAFTAR = [
        'matrik-temuan' => ['menu' => 'Matrik Temuan (1.2)', 'filter' => ['opd_id', 'jenis_pengawasan_id', 'tahun', 'status_tl']],
        'rincian-kerugian' => ['menu' => 'Rincian Kerugian (1.3)', 'filter' => ['opd_id', 'jenis_pengawasan_id', 'tahun', 'status_tl']],
        'rekapitulasi-1' => ['menu' => 'Data Rekapitulasi 1 (1.4)', 'filter' => ['tahun', 'semester']],
        'rekapitulasi-2' => ['menu' => 'Data Rekapitulasi 2 (1.5)', 'filter' => []],
        'kerugian-negara-daerah' => ['menu' => 'Temuan Kerugian Negara & Daerah (1.6)', 'filter' => ['tahun']],
        'rekapitulasi-skpd' => ['menu' => 'Rekapitulasi TLHP SKPD (1.7)', 'filter' => ['opd_id', 'jenis_pengawasan_id', 'tahun']],
    ];

    private const INSTANSI = 'INSPEKTORAT KABUPATEN MAHAKAM ULU';

    public function daftar(): array
    {
        return self::DAFTAR;
    }

    /**
     * @param  array{tahun?: int|null, semester?: int|null, opd_id?: int|null, nomor_lhp?: string|null, nomor_st?: string|null, jenis_pengawasan_id?: int|null}  $filter
     * @return array{judul: array<int, string>, ringkasan: array<int, string>, data: array<string, mixed>}
     */
    public function susun(string $laporan, array $filter): array
    {
        return match ($laporan) {
            'matrik-temuan' => $this->matrikTemuan($filter),
            'rincian-kerugian' => $this->rincianKerugian($filter),
            'rekapitulasi-1' => $this->rekapitulasi1($filter),
            'rekapitulasi-2' => $this->rekapitulasi2(),
            'kerugian-negara-daerah' => $this->kerugianNegaraDaerah($filter),
            'rekapitulasi-skpd' => $this->rekapitulasiSkpd($filter),
        };
    }

    public function ekspor(string $laporan, array $hasil, array $filter, array $tandaTangan): ?BukuLaporan
    {
        $data = $hasil['data'];
        $judul = fn (string $periode): array => ['DAFTAR REKAPITULASI HASIL PEMANTAUAN TINDAK LANJUT HASIL PEMERIKSAAN INSPEKTORAT (DRTLHP)', 'PADA PEMERINTAH KABUPATEN MAHAKAM ULU', $periode];
        $label = ['S' => 'Sesuai', ...array_slice(self::LABEL_STATUS, 1)];

        return new BukuLaporan(match ($laporan) {
            'matrik-temuan' => $this->lembarMatrik($data['grup'], $filter, $tandaTangan),
            'rincian-kerugian' => [new LembarIkhtisarKerugian($data, $filter, $tandaTangan)],
            'rekapitulasi-1' => [new LembarDrtlhp(
                $judul($this->periode($filter)),
                ['No.', 'Pemeriksaan'],
                $this->barisTerisi($data['baris'])->map(fn (array $baris, int $i): array => [[$i + 1, LembarAcuan::namaPemeriksaan($baris['jenis']->name)], $baris['ringkas']])->all(),
                $label, $filter, $tandaTangan,
            )],
            'rekapitulasi-2' => [new LembarDrtlhp(
                $judul('SELURUH TAHUN'),
                ['No.', 'Pemeriksaan', 'Tahun'],
                $data['grup']->flatMap(fn (array $grup, int $i) => $grup['tahun']->map(fn (array $ringkas, int|string $tahun): array => [[$i + 1, LembarAcuan::namaPemeriksaan($grup['jenis']->name), (int) $tahun], $ringkas])->values())->all(),
                $label, $filter, $tandaTangan,
            )],
            'kerugian-negara-daerah' => [new LembarDataTemuan([...$data, 'baris' => $this->barisTerisi($data['baris'])], $filter, $tandaTangan)],
            'rekapitulasi-skpd' => [new LembarRekapTemuan($data, $filter, $tandaTangan), new LembarRekapTindakLanjut($data, $filter, $tandaTangan)],
        });
    }

    /**
     * Seperti acuan, Excel hanya memuat jenis pengawasan yang ada datanya (semua jenis bila tidak ada data).
     *
     * @param  Collection<int, array<string, mixed>>  $baris
     * @return Collection<int, array<string, mixed>>
     */
    private function barisTerisi(Collection $baris): Collection
    {
        $terisi = $baris->filter(fn (array $isi): bool => $isi['ringkas']['temuan_jumlah'] > 0)->values();

        return $terisi->isEmpty() ? $baris : $terisi;
    }

    /**
     * @param  array<string, mixed>  $filter
     */
    private function periode(array $filter): string
    {
        $semester = [1 => 'SEMESTER I ', 2 => 'SEMESTER II '][$filter['semester'] ?? 1] ?? '';

        return $semester.(isset($filter['tahun']) ? 'TAHUN '.$filter['tahun'] : 'SEMUA TAHUN');
    }

    /**
     * Satu lembar per LHP, dinamai menurut obyek pemeriksaan (nama sheet Excel harus unik).
     *
     * @param  Collection<int, array<string, mixed>>  $grup
     * @param  array<string, mixed>  $filter
     * @param  array<string, mixed>  $tandaTangan
     * @return array<int, LembarMatrikTemuan>
     */
    private function lembarMatrik(Collection $grup, array $filter, array $tandaTangan): array
    {
        if ($grup->isEmpty()) {
            return [new LembarMatrikTemuan(null, 'Matrik Temuan', self::LABEL_STATUS, $filter, $tandaTangan)];
        }

        $terpakai = [];

        return $grup->map(function (array $lhp) use (&$terpakai, $filter, $tandaTangan): LembarMatrikTemuan {
            $dasar = LembarAcuan::judulSheet($lhp['lhp']->opd?->nama ?? $lhp['lhp']->nomor_lhp);
            $judul = $dasar;
            for ($i = 2; in_array(mb_strtolower($judul), $terpakai, true); $i++) {
                $judul = mb_substr($dasar, 0, 31 - mb_strlen(" ({$i})"))." ({$i})";
            }
            $terpakai[] = mb_strtolower($judul);

            return new LembarMatrikTemuan($lhp, $judul, self::LABEL_STATUS, $filter, $tandaTangan);
        })->values()->all();
    }

    /**
     * Pilihan dropdown filter laporan Inspektorat.
     *
     * @return array<string, mixed>
     */
    public function pilihanFilter(?int $tahun): array
    {
        return [
            'opd_id' => Opd::orderBy('kode')->get()->pluck('kode_nama', 'id'),
            'jenis_pengawasan_id' => JenisPengawasan::orderBy('id')->pluck('name', 'id'),
            'tahun' => collect(range(now()->year, 2014))->mapWithKeys(fn (int $tahun): array => [$tahun => $tahun]),
            'semester' => collect([1 => 'Semester I', 2 => 'Semester II', 0 => 'Setahun']),
            'status_tl' => collect(self::PILIHAN_STATUS),
        ];
    }

    /**
     * Daftar Temuan dan Tindak Lanjut (format Excel Inspektorat): per LHP → per temuan → per rekomendasi.
     *
     * @param  array<string, mixed>  $filter
     */
    private function matrikTemuan(array $filter): array
    {
        $temuans = $this->daftarTemuan($filter);

        $grup = $temuans->groupBy('lhp_inspektorat_id')->values()->map(function (Collection $temuanSeLhp): array {
            $temuan = $temuanSeLhp->map(fn (LhpInspektoratTemuan $temuan): array => [
                'temuan' => $temuan,
                'tindak_lanjut' => $this->tindakLanjutEntitas($temuan, $temuan->is($temuanSeLhp->first())),
                'rekomendasi' => $temuan->rekomendasis->map(fn (LhpInspektoratRekomendasi $rekomendasi): array => $this->nilaiTindakLanjut($rekomendasi))->values(),
            ]);

            return [
                'lhp' => $temuanSeLhp->first()->lhp,
                'temuan' => $temuan,
                'jumlah_baris' => $temuan->sum(fn (array $item): int => max(1, $item['rekomendasi']->count())),
            ];
        });

        $semuaRekomendasi = $grup->flatMap(fn (array $item) => $item['temuan'])->flatMap(fn (array $item) => $item['rekomendasi']);

        return [
            'judul' => ['PEMERINTAH KABUPATEN MAHAKAM ULU', 'INSPEKTORAT', 'DAFTAR TEMUAN DAN TINDAK LANJUT HASIL PEMERIKSAAN'],
            'ringkasan' => [
                'APARAT PENGAWASAN FUNGSIONAL : '.self::INSTANSI,
                'PROVINSI : KALIMANTAN TIMUR',
                ...$this->ringkasanFilter($filter, ['tahun', 'jenis_pengawasan_id', 'opd_id']),
            ],
            'data' => [
                'grup' => $grup,
                'total' => [
                    'temuan' => (float) $temuans->sum('nilai_temuan'),
                    'nilai' => (float) $semuaRekomendasi->sum('nilai'),
                    'sesuai' => (float) $semuaRekomendasi->sum('sesuai'),
                    'belum' => (float) $semuaRekomendasi->sum('belum'),
                ],
            ],
        ];
    }

    /**
     * Isi kolom "Tindak Lanjut Entitas yang Diperiksa" (Matrik Temuan 1.2) untuk satu temuan, dari semua input tindak lanjut:
     * Rencana Aksi, Upload TLHP (LHP — hanya di temuan pertama — dan temuan), lalu per rekomendasi: setoran penanggung jawab
     * (yang terhitung) serta berkas Upload TLHP / Upload dokumen rekomendasi dan penanggung jawab.
     * Setoran susulan yang belum disetujui beserta berkasnya tidak ditampilkan.
     *
     * @return Collection<int, array{teks: string, dokumen_id: int|null, mime_type: string|null}>
     */
    private function tindakLanjutEntitas(LhpInspektoratTemuan $temuan, bool $denganTlhpLhp): Collection
    {
        $butir = fn (string $teks, ?Document $berkas = null): array => ['teks' => $teks, 'dokumen_id' => $berkas?->id, 'mime_type' => $berkas?->mime_type];
        $butirBerkas = function (Document $berkas, string $awalan = '') use ($butir): array {
            $label = $berkas->document_type === Document::JENIS_TLHP ? 'TLHP' : 'Dokumen';
            $keterangan = trim((string) $berkas->keterangan);

            return $butir($awalan.$label.': '.$berkas->file_name.($keterangan !== '' ? " ({$keterangan})" : ''), $berkas);
        };
        $berkasTlhp = fn (Collection $berkas): Collection => $berkas->toBase()->where('document_type', Document::JENIS_TLHP)->values()->map(fn (Document $item): array => $butirBerkas($item));

        $perRekomendasi = $temuan->rekomendasis->toBase()->values()->flatMap(function (LhpInspektoratRekomendasi $rekomendasi, int $urutan) use ($temuan, $butir, $butirBerkas, $berkasTlhp): Collection {
            $awalan = $temuan->rekomendasis->count() > 1 ? 'Rekomendasi '.($urutan + 1).' — ' : '';
            $uang = $rekomendasi->jenis_rekomendasi !== LhpInspektoratRekomendasi::JENIS_ADMINISTRASI;

            $isi = $berkasTlhp($rekomendasi->documents)
                ->merge($rekomendasi->documents->toBase()->where('document_type', Document::JENIS_REKOMENDASI)->values()->map(fn (Document $berkas): array => $butirBerkas($berkas)))
                ->merge($rekomendasi->penanggungJawabs->toBase()->flatMap(function (LhpInspektoratPenanggungJawab $penanggungJawab) use ($uang, $butir, $butirBerkas): Collection {
                    $idSetoranTerhitung = $penanggungJawab->setorans
                        ->filter(fn (LhpInspektoratPenanggungJawabSetoran $setoran): bool => $setoran->terhitung())
                        ->pluck('id')->map(fn ($id): int => (int) $id)->all();

                    $baris = $uang && (float) $penanggungJawab->nilai_selesai > 0
                        ? collect([$butir($penanggungJawab->nama.': setor Rp '.number_format((float) $penanggungJawab->nilai_selesai, 0, ',', '.'))])
                        : collect();

                    return $baris->merge(
                        $penanggungJawab->documents
                            ->where('document_type', Document::JENIS_PENANGGUNG_JAWAB)
                            ->filter(fn (Document $berkas): bool => $berkas->lhp_inspektorat_penanggung_jawab_setoran_id === null
                                || in_array((int) $berkas->lhp_inspektorat_penanggung_jawab_setoran_id, $idSetoranTerhitung, true))
                            ->values()
                            ->map(fn (Document $berkas): array => $butirBerkas($berkas, $penanggungJawab->nama.' — ')),
                    );
                }));

            return $isi->map(fn (array $item): array => [...$item, 'teks' => $awalan.$item['teks']]);
        });

        return $temuan->rencanaAksi->pluck('keterangan')
            ->map(fn ($teks): array => $butir(trim((string) $teks)))
            ->merge($denganTlhpLhp ? $berkasTlhp($temuan->lhp->documents) : collect())
            ->merge($berkasTlhp($temuan->documents))
            ->merge($perRekomendasi)
            ->filter(fn (array $item): bool => $item['teks'] !== '')
            ->values();
    }

    /**
     * Nilai tindak lanjut satu rekomendasi untuk Matrik Temuan (1.2):
     * - rekomendasi ber-Penanggung Jawab: Nilai Rekomendasi = Σ Nilai Temuan PJ, Nilai yang Sesuai = Σ Nilai Selesai/Setoran
     *   (setoran terverifikasi), Nilai Belum Selesai = Nilai − Sesuai. Rekomendasi Administrasi tidak bernilai rupiah (0).
     * - rekomendasi tanpa Penanggung Jawab (data lama): Nilai = Σ Nilai TPGR, Sesuai = Σ Ditarik.
     *
     * @return array{rekomendasi: LhpInspektoratRekomendasi, nilai: float, sesuai: float, belum: float}
     */
    private function nilaiTindakLanjut(LhpInspektoratRekomendasi $rekomendasi): array
    {
        $nilai = $this->nilaiRekomendasi($rekomendasi);
        $sesuai = $this->nilaiDitarik($rekomendasi);

        return ['rekomendasi' => $rekomendasi, 'nilai' => $nilai, 'sesuai' => $sesuai, 'belum' => round($nilai - $sesuai, 2)];
    }

    /**
     * Per Jenis Pengawasan → per temuan → per Penanggung Jawab (temuan tanpa baris tetap tampil satu baris).
     * Kolom "NAMA TPGR" berisi nama Penanggung Jawab temuan; temuan yang belum memiliki daftar
     * Penanggung Jawab memakai data TPGR rekomendasinya seperti sebelumnya.
     *
     * @param  array<string, mixed>  $filter
     */
    private function rincianKerugian(array $filter): array
    {
        $temuans = $this->daftarTemuan($filter);

        $grup = $this->daftarJenisPengawasan($filter)->map(function (JenisPengawasan $jenis) use ($temuans): array {
            $daftarLhp = $temuans->where('lhp.jenis_pengawasan_id', $jenis->id)->values()->map(fn (LhpInspektoratTemuan $temuan): array => [
                'lhp' => $temuan->lhp,
                'temuan' => $temuan,
                'tpgr' => $this->barisKerugian($temuan),
            ]);

            $semuaTpgr = $daftarLhp->flatMap(fn (array $item) => $item['tpgr']);
            $jumlah = [];
            foreach (self::JENIS_KERUGIAN as $jenisKerugian) {
                $tpgrJenis = $semuaTpgr->where('jenis', $jenisKerugian)->pluck('tpgr');
                $jumlah[$jenisKerugian] = [
                    'nilai' => (float) $tpgrJenis->sum('nilai'),
                    'ditarik' => (float) $tpgrJenis->sum('ditarik'),
                    'sisa' => (float) $tpgrJenis->sum('sisa'),
                ];
            }

            return ['jenis' => $jenis, 'lhps' => $daftarLhp, 'jumlah' => $jumlah];
        });

        return [
            'judul' => ['RINCIAN KERUGIAN', self::INSTANSI],
            'ringkasan' => $this->ringkasanFilter($filter, ['tahun', 'jenis_pengawasan_id', 'opd_id']),
            'data' => ['grup' => $grup],
        ];
    }

    /**
     * Baris kerugian satu temuan untuk Rincian Kerugian (1.3). Setiap baris berisi objek ber-properti
     * nama, nilai, ditarik, tgl_sts, sisa beserta jenis kerugiannya (negara / daerah / kampung).
     *
     * @return Collection<int, array{tpgr: object, jenis: ?string}>
     */
    private function barisKerugian(LhpInspektoratTemuan $temuan): Collection
    {
        if ($temuan->penanggungJawabs->isNotEmpty()) {
            // Jenis kerugian dari rekomendasi pemilik penanggung jawab; data lama tanpa rekomendasi memakai rekomendasi temuan.
            $rekomendasiPerId = $temuan->rekomendasis->keyBy('id');
            $jenisCadangan = $temuan->rekomendasis->map(fn (LhpInspektoratRekomendasi $rekomendasi) => $this->jenisKerugian($rekomendasi))->filter()->first();
            $jenisKerugianPenanggungJawab = function (LhpInspektoratPenanggungJawab $penanggungJawab) use ($rekomendasiPerId, $jenisCadangan): ?string {
                $rekomendasi = $rekomendasiPerId->get($penanggungJawab->lhp_inspektorat_rekomendasi_id);

                return ($rekomendasi ? $this->jenisKerugian($rekomendasi) : null) ?? $jenisCadangan;
            };

            // Penanggung jawab rekomendasi Administrasi tidak bernilai rupiah, jadi bukan baris kerugian.
            return $temuan->penanggungJawabs->reject(
                fn (LhpInspektoratPenanggungJawab $penanggungJawab): bool => $rekomendasiPerId->get($penanggungJawab->lhp_inspektorat_rekomendasi_id)?->jenis_rekomendasi === LhpInspektoratRekomendasi::JENIS_ADMINISTRASI,
            )->map(fn (LhpInspektoratPenanggungJawab $penanggungJawab): array => [
                'tpgr' => (object) [
                    'nama' => $penanggungJawab->nama,
                    'nilai' => (float) $penanggungJawab->nilai_temuan,
                    'ditarik' => (float) $penanggungJawab->nilai_selesai,
                    'tgl_sts' => null,
                    'sisa' => (float) $penanggungJawab->nilai_belum,
                ],
                'jenis' => $jenisKerugianPenanggungJawab($penanggungJawab),
            ])->values();
        }

        return $temuan->rekomendasis->flatMap(fn (LhpInspektoratRekomendasi $rekomendasi) => $rekomendasi->tpgrs->map(fn ($tpgr): array => [
            'tpgr' => $tpgr,
            'jenis' => $this->jenisKerugian($rekomendasi),
        ]))->values();
    }

    /**
     * DRTLHP per Jenis Pengawasan untuk satu semester (I = Jan–Jun, II = Jul–Des tanggal LHP).
     *
     * @param  array<string, mixed>  $filter
     */
    private function rekapitulasi1(array $filter): array
    {
        $temuans = $this->daftarTemuan($filter);

        $baris = JenisPengawasan::orderBy('id')->get()->map(fn (JenisPengawasan $jenis): array => [
            'jenis' => $jenis,
            'ringkas' => $this->ringkasStatus($temuans->where('lhp.jenis_pengawasan_id', $jenis->id)),
        ]);
        $total = $this->ringkasStatus($temuans);

        return [
            'judul' => [
                'DAFTAR REKAPITULASI HASIL PEMANTAUAN TINDAK LANJUT HASIL PEMERIKSAAN (DRTLHP)',
                self::INSTANSI,
                $this->periode($filter),
            ],
            'ringkasan' => [],
            'data' => ['baris' => $baris, 'total' => $total, 'persentase' => $this->persentase($total)],
        ];
    }

    /**
     * Rekap seluruh tahun, dikelompokkan per Jenis Pengawasan lalu per Tahun Pemeriksaan.
     */
    private function rekapitulasi2(): array
    {
        $temuans = $this->daftarTemuan([]);

        $grup = JenisPengawasan::orderBy('id')->get()
            ->map(fn (JenisPengawasan $jenis): array => [
                'jenis' => $jenis,
                'tahun' => $temuans->where('lhp.jenis_pengawasan_id', $jenis->id)
                    ->groupBy('lhp.tahun_pemeriksaan')
                    ->sortKeysDesc()
                    ->map(fn (Collection $temuanTahun): array => $this->ringkasStatus($temuanTahun)),
            ])
            ->filter(fn (array $item): bool => $item['tahun']->isNotEmpty())
            ->values();
        $total = $this->ringkasStatus($temuans);

        return [
            'judul' => ['DAFTAR REKAPITULASI HASIL PEMANTAUAN TINDAK LANJUT HASIL PEMERIKSAAN', self::INSTANSI],
            'ringkasan' => [],
            'data' => ['grup' => $grup, 'total' => $total, 'persentase' => $this->persentase($total)],
        ];
    }

    /**
     * @param  array<string, mixed>  $filter
     */
    private function kerugianNegaraDaerah(array $filter): array
    {
        $temuans = $this->daftarTemuan($filter);

        $baris = JenisPengawasan::orderBy('id')->get()->map(fn (JenisPengawasan $jenis): array => [
            'jenis' => $jenis,
            'ringkas' => $this->ringkasKerugian($temuans->where('lhp.jenis_pengawasan_id', $jenis->id)),
        ]);
        $total = $this->ringkasKerugian($temuans);

        return [
            'judul' => ['REKAPITULASI TEMUAN KERUGIAN NEGARA, DAERAH, DAN KAMPUNG', self::INSTANSI, isset($filter['tahun']) ? 'TAHUN '.$filter['tahun'] : 'SEMUA TAHUN'],
            'ringkasan' => [],
            'data' => [
                'baris' => $baris,
                'total' => $total,
                'persentase' => $this->persentase([
                    'rekomendasi_jumlah' => $total['rekomendasi_jumlah'],
                    'status' => collect([
                        'S' => 'selesai_jumlah',
                        'DP' => 'proses_jumlah',
                        'B' => 'belum_jumlah',
                        'TDDAS' => 'tddas_jumlah',
                    ])->mapWithKeys(fn (string $kolom, string $kode): array => [$kode => ['jumlah' => $total[$kolom], 'nilai' => 0.0]])->all(),
                ]),
            ],
        ];
    }

    /**
     * Matriks per SKPD: jumlah LHP, jumlah temuan per Kode Temuan (kelompok.sub kelompok)
     * dan jumlah rekomendasi per Kode Rekomendasi; kolom kode diambil dari Master.
     * Kolom Tindak Lanjut = jumlah rekomendasi per Kategori (S/DP/B/TDDAS), ditutup Jumlah Seluruh Jenis Pengawasan.
     *
     * @param  array<string, mixed>  $filter
     */
    private function rekapitulasiSkpd(array $filter): array
    {
        $temuans = $this->daftarTemuan($filter);

        $kodeTemuan = Temuan::orderBy('kode_kelompok')->orderBy('kode_sub_kelompok')->get()
            ->groupBy('kode_kelompok')
            ->map(fn (Collection $temuan): array => [
                'deskripsi' => $temuan->first()->deskripsi_kelompok,
                'sub' => $temuan->unique('kode_sub_kelompok')
                    ->mapWithKeys(fn (Temuan $item): array => ["{$item->kode_kelompok}.{$item->kode_sub_kelompok}" => $item->deskripsi_sub_kelompok]),
            ]);
        $kodeRekomendasi = Rekomendasi::orderBy('kode_rekomendasi')->pluck('kode_rekomendasi', 'id');

        $hitung = function (Collection $temuanOpd) use ($kodeTemuan, $kodeRekomendasi): array {
            $rekomendasi = $temuanOpd->flatMap->rekomendasis;
            $subTemuan = $temuanOpd->map(fn (LhpInspektoratTemuan $temuan): ?string => $temuan->temuan
                ? "{$temuan->temuan->kode_kelompok}.{$temuan->temuan->kode_sub_kelompok}"
                : null);

            return [
                'lhp' => $temuanOpd->unique('lhp_inspektorat_id')->count(),
                'temuan' => $kodeTemuan->flatMap(fn (array $kelompok) => $kelompok['sub'])
                    ->map(fn ($deskripsi, string $kode): int => $subTemuan->filter(fn (?string $sub): bool => $sub === $kode)->count()),
                'jumlah_temuan' => $temuanOpd->count(),
                'rekomendasi' => $kodeRekomendasi->map(fn ($kode, int $id): int => $rekomendasi->where('rekomendasi_id', $id)->count()),
                'jumlah_rekomendasi' => $rekomendasi->count(),
                'rinci' => $this->rinciTindakLanjut($temuanOpd),
                'tindak_lanjut' => collect(self::STATUS)
                    ->mapWithKeys(fn (string $kode): array => [$kode => $rekomendasi->filter(fn ($item): bool => $item->jenisStatus?->kode_status === $kode)->count()])
                    ->all(),
            ];
        };

        $grup = $this->daftarJenisPengawasan($filter)->map(function (JenisPengawasan $jenis) use ($temuans, $hitung): array {
            $temuanJenis = $temuans->where('lhp.jenis_pengawasan_id', $jenis->id);

            return [
                'jenis' => $jenis,
                'baris' => $temuanJenis->groupBy('lhp.opd_id')->map(fn (Collection $temuanOpd): array => [
                    'opd' => $temuanOpd->first()->lhp->opd,
                    ...$hitung($temuanOpd),
                ])->sortBy(fn (array $baris) => $baris['opd']?->kode)->values(),
                'total' => $hitung($temuanJenis),
            ];
        });

        return [
            'judul' => ['REKAPITULASI TEMUAN, REKOMENDASI DAN TINDAK LANJUT PEMERIKSAAN', self::INSTANSI],
            'ringkasan' => $this->ringkasanFilter($filter, ['tahun', 'jenis_pengawasan_id', 'opd_id']),
            'data' => ['grup' => $grup, 'total' => $hitung($temuans), 'kodeTemuan' => $kodeTemuan, 'kodeRekomendasi' => $kodeRekomendasi],
        ];
    }

    /**
     * Rincian lembar REKAP TL: jumlah temuan & rekomendasi per kode untuk setiap status, beserta nilainya.
     *
     * @param  Collection<int, LhpInspektoratTemuan>  $temuans
     * @return array{temuan: array<string, array<string, int>>, nilai_temuan: array<string, array<string, float>>, rekomendasi: array<string, array<int, int>>, nilai_rekomendasi: array<string, float>}
     */
    private function rinciTindakLanjut(Collection $temuans): array
    {
        $kosong = array_fill_keys(self::STATUS, []);
        $hasil = ['temuan' => $kosong, 'nilai_temuan' => $kosong, 'rekomendasi' => $kosong, 'nilai_rekomendasi' => array_fill_keys(self::STATUS, 0.0)];

        foreach ($temuans as $temuan) {
            $kelompok = $temuan->temuan?->kode_kelompok;
            $sub = $temuan->temuan ? "{$kelompok}.{$temuan->temuan->kode_sub_kelompok}" : null;
            $statusTemuan = $this->statusTemuan($temuan);
            if ($sub !== null) {
                $hasil['temuan'][$statusTemuan][$sub] = ($hasil['temuan'][$statusTemuan][$sub] ?? 0) + 1;
            }

            foreach ($temuan->rekomendasis as $rekomendasi) {
                $status = $rekomendasi->jenisStatus?->kode_status;
                if (! in_array($status, self::STATUS, true)) {
                    continue;
                }
                $nilai = $this->nilaiRekomendasi($rekomendasi);
                $hasil['rekomendasi'][$status][$rekomendasi->rekomendasi_id] = ($hasil['rekomendasi'][$status][$rekomendasi->rekomendasi_id] ?? 0) + 1;
                $hasil['nilai_rekomendasi'][$status] += $nilai;
                if ($kelompok !== null) {
                    $hasil['nilai_temuan'][$status][$kelompok] = ($hasil['nilai_temuan'][$status][$kelompok] ?? 0.0) + $nilai;
                }
            }
        }

        return $hasil;
    }

    /**
     * Status satu temuan dari seluruh rekomendasinya (Permenpan 9/2009): Selesai bila semuanya selesai,
     * Belum bila semuanya belum, selain itu Dalam Proses. Rekomendasi TDDAS hanya menentukan bila semuanya TDDAS.
     */
    private function statusTemuan(LhpInspektoratTemuan $temuan): string
    {
        $status = $temuan->rekomendasis->map(fn (LhpInspektoratRekomendasi $item) => $item->jenisStatus?->kode_status)->filter();
        $aktif = $status->reject(fn (string $kode): bool => $kode === 'TDDAS')->unique();

        return match (true) {
            $status->isEmpty() => 'B',
            $aktif->isEmpty() => 'TDDAS',
            $aktif->count() === 1 && $aktif->contains('S') => 'S',
            $aktif->count() === 1 && $aktif->contains('B') => 'B',
            default => 'DP',
        };
    }

    /**
     * Seluruh temuan dari LHP berstatus Setuju yang lolos filter, urut tanggal LHP lalu urutan input.
     *
     * @param  array<string, mixed>  $filter
     * @return Collection<int, LhpInspektoratTemuan>
     */
    private function daftarTemuan(array $filter): Collection
    {
        $temuans = LhpInspektoratTemuan::query()
            ->select('lhp_inspektorat_temuans.*')
            ->join('lhp_inspektorats', 'lhp_inspektorats.id', '=', 'lhp_inspektorat_temuans.lhp_inspektorat_id')
            ->where('lhp_inspektorats.status', LhpInspektorat::STATUS_SETUJU)
            ->when($filter['tahun'] ?? null, fn ($query, $tahun) => $query->where('lhp_inspektorats.tahun_pemeriksaan', $tahun))
            ->when($filter['opd_id'] ?? null, fn ($query, $opd) => $query->where('lhp_inspektorats.opd_id', $opd))
            ->when($filter['nomor_lhp'] ?? null, fn ($query, $nomor) => $query->where('lhp_inspektorats.nomor_lhp', $nomor))
            ->when($filter['nomor_st'] ?? null, fn ($query, $nomor) => $query->where('lhp_inspektorats.nomor_st', $nomor))
            ->when($filter['jenis_pengawasan_id'] ?? null, fn ($query, $jenis) => $query->where('lhp_inspektorats.jenis_pengawasan_id', $jenis))
            ->with(['lhp.jenisPengawasan', 'lhp.bidangWilayahKerja', 'lhp.opd', 'temuan', 'rencanaAksi', 'rekomendasis.jenisStatus', 'rekomendasis.jenisKerugian', 'rekomendasis.rekomendasi', 'rekomendasis.tpgrs', 'rekomendasis.penanggungJawabs', 'penanggungJawabs', 'documents', 'rekomendasis.documents', 'rekomendasis.penanggungJawabs.documents', 'rekomendasis.penanggungJawabs.setorans', 'lhp.documents'])
            ->orderBy('lhp_inspektorats.tanggal_lhp')
            ->orderBy('lhp_inspektorats.id')
            ->orderBy('lhp_inspektorat_temuans.id')
            ->get();

        if ($status = $filter['status_tl'] ?? null) {
            $temuans = $this->saringStatus($temuans, $status);
        }

        $semester = $filter['semester'] ?? null;

        return $semester
            ? $temuans->filter(fn (LhpInspektoratTemuan $temuan): bool => $semester == 1 ? $temuan->lhp->tanggal_lhp->month <= 6 : $temuan->lhp->tanggal_lhp->month > 6)->values()
            : $temuans;
    }

    /**
     * Hanya rekomendasi berstatus tersebut beserta penanggung jawabnya; temuan tanpa rekomendasi yang cocok tidak ditampilkan.
     *
     * @param  Collection<int, LhpInspektoratTemuan>  $temuans
     * @return Collection<int, LhpInspektoratTemuan>
     */
    private function saringStatus(Collection $temuans, string $status): Collection
    {
        return $temuans->each(function (LhpInspektoratTemuan $temuan) use ($status): void {
            $rekomendasis = $temuan->rekomendasis->filter(fn (LhpInspektoratRekomendasi $rekomendasi): bool => $rekomendasi->jenisStatus?->kode_status === $status)->values();
            $temuan->setRelation('rekomendasis', $rekomendasis);
            // Penanggung jawab data lama yang belum terhubung ke rekomendasi mengikuti temuannya.
            $temuan->setRelation('penanggungJawabs', $temuan->penanggungJawabs->filter(fn (LhpInspektoratPenanggungJawab $penanggungJawab): bool => $penanggungJawab->lhp_inspektorat_rekomendasi_id === null
                || $rekomendasis->contains('id', $penanggungJawab->lhp_inspektorat_rekomendasi_id))->values());
        })->filter(fn (LhpInspektoratTemuan $temuan): bool => $temuan->rekomendasis->isNotEmpty())->values();
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return Collection<int, JenisPengawasan>
     */
    private function daftarJenisPengawasan(array $filter): Collection
    {
        return JenisPengawasan::query()
            ->when($filter['jenis_pengawasan_id'] ?? null, fn ($query, $jenis) => $query->whereKey($jenis))
            ->orderBy('id')
            ->get();
    }

    /**
     * Nilai per status mengikuti rumus Excel acuan: Selesai = uang yang ditarik, Belum = seluruh sisa,
     * Dalam Proses = 0. Sisa rekomendasi TDDAS dipisah agar tidak terhitung sebagai Belum.
     *
     * @param  Collection<int, LhpInspektoratRekomendasi>  $rekomendasi
     */
    private function nilaiStatus(Collection $rekomendasi, string $kode): float
    {
        $sisa = fn (Collection $baris): float => (float) $baris->sum(fn ($item) => $this->nilaiRekomendasi($item) - $this->nilaiDitarik($item));
        [$tddas, $lain] = $rekomendasi->partition(fn ($item): bool => $item->jenisStatus?->kode_status === 'TDDAS');

        return round(match ($kode) {
            'S' => (float) $rekomendasi->sum(fn ($item) => $this->nilaiDitarik($item)),
            'B' => $sisa($lain),
            'TDDAS' => $sisa($tddas),
            default => 0.0,
        }, 2);
    }

    /**
     * Nilai rekomendasi: Σ Nilai Temuan Penanggung Jawab (rekomendasi Administrasi = 0);
     * rekomendasi tanpa Penanggung Jawab (data lama) memakai Σ Nilai TPGR.
     */
    private function nilaiRekomendasi(LhpInspektoratRekomendasi $rekomendasi): float
    {
        if ($rekomendasi->penanggungJawabs->isNotEmpty()) {
            return $this->rekomendasiUang($rekomendasi) ? round((float) $rekomendasi->penanggungJawabs->sum('nilai_temuan'), 2) : 0.0;
        }

        return (float) $rekomendasi->tpgrs->sum('nilai');
    }

    /**
     * Nilai yang sudah selesai/disetor: Σ Nilai Selesai/Setoran Penanggung Jawab (setoran terverifikasi);
     * rekomendasi tanpa Penanggung Jawab memakai Σ Ditarik TPGR.
     */
    private function nilaiDitarik(LhpInspektoratRekomendasi $rekomendasi): float
    {
        if ($rekomendasi->penanggungJawabs->isNotEmpty()) {
            return $this->rekomendasiUang($rekomendasi) ? round((float) $rekomendasi->penanggungJawabs->sum('nilai_selesai'), 2) : 0.0;
        }

        return (float) $rekomendasi->tpgrs->sum('ditarik');
    }

    private function rekomendasiUang(LhpInspektoratRekomendasi $rekomendasi): bool
    {
        return $rekomendasi->jenis_rekomendasi !== LhpInspektoratRekomendasi::JENIS_ADMINISTRASI;
    }

    /**
     * @return 'negara'|'daerah'|'kampung'|null
     */
    private function jenisKerugian(LhpInspektoratRekomendasi $rekomendasi): ?string
    {
        $nama = strtolower($rekomendasi->jenisKerugian?->name ?? '');

        return match (true) {
            str_contains($nama, 'kampung') => 'kampung',
            str_contains($nama, 'daerah') => 'daerah',
            str_contains($nama, 'negara') => 'negara',
            default => null,
        };
    }

    /**
     * @param  Collection<int, LhpInspektoratTemuan>  $temuans
     * @return array{temuan_jumlah: int, temuan_nilai: float, rekomendasi_jumlah: int, rekomendasi_nilai: float, status: array<string, array{jumlah: int, nilai: float}>}
     */
    private function ringkasStatus(Collection $temuans): array
    {
        $rekomendasi = $temuans->flatMap->rekomendasis;

        return [
            'temuan_jumlah' => $temuans->count(),
            'temuan_nilai' => (float) $temuans->sum('nilai_temuan'),
            'rekomendasi_jumlah' => $rekomendasi->count(),
            'rekomendasi_nilai' => (float) $rekomendasi->sum(fn ($item) => $this->nilaiRekomendasi($item)),
            'status' => collect(self::STATUS)->mapWithKeys(function (string $kode) use ($rekomendasi): array {
                $baris = $rekomendasi->filter(fn ($item): bool => $item->jenisStatus?->kode_status === $kode);

                return [$kode => [
                    'jumlah' => $baris->count(),
                    'nilai' => $this->nilaiStatus($rekomendasi, $kode),
                ]];
            })->all(),
        ];
    }

    /**
     * Persentase penyelesaian = jumlah rekomendasi per status ÷ total rekomendasi × 100.
     *
     * @param  array{rekomendasi_jumlah: int, status: array<string, array{jumlah: int, nilai: float}>}  $total
     * @return array<string, float>
     */
    private function persentase(array $total): array
    {
        return collect($total['status'])->map(fn (array $status): float => $total['rekomendasi_jumlah'] > 0
            ? round($status['jumlah'] / $total['rekomendasi_jumlah'] * 100, 2)
            : 0.0)->all();
    }

    /**
     * @param  Collection<int, LhpInspektoratTemuan>  $temuans
     * @return array<string, mixed>
     */
    private function ringkasKerugian(Collection $temuans): array
    {
        $rekomendasi = $temuans->flatMap->rekomendasis;
        $nilaiPerJenis = fn (Collection $baris): array => collect(self::JENIS_KERUGIAN)
            ->mapWithKeys(fn (string $jenis): array => [$jenis => (float) $baris->filter(fn ($item): bool => $this->jenisKerugian($item) === $jenis)->sum(fn ($item) => $this->nilaiRekomendasi($item))])
            ->all();
        $nilaiStatusPerJenis = fn (string $kode): array => collect(self::JENIS_KERUGIAN)
            ->mapWithKeys(fn (string $jenis): array => [$jenis => $this->nilaiStatus($rekomendasi->filter(fn ($item): bool => $this->jenisKerugian($item) === $jenis), $kode)])
            ->all();
        $perStatus = [];
        foreach (['proses' => 'DP', 'belum' => 'B', 'tddas' => 'TDDAS'] as $kunci => $kode) {
            $baris = $rekomendasi->filter(fn ($item): bool => $item->jenisStatus?->kode_status === $kode);
            $perStatus["{$kunci}_jumlah"] = $baris->count();
            $perStatus["{$kunci}_nilai"] = $nilaiStatusPerJenis($kode);
        }
        $selesai = $rekomendasi->filter(fn ($item): bool => $item->jenisStatus?->kode_status === 'S');
        $sisa = $rekomendasi->filter(fn ($item): bool => in_array($item->jenisStatus?->kode_status, ['DP', 'B'], true));

        return [
            'obyek' => $temuans->pluck('lhp.opd_id')->filter()->unique()->count(),
            'temuan_jumlah' => $temuans->count(),
            'temuan_nilai' => (float) $temuans->sum('nilai_temuan'),
            'rekomendasi_jumlah' => $rekomendasi->count(),
            'rekomendasi_nilai' => $nilaiPerJenis($rekomendasi),
            'selesai_jumlah' => $selesai->count(),
            'selesai_nilai' => $nilaiStatusPerJenis('S'),
            'sisa_jumlah' => $sisa->count(),
            'sisa_nilai' => $nilaiStatusPerJenis('B'),
            ...$perStatus,
        ];
    }

    /**
     * Baris ringkasan filter di atas tabel, mis. "JENIS PENGAWASAN : SEMUA".
     *
     * @param  array<string, mixed>  $filter
     * @param  array<int, string>  $kunci
     * @return array<int, string>
     */
    private function ringkasanFilter(array $filter, array $kunci): array
    {
        $label = [
            'tahun' => ['TAHUN PEMERIKSAAN', fn ($nilai) => $nilai],
            'jenis_pengawasan_id' => ['JENIS PENGAWASAN', fn ($nilai) => JenisPengawasan::find($nilai)?->name],
            'opd_id' => ['OBYEK PEMERIKSAAN', fn ($nilai) => Opd::find($nilai)?->nama],
            'status_tl' => ['STATUS TINDAK LANJUT', fn ($nilai) => self::PILIHAN_STATUS[$nilai]],
            'nomor_st' => ['NOMOR ST', fn ($nilai) => $nilai],
            'nomor_lhp' => ['NOMOR LHP', fn ($nilai) => $nilai],
        ];

        if (isset($filter['status_tl'])) {
            $kunci[] = 'status_tl';
        }

        return collect($kunci)->map(function (string $key) use ($filter, $label): string {
            [$judul, $tampil] = $label[$key];
            $nilai = $filter[$key] ?? null;

            return $judul.' : '.strtoupper((string) ($nilai ? $tampil($nilai) : 'SEMUA'));
        })->all();
    }
}
