<?php
/**
 * Migrasi tabel PST + seed awal pegawai.
 * Run: php scripts/migrate_pst.php (aman dijalankan berulang kali)
 *
 * MySQL  : menjalankan sql/2026-12-23_add_pst_*.sql
 * SQLite : menjalankan sql/sqlite_schema.sql + pengecekan kolom via PRAGMA
 */

require_once __DIR__ . '/../config/app.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/PiketPst.php';

/**
 * Pecah berkas SQL menjadi statement, tanpa memotong titik koma di dalam
 * string literal (mis. teks jawaban FAQ).
 */
function pst_split_sql(string $sql): array {
    $statements = [];
    $buffer = '';
    $inQuote = false;
    $length = strlen($sql);

    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];

        if ($inQuote) {
            $buffer .= $char;
            if ($char === "'") {
                $next = $i + 1 < $length ? $sql[$i + 1] : '';
                $prev = $i > 0 ? $sql[$i - 1] : '';
                if ($next === "'") {
                    $buffer .= $next;
                    $i++;
                } elseif ($prev !== '\\') {
                    $inQuote = false;
                }
            }
            continue;
        }

        if ($char === "'") {
            $inQuote = true;
            $buffer .= $char;
        } elseif ($char === ';') {
            if (trim($buffer) !== '') {
                $statements[] = trim($buffer);
            }
            $buffer = '';
        } else {
            $buffer .= $char;
        }
    }

    if (trim($buffer) !== '') {
        $statements[] = trim($buffer);
    }

    return $statements;
}

/**
 * Cek eksistensi kolom (MySQL: SHOW COLUMNS, SQLite: PRAGMA table_info).
 */
function pst_column_exists(Database $db, string $table, string $column): bool {
    if ($db->isSqlite()) {
        $rows = $db->fetchAll("PRAGMA table_info(`{$table}`)");
        foreach ($rows as $row) {
            if (($row['name'] ?? '') === $column) {
                return true;
            }
        }
        return false;
    }

    $rows = $db->fetchAll("SHOW COLUMNS FROM `{$table}`");
    foreach ($rows as $row) {
        if (($row['Field'] ?? '') === $column) {
            return true;
        }
    }

    return false;
}

try {
    $db = Database::getInstance();

    $migrations = $db->isSqlite()
        ? [__DIR__ . '/../sql/sqlite_schema.sql']
        : [
            __DIR__ . '/../sql/2026-12-23_add_pst_piket_permohonan.sql',
            __DIR__ . '/../sql/2026-12-23_add_pst_p1_konsultasi_surat.sql',
            __DIR__ . '/../sql/2026-12-23_add_pst_p2_verifikasi_mph.sql',
            __DIR__ . '/../sql/2026-12-23_add_humas_p3.sql',
            __DIR__ . '/../sql/2026-12-23_add_ppid_p4.sql',
            __DIR__ . '/../sql/2026-12-23_add_pekppp_p5.sql',
            __DIR__ . '/../sql/2026-12-23_add_potik_p6.sql',
            __DIR__ . '/../sql/2026-12-23_add_hari_libur_pst.sql',
            __DIR__ . '/../sql/2026-12-23_add_pst_subrole.sql',
            __DIR__ . '/../sql/2026-12-24_add_rbac_potik_portal.sql',
        ];

    foreach ($migrations as $sqlFile) {
        $sql = file_get_contents($sqlFile);
        if ($sql === false) {
            throw new RuntimeException("Gagal membaca file migrasi: {$sqlFile}");
        }

        $statements = pst_split_sql($sql);

        foreach ($statements as $stmt) {
            if ($stmt === '') {
                continue;
            }

            // ALTER TABLE ... ADD COLUMN bersifat idempotent: lewati bila kolom ada.
            $stmtCheck = trim((string) preg_replace('/^\s*--.*$/m', '', $stmt));
            if (preg_match('/^ALTER\s+TABLE\s+`?([A-Za-z0-9_]+)`?\s+ADD\s+(?:COLUMN\s+)?`?([A-Za-z0-9_]+)`?/i', $stmtCheck, $m)) {
                if (pst_column_exists($db, $m[1], $m[2])) {
                    continue;
                }
            }

            $db->getConnection()->exec($stmt);
        }

        echo "Migrasi berhasil: {$sqlFile}\n";
    }

    // Jaring pengaman untuk database lama (terutama SQLite yang tidak mendukung
    // ADD COLUMN IF NOT EXISTS): pastikan kolom verifikasi P2 dan pengayaan P4/P5 tersedia.
    $isSqlite = $db->isSqlite();
    $tambahanKolom = [
        ['permohonan_layanan', 'verifikasi_status', $isSqlite ? "TEXT NOT NULL DEFAULT 'Belum'" : "VARCHAR(20) NOT NULL DEFAULT 'Belum'"],
        ['permohonan_layanan', 'verifikasi_oleh', $isSqlite ? 'TEXT DEFAULT NULL' : 'VARCHAR(150) DEFAULT NULL'],
        ['permohonan_layanan', 'verifikasi_at', 'DATETIME DEFAULT NULL'],
        ['permohonan_layanan', 'verifikasi_catatan', 'TEXT DEFAULT NULL'],
        ['piket_jadwal', 'verifikasi_status', $isSqlite ? "TEXT NOT NULL DEFAULT 'Belum'" : "VARCHAR(20) NOT NULL DEFAULT 'Belum'"],
        ['piket_jadwal', 'verifikasi_oleh', $isSqlite ? 'TEXT DEFAULT NULL' : 'VARCHAR(150) DEFAULT NULL'],
        ['piket_jadwal', 'verifikasi_at', 'DATETIME DEFAULT NULL'],
        ['kip_checklist', 'bobot_poin', $isSqlite ? 'DECIMAL(6,4) NOT NULL DEFAULT 0.0000' : 'DECIMAL(6,4) NOT NULL DEFAULT 0.0000'],
        ['kip_checklist', 'prioritas_audit', $isSqlite ? "TEXT NOT NULL DEFAULT 'OK'" : "VARCHAR(5) NOT NULL DEFAULT 'OK'"],
        ['kip_checklist', 'status_drive', $isSqlite ? "TEXT NOT NULL DEFAULT 'Kosong'" : "VARCHAR(10) NOT NULL DEFAULT 'Kosong'"],
        ['kip_checklist', 'status_portal_ppid', $isSqlite ? "TEXT NOT NULL DEFAULT 'Belum Tayang'" : "VARCHAR(20) NOT NULL DEFAULT 'Belum Tayang'"],
        ['pegawai_pst', 'spesialisasi_fungsional', $isSqlite ? 'TEXT DEFAULT NULL' : 'VARCHAR(100) DEFAULT NULL'],
        ['admin', 'tipe_akun', $isSqlite ? "TEXT NOT NULL DEFAULT 'internal_bps'" : "VARCHAR(30) NOT NULL DEFAULT 'internal_bps'"],
        ['admin', 'lokus_kode', $isSqlite ? 'TEXT DEFAULT NULL' : 'VARCHAR(10) DEFAULT NULL'],
        ['admin', 'instansi', $isSqlite ? 'TEXT DEFAULT NULL' : 'VARCHAR(100) DEFAULT NULL'],
        ['potik_kegiatan', 'created_by', $isSqlite ? 'INTEGER DEFAULT NULL' : 'INT UNSIGNED DEFAULT NULL'],
        ['potik_checklist', 'updated_by', $isSqlite ? 'INTEGER DEFAULT NULL' : 'INT UNSIGNED DEFAULT NULL'],
    ];

    foreach ($tambahanKolom as [$table, $column, $definition]) {
        if (!pst_column_exists($db, $table, $column)) {
            $db->getConnection()->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
            echo "Kolom ditambahkan: {$table}.{$column}\n";
        }
    }

    $piket = new PiketPst();
    $baru = $piket->seedPegawaiAwal();
    $stats = $piket->getStats();

    echo "Seed pegawai PST: {$baru} baru, total {$stats['total_pegawai']} pegawai ";
    echo "({$stats['pegawai_pool']} pool aktif, {$stats['pegawai_non_pool']} non-pool).\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Migrasi PST gagal: " . $e->getMessage() . "\n");
    exit(1);
}
