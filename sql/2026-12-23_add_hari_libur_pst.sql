-- ============================================
-- Migration: Tabel hari_libur untuk modul PST
--   Hari kerja tanpa penugasan piket (mis. 1 Januari 2027 Tahun Baru
--   yang tidak terjadwal dalam Matriks Piket PST 2027 Final).
--   SQLite: lihat sql/sqlite_schema.sql (tabel hari_libur).
-- Jalankan: php scripts/migrate_pst.php  (atau update_roster_pst_2027.php)
-- ============================================

CREATE TABLE IF NOT EXISTS `hari_libur` (
    `tanggal` DATE NOT NULL,
    `keterangan` VARCHAR(150) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `hari_libur` (`tanggal`, `keterangan`)
VALUES ('2027-01-01', 'Tahun Baru');
