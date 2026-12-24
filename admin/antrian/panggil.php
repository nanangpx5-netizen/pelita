<?php
/**
 * PELITA - Panggil Antrian Handler
 * POST-only action endpoint
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/Antrian.php';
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
$model = new Antrian();

if (!empty($_POST['id'])) {
    $antrian = $model->getById((int) $_POST['id']);
    if ($antrian && $antrian['status'] === 'menunggu') {
        $ok = $model->panggil($antrian['id']);
        if ($ok) {
            $_SESSION['flash_success'] = "Nomor {$antrian['nomor_antrian']} dipanggil.";
        } else {
            $_SESSION['flash_error'] = 'Gagal memanggil antrian.';
        }
    } else {
        $_SESSION['flash_error'] = 'Antrian tidak valid atau sudah dipanggil.';
    }
} elseif (!empty($_POST['kode_layanan'])) {
    $result = $controller->panggilBerikutnya($_POST['kode_layanan']);
    if ($result['success']) {
        $_SESSION['flash_success'] = $result['message'];
    } else {
        $_SESSION['flash_error'] = $result['message'];
    }
}

$redirect = $_POST['redirect'] ?? 'antrian';
redirect("admin/{$redirect}/");
