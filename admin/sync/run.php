<?php
/**
 * PELITA - Manual Sync Trigger (POST only)
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/SyncManager.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/csrf.php';

require_login();
$currentModule = 'sync';
require_module_role('sync');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . base_url('admin/sync/'));
    exit;
}

if (!validate_csrf()) {
    $_SESSION['flash_error'] = 'Sesi telah berakhir. Silakan coba lagi.';
    header('Location: ' . base_url('admin/sync/'));
    exit;
}

if (!can_mutate_module('sync')) {
    $_SESSION['flash_error'] = 'Akun Anda hanya memiliki akses baca (viewer) pada modul ini.';
    header('Location: ' . base_url('admin/sync/'));
    exit;
}

try {
    $manager = new SyncManager();
    $result = $manager->sync();
    $_SESSION['sync_result'] = $result;
} catch (Exception $e) {
    $_SESSION['sync_result'] = [
        'status' => false,
        'message' => $e->getMessage()
    ];
}

header('Location: ' . base_url('admin/sync/'));
exit;
