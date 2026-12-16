# PEMETAAN PEMBANGUNAN SIMTLHP — STEP BY STEP
**Sumber tunggal kebenaran**: `prd.md` (yang merujuk screenshot `User Manual SIMTLHP.pdf` sebagai prioritas tertinggi; `spesifikasi_blueprint_simtlhp.md` hanya sekunder).
**Aturan**: Semua penamaan tabel, form, tombol, warna, dan alur kerja WAJIB mengikuti PRD/screenshot secara presisi. Jika ragu soal input/tombol, buka `storage/app/manual_extract/images/pNN_*.png` — jangan menalar.

**Kondisi proyek saat ini (per 2026-09-23, setelah revisi skema)**:
- ✅ Sudah ada: skema database (2 migrasi, sudah selaras PRD, `migrate:fresh` lulus) + 21 model Eloquent.
- ❌ Belum ada: autentikasi/login, controller, route, view/layout, seeder, middleware role, test fitur.
- Stack: Laravel 13, PHP 8.4 (Herd `php84`), Blade + Tailwind CSS 4 + Vite 8 (tanpa Livewire/Inertia).

---

## LANGKAH 0 — FONDASI (prasyarat semua modul)

| # | Yang dipetakan | Sumber | Artefak yang dibuat |
|---|---|---|---|
| 0.1 | Autentikasi login pakai **Username** + password (toggle lihat), tombol "Sign in" biru | PRD §4 (manual p7) | Route `login`, `logout`; `AuthController`; view `auth/login.blade.php` |
| 0.2 | 3 Role: **Admin**, **Verifikator**, **Pengelola Data** | PRD §3 | `RoleSeeder` + user Admin awal di `DatabaseSeeder` |
| 0.3 | Pembatasan akses per role (matriks PRD §3) | PRD §3 | Middleware `EnsureUserHasRole` |
| 0.4 | Tahun Aktif (dropdown kanan atas, filter semua data) | PRD §5 | `users.tahun_aktif` (✅), session `tahun_aktif` |
| 0.5 | Layout global: navbar (logo, badge tanggal hijau, badge PANDUAN, Tahun Aktif biru, profil), breadcrumb, footer, flash hijau | PRD §5 | `layouts/app.blade.php` + partials |

---

## LANGKAH 1 — MODUL MASTER (PRD §11) — 9 master

Pola CRUD: list (`No`, kolom data, `Aksi`) + `+ Tambah` (biru) → form dengan `Kembali` (merah) & `Submit` (biru); aksi baris Edit (pensil biru) & Hapus (tong sampah merah → modal "Ya, hapus data").

| # | Master | Field form (persis screenshot) | Tabel DB | Status skema |
|---|---|---|---|---|
| 1 | User (p48) | Nama, Email, **Username**, Role, Nomor HP (WA) — hint "Untuk Notifikasi Whatsapp", Password, **Ulang Password**, Tahun | `users` | ✅ (`username` unik) |
| 2 | Bidang / Wilayah Kerja | Nama (contoh: IRBAN I) | `bidang_wilayah_kerjas` | ✅ |
| 3 | Jenis Pengawasan / Objek Pemeriksaan | Jenis | `jenis_pengawasans` | ✅ |
| 4 | Jenis Kerugian | Jenis Kerugian | `jenis_kerugians` | ✅ |
| 5 | Temuan (p60) | Kode Kelompok, **Deskripsi Kelompok**, Kode Sub Kelompok, **Deskripsi Sub Kelompok**, Kode Jenis, Deskripsi Jenis | `temuans` | ✅ (6 kolom) |
| 6 | Jenis Status | Kode Status, Jenis Status (S/DP/B/TDDAS + varian BPK) | `jenis_statuses` | ✅ |
| 7 | Rekomendasi | Kode Rekomendasi, Uraian | `rekomendasis` | ✅ |
| 8 | Panduan | Judul, URL/Isi Panduan | `panduans` | ✅ |
| 9 | **OPD/SKPD** (baru — OQ #5) | Kode, Nama (contoh: "1.01.0.00.0.00.01.0000 - DINAS PENDIDIKAN") | `opds` | ✅ + seeder daftar SKPD |

Artefak per master: controller resource + route + 3 view + FormRequest + feature test.

---

## LANGKAH 2 — LHP INSPEKTORAT: Data LHP 1.1 (PRD §8.1)

- List: judul "DAFTAR LAPORAN HASIL PEMERIKSAAN INSPEKTORAT KABUPATEN MAHAKAM ULU"; kolom `No | Detail Nomor & Tanggal | Temuan & Rekomendasi | Status | Aksi` dengan **tabel nested rekomendasi** (Uraian, Kode, Kategori, Jenis Kerugian, Dokumen, **Data TPGR per baris**); tombol `+ Tambah` (biru) & `Download (1.3)` (hijau); pola DataTables.
- Form tambah: **22+ field persis PRD §8.1** (termasuk Pagu Anggaran, Nama Objek Pemeriksaan/OPD, Judul & Kode Temuan, Uraian Ringkas Penyebab, repeater rekomendasi, 5 field jumlah status; `Jumlah Sisa = Dalam Proses + Belum`). Kategori = dropdown kode `jenis_statuses`.
- Tabel: `lhp_inspektorats` (✅ direvisi) + `lhp_inspektorat_rekomendasis` (✅ pengganti `lhp_inspektorat_temuans`).
- Aksi baris Draft/Tolak: Ajukan (pesawat, biru muda, pop-up "Apakah Anda Yakin Mengajukan Data LHP ini?"), Detail (mata kuning), Tambah Temuan (plus hijau), Edit (pensil biru), Hapus (modal "Konfirmasi Hapus" → "Ya, hapus data"). Baris Setuju: hanya Detail + Rencana Aksi (ikon chat biru).

## LANGKAH 3 — MODUL VALIDASI (PRD §7)

- Halaman "Data Pengajuan LHP" — "DAFTAR PENGAJUAN LAPORAN HASIL PEMERIKSAAN"; kolom `No | Detail Nomor & Tanggal | Detail Data | Status | Aksi`.
- Badge: Menunggu di Validasi (kuning), Setuju (hijau), Tolak (merah) + keterangan di bawah badge.
- Aksi per status: Menunggu → Validasi LHP (centang hijau) + Detail; Setuju → Detail + kaca pembesar (cyan); Tolak → Detail saja.
- Modal "Validasi Data LHP": dropdown "Pilih Validasi" (Setuju/Tolak), textarea "Keterangan", tombol `Tutup` (abu) & `Validasi` (hijau).
- State machine: `draft → menunggu_validasi → setuju | tolak` (tolak bisa diajukan ulang). Kolom `lhp_inspektorats.status` (string) = status terkini; `lhp_submissions` = riwayat pengajuan (GAP-3 lama: diputuskan begini).
- LHP BPK RI **tidak** melalui validasi.

## LANGKAH 4 — TINDAK LANJUT (PRD §8.2–8.3)

| Fitur | Akses | Input | Tabel | Status skema |
|---|---|---|---|---|
| Rencana Aksi | tombol di baris LHP **Setuju** | Keterangan (text); Edit inline; Hapus | `lhp_inspektorat_rencana_aksi` | ✅ |
| Data TPGR | tombol **per baris rekomendasi** | `Nama TPGR*`, `Nilai (Rp)*`, `Ditarik (RP)*`, `Tgl STS*`, `Sisa (Rp)` (**auto = Nilai − Ditarik**) | `lhp_inspektorat_tpgrs` (FK → rekomendasi) | ✅ |

Halaman TPGR: box kuning "Informasi Rekomendasi", `+ Tambah` (biru), `Kembali` (abu gelap), `Simpan` (hijau).

## LANGKAH 5 — LHP BPK RI (PRD §9)

Hierarki: **Surat Tugas → banyak LHP → Sub Objek → Temuan → Rekomendasi/Renaksi**.

| Level | Input | Tabel | Status skema |
|---|---|---|---|
| Surat Tugas | Nomor ST*, Tanggal ST*, Tanggal Mulai ST*, **Tanggal Berakhir ST***, Perihal*, Penanggung Jawab, Pengendali Teknis, Ketua Tim | `lhp_bpk_ris` | ✅ |
| Anggota | repeater "Anggota 1..N" (tombol + hijau) | `lhp_bpk_ri_anggotas` | ✅ |
| LHP | repeater: Nomor LHP*, Tanggal LHP*, OPD Penanggung Jawab* (dropdown `opds`), Judul Laporan, Tahun Pemeriksaan | `lhp_bpk_ri_lhps` | ✅ |
| Sub Objek | halaman "Data Sub Objek Pemeriksaan" + box "Informasi LHP"; text `Sub Objek pemeriksaan*` | `lhp_bpk_ri_sub_objeks` (FK → lhp) | ✅ |
| Temuan | baris editable: `Judul Temuan*`, `Nilai Temuan*`, `Paket Pekerjaan*` (batal = ×) | `lhp_bpk_ri_sub_objek_temuans` | ✅ |
| Rekomendasi/Renaksi (OQ #2 default) | Uraian Rekomendasi, Rencana Aksi, Waktu Pelaksanaan, Keterangan | `lhp_bpk_ri_temuan_rekomendasis` | ✅ |

## LANGKAH 6 — DASHBOARD (PRD §6)

Cards "LHP Inspektorat — N Data" (hijau) & "LHP BPK RI — N Data" (oranye) dari tahun aktif; banner "Selamat Datang [ROLE]" + logo + tautan Website/IG/FB; kalender hijau bulan berjalan.

## LANGKAH 7 — LAPORAN & DOWNLOAD (PRD §8.4, §9.2)

Format Download: **Excel (.xlsx)** (OQ #3 default). Semester: **I = Jan–Jun, II = Jul–Des dari tanggal LHP** (OQ #6 default).

| Laporan | Modul | Filter | Catatan kolom |
|---|---|---|---|
| Matrik Temuan (1.2) | Insp. | Nomor ST, Nomor LHP, Jenis Pengawasan, Tahun | ikuti p13 |
| Rincian Kerugian (1.3) | Insp. | Nama Objek, Nomor LHP, Jenis Pengawasan, Tahun | grup per Jenis Pengawasan; kolom Nama TPGR + Nilai/Ditarik/Tgl STS/Sisa (p29) |
| Rekapitulasi 1 (1.4) | Insp. | **Tahun + Semester** | DRTLHP per Jenis Pengawasan; status Selesai/DP/Belum/TDDAS; TOTAL + PERSENTASE (p30) |
| Rekapitulasi 2 (1.5) | Insp. | Tahun + Semester | ikuti p31 |
| Temuan Kerugian (1.6) | Insp. | filter + Download | ikuti p32 |
| Rekap TLHP SKPD (1.7) | Insp. | filter + Download | ikuti p33 |
| Matrik Temuan (2.2) | BPK | filter | ikuti p35 |
| Daftar Kerugian Per Laporan | BPK | Objek + Sub Objek | grup kategori sub objek (p44) |
| DRTLHP | BPK | Tahun + Semester | status Sesuai/Belum Sesuai/Belum/TDDAS (p45) |
| Rekap Hasil Pemantauan | BPK | — | ikuti p46 |
| Matriks Rencana Aksi | BPK | Nama Sub Objek + Tahun | No, Temuan, Rekomendasi, Rencana Aksi, Waktu, Keterangan (p47) |

**Menu "Pemantauan Kerugian Negara"** (OQ #1 default): berisi Rincian Kerugian (Inspektorat) + Daftar Kerugian Per Laporan (BPK).

## LANGKAH 8 — PENUTUP KUALITAS

1. Feature test per modul (role guard, alur ajukan→validasi, guard Setuju, CRUD master, kalkulasi rekap & TPGR sisa).
2. `vendor/bin/pint --format agent` (via Herd: `~/.config/herd/bin/php84/php.exe vendor/bin/pint ...`).
3. `npm run build`.

---

## KEPUTUSAN GAP LAMA (semua sudah diputuskan di PRD)

| Gap lama | Keputusan |
|---|---|
| GAP-1 status per rekomendasi | Kolom **Kategori** (FK `jenis_status_id` di `lhp_inspektorat_rekomendasis`) + 5 kolom agregat jumlah di `lhp_inspektorats` |
| GAP-2 renaksi BPK | Tabel `lhp_bpk_ri_temuan_rekomendasis` (OQ #2, default PRD) |
| GAP-3 dua tempat status | `lhp_inspektorats.status` = status terkini; `lhp_submissions` = riwayat |
| GAP-4 format download | Excel (.xlsx) — OQ #3 |
| GAP-5 menu Pemantauan Kerugian Negara | default OQ #1 (Rincian Kerugian + Daftar Kerugian BPK) |

## URUTAN EKSEKUSI RINGKAS
`0. Fondasi` → `1. Master (9 CRUD + seeder)` → `2. LHP Inspektorat 1.1` → `3. Validasi` → `4. Rencana Aksi + TPGR` → `5. LHP BPK RI` → `6. Dashboard` → `7. Laporan & Download` → `8. Test + Pint + Build`.
