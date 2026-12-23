-- ============================================
-- Migration: Pengayaan P4 (Halo KIP) + Paket P5 (PEKPPP)
--   kip_checklist   : + bobot_poin, prioritas_audit, status_drive, status_portal_ppid
--   pekppp_checklist: 58 item bukti dukung PEKPPP (6 aspek)
-- Version: 1.0.0
-- Tanggal: 2026-12-23
-- Berlaku untuk: MySQL 8 (versi SQLite ada di sql/sqlite_schema.sql)
-- Jalankan: php scripts/migrate_pst.php
-- ============================================

-- Pengayaan P4: bobot SAQ & status bukti Halo KIP
ALTER TABLE `kip_checklist` ADD COLUMN `bobot_poin` DECIMAL(6,4) NOT NULL DEFAULT 0.0000;
ALTER TABLE `kip_checklist` ADD COLUMN `prioritas_audit` VARCHAR(5) NOT NULL DEFAULT 'OK';
ALTER TABLE `kip_checklist` ADD COLUMN `status_drive` VARCHAR(10) NOT NULL DEFAULT 'Kosong';
ALTER TABLE `kip_checklist` ADD COLUMN `status_portal_ppid` VARCHAR(20) NOT NULL DEFAULT 'Belum Tayang';

-- Paket P5: checklist bukti dukung PEKPPP
CREATE TABLE IF NOT EXISTS `pekppp_checklist` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `kode_item` VARCHAR(20) NOT NULL,
    `aspek` INT NOT NULL,
    `nama_aspek` VARCHAR(100) DEFAULT NULL,
    `nama_dokumen` TEXT NOT NULL,
    `format_dokumen` VARCHAR(50) DEFAULT NULL,
    `pic_utama` VARCHAR(150) DEFAULT NULL,
    `pic_backup` VARCHAR(150) DEFAULT NULL,
    `target_selesai` VARCHAR(50) DEFAULT NULL,
    `status_kelengkapan` VARCHAR(30) NOT NULL DEFAULT 'Belum Ada',
    `tautan_bukti` VARCHAR(255) DEFAULT NULL,
    `catatan_verifikator` TEXT DEFAULT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pekppp_kode_item` (`kode_item`),
    KEY `idx_pekppp_aspek` (`aspek`),
    KEY `idx_pekppp_status` (`status_kelengkapan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
