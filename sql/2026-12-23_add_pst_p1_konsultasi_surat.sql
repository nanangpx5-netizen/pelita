-- ============================================
-- Migration: PST Paket P1 - Catatan Konsultasi & Surat Permintaan Data
--   konsultasi_catatan   : bukti/catatan konsultasi + lampiran
--   surat_permintaan_data: tracking surat permintaan data OPD & balasan
-- Version: 1.0.0
-- Tanggal: 2026-12-23
-- Berlaku untuk: MySQL 8 (versi SQLite ada di sql/sqlite_schema.sql)
-- Jalankan: php scripts/migrate_pst.php
-- ============================================

CREATE TABLE IF NOT EXISTS `konsultasi_catatan` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `permohonan_id` INT DEFAULT NULL,
    `kode_catatan` VARCHAR(30) NOT NULL,
    `tanggal_konsultasi` DATE NOT NULL,
    `waktu_konsultasi` VARCHAR(20) DEFAULT NULL,
    `kanal` VARCHAR(30) NOT NULL,
    `nama_konsumen` VARCHAR(150) NOT NULL,
    `instansi` VARCHAR(150) DEFAULT NULL,
    `kontak` VARCHAR(100) DEFAULT NULL,
    `topik_diskusi` VARCHAR(255) DEFAULT NULL,
    `uraian_layanan` TEXT NOT NULL,
    `tindak_lanjut` TEXT DEFAULT NULL,
    `tujuan_pelayanan` TEXT DEFAULT NULL,
    `petugas_id` INT DEFAULT NULL,
    `nama_petugas` VARCHAR(150) DEFAULT NULL,
    `lampiran_path` VARCHAR(255) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_konsultasi_kode` (`kode_catatan`),
    KEY `idx_konsultasi_permohonan` (`permohonan_id`),
    KEY `idx_konsultasi_tanggal` (`tanggal_konsultasi`),
    KEY `idx_konsultasi_kanal` (`kanal`),
    KEY `idx_konsultasi_petugas` (`petugas_id`),
    CONSTRAINT `fk_konsultasi_permohonan` FOREIGN KEY (`permohonan_id`) REFERENCES `permohonan_layanan` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_konsultasi_petugas` FOREIGN KEY (`petugas_id`) REFERENCES `pegawai_pst` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `surat_permintaan_data` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `permohonan_id` INT DEFAULT NULL,
    `nomor_surat_masuk` VARCHAR(100) NOT NULL,
    `tanggal_surat` DATE DEFAULT NULL,
    `tanggal_diterima` DATE DEFAULT NULL,
    `instansi_pengirim` VARCHAR(150) NOT NULL,
    `perihal` VARCHAR(255) DEFAULT NULL,
    `daftar_indikator` TEXT DEFAULT NULL,
    `tim_teknis` VARCHAR(30) DEFAULT NULL,
    `pic_pegawai_id` INT DEFAULT NULL,
    `batas_sla` DATE DEFAULT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'Masuk',
    `nomor_surat_balasan` VARCHAR(100) DEFAULT NULL,
    `tanggal_balasan` DATE DEFAULT NULL,
    `arsip_masuk_path` VARCHAR(255) DEFAULT NULL,
    `arsip_balasan_path` VARCHAR(255) DEFAULT NULL,
    `catatan` TEXT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_surat_permohonan` (`permohonan_id`),
    KEY `idx_surat_status` (`status`),
    KEY `idx_surat_tim` (`tim_teknis`),
    KEY `idx_surat_pic` (`pic_pegawai_id`),
    KEY `idx_surat_sla` (`batas_sla`),
    KEY `idx_surat_diterima` (`tanggal_diterima`),
    CONSTRAINT `fk_surat_permohonan` FOREIGN KEY (`permohonan_id`) REFERENCES `permohonan_layanan` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_surat_pic` FOREIGN KEY (`pic_pegawai_id`) REFERENCES `pegawai_pst` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
