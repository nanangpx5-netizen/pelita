-- ============================================
-- Migration: RBAC Per-Module & Portal POTIK (P0)
--   admin             : + tipe_akun, lokus_kode, instansi
--   user_module_roles : peran per modul (pst/humas/ppid/pekppp/potik/mph/sync/users)
--   potik_kunjungan   : buku tamu/konsultasi mahasiswa POTIK
--   potik_kegiatan    : + created_by
--   potik_checklist   : + updated_by
-- Version: 1.0.0
-- Tanggal: 2026-12-24
-- Berlaku untuk: MySQL 8 (padanan SQLite di sql/sqlite_schema.sql)
-- Jalankan: php scripts/migrate_rbac_potik.php
-- ============================================

ALTER TABLE `admin` ADD COLUMN `tipe_akun` VARCHAR(30) NOT NULL DEFAULT 'internal_bps';
ALTER TABLE `admin` ADD COLUMN `lokus_kode` VARCHAR(10) DEFAULT NULL;
ALTER TABLE `admin` ADD COLUMN `instansi` VARCHAR(100) DEFAULT NULL;

CREATE TABLE IF NOT EXISTS `user_module_roles` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `module_code` VARCHAR(30) NOT NULL,
    `module_role` VARCHAR(30) NOT NULL,
    `lokus_kode` VARCHAR(10) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_module` (`user_id`, `module_code`),
    KEY `idx_user_module_roles_user` (`user_id`),
    KEY `idx_user_module_roles_module` (`module_code`),
    CONSTRAINT `fk_user_module_roles_user` FOREIGN KEY (`user_id`) REFERENCES `admin` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed super admin (idempotent)
INSERT INTO `user_module_roles` (`user_id`, `module_code`, `module_role`, `lokus_kode`) SELECT `id`, 'pst', 'admin', NULL FROM `admin` WHERE `username` = 'admin_pelita' ON DUPLICATE KEY UPDATE `module_role` = VALUES(`module_role`);
INSERT INTO `user_module_roles` (`user_id`, `module_code`, `module_role`, `lokus_kode`) SELECT `id`, 'humas', 'admin', NULL FROM `admin` WHERE `username` = 'admin_pelita' ON DUPLICATE KEY UPDATE `module_role` = VALUES(`module_role`);
INSERT INTO `user_module_roles` (`user_id`, `module_code`, `module_role`, `lokus_kode`) SELECT `id`, 'ppid', 'admin', NULL FROM `admin` WHERE `username` = 'admin_pelita' ON DUPLICATE KEY UPDATE `module_role` = VALUES(`module_role`);
INSERT INTO `user_module_roles` (`user_id`, `module_code`, `module_role`, `lokus_kode`) SELECT `id`, 'pekppp', 'admin', NULL FROM `admin` WHERE `username` = 'admin_pelita' ON DUPLICATE KEY UPDATE `module_role` = VALUES(`module_role`);
INSERT INTO `user_module_roles` (`user_id`, `module_code`, `module_role`, `lokus_kode`) SELECT `id`, 'mph', 'admin', NULL FROM `admin` WHERE `username` = 'admin_pelita' ON DUPLICATE KEY UPDATE `module_role` = VALUES(`module_role`);
INSERT INTO `user_module_roles` (`user_id`, `module_code`, `module_role`, `lokus_kode`) SELECT `id`, 'sync', 'admin', NULL FROM `admin` WHERE `username` = 'admin_pelita' ON DUPLICATE KEY UPDATE `module_role` = VALUES(`module_role`);
INSERT INTO `user_module_roles` (`user_id`, `module_code`, `module_role`, `lokus_kode`) SELECT `id`, 'users', 'admin', NULL FROM `admin` WHERE `username` = 'admin_pelita' ON DUPLICATE KEY UPDATE `module_role` = VALUES(`module_role`);
INSERT INTO `user_module_roles` (`user_id`, `module_code`, `module_role`, `lokus_kode`) SELECT `id`, 'potik', 'admin_potik', NULL FROM `admin` WHERE `username` = 'admin_pelita' ON DUPLICATE KEY UPDATE `module_role` = VALUES(`module_role`);

CREATE TABLE IF NOT EXISTS `potik_kunjungan` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `lokus_kode` VARCHAR(10) NOT NULL,
    `tanggal_kunjungan` DATE NOT NULL,
    `nama_pengunjung` VARCHAR(150) NOT NULL,
    `status_pengunjung` VARCHAR(30) NOT NULL,
    `prodi_instansi` VARCHAR(150) DEFAULT NULL,
    `no_hp` VARCHAR(30) DEFAULT NULL,
    `jenis_layanan` VARCHAR(50) NOT NULL,
    `topik` TEXT NOT NULL,
    `agen_user_id` INT UNSIGNED DEFAULT NULL,
    `status_verifikasi` VARCHAR(30) NOT NULL DEFAULT 'Menunggu Verifikasi',
    `verified_by` INT UNSIGNED DEFAULT NULL,
    `catatan` TEXT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_potik_kunjungan_lokus` (`lokus_kode`),
    KEY `idx_potik_kunjungan_tanggal` (`tanggal_kunjungan`),
    KEY `idx_potik_kunjungan_status` (`status_verifikasi`),
    KEY `idx_potik_kunjungan_agen` (`agen_user_id`),
    CONSTRAINT `fk_potik_kunjungan_agen` FOREIGN KEY (`agen_user_id`) REFERENCES `admin` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_potik_kunjungan_verifier` FOREIGN KEY (`verified_by`) REFERENCES `admin` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `potik_kegiatan` ADD COLUMN `created_by` INT UNSIGNED DEFAULT NULL;
ALTER TABLE `potik_checklist` ADD COLUMN `updated_by` INT UNSIGNED DEFAULT NULL;

