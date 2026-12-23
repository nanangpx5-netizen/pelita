-- ============================================
-- Migration: Modul Humas P3
--   humas_faq              : bank jawaban baku (wadah jawaban A)
--   humas_pengaduan        : log pengaduan/DM/email/PPID + antrean jawaban (B)
--   humas_kalender_konten  : kalender konten bulanan (20 slot/siklus)
-- Version: 1.0.0
-- Tanggal: 2026-12-23
-- Berlaku untuk: MySQL 8 (versi SQLite ada di sql/sqlite_schema.sql)
-- Jalankan: php scripts/migrate_pst.php
-- ============================================

CREATE TABLE IF NOT EXISTS `humas_faq` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `kode_faq` VARCHAR(20) NOT NULL,
    `kategori` VARCHAR(50) NOT NULL,
    `kata_kunci` VARCHAR(255) DEFAULT NULL,
    `tautan_pendukung` VARCHAR(255) DEFAULT NULL,
    `draf_jawaban` TEXT NOT NULL,
    `disetujui_oleh` VARCHAR(150) DEFAULT NULL,
    `catatan_tambahan` TEXT DEFAULT NULL,
    `status` VARCHAR(15) NOT NULL DEFAULT 'Aktif',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_humas_faq_kode` (`kode_faq`),
    KEY `idx_humas_faq_kategori` (`kategori`),
    KEY `idx_humas_faq_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `humas_pengaduan` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `kode_tiket` VARCHAR(30) NOT NULL,
    `waktu_masuk` DATETIME NOT NULL,
    `kanal_masuk` VARCHAR(30) NOT NULL,
    `nama_akun_pengirim` VARCHAR(150) NOT NULL,
    `ringkasan_pesan` TEXT NOT NULL,
    `kategori` VARCHAR(30) NOT NULL,
    `diteruskan_ke` VARCHAR(50) DEFAULT NULL,
    `pic_pegawai_id` INT DEFAULT NULL,
    `jawaban_final` TEXT DEFAULT NULL,
    `batas_sla_jam` INT NOT NULL DEFAULT 2,
    `batas_sla_at` DATETIME DEFAULT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'Menunggu',
    `waktu_selesai` DATETIME DEFAULT NULL,
    `tautan_bukti` VARCHAR(255) DEFAULT NULL,
    `permohonan_id` INT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_humas_pengaduan_kode` (`kode_tiket`),
    KEY `idx_humas_pengaduan_waktu` (`waktu_masuk`),
    KEY `idx_humas_pengaduan_kanal` (`kanal_masuk`),
    KEY `idx_humas_pengaduan_status` (`status`),
    KEY `idx_humas_pengaduan_pic` (`pic_pegawai_id`),
    KEY `idx_humas_pengaduan_sla` (`batas_sla_at`),
    KEY `idx_humas_pengaduan_permohonan` (`permohonan_id`),
    CONSTRAINT `fk_humas_pengaduan_pic` FOREIGN KEY (`pic_pegawai_id`) REFERENCES `pegawai_pst` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_humas_pengaduan_permohonan` FOREIGN KEY (`permohonan_id`) REFERENCES `permohonan_layanan` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `humas_kalender_konten` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `tanggal_rencana` DATE NOT NULL,
    `judul_konten` VARCHAR(200) NOT NULL,
    `sumber_tim_teknis` VARCHAR(20) NOT NULL,
    `format_konten` VARCHAR(40) NOT NULL,
    `kanal_publikasi` VARCHAR(20) NOT NULL,
    `pic_pegawai_id` INT DEFAULT NULL,
    `pic_backup_id` INT DEFAULT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'Terjadwal',
    `tautan_tayang` VARCHAR(255) DEFAULT NULL,
    `catatan` TEXT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_humas_kalender_tanggal` (`tanggal_rencana`),
    KEY `idx_humas_kalender_kanal` (`kanal_publikasi`),
    KEY `idx_humas_kalender_status` (`status`),
    KEY `idx_humas_kalender_pic` (`pic_pegawai_id`),
    CONSTRAINT `fk_humas_kalender_pic` FOREIGN KEY (`pic_pegawai_id`) REFERENCES `pegawai_pst` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_humas_kalender_backup` FOREIGN KEY (`pic_backup_id`) REFERENCES `pegawai_pst` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed FAQ baku (idempotent melalui UNIQUE kode_faq)
INSERT IGNORE INTO `humas_faq`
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
