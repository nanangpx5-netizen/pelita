-- ============================================
-- Migration: Add PST (Pelayanan Statistik Terpadu) tables
--   pegawai_pst        : pool pegawai & peran dalam SK Tim PST
--   piket_jadwal       : jadwal piket harian P1 (utama) / P2 (backup/online)
--   permohonan_layanan : log permohonan & konsultasi multi-kanal + SLA + SKM
-- Version: 1.0.0
-- Tanggal: 2026-12-23
-- Berlaku untuk: MySQL 8 (versi SQLite ada di sql/sqlite_schema.sql)
-- Jalankan: php scripts/migrate_pst.php
-- ============================================

CREATE TABLE IF NOT EXISTS `pegawai_pst` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `nama` VARCHAR(150) NOT NULL,
    `nip` VARCHAR(30) DEFAULT NULL,
    `jabatan` VARCHAR(100) DEFAULT NULL,
    `peran_sk` VARCHAR(50) NOT NULL DEFAULT 'Anggota / Petugas Piket',
    `no_pool` INT DEFAULT NULL,
    `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
    `catatan` VARCHAR(255) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pegawai_pst_no_pool` (`no_pool`),
    KEY `idx_pegawai_pst_status` (`status_aktif`),
    KEY `idx_pegawai_pst_nama` (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `piket_jadwal` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `tanggal` DATE NOT NULL,
    `p1_pegawai_id` INT NOT NULL,
    `p2_pegawai_id` INT DEFAULT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'terjadwal',
    `catatan` VARCHAR(255) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_piket_jadwal_tanggal` (`tanggal`),
    KEY `idx_piket_jadwal_p1` (`p1_pegawai_id`),
    KEY `idx_piket_jadwal_p2` (`p2_pegawai_id`),
    CONSTRAINT `fk_piket_jadwal_p1` FOREIGN KEY (`p1_pegawai_id`) REFERENCES `pegawai_pst` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_piket_jadwal_p2` FOREIGN KEY (`p2_pegawai_id`) REFERENCES `pegawai_pst` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permohonan_layanan` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `kode_tiket` VARCHAR(30) NOT NULL,
    `kanal` VARCHAR(30) NOT NULL,
    `nomor_tiket_eksternal` VARCHAR(50) DEFAULT NULL,
    `tanggal_masuk` DATETIME NOT NULL,
    `nama_pemohon` VARCHAR(150) NOT NULL,
    `instansi` VARCHAR(150) DEFAULT NULL,
    `kontak` VARCHAR(100) DEFAULT NULL,
    `jenis_layanan` VARCHAR(50) NOT NULL,
    `ringkasan_kebutuhan` TEXT NOT NULL,
    `tim_teknis` VARCHAR(30) DEFAULT NULL,
    `pic_pegawai_id` INT DEFAULT NULL,
    `batas_sla` DATETIME DEFAULT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'Belum',
    `tanggal_selesai` DATETIME DEFAULT NULL,
    `status_skm` VARCHAR(10) NOT NULL DEFAULT 'Belum',
    `bukti_tautan` VARCHAR(255) DEFAULT NULL,
    `catatan_penyelesaian` TEXT DEFAULT NULL,
    `created_by` VARCHAR(100) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_permohonan_kode_tiket` (`kode_tiket`),
    KEY `idx_permohonan_tanggal` (`tanggal_masuk`),
    KEY `idx_permohonan_kanal` (`kanal`),
    KEY `idx_permohonan_status` (`status`),
    KEY `idx_permohonan_tim` (`tim_teknis`),
    KEY `idx_permohonan_pic` (`pic_pegawai_id`),
    KEY `idx_permohonan_sla` (`batas_sla`),
    CONSTRAINT `fk_permohonan_pic` FOREIGN KEY (`pic_pegawai_id`) REFERENCES `pegawai_pst` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
