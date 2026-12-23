-- ============================================
-- Migration: Modul PPID & Halo KIP (P4)
--   ppid_permohonan : tracker permohonan informasi publik (UU 14/2008, Perki 1/2021)
--   kip_checklist   : checklist 75 item bukti dukung Portal PPID & Halo KIP
-- Version: 1.0.0
-- Tanggal: 2026-12-23
-- Berlaku untuk: MySQL 8 (versi SQLite ada di sql/sqlite_schema.sql)
-- Jalankan: php scripts/migrate_pst.php
-- ============================================

CREATE TABLE IF NOT EXISTS `ppid_permohonan` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `kode_tiket` VARCHAR(30) NOT NULL,
    `tanggal_masuk` DATE NOT NULL,
    `kanal` VARCHAR(30) NOT NULL,
    `nama_pemohon` VARCHAR(150) NOT NULL,
    `identitas_pemohon` VARCHAR(255) DEFAULT NULL,
    `rincian_informasi` TEXT NOT NULL,
    `klasifikasi` VARCHAR(20) NOT NULL DEFAULT 'Belum Ditentukan',
    `unsur_pelaksana` VARCHAR(30) NOT NULL DEFAULT 'PPID',
    `pic_pegawai_id` INT DEFAULT NULL,
    `batas_registrasi` DATE DEFAULT NULL,
    `batas_jawaban` DATE DEFAULT NULL,
    `perpanjangan_hari` INT NOT NULL DEFAULT 0,
    `batas_akhir` DATE DEFAULT NULL,
    `alasan_perpanjangan` TEXT DEFAULT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'Diterima',
    `tanggal_selesai` DATE DEFAULT NULL,
    `tautan_jawaban` VARCHAR(255) DEFAULT NULL,
    `catatan_keberatan` TEXT DEFAULT NULL,
    `humas_pengaduan_id` INT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ppid_permohonan_kode` (`kode_tiket`),
    KEY `idx_ppid_tanggal` (`tanggal_masuk`),
    KEY `idx_ppid_status` (`status`),
    KEY `idx_ppid_klasifikasi` (`klasifikasi`),
    KEY `idx_ppid_unsur` (`unsur_pelaksana`),
    KEY `idx_ppid_pic` (`pic_pegawai_id`),
    KEY `idx_ppid_batas_akhir` (`batas_akhir`),
    KEY `idx_ppid_humas` (`humas_pengaduan_id`),
    CONSTRAINT `fk_ppid_pic` FOREIGN KEY (`pic_pegawai_id`) REFERENCES `pegawai_pst` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_ppid_humas` FOREIGN KEY (`humas_pengaduan_id`) REFERENCES `humas_pengaduan` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kip_checklist` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `no_item` INT NOT NULL,
    `item_bukti_dukung` TEXT NOT NULL,
    `kategori_saq` VARCHAR(100) DEFAULT NULL,
    `pic_nama` VARCHAR(150) DEFAULT NULL,
    `pic_pegawai_id` INT DEFAULT NULL,
    `target_waktu` VARCHAR(100) DEFAULT NULL,
    `baseline_2026` VARCHAR(20) NOT NULL DEFAULT 'Kosong',
    `status_2027` VARCHAR(25) NOT NULL DEFAULT 'Kosong',
    `tautan_bukti` VARCHAR(255) DEFAULT NULL,
    `catatan_tindak_lanjut` TEXT DEFAULT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_kip_checklist_no_item` (`no_item`),
    KEY `idx_kip_status` (`status_2027`),
    KEY `idx_kip_kategori` (`kategori_saq`),
    KEY `idx_kip_baseline` (`baseline_2026`),
    KEY `idx_kip_pic` (`pic_pegawai_id`),
    CONSTRAINT `fk_kip_pic` FOREIGN KEY (`pic_pegawai_id`) REFERENCES `pegawai_pst` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
