# Modul PEKPPP - PELITA

Dokumen ini merangkum implementasi **Paket P5 Modul PEKPPP** (Pemantauan dan Evaluasi Kinerja Penyelenggaraan Pelayanan Publik) pada PELITA, termasuk pengayaan simulasi SAQ Halo KIP yang dirilis pada migrasi yang sama.

## 1. Ruang Lingkup

PEKPPP menilai penyelenggaraan pelayanan publik BPS Kabupaten Jember melalui **58 item bukti dukung** yang dikelompokkan ke dalam **6 aspek**. Data awal diambil dari matriks Tim PEKPPP 2027 dan dikelola melalui halaman admin PELITA.

Dasar acuan:

1. Matriks dan Kinerja Tim PEKPPP BPS Kabupaten Jember 2027.
2. Formulir F-01 (isian data umum dan bukti dukung), F-02 (rekapitulasi capaian per aspek), dan F-03 (laporan evaluasi dan rencana tindak lanjut).
3. Standar Pelayanan BPS Kabupaten Jember.

## 2. Enam Aspek Penilaian

| Aspek | Nama | Jumlah Item |
| :--- | :--- | :--- |
| 1 | Kebijakan Pelayanan | 10 |
| 2 | Profesionalisme SDM | 10 |
| 3 | Sarana dan Prasarana | 10 |
| 4 | Sistem Informasi Pelayanan Publik (SIPP/SIPPN) | 10 |
| 5 | Konsultasi dan Pengaduan | 11 |
| 6 | Inovasi Pelayanan Publik | 7 |
| | **Total** | **58** |

Sumber: sql/2026-12-23_add_pekppp_p5.sql dan sheet Checklist Bukti Dukung PEKPPP.

## 3. Skema Database

Migrasi: sql/2026-12-23_add_pekppp_p5.sql (MySQL) dan padanan SQLite di sql/sqlite_schema.sql.

### `pekppp_checklist`

| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| id | INT PK | Auto increment |
| kode_item | VARCHAR(20) UNIQUE | Mis. A1-01 sampai A6-07 |
| aspek | INT | 1-6 |
| nama_aspek | VARCHAR(100) | Nama aspek hasil pemetaan |
| nama_dokumen | TEXT | Nama dokumen atau bukti dukung |
| format_dokumen | VARCHAR(50) | Mis. PDF, Foto, Tautan, Rekap |
| pic_utama | VARCHAR(150) | PIC utama |
| pic_backup | VARCHAR(150) | PIC backup |
| target_selesai | VARCHAR(50) | Target waktu |
| status_kelengkapan | VARCHAR(30) | Belum Ada, Draf, Lengkap & Terverifikasi |
| tautan_bukti | VARCHAR(255) | Opsional |
| catatan_verifikator | TEXT | Opsional |
| updated_at | DATETIME | Timestamp |

### Pengayaan `kip_checklist` (Halo KIP)

Kolom tambahan pada `kip_checklist`:

| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| bobot_poin | DECIMAL(6,4) | Bobot butir SAQ skala 0-100 |
| prioritas_audit | VARCHAR(5) | OK, P0, P1, P2 |
| status_drive | VARCHAR(10) | Ada, Sebagian, Kosong |
| status_portal_ppid | VARCHAR(20) | Sudah Tayang, Belum Tayang, Perlu Update |

Bobot per butir diturunkan dari bobot indikator resmi Monev KIP 2026 dibagi jumlah butir indikator: Kualitas Informasi 1,1765; Jenis Informasi 1,5385; Pelayanan Informasi 2,2222; Sarana Prasarana 0,5882; Digitalisasi 2,5000; Komitmen Organisasi 1,0714. Total bobot 75 butir adalah 99,6524 poin.

## 4. Kelas Model

### `classes/PekpppChecklist.php`

- `upsertItem()`: upsert berdasarkan kode_item. Status, tautan, dan catatan yang tidak dikirim pada import dipertahankan.
- `getFiltered()` dan `getTotalFiltered()`: filter aspek, status, dan kata kunci.
- `updateItem()`: status kelengkapan, tautan bukti, catatan verifikator, target, PIC utama, dan PIC backup.
- `getRingkasanAspek()`: ringkasan 6 aspek (total, belum, draf, lengkap, persen).
- `getSkorKesiapan()`: persentase item Lengkap & Terverifikasi terhadap total.

### `classes/KipChecklist.php` (pengayaan)

- `bobotUntukKategori()`: memetakan kategori SAQ ke bobot indikator.
- `getSimulasiSkorSaq()`: menjumlah bobot butir berstatus **Lengkap** dan **Sudah Tayang**, menghitung jarak ke ambang **80,00**, persentase capaian, serta daftar prioritas P0 berbobot tertinggi.
- Filter `prioritas_audit` pada daftar item.

## 5. Skrip Import

```powershell
cd C:\laragon\www\pelita
php scripts/import_pekppp_2027.php
```

- Sumber: D:\New PLS\2026\Teknis\PEKPPP\Tim_PEKPPP_BPS_Jember_Matriks_dan_Kinerja_2027.xlsx, sheet Checklist Bukti Dukung PEKPPP, baris 5-62.
- Pembacaan memakai ZipArchive dan SimpleXML tanpa dependency eksternal.
- Upsert idempotent berbasis kode_item. Dijalankan dua kali tetap 58 item.

## 6. Halaman Admin

| Halaman | Fungsi |
| :--- | :--- |
| admin/pekppp/index.php | KPI skor kesiapan F-01/F-02, kartu 6 aspek, filter aspek/status, edit cepat status, tautan bukti, target, PIC, dan catatan verifikator |
| admin/ppid/checklist.php | Kartu **Simulasi Skor SAQ (Target >= 80,00)**, filter prioritas audit, kolom bobot, status Drive, dan status portal PPID |

Menu **PEKPPP (58 Item)** ditambahkan ke grup Kepatuhan & Evaluasi pada sidebar dan drawer mobile.

## 7. Pengujian

- Simulasi SAQ: bobot terisi, butir Lengkap dan Tayang masuk perhitungan, jarak ke target benar, prioritas P0 terdaftar, dan filter prioritas.
- PEKPPP: ringkasan 6 aspek konsisten dengan total, persentase kesiapan akurat, update status tersimpan, filter aspek/status, XSS, SQL injection, dan upsert idempotent.

Total suite pada versi ini: **252 asersi PASS, 0 FAIL**.
