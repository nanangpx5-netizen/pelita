# Technical Specification Document - PELITA v1.0

## 1. System Overview

PELITA (Pelayanan & Lihat Tamu) is a web-based Guest Book and Customer Satisfaction Survey application designed for BPS Kabupaten Jember. It replaces manual logbooks with a digital, real-time recording system.

## 2. Technology Stack

### Backend

- **Language**: PHP 8.1+ (Native, OOP Style)
- **Web Server**: Apache/Nginx (via Laragon/XAMPP)
- **Database**: MySQL 8.0 / MariaDB 10.6
- **Driver**: PDO (PHP Data Objects)

### Frontend

- **Structure**: HTML5, Semantic Markup
- **Styling**: Tailwind CSS v3.x (CDN)
- **Scripting**: Vanilla JavaScript (ES6+)
- **Assets**: FontAwesome 6, Google Fonts (Poppins)

## 3. Architecture (C4 Model - Container Level)

```mermaid
graph TB
    Person[Visitor/Admin]
    
    subgraph "PELITA System"
        LB[Load Balancer/Web Server]
        
        subgraph "Application Container"
            PublicApp[Public Module]
            AdminApp[Admin Module]
            Core[Core Classes]
        end
        
        DB[(MySQL Database)]
    end
    
    Person -->|HTTPS| LB
    LB -->|FastCGI| PublicApp
    LB -->|FastCGI| AdminApp
    
    PublicApp -->|Uses| Core
    AdminApp -->|Uses| Core
    
    Core -->|PDO| DB
```

## 4. Database Schema

- **buku_tamu**: Stores visitor data (id, nama, nohp, keperluan, timestamp).
- **kepuasan**: Stores survey feedback (id, rating, komentar).
- **admin**: Stores authentication details.
- **ref_***: Reference tables for normalization (pekerjaan, pendidikan, keperluan).
- **PST module** (lihat `docs/MODUL_PST.md`): **pegawai_pst** (pool pegawai & peran SK), **piket_jadwal** (jadwal harian P1/P2), **permohonan_layanan** (tiket multi-kanal, SLA, eskalasi tim teknis, SKM), **konsultasi_catatan** (bukti konsultasi + lampiran), **surat_permintaan_data** (tracking surat OPD & balasan). Sejak P2, `permohonan_layanan` dan `piket_jadwal` memiliki kolom verifikasi Ketua/Koordinator (`verifikasi_status`, `verifikasi_oleh`, `verifikasi_at`, `verifikasi_catatan`) dan rekap MPH bulanan diekspor via `classes/MphReporter.php`. Jadwal piket 2027 diimpor dari Matriks Piket PST 2027 Final melalui `scripts/import_jadwal_piket_2027.php` (260 hari kerja; pool aktif 34 pegawai — Koordinator dan Ketua Tim PST adalah supervisi non-pool sesuai SK 2027, disinkronkan melalui `scripts/update_roster_pst_2027.php`). Roster juga memuat sub-role Tim Inti pada kolom `spesialisasi_fungsional` (5 fungsi x Utama/Pendukung) dan tabel `hari_libur` untuk hari kerja tanpa penugasan piket; saran PIC otomatis di `PermohonanLayanan` memakai sub-role tersebut.
- **Humas module** (lihat `docs/MODUL_HUMAS.md`): **humas_faq** (bank jawaban baku), **humas_pengaduan** (log DM/email/PPID/SP4N-LAPOR! dengan SLA 2 jam kerja atau 1 hari kerja), dan **humas_kalender_konten** (kalender konten 20 slot/bulan). Hanya dapat diakses di area admin; pengaduan dapat diteruskan menjadi tiket PST kanal Humas-PPID.
- **PPID module** (lihat `docs/MODUL_PPID.md`): **ppid_permohonan** (tracker UU KIP dengan SLA registrasi 3 hari kerja, jawaban 10 hari kerja, perpanjangan 7 hari kerja) dan **kip_checklist** (75 item bukti dukung Halo KIP, dilengkapi bobot SAQ, prioritas audit, status Drive, dan status portal PPID untuk simulasi skor target 80,00). Data permohonan dan klasifikasi DIK hanya diakses di area admin. Ringkasan lintas unit PST/Humas/PPID tersedia melalui `MphReporter::getRingkasanLintasUnit()`.
- **PEKPPP module** (lihat `docs/MODUL_PEKPPP.md`): **pekppp_checklist** berisi 58 item bukti dukung pada 6 aspek penilaian, dengan skor kesiapan dan rekap per aspek.
- **POTIK module** (lihat `docs/MODUL_POTIK.md`): **potik_lokus** (UM Jember dan ITS Mandala), **potik_checklist** (33 butir IPotik x 2 lokus = 66 baris), dan **potik_kegiatan** (log layanan/edukasi/PSV/QC dengan validasi tanggal TTD). Kalkulator IPotik menghasilkan skor 0-4 per aspek dan total dengan zona Hijau/Kuning/Merah.

## 5. Configuration & Environment Variables

Configuration is handled in `config/app.php` and `config/database.php`.

### Database Config (`config/database.php`)

| Constant | Description | Default (Local) |
| :--- | :--- | :--- |
| `DB_HOST` | Database Host | `localhost` |
| `DB_PORT` | Port | `3306` |
| `DB_NAME` | Database Name | `pelita` |
| `DB_USER` | Username | `root` |
| `DB_PASS` | Password | `` (empty) |

### Application Config (`config/app.php`)

| Constant | Description |
| :--- | :--- |
| `BASE_URL` | Root URL of the application |
| `ITEMS_PER_PAGE` | Pagination limit (default: 20) |
| `MAX_UPLOAD_SIZE` | File upload limit (default: 5MB) |

## 6. Business Process Performance

- **Guest Book Submission**: < 50ms (Server Processing)
- **Queue Generation**: < 10ms
- **Stats Calculation**: < 20ms (for ~5000 records)

## 7. Security (OWASP Top 10 Compliance)

1. **Injection**: Protected via `PDO` Prepared Statements in `Database.php`.
2. **Broken Auth**: Session-based auth with password hashing (`bcrypt`) in `admin/login.php`.
3. **XSS**: Input sanitization via `htmlspecialchars` in `includes/functions.php`.
4. **CSRF**: Implemented via `csrf_token` verification in forms.

## 9. Verified Performance & Testing

### 9.1 Benchmark Results (Seed: 5000 records)

- **Avg Response Time**: 36.50ms
- **P95 Latency**: 49.04ms
- **Max Latency**: 55.63ms
- **Status**: ✅ PASSED (< 200ms SLA met)

### 9.2 Test Coverage

- **Unit Tests**: 330/330 Passed (`php tests/run.php`, 0 FAIL)
- **Modules Verified**: Auth, CSRF, Database, GuestBook, Satisfaction Survey, PST P0 (Pegawai/Piket/Permohonan/SLA), PST P1 (Konsultasi/Lampiran/Surat Permintaan Data), PST P2 (Verifikasi/MPH/CSV export), Humas P3 (FAQ/Pengaduan/Kalender), PPID P4 (Permohonan UU KIP/Checklist Halo KIP/Ringkasan Lintas Unit), PEKPPP P5 (58 Item/Simulasi SAQ), POTIK P6 (2 Lokus/IPotik/QC TTD), Sub-role Tim Inti & Saran PIC

## 10. Security Verification

- **SQL Injection**: Verified PDO Prepared Statements in `Database.php`.
- **XSS**: Verified input sanitization in `functions.php`.
- **CSRF**: Verified token generation and validation in `csrf.php`.
- **Auth**: Verified bcrypt password hashing for Admin.
