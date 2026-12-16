# Alur Penggunaan SIMTLHP

**Sistem Informasi Monitoring Tindak Lanjut Hasil Pemeriksaan** – Inspektorat Kabupaten Mahakam Ulu

Dokumen ini menjelaskan cara memakai aplikasi dari awal sampai akhir. Untuk setiap langkah disebutkan **siapa yang mengerjakannya**.

---

## 1. Peran Pengguna

Aplikasi punya tiga peran (role). Setiap akun hanya punya satu peran, yang diatur oleh Admin.

| Peran | Tugas utama | Bisa mengubah data? |
|---|---|---|
| **Admin** | Menyiapkan aplikasi: akun pengguna, semua data master, dan panduan. Bisa juga mengerjakan semua tugas peran lain. | Ya, semuanya |
| **Pengelola Data** | Menginput LHP Inspektorat dan LHP BPK RI, rekomendasi, dokumen, TPGR, dan Rencana Aksi. Mengajukan LHP untuk divalidasi. | Ya, data LHP saja |
| **Verifikator** | Memeriksa LHP Inspektorat yang diajukan, lalu **Menyetujui** atau **Menolak**. | Hanya memberi keputusan validasi. Data lain hanya bisa dilihat. |

### Menu yang terlihat per peran

| Menu | Admin | Pengelola Data | Verifikator |
|---|:---:|:---:|:---:|
| Dashboard | ✅ | ✅ | ✅ |
| LHP Inspektorat (Data LHP 1.1 dan laporan 1.2–1.7) | ✅ | ✅ | ✅ (lihat saja) |
| LHP BPK RI (Data LHP 2.1 dan laporannya) | ✅ | ✅ | ✅ (lihat saja) |
| Pemantauan Kerugian Negara | ✅ | ✅ | ✅ |
| Validasi | ✅ | – | ✅ |
| Master | ✅ | – | – |
| Badge **PANDUAN** | ✅ | ✅ (sesuai hak akses) | ✅ (sesuai hak akses) |
| Pilihan **Tahun Aktif** | ✅ | ✅ | ✅ |

---

## 2. Gambaran Alur Besar

```mermaid
flowchart TD
    A([Mulai]) --> B["ADMIN<br/>Siapkan data master<br/>dan akun pengguna"]
    B --> C["SEMUA PERAN<br/>Login, pilih Tahun Aktif"]
    C --> D{"Jenis pemeriksaan"}

    D -->|Inspektorat| E["PENGELOLA DATA<br/>Input data LHP sekali,<br/>lalu Temuan + Rekomendasi<br/>status: Draft"]
    E --> F["PENGELOLA DATA<br/>Ajukan LHP<br/>status: Menunggu Validasi"]
    F --> G{"VERIFIKATOR<br/>Validasi"}
    G -->|Tolak + keterangan| H["PENGELOLA DATA<br/>Perbaiki, ajukan ulang"]
    H --> G
    G -->|Setuju| I["PENGELOLA DATA<br/>Rencana Aksi dan TPGR"]

    D -->|BPK RI| J["PENGELOLA DATA<br/>Input Surat Tugas + LHP"]
    J --> K["PENGELOLA DATA<br/>Sub Objek dan Temuan"]
    K --> L["PENGELOLA DATA<br/>Rekomendasi + status tindak lanjut"]

    I --> M["SEMUA PERAN<br/>Lihat laporan dan Pemantauan,<br/>Download Excel"]
    L --> M
    M --> N([Selesai])
```

---

## 3. Tahap Persiapan (dikerjakan **Admin**)

Tahap ini dikerjakan sekali di awal. Setelah itu cukup diperbarui bila ada perubahan.

### 3.1 Login pertama
1. Buka aplikasi, lalu masukkan **username** dan **password** akun Admin.
2. Setelah berhasil, Anda masuk ke **Dashboard**.

### 3.2 Isi data master
Buka menu **Master**. Isi data dengan urutan berikut, karena data ini akan muncul sebagai pilihan di form LHP:

| Urutan | Menu Master | Kegunaan |
|---|---|---|
| 1 | **Bidang / Wilayah Kerja** | Pilihan Bidang (mis. IRBAN I) di LHP Inspektorat |
| 2 | **Jenis Pengawasan / Objek Pemeriksaan** | Pilihan jenis audit, dan pengelompokan di laporan |
| 3 | **OPD** | Daftar perangkat daerah yang diperiksa |
| 4 | **Temuan** | Kode temuan: Kelompok, Sub Kelompok, dan Jenis |
| 5 | **Rekomendasi** | Kode rekomendasi |
| 6 | **Jenis Status** | Kategori tindak lanjut: S, DP, B, TDDAS |
| 7 | **Jenis Kerugian** | Kerugian Negara, Daerah, atau Kampung |
| 8 | **Penandatangan Laporan** | Pejabat pada blok tanda tangan laporan |

Untuk setiap master: klik **+ Tambah**, isi form, lalu klik **Simpan**. Ubah data dengan tombol Edit, hapus dengan tombol Hapus lalu konfirmasi.

> **Aturan data master**
> - Data master yang **masih dipakai di LHP tidak bisa dihapus**. Jadikan **Nonaktif** saja.
> - Data yang **Nonaktif** tidak muncul lagi di form tambah LHP baru. LHP lama yang sudah memakainya tetap tampil normal.

### 3.3 Buat akun pengguna
1. Buka **Master → User**, lalu klik **+ Tambah**.
2. Isi nama, email, username, nomor HP, **Role** (Pengelola Data atau Verifikator), password beserta konfirmasinya, dan **Tahun Aktif** awal.
3. Klik **Simpan**, lalu berikan username dan password kepada pengguna.

> - Saat mengubah akun, kolom password boleh dikosongkan. Password lama tidak berubah.
> - Admin **tidak bisa menghapus atau menonaktifkan akunnya sendiri**.

### 3.4 Tambah panduan
1. Buka **Master → Panduan**, lalu klik **+ Tambah**.
2. Isi judul dan tautan panduan (mis. tautan dokumen atau video).
3. Centang **Hak Akses**, yaitu peran yang boleh melihat panduan ini. Minimal satu harus dipilih.
4. Klik **Simpan**. Panduan akan muncul saat pengguna dengan peran tersebut mengklik badge **PANDUAN**.

---

## 4. Langkah Umum untuk Semua Peran

| Langkah | Cara |
|---|---|
| **Login** | Masukkan username dan password. Klik ikon mata untuk melihat password yang diketik. |
| **Pilih Tahun Aktif** | Klik **Tahun Aktif ▾** di kanan atas, lalu pilih tahun. Daftar LHP, halaman Validasi, Dashboard, dan filter laporan mengikuti tahun ini. **LHP tahun lain tidak tampil di daftar** sampai Tahun Aktif diganti (mis. data 2019 hanya terlihat saat Tahun Aktif 2019). |
| **Lihat panduan** | Klik badge **PANDUAN** di kanan atas. |
| **Cari data di tabel** | Ketik di kotak **Cari**. Jumlah baris per halaman bisa diatur. |
| **Pakai di HP** | Ketuk tombol **☰** untuk membuka menu. |
| **Logout** | Klik nama Anda di kanan atas, lalu pilih **Logout**. |

---

## 5. Alur LHP Inspektorat

### 5.1 Status LHP

```mermaid
stateDiagram-v2
    [*] --> Draft: Pengelola Data menyimpan LHP baru
    Draft --> Draft: Pengelola Data mengubah data
    Draft --> MenungguValidasi: Pengelola Data klik Ajukan
    MenungguValidasi --> Setuju: Verifikator menyetujui
    MenungguValidasi --> Tolak: Verifikator menolak (dengan keterangan)
    Tolak --> Tolak: Pengelola Data memperbaiki
    Tolak --> MenungguValidasi: Pengelola Data mengajukan ulang
    Setuju --> [*]: Lanjut Rencana Aksi dan laporan
    MenungguValidasi: Menunggu Validasi
```

| Status | Bisa diubah? | Siapa yang bertindak berikutnya |
|---|---|---|
| **Draft** | Ya | Pengelola Data: melengkapi, lalu **Ajukan** |
| **Menunggu Validasi** | Tidak (terkunci) | Verifikator: **Setuju** atau **Tolak** |
| **Tolak** | Ya | Pengelola Data: membaca keterangan, memperbaiki, lalu **Ajukan** ulang |
| **Setuju** | Tidak (terkunci) | Pengelola Data: mengisi **Rencana Aksi**. LHP ikut masuk ke laporan. |

### 5.2 Input LHP (**Pengelola Data**)

Satu LHP bisa memuat **banyak temuan**, dan setiap temuan memuat **satu atau lebih rekomendasi**:

```
LHP (Nomor, Tanggal, Judul, OPD, Surat Tugas, ...)  ← diisi sekali
 ├─ Upload LHP (beberapa file + keterangan)          ← boleh kosong
 ├─ Temuan 1 (Judul, Kode, Nilai, Penyebab)
 │   ├─ Rekomendasi 1.1
 │   ├─ Rekomendasi 1.2
 │   └─ Upload TLHP Temuan (beberapa file + keterangan) ← boleh kosong
 └─ Temuan 2
     └─ Rekomendasi 2.1
```

1. Buka **LHP Inspektorat → Data LHP (1.1)**, lalu klik **+ Tambah LHP Baru**.
2. Isi **data utama LHP** (cukup sekali untuk satu LHP):
   - Nomor LHP, Tanggal LHP, Judul Laporan
   - Pagu Anggaran, Bidang, Jenis Pengawasan, OPD
   - Nomor dan Tanggal Surat Tugas
3. Di kotak **Upload LHP** (sebelum temuan), unggah file tindak lanjut LHP bila ada. Boleh dikosongkan.
   - Klik **Choose Files** lalu pilih **beberapa file sekaligus** (tahan Ctrl di Windows atau Cmd di Mac sambil memilih). Di bawah kolom tertulis jumlah file yang dipilih.
   - Isi **Keterangan**. Keterangan berlaku untuk **semua file di baris itu**.
   - Klik **+** untuk menambah baris bila kelompok file lain butuh keterangan berbeda, dan **×** untuk membuang baris.
   - Keterangan tanpa file akan ditolak saat Simpan.
4. Di kotak **Temuan 1**, isi Judul Temuan, Kode Temuan, Nilai Temuan, dan Uraian Ringkas Penyebab.
   - Di bagian paling bawah kotak temuan ada kotak **Penanggung Jawab** (boleh dikosongkan). Klik **+ Penanggung Jawab** untuk menambah baris, lalu isi **Nama**, **Nilai Temuan**, dan **Nilai Selesai/Setoran** (Rp) setiap penanggung jawab. Nilai Selesai/Setoran boleh dikosongkan (dianggap Rp 0) dan tidak boleh melebihi Nilai Temuan-nya. **Nilai Belum terisi otomatis** = Nilai Temuan − Nilai Selesai/Setoran. Di kolom **Upload dokumen** setiap baris, unggah dokumen penanggung jawab itu: bisa **banyak file** (pilih beberapa sekaligus dengan Ctrl/Cmd, dan/atau klik **+ Tambah file**; **×** untuk membuang kotak). Isi **Keterangan** di bawah setiap kotak file; keterangan berlaku untuk semua file di kotak itu (keterangan tanpa file ditolak). Di Edit LHP, keterangan dokumen yang sudah tersimpan bisa diubah langsung di bawah nama filenya. Klik **Hapus** untuk membuang baris (beserta dokumennya).
   - Baris **Total** menjumlah otomatis ketiga kolom nilai. Di bawahnya tertulis **Sesuai** (hijau) bila total Nilai Temuan penanggung jawab sama dengan Nilai Temuan temuan, atau **Belum sesuai** (merah) beserta kekurangan/kelebihannya.
   - Bila daftar diisi, nominal tindak lanjut temuan terisi otomatis (tidak bisa diketik) dari total penanggung jawab: **Jumlah Nominal Selesai** = total Nilai Temuan, **Jumlah Nominal Dalam Proses** = total Nilai Selesai/Setoran, dan **Jumlah Nominal Belum Ditindaklanjuti** = total Nilai Belum. Bila semua baris penanggung jawab dihapus, ketiga kolom itu kembali diisi manual.
   - Khusus rekomendasi **Uang**, total Nilai Temuan penanggung jawab **wajib sama dengan Nilai Temuan temuan**; form tidak bisa disimpan sebelum sesuai. Administrasi tidak ikut pemeriksaan kesesuaian ini. Daftar ini juga bisa diubah lewat **Edit LHP** dan tampil di halaman **Detail** setiap temuan.
5. Di tabel **Rekomendasi** di dalam kotak temuan tersebut, isi minimal satu baris:
   - Uraian Rekomendasi, Kode Rekomendasi, **Jenis Rekomendasi** (Uang atau Administrasi), **Kategori** (S / DP / B / TDDAS), dan Jenis Kerugian. Untuk Administrasi, label Nilai/Rp pada input Penanggung Jawab ditampilkan sebagai Jumlah; perhitungannya tetap sama.
   - **Dokumen Bahan Tindak Lanjut yang Harus Ada** (boleh kosong).
   - Dokumen pendukung **tidak lagi diunggah di baris rekomendasi**, melainkan di kolom **Upload dokumen** pada setiap baris **Penanggung Jawab** (lihat langkah 4). Dokumen rekomendasi yang sudah tersimpan sebelumnya tetap tampil dan bisa dihapus (centang **Hapus**).
   - Klik **+** untuk menambah baris dan ikon hapus untuk membuang baris.
6. Masih di kotak temuan yang sama, kotak **Upload TLHP Temuan** dipakai untuk mengunggah file tindak lanjut **khusus temuan itu**. Caranya sama dengan Upload LHP: pilih beberapa file sekaligus, isi keterangan, dan klik **+** untuk baris dengan keterangan berbeda. Boleh dikosongkan.
7. Di bagian bawah **setiap kotak temuan**, kolom **Jumlah Rekomendasi, Selesai, Dalam Proses, Belum, TDDAS, dan Sisa terisi otomatis** dari Kategori rekomendasi temuan itu. Kolom ini tidak perlu diketik.
8. Di bawahnya, masih di kotak temuan yang sama, isi **nominal (Rp) tindak lanjut temuan itu** secara manual:
   - **Jumlah Nominal Selesai**
   - **Jumlah Nominal Dalam Proses**
   - **Jumlah Nominal Belum Ditindaklanjuti**

   Ketiganya boleh dikosongkan (dianggap Rp 0) dan bisa diubah lagi lewat **Ubah Temuan** di halaman Kelola Temuan & Rekomendasi selama LHP berstatus Draft atau Tolak.

   > **Total LHP** (jumlah dan nominal) dihitung otomatis dari penjumlahan seluruh temuannya, dan tampil di halaman Detail serta Edit LHP.
9. Klik **Simpan**. LHP masuk ke daftar dengan status **Draft**, dan Anda langsung dibawa ke halaman **Kelola Temuan & Rekomendasi** (5.3).
   > **Banyak temuan sekaligus:** sebelum Simpan, klik tombol **+ Temuan** di bawah kotak temuan untuk menambah kotak Temuan 2, 3, dan seterusnya. Setiap kotak berisi temuan dan rekomendasinya sendiri. Kotak tambahan bisa dibuang dengan **Hapus Temuan Ini**. Data LHP cukup diisi sekali di bagian atas.
   > **Akumulasi Temuan:** di bawah tombol **+ Temuan** ada kotak yang menjumlahkan semua temuan yang sedang diisi (jumlah temuan, total nilai temuan, jumlah rekomendasi per status, dan nominal tindak lanjut). Angkanya berubah otomatis saat Anda mengetik, menambah, atau menghapus temuan.
10. Temuan yang terlupa masih bisa ditambahkan setelah disimpan di halaman tersebut. **Data LHP tidak perlu diketik ulang.**

> **Menambah temuan pada LHP yang sudah ada?** Jangan klik **+ Tambah LHP Baru**. Di daftar LHP, klik tombol **+ Tambah Temuan pada LHP ini** pada baris LHP-nya (tersedia saat status Draft atau Tolak). Form temuan langsung terbuka tanpa perlu mengisi data LHP lagi.

> **Tips pengisian**
> - Kolom rupiah otomatis memakai titik ribuan. Ketik `1500000`, tampil `1.500.000`.
> - OPD dan Kode Temuan bisa dicari dengan mengetik sebagian nama atau kodenya.
> - **Dokumen** boleh berupa PDF, JPG, PNG, Word, atau Excel. Batas ukurannya tertulis di bawah kolom unggah. File yang tipenya salah atau terlalu besar langsung ditolak saat dipilih.
> - Kalau ada isian yang salah saat Simpan, isian lain tetap tersimpan di form, **kecuali file dokumen, file Upload LHP, dan file Upload TLHP Temuan**, yang perlu dipilih ulang.

### 5.3 Kelola Temuan & Rekomendasi (**Pengelola Data**, saat status Draft atau Tolak)
Di daftar LHP, klik tombol **Kelola Temuan & Rekomendasi**. Di halaman ini:
- **+ Tambah Temuan** (bagian bawah): isi temuan baru beserta minimal satu rekomendasinya, lalu Simpan. Temuan otomatis masuk ke LHP yang sama.
- **Ubah Temuan**: mengubah judul, kode, nilai, atau penyebab temuan.
- **Hapus Temuan**: menghapus temuan **beserta semua rekomendasi dan dokumennya**.
- **+ Tambah Rekomendasi untuk Temuan n**: menambah rekomendasi pada temuan tertentu.
- Setiap rekomendasi bisa diubah atau dihapus, termasuk dokumennya.
- **Upload LHP** (di atas daftar temuan): melihat, mengunduh (**Download**), dan menghapus file LHP, serta mengunggah file baru beserta keterangannya lewat tombol **Unggah File LHP**.
- **File TLHP Temuan n** (di setiap temuan): daftar file TLHP milik temuan itu beserta tombol Download dan Hapus. Klik **+ Upload TLHP Temuan n** untuk mengunggah file baru beserta keterangannya. Form **+ Tambah Temuan** juga memiliki kotak Upload TLHP Temuan.
- Tombol **Edit Data LHP** membuka form Edit (lihat di bawah).

Rekap jumlah status dihitung ulang otomatis.

### 5.3a Edit LHP (**Pengelola Data**, saat status Draft atau Tolak)
Di daftar LHP, klik **Edit**. Tampilannya **sama dengan form Tambah LHP** dan semua isi LHP langsung tampil terisi:
- Data utama LHP, **Upload LHP**, lalu setiap **Temuan** beserta rekomendasi, **Upload TLHP Temuan**, rekap, dan nominalnya, serta kotak **Akumulasi Temuan**.
- Ubah isian mana saja lalu klik **Simpan** sekali untuk menyimpan semuanya.
- **+ Temuan** dan **+ Rekomendasi** menambah data baru. **Hapus Temuan Ini** dan tombol **×** pada rekomendasi membuang data. Untuk data yang sudah tersimpan, muncul konfirmasi dulu, dan data **baru benar-benar terhapus saat Simpan**. Menghapus rekomendasi ikut menghapus dokumen dan TPGR-nya.
- File yang sudah tersimpan tampil di tabel. Centang **Hapus** untuk membuangnya saat Simpan. Dokumen rekomendasi juga bisa lebih dari satu: file yang dipilih **ditambahkan** ke dokumen yang sudah ada, dan centang **Hapus** di samping dokumen lama untuk membuangnya. Di halaman Kelola, dokumen rekomendasi dihapus lewat tombol **Hapus** di sampingnya.
- Setiap temuan wajib memiliki minimal satu rekomendasi. Bila ada isian yang salah, perubahan Anda tetap ada di form (kecuali file yang dipilih) dan tidak ada data yang tersimpan sebagian.

### 5.4 Ajukan LHP (**Pengelola Data**)
1. Di daftar LHP, klik tombol **Ajukan** pada LHP berstatus Draft atau Tolak.
2. Konfirmasi di jendela yang muncul.
3. Status berubah menjadi **Menunggu Validasi** dan LHP tidak bisa diubah lagi.

> LHP hanya bisa diajukan bila **memiliki minimal satu temuan** dan **setiap temuan memiliki minimal satu rekomendasi**. Bila ada temuan tanpa rekomendasi, judul temuannya ditampilkan di pesan error.

### 5.5 Validasi (**Verifikator**)
1. Buka menu **Validasi**. Halaman ini menampilkan LHP pada Tahun Aktif yang sudah diajukan, beserta jumlah temuan dan rekomendasinya. LHP yang Menunggu Validasi berada di urutan atas, dan LHP Draft tidak tampil.
2. Klik **Validasi** pada LHP yang akan diperiksa. Detail LHP, setiap temuan, dan rekomendasinya bisa dilihat lebih dulu.
3. Pilih keputusan:
   - **Setuju**: LHP disahkan.
   - **Tolak**: isi **Keterangan** dengan apa yang harus diperbaiki. Kolom ini tidak wajib, tetapi sangat disarankan, karena hanya dari keterangan inilah Pengelola Data tahu apa yang perlu diperbaiki.
4. Klik simpan. Keputusan dan keterangan tercatat bersama nama Verifikator dan waktunya.

### 5.6 Perbaikan setelah ditolak (**Pengelola Data**)
1. Di daftar LHP, LHP berstatus **Tolak** menampilkan keterangan dari Verifikator.
2. Perbaiki sesuai keterangan lewat **Edit** (semua data LHP, temuan, dan rekomendasi dalam satu halaman) atau **Kelola Temuan & Rekomendasi**.
3. Klik **Ajukan** lagi. Proses kembali ke langkah 5.5.

### 5.7 TPGR (**Pengelola Data**)
TPGR (Tuntutan Perbendaharaan / Ganti Rugi) dicatat **per rekomendasi**.
1. Di daftar LHP, klik badge oranye **TPGR (n)** pada baris rekomendasi.
2. Klik **+ Tambah**, lalu isi Nama, **Nilai**, jumlah yang sudah **Ditarik**, dan Tanggal STS.
3. Kolom **Sisa** dihitung otomatis (Nilai − Ditarik). Nilai Ditarik tidak boleh melebihi Nilai.
4. Klik **Simpan**. Data TPGR bisa diubah atau dihapus kapan saja.

> Verifikator hanya bisa melihat data TPGR.

### 5.8 Rencana Aksi (**Pengelola Data**, hanya untuk LHP berstatus **Setuju**)
1. Di daftar LHP, klik tombol **Rencana Aksi** pada LHP yang sudah Setuju.
2. Rencana aksi diisi **per temuan**. Setiap temuan punya formulir tambah dan daftarnya sendiri.
3. Tambah, ubah, atau hapus butir rencana aksi tindak lanjut.

---

## 6. Alur LHP BPK RI (dikerjakan **Pengelola Data**)

LHP BPK RI **tidak melalui validasi**. Data langsung tercatat dan masuk ke laporan BPK RI. Daftarnya mengikuti **Tahun Aktif**, berdasarkan tahun pemeriksaan LHP.

```mermaid
flowchart LR
    A["Surat Tugas<br/>+ anggota tim<br/>+ daftar LHP"] --> B["Per LHP:<br/>Sub Objek<br/>+ Temuan"]
    B --> C["Per Temuan:<br/>Rekomendasi<br/>+ status tindak lanjut"]
```

### 6.1 Surat Tugas dan LHP
1. Buka **LHP BPK RI → Data LHP (2.1)**, lalu klik **+ Tambah**.
2. Isi data **Surat Tugas**: nomor, tanggal, tanggal mulai dan berakhir, perihal, dan **Objek Pemeriksaan** (mis. "LKPD TA 2026").
3. Isi **Anggota tim**. Klik **+** untuk menambah anggota.
4. Klik **+ Tambah LHP** untuk setiap LHP di bawah Surat Tugas ini, lalu isi nomor LHP, tanggal, OPD, dan judul laporan.
5. Klik **Simpan**.

### 6.2 Sub Objek dan Temuan
1. Pada baris LHP, klik **Kelola Sub Objek**.
2. Klik **+ Tambah** untuk menambah Sub Objek (mis. "Pendapatan").
3. Di setiap Sub Objek, tambahkan **Temuan** berisi judul temuan, **nilai temuan**, dan paket pekerjaan.
4. Klik **Simpan**. Semua Sub Objek dan Temuan tersimpan sekaligus.

### 6.3 Rekomendasi BPK
1. Pada temuan, klik tombol **Rekomendasi (n)**.
2. Klik **+ Tambah**, lalu isi uraian, **nilai rekomendasi**, dan **status tindak lanjut**:
   - Sesuai dengan Rekomendasi
   - Belum Sesuai dan Dalam Proses Tindak Lanjut
   - Belum Ditindaklanjuti
   - Tidak Dapat Ditindaklanjuti dengan Alasan yang Sah
3. Isi **Rencana Aksi** dan **Waktu Pelaksanaan** bila ada, lalu klik **Simpan**.
4. Status diperbarui setiap kali ada perkembangan tindak lanjut.

---

## 7. Laporan dan Pemantauan (**semua peran**)

Semua laporan hanya untuk dilihat. Setiap laporan punya **filter** dan tombol **Download** yang menghasilkan file **Excel (.xlsx)**. Isi file Excel mengikuti filter yang sedang dipakai.

### 7.1 Laporan LHP Inspektorat
> Hanya LHP berstatus **Setuju** yang masuk ke laporan.

| Laporan | Filter |
|---|---|
| Matrik Temuan (1.2) | OPD, Nomor ST, Nomor LHP, Jenis Pengawasan, Tahun |
| Rincian Kerugian (1.3) | OPD, Nomor LHP, Jenis Pengawasan, Tahun |
| Data Rekapitulasi 1 (1.4) | Tahun, Semester |
| Data Rekapitulasi 2 (1.5) | – |
| Temuan Kerugian Negara & Daerah (1.6) | Tahun |
| Rekapitulasi TLHP SKPD (1.7) | OPD, Jenis Pengawasan, Tahun |

Di halaman **Data LHP (1.1)** juga ada tombol **Download (1.3)**.

**Format file Excel** mengikuti Excel acuan Inspektorat:

| Laporan | Lembar acuan |
|---|---|
| 1.2 | Matrik Temuan (satu lembar per LHP, dengan kop dan lambang) |
| 1.3 | Ikhtisar Kerugian (rekap 01) |
| 1.4 dan 1.5 | Rekap Seluruh Temuan (DRTLHP) |
| 1.6 | Data Temuan |
| 1.7 | Rekap Temuan Rekomendasi dan Rekap TL (dua lembar) |

Nilai pada 1.4, 1.5, dan 1.6 mengikuti Excel acuan: **Selesai** = uang yang ditarik, **Belum** = seluruh sisa, **Dalam Proses** = 0. Pilih semester **Setahun** untuk rekap satu tahun penuh.

### 7.2 Laporan LHP BPK RI

| Laporan | Filter |
|---|---|
| Matrik Temuan (2.2) | Sub Objek, Tahun |
| Daftar Kerugian Negara dan Daerah Per Laporan | Objek Pemeriksaan, Sub Objek |
| DRTLHP | Tahun, Semester |
| Rekapitulasi Hasil Pemantauan TLHP BPK | – |
| Matriks Rencana Aksi | Sub Objek, Tahun |

Di halaman **Data LHP (2.1)** juga ada tombol **Download (2.3)**.

### 7.3 Menu Pemantauan Kerugian Negara
Pintasan ke dua laporan kerugian:
- **Rincian Kerugian (Inspektorat)**
- **Daftar Kerugian Per Laporan (BPK RI)**

---

## 8. Ringkasan: Siapa Melakukan Apa

| No | Kegiatan | Admin | Pengelola Data | Verifikator |
|---|---|:---:|:---:|:---:|
| 1 | Kelola data master dan akun pengguna | ✅ | – | – |
| 2 | Kelola panduan dan hak aksesnya | ✅ | – | – |
| 3 | Input, ubah, hapus LHP Inspektorat (Draft/Tolak) | ✅ | ✅ | – |
| 4 | Kelola temuan, rekomendasi, dan unggah dokumen | ✅ | ✅ | – |
| 5 | Ajukan LHP Inspektorat | ✅ | ✅ | – |
| 6 | **Setujui / Tolak** LHP Inspektorat | ✅ | – | ✅ |
| 7 | Input TPGR | ✅ | ✅ | lihat |
| 8 | Input Rencana Aksi (LHP Setuju) | ✅ | ✅ | lihat |
| 9 | Input LHP BPK RI, Sub Objek, Temuan, Rekomendasi | ✅ | ✅ | lihat |
| 10 | Lihat laporan dan Download Excel | ✅ | ✅ | ✅ |
| 11 | Ganti Tahun Aktif, buka Panduan | ✅ | ✅ | ✅ |

---

## 9. Contoh Satu Siklus Lengkap

| Langkah | Siapa | Kegiatan | Status LHP |
|---|---|---|---|
| 1 | Admin | Mengisi master (Bidang, OPD, Temuan, dll.) dan membuat akun Pengelola Data dan Verifikator | – |
| 2 | Pengelola Data | Login, memilih Tahun Aktif, menginput data LHP dengan Temuan 1 (2 rekomendasi), lalu menambah Temuan 2 (1 rekomendasi) di Kelola Temuan & Rekomendasi | Draft |
| 3 | Pengelola Data | Mengajukan LHP | Menunggu Validasi |
| 4 | Verifikator | Menolak dengan keterangan "Pagu anggaran belum sesuai" | Tolak |
| 5 | Pengelola Data | Membaca keterangan, mengedit pagu, mengajukan ulang | Menunggu Validasi |
| 6 | Verifikator | Menyetujui | Setuju |
| 7 | Pengelola Data | Mengisi Rencana Aksi per temuan dan data TPGR | Setuju |
| 8 | Semua | Melihat Matrik Temuan, Rincian Kerugian, dan laporan lain, lalu Download Excel | Setuju |
