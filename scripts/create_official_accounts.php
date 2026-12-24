<?php
/**
 * PELITA - Buat akun resmi Pojok Statistik & Tim PELITA
 *
 * Password TIDAK disimpan di kode. Sumber password:
 *   - kolom `password` pada CSV (opsional), atau
 *   - input interaktif, atau
 *   - acak (default).
 * Kredensial hasil dicetak ke stdout dan ditulis ke file lokal yang di-ignore Git.
 *
 * Usage:
 *   php scripts/create_official_accounts.php [--file=path.csv] [--interactive] [--dry-run]
 *       [--out=storage/official_accounts_credentials.csv] [--len=14] [--with-core=1]
 */
if (php_sapi_name() !== 'cli') {
    die("Script ini harus dijalankan dari command line.\n");
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/UserManager.php';

function arg(string $name, $default = null) {
    global $argv;
    foreach ($argv as $a) {
        if (str_starts_with($a, "--{$name}=")) {
            return substr($a, strlen("--{$name}="));
        }
        if ($a === "--{$name}") {
            return true;
        }
    }
    return $default;
}

function prompt(string $message, string $default = ''): string {
    echo $message . ($default !== '' ? " [{$default}]" : '') . ': ';
    $line = fgets(STDIN);
    $val = trim($line === false ? '' : $line);
    return $val !== '' ? $val : $default;
}

function gen_password(int $len = 14): string {
    $lower = 'abcdefghijkmnopqrstuvwxyz';
    $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $digit = '23456789';
    $symbol = '!@#$%&*+-=?';
    $all = $lower . $upper . $digit . $symbol;
    $pwd = $lower[random_int(0, strlen($lower) - 1)]
         . $upper[random_int(0, strlen($upper) - 1)]
         . $digit[random_int(0, strlen($digit) - 1)]
         . $symbol[random_int(0, strlen($symbol) - 1)];
    for ($i = 4; $i < $len; $i++) {
        $pwd .= $all[random_int(0, strlen($all) - 1)];
    }
    return str_shuffle($pwd);
}

function parse_modules(string $raw): array {
    $raw = trim($raw);
    if ($raw === '') {
        return [];
    }
    if (str_starts_with($raw, '{')) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $out = [];
            foreach ($decoded as $k => $v) {
                if (is_array($v)) {
                    $out[$k] = ['role' => (string)($v['role'] ?? $v['module_role'] ?? ''), 'lokus_kode' => $v['lokus_kode'] ?? null];
                } else {
                    $out[$k] = (string)$v;
                }
            }
            return $out;
        }
    }
    $out = [];
    foreach (explode(';', $raw) as $part) {
        $part = trim($part);
        if ($part === '') continue;
        $bits = explode(':', $part);
        $module = trim($bits[0] ?? '');
        $role = trim($bits[1] ?? '');
        $lokus = isset($bits[2]) && trim($bits[2]) !== '' ? trim($bits[2]) : null;
        if ($module === '') continue;
        $out[$module] = $lokus !== null ? ['role' => $role, 'lokus_kode' => $lokus] : $role;
    }
    return $out;
}

function all_modules_viewer(): array {
    $out = [];
    foreach (UserManager::MODULES as $m) {
        $out[$m] = 'viewer';
    }
    return $out;
}

// ---------- Core roster (tanpa password hardcoded) ----------
$coreAccounts = [
    [
        'username' => 'kepala_kantor',
        'nama' => 'Kepala Kantor BPS Kabupaten Jember',
        'email' => 'kepala@bps.go.id',
        'tipe_akun' => 'internal_bps',
        'modules' => all_modules_viewer(),
    ],
    [
        'username' => 'ketua_tim_pls',
        'nama' => 'Ketua Tim PLS & PJ Pojok Statistik',
        'email' => 'ketua.pls@bps.go.id',
        'tipe_akun' => 'internal_bps',
        'modules' => ['pst' => 'admin', 'potik' => 'admin_potik'],
    ],
    [
        'username' => 'dosen_umj',
        'nama' => 'Dosen Pembina UM Jember',
        'email' => 'dosen.pembina@umj.ac.id',
        'tipe_akun' => 'eksternal_potik',
        'lokus_kode' => 'UMJ',
        'instansi' => 'UM Jember',
        'modules' => ['potik' => ['role' => 'dosen_mitra', 'lokus_kode' => 'UMJ']],
    ],
    [
        'username' => 'dosen_itsm',
        'nama' => 'Dosen Pembina ITS Mandala',
        'email' => 'dosen.pembina@itsmandala.ac.id',
        'tipe_akun' => 'eksternal_potik',
        'lokus_kode' => 'ITSM',
        'instansi' => 'ITS Mandala',
        'modules' => ['potik' => ['role' => 'dosen_mitra', 'lokus_kode' => 'ITSM']],
    ],
];

$dryRun = (bool) arg('dry-run', false);
$file = arg('file', null);
$interactive = (bool) arg('interactive', false);
$outPath = arg('out', 'storage/official_accounts_credentials.csv');
$len = (int) arg('len', 14);
$withCore = (string) arg('with-core', '1') !== '0';

$um = new UserManager();
$created = [];
$errors = [];

function processAccount(array $row, bool $dryRun, int $len, UserManager $um, array &$created, array &$errors): void {
    $username = trim((string)($row['username'] ?? ''));
    $nama = trim((string)($row['nama'] ?? ''));
    if ($username === '' || $nama === '') {
        $errors[] = 'Baris dilewati: username/nama kosong.';
        return;
    }
    $password = trim((string)($row['password'] ?? ''));
    if ($password === '') {
        $password = gen_password($len);
    }
    if (strlen($password) < 5) {
        $errors[] = "Password untuk {$username} kurang dari 5 karakter.";
        return;
    }
    $modules = [];
    if (isset($row['modules']) && is_array($row['modules'])) {
        $modules = $row['modules'];
    } elseif (isset($row['module_roles'])) {
        $modules = is_array($row['module_roles']) ? $row['module_roles'] : parse_modules((string)$row['module_roles']);
    } elseif (isset($row['modules_str'])) {
        $modules = parse_modules((string)$row['modules_str']);
    }
    $data = [
        'username' => $username,
        'password' => $password,
        'nama' => $nama,
    ];
    if (!empty($row['email'])) $data['email'] = $row['email'];
    if (!empty($row['instansi'])) $data['instansi'] = $row['instansi'];
    if (!empty($row['tipe_akun'])) $data['tipe_akun'] = $row['tipe_akun'];
    if (!empty($row['lokus_kode'])) $data['lokus_kode'] = $row['lokus_kode'];

    if ($dryRun) {
        echo "[DRY-RUN] {$username} (" . implode(',', array_keys($modules)) . ")\n";
        $created[] = ['username' => $username, 'nama' => $nama, 'password' => $password, 'modules' => $modules, 'lokus_kode' => $data['lokus_kode'] ?? '', 'tipe_akun' => $data['tipe_akun'] ?? ''];
        return;
    }
    try {
        $id = $um->createUser($data, $modules);
        echo "✓ Dibuat: {$username} (id={$id})\n";
        $created[] = ['username' => $username, 'nama' => $nama, 'password' => $password, 'modules' => $modules, 'lokus_kode' => $data['lokus_kode'] ?? '', 'tipe_akun' => $data['tipe_akun'] ?? ''];
    } catch (Throwable $e) {
        $errors[] = "{$username}: " . $e->getMessage();
        echo "✗ Gagal {$username}: " . $e->getMessage() . "\n";
    }
}

// Core
if ($withCore) {
    foreach ($coreAccounts as $acc) {
        processAccount($acc, $dryRun, $len, $um, $created, $errors);
    }
}

// CSV file
if ($file !== null) {
    if (!is_file($file)) {
        fwrite(STDERR, "File CSV tidak ditemukan: {$file}\n");
        exit(1);
    }
    $fh = fopen($file, 'r');
    $header = fgetcsv($fh);
    if ($header === false) {
        fwrite(STDERR, "CSV kosong.\n");
        exit(1);
    }
    $header = array_map('trim', $header);
    while (($row = fgetcsv($fh)) !== false) {
        if ($row === [null] || count($row) === 0) continue;
        $assoc = [];
        foreach ($header as $i => $h) {
            $assoc[$h] = $row[$i] ?? '';
        }
        if (isset($assoc['modules']) && $assoc['modules'] !== '') {
            $assoc['modules'] = parse_modules($assoc['modules']);
        } elseif (isset($assoc['module_roles']) && $assoc['module_roles'] !== '') {
            $assoc['modules'] = parse_modules($assoc['module_roles']);
        }
        processAccount($assoc, $dryRun, $len, $um, $created, $errors);
    }
    fclose($fh);
}

// Interactive
if ($interactive) {
    echo "\nMode interaktif (kosongkan username untuk selesai).\n";
    while (true) {
        $username = prompt('Username');
        if ($username === '') break;
        $nama = prompt('Nama lengkap');
        $email = prompt('Email (opsional)');
        $instansi = prompt('Instansi (opsional)');
        $tipe = prompt('Tipe akun [internal_bps/eksternal_potik]', 'internal_bps');
        $lokus = prompt('Lokus [UMJ/ITSM] (opsional)');
        $modsRaw = prompt('Modul (mis. pst:admin;potik:admin_potik)');
        $pwd = prompt('Password (kosong = acak)');
        $acc = [
            'username' => $username,
            'nama' => $nama,
            'email' => $email,
            'instansi' => $instansi,
            'tipe_akun' => $tipe,
            'lokus_kode' => $lokus,
            'modules_str' => $modsRaw,
        ];
        if ($pwd !== '') $acc['password'] = $pwd;
        processAccount($acc, $dryRun, $len, $um, $created, $errors);
    }
}

// Write credentials file (local, ignored by git)
if (!empty($created)) {
    $dir = dirname($outPath);
    if ($dir !== '.' && $dir !== '' && !is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $fh = fopen($outPath, 'w');
    fputcsv($fh, ['username', 'nama', 'password', 'tipe_akun', 'lokus_kode', 'modules']);
    foreach ($created as $c) {
        $mods = [];
        foreach (($c['modules'] ?? []) as $m => $v) {
            if (is_array($v)) {
                $mods[] = $m . ':' . ($v['role'] ?? '') . ($v['lokus_kode'] ? ':' . $v['lokus_kode'] : '');
            } else {
                $mods[] = $m . ':' . $v;
            }
        }
        fputcsv($fh, [$c['username'], $c['nama'], $c['password'], $c['tipe_akun'] ?? '', $c['lokus_kode'] ?? '', implode(';', $mods)]);
    }
    fclose($fh);
    echo "\nKredensial ditulis ke: {$outPath} (file ini di-ignore Git)\n";
}

echo "\nRingkasan: dibuat=" . count($created) . ", gagal=" . count($errors) . "\n";
if ($errors) {
    foreach ($errors as $e) echo "  - {$e}\n";
}
exit($errors ? 1 : 0);
