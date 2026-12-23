-- ============================================
-- Migration: Sub-role Tim Inti PST
--   pegawai_pst : + spesialisasi_fungsional
-- Version: 1.0.0
-- Tanggal: 2026-12-23
-- Berlaku untuk: MySQL 8 (SQLite: kolom ada di sql/sqlite_schema.sql)
-- Jalankan: php scripts/migrate_pst.php
-- ============================================

ALTER TABLE `pegawai_pst` ADD COLUMN `spesialisasi_fungsional` VARCHAR(100) DEFAULT NULL;
