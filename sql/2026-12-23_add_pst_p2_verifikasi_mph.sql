-- ============================================
-- Migration: PST Paket P2 - Verifikasi Ketua/Koordinator
--   permohonan_layanan : verifikasi_status | verifikasi_oleh | verifikasi_at | verifikasi_catatan
--   piket_jadwal       : verifikasi_status | verifikasi_oleh | verifikasi_at
-- Version: 1.0.0
-- Tanggal: 2026-12-23
-- Berlaku untuk: MySQL 8 (versi SQLite ada di sql/sqlite_schema.sql)
-- Catatan: satu ALTER per kolom agar scripts/migrate_pst.php dapat
--          melewati kolom yang sudah ada (idempotent).
-- Jalankan: php scripts/migrate_pst.php
-- ============================================

ALTER TABLE `permohonan_layanan` ADD COLUMN `verifikasi_status` VARCHAR(20) NOT NULL DEFAULT 'Belum';
ALTER TABLE `permohonan_layanan` ADD COLUMN `verifikasi_oleh` VARCHAR(150) DEFAULT NULL;
ALTER TABLE `permohonan_layanan` ADD COLUMN `verifikasi_at` DATETIME DEFAULT NULL;
ALTER TABLE `permohonan_layanan` ADD COLUMN `verifikasi_catatan` TEXT DEFAULT NULL;

ALTER TABLE `piket_jadwal` ADD COLUMN `verifikasi_status` VARCHAR(20) NOT NULL DEFAULT 'Belum';
ALTER TABLE `piket_jadwal` ADD COLUMN `verifikasi_oleh` VARCHAR(150) DEFAULT NULL;
ALTER TABLE `piket_jadwal` ADD COLUMN `verifikasi_at` DATETIME DEFAULT NULL;
