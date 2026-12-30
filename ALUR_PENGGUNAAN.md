# Alur Penggunaan SIMTLHP

**Sistem Informasi Monitoring Tindak Lanjut Hasil Pemeriksaan** – Inspektorat Kabupaten Mahakam Ulu

Dokumen ini menjelaskan cara memakai aplikasi dari awal sampai akhir. Untuk setiap langkah disebutkan **siapa yang mengerjakannya**.

---

## 1. Peran Pengguna

Aplikasi punya empat peran (role). Setiap akun hanya punya satu peran, yang diatur oleh Admin.

| Peran | Tugas utama | Bisa mengubah data? |
|---|---|---|
| **Admin** | Menyiapkan aplikasi: akun pengguna, semua data master, dan panduan. Bisa juga mengerjakan semua tugas peran lain. | Ya, semuanya |
| **Pengelola Data** | Menginput LHP Inspektorat dan LHP BPK RI, rekomendasi, penanggung jawab beserta riwayat setoran dan dokumennya, TPGR, dan Rencana Aksi. Mengajukan LHP dan setoran susulan untuk diverifikasi. | Ya, data LHP saja |
| **Verifikator** | Memeriksa LHP Inspektorat yang diajukan dan setoran susulan, lalu **Menyetujui** atau **Menolak**. | Hanya memberi keputusan validasi. Data lain hanya bisa dilihat. |

| **Petugas Penomoran** | Memeriksa pengajuan nomor LHP/NHP, menetapkan nomornya, dan mencatat penyerahan LHP. | Hanya penomoran. Data lain hanya bisa dilihat. |

### Menu yang terlihat per peran

Petugas Penomoran melihat menu yang sama dengan Verifikator, kecuali Validasi.

| Menu | Admin | Pengelola Data | Verifikator |
|---|:---:|:---:|:---:|
| Penomoran (LHP & NHP) | ✅ | ✅ (mengajukan) | ✅ (lihat saja) |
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
    G -->|Setuju| I["PENGELOLA DATA<br/>Rencana Aksi, TPGR,<br/>Setoran Susulan"]
    I -->|setoran susulan| V{"VERIFIKATOR<br/>Verifikasi per setoran"}
    V --> I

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
2. Isi nama, email, username, nomor HP, **Role** (Pengelola Data, Verifikator, atau Petugas Penomoran), password beserta konfirmasinya, dan **Tahun Aktif** awal.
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
| **Pilih Tahun Aktif** | Klik **Tahun Aktif ▾** di kanan atas, lalu pilih tahun. Daftar LHP, halaman Validasi, Dashboard, dan laporan pertama kali dibuka pada tahun ini. Daftar LHP, Validasi, dan semua laporan juga punya pilihan **Tahun** sendiri, termasuk **Semua Tahun** untuk menampilkan data seluruh tahun tanpa mengganti Tahun Aktif. |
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
    Setuju --> Setuju: Setoran susulan diverifikasi per setoran
    Setuju --> [*]: Lanjut Rencana Aksi dan laporan
    MenungguValidasi: Menunggu Validasi
```

| Status | Bisa diubah? | Siapa yang bertindak berikutnya |
|---|---|---|
| **Draft** | Ya | Pengelola Data: melengkapi, lalu **Ajukan** |
| **Menunggu Validasi** | Tidak (terkunci) | Verifikator: **Setuju** atau **Tolak** |
| **Tolak** | Ya | Pengelola Data: membaca keterangan, memperbaiki, lalu **Ajukan** ulang |
| **Setuju** | Tidak (terkunci), kecuali **setoran susulan** | Pengelola Data: mengisi **Rencana Aksi** dan mengajukan **setoran susulan**. LHP ikut masuk ke laporan. |

### 5.2 Input LHP (**Pengelola Data**)

Satu LHP bisa memuat **banyak temuan**, setiap temuan memuat **satu atau lebih rekomendasi**, dan setiap rekomendasi memiliki daftar **penanggung jawab** beserta **riwayat setorannya**:

```
LHP (Nomor, Tanggal, Judul, OPD, Surat Tugas, ...)  ← diisi sekali
 ├─ Upload LHP (beberapa file + keterangan)          ← boleh kosong
 └─ Temuan (Judul, Kode, Nilai Temuan, Penyebab)
     └─ Rekomendasi (Uraian, Kode, Jenis Uang/Administrasi, Kategori, Jenis Kerugian)
         └─ Penanggung Jawab (Nama, Nilai Temuan)
             └─ Riwayat Setoran (Nilai Setoran + Dokumen Bukti, boleh beberapa file)
```

1. Buka **LHP Inspektorat → Data LHP (1.1)**, lalu klik **+ Tambah LHP Baru**.
2. Isi **data utama LHP** (cukup sekali): Nomor, Tanggal, Judul, Tahun Pemeriksaan, Pagu, Tahun Anggaran, Bidang, Jenis Pengawasan, Jumlah Laporan, dan OPD.
3. Di kotak **Upload LHP**, unggah dokumen LHP bila ada (boleh kosong). Pilih **beberapa file sekaligus** (Ctrl/Cmd), isi **Keterangan** (berlaku untuk semua file di baris itu), dan klik **+** untuk baris dengan keterangan lain. Keterangan tanpa file ditolak.
4. Di kotak **Temuan 1**, isi Judul Temuan, Kode Temuan, **Nilai Temuan**, dan Uraian Ringkas Penyebab.
5. Di kartu **Rekomendasi 1**, isi Uraian Rekomendasi, Dokumen Bahan Tindak Lanjut (boleh kosong), Kode Rekomendasi, **Jenis Rekomendasi**, **Kategori** (S / DP / B / TDDAS), dan Jenis Kerugian.
   - **Uang**: ada nilai yang harus disetor.
   - **Administrasi**: tindakan non-keuangan. Label kolom penanggung jawab berubah menjadi **Jumlah Temuan / Jumlah Selesai/Setoran**, dan angkanya **tidak ikut dihitung** ke nominal rupiah temuan, Akumulasi, rekap LHP, maupun Rincian Kerugian (1.3).
6. Masih di kartu rekomendasi, isi **Penanggung Jawab**:
   - Klik **+ Penanggung Jawab**, lalu isi **Nama** dan **Nilai Temuan**.
   - Di kolom **Riwayat Nilai Selesai/Setoran**, isi **Nilai Setoran** yang sudah disetor (0 bila belum) dan unggah **Dokumen Bukti** (mis. STS, boleh beberapa file) beserta keterangannya. **+ Tambah file** menambah kelompok file dengan keterangan lain; **+ Tambah Setoran** mencatat setoran tahap berikutnya.
   - **Nilai Selesai/Setoran** (total semua setoran) dan **Nilai Belum** (Nilai Temuan − Nilai Selesai/Setoran) terisi otomatis. Total setoran tidak boleh melebihi Nilai Temuan penanggung jawab.
   - Khusus rekomendasi **Uang**: total Nilai Temuan semua penanggung jawab rekomendasi Uang dalam satu temuan **wajib sama dengan Nilai Temuan temuan**. Di bawah kartu tertulis **Sesuai** (hijau) atau **Belum sesuai** (merah, beserta selisihnya); form tidak bisa disimpan sebelum sesuai.
7. Klik **+ Rekomendasi** untuk rekomendasi berikutnya dan **+ Temuan** untuk temuan berikutnya. Kotak tambahan bisa dibuang dengan **Hapus Rekomendasi** / **Hapus Temuan Ini**.
8. Di setiap temuan, jumlah rekomendasi per kategori (Selesai, Dalam Proses, Belum, TDDAS, Sisa) terisi otomatis dari Kategori. Nominal tindak lanjut juga otomatis dari penanggung jawab rekomendasi **Uang**:
   - **Jumlah Nominal Selesai** = total Nilai Temuan penanggung jawab
   - **Jumlah Nominal Dalam Proses** = total Nilai Selesai/Setoran
   - **Jumlah Nominal Belum Ditindaklanjuti** = total Nilai Belum

   Kotak **Akumulasi Temuan** di bawah tombol **+ Temuan** menjumlahkan semua temuan dan berubah otomatis saat Anda mengetik. **Total LHP** dihitung dari seluruh temuannya.
9. Isi Nomor dan Tanggal ST, lalu klik **Simpan**. LHP berstatus **Draft** dan halaman **Kelola Temuan & Rekomendasi** (5.3) langsung terbuka.

> **Menambah temuan pada LHP yang sudah ada?** Jangan klik **+ Tambah LHP Baru**. Klik **+ Tambah Temuan pada LHP ini** pada baris LHP-nya (status Draft atau Tolak), atau **+ Temuan** di Edit LHP. Penanggung jawab untuk temuan yang ditambahkan lewat halaman Kelola diisi melalui **Edit LHP**.

> **Tips pengisian**
> - Kolom rupiah otomatis memakai titik ribuan. Ketik `1500000`, tampil `1.500.000`.
> - OPD dan Kode Temuan bisa dicari dengan mengetik sebagian nama atau kodenya.
> - **Dokumen** boleh berupa PDF, JPG, PNG, Word, atau Excel. Batas ukurannya tertulis di bawah kolom unggah. File yang tipenya salah atau terlalu besar langsung ditolak saat dipilih.
> - Kalau ada isian yang salah saat Simpan, isian lain tetap ada di form, **kecuali file yang dipilih**, yang perlu dipilih ulang.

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
Di daftar LHP, klik **Edit**. Tampilannya **sama dengan form Tambah LHP** dan semua isi LHP langsung tampil terisi: data utama, **Upload LHP**, setiap **Temuan** beserta kartu **Rekomendasi**, **Penanggung Jawab**, riwayat setoran dan dokumennya, serta kotak **Akumulasi Temuan**.
- Ubah isian mana saja lalu klik **Simpan** sekali untuk menyimpan semuanya.
- Klik **+ Tambah Setoran** pada penanggung jawab untuk mencatat setoran baru beserta dokumen buktinya; Nilai Belum berkurang otomatis.
- File yang sudah tersimpan tampil di bawah kotak unggah. Centang **Hapus** untuk membuangnya saat Simpan; keterangannya bisa diubah langsung.
- **+ Temuan**, **+ Rekomendasi**, dan **+ Penanggung Jawab** menambah data baru. **Hapus Temuan Ini**, **Hapus Rekomendasi**, dan **Hapus** pada penanggung jawab/setoran membuang data beserta dokumennya. Untuk data yang sudah tersimpan muncul konfirmasi, dan data **baru benar-benar terhapus saat Simpan**.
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
> Nilai rekomendasi pada Matrik Temuan (1.2), Rincian Kerugian (1.3), dan laporan 1.4–1.7 berasal dari data **Penanggung Jawab** (Nilai Temuan dan setorannya). Data TPGR hanya dipakai untuk rekomendasi lama yang belum memiliki penanggung jawab.

### 5.8 Rencana Aksi (**Pengelola Data**, hanya untuk LHP berstatus **Setuju**)
1. Di daftar LHP, klik tombol **Rencana Aksi** pada LHP yang sudah Setuju.
2. Rencana aksi diisi **per temuan**. Setiap temuan punya formulir tambah dan daftarnya sendiri.
3. Tambah, ubah, atau hapus butir rencana aksi tindak lanjut.

### 5.9 Setoran Susulan (LHP berstatus **Setuju**)
Setoran yang masuk **setelah LHP disetujui** dicatat sebagai setoran susulan. **Hanya setoran baru itu yang diverifikasi ulang**; LHP tetap berstatus Setuju dan data lain tidak divalidasi ulang.

**Pengelola Data**
1. Di daftar LHP, klik tombol hijau **Setoran Susulan** pada LHP Setuju.
2. Pada penanggung jawab yang dimaksud, klik **+ Tambah Setoran untuk (nama)**.
3. Isi **Nilai Setoran** (maksimal sisa yang tertulis) dan unggah **Dokumen Bukti** (wajib, boleh beberapa file) beserta keterangannya, lalu klik **Ajukan Setoran**.
4. Setoran berstatus **Menunggu Verifikasi** dan belum mengurangi Nilai Belum. Selama menunggu atau bila ditolak, setoran bisa **Dibatalkan**.

**Verifikator**
1. Di halaman **Validasi**, kotak kuning **Setoran susulan menunggu verifikasi** mendaftar LHP yang memiliki setoran baru. Klik **Verifikasi n setoran** (atau tombol **Verifikasi Setoran Susulan** di baris LHP).
2. Periksa nilai dan dokumen buktinya, lalu klik **Setujui**, atau isi **Keterangan** (wajib) lalu **Tolak**.
3. Setoran yang disetujui langsung menambah Nilai Selesai/Setoran penanggung jawab, mengurangi Nilai Belum, dan memperbarui rekap LHP serta laporan.
4. Bila setoran itu melunasi (atau menjadi setoran pertama), muncul centang **Bila disetujui, ubah Kategori ...**. Biarkan tercentang agar Kategori rekomendasi ikut berubah (mis. DP menjadi S). Bila terlewat, klik tombol **Ubah Kategori menjadi ...** pada peringatan kuning di halaman yang sama.

| Status setoran | Arti |
|---|---|
| Disetujui bersama LHP | Setoran yang diisi sebelum LHP disetujui |
| Menunggu Verifikasi | Setoran susulan yang belum diperiksa; belum dihitung |
| Disetujui | Diterima Verifikator dan sudah dihitung |
| Ditolak | Tidak dihitung; alasan tertulis di bawahnya |

### 5.10 Penomoran LHP & NHP (dokumen terbit mulai 2027)
Mengikuti Pedoman Penomoran LHP dan NHP Inspektorat. Format: `700.1.2.1/001/LHP/AUD/INSPEKTORAT/I/2027`.

1. **Pengelola Data** membuka menu **Penomoran → + Ajukan Nomor**, memilih LHP atau NHP dan jenis kegiatannya (AUD, REV, EVA, MON, PL), mengisi judul dan Surat Tugas, lalu mengunggah **halaman depan draf final** dan **Surat Tugas**. Tanpa kedua berkas itu pengajuan tidak bisa dikirim.
2. **Petugas Penomoran** memeriksa berkas, mengisi **Tanggal Terbit**, lalu klik **Tetapkan Nomor**. Bila belum sesuai, isi alasan lalu klik **Kembalikan**; pengaju memperbaiki dan mengirim ulang.
3. Pengelola Data mengisi **LHP Inspektorat** dan memilih nomornya pada **Nomor dari Register Penomoran**. Nomor dan Tanggal LHP terisi dan terkunci; judul, Surat Tugas, dan objek ikut terisi bila masih kosong.
4. Setelah LHP ditandatangani dan diserahkan ke Bagian Perencanaan Program, petugas mengisi tanggalnya di register.

- Nomor urut LHP dan NHP terpisah, satu urutan untuk semua jenis kegiatan, dan mulai dari 001 setiap tahun terbit.
- Tanggal terbit tidak boleh lebih awal dari nomor terakhir. Nomor yang sudah ditetapkan **tidak bisa diubah atau dihapus**.
- LHP sebelum 2027 tetap diketik nomornya. LHP BPK RI tidak memakai penomoran ini.
- Register bisa disaring per tahun, dokumen, dan jenis kegiatan, lalu diunduh ke Excel.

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
5. Isi **Matriks Pemantauan Tindak Lanjut** (klik **+ Tambah Temuan** atau isi dari file Excel).
6. Klik **Simpan**.

**Mengisi nilai rupiah pada matriks:**
- Nilai diisi **sampai sen**. Boleh diketik dengan atau tanpa titik; setelah selesai mengetik (klik di luar kolom atau tekan Enter) nilai otomatis dirapikan, mis. `148705200.96` → `148.705.200,96` dan `1500000` → `1.500.000,00`.
- **Nilai Temuan** (kolom 4) dan **Nilai Rekomendasi** (kolom 7) diisi sendiri-sendiri dan boleh berbeda. Mengubah Nilai Rekomendasi tidak mengubah Nilai Temuan.
- **Paket pekerjaan:** satu rekomendasi bisa berisi banyak paket. Isi **Nama Paket Pekerjaan**, **Nama Penyedia**, dan **Nilai Rekomendasi** paket itu, lalu klik **+ Paket** untuk paket berikutnya. Bila nilai paket diisi, **Nilai Rekomendasi** (kolom 7) dihitung otomatis dari jumlahnya; bila kosong, kolom 7 diisi manual.
- **Setoran per paket:** di bawah nama paket isi **Sesuai**, **Setor**, **Tgl Setor**, dan unggah **bukti** paket itu; **Sisa** dihitung otomatis. Bila Setor kosong, dianggap sama dengan Sesuai. Bila dicicil, klik **+ Cicilan** pada paket itu: setiap cicilan punya **Setor**, **Tgl Setor**, dan **bukti** sendiri, dan **Total Setor** serta **Sisa** dihitung dari semuanya. **Sesuai** tetap diisi sendiri menurut hasil pemantauan. Begitu dirinci per paket, Nilai Sesuai (kolom 10), dan penyetoran (kolom 18) dihitung dari paketnya dan terkunci. **Tgl Setor** hanya diisi di rincian paket, tidak ada lagi di kolom 18. Berkas lama di kolom 19 bisa ditetapkan ke paketnya lewat pilihan **Bukti untuk**.
- **Tindak Lanjut Entitas** (kolom 8) bisa lebih dari satu. Isi **tanggal** dan uraiannya, lalu klik **+ Tindak Lanjut** untuk perkembangan berikutnya. Tanggal terisi hari ini dan bisa diubah. Semuanya tampil berurutan di laporan Matrik Temuan (2.2).
- Penjumlahan tetap bisa diketik, mis. `1.000.000+500.000`; hasilnya dipakai setelah Enter.

### 6.2 Sub Objek dan Temuan
Temuan di halaman Sub Objek adalah **data yang sama** dengan Matriks di form LHP. Temuan yang sudah tersimpan hanya ditampilkan di sini; untuk mengubah atau menghapusnya, buka **Edit LHP**.

1. Pada baris LHP, klik **Kelola Sub Objek**.
2. Ubah nama Sub Objek (mis. "Pendapatan") atau klik **+ Tambah** untuk Sub Objek baru.
3. Bila perlu, tambahkan **Temuan** baru berisi judul temuan, **nilai temuan**, dan paket pekerjaan.
4. Klik **Simpan**. Sub Objek yang masih berisi temuan tidak bisa dihapus.

### 6.3 Rekomendasi BPK
1. Pada temuan, klik tombol **Rekomendasi (n)**.
2. Klik **+ Tambah**, lalu isi uraian, **nilai rekomendasi**, dan **status tindak lanjut**:
   - Sesuai dengan Rekomendasi
   - Belum Sesuai dan Dalam Proses Tindak Lanjut
   - Belum Ditindaklanjuti
   - Tidak Dapat Ditindaklanjuti dengan Alasan yang Sah
3. Isi **Rencana Aksi** dan **Waktu Pelaksanaan** bila ada, lalu klik **Simpan**.
4. Status diperbarui setiap kali ada perkembangan tindak lanjut.
5. Status di halaman ini dan kolom **Jml** di Matriks saling mengikuti.

> **"Data ini sudah berubah sejak halaman dibuka"** berarti data yang sama sudah disimpan dari tab, halaman, atau pengguna lain. Isian belum disimpan supaya perubahan itu tidak tertimpa. Buka ulang halamannya, lalu ulangi perubahannya.

---

## 7. Laporan dan Pemantauan (**semua peran**)

Semua laporan hanya untuk dilihat. Setiap laporan punya **filter** dan tombol **Download** yang menghasilkan file **Excel (.xlsx)**. Isi file Excel mengikuti filter yang sedang dipakai.

### 7.1 Laporan LHP Inspektorat
> Hanya LHP berstatus **Setuju** yang masuk ke laporan.

| Laporan | Filter |
|---|---|
| Matrik Temuan (1.2) | OPD, Jenis Pengawasan, Tahun, Status Tindak Lanjut |
| Rincian Kerugian (1.3) | OPD, Jenis Pengawasan, Tahun, Status Tindak Lanjut |
| Data Rekapitulasi 1 (1.4) | Tahun, Semester |
| Data Rekapitulasi 2 (1.5) | – |
| Temuan Kerugian Negara & Daerah (1.6) | Tahun |
| Rekapitulasi TLHP SKPD (1.7) | OPD, Jenis Pengawasan, Tahun |

Pilihan **Tahun** pada semua laporan (Inspektorat dan BPK RI) memiliki opsi **Semua Tahun**; judul laporan dan file Excel ikut bertuliskan "SEMUA TAHUN". Kolom **NAMA TPGR** pada Rincian Kerugian (1.3) berisi penanggung jawab rekomendasi **Uang**.

**Status Tindak Lanjut** pada laporan 1.2 dan 1.3 (juga di samping tombol **Download (1.3)** pada Data LHP): Selesai, Dalam Proses, Belum Ditindaklanjuti, Sulit Ditindaklanjuti (TDDAS), atau Semua. Pilihannya mengikuti **Kategori** pada rekomendasi. Laporan rekap 1.4–1.7 sudah merinci semua status, jadi tidak memakai pilihan ini.

**Matrik Temuan (1.2):**
- **Nilai Rekomendasi** (kolom 8) = total Nilai Temuan penanggung jawab rekomendasi itu; **Nilai yang Sesuai** (kolom 11) = total setoran yang sudah dihitung (setoran pada LHP dan setoran susulan yang disetujui); **Nilai Belum Selesai** (kolom 12) = 8 − 11. Rekomendasi **Administrasi** bernilai 0.
- **Tindak Lanjut Entitas yang Diperiksa** (kolom 9) terisi otomatis dari: keterangan **Rencana Aksi**, berkas **Upload TLHP** (LHP, temuan, rekomendasi), **setoran penanggung jawab** (mis. "Budi Santoso: setor Rp 5.000.000"), dan **dokumen penanggung jawab**. Setoran susulan yang belum disetujui tidak ditampilkan.
- Berkas tampil sebagai gambar kecil (JPG/PNG) atau ikon PDF. Arahkan mouse ke gambar, lalu klik ikon **Pratinjau** (🔍, membuka di tab baru) atau **Unduh** (⬇). Di file Excel kolom ini berupa teks.

Di halaman **Data LHP (1.1)** juga ada tombol **Download (1.3)**.

**Format file Excel** mengikuti Excel acuan Inspektorat:

| Laporan | Lembar acuan |
|---|---|
| 1.2 | Matrik Temuan (satu lembar per LHP, dengan kop dan lambang) |
| 1.3 | Ikhtisar Kerugian (rekap 01) |
| 1.4 dan 1.5 | Rekap Seluruh Temuan (DRTLHP) |
| 1.6 | Data Temuan |
| 1.7 | Rekap Temuan Rekomendasi dan Rekap TL (dua lembar) |

Nilai pada 1.4, 1.5, dan 1.6 mengikuti Excel acuan: **Rekomendasi** = total Nilai Temuan penanggung jawab, **Selesai** = total setoran yang sudah dihitung, **Belum** = seluruh sisa, **Dalam Proses** = 0. Rekomendasi Administrasi bernilai 0; rekomendasi lama tanpa penanggung jawab memakai TPGR (nilai dan uang yang ditarik). Pilih semester **Setahun** untuk rekap satu tahun penuh.

### 7.2 Laporan LHP BPK RI

| Laporan | Filter |
|---|---|
| Matrik Temuan (2.2) | Sub Objek, Tahun, OPD Penanggung Jawab, Status Tindak Lanjut |
| Daftar Kerugian Negara dan Daerah Per Laporan | Objek Pemeriksaan, Sub Objek, OPD Penanggung Jawab, Status Tindak Lanjut |
| DRTLHP | Tahun, Semester |
| Rekapitulasi Hasil Pemantauan TLHP BPK | – |
| Matriks Rencana Aksi | Sub Objek, Tahun |

Di halaman **Data LHP (2.1)** juga ada tombol **Download (2.3)**.

**Status Tindak Lanjut** saat mencetak: Selesai (Sesuai), Dalam Proses (Belum Sesuai), Belum Ditindaklanjuti, Sulit Ditindaklanjuti (Tidak Dapat Ditindaklanjuti), atau Semua. Pilihannya mengikuti kolom **Jml** pada Matriks. Tombol **Download** langsung memakai pilihan filter yang sedang terlihat.

**Daftar Kerugian Negara dan Daerah Per Laporan:** satu baris per paket pekerjaan, masing-masing dengan **Nilai Rekomendasi**, **Nilai Tindak Lanjut Sesuai**, **Setor** (atau Nilai Sesuai bila Setor belum diisi), **Sisa** (= Nilai Rekomendasi − Setor; dalam kurung bila setoran lebih besar), Tgl Setor, Semester, dan Bukti paket itu. Rekomendasi administrasi (Nilai Rekomendasi 0 dan tanpa setoran) tidak ditampilkan. Setoran yang tercatat di rekomendasi tetapi belum dirinci ke paketnya muncul di baris **Setoran belum dirinci per paket**; isi rinciannya lewat Edit LHP.

**DRTLHP dan Rekapitulasi BPK:** jumlah dan nilai per status dibaca dari kolom **Jml** dan **Nilai** pada Matriks, sama dengan Matrik Temuan (2.2). Kolom 18 (penyetoran) di Matrik Temuan memakai angka yang sama dengan **Setor** di Daftar Kerugian.

**Peringatan kuning (BPK):** muncul di Matriks (di bawah Kesimpulan) dan halaman Rekomendasi bila total Jml/Nilai per status tidak sama dengan rekomendasinya, atau Jml ada di status yang nilainya 0. Data tetap bisa disimpan.

**Peringatan kuning (Inspektorat):** muncul pada rekomendasi bila Kategori tidak sejalan dengan setoran, misalnya sudah lunas tetapi masih Dalam Proses. Untuk LHP yang sudah Setuju, Kategori disesuaikan Verifikator di halaman Setoran Susulan (5.9).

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
| 4 | Kelola temuan, rekomendasi, penanggung jawab, setoran, dan unggah dokumen | ✅ | ✅ | – |
| 5 | Ajukan LHP Inspektorat | ✅ | ✅ | – |
| 6 | **Setujui / Tolak** LHP Inspektorat | ✅ | – | ✅ |
| 7 | Ajukan setoran susulan (LHP Setuju) | ✅ | ✅ | – |
| 8 | **Setujui / Tolak** setoran susulan | ✅ | – | ✅ |
| 9 | Input TPGR | ✅ | ✅ | lihat |
| 10 | Input Rencana Aksi (LHP Setuju) | ✅ | ✅ | lihat |
| 11 | Input LHP BPK RI, Sub Objek, Temuan, Rekomendasi | ✅ | ✅ | lihat |
| 12 | Lihat laporan dan Download Excel | ✅ | ✅ | ✅ |
| 13 | Ganti Tahun Aktif, buka Panduan | ✅ | ✅ | ✅ |

---

## 9. Contoh Satu Siklus Lengkap

| Langkah | Siapa | Kegiatan | Status LHP |
|---|---|---|---|
| 1 | Admin | Mengisi master (Bidang, OPD, Temuan, dll.) dan membuat akun Pengelola Data dan Verifikator | – |
| 2 | Pengelola Data | Login, memilih Tahun Aktif, menginput data LHP dengan Temuan 1: rekomendasi Uang (2 penanggung jawab, setoran pertama + STS) dan rekomendasi Administrasi | Draft |
| 3 | Pengelola Data | Mengajukan LHP | Menunggu Validasi |
| 4 | Verifikator | Menolak dengan keterangan "Pagu anggaran belum sesuai" | Tolak |
| 5 | Pengelola Data | Membaca keterangan, mengedit pagu, mengajukan ulang | Menunggu Validasi |
| 6 | Verifikator | Menyetujui | Setuju |
| 7 | Pengelola Data | Mengisi Rencana Aksi per temuan dan data TPGR | Setuju |
| 7a | Pengelola Data | Mencatat setoran tahap 2 lewat **Setoran Susulan** | Setuju (setoran: Menunggu Verifikasi) |
| 7b | Verifikator | Menyetujui setoran susulan; Nilai Belum dan laporan ikut berubah | Setuju |
| 8 | Semua | Melihat Matrik Temuan, Rincian Kerugian, dan laporan lain, lalu Download Excel | Setuju |
