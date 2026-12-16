<?php

namespace Database\Seeders;

use App\Models\Rekomendasi;
use App\Models\Temuan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Kode atribut temuan dan rekomendasi dari Lampiran 2 Permenpan-RB 42/2011.
 * Hanya menambah kode yang belum ada; data yang sudah diisi Admin tidak ditimpa.
 * Dijalankan terpisah: php artisan db:seed --class=MasterKodePermenpan42Seeder
 */
class MasterKodePermenpan42Seeder extends Seeder
{
    public const KELOMPOK = [
        '1' => 'Temuan Ketidakpatuhan Terhadap Peraturan',
        '2' => 'Temuan kelemahan sistem pengendalian intern',
        '3' => 'Temuan 3E',
    ];

    /** @var array<string, array{deskripsi: string, jenis: array<string, string>}> */
    public const TEMUAN = [
        '1.01' => [
            'deskripsi' => 'Kerugian negara/daerah atau kerugian negara/daerah yang terjadi pada perusahaan milik negara/daerah',
            'jenis' => [
                '01' => 'Belanja dan/atau pengadaan barang/jasa fiktif',
                '02' => 'Rekanan pengadaan barang/jasa tidak menyelesaikan pekerjaan',
                '03' => 'Kekurangan volume pekerjaan dan/atau barang',
                '04' => 'Kelebihan pembayaran selain kekurangan volume pekerjaan dan/atau barang',
                '05' => 'Pemahalan harga (Mark up)',
                '06' => 'Penggunaan uang/barang untuk kepentingan pribadi',
                '07' => 'Pembayaran honorarium dan/atau biaya perjalanan dinas ganda dan/atau melebihi standar yang ditetapkan',
                '08' => 'Spesifikasi barang/jasa yang diterima tidak sesuai dengan kontrak',
                '09' => 'Belanja tidak sesuai atau melebihi ketentuan',
                '10' => 'Pengembalian pinjaman/piutang atau dana bergulir macet',
                '11' => 'Kelebihan penetapan dan pembayaran restitusi pajak atau penetapan kompensasi kerugian',
                '12' => 'Penjualan/pertukaran/penghapusan aset negara/daerah tidak sesuai ketentuan dan merugikan negara/daerah',
                '13' => 'Pengenaan ganti kerugian negara belum/tidak dilaksanakan sesuai ketentuan',
                '14' => 'Entitas belum/tidak melaksanakan tuntutan perbendaharaan (TP) sesuai ketentuan',
                '15' => 'Penghapusan hak tagih tidak sesuai ketentuan',
                '16' => 'Pelanggaran ketentuan pemberian diskon penjualan',
                '17' => 'Penentuan HPP (harga pokok pembelian) terlalu rendah sehingga penentuan harga jual lebih rendah dari yang seharusnya',
                '18' => 'Jaminan pelaksanaan dalam pelaksanaan pekerjaan, pemanfaatan barang dan pemberian fasilitas tidak dapat dicairkan',
                '19' => 'Penyetoran penerimaan negara/daerah dengan bukti fiktif',
            ],
        ],
        '1.02' => [
            'deskripsi' => 'Potensi kerugian negara/daerah atau kerugian negara/daerah yang terjadi pada perusahaan milik negara/daerah',
            'jenis' => [
                '01' => 'Kelebihan pembayaran dalam pengadaan barang/jasa tetapi pembayaran pekerjaan belum dilakukan sebagian atau seluruhnya',
                '02' => 'Rekanan belum melaksanakan kewajiban pemeliharaan barang hasil pengadaan yang telah rusak selama masa pemeliharaan',
                '03' => 'Aset dikuasai pihak lain',
                '04' => 'Pembelian aset yang berstatus sengketa',
                '05' => 'Aset tidak diketahui keberadaannya',
                '06' => 'Pemberian jaminan pelaksanaan dalam pelaksanaan pekerjaan, pemanfaatan barang dan pemberian fasilitas tidak sesuai ketentuan',
                '07' => 'Pihak ketiga belum melaksanakan kewajiban untuk menyerahkan aset kepada negara/daerah',
                '08' => 'Piutang/pinjaman atau dana bergulir yang berpotensi tidak tertagih',
                '09' => 'Penghapusan piutang tidak sesuai ketentuan',
                '10' => 'Pencairan anggaran pada akhir tahun anggaran untuk pekerjaan yang belum selesai',
            ],
        ],
        '1.03' => [
            'deskripsi' => 'Kekurangan penerimaan negara/daerah atau perusahaan milik negara/daerah',
            'jenis' => [
                '01' => 'Penerimaan negara/daerah atau denda keterlambatan pekerjaan belum/tidak ditetapkan dipungut/diterima/disetor ke kas negara/daerah atau perusahaan milik negara/daerah',
                '02' => 'Penggunaan langsung penerimaan negara/daerah',
                '03' => 'Dana Perimbangan yang telah ditetapkan belum masuk ke kas daerah',
                '04' => 'Penerimaan negara/daerah diterima atau digunakan oleh instansi yang tidak berhak',
                '05' => 'Pengenaan tarif pajak/PNBP lebih rendah dari ketentuan',
                '06' => 'Koreksi perhitungan bagi hasil dengan KKKS',
                '07' => 'Kelebihan pembayaran subsidi oleh pemerintah',
            ],
        ],
        '1.04' => [
            'deskripsi' => 'Administrasi',
            'jenis' => [
                '01' => 'Pertanggungjawaban tidak akuntabel (bukti tidak lengkap/tidak valid)',
                '02' => 'Pekerjaan dilaksanakan mendahului kontrak atau penetapan anggaran',
                '03' => 'Proses pengadaan barang/jasa tidak sesuai ketentuan (tidak menimbulkan kerugian negara)',
                '04' => 'Pemecahan kontrak untuk menghindari pelelangan',
                '05' => 'Pelaksanaan lelang secara performa',
                '06' => 'Penyimpangan terhadap peraturan perundang-undangan bidang pengelolaan perlengkapan atau barang milik negara/daerah/perusahaan',
                '07' => 'Penyimpangan terhadap peraturan perundang-undangan bidang tertentu lainnya seperti kehutanan, pertambangan, perpajakan, dll',
                '08' => 'Koreksi perhitungan subsidi/kewajiban pelayanan umum',
                '09' => 'Pembentukan cadangan piutang, perhitungan penyusutan atau amortisasi tidak sesuai ketentuan',
                '10' => 'Penyetoran penerimaan negara/daerah atau kas di bendaharawan ke kas negara/daerah melebihi batas waktu yang ditentukan',
                '11' => 'Pertanggungjawaban/penyetoran uang persediaan melebihi batas waktu yang ditentukan',
                '12' => 'Sisa kas di bendahara pengeluaran akhir tahun anggaran belum/tidak disetor ke kas negara/daerah',
                '13' => 'Pengeluaran investasi pemerintah tidak didukung bukti yang sah',
                '14' => 'Kepemilikan aset tidak/belum didukung bukti yang sah',
                '15' => 'Pengalihan anggaran antar MAK tidak sah',
                '16' => 'Pelampauan pagu anggaran',
            ],
        ],
        '1.05' => [
            'deskripsi' => 'Indikasi tindak pidana',
            'jenis' => [
                '01' => 'Indikasi tindak pidana korupsi',
                '02' => 'Indikasi tindak pidana perbankan',
                '03' => 'Indikasi tindak pidana perpajakan',
                '04' => 'Indikasi tindak pidana kepabeanan',
                '05' => 'Indikasi tindak pidana kehutanan',
                '06' => 'Indikasi tindak pidana pasar modal',
                '07' => 'Indikasi tindak pidana khusus lainnya',
            ],
        ],
        '2.01' => [
            'deskripsi' => 'Kelemahan sistem pengendalian akuntansi dan pelaporan',
            'jenis' => [
                '01' => 'Pencatatan tidak/belum dilakukan atau tidak akurat',
                '02' => 'Proses penyusunan laporan tidak sesuai ketentuan',
                '03' => 'Entitas terlambat menyampaikan laporan',
                '04' => 'Sistem informasi akuntansi dan pelaporan tidak memadai',
                '05' => 'Sistem informasi akuntansi dan pelaporan belum didukung SDM yang memadai',
            ],
        ],
        '2.02' => [
            'deskripsi' => 'Kelemahan sistem pengendalian pelaksanaan anggaran pendapatan dan belanja',
            'jenis' => [
                '01' => 'Perencanaan kegiatan tidak memadai',
                '02' => 'Mekanisme pemungutan, penyetoran dan pelaporan serta penggunaan Penerimaan negara/daerah/perusahaan dan hibah tidak sesuai ketentuan',
                '03' => 'Penyimpangan terhadap peraturan perundang-undangan bidang teknis tertentu atau ketentuan intern organisasi yang diperiksa tentang pendapatan dan belanja',
                '04' => 'Pelaksanaan belanja di luar mekanisme APBN/APBD',
                '05' => 'Penetapan/pelaksanaan kebijakan tidak tepat atau belum dilakukan berakibat hilangnya potensi penerimaan/pendapatan',
                '06' => 'Penetapan/pelaksanaan kebijakan tidak tepat atau belum dilakukan berakibat peningkatan biaya /belanja',
                '07' => 'Kelemahan pengelolaan fisik aset',
            ],
        ],
        '2.03' => [
            'deskripsi' => 'Kelemahan struktur pengendalian intern',
            'jenis' => [
                '01' => 'Entitas tidak memiliki SOP yang formal untuk suatu prosedur atau keseluruhan prosedur',
                '02' => 'SOP yang ada pada entitas tidak berjalan secara optimal atau tidak ditaati',
                '03' => 'Entitas tidak memiliki satuan pengawas intern',
                '04' => 'Satuan pengawas intern yang ada tidak memadai atau tidak berjalan optimal',
                '05' => 'Tidak ada pemisahan tugas dan fungsi yang memadai',
            ],
        ],
        '3.01' => [
            'deskripsi' => 'Ketidakhematan/pemborosan/ketidakekonomisan',
            'jenis' => [
                '01' => 'Pengadaan barang/jasa melebihi kebutuhan',
                '02' => 'Penetapan kualitas dan kuantitas barang/jasa yang digunakan tidak sesuai standar',
                '03' => 'Pemborosan keuangan negara/daerah/perusahaan atau kemahalan harga',
            ],
        ],
        '3.02' => [
            'deskripsi' => 'Ketidakefisienan',
            'jenis' => [
                '01' => 'Penggunaan kuantitas input untuk satu satuan output lebih besar/tinggi dari yang seharusnya',
                '02' => 'Penggunaan kualitas input untuk satu satuan output lebih tinggi dari seharusnya',
            ],
        ],
        '3.03' => [
            'deskripsi' => 'Ketidakefektifan',
            'jenis' => [
                '01' => 'Penggunaan anggaran tidak tepat sasaran/tidak sesuai peruntukan',
                '02' => 'Pemanfaatan barang/jasa dilakukan tidak sesuai dengan rencana yang ditetapkan',
                '03' => 'Barang yang dibeli belum/tidak dapat dimanfaatkan',
                '04' => 'Pemanfaatan barang/jasa tidak berdampak terhadap pencapaian tujuan organisasi',
                '05' => 'Pelaksanaan kegiatan terlambat/terhambat sehingga mempengaruhi pencapaian tujuan organisasi',
                '06' => 'Pelayanan kepada masyarakat tidak optimal',
                '07' => 'Fungsi atau tugas instansi yang diperiksa tidak diselenggarakan dengan baik termasuk target penerimaan tidak tercapai',
                '08' => 'Penggunaan biaya promosi/pemasaran tidak efektif',
            ],
        ],
    ];

    public const REKOMENDASI = [
        '01' => 'Penyetoran ke kas negara/daerah, kas BUMN/D, dan masyarakat',
        '02' => 'Pengembalian barang kepada negara, daerah, BUMN/D, dan masyarakat',
        '03' => 'Perbaikan fisik barang/jasa dalam proses pembangunan atau penggantian barang/jasa oleh rekanan',
        '04' => 'Penghapusan barang milik negara/daerah',
        '05' => 'Pelaksanaan sanksi administrasi kepegawaian',
        '06' => 'Perbaikan laporan dan penertiban administrasi/kelengkapan administrasi',
        '07' => 'Perbaikan sistem dan prosedur akuntansi dan pelaporan',
        '08' => 'Peningkatan kualitas dan kuantitas sumber daya manusia pendukung sistem pengendalian',
        '09' => 'Perubahan atau perbaikan prosedur, peraturan dan kebijakan',
        '10' => 'Perubahan atau perbaikan struktur organisasi',
        '11' => 'Koordinasi antar instansi termasuk juga penyerahan penanganan kasus kepada instansi yang berwenang',
        '12' => 'Pelaksanaan penelitian oleh tim khusus atau audit lanjutan oleh unit pengawas intern',
        '13' => 'Pelaksanaan sosialisasi',
        '14' => 'Lain-lain',
    ];

    /** Isian contoh lama yang deskripsinya tertukar; hanya baris yang persis sama yang diperbaiki. */
    private const TEMUAN_TERTUKAR = [
        'kode_kelompok' => '1',
        'deskripsi_kelompok' => 'Temuan Kerugian Negara',
        'kode_sub_kelompok' => '01',
        'deskripsi_sub_kelompok' => 'Belanja atau pengadaan fiktif',
        'kode_jenis' => '01',
        'deskripsi_jenis' => 'Kerugian negara/daerah',
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            Temuan::where(self::TEMUAN_TERTUKAR)->update([
                'deskripsi_kelompok' => self::KELOMPOK['1'],
                'deskripsi_sub_kelompok' => self::TEMUAN['1.01']['deskripsi'],
                'deskripsi_jenis' => self::TEMUAN['1.01']['jenis']['01'],
            ]);

            foreach (self::TEMUAN as $kode => $sub) {
                [$kelompok, $subKelompok] = explode('.', $kode);

                foreach ($sub['jenis'] as $jenis => $deskripsi) {
                    Temuan::firstOrCreate(
                        ['kode_kelompok' => $kelompok, 'kode_sub_kelompok' => $subKelompok, 'kode_jenis' => $jenis],
                        ['deskripsi_kelompok' => self::KELOMPOK[$kelompok], 'deskripsi_sub_kelompok' => $sub['deskripsi'], 'deskripsi_jenis' => $deskripsi],
                    );
                }
            }

            foreach (self::REKOMENDASI as $kode => $uraian) {
                Rekomendasi::firstOrCreate(['kode_rekomendasi' => $kode], ['uraian' => $uraian]);
            }
        });
    }
}
