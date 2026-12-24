# Panduan Operasional Dual-Portal Pojok Statistik & Per-Module RBAC — PELITA

Dokumen ini menjadi acuan operasional bagi pengelola sistem, pimpinan, tim BPS Kabupaten Jember, dosen pembina mitra, agen statistik, dan peserta magang dalam menggunakan **Portal Khusus Pojok Statistik (POTIK)** yang terintegrasi dengan **PELITA**.

---

## 1. Peta URL & Alur Akses

| Portal / Halaman | URL Lokal (Laragon) | URL Produksi (`bpsjember.my.id`) | Peruntukan |
| :--- | :--- | :--- | :--- |
| **Beranda PELITA (Gateway)** | `http://localhost/pelita/` | `https://pelita.bpsjember.my.id/` | Halaman depan utama & pintu masuk wajib menuju Pojok Statistik |
| **Frontend Publik POTIK** | `http://localhost/pelita/potik/` | `https://pelita.bpsjember.my.id/potik/` | Profil 2 lokus (UMJ & ITSM), roster Dosen & Agen, Form Buku Tamu Mahasiswa |
| **Login Workspace POTIK** | `http://localhost/pelita/potik/login.php` | `https://pelita.bpsjember.my.id/potik/login.php` | Halaman login khusus untuk pengguna Pojok Statistik |
| **Workspace POTIK** | `http://localhost/pelita/potik/dashboard/` | `https://pelita.bpsjember.my.id/potik/dashboard/` | Dashboard terisolasi (IPotik, Checklist 33 Butir, Log Kegiatan, Verifikasi Tamu, MoU) |
| **Back-Office PELITA** | `http://localhost/pelita/admin/` | `https://pelita.bpsjember.my.id/admin/` | Dashboard internal BPS (PST, Humas, PPID, PEKPPP, MPH, POTIK, Sync) |
| **Manajemen User & Role** | `http://localhost/pelita/admin/users/` | `https://pelita.bpsjember.my.id/admin/users/` | Pengaturan akun, *Per-Module RBAC*, dan promosi Magang → Agen |

> **Catatan Gateway:** Pengunjung yang langsung membuka `/potik/` tanpa melewati Beranda PELITA terlebih dahulu akan diarahkan kembali ke Beranda PELITA (`public/index.php`). Setelah membuka Beranda PELITA, akses ke `/potik/` berlaku selama 6 jam pada sesi browser tersebut.

---

## 2. Matriks Role & Kewenangan (7 Aktor Pojok Statistik)

| Aktor | Tipe Akun | Role Modul `potik` | Lokus | Role Modul Lain (`pst`, `humas`, dll.) | Hak Akses Utama |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Admin Sistem** | `internal_bps` | `admin_potik` | `ALL` | `admin` di semua modul | Kontrol penuh seluruh sistem & semua akun |
| **Kepala Kantor** | `internal_bps` | `viewer` | `ALL` | `viewer` di semua modul | *Read-only* di `/admin/` & `/potik/dashboard/` (lihat skor, grafik perbandingan UMJ vs ITSM, rekap) |
| **Ketua Tim PLS** | `internal_bps` | `admin_potik` | `ALL` | Sesuai SK (mis. `pst = admin`) | Penuh di POTIK (kedua lokus, MoU, QC TTD, kelola user POTIK) + modul internal sesuai SK |
| **PJ Pojok Statistik** | `internal_bps` | `admin_potik` | `ALL` | Sesuai SK | Penuh operasional POTIK (checklist, kegiatan, PSV, QC, MoU, verifikasi tamu, user POTIK) |
| **Anggota Tim Statistik** | `internal_bps` | `anggota_potik` | `ALL` | Sesuai SK per modul *(contoh: Admin di PST, Anggota di Humas)* | Input/edit checklist & kegiatan POTIK, update PSV, verifikasi tamu; tanpa ubah MoU/QC/hapus |
| **Dosen Pembina** (UMJ / ITSM) | `eksternal_potik` | `dosen_mitra` | `UMJ` / `ITSM` | *Tidak ada* | Terkunci di Workspace POTIK & lokusnya saja; lihat skor/MoU/checklist & catat pembinaan |
| **Agen Statistik** | `eksternal_potik` | `agen_statistik` | `UMJ` / `ITSM` | *Tidak ada* | Terkunci di Workspace POTIK & lokusnya saja; input/edit kegiatan, bukti checklist, verifikasi tamu |
| **Anak Magang BPS** | `eksternal_potik` | `magang_potik` | `UMJ` / `ITSM` / `ALL` | *Tidak ada* | Terkunci di Workspace POTIK; lihat checklist & input draf kegiatan (tanpa Lengkap, MoU, QC, hapus) |

---

## 3. Alur Operasional Harian

1. **Layanan Mahasiswa di Kampus (`potik/index.php`):**
   - Mahasiswa/dosen membuka Beranda PELITA → klik **Portal Pojok Statistik** → isi **Form Buku Tamu / Konsultasi Mahasiswa** (memilih lokus `UMJ` atau `ITSM`, pilihan Agen Statistik bersifat opsional).
   - Data masuk dengan status `Menunggu Verifikasi` dan diverifikasi oleh **Agen Statistik**, **Anggota Tim**, atau **PJ POTIK** di Workspace POTIK.
2. **Pembaruan Checklist 33 Butir IPotik & Log Kegiatan (`potik/dashboard/`):**
   - **Anak Magang** menginput draf kegiatan (`Belum Entri` / `Belum QC`).
   - **Agen Statistik** / **Anggota Tim** melengkapi bukti dukung, tautan arsip, dan status PSV.
   - **PJ POTIK** / **Ketua Tim PLS** melakukan QC tanggal TTD laporan (`status_qc`) serta mengelola status MoU/PKS.
3. **Promosi Anak Magang menjadi Agen Statistik:**
   - Buka `admin/users/` (dapat diakses dari menu Workspace POTIK oleh `admin_potik` atau `super_admin`).
   - Klik tombol **Angkat Magang → Agen Statistik** pada akun peserta magang yang bersangkutan. Setelah dipromosikan, namanya otomatis muncul di daftar Agen Statistik pada halaman publik `potik/index.php` sesuai lokusnya.

---

## 4. Checklist Aktivasi Awal & Deploy ke Produksi

1. **Jalankan Migrasi Database:**
   ```powershell
   php scripts/migrate_rbac_potik.php
   ```
   *(Aman dijalankan berulang kali / idempotent pada MySQL maupun SQLite).*
2. **Verifikasi Suite Test:**
   ```powershell
   php tests/run.php
   ```
   *(Pastikan seluruh 330 asersi PASS).*
3. **Buat Akun Resmi di `admin/users/`:**
   - Login dengan akun `admin_pelita`.
   - Buat akun untuk Kepala Kantor, Ketua Tim PLS, PJ POTIK, Anggota Tim (atur role berbeda tiap modul sesuai SK), 1 Dosen UMJ (`UMJ`), 1 Dosen ITS Mandala (`ITSM`), Agen Statistik per lokus, dan Anak Magang.
   - Gunakan password awal yang kuat dan instruksikan masing-masing pengguna untuk menjaga kerahasiaan kredensial.
