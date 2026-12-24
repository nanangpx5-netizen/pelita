<?php
/**
 * PELITA - Ekspor CSV Rekap MPH & SLA Bulanan PST
 * @version 1.0.0
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/MphReporter.php';
require_once INCLUDES_PATH . '/auth.php';

require_login();
$currentModule = 'mph';
require_module_role('mph');

$tahun = (int) ($_GET['tahun'] ?? date('Y'));
$bulan = (int) ($_GET['bulan'] ?? date('m'));

if ($tahun < 2000 || $tahun > 2100) {
    $tahun = (int) date('Y');
}
if ($bulan < 1 || $bulan > 12) {
    $bulan = (int) date('m');
}

try {
    $mph = new MphReporter();
    $csv = $mph->exportCsvRekapBulanan($tahun, $bulan);
} catch (Throwable $e) {
    http_response_code(400);
    echo 'Gagal membuat rekap: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    exit;
}

$filename = sprintf('mph-pst-%04d-%02d.csv', $tahun, $bulan);

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($csv));
header('Cache-Control: no-store, no-cache');
header('Pragma: no-cache');

echo $csv;
exit;
