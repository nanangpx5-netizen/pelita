-- ============================================
-- Migration: Paket P6 - Modul POTIK (2 lokus & 33 butir IPotik)
--   potik_lokus    : UM Jember (UMJ) & ITS Mandala (ITSM) + status MoU
--   potik_checklist: 33 butir IPotik x 2 lokus = 66 baris
--   potik_kegiatan : log layanan/edukasi/PSV + QC tanggal TTD
-- Version: 1.0.0
-- Tanggal: 2026-12-23
-- Berlaku untuk: MySQL 8 (versi SQLite ada di sql/sqlite_schema.sql)
-- Jalankan: php scripts/migrate_pst.php
-- ============================================

CREATE TABLE IF NOT EXISTS `potik_lokus` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `kode_lokus` VARCHAR(10) NOT NULL,
    `nama_lokus` VARCHAR(100) NOT NULL,
    `status_mou` VARCHAR(20) NOT NULL DEFAULT 'Belum',
    `nomor_mou` VARCHAR(100) DEFAULT NULL,
    `berlaku_sampai` DATE DEFAULT NULL,
    `pic_nama` VARCHAR(150) DEFAULT NULL,
    `catatan` TEXT DEFAULT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_potik_lokus_kode` (`kode_lokus`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `potik_lokus` (`kode_lokus`, `nama_lokus`, `status_mou`, `catatan`) VALUES
('UMJ', 'UM Jember', 'Aktif', 'MoU/PKS lokus UM Jember dikelola PIC lokus.'),
('ITSM', 'ITS Mandala', 'Draft', 'Draf MoU/PKS ITS Mandala belum ditandatangani.');

CREATE TABLE IF NOT EXISTS `potik_checklist` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `lokus_kode` VARCHAR(10) NOT NULL,
    `no_butir` INT NOT NULL,
    `kode_butir` VARCHAR(10) DEFAULT NULL,
    `dimensi` VARCHAR(50) DEFAULT NULL,
    `aspek` VARCHAR(100) DEFAULT NULL,
    `butir_penilaian` TEXT NOT NULL,
    `bobot_aspek` DECIMAL(5,4) NOT NULL DEFAULT 0.0000,
    `kontribusi_maks` DECIMAL(6,4) NOT NULL DEFAULT 0.0000,
    `pic_jabatan` VARCHAR(150) DEFAULT NULL,
    `status_bukti` VARCHAR(15) NOT NULL DEFAULT 'Belum',
    `skor_rasio` DECIMAL(4,2) NOT NULL DEFAULT 0.00,
    `target_tanggal` VARCHAR(20) DEFAULT NULL,
    `lokasi_arsip` VARCHAR(20) DEFAULT NULL,
    `tautan_bukti` VARCHAR(255) DEFAULT NULL,
    `catatan` TEXT DEFAULT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_potik_lokus_butir` (`lokus_kode`, `no_butir`),
    KEY `idx_potik_checklist_dimensi` (`dimensi`),
    KEY `idx_potik_checklist_aspek` (`aspek`),
    KEY `idx_potik_checklist_status` (`status_bukti`),
    CONSTRAINT `fk_potik_checklist_lokus` FOREIGN KEY (`lokus_kode`) REFERENCES `potik_lokus` (`kode_lokus`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `potik_kegiatan` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `lokus_kode` VARCHAR(10) NOT NULL,
    `tanggal_kegiatan` DATE NOT NULL,
    `jenis_kegiatan` VARCHAR(30) NOT NULL,
    `judul_kegiatan` VARCHAR(200) NOT NULL,
    `jumlah_peserta` INT NOT NULL DEFAULT 0,
    `pic_nama` VARCHAR(150) DEFAULT NULL,
    `status_psv` VARCHAR(20) NOT NULL DEFAULT 'Belum Entri',
    `tanggal_ttd_laporan` DATE DEFAULT NULL,
    `status_qc` VARCHAR(20) NOT NULL DEFAULT 'Belum QC',
    `tautan_bukti` VARCHAR(255) DEFAULT NULL,
    `catatan` TEXT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_potik_kegiatan_lokus` (`lokus_kode`),
    KEY `idx_potik_kegiatan_tanggal` (`tanggal_kegiatan`),
    KEY `idx_potik_kegiatan_psv` (`status_psv`),
    KEY `idx_potik_kegiatan_qc` (`status_qc`),
    CONSTRAINT `fk_potik_kegiatan_lokus` FOREIGN KEY (`lokus_kode`) REFERENCES `potik_lokus` (`kode_lokus`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
