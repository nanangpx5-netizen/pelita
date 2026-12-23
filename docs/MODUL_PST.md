# Modul PST (Pelayanan Statistik Terpadu) - PELITA

Dokumen ini merangkum implementasi **Paket P0-P2 PST** pada PELITA: skema database, kelas model, halaman admin, widget front-office, serta cara migrasi dan pengujiannya.

## 1. Ruang Lingkup

PELITA berperan sebagai **front-office** kantor BPS Kabupaten Jember (buku tamu, antrian, SKM, petugas piket) sekaligus **back-office** operasional Tim PST (log permohonan multi-kanal, eskalasi tim teknis, SLA, bukti konsultasi, SKM).

Fitur pusat/provinsi **tidak diduplikasi**:

| Layanan Resmi | URL | Keterangan |
| :--- | :--- | :--- |
| Portal PST BPS RI | https://pst.bps.go.id/ | SSO, Silastik, Data Mikro |
| HaloPST Jember | https://halopst.web.bps.go.id/?mfd=3509 | Pencarian Data, Chat AI AIDA, Telekonsultasi |

Keduanya ditampilkan sebagai **Quick Links** di `public/index.php`.

## 2. Skema Database

Migrasi: `sql/2026-12-23_add_pst_piket_permohonan.sql` (MySQL) dan `sql/sqlite_schema.sql` (SQLite).

### `pegawai_pst`

| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | INT PK | Auto increment |
| `nama` | VARCHAR(150) NOT NULL | Nama pegawai |
| `nip` | VARCHAR(30) NULL | Opsional |
| `jabatan` | VARCHAR(100) NULL | Jabatan |
| `peran_sk` | VARCHAR(50) | `Penanggung Jawab`, `Supervisi PST`, `Ketua Tim PST`, `Koordinator`, `Anggota Tim Inti`, `Anggota / Petugas Piket`, `Dikecualikan` |
| `no_pool` | INT NULL | Nomor pool piket (1-35; aktif 34 — no. 8 dikecualikan sementara) |
| `status_aktif` | TINYINT(1) | 1 aktif, 0 nonaktif (sakit/cuti) |
| `catatan` | VARCHAR(255) NULL | Keterangan |
| `spesialisasi_fungsional` | VARCHAR(100) NULL | Sub-role Tim Inti, mis. `Front Office - Utama` |
| `created_at`, `updated_at` | DATETIME | Timestamp |

### `piket_jadwal`

Satu baris per tanggal (UNIQUE `tanggal`), berisi `p1_pegawai_id` (Petugas Utama) dan `p2_pegawai_id` (Backup/Online), `status` (`terjadwal`, `selesai`, `libur`), serta `catatan` (mis. tukar piket). Hanya pegawai pool aktif (`no_pool` terisi) yang boleh dijadwalkan; supervisi (Penanggung Jawab, Supervisi, Koordinator, Ketua) tidak.

### `hari_libur`

Hari kerja tanpa penugasan (mis. 1 Januari 2027). Migrasi: `sql/2026-12-23_add_hari_libur_pst.sql` (MySQL) dan `sql/sqlite_schema.sql` (SQLite). `PiketPst::tambahHariLibur()` / `getHariLibur()`; `getPiketHariIni()` mengembalikan status `libur` beserta keterangannya.

### Sub-Role Tim Inti

Kolom `spesialisasi_fungsional` diisi melalui `PiketPst::sinkronkanRosterAwal()` atau `scripts/update_roster_pst_2027.php`. Pemetaan mengikuti `docs/REKOMENDASI_SUBROLE_PST_2027.md` (usulan yang perlu validasi Ketua/Koordinator).

| Fungsi | Utama | Pendukung |
| :--- | :--- | :--- |
| Front Office | Arumita Hertriesa, A.Md. | Sakura Ayu Oktaviasari, S.Si. |
| Daring | Wahyu Wijayanti, A.Md. | Qudrat Jufrian Bharata, S.T. |
| Data, Publikasi & Konsultasi | Dian Anggraeni Rahayuningtyas, S.ST. | Silvie Kristya Ardearista, S.Tr.Stat. |
| Perpustakaan Digital, Romantik, SKM & ZI-WBK | Husnul Chotimah, M.Stat. | Nindy Alfioreta, A.Md. |
| Humas-PPID | Puji Hidayatus Sholikhah, S.Stat. | Siti Azizah, S.Si. |

Saran PIC otomatis pada `PermohonanLayanan` memakai pemetaan berikut: Tatap Muka → Front Office; Halo PST/PST RI/WhatsApp/Email → Daring; Surat OPD → Data, Publikasi & Konsultasi; Humas-PPID → Humas-PPID; jenis Rekomendasi → Perpustakaan Digital/Romantik/SKM.

### `permohonan_layanan`

Tiket multi-kanal dengan:

- `kode_tiket` unik berformat `PST-YYMMDD-XXX`.
- `kanal`: `Tatap Muka`, `Halo PST`, `PST RI`, `WhatsApp`, `Email`, `Surat OPD`, `Humas-PPID`.
- `jenis_layanan`: `Konsultasi`, `Permintaan Data`, `Publikasi`, `Rekomendasi`, `Lainnya`.
- `tim_teknis`: `PST`, `Sosial`, `Produksi`, `Distribusi`, `Nerwilis`, `IPDS`, `Umum`.
- `pic_pegawai_id`, `batas_sla`, `status` (`Belum`, `Proses`, `Selesai`, `Tertunda`), `tanggal_selesai`, `status_skm`, `bukti_tautan`, `catatan_penyelesaian`, `created_by`.

### Paket P1

Migrasi: `sql/2026-12-23_add_pst_p1_konsultasi_surat.sql` (MySQL) dan padanan SQLite di `sql/sqlite_schema.sql`.

#### `konsultasi_catatan`

Catatan/bukti konsultasi statistik: `permohonan_id` (FK opsional ke tiket), `kode_catatan` unik (`KNS-YYMMDD-XXX`), `tanggal_konsultasi`, `waktu_konsultasi` (mis. `08:01 WIB`), `kanal` (`Tatap Muka`, `Halo PST`, `WhatsApp`, `Telekonsultasi`, `Email`), `nama_konsumen`, `instansi`, `kontak`, `topik_diskusi`, `uraian_layanan`, `tindak_lanjut`, `tujuan_pelayanan`, `petugas_id` (FK `pegawai_pst`), `nama_petugas`, `lampiran_path` (`uploads/konsultasi/`), timestamp.

#### `surat_permintaan_data`

Tracking surat permintaan data: `permohonan_id`, `nomor_surat_masuk` (wajib), `tanggal_surat`, `tanggal_diterima`, `instansi_pengirim` (wajib), `perihal`, `daftar_indikator`, `tim_teknis`, `pic_pegawai_id`, `batas_sla` (default +5 hari kerja), `status` (`Masuk`, `Diproses`, `Dibalas`, `Selesai`), `nomor_surat_balasan`, `tanggal_balasan`, `arsip_masuk_path`, `arsip_balasan_path` (`uploads/surat/`), `catatan`, timestamp.

### Paket P2

Migrasi: `sql/2026-12-23_add_pst_p2_verifikasi_mph.sql` (MySQL) dan padanan SQLite di `sql/sqlite_schema.sql`. Kolom ditambahkan secara idempotent (cek `SHOW COLUMNS` / `PRAGMA table_info`).

- `permohonan_layanan`: `verifikasi_status` (`Belum`, `Terverifikasi`, `Perlu Revisi`, default `Belum`), `verifikasi_oleh`, `verifikasi_at`, `verifikasi_catatan`.
- `piket_jadwal`: `verifikasi_status` (`Belum`, `Terverifikasi`), `verifikasi_oleh`, `verifikasi_at`.

## 3. Kelas Model

### `classes/PiketPst.php`

- CRUD `pegawai_pst` dan `piket_jadwal` (`createPegawai`, `updatePegawai`, `deletePegawai`, `createJadwal`, `updateJadwal`, `hapusJadwal`).
- `getPiketHariIni(?string $tanggal = null)` - mengembalikan P1/P2, status, dan pesan ramah untuk hari libur/belum dijadwalkan.
- `tukarPetugas()` dan `gantiPetugas()` untuk tukar/ganti petugas piket.
- `simpanJadwal()` - upsert per tanggal.
- `seedPegawaiAwal()` - seed 42 pegawai (34 pool aktif + non-pool) sesuai SK Tim PST 2027 Final; idempotent (insert-only).
- `sinkronkanRosterAwal()` - upsert roster 2027 Final berdasarkan nama (memperbarui baris lama; dipakai `scripts/update_roster_pst_2027.php`).
- `tambahHariLibur()` / `getHariLibur()` - kelola tabel `hari_libur`.
- `getSpesialisasiOptions()` - daftar sub-role Tim Inti untuk form admin.
- `importJadwal(array $rows)` - import massal jadwal (tanggal, P1/P2 berupa id atau nama).
- `getStats()` - ringkasan pegawai, pool, dan jadwal.

### `classes/PermohonanLayanan.php`

- `create()` dengan validasi kanal/jenis/ringkasan, generator `generateKodeTiket()`, dan `hitungBatasSla()` (menghitung hari kerja, melewati Sabtu/Minggu).
- SLA default **+1 hari kerja** untuk respon awal, **+2 hari kerja** bila eskalasi tim teknis.
- `updateStatus()`, `update()`, `assignPic()`, `setStatusSkm()`, `delete()`.
- `getFiltered()` / `getTotalFiltered()` dengan filter kanal, status, tim teknis, PIC, jenis, rentang tanggal, dan kata kunci.
- `getSlaInfo()` - indikator `aman`, `mendekati`, `lewat`, `selesai`, `selesai_lewat`, `tanpa_sla`.
- `getStats()` - total, status, lewat SLA, tiket hari ini, SKM, dan rekap per kanal.
- `tentukanFungsiPic()` / `sarankanPic()` / `getPetaSaranPic()` - saran PIC otomatis (utama + pendukung) berdasarkan kanal dan jenis layanan.

### Paket P2

#### `classes/PermohonanLayanan.php` (tambahan)

- `verifikasi(int $id, string $status, string $oleh, ?string $catatan = null)` - status `Belum | Terverifikasi | Perlu Revisi`, menyimpan `verifikasi_oleh`, `verifikasi_at`, dan catatan.
- `getPrioritasSla(int $limit = 10)` - tiket aktif (`Belum`/`Proses`) yang mendekati/melewati SLA, paling mendesak lebih dulu.
- `countMenungguVerifikasi()` - tiket `Selesai` yang belum diverifikasi.
- Filter `verifikasi_status` pada `getFiltered()`.

#### `classes/PiketPst.php` (tambahan)

- `verifikasiJadwal(int $id, string $status, string $oleh)` - status `Belum | Terverifikasi`.
- `countMenungguVerifikasi()` - jadwal `selesai` yang belum diverifikasi.

#### `classes/MphReporter.php`

- `getRekapBulanan(int $tahun, int $bulan)` - agregasi per `pegawai_pst`: P1, P2, total piket, piket selesai/terverifikasi, tiket sebagai PIC, tiket selesai, tiket lewat SLA, konsultasi, dan surat OPD.
- `getRingkasanSla(int $tahun, int $bulan)` - total tiket, persentase tepat waktu SLA, menunggu verifikasi (tiket + piket), dan rekap per kanal.
- `exportCsvRekapBulanan(int $tahun, int $bulan)` - CSV UTF-8 BOM dengan netralisasi **CSV Formula Injection** (sel berawalan `=`, `+`, `-`, `@`, TAB, CR diberi prefiks `'`).

### Paket P1

#### `classes/KonsultasiCatatan.php`

- CRUD `konsultasi_catatan`, generator `kode_catatan` (`KNS-YYMMDD-XXX`), filter `kanal`, `petugas_id`, rentang tanggal, dan kata kunci.
- `simpanLampiran()` - upload bukti aman (jpg/jpeg/png/pdf, maks 5 MB) melalui `LampiranUploader`.
- `getForPrint()` - data lengkap untuk halaman cetak.

#### `classes/SuratPermintaanData.php`

- CRUD `surat_permintaan_data`, filter `status`, `tim_teknis`, `pic_pegawai_id`, rentang tanggal, dan kata kunci.
- `updateBalasan()` - mencatat nomor/tanggal surat balasan beserta arsip PDF.
- `getSlaInfo()` - indikator `aman`, `mendekati`, `lewat`, `selesai`, `selesai_lewat`, `tanpa_sla`.
- `getStats()` - total per status, lewat SLA, surat bulan ini, dan rekap per tim.

#### `classes/LampiranUploader.php`

Helper upload bersama: validasi ekstensi + MIME asli (`finfo`), batas ukuran, nama file acak, penyimpanan di `uploads/<subdir>/`, dan penghapusan yang dibatasi folder `uploads/`.

## 4. Tampilan

### Front-office - `public/index.php`

- Widget **Petugas Piket Hari Ini** (P1 Utama & P2 Backup/Online) dengan pesan ramah bila libur/belum dijadwalkan.
- Blok **Tautan Layanan Resmi BPS** (Portal PST BPS RI & HaloPST Jember).

### Admin

| Halaman | Fungsi |
| :--- | :--- |
| `admin/piket/index.php` | Kelola pool pegawai PST, jadwal P1/P2, filter bulan, tukar petugas, tambah/ubah pegawai |
| `admin/permohonan/index.php` | Log tiket multi-kanal, tambah tiket, edit status/PIC/tim teknis/SKM/batas SLA, badge SLA, filter & pagination |
| `admin/konsultasi/index.php` | Catatan konsultasi: daftar, tambah/edit, tautkan tiket, upload bukti, tombol cetak |
| `admin/konsultasi/cetak.php` | Laporan konsultasi siap cetak / Save as PDF (kop BPS, identitas, uraian, tindak lanjut, tujuan, tanda tangan, lampiran) |
| `admin/surat/index.php` | Tracking surat permintaan data: surat masuk, PIC/tim, balasan, arsip PDF, badge SLA |
| `admin/mph/index.php` | Rekap MPH bulanan: KPI, tabel kinerja per anggota, antrian verifikasi Ketua/Koordinator (CSRF), ekspor CSV |
| `admin/mph/export.php` | Unduh `mph-pst-YYYY-MM.csv` (`text/csv`, BOM UTF-8, formula injection dinetralkan) |

Dashboard `admin/index.php` juga memuat panel **Monitoring PST & SLA Hari Ini**: widget petugas piket, kartu Tiket Aktif / Mendekati SLA / Lewat SLA / Menunggu Verifikasi, dan tabel prioritas tindak lanjut.

Menu **Jadwal Piket**, **Log Permohonan**, **Catatan Konsultasi**, **Surat Permintaan Data**, dan **Rekap MPH & SLA** ditambahkan ke sidebar `admin/includes/header.php` dan drawer mobile `admin/includes/footer.php`.

## 5. Migrasi, Seed & Import Jadwal 2027

```powershell
cd C:\laragon\www\pelita
php scripts/backup_db.php
php scripts/migrate_pst.php
php scripts/update_roster_pst_2027.php
php scripts/import_jadwal_piket_2027.php --dry-run
php scripts/import_jadwal_piket_2027.php
```

- `scripts/migrate_pst.php` menjalankan migrasi P0 + P1 + P2 untuk MySQL (`sql/2026-12-23_*.sql`, termasuk `add_hari_libur_pst.sql`) atau `sql/sqlite_schema.sql` untuk SQLite (plus pengecekan kolom via `PRAGMA`/`SHOW COLUMNS`), lalu seed roster `PiketPst::seedPegawaiAwal()` (idempotent). Aman dijalankan berulang kali.
- `scripts/update_roster_pst_2027.php` menyinkronkan roster **2027 Final** (upsert by nama): Koordinator & Ketua Tim menjadi supervisi non-pool, pool dinomori ulang 1–35 (aktif 34), dan 1 Januari 2027 dicatat sebagai hari libur. Wajib dijalankan pada database lama yang rosternya masih versi sebelumnya — `seedPegawaiAwal()` tidak memperbarui baris yang sudah ada.
- `scripts/import_jadwal_piket_2027.php` membaca `D:\New PLS\2026\Teknis\PST\Matrik_Piket_PST_2027_Final.xlsx` memakai `ZipArchive` + `SimpleXML` (tanpa dependency), lalu menyimpan 260 hari kerja 2027 (P1/P2) lewat `PiketPst::importJadwal()`. Upsert membuat import aman dijalankan berulang. Opsi `--dry-run` menampilkan perbedaan terhadap database tanpa menulis; penugasan akhir pekan ditolak.

## 6. Pengujian

```powershell
php tests/run.php
```

Test PST mencakup:

- P0: create/query jadwal hari ini, tukar & ganti petugas, uniqueness tanggal, seed idempotent, create tiket + format kode, perhitungan SLA (termasuk lewati akhir pekan), indikator SLA, update status + tanggal selesai, filter, statistik, serta keamanan XSS dan prepared statement.
- P1: CRUD catatan konsultasi, generator `KNS-YYMMDD-XXX`, filter kanal/petugas/rentang tanggal/kata kunci, validasi input wajib, `getForPrint`, validasi lampiran (ekstensi, MIME, ukuran, path traversal), CRUD surat, SLA default +5 hari kerja, `updateBalasan`, indikator SLA, filter/statistik, XSS, dan SQL injection.
- P2: `verifikasi()` (validasi status + simpan oleh/at/catatan), `getPrioritasSla()` (urutan lewat > mendekati, mengecualikan tiket jauh/selesai), `verifikasiJadwal()`, agregasi `getRekapBulanan()` & `getRingkasanSla()`, serta ekspor CSV (BOM UTF-8 dan netralisasi `=CMD()`, `+1+1`, `@SUM()`).

## 7. Status Pengembangan

Paket **P0, P1, dan P2** PST telah selesai diimplementasikan dan diuji. Modul **Humas (P3)** dikembangkan terpisah dan didokumentasikan pada `docs/MODUL_HUMAS.md`. Pemeliharaan berikutnya: penyesuaian roster/MPH tahunan, review SLA berkala, dan ekspor tambahan (Excel) bila dibutuhkan.
