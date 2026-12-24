<?php
/**
 * Migrasi RBAC Per-Module & Portal POTIK (P0) — idempotent MySQL & SQLite.
 * Run: php scripts/migrate_rbac_potik.php
 */

require_once __DIR__ . '/../config/app.php';
require_once CLASSES_PATH . '/Database.php';

function rbac_split_sql(string $sql): array {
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

function rbac_column_exists(Database $db, string $table, string $column): bool {
    if ($db->isSqlite()) {
        foreach ($db->fetchAll("PRAGMA table_info(`{$table}`)") as $row) {
            if (($row['name'] ?? '') === $column) {
                return true;
            }
        }
        return false;
    }
    foreach ($db->fetchAll("SHOW COLUMNS FROM `{$table}`") as $row) {
        if (($row['Field'] ?? '') === $column) {
            return true;
        }
    }
    return false;
}

function rbac_alter_if_missing(Database $db, string $table, string $column, string $definition): void {
    if (!rbac_column_exists($db, $table, $column)) {
        $db->getConnection()->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        echo "Kolom ditambahkan: {$table}.{$column}\n";
    }
}

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();

    if ($db->isSqlite()) {
        // Skema lengkap (tabel baru + seed) dari sqlite_schema.sql yang kini memuat RBAC.
        $sql = file_get_contents(__DIR__ . '/../sql/sqlite_schema.sql');
        if ($sql === false) {
            throw new RuntimeException('Gagal membaca sql/sqlite_schema.sql');
        }
        foreach (rbac_split_sql($sql) as $stmt) {
            $pdo->exec($stmt);
        }
        echo "Skema SQLite diterapkan (termasuk RBAC).\n";

        rbac_alter_if_missing($db, 'admin', 'tipe_akun', "TEXT NOT NULL DEFAULT 'internal_bps'");
        rbac_alter_if_missing($db, 'admin', 'lokus_kode', 'TEXT DEFAULT NULL');
        rbac_alter_if_missing($db, 'admin', 'instansi', 'TEXT DEFAULT NULL');
        rbac_alter_if_missing($db, 'potik_kegiatan', 'created_by', 'INTEGER DEFAULT NULL');
        rbac_alter_if_missing($db, 'potik_checklist', 'updated_by', 'INTEGER DEFAULT NULL');
    } else {
        $sqlFile = __DIR__ . '/../sql/2026-12-24_add_rbac_potik_portal.sql';
        $sql = file_get_contents($sqlFile);
        if ($sql === false) {
            throw new RuntimeException("Gagal membaca file migrasi: {$sqlFile}");
        }
        foreach (rbac_split_sql($sql) as $stmt) {
            $stmtCheck = trim((string) preg_replace('/^\s*--.*$/m', '', $stmt));
            if (preg_match('/^ALTER\s+TABLE\s+`?([A-Za-z0-9_]+)`?\s+ADD\s+(?:COLUMN\s+)?`?([A-Za-z0-9_]+)`?/i', $stmtCheck, $m)) {
                if (rbac_column_exists($db, $m[1], $m[2])) {
                    continue;
                }
            }
            if (trim($stmt) !== '') {
                $pdo->exec($stmt);
            }
        }
        echo "Migrasi RBAC MySQL diterapkan: {$sqlFile}\n";

        rbac_alter_if_missing($db, 'admin', 'tipe_akun', "VARCHAR(30) NOT NULL DEFAULT 'internal_bps'");
        rbac_alter_if_missing($db, 'admin', 'lokus_kode', 'VARCHAR(10) DEFAULT NULL');
        rbac_alter_if_missing($db, 'admin', 'instansi', 'VARCHAR(100) DEFAULT NULL');
        rbac_alter_if_missing($db, 'potik_kegiatan', 'created_by', 'INT UNSIGNED DEFAULT NULL');
        rbac_alter_if_missing($db, 'potik_checklist', 'updated_by', 'INT UNSIGNED DEFAULT NULL');
    }

    $jumlahRoles = (int) $db->fetch(
        "SELECT COUNT(*) AS total FROM user_module_roles r
         JOIN admin a ON a.id = r.user_id WHERE a.username = :u",
        ['u' => 'admin_pelita']
    )['total'];

    echo "Seed admin_pelita: {$jumlahRoles} module_roles.\n";
    echo "OK: migrasi RBAC & POTIK selesai (idempotent).\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Migrasi RBAC gagal: ' . $e->getMessage() . "\n");
    exit(1);
}
