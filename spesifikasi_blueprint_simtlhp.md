# Spesifikasi Sistem & Proses Bisnis SIMTLHP
**Sistem Informasi Manajemen Tindak Lanjut Hasil Pemeriksaan**
Pemerintah Daerah Kabupaten Mahakam Ulu

Dokumen ini adalah spesifikasi absolut untuk membangun ulang aplikasi SIMTLHP. Semua penamaan tabel, form, tombol, dan alur kerja harus mengikuti panduan di bawah ini secara presisi.

---

## 1. HAK AKSES PENGGUNA (ROLE)
Aplikasi memiliki 3 (tiga) tingkat pengguna:
1. **Admin**: Hak akses penuh (*full access*) ke seluruh modul dan Master Data.
2. **Verifikator**: Akses khusus untuk memvalidasi (Setuju/Tolak) data pengajuan LHP.
3. **Pengelola Data**: Akses untuk melakukan input, pengelolaan data, dan pengajuan LHP.

---

## 2. TATA LETAK UTAMA (GLOBAL UI)
Aplikasi menggunakan **Top Navigation Bar** dengan elemen berikut:
- **Kiri Atas**: Logo "SIMTLHP" dengan indikator Tanggal/Hari Aktif (badge hijau/biru).
- **Kanan Atas**: Dropdown "Tahun Aktif [Tahun]" (badge biru) dan Ikon Profil User.
- **Menu Navigasi Utama**:
  1. Dashboard
  2. Validasi (Ikon centang/shield)
  3. LHP Inspektorat (Dropdown)
  4. LHP BPK RI (Dropdown)
  5. Pemantauan Kerugian Negara (Dropdown)
  6. Master (Dropdown)

---

## 3. MODUL DASHBOARD
**Deskripsi**: Halaman beranda setelah login.
- **Elemen UI**:
  - **Summary Cards**: Menampilkan total data. Contoh: Card "LHP Inspektorat" (Total Data), Card "LHP BPK RI" (Total Data).
  - **Welcome Banner**: Menampilkan teks "Selamat Datang [Role/User]", Logo Inspektorat Mahakam Ulu, serta tautan (Website, Instagram, Facebook).
  - **Widget Kalender**: Menampilkan kalender bulan aktif di sisi kanan.

---

## 4. MODUL VALIDASI
**Deskripsi**: Tempat Verifikator/Admin menyetujui atau menolak LHP yang diajukan Pengelola Data.
- **UI**: Tabel "DAFTAR PENGAJUAN LAPORAN HASIL PEMERIKSAAN".
- **Kolom Tabel**: `No`, `Detail Nomor & Tanggal`, `Detail Data`, `Status`, `Aksi`.
- **Status (Badge)**: "Menunggu di Validasi" (Kuning), "Setuju" (Hijau), "Tolak karena faktor x" (Merah).
- **Tombol & Aksi (Kolom Aksi)**:
  1. **Tombol "Validasi LHP"** (Ikon Centang, Hijau).
     - *Trigger*: Klik membuka Modal Pop-up "Validasi Data LHP".
     - *Isi Modal*: Info Judul, Dropdown "Pilih Validasi" (Setuju/Tolak), Textarea "Keterangan".
     - *Aksi Modal*: Tombol "Tutup" (Abu-abu) dan "Validasi" (Hijau). Menyimpan data mengubah status di tabel.
  2. **Tombol "Detail LHP"** (Ikon Mata, Kuning/Oranye).
     - *Trigger*: Membuka halaman detail LHP (View Only).

---

## 5. MODUL LHP INSPEKTORAT
### A. Submenu: Data LHP (1.1)
- **UI**: Tabel "DAFTAR LAPORAN HASIL PEMERIKSAAN INSPEKTORAT...".
- **Tombol Global**: `+ Tambah` (Warna Biru) di atas tabel.
- **Flow Tambah LHP Baru**:
  - Klik `+ Tambah`. Muncul Form "Tambah LHP Inspektorat".
  - **Input Form**: `Nomor ST`, `Tanggal ST`, `Nomor LHP`, `Tanggal LHP`, `Judul Laporan`, `Tahun Pemeriksaan`, `Tahun Anggaran yang Diperiksa`, `Bidang/Wilayah Kerja` (Dropdown Master), `Jenis Pengawasan/Objek Pemeriksaan` (Dropdown Master), `Jumlah Temuan`, `Jumlah Rekomendasi`, `Uraian Temuan`, `Nilai Temuan`, `Uraian Rekomendasi`, `Kode Rekomendasi` (Dropdown Master), `Kategori`, `Jenis Kerugian` (Dropdown Master), `Upload Dokumen`.
  - Tombol: `Simpan`.
- **Tombol Baris (Kolom Aksi di Tabel Data LHP)**:
  1. **"Ajukan LHP"** (Ikon Pesawat Kertas, Biru Muda).
     - *Trigger*: Pop-up Konfirmasi "Apakah Anda Yakin Mengajukan Data LHP ini?".
     - *Aksi*: Tombol "Ajukan". Status berubah dan data masuk ke Modul Validasi.
  2. **"Detail LHP"** (Ikon Mata, Kuning).
  3. **"Tambah Temuan LHP"** (Ikon Plus, Hijau).
     - *Trigger*: Menambahkan baris isian inline/modal untuk temuan baru pada LHP terkait.
     - *Input*: Uraian Rekomendasi, Kode Rekomendasi, Kategori, Jenis Kerugian, Dokumen. Tombol `Simpan`.
  4. **"Edit LHP"** (Ikon Pensil, Biru).
     - *Trigger*: Membuka form edit dengan field terisi data eksisting.
  5. **"Hapus"** (Ikon Tong Sampah, Merah).
     - *Trigger*: Pop-up Konfirmasi "Yakin menghapus data...? Kamu tidak dapat mengembalikan aksi ini". Tombol "Tutup" dan "Ya, hapus data".

### B. Tindak Lanjut LHP Inspektorat (Khusus LHP Status "Setuju")
Jika LHP sudah disetujui, muncul tombol aksi tambahan di detail data:
1. **Rencana Aksi** (Ikon Badge Biru).
   - Membuka halaman "Rencana Aksi". Tombol `+ Tambah`.
   - Input: Keterangan (Text).
   - Aksi baris: Edit (Pensil), Hapus (Tong Sampah).
2. **Data TPGR / Tuntutan Ganti Rugi** (Ikon Badge Kuning).
   - Membuka halaman TPGR. Tombol `+ Tambah`.
   - Input: `Nilai (Rp)`, `Setor (Rp)`, `Tgl STS` (Datepicker), `Sisa (Rp)`.
   - Aksi baris: Edit, Hapus.

### C. Laporan & Rekapitulasi (Submenu 1.2 - 1.8)
- **Matrik Temuan (1.2)**: Tabel View Only dengan Filter (Nomor ST, Nomor LHP, Jenis Pengawasan, Tahun). Tombol `Download` (Hijau).
- **Rincian Kerugian (1.3)**: Tabel rekap kerugian dengan Filter. Tombol `Download`.
- **Data Rekapitulasi 1 (1.4)** & **Data Rekapitulasi 2 (1.5)**: Menampilkan jumlah & nilai Rekomendasi berdasarkan status (Sesuai, Dalam Proses, Belum Ditindaklanjuti). Tombol `Download`.
- **Temuan Kerugian Negara (1.6)** & **Rekapitulasi TLHP SKPD (1.7)**: Laporan matriks.

---

## 6. MODUL LHP BPK RI
**Hierarki Data LHP BPK RI**: LHP Induk -> Sub Objek Pemeriksaan -> Temuan.
### A. Submenu: Data LHP BPK RI (2.1)
- **Flow Tambah LHP Induk**:
  - Tombol `+ Tambah`.
  - **Input**: `Nomor ST`, `Tanggal ST`, `Tanggal Mulai ST`, `Tanggal Selesai ST`, `Perihal Surat Tugas`, `Penanggung Jawab`, `Pengendali Teknis`, `Ketua Tim`, `Anggota`, `Nomor LHP`, `Tanggal LHP`, `OPD Penanggung Jawab`. Tombol `Simpan`.
- **Flow Tambah Sub Objek Pemeriksaan**:
  - Pada baris LHP BPK RI di tabel, klik tombol `+` di kolom aksi.
  - Membuka section "Data Sub Objek Pemeriksaan".
  - Klik `+ Tambah`. (Input disesuaikan). Bisa Edit & Hapus.
- **Flow Tambah Temuan pada Sub Objek**:
  - Pada baris Sub Objek, klik tombol `+` kecil.
  - Baris menjadi Editable.
  - **Input**: `Nilai Temuan`, `Paket Pekerjaan`. Tombol `Simpan`.

### B. Matrik & Laporan BPK RI
- **Matrik Temuan BPK RI (2.2)**.
- **Matriks Rencana Aksi (Action Plan)**.
- **Rekap Hasil Pemantauan TLHP**.
- Format sama dengan LHP Inspektorat: View table, Filter, Tombol Download.

---

## 7. MODUL MASTER
**Deskripsi**: Referensi dropdown untuk seluruh form di aplikasi.
- **Pola CRUD Global untuk semua Master Data**:
  - Tabel List Data dengan kolom `No`, `Nama/Deskripsi`, `Aksi`.
  - Tombol Global `+ Tambah` (Biru). Membuka form. Tombol `Submit` (Biru), `Kembali` (Merah).
  - Tombol Aksi Baris `Edit` (Pensil Biru).
  - Tombol Aksi Baris `Hapus` (Tong Sampah Merah) -> Pop-up Konfirmasi "Ya, hapus data".

**Daftar Master Data**:
1. **User**: Input (Nama, Email, Password, Role, Nomor HP/WA, Tahun).
2. **Bidang / Wilayah Kerja**: Input (Nama Bidang/Wilayah).
3. **Jenis Pengawasan / Objek Pemeriksaan**: Input (Jenis).
4. **Jenis Kerugian**: Input (Jenis Kerugian).
5. **Temuan**: Input (Kode Kelompok, Kode Sub, Substansi, Kode Jenis, Deskripsi Jenis).
6. **Jenis Status**: Input (Kode Status, Jenis Status).
7. **Rekomendasi**: Input (Kode Rekomendasi, Uraian).
8. **Panduan**: Input (Judul, URL/Isi Panduan).