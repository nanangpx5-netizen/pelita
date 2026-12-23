# Modul POTIK - PELITA

Dokumen ini merangkum implementasi **Paket P6 Modul POTIK** (Pojok Statistik) pada PELITA: 2 lokus, 33 butir IPotik, kalkulator skor, log kegiatan dengan QC tanggal tanda tangan, serta penataan navigasi admin.

## 1. Ruang Lingkup

POTIK BPS Kabupaten Jember melayani dua lokus Pojok Statistik:

| Kode | Lokus | Status MoU/PKS awal |
| :--- | :--- | :--- |
| UMJ | Universitas Muhammadiyah Jember | Aktif |
| ITSM | Institut Teknologi dan Sains Mandala | Draft (belum ditandatangani) |

Status MoU/PKS dapat diperbarui melalui halaman admin. Data butir mengikuti panduan Monev Pojok Statistik 2026: **5 dimensi, 10 aspek, 33 butir, bobot 100 persen, skala IPotik 0-4**.

## 2. Skema Database

Migrasi: sql/2026-12-23_add_potik_p6.sql (MySQL) dan padanan SQLite di sql/sqlite_schema.sql.

### `potik_lokus`

Berisi kode_lokus (UMJ/ITSM), nama_lokus, status_mou (Belum, Draft, Aktif, Kedaluwarsa), nomor_mou, berlaku_sampai, pic_nama, catatan, dan updated_at. Dua lokus di-seed secara idempotent.

### `potik_checklist`

| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| lokus_kode | VARCHAR(10) | UMJ atau ITSM |
| no_butir | INT | 1-33 |
| kode_butir | VARCHAR(10) | Kode dari Excel (mis. 19A, 19B) |
| dimensi | VARCHAR(50) | Kelembagaan, Aksesibilitas, Kualitas SDM, Efektivitas Kegiatan, Kolaborasi |
| aspek | VARCHAR(100) | 10 aspek penilaian |
| butir_penilaian | TEXT | Uraian butir |
| bobot_aspek | DECIMAL(5,4) | Bobot aspek dari Excel |
| kontribusi_maks | DECIMAL(6,4) | Kontribusi maksimum butir |
| pic_jabatan | VARCHAR(150) | PIC menurut jabatan |
| status_bukti | VARCHAR(15) | Belum, Sebagian, Lengkap |
| skor_rasio | DECIMAL(4,2) | Belum 0,00; Sebagian 0,50; Lengkap 1,00 |
| target_tanggal | VARCHAR(20) | Tanggal target pemenuhan |
| lokasi_arsip | VARCHAR(20) | 01_Legal sampai 07_Evaluasi |
| tautan_bukti | VARCHAR(255) | Opsional |
| catatan | TEXT | Opsional |

Unique index (lokus_kode, no_butir) menjamin 33 butir per lokus, total 66 baris.

### `potik_kegiatan`

Log layanan, edukasi, kunjungan, PSV, dan QC laporan: lokus_kode, tanggal_kegiatan (wajib), jenis_kegiatan, judul_kegiatan, jumlah_peserta, pic_nama, status_psv, tanggal_ttd_laporan, status_qc, tautan_bukti, dan catatan.

## 3. Kalkulator IPotik

Rumus yang digunakan `PotikManager::getSkorIpotik()`:

1. Rasio bukti per butir: Belum 0,00; Sebagian 0,50; Lengkap 1,00.
2. Skor total = jumlah (kontribusi_maks x skor_rasio). Karena total kontribusi maksimum seluruh butir adalah 4,00, hasilnya langsung berada pada skala 0-4.
3. Skor per aspek dinormalisasi ke skala 0-4: (kontribusi aspek / kontribusi maksimum aspek) x 4.
4. Persentase kesiapan = skor total / 4 x 100.
5. Zona: Hijau bila skor >= 2,67; Kuning 1,34-2,66; Merah bila < 1,34.

Hasil import awal dari status bukti pada Excel: UM Jember 1,14 (28,5 persen) dan ITS Mandala 1,24 (31 persen), keduanya zona Merah. Angka ini adalah baseline status bukti, bukan penilaian akhir.

## 4. Kelas Model

`classes/PotikManager.php`:

- Lokus: `getLokusList()`, `getLokus()`, `updateLokus()`.
- Checklist: `upsertButir()` (idempotent per lokus + no_butir), `getChecklist()`, `updateButir()`, `getDimensiList()`.
- Kegiatan: `createKegiatan()`, `updateKegiatan()`, `deleteKegiatan()`, `getKegiatan()`, `getKegiatanFiltered()`, `getTotalKegiatan()`.
- Validasi wajib: bila tanggal_ttd_laporan diisi dan lebih kecil dari tanggal_kegiatan, transaksi ditolak dengan pesan **Tanggal TTD laporan tidak boleh mendahului tanggal kegiatan.**
- Skor: `getSkorIpotik()` dan `getRingkasanLokus()`.

## 5. Skrip Import

```powershell
cd C:\laragon\www\pelita
php scripts/import_potik_2027.php
```

- Sumber: D:\New PLS\2026\Teknis\POTIK\Tim_POTIK_BPS_Jember_Matriks_dan_Kinerja_2027.xlsx, sheet Checklist 33 Butir IPotik, baris 9-41.
- Status bukti UM Jember diambil dari kolom I dan ITS Mandala dari kolom J.
- Target tanggal berformat dd/mm/yyyy dinormalisasi menjadi YYYY-MM-DD.
- Upsert 33 butir x 2 lokus = 66 baris. Dijalankan dua kali tetap 66 baris.

## 6. Halaman Admin & Navigasi

`admin/potik/index.php`:

- Kartu skor IPotik dan zona untuk kedua lokus, persentase kesiapan, jumlah Lengkap/Sebagian/Belum, status MoU/PKS, serta form pengelolaan MoU.
- Tab **Checklist IPotik**: filter lokus, dimensi, status bukti, dan kata kunci; edit cepat status, tautan bukti, target tanggal, dan catatan.
- Tab **Log Kegiatan, PSV, dan QC TTD**: form tambah/ubah kegiatan, validasi tanggal TTD, filter bulan/tahun/lokus/PSV/QC, serta penanda bila tanggal TTD mendahului tanggal kegiatan.

Navigasi admin ditata menjadi 4 grup pada sidebar dan drawer mobile:

1. **Front-Office:** Dashboard, Buku Tamu, Antrian, Kepuasan (SKM).
2. **Operasional Tim:** Jadwal Piket, Log Permohonan, Catatan Konsultasi, Surat OPD, Humas (Log & FAQ), Kalender Konten.
3. **Kepatuhan & Evaluasi:** PPID (UU KIP), Checklist Halo KIP, PEKPPP (58 Item), POTIK (2 Lokus).
4. **Kinerja & Sistem:** Rekap MPH & SLA, Sinkronisasi.

## 7. Pengujian

- Dua lokus ter-seed, 33 butir x 2 lokus ter-import.
- Skala maksimum 4,00, skor valid, zona valid, dan skor per aspek tersedia.
- Perubahan status bukti menjadi Lengkap menaikkan skor dan mengisi skor_rasio 1,00.
- Filter dimensi pada checklist.
- Log kegiatan: create, validasi tanggal TTD pada create dan update, filter lokus/PSV, total konsisten, SQL injection, XSS.
- Update status MoU lokus.

Total suite pada versi ini: **252 asersi PASS, 0 FAIL**.
