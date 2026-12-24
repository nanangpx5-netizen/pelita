<?php
/**
 * Authentication Handler
 * @package PELITA
 * @version 1.0.0
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Login user
 */
function login(string $username, string $password): array {
    $admin = new Admin();
    $user = $admin->findByUsername($username);
    
    if (!$user) {
        return ['success' => false, 'message' => 'Username tidak ditemukan'];
    }
    
    if (!$admin->verifyPassword($password, $user['password'])) {
        return ['success' => false, 'message' => 'Password salah'];
    }
    
    // Set session (termasuk Per-Module RBAC)
    $_SESSION['pelita_admin'] = [
        'id' => $user['id'],
        'username' => $user['username'],
        'nama' => $user['nama'],
        'email' => $user['email'],
        'tipe_akun' => $user['tipe_akun'] ?? 'internal_bps',
        'lokus_kode' => $user['lokus_kode'] ?? null,
        'instansi' => $user['instansi'] ?? null,
        'module_roles' => $admin->getModuleRoles((int) $user['id']),
        'logged_in_at' => time()
    ];
    
    // Update last login
    $admin->updateLastLogin($user['id']);
    
    // Regenerate session ID
    session_regenerate_id(true);
    
    return ['success' => true, 'message' => 'Login berhasil'];
}

/**
 * Check if logged in
 */
function is_logged_in(): bool {
    return isset($_SESSION['pelita_admin']['id']);
}

/**
 * Get current admin
 */
function current_admin(): ?array {
    return $_SESSION['pelita_admin'] ?? null;
}

/**
 * Get admin ID
 */
function admin_id(): ?int {
    return $_SESSION['pelita_admin']['id'] ?? null;
}

/**
 * Get admin name
 */
function admin_name(): string {
    return $_SESSION['pelita_admin']['nama'] ?? 'Admin';
}

/**
 * Require login (redirect if not)
 */
function require_login(): void {
    if (!is_logged_in()) {
        flash('error', 'Silakan login terlebih dahulu');
        redirect('admin/login.php');
    }
}

// ---------------------------------------------------------------------------
// Per-Module RBAC helpers (kontrak API untuk halaman admin/portal)
// ---------------------------------------------------------------------------

/**
 * Seluruh module_roles milik user yang sedang login.
 * Mengembalikan [] bila belum login / sesi lama tanpa RBAC.
 */
function current_module_roles(): array {
    $roles = $_SESSION['pelita_admin']['module_roles'] ?? [];

    return is_array($roles) ? $roles : [];
}

/**
 * Super admin = pemegang peran admin pada modul users.
 */
function is_super_admin(): bool {
    return module_role('users') === 'admin';
}

function has_module_access(string $module): bool {
    if (is_super_admin()) {
        return true;
    }

    return isset(current_module_roles()[$module]);
}

function module_role(string $module): ?string {
    $roles = current_module_roles();
    $entry = $roles[$module] ?? null;

    if (is_array($entry)) {
        return $entry['role'] ?? null;
    }

    return is_string($entry) ? $entry : null;
}

/**
 * True bila user hanya memiliki modul potik (tanpa modul internal lain).
 */
function is_potik_only_user(): bool {
    $modules = array_keys(current_module_roles());

    return in_array('potik', $modules, true) && count($modules) === 1;
}

/**
 * Wajib memiliki peran pada modul tertentu.
 * Bila tidak berhak: redirect ke potik/dashboard/ untuk user potik-only,
 * selain itu ke admin/ dengan flash error.
 */
function require_module_role(string $module, array $allowedRoles = []): void {
    if (!is_logged_in()) {
        require_login();
        return;
    }

    if (is_super_admin()) {
        return;
    }

    $role = module_role($module);
    $allowed = $role !== null
        && ($allowedRoles === [] || in_array($role, $allowedRoles, true));

    if (!$allowed) {
        flash('error', 'Anda tidak memiliki akses ke modul ' . strtoupper($module) . '.');
        if (is_potik_only_user()) {
            redirect('potik/dashboard/');
        }
        redirect('admin/');
    }
}

/**
 * Bolehkah user melakukan mutasi (tambah/edit) pada modul?
 * Viewer selalu false.
 */
function can_mutate_module(string $module): bool {
    if (!is_logged_in()) {
        return false;
    }

    if ($module === 'potik') {
        return can_potik('update_butir');
    }

    if (is_super_admin()) {
        return true;
    }

    $role = module_role($module);

    return $role !== null && $role !== 'viewer';
}

/**
 * Lokus pengguna pada modul POTIK (null = lintas lokus / tidak terikat).
 */
function user_potik_lokus(): ?string {
    $roles = current_module_roles();
    $entry = $roles['potik'] ?? null;

    if (is_array($entry) && ($entry['lokus_kode'] ?? null) !== null) {
        return (string) $entry['lokus_kode'];
    }

    $lokus = $_SESSION['pelita_admin']['lokus_kode'] ?? null;

    return $lokus !== null ? (string) $lokus : null;
}

/**
 * Matriks izin aksi POTIK per peran.
 *
 * Aksi: view, update_lokus, update_butir, set_lengkap, create_kegiatan,
 *       edit_kegiatan, update_qc, update_psv, delete_kegiatan,
 *       verify_kunjungan, manage_users (+ create_kunjungan/catatan).
 */
function can_potik(string $action, ?string $targetLokus = null): bool {
    if (!is_logged_in()) {
        return false;
    }

    if (is_super_admin()) {
        return true;
    }

    $role = module_role('potik');
    if ($role === null) {
        return false;
    }

    $userLokus = user_potik_lokus();
    $lokusOk = $userLokus === null || $targetLokus === null || $targetLokus === $userLokus;

    if ($action === 'view') {
        return $lokusOk;
    }

    if ($action === 'create_kunjungan' || $action === 'catatan') {
        if ($role === 'viewer') {
            return false;
        }
        return $lokusOk;
    }

    if (in_array($action, ['update_lokus', 'update_qc', 'delete_kegiatan', 'manage_users'], true)) {
        return $role === 'admin_potik';
    }

    if ($action === 'update_butir') {
        if (in_array($role, ['admin_potik', 'anggota_potik'], true)) {
            return true;
        }
        return $role === 'agen_statistik' && $lokusOk;
    }

    if ($action === 'set_lengkap') {
        if (in_array($role, ['admin_potik', 'anggota_potik'], true)) {
            return true;
        }
        return $role === 'agen_statistik' && $lokusOk;
    }

    if ($action === 'create_kegiatan' || $action === 'edit_kegiatan') {
        if (in_array($role, ['admin_potik', 'anggota_potik'], true)) {
            return true;
        }
        if (in_array($role, ['agen_statistik', 'magang_potik', 'dosen_mitra'], true)) {
            return $lokusOk;
        }
        return false;
    }

    if ($action === 'update_psv') {
        if (in_array($role, ['admin_potik', 'anggota_potik'], true)) {
            return true;
        }
        return $role === 'agen_statistik' && $lokusOk;
    }

    if ($action === 'verify_kunjungan') {
        return in_array($role, ['admin_potik', 'anggota_potik'], true);
    }

    return false;
}

/**
 * Logout
 */
function logout(): void {
    $_SESSION = [];
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}
