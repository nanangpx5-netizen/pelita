# Modul PPID & Halo KIP - PELITA

Dokumen ini merangkum implementasi **Paket P4 Modul PPID Pelaksana & Halo KIP** pada PELITA: skema database, kelas model, skrip import, halaman admin, integrasi MPH lintas unit, serta cara migrasi dan pengujiannya.

## 1. Ruang Lingkup

Modul PPID menangani operasional keterbukaan informasi publik BPS Kabupaten Jember:

- Tracker permohonan informasi publik sesuai UU Nomor 14 Tahun 2008 dan Perki Nomor 1 Tahun 2021.
- Checklist 75 item bukti dukung Portal PPID & Halo KIP.
- Ringkasan lintas unit PST, Humas, dan PPID untuk pimpinan.

Dasar hukum dan acuan teknis:

1. UU Nomor 14 Tahun 2008 tentang Keterbukaan Informasi Publik.
2. Perki Nomor 1 Tahun 2021.
3. Kepka BPS Nomor 507 Tahun 2023 dan Nomor 541 Tahun 2025.
4. SK PPID Pelaksana BPS Kabupaten Jember Tahun 2027 (12 personel, 5 unsur).
5. Standar Layanan Informasi Publik BPS Kabupaten Jember 2026 dan Monev KIP 2026.

**Privasi:** seluruh data permohonan dan item berklasifikasi **DIK (Dikecualikan)** hanya dapat diakses di area admin dengan `require_login()`. Tidak ada halaman PPID yang diekspos ke `public/`.

## 2. Skema Database

Migrasi: `sql/2026-12-23_add_ppid_p4.sql` (MySQL) dan padanan SQLite di `sql/sqlite_schema.sql`.

### `ppid_permohonan`

| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | INT PK | Auto increment |
| `kode_tiket` | VARCHAR(30) UNIQUE | PPID-YYMMDD-XXX |
| `tanggal_masuk` | DATE | Tanggal permohonan diterima |
| `kanal` | VARCHAR(30) | Portal PPID, Email Resmi, Tatap Muka, Surat Dinas, Terusan Humas, SP4N-LAPOR! |
| `nama_pemohon` | VARCHAR(150) | Nama pemohon |
| `identitas_pemohon` | VARCHAR(255) | KTP/instansi/kontak |
| `rincian_informasi` | TEXT | Informasi yang diminta |
| `klasifikasi` | VARCHAR(20) | DIP, DIK, Belum Ditentukan |
| `unsur_pelaksana` | VARCHAR(30) | PPID, PIKS, IDD, Administrasi Keuangan |
| `pic_pegawai_id` | INT NULL | FK ke `pegawai_pst` |
| `batas_registrasi` | DATE | +3 hari kerja |
| `batas_jawaban` | DATE | +10 hari kerja |
| `perpanjangan_hari` | INT | 0 atau 7 |
| `batas_akhir` | DATE | +10 atau +17 hari kerja |
| `alasan_perpanjangan` | TEXT | Wajib saat perpanjangan |
| `status` | VARCHAR(30) | Diterima, Registrasi, Diproses, Perpanjangan, Dijawab, Ditolak Sebagian/Seluruhnya, Keberatan, Selesai |
| `tanggal_selesai` | DATE | Opsional |
| `tautan_jawaban` | VARCHAR(255) | Opsional |
| `catatan_keberatan` | TEXT | Opsional |
| `humas_pengaduan_id` | INT NULL | FK ke `humas_pengaduan` |
| `created_at`, `updated_at` | DATETIME | Timestamp |

### `kip_checklist`

| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | INT PK | Auto increment |
| `no_item` | INT UNIQUE | 1-75 |
| `item_bukti_dukung` | TEXT | Nama item Halo KIP |
| `kategori_saq` | VARCHAR(100) | Kategori SAQ |
| `pic_nama` | VARCHAR(150) | PIC dari dokumen sumber |
| `pic_pegawai_id` | INT NULL | FK ke `pegawai_pst` |
| `target_waktu` | VARCHAR(100) | Target waktu |
| `baseline_2026` | VARCHAR(20) | Kosong, Sebagian, Lengkap, Perlu Verifikasi |
| `status_2027` | VARCHAR(25) | Kosong, Sebagian, Lengkap, Perlu Pemutakhiran |
| `tautan_bukti` | VARCHAR(255) | Opsional |
| `catatan_tindak_lanjut` | TEXT | Opsional |
| `updated_at` | DATETIME | Timestamp |

## 3. SLA UU KIP

| Tahap | Batas | Dasar |
| :--- | :--- | :--- |
| Registrasi dan bantuan kelengkapan | 3 hari kerja | Handoff P4, ringkasan workbook PPID |
| Jawaban permohonan informasi | 10 hari kerja | UU KIP dan ringkasan workbook |
| Perpanjangan (sekali) | 7 hari kerja | Total maksimal 17 hari kerja |
| Keberatan oleh pemohon | 30 hari kerja | Ringkasan workbook |
| Jawaban Atasan PPID atas keberatan | 30 hari kerja | Ringkasan workbook |
| Sengketa ke Komisi Informasi | 14 hari kerja | Ringkasan workbook |

Perhitungan hari kerja melewati Sabtu dan Minggu. Perpanjangan hanya dapat dilakukan satu kali dan ditolak bila sudah pernah dilakukan atau alasan kosong.

## 4. Kelas Model

### `classes/PpidPermohonan.php`

- CRUD `ppid_permohonan` dan generator kode PPID-YYMMDD-XXX.
- `hitungHariKerja()` untuk registrasi, jawaban, dan perpanjangan.
- `perpanjang(int $id, string $alasan)` dengan validasi sekali saja dan total 17 hari kerja.
- `updateStatus()`, `update()`, `getFiltered()`, `getTotalFiltered()`, `getSlaInfo()`, dan `getStats()`.
- Statistik mencakup total, aktif, mendekati/lewat SLA, keberatan, klasifikasi DIP/DIK, dan permohonan hari ini.

### `classes/KipChecklist.php`

- `upsertItem()` idempotent berdasarkan `no_item` (dipakai skrip import).
- `getFiltered()` dengan filter status 2027, kategori SAQ, baseline, prioritas audit, dan kata kunci.
- `updateItem()` untuk status, tautan bukti, catatan tindak lanjut, PIC, baseline, bobot, prioritas, status Drive, dan status portal PPID.
- `getRingkasan()`: total 75, jumlah Lengkap/Sebagian/Kosong/Perlu Pemutakhiran, persentase ada bukti, dan sorotan gap item 57-58.
- `getSimulasiSkorSaq()`: estimasi skor SAQ 0-100 dari butir Lengkap dan Sudah Tayang, jarak ke target 80,00, serta daftar prioritas P0 berbobot tertinggi. Bobot per butir mengikuti bobot indikator Monev KIP 2026 (total 99,6524 poin untuk 75 butir).
- Persentase ada bukti = (Lengkap + Sebagian) / total x 100.

### `classes/MphReporter.php` (tambahan)

- `getRingkasanLintasUnit(int $tahun, int $bulan)` mengembalikan ringkasan PST (tiket, persentase tepat SLA, menunggu verifikasi, per kanal), Humas (total, selesai, diteruskan, lewat SLA), dan PPID (total, aktif, keberatan, lewat SLA, DIP, DIK) beserta total layanan.

## 5. Skrip Import 75 Item

```powershell
cd C:\laragon\www\pelita
php scripts/import_kip_checklist_2027.php
```

- Membaca `D:\New PLS\2026\Teknis\HUMAS\Tim_PPID_BPS_Jember_Deskripsi_Tugas_dan_MPH_2027.xlsx`, sheet `Checklist Bukti Dukung KIP`, baris 9-83, dengan `ZipArchive` + `SimpleXML`.
- Melakukan upsert 75 item ke `kip_checklist` (kunci `no_item`) sehingga aman dijalankan berulang.
- Nama PIC dari Excel dicocokkan ke `pegawai_pst` dengan normalisasi nama (perbedaan titik gelar seperti S.S.T. dan S.ST.).
- Hasil import pada data sumber: 75 item, 70 Kosong, 5 Sebagian, 0 Lengkap, 6,7 persen ada bukti. Gap Monev KIP 2026 terdapat pada item 57 dan 58.

## 6. Halaman Admin

| Halaman | Fungsi |
| :--- | :--- |
| `admin/ppid/index.php` | Tracker permohonan: KPI total/aktif/mendekati/lewat SLA/keberatan/DIP/DIK, form tambah, filter, aksi cepat status, perpanjangan +7 hari kerja dengan alasan wajib, edit klasifikasi/unsur/PIC/tautan |
| `admin/ppid/checklist.php` | Checklist 75 item: KPI progres, pengingat gap 57-58, filter kategori/status/baseline, edit cepat status, baseline, PIC, tautan bukti, dan catatan tindak lanjut |
| `admin/mph/index.php` | Kartu ringkasan lintas unit PST, Humas, PPID |

Menu **PPID (UU KIP)** dan **Checklist Halo KIP** ditambahkan ke sidebar `admin/includes/header.php` dan drawer mobile `admin/includes/footer.php`.

## 7. Pengujian

```powershell
php tests/run.php
```

Test P4 mencakup:

- PPID: kode tiket, batas +3/+10 hari kerja, perpanjangan +7 (total 17), penolakan perpanjangan ganda dan alasan kosong, update status/klasifikasi, filter, XSS, dan SQL injection.
- KIP: upsert idempotent, update status/tautan/catatan, akurasi persentase, gap 57-58, kategori SAQ, dan filter.
- MPH: `getRingkasanLintasUnit()` memuat PST, Humas, PPID, dan total yang konsisten.

Total suite saat dokumen ini disusun: **215 asersi PASS, 0 FAIL**.
