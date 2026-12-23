# Modul Humas PST - PELITA

Dokumen ini merangkum implementasi **Paket P3 Modul Humas** pada PELITA: skema database, kelas model, halaman admin, SLA, integrasi ke modul PST, serta cara migrasi dan pengujiannya.

## 1. Ruang Lingkup

Modul Humas menangani operasional komunikasi publik BPS Kabupaten Jember:

- Log pengaduan, DM media sosial, email resmi, PPID, dan SP4N-LAPOR!.
- Antrean jawaban (wadah jawaban B) dengan jawaban final yang dapat disalin admin media sosial.
- Bank jawaban baku / FAQ (wadah jawaban A) yang siap disalin.
- Kalender konten bulanan (target 20 slot per siklus) lintas kanal publikasi.

**Privasi:** seluruh halaman dan data Humas hanya dapat diakses di area admin (`require_login()`). Tidak ada halaman Humas yang diekspos ke `public/`.

## 2. Skema Database

Migrasi: `sql/2026-12-23_add_humas_p3.sql` (MySQL) dan padanan SQLite di `sql/sqlite_schema.sql`.

### `humas_faq`

| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | INT PK | Auto increment |
| `kode_faq` | VARCHAR(20) UNIQUE | Mis. FAQ-01 |
| `kategori` | VARCHAR(50) | Permintaan Data/PST, Email / Korespondensi, PPID / SP4N-LAPOR!, Umum, Teknis |
| `kata_kunci` | VARCHAR(255) | Kata kunci pencarian |
| `tautan_pendukung` | VARCHAR(255) | Opsional |
| `draf_jawaban` | TEXT | Jawaban siap copy-paste |
| `disetujui_oleh` | VARCHAR(150) | Nama penyetuju |
| `catatan_tambahan` | TEXT | Opsional |
| `status` | VARCHAR(15) | Aktif / Nonaktif |
| `created_at`, `updated_at` | DATETIME | Timestamp |

Seed awal: FAQ-01 (Permintaan Data/PST), FAQ-02 (Email / Korespondensi), FAQ-03 (PPID / SP4N-LAPOR!) dengan `INSERT IGNORE` / `INSERT OR IGNORE` sehingga idempotent.

### `humas_pengaduan`

| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | INT PK | Auto increment |
| `kode_tiket` | VARCHAR(30) UNIQUE | HMS-YYMMDD-XXX |
| `waktu_masuk` | DATETIME | Waktu pesan diterima |
| `kanal_masuk` | VARCHAR(30) | Instagram DM, Komentar IG, Facebook, TikTok, YouTube, Email Resmi, PPID, SP4N-LAPOR! |
| `nama_akun_pengirim` | VARCHAR(150) | Akun / email / nomor |
| `ringkasan_pesan` | TEXT | Isi pesan |
| `kategori` | VARCHAR(30) | Permintaan Data, Korespondensi, Informasi Publik, Pengaduan, Konsultasi, Lainnya |
| `diteruskan_ke` | VARCHAR(50) | PST / Tim PLS, PPID, SP4N-LAPOR!, Kasubbag Umum / Pimpinan, Tim Teknis |
| `pic_pegawai_id` | INT NULL | FK ke `pegawai_pst` |
| `jawaban_final` | TEXT | Diisi pegawai berkompeten |
| `batas_sla_jam` | INT | 2 (medsos) atau 24 (1 hari kerja) |
| `batas_sla_at` | DATETIME | Dihitung otomatis dalam jam kerja |
| `status` | VARCHAR(20) | Menunggu, Proses, Dijawab, Diteruskan, Selesai |
| `waktu_selesai` | DATETIME | Opsional |
| `tautan_bukti` | VARCHAR(255) | Opsional |
| `permohonan_id` | INT NULL | FK ke `permohonan_layanan` |
| `created_at`, `updated_at` | DATETIME | Timestamp |

### `humas_kalender_konten`

| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | INT PK | Auto increment |
| `tanggal_rencana` | DATE | Tanggal rencana tayang |
| `judul_konten` | VARCHAR(200) | Judul |
| `sumber_tim_teknis` | VARCHAR(20) | PST, Sosial, Produksi, Distribusi, Nerwilis, IPDS, Umum, Humas |
| `format_konten` | VARCHAR(40) | Infografis Carousel, Video Pendek, Artikel + Foto HD, Poster, Story Interaktif, Video HD Landscape, Lainnya |
| `kanal_publikasi` | VARCHAR(20) | Instagram, Facebook, TikTok, YouTube, Website, Email, Lintas Kanal |
| `pic_pegawai_id` | INT NULL | FK ke `pegawai_pst` |
| `pic_backup_id` | INT NULL | FK ke `pegawai_pst` |
| `status` | VARCHAR(20) | Terjadwal, Draft, Review, Siap Tayang, Terbit, Ditunda |
| `tautan_tayang` | VARCHAR(255) | Opsional |
| `catatan` | TEXT | Opsional |
| `created_at`, `updated_at` | DATETIME | Timestamp |

## 3. Kelas Model

### `classes/HumasFaq.php`

- CRUD `humas_faq` (`create`, `update`, `delete`, `getById`, `getAll`).
- `getAktif()` untuk daftar FAQ siap copy-paste.
- `cari(string $q, bool $aktifSaja = true)` dengan prepared statement.
- `generateKodeFaq()` menghasilkan FAQ-04, FAQ-05, dan seterusnya.
- `getStats()` untuk jumlah total/aktif/nonaktif.

### `classes/HumasPengaduan.php`

- CRUD `humas_pengaduan` dan generator `kode_tiket` HMS-YYMMDD-XXX.
- `defaultBatasSlaJam()`: 2 jam untuk DM/komentar media sosial, 24 jam untuk Email Resmi/PPID/SP4N-LAPOR!.
- `hitungBatasSla()`: menghitung dalam jam kerja Senin-Jumat pukul 08.00-16.00; 24 jam diperlakukan sebagai 1 hari kerja; Sabtu/Minggu dilewati.
- `simpanJawabanFinal()` menyimpan jawaban dan mengubah status menjadi Dijawab.
- `teruskanKePst(int $id): int` membuat tiket `permohonan_layanan` dengan kanal `Humas-PPID`, memetakan tim teknis, dan mengaitkan `permohonan_id`. Idempotent: pengaduan yang sudah diteruskan mengembalikan id tiket lama.
- `getFiltered()`, `getTotalFiltered()`, `getSlaInfo()`, dan `getStats()`.

### `classes/HumasKalender.php`

- CRUD `humas_kalender_konten`.
- Filter bulan/tahun, kanal publikasi, status, dan kata kunci.
- `getRekapBulanan()`: total slot, target 20, jumlah Terbit, sisa target, persentase realisasi, dan rekap per status.

### `classes/LampiranUploader.php` (dipakai lintas modul)

Modul Humas belum menyimpan lampiran berkas; tautan bukti disimpan sebagai URL pada `tautan_bukti` dan `tautan_tayang`.

## 4. Halaman Admin

| Halaman | Fungsi |
| :--- | :--- |
| `admin/humas/index.php` | Tab Log & Antrean (filter kanal/status, badge SLA, jawaban final + Salin, Teruskan ke PST, ubah status) dan tab Wadah Jawaban/FAQ (cari, salin 1 klik, tambah/edit/hapus) |
| `admin/humas/kalender.php` | Kalender konten bulanan: filter bulan/tahun/kanal/status, progres Terbit/20 slot, tambah/ubah/hapus konten, PIC utama dan backup, tautan tayang |

Menu **Humas (Log & FAQ)** dan **Kalender Konten** ditambahkan ke sidebar `admin/includes/header.php` dan drawer mobile `admin/includes/footer.php`.

## 5. SLA

| Kanal | Batas SLA | Perhitungan |
| :--- | :--- | :--- |
| Instagram DM, Komentar IG, Facebook, TikTok, YouTube | 2 jam | Jam kerja 08.00-16.00, Sabtu/Minggu dilewati |
| Email Resmi, PPID, SP4N-LAPOR! | 24 jam (1 hari kerja) | Hari kerja berikutnya, Sabtu/Minggu dilewati |

Contoh: DM masuk Jumat pukul 15.00. Batas 2 jam kerja jatuh pada Senin pukul 09.00.

Indikator SLA: Aman, Mendekati batas, Lewat SLA, Selesai tepat waktu, Selesai melewati SLA, Tanpa SLA.

## 6. Migrasi & Seed

```powershell
cd C:\laragon\www\pelita
php scripts/migrate_pst.php
```

Script menjalankan migrasi PST P0-P3 untuk MySQL atau `sql/sqlite_schema.sql` untuk SQLite, lalu seed roster pegawai. Migrasi Humas juga menyeed FAQ-01 sampai FAQ-03. Aman dijalankan berulang kali (idempotent).

## 7. Pengujian

```powershell
php tests/run.php
```

Test Humas mencakup:

- FAQ: seed FAQ-01..03, generator kode, CRUD, pencarian kata kunci, filter aktif, dan validasi kategori.
- Pengaduan: SLA 2 jam vs 1 hari kerja, perhitungan melewati akhir pekan, kode tiket, jawaban final, `teruskanKePst()` (kanal Humas-PPID + kaitan id + idempotensi), filter, indikator SLA, statistik, XSS, dan SQL injection.
- Kalender: CRUD, join PIC, rekap progres bulanan (target 20), filter bulan/kanal, dan SQL injection.

Total suite saat dokumen ini disusun: 182 asersi PASS, 0 FAIL.
