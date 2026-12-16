# PRD — SIMTLHP (Sistem Informasi Monitoring Tindak Lanjut Hasil Pemeriksaan)

**Pemilik produk**: Inspektorat Kabupaten Mahakam Ulu
**Tujuan dokumen**: Spesifikasi kebutuhan untuk membangun ulang aplikasi SIMTLHP (aplikasi lama: simtlhp.milcom.id / simtlhp.mahakamulukab.go.id).
**Versi**: 1.0 — 23 September 2026

---

## 1. Sumber Kebenaran & Prioritas

Jika terjadi konflik antar sumber, urutan prioritasnya:

1. **Screenshot aplikasi asli** di `User Manual SIMTLHP.pdf` (70 halaman; hasil ekstraksi: `storage/app/manual_extract/manual_text.txt` + `storage/app/manual_extract/images/pNN_i.png`) — merepresentasikan wujud aplikasi yang dibangun ulang.
2. Teks langkah-langkah di User Manual.
3. `spesifikasi_blueprint_simtlhp.md` — ringkasan; beberapa bagiannya terbukti tidak lengkap/berbeda dari aplikasi asli (lihat §12).

> **Aturan kerja**: setiap kendala/keraguan tentang penginputan, tombol, warna, atau alur WAJIB dicek ulang ke screenshot manual halaman terkait — dilarang mengarang dari nalar.

**Catatan penamaan**: Di halaman login & dashboard asli, kepanjangan SIMTLHP adalah "Sistem Informasi **Monitoring** Tindak Lanjut Hasil Pemeriksaan" (bukan "Manajemen"). Gunakan "Monitoring" di UI.

---

## 2. Latar Belakang & Tujuan Produk

SIMTLHP membantu Inspektorat Kab. Mahakam Ulu mengelola dan memantau tindak lanjut atas hasil pemeriksaan (LHP), baik pemeriksaan internal (Inspektorat) maupun eksternal (BPK RI), termasuk pemantauan kerugian negara/daerah (TPGR), dengan alur pengajuan–validasi dan pelaporan rekapitulasi yang dapat diunduh.

**Sasaran keberhasilan**:
- Seluruh alur pada User Manual (70 halaman) dapat dilakukan di aplikasi baru dengan tampilan dan alur yang identik.
- Laporan/rekapitulasi menghasilkan angka agregat yang benar dan dapat diunduh.
- Akses terkendali per role.

---

## 3. Pengguna & Hak Akses

3 role (§1 blueprint; manual p6):

| Role | Deskripsi |
|---|---|
| **Admin** | Akses penuh semua modul + Master Data |
| **Verifikator** | Memvalidasi (Setuju/Tolak) ajuan LHP |
| **Pengelola Data** | Input, kelola data, dan mengajukan LHP |

**Matriks akses**:

| Modul | Admin | Verifikator | Pengelola Data |
|---|---|---|---|
| Dashboard | ✔ | ✔ | ✔ |
| Validasi (Setuju/Tolak) | ✔ | ✔ | ✘ |
| LHP Inspektorat (input/kelola/ajukan) | ✔ | lihat saja | ✔ |
| LHP BPK RI (input/kelola) | ✔ | lihat saja | ✔ |
| Pemantauan Kerugian Negara | ✔ | lihat saja | ✔ |
| Master Data | ✔ | ✘ | ✘ |
| Panduan (menu bantuan) | ✔ (kelola via Master) | ✔ (lihat) | ✔ (lihat) |

---

## 4. Autentikasi (manual p7)

- Halaman login: logo SIMTLHP, subjudul "Sistem Informasi Monitoring Tindak Lanjut Hasil Pemeriksaan", field **Username** (bukan email) dan **Password** (dengan ikon toggle lihat/sembunyikan), tombol **"Sign in"** (biru), latar ilustrasi oranye.
- Logout melalui ikon profil kanan atas.
- Tidak ada registrasi mandiri; user dibuat Admin lewat Master User.

---

## 5. Tata Letak Global (§2 blueprint; terlihat di semua screenshot)

Top Navigation Bar:
- **Kiri**: logo ikon + teks "SIMTLHP"; badge hijau tanggal aktif (contoh: "SABTU, 25 NOVEMBER 2023"); badge biru muda **"PANDUAN"** (tautan panduan).
- **Kanan**: badge biru **"Tahun Aktif [tahun]"** (dropdown pemilih tahun; memfilter data seluruh modul) + ikon profil ("Admin / Administrator").
- **Menu utama (urutan persis)**: `Dashboard` → `Validasi` → `LHP Inspektorat ▾` → `LHP BPK RI ▾` → `Pemantauan Kerugian Negara ▾` → `Master ▾`. Menu aktif berlatar biru.
- Breadcrumb di bawah navbar (contoh: "Data LHP | 🏠 > Inspektorat").
- Footer: "Copyright © [tahun]".
- Notifikasi sukses: banner hijau atas ("Berhasil — Data TPGR Inspektorat berhasil ditambahkan!") dengan tombol ✕.

---

## 6. Modul Dashboard (manual p8)

- **Summary cards**: "LHP Inspektorat — N Data" (aksen hijau, logo Inspektorat) dan "LHP BPK RI — N Data" (aksen oranye, logo BPK). Angka dihitung dari tahun aktif.
- **Welcome banner**: "Selamat Datang" + badge role (mis. "ADMIN"); judul sistem; logo INSPEKTORAT MAHAKAM ULU; tautan: Website → `inspektorat.mahakamulukab.go.id`, Instagram → "Pemerintah Kab. Mahakam Ulu", Facebook → "Pemerintah Kab. Mahakam Ulu".
- **Widget kalender** bulan berjalan (header hijau, navigasi ‹ ›, tanggal hari ini disorot kuning) di sisi kanan.

---

## 7. Modul Validasi (§4 blueprint; manual p9–11)

Halaman "Data Pengajuan LHP" — tabel **"DAFTAR PENGAJUAN LAPORAN HASIL PEMERIKSAAN"**.

- Kolom: `No`, `Detail Nomor & Tanggal` (Nomor ST, Tanggal ST, Nomor LHP, Tanggal LHP), `Detail Data` (Jenis Pengawasan, Judul Laporan, Tahun Pemeriksaan), `Status`, `Aksi`.
- Fitur tabel: Show N entries, Search, paginasi Prev/1/Next (pola DataTables — berlaku juga di tabel list lain).
- **Badge status**: `Menunggu di Validasi` (kuning), `Setuju` (hijau), `Tolak` (merah) — teks keterangan validasi tampil di bawah badge.
- **Aksi per status**:
  - Menunggu di Validasi → tombol **Validasi LHP** (centang, hijau) + **Detail LHP** (mata, kuning).
  - Setuju → Detail (mata, kuning) + ikon kaca pembesar (cyan; menuju detail/tindak lanjut).
  - Tolak → Detail (mata, kuning) saja.
- **Modal "Validasi Data LHP"**: info judul, dropdown **"Pilih Validasi"** (Setuju/Tolak), textarea **"Keterangan"**; tombol `Tutup` (abu-abu) dan `Validasi` (hijau). Menyimpan mengubah status dan mencatat validator + waktu.

---

## 8. Modul LHP Inspektorat

### 8.1 Data LHP (submenu 1.1) — manual p14–22

Tabel **"DAFTAR LAPORAN HASIL PEMERIKSAAN INSPEKTORAT KABUPATEN MAHAKAM ULU"**:
- Tombol global `+ Tambah` (biru, kanan atas) dan `Download (1.3)` (hijau, kiri atas tabel).
- Kolom: `No`, `Detail Nomor & Tanggal`, `Temuan & Rekomendasi`, `Status`, `Aksi`.
- Isi kolom Temuan & Rekomendasi: Jenis Pengawasan/Objek Pemeriksaan, **Judul Temuan**, lalu **tabel nested rekomendasi**: `Uraian Rekomendasi | Kode Rekomendasi | Kategori | Jenis Kerugian | Dokumen (tombol Download bila ada) | Data TPGR (tombol badge oranye per baris, tooltip "N Data TPGR")`.
- Badge status baris: `Draft` (biru muda), `Menunggu di Validasi` (kuning), `Setuju` (hijau), `Tolak` (merah + keterangan).

**Form "Tambah LHP Inspektorat"** (manual p15; halaman penuh, tombol `← Kembali` abu gelap di atas; teks "Yang bertanda * wajib diisi/dipilih."):

| # | Field | Tipe |
|---|---|---|
| 1 | Nomor LHP * | text |
| 2 | Tanggal LHP * | datepicker |
| 3 | Judul Laporan * | text |
| 4 | Tahun Pemeriksaan * | dropdown tahun |
| 5 | Pagu Anggaran yang diawasi * | number (Rp) |
| 6 | Tahun Anggaran yang diawasi * | dropdown tahun |
| 7 | Bidang/Wilayah Kerja * | dropdown Master (contoh nilai: "IRBAN I") |
| 8 | Jenis Pengawasan/Objek Pemeriksaan * | dropdown Master (contoh: "Audit Kinerja/Reguler/Rutin") |
| 9 | Jumlah Laporan * | number |
| 10 | Nama Objek Pemeriksaan * | dropdown OPD/SKPD (contoh: "1.01.0.00.0.00.01.0000 - DINAS PENDIDIKAN") |
| 11 | Judul Temuan * | text |
| 12 | Kode Temuan * | dropdown Master Temuan (contoh: "1.01.01") |
| 13 | Nilai Temuan * | number (Rp) |
| 14 | Uraian Ringkas Penyebab * | textarea |
| 15 | **Repeater Rekomendasi** — baris: Uraian Rekomendasi * (textarea), Kode Rekomendasi * (dropdown Master), Kategori * (dropdown "--Pilih Kategori--" = kode Jenis Status), Jenis Kerugian * (dropdown Master), Upload dokumen (file), tombol `+` (hijau) tambah baris | tabel repeater |
| 16 | Jumlah Rekomendasi | number (mengikuti jumlah baris repeater) |
| 17 | Jumlah Selesai | number |
| 18 | Jumlah Dalam Proses | number |
| 19 | Jumlah Belum Ditindaklanjuti | number |
| 20 | Jumlah Tidak Dapat Ditindak Lanjuti dengan alasan yang Sah | number |
| 21 | Jumlah Sisa yang belum ditindaklanjuti | number, hint: "(Jumlah Dalam Proses + Belum ditindaklanjuti)" |
| 22+ | Nomor ST *, Tanggal ST *, dst. (lanjutan di bawah fold) | text/datepicker |

Tombol akhir: `Simpan`. **Kategori** memakai kode dari Master Jenis Status: `S` (Selesai), `DP` (Dalam Proses), `B` (Belum Ditindaklanjuti), `TDDAS` (Tidak Dapat Ditindaklanjuti dengan Alasan yang Sah) — terkonfirmasi di halaman TPGR: "Kategori = S (Selesai)".

**Tombol aksi per baris LHP** (status Draft/Tolak):

| Tombol | Ikon/Warna | Perilaku |
|---|---|---|
| Ajukan LHP | pesawat kertas / biru muda | Pop-up "Apakah Anda Yakin Mengajukan Data LHP ini?" → tombol `Ajukan` → status jadi Menunggu di Validasi, muncul di Modul Validasi |
| Detail LHP | mata / kuning | Halaman detail view-only |
| Tambah Temuan LHP | plus / hijau (tooltip "Tambah Temuan LHP") | Menambah baris rekomendasi pada LHP (input = baris repeater di atas) → `Simpan` |
| Edit LHP | pensil / biru | Form edit terisi data eksisting → simpan perubahan |
| Hapus | tong sampah / merah | Modal "Konfirmasi Hapus": "Yakin menghapus data {nama}? Kamu tidak dapat mengembalikan aksi ini" → `Tutup` / `Ya, hapus data` (merah) |

Baris berstatus **Setuju**: aksi menjadi hanya **Detail LHP** (mata, kuning) + **Rencana Aksi** (ikon balon chat, biru). Baris **Tolak** tetap bisa diedit dan diajukan ulang.

### 8.2 Rencana Aksi (khusus LHP Setuju) — manual p23–25

- Tombol "Rencana Aksi" membuka halaman rencana aksi LHP tersebut.
- `+ Tambah` → input `Keterangan` (text). Aksi baris: Edit (pensil; baris jadi editable → `Simpan`), Hapus (modal "Ya, Hapus Data").

### 8.3 Data TPGR / Tuntutan Ganti Rugi — manual p26–28

- Akses: tombol **Data TPGR** (badge oranye) pada **setiap baris rekomendasi** di tabel nested (bukan per LHP).
- Halaman **"Detail Data TPGR"**: box kuning "Informasi Rekomendasi" (Uraian Rekomendasi, Kode Rekomendasi + deskripsi, Kategori + deskripsi, Jenis Kerugian).
- Tabel input: `Nama TPGR *` (text), `Nilai (Rp) *`, `Ditarik (RP) *`, `Tgl STS *` (datepicker), `Sisa (Rp)` (**otomatis = Nilai − Ditarik**), `Aksi` (Edit/Hapus).
- Tombol: `+ Tambah` (biru), `← Kembali` (abu gelap), `Simpan` (hijau). Hapus memakai modal konfirmasi standar.

### 8.4 Laporan Inspektorat (submenu 1.2–1.7)

Pola umum: view-only + Filter + tombol `Download` (hijau). Header laporan menampilkan ringkasan filter aktif (contoh: "TAHUN PEMERIKSAAN: 2023 / JENIS PENGAWASAN: SEMUA / OBYEK PEMERIKSAAN: SEMUA").

| Submenu | Nama | Filter | Isi (dari screenshot) |
|---|---|---|---|
| 1.2 | Matrik Temuan | Nomor ST, Nomor LHP, Jenis Pengawasan, Tahun | Matriks temuan view-only |
| 1.3 | Rincian Kerugian (manual p29) | Nama Objek Pemeriksaan, Nomor LHP, Jenis Pengawasan, Tahun | Judul "RINCIAN KERUGIAN INSPEKTORAT KABUPATEN MAHAKAM ULU"; grup per Jenis Pengawasan (baris oranye) + baris "Jumlah" (abu); kolom: `NO`, `NOMOR & TGL LHP`, `MASALAH DAN PELAKU (URAIAN RINGKAS)`, `Nama Objek Pemeriksaan (SKPD)`, `Nama TPGR`, grup `KERUGIAN KEPADA NEGARA`: `NILAI (Rp)`, `DITARIK (Rp)`, `TGL STS`, `SISA (Rp)`, `NILAI (Rp)`… |
| 1.4 | Data Rekapitulasi 1 (manual p30) | **Tahun, Semester (I/II)** | Judul "DAFTAR REKAPITULASI HASIL PEMANTAUAN TINDAK LANJUT HASIL PEMERIKSAAN (DRTLHP) INSPEKTORAT … SEMESTER I 2023"; baris per Jenis Pengawasan (Audit Kinerja/Reguler/Rutin, Audit Keuangan/Audit Ketaatan, PDTT/Terpadu, Audit Investigasi, Pemtak, Kasus/Khusus, Probity Audit, Audit Desa); kolom bernomor 1–14: `Temuan (Jumlah, Nilai)`, `Rekomendasi (Jumlah, Nilai)`, `Status Pemantauan TL atas Rekomendasi`: `Selesai`, `Dalam Proses`, `Belum Ditindaklanjuti`, `Tidak Dapat Ditindaklanjuti dengan Alasan yang Sah` (masing-masing Jumlah+Nilai); baris `TOTAL` + `PERSENTASE PENYELESAIAN` (%, per kelompok status) |
| 1.5 | Data Rekapitulasi 2 | serupa 1.4 | Rekap serupa dengan pengelompokan berbeda (ikuti screenshot p31) |
| 1.6 | Temuan Kerugian Negara & Daerah | filter + Download | Matriks (ikuti screenshot p32) |
| 1.7 | Rekapitulasi TLHP SKPD | filter + Download | Matriks per SKPD (ikuti screenshot p33) |

---

## 9. Modul LHP BPK RI

### 9.1 Data LHP BPK RI (submenu 2.1) — manual p36–43

**Hierarki data** (dari screenshot, koreksi atas blueprint):
`Surat Tugas (induk)` → **banyak** `LHP` → banyak `Sub Objek Pemeriksaan` → banyak `Temuan`.

**Form "Tambah LHP BPK RI"** (manual p37; `← Kembali` di atas):
- `Nomor ST *` (text), `Tanggal ST *`, `Tanggal Mulai ST *`, **`Tanggal Berakhir ST *`** (bukan "Tanggal Selesai"), `Perihal Surat Tugas *` (text), `Penanggung Jawab`, `Pengendali Teknis`, `Ketua Tim` (text), **repeater `Anggota 1..N`** (tombol `+` hijau).
- **Repeater LHP**: `Nomor LHP *` | `Tanggal LHP *` | `OPD Penanggung Jawab *` (dropdown OPD) | tombol `+` (hijau) — satu ST bisa punya beberapa LHP.
- Field lanjutan per LHP: `Judul Laporan`, `Tahun Pemeriksaan` (terlihat pada box "Informasi LHP" p38).
- Tombol `Simpan`.

**Sub Objek Pemeriksaan** (manual p38): tombol `+` pada baris LHP membuka halaman **"Data Sub Objek Pemeriksaan"**:
- Box kuning "Informasi LHP" (Nomor LHP, Tanggal LHP, OPD Penanggung Jawab, Judul Laporan, Tahun Pemeriksaan).
- `+ Tambah` (biru) menambah baris `Sub Objek pemeriksaan *` (text). Aksi per sub objek: `+` (tambah temuan), Edit (pensil), Hapus (tong sampah).
- **Temuan per sub objek** (manual p39): tombol `+` memunculkan baris editable: `Judul Temuan *` (text), `Nilai Temuan *` (number), `Paket Pekerjaan *` (text), tombol `×` merah untuk batal. Validasi wajib isi ("Please fill out this field").
- Tombol bawah: `← Kembali` (abu gelap), `Simpan` (hijau).
- Edit sub objek: baris jadi editable → `Simpan` (p40). Hapus: modal "Ya, Hapus Data" (p41).

Edit LHP BPK RI: form edit terisi data → `Simpan` (p42). Hapus: modal konfirmasi (p43).

### 9.2 Laporan BPK RI — manual p35, p44–47

| Menu | Filter | Isi |
|---|---|---|
| Matrik Temuan (2.2) — p35 | filter di atas tabel | Matriks temuan BPK |
| Daftar Kerugian Negara dan Daerah Per Laporan — p44 | Objek Pemeriksaan (dropdown per LHP, mis. "LKPD TA 2014"), Sub Objek Pemeriksaan | Judul "DAFTAR KERUGIAN NEGARA/DAERAH HASIL PEMERIKSAAN BPK RI PERWAKILAN PROVINSI KALIMANTAN TIMUR PADA PEMERINTAHAN KABUPATEN MAHAKAM ULU [Objek]"; grup per kategori sub objek (Sistem pengendalian intern; Kepatuhan terhadap Ketentuan Peraturan Perundang-undangan; gabungan keduanya; Penyusunan Laporan Keuangan; Pendapatan; …) + baris "Jumlah"; kolom: `NO`, `NOMOR & TGL LHP`, `RINCIAN TEMUAN (URAIAN RINGKAS)`, `OPD Penanggung jawab`, `Nama Paket …`; tombol `Download` hijau |
| DRTLHP — p45 | **Tahun, Semester (I/II)** | "DAFTAR REKAPITULASI HASIL PEMANTAUAN TINDAK LANJUT HASIL PEMERIKSAAN (DRTLHP) … SEMESTER I 2023"; baris per Objek Pemeriksaan (LKPD TA 2014…, Belanja Daerah TA 2017, PDTT Manset 2019, …); kolom 1–14: Temuan (Jumlah/Nilai), Rekomendasi (Jumlah/Nilai), Status: `Sesuai`, `Belum Sesuai/Selesai`, `Belum Ditindaklanjuti`, `Tidak Dapat Ditindaklanjuti dengan Alasan yang Sah` (Jumlah/Nilai) |
| Rekapitulasi Hasil Pemantauan TLHP BPK — p46 | — | Rekap view-only |
| Matriks Rencana Aksi — p47 | Nama Sub Objek Pemeriksaan, Tahun | "RENCANA AKSI (ACTION PLAN) TINDAK LANJUT REKOMENDASI DALAM LAPORAN HASIL PEMERIKSAAN … BPK PERWAKILAN PROVINSI KALIMANTAN TIMUR"; grup per kategori sub objek; kolom: `No`, `Temuan Pemeriksaan`, `Rekomendasi` (bisa >1 per temuan), `Rencana Aksi`, `Waktu Pelaksanaan`, `Keterangan`; tombol `Download` |

> ⚠️ Kolom `Rekomendasi` dan `Rencana Aksi` per temuan BPK muncul di laporan, tetapi form inputnya tidak terdokumentasi di manual — lihat Open Question #2 (§13).

---

## 10. Modul Pemantauan Kerugian Negara

Menu dropdown di navbar; **tidak ada bab khusus di manual** (Open Question #1). Asumsi sementara (perlu konfirmasi): berisi tautan ke Rincian Kerugian (Inspektorat), Daftar Kerugian Negara/Daerah Per Laporan (BPK), dan/atau rekap TPGR.

---

## 11. Modul Master (§7 blueprint; manual p48–70)

Pola CRUD seragam:
- List: kolom `No`, kolom data, `Aksi`; tombol `+ Tambah` (biru).
- Form: tombol **`Kembali` (merah)** dan **`Submit` (biru)** (terlihat di p60; pada Master User tombol simpan berlabel sesuai screenshot).
- Aksi baris: Edit (pensil biru) → form edit; Hapus (tong sampah merah) → modal "Ya, Hapus Data".

| # | Master | Field form (sesuai screenshot) |
|---|---|---|
| 1 | User (p48–50) | `Nama`, `Email`, **`Username`**, `Role` (dropdown: Administrator/Verifikator/Pengelola Data), `Nomor HP (WA)` — hint merah "Untuk Notifikasi Whatsapp", `Password`, **`Ulang Password`**, `Tahun` (dropdown) |
| 2 | Bidang / Wilayah Kerja (p51–53) | Nama Bidang/Wilayah (contoh data: IRBAN I) |
| 3 | Jenis Pengawasan / Objek Pemeriksaan (p54–56) | Jenis (contoh: Audit Kinerja/Reguler/Rutin, Audit Keuangan/Audit Ketaatan, PDTT/Terpadu, Audit Investigasi, Pemtak, Kasus/Khusus, Probity Audit, Audit Desa) |
| 4 | Jenis Kerugian (p57–59) | Jenis Kerugian (contoh: Kerugian Negara, Kerugian Daerah) |
| 5 | Temuan (p60–62) | **6 field**: `Kode Kelompok *`, `Deskripsi Kelompok *`, `Kode Sub Kelompok *`, `Deskripsi Sub Kelompok *`, `Kode Jenis *`, `Deskripsi Jenis *` (kode gabungan tampil sebagai "1.01.01") |
| 6 | Jenis Status (p63–65) | `Kode Status`, `Jenis Status` — data: S=Selesai, DP=Dalam Proses, B=Belum Ditindaklanjuti, TDDAS=Tidak Dapat Ditindaklanjuti dengan Alasan yang Sah (+ varian BPK: Sesuai, Belum Sesuai/Selesai) |
| 7 | Rekomendasi (p66–67) | `Kode Rekomendasi`, `Uraian` (contoh: 09 = "Perubahan atau perbaikan prosedur, peraturan dan kebijakan") |
| 8 | Panduan (p68–70) | `Judul`, `URL/Isi Panduan` — ditampilkan bagi user non-admin (dan badge PANDUAN di navbar) |
| 9 | **OPD / Objek Pemeriksaan (SKPD)** | Kode + Nama (contoh: "1.01.0.00.0.00.01.0000 - DINAS PENDIDIKAN") — dipakai form Inspektorat & BPK; **tidak ada di manual** (Open Question #5): dikelola via master baru atau seeder |

---

## 12. Alur Status & Aturan Bisnis

**State machine LHP Inspektorat**:
```
Draft → (Ajukan LHP) → Menunggu di Validasi → (Validasi: Setuju) → Setuju
                                        └──→ (Validasi: Tolak)  → Tolak → (perbaiki, Ajukan ulang) → Menunggu di Validasi
```
- LHP `Setuju`: aksi tersisa Detail + Rencana Aksi; data tidak bisa diedit/dihapus/diajukan lagi.
- LHP `Tolak`/`Draft`: bisa Edit, Hapus, Tambah Temuan, Ajukan.
- Validasi mencatat: pilihan (Setuju/Tolak), keterangan, user validator, waktu.
- LHP BPK RI **tidak melalui alur validasi** (manual tidak menunjukkan pengajuan BPK; Modul Validasi disebut khusus "pemeriksaan inspektorat", p9).

**Aturan lain**:
- `Sisa (Rp)` TPGR = `Nilai − Ditarik` (otomatis).
- `Jumlah Sisa yang belum ditindaklanjuti` = `Jumlah Dalam Proses + Jumlah Belum Ditindaklanjuti`.
- Semua data operasional terfilter oleh **Tahun Aktif** yang dipilih di navbar.
- Angka rupiah ditampilkan dengan pemisah ribuan titik (contoh: 1.000.000.000).

---

## 13. Open Questions (perlu keputusan pemilik produk)

| # | Pertanyaan | Usulan default bila tidak ada jawaban |
|---|---|---|
| 1 | Isi submenu dropdown **"Pemantauan Kerugian Negara"**? (tidak ada di manual) | Berisi: Rincian Kerugian (Inspektorat) + Daftar Kerugian Negara/Daerah Per Laporan (BPK) |
| 2 | Di mana **input Rekomendasi & Rencana Aksi untuk temuan BPK RI**? (laporan menampilkannya, form input tidak terdokumentasi) | Tambahkan sub-form pada temuan sub objek: repeater rekomendasi + field rencana aksi, waktu pelaksanaan, keterangan |
| 3 | Format file tombol **Download**? | Excel (.xlsx) |
| 4 | Apakah **notifikasi WhatsApp** ikut dibangun? Gateway apa? | Fase 1: tidak; simpan nomor WA saja. Fase 2: integrasi gateway bila diminta |
| 5 | Sumber data **master OPD/SKPD**? | Buat Master OPD (menu Master) + seeder daftar SKPD Kab. Mahakam Ulu |
| 6 | Aturan penentuan **Semester I/II** pada rekapitulasi? | Semester I = data dengan tanggal LHP Jan–Jun, Semester II = Jul–Des (tahun dari filter Tahun) |

---

## 14. Non-Fungsional & Teknis

- **Stack**: Laravel 13, PHP 8.4, Blade + Tailwind CSS 4 + Vite 8 (tanpa Livewire/Inertia). Database sesuai `.env` proyek.
- **Keamanan**: middleware role per modul; password di-hash; CSRF; validasi FormRequest; file upload dokumen disimpan di storage privat dengan tautan Download.
- **Kualitas**: feature test per modul (alur ajukan→validasi, guard role, guard status Setuju, CRUD master, kalkulasi rekap); `vendor/bin/pint` untuk gaya kode; `npm run build` untuk aset.
- **Kompatibilitas UI**: tabel list memakai pola DataTables (search, show entries, sort, paginate); datepicker; dropdown searchable (select2-like) untuk master berjumlah banyak (OPD, Kode Temuan).
- **Bahasa UI**: Indonesia (label persis mengikuti screenshot).

## 15. Out of Scope (fase ini)

- Registrasi mandiri / reset password via email.
- Notifikasi WhatsApp aktif (lihat OQ #4).
- Integrasi dengan sistem eksternal (SIPD, e-audit, dsb.).
- Mobile app.

## 16. Urutan Pembangunan (ringkas, selaras `pemetaan_simtlhp.md`)

1. Fondasi: auth (username), role, layout global, tahun aktif.
2. Master (8 CRUD + Master OPD) + seeder.
3. LHP Inspektorat 1.1 (form lengkap §8.1) + temuan/rekomendasi.
4. Validasi + state machine.
5. Rencana Aksi + TPGR.
6. LHP BPK RI (hierarki ST→LHP→Sub Objek→Temuan).
7. Dashboard.
8. Laporan & Download (setelah OQ #2/#3/#6 diputuskan).
9. Test + Pint + Build.

> **Catatan revisi skema**: skema DB eksisting (2 migrasi, 18 model) dibuat mengikuti blueprint dan **perlu direvisi** mengikuti PRD ini, antara lain: field tambahan `lhp_inspektorats` (pagu anggaran, OPD, judul/kode temuan, uraian penyebab, jumlah per status), TPGR pindah relasi ke rekomendasi (+ kolom `nama`, `ditarik`), `temuans` (deskripsi kelompok & sub kelompok), BPK RI: ST punya banyak LHP (tabel terpisah), temuan sub objek + `judul_temuan`, `users` + `username`, master OPD baru.
