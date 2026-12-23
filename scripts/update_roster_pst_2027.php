<?php
/**
 * Sinkronkan roster pegawai PST ke Matriks Piket PST 2027 FINAL + SK Tim PST 2027.
 *
 * Perubahan utama terhadap roster lama:
 *  - Nanang Pamungkas (Koordinator) & Dwi Suryaning Asih (Ketua Tim PST)
 *    menjadi supervisi murni: no_pool = NULL, tidak dijadwalkan piket meja.
 *  - Muhamad Suharsa: peran_sk "Dikecualikan" -> "Supervisi PST".
 *  - Pool dinomori ulang 1-35 sesuai sheet Rekapitulasi 2027;
 *    Muhammad Khoirul Mukminiin = no. 8, status_aktif = 0 (sementara, sakit).
 *  - Pool aktif menjadi 34 pegawai (sebelumnya 36).
 *  - Tabel hari_libur dibuat bila belum ada; 2027-01-01 dicatat sebagai Tahun Baru.
 *
 * Usage: php scripts/update_roster_pst_2027.php
 * (Disarankan backup dulu: php scripts/backup_db.php)
 */

require_once __DIR__ . '/../config/app.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/PiketPst.php';

try {
    $db = Database::getInstance();
    $piket = new PiketPst();

    $sebelum = $piket->getStats();
    echo "Sebelum: {$sebelum['total_pegawai']} pegawai, {$sebelum['pegawai_pool']} pool aktif.\n";

    // Buat tabel hari_libur bila belum ada (DDL tidak bisa di dalam transaksi MySQL).
    if ($db->isSqlite()) {
        $db->getConnection()->exec(
            "CREATE TABLE IF NOT EXISTS `hari_libur` (
                `tanggal` TEXT NOT NULL PRIMARY KEY,
                `keterangan` TEXT NOT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
            )"
        );
    } else {
        $db->getConnection()->exec(
            "CREATE TABLE IF NOT EXISTS `hari_libur` (
                `tanggal` DATE NOT NULL,
                `keterangan` VARCHAR(150) NOT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`tanggal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    $db->beginTransaction();
    try {
        $hasil = $piket->sinkronkanRosterAwal();
        $piket->tambahHariLibur('2027-01-01', 'Tahun Baru');
        $db->commit();
    } catch (Throwable $e) {
        $db->getConnection()->rollBack();
        throw $e;
    }

    $sesudah = $piket->getStats();
    echo "Sinkronisasi: {$hasil['inserted']} baru, {$hasil['updated']} diperbarui, {$hasil['spesialisasi']} sub-role Tim Inti.\n";
    echo "Sesudah: {$sesudah['total_pegawai']} pegawai, {$sesudah['pegawai_pool']} pool aktif, {$sesudah['pegawai_non_pool']} non-pool.\n";

    $pool = $piket->getPoolPiket();
    $nomor = array_map(fn($p) => (int) $p['no_pool'], $pool);
    $ok =$sesudah['pegawai_pool'] === 34
        && $nomor === [1,2,3,4,5,6,7,9,10,11,12,13,14,15,16,17,18,19,20,21,22,23,24,25,26,27,28,29,30,31,32,33,34,35];

    if (!$ok) {
        fwrite(STDERR, "PERINGATAN: pool aktif belum sesuai target 34 (nomor: " . implode(',', $nomor) . ").\n");
        exit(1);
    }

    echo "OK: roster PST 2027 Final tersinkron (34 pool aktif, nomor 1-7, 9-35).\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Sinkronisasi roster gagal: ' . $e->getMessage() . "\n");
    exit(1);
}
