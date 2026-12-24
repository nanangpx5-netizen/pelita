<?php
/**
 * PELITA - Selesai Antrian Handler
 * POST-only action endpoint
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/AntrianController.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/csrf.php';

require_login();
$currentModule = 'pst';
require_module_role('pst');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/antrian/');
}

if (!validate_csrf()) {
    $_SESSION['flash_error'] = 'Sesi tidak valid.';
    redirect('admin/antrian/');
}

    if (!can_mutate_module('pst')) {
        $_SESSION['flash_error'] = 'Akun Anda hanya memiliki akses baca (viewer) pada modul ini.';
        redirect('admin/antrian/');
    }

    $aksiPost = (string) ($_POST['aksi'] ?? '');
    if (module_role('pst') === 'anggota' && (str_contains($aksiPost, 'hapus') || str_contains($aksiPost, 'delete'))) {
        $_SESSION['flash_error'] = 'Penghapusan data hanya untuk Admin modul ini. Hubungi Admin/Super Admin.';
        redirect('admin/antrian/');
    }

$controller = new AntrianController();
$result = $controller->selesai((int)($_POST['id'] ?? 0));

if ($result['success']) {
    $_SESSION['flash_success'] = $result['message'];
} else {
    $_SESSION['flash_error'] = $result['message'];
}

$redirect = $_POST['redirect'] ?? 'antrian';
redirect("admin/{$redirect}/");
