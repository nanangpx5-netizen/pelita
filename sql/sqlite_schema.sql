-- ============================================
-- PELITA Database Schema (SQLite Version)
-- Version: 1.1.0
-- ============================================

-- Table: admin
CREATE TABLE IF NOT EXISTS `admin` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `username` TEXT NOT NULL UNIQUE,
    `password` TEXT NOT NULL,
    `nama` TEXT NOT NULL,
    `email` TEXT DEFAULT NULL,
    `last_login` DATETIME DEFAULT NULL,
    `is_active` INTEGER DEFAULT 1,
    `tipe_akun` TEXT NOT NULL DEFAULT 'internal_bps',
    `lokus_kode` TEXT DEFAULT NULL,
    `instansi` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Default admin (password: Admin@Pelita2026)
INSERT OR IGNORE INTO `admin` (`username`, `password`, `nama`, `email`) VALUES
('admin_pelita', '$2y$10$28QtAbMOrGevUWjnytj7xerJoaWux8bAfIz4nkUziI7cZgsBIbZjm', 'Administrator PELITA', 'admin@bpsjember.go.id');

-- Table: buku_tamu
CREATE TABLE IF NOT EXISTS `buku_tamu` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `tahun` INTEGER NOT NULL,
    `bulan` TEXT NOT NULL,
    `hari` TEXT NOT NULL,
    `waktu` TEXT NOT NULL,
    `nama` TEXT NOT NULL,
    `email` TEXT NOT NULL,
    `alamat` TEXT NOT NULL,
    `nohp` TEXT NOT NULL,
    `umur` INTEGER NOT NULL,
    `asal` TEXT NOT NULL,
    `jenis_kelamin` TEXT CHECK(`jenis_kelamin` IN ('Laki-laki', 'Perempuan')) NOT NULL,
    `pendidikan` TEXT NOT NULL,
    `pekerjaan` TEXT NOT NULL,
    `keperluan` TEXT NOT NULL,
    `keperluan_lain` TEXT DEFAULT NULL,
    `nomor_antrian` TEXT NOT NULL,
    `synced_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS `idx_tanggal` ON `buku_tamu` (`tahun`, `bulan`, `hari`);
CREATE INDEX IF NOT EXISTS `idx_keperluan` ON `buku_tamu` (`keperluan`);
CREATE INDEX IF NOT EXISTS `idx_created` ON `buku_tamu` (`created_at`);

-- Table: kepuasan
CREATE TABLE IF NOT EXISTS `kepuasan` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `tahun` INTEGER NOT NULL,
    `bulan` TEXT NOT NULL,
    `hari` TEXT NOT NULL,
    `waktu` TEXT NOT NULL,
    `email` TEXT NOT NULL,
    `rating` TEXT CHECK(`rating` IN ('Sangat Puas', 'Puas', 'Kurang Puas')) NOT NULL,
    `komentar` TEXT DEFAULT NULL,
    `synced_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS `idx_tanggal_kepuasan` ON `kepuasan` (`tahun`, `bulan`, `hari`);

-- Table: ref_bulan
CREATE TABLE IF NOT EXISTS `ref_bulan` (
    `id` INTEGER PRIMARY KEY,
    `nama` TEXT NOT NULL
);

INSERT OR IGNORE INTO `ref_bulan` (`id`, `nama`) VALUES 
(1, 'Januari'), (2, 'Februari'), (3, 'Maret'), (4, 'April'),
(5, 'Mei'), (6, 'Juni'), (7, 'Juli'), (8, 'Agustus'),
(9, 'September'), (10, 'Oktober'), (11, 'November'), (12, 'Desember');

-- Table: ref_pendidikan
CREATE TABLE IF NOT EXISTS `ref_pendidikan` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `nama` TEXT NOT NULL,
    `urutan` INTEGER NOT NULL
);

INSERT OR IGNORE INTO `ref_pendidikan` (`nama`, `urutan`) VALUES 
('SD', 1), ('SMP', 2), ('SMA/SMK', 3), ('D1/D2/D3', 4), 
('D4/S1', 5), ('S2', 6), ('S3', 7);

-- Table: ref_pekerjaan
CREATE TABLE IF NOT EXISTS `ref_pekerjaan` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `nama` TEXT NOT NULL
);

INSERT OR IGNORE INTO `ref_pekerjaan` (`nama`) VALUES 
('Belum Bekerja'), ('Mahasiswa'), ('PNS'), ('TNI/Polri'), 
('Guru/Dosen'), ('Karyawan Swasta'), ('Karyawan BUMN'), 
('Wiraswasta'), ('Lainnya');

-- Table: ref_keperluan
CREATE TABLE IF NOT EXISTS `ref_keperluan` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `nama` TEXT NOT NULL,
    `is_active` INTEGER DEFAULT 1
);

INSERT OR IGNORE INTO `ref_keperluan` (`nama`) VALUES 
('Perpustakaan Tercetak'), ('Perpustakaan Digital'), 
('Penjualan Publikasi'), ('Konsultasi Statistik'), 
('Data Mikro'), ('Rekomendasi Kegiatan Statistik'), ('Lainnya');

-- ============================================
-- Table: ref_layanan (Antrian)
-- ============================================
CREATE TABLE IF NOT EXISTS `ref_layanan` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `kode` TEXT NOT NULL UNIQUE,
    `nama` TEXT NOT NULL,
    `deskripsi` TEXT DEFAULT NULL,
    `max_harian` INTEGER DEFAULT 100,
    `is_active` INTEGER DEFAULT 1,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO `ref_layanan` (`kode`, `nama`, `deskripsi`, `max_harian`) VALUES
('UMU', 'Pelayanan Umum', 'Pelayanan informasi dan konsultasi umum', 100),
('DMI', 'Data Mikro', 'Permintaan data mikro dan statistik daerah', 50),
('PUB', 'Penjualan Publikasi', 'Pembelian publikasi resmi BPS', 30),
('PRK', 'Perpustakaan', 'Akses perpustakaan dan referensi', 40),
('KNS', 'Konsultasi Statistik', 'Konsultasi metodologi dan analisis statistik', 20);

-- ============================================
-- Table: antrian
-- ============================================
CREATE TABLE IF NOT EXISTS `antrian` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `kode_layanan` TEXT NOT NULL,
    `nomor_urut` INTEGER NOT NULL,
    `tanggal` TEXT NOT NULL,
    `nomor_antrian` TEXT NOT NULL,
    `status` TEXT NOT NULL DEFAULT 'menunggu',
    `waktu_ambil` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `waktu_panggil` DATETIME DEFAULT NULL,
    `waktu_selesai` DATETIME DEFAULT NULL,
    `nama_pemohon` TEXT DEFAULT NULL,
    `nohp_pemohon` TEXT DEFAULT NULL,
    `catatan` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS `idx_antrian_tanggal` ON `antrian` (`tanggal`);
CREATE INDEX IF NOT EXISTS `idx_antrian_status` ON `antrian` (`status`);
CREATE INDEX IF NOT EXISTS `idx_antrian_layanan_tanggal` ON `antrian` (`kode_layanan`, `tanggal`);

-- ============================================
-- Table: github_updates
-- ============================================
CREATE TABLE IF NOT EXISTS `github_updates` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `fetch_type` TEXT NOT NULL,
    `sha` TEXT DEFAULT NULL,
    `message` TEXT DEFAULT NULL,
    `author_name` TEXT DEFAULT NULL,
    `author_email` TEXT DEFAULT NULL,
    `author_username` TEXT DEFAULT NULL,
    `date` TEXT DEFAULT NULL,
    `url` TEXT DEFAULT NULL,
    `tag_name` TEXT DEFAULT NULL,
    `name` TEXT DEFAULT NULL,
    `body_preview` TEXT DEFAULT NULL,
    `prerelease` INTEGER DEFAULT 0,
    `draft` INTEGER DEFAULT 0,
    `published_at` TEXT DEFAULT NULL,
    `number` INTEGER DEFAULT NULL,
    `title` TEXT DEFAULT NULL,
    `state` TEXT DEFAULT NULL,
    `labels` TEXT DEFAULT NULL,
    `created_at` TEXT DEFAULT NULL,
    `updated_at` TEXT DEFAULT NULL,
    `comments` INTEGER DEFAULT 0,
    `merged_at` TEXT DEFAULT NULL,
    `head_branch` TEXT DEFAULT NULL,
    `base_branch` TEXT DEFAULT NULL,
    `user` TEXT DEFAULT NULL,
    `fetched_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS `idx_github_fetch_type` ON `github_updates` (`fetch_type`);
CREATE INDEX IF NOT EXISTS `idx_github_fetched_at` ON `github_updates` (`fetched_at`);

-- ============================================
-- PST (Pelayanan Statistik Terpadu)
-- Padanan SQLite dari sql/2026-12-23_add_pst_piket_permohonan.sql
-- ============================================

-- Table: pegawai_pst
CREATE TABLE IF NOT EXISTS `pegawai_pst` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `nama` TEXT NOT NULL,
    `nip` TEXT DEFAULT NULL,
    `jabatan` TEXT DEFAULT NULL,
    `peran_sk` TEXT NOT NULL DEFAULT 'Anggota / Petugas Piket',
    `no_pool` INTEGER DEFAULT NULL,
    `status_aktif` INTEGER NOT NULL DEFAULT 1,
    `catatan` TEXT DEFAULT NULL,
    `spesialisasi_fungsional` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS `idx_pegawai_pst_no_pool` ON `pegawai_pst` (`no_pool`);
CREATE INDEX IF NOT EXISTS `idx_pegawai_pst_status` ON `pegawai_pst` (`status_aktif`);
CREATE INDEX IF NOT EXISTS `idx_pegawai_pst_nama` ON `pegawai_pst` (`nama`);

-- Table: piket_jadwal (P1 = Petugas Utama, P2 = Backup / Online)
CREATE TABLE IF NOT EXISTS `piket_jadwal` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `tanggal` TEXT NOT NULL UNIQUE,
    `p1_pegawai_id` INTEGER NOT NULL,
    `p2_pegawai_id` INTEGER DEFAULT NULL,
    `status` TEXT NOT NULL DEFAULT 'terjadwal',
    `catatan` TEXT DEFAULT NULL,
    `verifikasi_status` TEXT NOT NULL DEFAULT 'Belum',
    `verifikasi_oleh` TEXT DEFAULT NULL,
    `verifikasi_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`p1_pegawai_id`) REFERENCES `pegawai_pst`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (`p2_pegawai_id`) REFERENCES `pegawai_pst`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS `idx_piket_jadwal_p1` ON `piket_jadwal` (`p1_pegawai_id`);
CREATE INDEX IF NOT EXISTS `idx_piket_jadwal_p2` ON `piket_jadwal` (`p2_pegawai_id`);

-- Table: hari_libur (hari kerja tanpa penugasan PST, mis. 1 Januari 2027)
CREATE TABLE IF NOT EXISTS `hari_libur` (
    `tanggal` TEXT NOT NULL PRIMARY KEY,
    `keterangan` TEXT NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO `hari_libur` (`tanggal`, `keterangan`)
VALUES ('2027-01-01', 'Tahun Baru');

-- Table: permohonan_layanan (multi-kanal, SLA, eskalasi tim teknis, SKM)
CREATE TABLE IF NOT EXISTS `permohonan_layanan` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `kode_tiket` TEXT NOT NULL UNIQUE,
    `kanal` TEXT NOT NULL,
    `nomor_tiket_eksternal` TEXT DEFAULT NULL,
    `tanggal_masuk` DATETIME NOT NULL,
    `nama_pemohon` TEXT NOT NULL,
    `instansi` TEXT DEFAULT NULL,
    `kontak` TEXT DEFAULT NULL,
    `jenis_layanan` TEXT NOT NULL,
    `ringkasan_kebutuhan` TEXT NOT NULL,
    `tim_teknis` TEXT DEFAULT NULL,
    `pic_pegawai_id` INTEGER DEFAULT NULL,
    `batas_sla` DATETIME DEFAULT NULL,
    `status` TEXT NOT NULL DEFAULT 'Belum',
    `tanggal_selesai` DATETIME DEFAULT NULL,
    `status_skm` TEXT NOT NULL DEFAULT 'Belum',
    `bukti_tautan` TEXT DEFAULT NULL,
    `catatan_penyelesaian` TEXT DEFAULT NULL,
    `created_by` TEXT DEFAULT NULL,
    `verifikasi_status` TEXT NOT NULL DEFAULT 'Belum',
    `verifikasi_oleh` TEXT DEFAULT NULL,
    `verifikasi_at` DATETIME DEFAULT NULL,
    `verifikasi_catatan` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`pic_pegawai_id`) REFERENCES `pegawai_pst`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS `idx_permohonan_tanggal` ON `permohonan_layanan` (`tanggal_masuk`);
CREATE INDEX IF NOT EXISTS `idx_permohonan_kanal` ON `permohonan_layanan` (`kanal`);
CREATE INDEX IF NOT EXISTS `idx_permohonan_status` ON `permohonan_layanan` (`status`);
CREATE INDEX IF NOT EXISTS `idx_permohonan_tim` ON `permohonan_layanan` (`tim_teknis`);
CREATE INDEX IF NOT EXISTS `idx_permohonan_pic` ON `permohonan_layanan` (`pic_pegawai_id`);
CREATE INDEX IF NOT EXISTS `idx_permohonan_sla` ON `permohonan_layanan` (`batas_sla`);

-- ============================================
-- PST Paket P1 - Catatan Konsultasi & Surat Permintaan Data
-- Padanan SQLite dari sql/2026-12-23_add_pst_p1_konsultasi_surat.sql
-- ============================================

-- Table: konsultasi_catatan
CREATE TABLE IF NOT EXISTS `konsultasi_catatan` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `permohonan_id` INTEGER DEFAULT NULL,
    `kode_catatan` TEXT NOT NULL UNIQUE,
    `tanggal_konsultasi` TEXT NOT NULL,
    `waktu_konsultasi` TEXT DEFAULT NULL,
    `kanal` TEXT NOT NULL,
    `nama_konsumen` TEXT NOT NULL,
    `instansi` TEXT DEFAULT NULL,
    `kontak` TEXT DEFAULT NULL,
    `topik_diskusi` TEXT DEFAULT NULL,
    `uraian_layanan` TEXT NOT NULL,
    `tindak_lanjut` TEXT DEFAULT NULL,
    `tujuan_pelayanan` TEXT DEFAULT NULL,
    `petugas_id` INTEGER DEFAULT NULL,
    `nama_petugas` TEXT DEFAULT NULL,
    `lampiran_path` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`permohonan_id`) REFERENCES `permohonan_layanan`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (`petugas_id`) REFERENCES `pegawai_pst`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS `idx_konsultasi_permohonan` ON `konsultasi_catatan` (`permohonan_id`);
CREATE INDEX IF NOT EXISTS `idx_konsultasi_tanggal` ON `konsultasi_catatan` (`tanggal_konsultasi`);
CREATE INDEX IF NOT EXISTS `idx_konsultasi_kanal` ON `konsultasi_catatan` (`kanal`);
CREATE INDEX IF NOT EXISTS `idx_konsultasi_petugas` ON `konsultasi_catatan` (`petugas_id`);

-- Table: surat_permintaan_data
CREATE TABLE IF NOT EXISTS `surat_permintaan_data` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `permohonan_id` INTEGER DEFAULT NULL,
    `nomor_surat_masuk` TEXT NOT NULL,
    `tanggal_surat` TEXT DEFAULT NULL,
    `tanggal_diterima` TEXT DEFAULT NULL,
    `instansi_pengirim` TEXT NOT NULL,
    `perihal` TEXT DEFAULT NULL,
    `daftar_indikator` TEXT DEFAULT NULL,
    `tim_teknis` TEXT DEFAULT NULL,
    `pic_pegawai_id` INTEGER DEFAULT NULL,
    `batas_sla` TEXT DEFAULT NULL,
    `status` TEXT NOT NULL DEFAULT 'Masuk',
    `nomor_surat_balasan` TEXT DEFAULT NULL,
    `tanggal_balasan` TEXT DEFAULT NULL,
    `arsip_masuk_path` TEXT DEFAULT NULL,
    `arsip_balasan_path` TEXT DEFAULT NULL,
    `catatan` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`permohonan_id`) REFERENCES `permohonan_layanan`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (`pic_pegawai_id`) REFERENCES `pegawai_pst`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS `idx_surat_permohonan` ON `surat_permintaan_data` (`permohonan_id`);
CREATE INDEX IF NOT EXISTS `idx_surat_status` ON `surat_permintaan_data` (`status`);
CREATE INDEX IF NOT EXISTS `idx_surat_tim` ON `surat_permintaan_data` (`tim_teknis`);
CREATE INDEX IF NOT EXISTS `idx_surat_pic` ON `surat_permintaan_data` (`pic_pegawai_id`);
CREATE INDEX IF NOT EXISTS `idx_surat_sla` ON `surat_permintaan_data` (`batas_sla`);
CREATE INDEX IF NOT EXISTS `idx_surat_diterima` ON `surat_permintaan_data` (`tanggal_diterima`);

-- ============================================
-- Modul Humas P3
-- Padanan SQLite dari sql/2026-12-23_add_humas_p3.sql
-- ============================================

-- Table: humas_faq (bank jawaban baku)
CREATE TABLE IF NOT EXISTS `humas_faq` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `kode_faq` TEXT NOT NULL UNIQUE,
    `kategori` TEXT NOT NULL,
    `kata_kunci` TEXT DEFAULT NULL,
    `tautan_pendukung` TEXT DEFAULT NULL,
    `draf_jawaban` TEXT NOT NULL,
    `disetujui_oleh` TEXT DEFAULT NULL,
    `catatan_tambahan` TEXT DEFAULT NULL,
    `status` TEXT NOT NULL DEFAULT 'Aktif',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS `idx_humas_faq_kategori` ON `humas_faq` (`kategori`);
CREATE INDEX IF NOT EXISTS `idx_humas_faq_status` ON `humas_faq` (`status`);

-- Table: humas_pengaduan (log pengaduan, DM, email, PPID, SP4N-LAPOR!)
CREATE TABLE IF NOT EXISTS `humas_pengaduan` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `kode_tiket` TEXT NOT NULL UNIQUE,
    `waktu_masuk` DATETIME NOT NULL,
    `kanal_masuk` TEXT NOT NULL,
    `nama_akun_pengirim` TEXT NOT NULL,
    `ringkasan_pesan` TEXT NOT NULL,
    `kategori` TEXT NOT NULL,
    `diteruskan_ke` TEXT DEFAULT NULL,
    `pic_pegawai_id` INTEGER DEFAULT NULL,
    `jawaban_final` TEXT DEFAULT NULL,
    `batas_sla_jam` INTEGER NOT NULL DEFAULT 2,
    `batas_sla_at` DATETIME DEFAULT NULL,
    `status` TEXT NOT NULL DEFAULT 'Menunggu',
    `waktu_selesai` DATETIME DEFAULT NULL,
    `tautan_bukti` TEXT DEFAULT NULL,
    `permohonan_id` INTEGER DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`pic_pegawai_id`) REFERENCES `pegawai_pst`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (`permohonan_id`) REFERENCES `permohonan_layanan`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS `idx_humas_pengaduan_waktu` ON `humas_pengaduan` (`waktu_masuk`);
CREATE INDEX IF NOT EXISTS `idx_humas_pengaduan_kanal` ON `humas_pengaduan` (`kanal_masuk`);
CREATE INDEX IF NOT EXISTS `idx_humas_pengaduan_status` ON `humas_pengaduan` (`status`);
CREATE INDEX IF NOT EXISTS `idx_humas_pengaduan_pic` ON `humas_pengaduan` (`pic_pegawai_id`);
CREATE INDEX IF NOT EXISTS `idx_humas_pengaduan_sla` ON `humas_pengaduan` (`batas_sla_at`);
CREATE INDEX IF NOT EXISTS `idx_humas_pengaduan_permohonan` ON `humas_pengaduan` (`permohonan_id`);

-- Table: humas_kalender_konten (kalender konten bulanan)
CREATE TABLE IF NOT EXISTS `humas_kalender_konten` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `tanggal_rencana` TEXT NOT NULL,
    `judul_konten` TEXT NOT NULL,
    `sumber_tim_teknis` TEXT NOT NULL,
    `format_konten` TEXT NOT NULL,
    `kanal_publikasi` TEXT NOT NULL,
    `pic_pegawai_id` INTEGER DEFAULT NULL,
    `pic_backup_id` INTEGER DEFAULT NULL,
    `status` TEXT NOT NULL DEFAULT 'Terjadwal',
    `tautan_tayang` TEXT DEFAULT NULL,
    `catatan` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`pic_pegawai_id`) REFERENCES `pegawai_pst`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (`pic_backup_id`) REFERENCES `pegawai_pst`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS `idx_humas_kalender_tanggal` ON `humas_kalender_konten` (`tanggal_rencana`);
CREATE INDEX IF NOT EXISTS `idx_humas_kalender_kanal` ON `humas_kalender_konten` (`kanal_publikasi`);
CREATE INDEX IF NOT EXISTS `idx_humas_kalender_status` ON `humas_kalender_konten` (`status`);
CREATE INDEX IF NOT EXISTS `idx_humas_kalender_pic` ON `humas_kalender_konten` (`pic_pegawai_id`);

-- Seed FAQ baku (idempotent melalui UNIQUE kode_faq)
INSERT OR IGNORE INTO `humas_faq`
    (`kode_faq`, `kategori`, `kata_kunci`, `tautan_pendukung`, `draf_jawaban`, `disetujui_oleh`, `catatan_tambahan`, `status`)
VALUES
('FAQ-01', 'Permintaan Data/PST', 'data, permintaan data, pst, silastik, halo pst',
 'https://pst.bps.go.id/',
 'Silakan sampaikan permintaan data melalui salah satu kanal resmi PST BPS Kabupaten Jember: (1) datang langsung ke meja PST, Jl. Cendrawasih No. 20, Jember; (2) HaloPST di halopst.web.bps.go.id; (3) email bps3509@bps.go.id; atau (4) surat resmi dari instansi. Cantumkan nama, instansi, kontak, data yang diminta, periode, dan tujuan penggunaan. Permintaan akan dicatat sebagai tiket PST dan ditindaklanjuti sesuai SLA.',
 'Ketua Tim PST', 'Sesuaikan dengan ketersediaan data dan kebijakan PST.', 'Aktif'),
('FAQ-02', 'Email / Korespondensi', 'surat, email, korespondensi, opd, nomor surat',
 'https://jemberkab.bps.go.id',
 'Untuk korespondensi resmi, alamatkan surat kepada Kepala BPS Kabupaten Jember, Jl. Cendrawasih No. 20, Patrang, Jember 68121, atau email bps3509@bps.go.id dengan subjek yang jelas. Lampirkan nomor surat, perihal, daftar data yang diminta, dan kontak yang dapat dihubungi. Surat akan dicatat pada modul Surat Permintaan Data dan ditindaklanjuti tim teknis terkait.',
 'Ketua Tim PST', NULL, 'Aktif'),
('FAQ-03', 'PPID / SP4N-LAPOR!', 'ppid, sp4n, lapor, informasi publik, pengaduan',
 'https://www.lapor.go.id/',
 'Permohonan informasi publik dapat diajukan melalui PPID BPS Kabupaten Jember atau portal PPID BPS. Pengaduan layanan dapat dikirim melalui SP4N-LAPOR! di lapor.go.id. Sertakan identitas, kontak, uraian kebutuhan atau kronologi, serta bukti pendukung. Setiap permintaan dicatat pada log Humas dan diteruskan kepada unit yang berwenang.',
 'Ketua Tim PST', 'Pastikan data pribadi pemohon disamarkan pada bukti publik.', 'Aktif');

-- ============================================
-- Modul PPID & Halo KIP (P4)
-- Padanan SQLite dari sql/2026-12-23_add_ppid_p4.sql
-- ============================================

-- Table: ppid_permohonan (UU 14/2008 & Perki 1/2021)
CREATE TABLE IF NOT EXISTS `ppid_permohonan` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `kode_tiket` TEXT NOT NULL UNIQUE,
    `tanggal_masuk` TEXT NOT NULL,
    `kanal` TEXT NOT NULL,
    `nama_pemohon` TEXT NOT NULL,
    `identitas_pemohon` TEXT DEFAULT NULL,
    `rincian_informasi` TEXT NOT NULL,
    `klasifikasi` TEXT NOT NULL DEFAULT 'Belum Ditentukan',
    `unsur_pelaksana` TEXT NOT NULL DEFAULT 'PPID',
    `pic_pegawai_id` INTEGER DEFAULT NULL,
    `batas_registrasi` TEXT DEFAULT NULL,
    `batas_jawaban` TEXT DEFAULT NULL,
    `perpanjangan_hari` INTEGER NOT NULL DEFAULT 0,
    `batas_akhir` TEXT DEFAULT NULL,
    `alasan_perpanjangan` TEXT DEFAULT NULL,
    `status` TEXT NOT NULL DEFAULT 'Diterima',
    `tanggal_selesai` TEXT DEFAULT NULL,
    `tautan_jawaban` TEXT DEFAULT NULL,
    `catatan_keberatan` TEXT DEFAULT NULL,
    `humas_pengaduan_id` INTEGER DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`pic_pegawai_id`) REFERENCES `pegawai_pst`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (`humas_pengaduan_id`) REFERENCES `humas_pengaduan`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS `idx_ppid_tanggal` ON `ppid_permohonan` (`tanggal_masuk`);
CREATE INDEX IF NOT EXISTS `idx_ppid_status` ON `ppid_permohonan` (`status`);
CREATE INDEX IF NOT EXISTS `idx_ppid_klasifikasi` ON `ppid_permohonan` (`klasifikasi`);
CREATE INDEX IF NOT EXISTS `idx_ppid_unsur` ON `ppid_permohonan` (`unsur_pelaksana`);
CREATE INDEX IF NOT EXISTS `idx_ppid_pic` ON `ppid_permohonan` (`pic_pegawai_id`);
CREATE INDEX IF NOT EXISTS `idx_ppid_batas_akhir` ON `ppid_permohonan` (`batas_akhir`);
CREATE INDEX IF NOT EXISTS `idx_ppid_humas` ON `ppid_permohonan` (`humas_pengaduan_id`);

-- Table: kip_checklist (75 item bukti dukung Halo KIP)
CREATE TABLE IF NOT EXISTS `kip_checklist` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `no_item` INTEGER NOT NULL UNIQUE,
    `item_bukti_dukung` TEXT NOT NULL,
    `kategori_saq` TEXT DEFAULT NULL,
    `pic_nama` TEXT DEFAULT NULL,
    `pic_pegawai_id` INTEGER DEFAULT NULL,
    `target_waktu` TEXT DEFAULT NULL,
    `baseline_2026` TEXT NOT NULL DEFAULT 'Kosong',
    `status_2027` TEXT NOT NULL DEFAULT 'Kosong',
    `tautan_bukti` TEXT DEFAULT NULL,
    `catatan_tindak_lanjut` TEXT DEFAULT NULL,
    `bobot_poin` DECIMAL(6,4) NOT NULL DEFAULT 0.0000,
    `prioritas_audit` TEXT NOT NULL DEFAULT 'OK',
    `status_drive` TEXT NOT NULL DEFAULT 'Kosong',
    `status_portal_ppid` TEXT NOT NULL DEFAULT 'Belum Tayang',
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`pic_pegawai_id`) REFERENCES `pegawai_pst`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS `idx_kip_status` ON `kip_checklist` (`status_2027`);
CREATE INDEX IF NOT EXISTS `idx_kip_kategori` ON `kip_checklist` (`kategori_saq`);
CREATE INDEX IF NOT EXISTS `idx_kip_baseline` ON `kip_checklist` (`baseline_2026`);
CREATE INDEX IF NOT EXISTS `idx_kip_pic` ON `kip_checklist` (`pic_pegawai_id`);

-- ============================================
-- Paket P5 - PEKPPP (58 item, 6 aspek)
-- Padanan SQLite dari sql/2026-12-23_add_pekppp_p5.sql
-- ============================================

CREATE TABLE IF NOT EXISTS `pekppp_checklist` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `kode_item` TEXT NOT NULL UNIQUE,
    `aspek` INTEGER NOT NULL,
    `nama_aspek` TEXT DEFAULT NULL,
    `nama_dokumen` TEXT NOT NULL,
    `format_dokumen` TEXT DEFAULT NULL,
    `pic_utama` TEXT DEFAULT NULL,
    `pic_backup` TEXT DEFAULT NULL,
    `target_selesai` TEXT DEFAULT NULL,
    `status_kelengkapan` TEXT NOT NULL DEFAULT 'Belum Ada',
    `tautan_bukti` TEXT DEFAULT NULL,
    `catatan_verifikator` TEXT DEFAULT NULL,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS `idx_pekppp_aspek` ON `pekppp_checklist` (`aspek`);
CREATE INDEX IF NOT EXISTS `idx_pekppp_status` ON `pekppp_checklist` (`status_kelengkapan`);

-- ============================================
-- Paket P6 - POTIK (2 lokus, 33 butir IPotik)
-- Padanan SQLite dari sql/2026-12-23_add_potik_p6.sql
-- ============================================

CREATE TABLE IF NOT EXISTS `potik_lokus` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `kode_lokus` TEXT NOT NULL UNIQUE,
    `nama_lokus` TEXT NOT NULL,
    `status_mou` TEXT NOT NULL DEFAULT 'Belum',
    `nomor_mou` TEXT DEFAULT NULL,
    `berlaku_sampai` TEXT DEFAULT NULL,
    `pic_nama` TEXT DEFAULT NULL,
    `catatan` TEXT DEFAULT NULL,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO `potik_lokus` (`kode_lokus`, `nama_lokus`, `status_mou`, `catatan`) VALUES
('UMJ', 'UM Jember', 'Aktif', 'MoU/PKS lokus UM Jember dikelola PIC lokus.'),
('ITSM', 'ITS Mandala', 'Draft', 'Draf MoU/PKS ITS Mandala belum ditandatangani.');

CREATE TABLE IF NOT EXISTS `potik_checklist` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `lokus_kode` TEXT NOT NULL,
    `no_butir` INTEGER NOT NULL,
    `kode_butir` TEXT DEFAULT NULL,
    `dimensi` TEXT DEFAULT NULL,
    `aspek` TEXT DEFAULT NULL,
    `butir_penilaian` TEXT NOT NULL,
    `bobot_aspek` DECIMAL(5,4) NOT NULL DEFAULT 0.0000,
    `kontribusi_maks` DECIMAL(6,4) NOT NULL DEFAULT 0.0000,
    `pic_jabatan` TEXT DEFAULT NULL,
    `status_bukti` TEXT NOT NULL DEFAULT 'Belum',
    `skor_rasio` DECIMAL(4,2) NOT NULL DEFAULT 0.00,
    `target_tanggal` TEXT DEFAULT NULL,
    `lokasi_arsip` TEXT DEFAULT NULL,
    `tautan_bukti` TEXT DEFAULT NULL,
    `catatan` TEXT DEFAULT NULL,
    `updated_by` INTEGER DEFAULT NULL,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (`lokus_kode`, `no_butir`),
    FOREIGN KEY (`lokus_kode`) REFERENCES `potik_lokus`(`kode_lokus`) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS `idx_potik_checklist_dimensi` ON `potik_checklist` (`dimensi`);
CREATE INDEX IF NOT EXISTS `idx_potik_checklist_aspek` ON `potik_checklist` (`aspek`);
CREATE INDEX IF NOT EXISTS `idx_potik_checklist_status` ON `potik_checklist` (`status_bukti`);

CREATE TABLE IF NOT EXISTS `potik_kegiatan` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `lokus_kode` TEXT NOT NULL,
    `tanggal_kegiatan` TEXT NOT NULL,
    `jenis_kegiatan` TEXT NOT NULL,
    `judul_kegiatan` TEXT NOT NULL,
    `jumlah_peserta` INTEGER NOT NULL DEFAULT 0,
    `pic_nama` TEXT DEFAULT NULL,
    `status_psv` TEXT NOT NULL DEFAULT 'Belum Entri',
    `tanggal_ttd_laporan` TEXT DEFAULT NULL,
    `status_qc` TEXT NOT NULL DEFAULT 'Belum QC',
    `tautan_bukti` TEXT DEFAULT NULL,
    `catatan` TEXT DEFAULT NULL,
    `created_by` INTEGER DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`lokus_kode`) REFERENCES `potik_lokus`(`kode_lokus`) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS `idx_potik_kegiatan_lokus` ON `potik_kegiatan` (`lokus_kode`);
CREATE INDEX IF NOT EXISTS `idx_potik_kegiatan_tanggal` ON `potik_kegiatan` (`tanggal_kegiatan`);
CREATE INDEX IF NOT EXISTS `idx_potik_kegiatan_psv` ON `potik_kegiatan` (`status_psv`);
CREATE INDEX IF NOT EXISTS `idx_potik_kegiatan_qc` ON `potik_kegiatan` (`status_qc`);

-- ============================================
-- RBAC Per-Module & Portal POTIK (P0)
-- Padanan SQLite dari sql/2026-12-24_add_rbac_potik_portal.sql
-- ============================================

CREATE TABLE IF NOT EXISTS `user_module_roles` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `user_id` INTEGER NOT NULL,
    `module_code` TEXT NOT NULL,
    `module_role` TEXT NOT NULL,
    `lokus_kode` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (`user_id`, `module_code`),
    FOREIGN KEY (`user_id`) REFERENCES `admin`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS `idx_user_module_roles_user` ON `user_module_roles` (`user_id`);
CREATE INDEX IF NOT EXISTS `idx_user_module_roles_module` ON `user_module_roles` (`module_code`);

CREATE TABLE IF NOT EXISTS `potik_kunjungan` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `lokus_kode` TEXT NOT NULL,
    `tanggal_kunjungan` TEXT NOT NULL,
    `nama_pengunjung` TEXT NOT NULL,
    `status_pengunjung` TEXT NOT NULL,
    `prodi_instansi` TEXT DEFAULT NULL,
    `no_hp` TEXT DEFAULT NULL,
    `jenis_layanan` TEXT NOT NULL,
    `topik` TEXT NOT NULL,
    `agen_user_id` INTEGER DEFAULT NULL,
    `status_verifikasi` TEXT NOT NULL DEFAULT 'Menunggu Verifikasi',
    `verified_by` INTEGER DEFAULT NULL,
    `catatan` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`agen_user_id`) REFERENCES `admin`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (`verified_by`) REFERENCES `admin`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS `idx_potik_kunjungan_lokus` ON `potik_kunjungan` (`lokus_kode`);
CREATE INDEX IF NOT EXISTS `idx_potik_kunjungan_tanggal` ON `potik_kunjungan` (`tanggal_kunjungan`);
CREATE INDEX IF NOT EXISTS `idx_potik_kunjungan_status` ON `potik_kunjungan` (`status_verifikasi`);
CREATE INDEX IF NOT EXISTS `idx_potik_kunjungan_agen` ON `potik_kunjungan` (`agen_user_id`);

-- Seed super admin (idempotent)
INSERT OR IGNORE INTO `user_module_roles` (`user_id`, `module_code`, `module_role`, `lokus_kode`) SELECT `id`, 'pst', 'admin', NULL FROM `admin` WHERE `username` = 'admin_pelita';
INSERT OR IGNORE INTO `user_module_roles` (`user_id`, `module_code`, `module_role`, `lokus_kode`) SELECT `id`, 'humas', 'admin', NULL FROM `admin` WHERE `username` = 'admin_pelita';
INSERT OR IGNORE INTO `user_module_roles` (`user_id`, `module_code`, `module_role`, `lokus_kode`) SELECT `id`, 'ppid', 'admin', NULL FROM `admin` WHERE `username` = 'admin_pelita';
INSERT OR IGNORE INTO `user_module_roles` (`user_id`, `module_code`, `module_role`, `lokus_kode`) SELECT `id`, 'pekppp', 'admin', NULL FROM `admin` WHERE `username` = 'admin_pelita';
INSERT OR IGNORE INTO `user_module_roles` (`user_id`, `module_code`, `module_role`, `lokus_kode`) SELECT `id`, 'mph', 'admin', NULL FROM `admin` WHERE `username` = 'admin_pelita';
INSERT OR IGNORE INTO `user_module_roles` (`user_id`, `module_code`, `module_role`, `lokus_kode`) SELECT `id`, 'sync', 'admin', NULL FROM `admin` WHERE `username` = 'admin_pelita';
INSERT OR IGNORE INTO `user_module_roles` (`user_id`, `module_code`, `module_role`, `lokus_kode`) SELECT `id`, 'users', 'admin', NULL FROM `admin` WHERE `username` = 'admin_pelita';
INSERT OR IGNORE INTO `user_module_roles` (`user_id`, `module_code`, `module_role`, `lokus_kode`) SELECT `id`, 'potik', 'admin_potik', NULL FROM `admin` WHERE `username` = 'admin_pelita';
