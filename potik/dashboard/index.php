<?php
/**
 * PELITA - Workspace POTIK (dual-portal, terisolasi dari modul internal lain)
 * Ringkasan grafik, checklist 33 butir, log kegiatan PSV/QC, buku tamu mahasiswa, MoU.
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/PotikManager.php';
require_once CLASSES_PATH . '/UserManager.php';
require_once CLASSES_PATH . '/PiketPst.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/csrf.php';

require_module_role('potik', ['admin_potik', 'anggota_potik', 'dosen_mitra', 'agen_statistik', 'magang_potik', 'viewer']);

$potik = new PotikManager();
$userManager = new UserManager();
$piket = new PiketPst();
$db = Database::getInstance();
$e = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

$userLokus = user_potik_lokus();
$lokusAktif = $_GET['lokus'] ?? ($userLokus ?? 'UMJ');
if (!in_array($lokusAktif, PotikManager::LOKUS, true) || ($userLokus !== null && $lokusAktif !== $userLokus)) {
    $lokusAktif = $userLokus ?? 'UMJ';
}
$tahun = (int) ($_GET['tahun'] ?? date('Y'));
if ($tahun < 2024 || $tahun > 2030) {
    $tahun = (int) date('Y');
}
$tab = ($_GET['tab'] ?? 'checklist') === 'kegiatan' ? 'kegiatan' : 'checklist';

// ------------------------------------------------------------------
// Aksi POST (PRG) — seluruhnya divalidasi can_potik() di server
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $_SESSION['flash_error'] = 'Sesi telah berakhir. Silakan coba lagi.';
        redirect('potik/dashboard/?lokus=' . $lokusAktif . '&tahun=' . $tahun);
    }

    $aksi = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $anchor = 'checklist';
    $deny = static function (string $pesan) use (&$anchor): void {
        $_SESSION['flash_error'] = $pesan;
    };

    try {
        switch ($aksi) {
            case 'update_butir':
                $row = $db->fetch("SELECT lokus_kode FROM potik_checklist WHERE id = :id", ['id' => $id]);
                if ($row === null) {
                    throw new InvalidArgumentException('Butir tidak ditemukan.');
                }
                $statusBaru = (string) ($_POST['status_bukti'] ?? 'Belum');
                $izin = $statusBaru === 'Lengkap'
                    ? can_potik('set_lengkap', (string) $row['lokus_kode'])
                    : can_potik('update_butir', (string) $row['lokus_kode']);
                if (!$izin) {
                    $deny('Peran Anda tidak diizinkan mengubah butir ini (status Lengkap memerlukan agen/anggota/admin pada lokus terkait).');
                    break;
                }
                $potik->updateButir($id, [
                    'status_bukti' => $statusBaru,
                    'tautan_bukti' => $_POST['tautan_bukti'] ?? null,
                    'target_tanggal' => $_POST['target_tanggal'] ?? null,
                    'catatan' => $_POST['catatan'] ?? null,
                    'updated_by' => admin_id(),
                ]);
                $_SESSION['flash_success'] = 'Butir IPotik berhasil diperbarui.';
                break;

            case 'update_lokus':
                $kode = (string) ($_POST['kode_lokus'] ?? '');
                $anchor = 'mou';
                if (!can_potik('update_lokus', $kode)) {
                    $deny('Hanya Admin POTIK yang dapat mengubah status MoU/PKS.');
                    break;
                }
                $potik->updateLokus($kode, [
                    'status_mou' => $_POST['status_mou'] ?? 'Belum',
                    'nomor_mou' => $_POST['nomor_mou'] ?? null,
                    'berlaku_sampai' => $_POST['berlaku_sampai'] ?? null,
                    'pic_nama' => $_POST['pic_nama'] ?? null,
                    'catatan' => $_POST['catatan_mou'] ?? null,
                ]);
                $_SESSION['flash_success'] = 'Status MoU/PKS lokus berhasil diperbarui.';
                break;

            case 'simpan_kegiatan':
                $anchor = 'kegiatan';
                $tab = 'kegiatan';
                $lokusBaru = (string) ($_POST['lokus_kode'] ?? '');
                if ($id > 0) {
                    $existing = $potik->getKegiatan($id);
                    if ($existing === null) {
                        throw new InvalidArgumentException('Kegiatan tidak ditemukan.');
                    }
                    if (!can_potik('edit_kegiatan', (string) $existing['lokus_kode'])
                        || ($lokusBaru !== (string) $existing['lokus_kode'] && !can_potik('edit_kegiatan', $lokusBaru))) {
                        $deny('Peran Anda tidak diizinkan mengedit kegiatan pada lokus ini.');
                        break;
                    }
                    if ((string) ($_POST['status_psv'] ?? $existing['status_psv']) !== (string) $existing['status_psv']
                        && !can_potik('update_psv', (string) $existing['lokus_kode'])) {
                        $deny('Peran Anda tidak diizinkan mengubah status PSV.');
                        break;
                    }
                    if ((string) ($_POST['status_qc'] ?? $existing['status_qc']) !== (string) $existing['status_qc']
                        && !can_potik('update_qc', (string) $existing['lokus_kode'])) {
                        $deny('Hanya Admin POTIK yang dapat mengubah status QC.');
                        break;
                    }
                    $data = [
                        'lokus_kode' => $lokusBaru,
                        'tanggal_kegiatan' => $_POST['tanggal_kegiatan'] ?? null,
                        'jenis_kegiatan' => $_POST['jenis_kegiatan'] ?? '',
                        'judul_kegiatan' => $_POST['judul_kegiatan'] ?? '',
                        'jumlah_peserta' => $_POST['jumlah_peserta'] ?? 0,
                        'pic_nama' => $_POST['pic_nama'] ?? null,
                        'status_psv' => $_POST['status_psv'] ?? $existing['status_psv'],
                        'tanggal_ttd_laporan' => $_POST['tanggal_ttd_laporan'] ?? null,
                        'status_qc' => $_POST['status_qc'] ?? $existing['status_qc'],
                        'tautan_bukti' => $_POST['tautan_bukti'] ?? null,
                        'catatan' => $_POST['catatan'] ?? null,
                    ];
                    if (!can_potik('update_psv', (string) $existing['lokus_kode'])) {
                        unset($data['status_psv']);
                    }
                    if (!can_potik('update_qc', (string) $existing['lokus_kode'])) {
                        unset($data['status_qc']);
                    }
                    $potik->updateKegiatan($id, $data);
                    $_SESSION['flash_success'] = 'Kegiatan POTIK berhasil diperbarui.';
                } else {
                    if (!can_potik('create_kegiatan', $lokusBaru)) {
                        $deny('Peran Anda tidak diizinkan mencatat kegiatan pada lokus ini.');
                        break;
                    }
                    if ((string) ($_POST['status_qc'] ?? 'Belum QC') !== 'Belum QC' && !can_potik('update_qc', $lokusBaru)) {
                        $deny('Hanya Admin POTIK yang dapat menetapkan status QC.');
                        break;
                    }
                    if ((string) ($_POST['status_psv'] ?? 'Belum Entri') !== 'Belum Entri' && !can_potik('update_psv', $lokusBaru)) {
                        $deny('Peran Anda tidak diizinkan menetapkan status PSV.');
                        break;
                    }
                    $potik->createKegiatan([
                        'lokus_kode' => $lokusBaru,
                        'tanggal_kegiatan' => $_POST['tanggal_kegiatan'] ?? null,
                        'jenis_kegiatan' => $_POST['jenis_kegiatan'] ?? '',
                        'judul_kegiatan' => $_POST['judul_kegiatan'] ?? '',
                        'jumlah_peserta' => $_POST['jumlah_peserta'] ?? 0,
                        'pic_nama' => $_POST['pic_nama'] ?? null,
                        'status_psv' => can_potik('update_psv', $lokusBaru) ? ($_POST['status_psv'] ?? 'Belum Entri') : 'Belum Entri',
                        'tanggal_ttd_laporan' => $_POST['tanggal_ttd_laporan'] ?? null,
                        'status_qc' => can_potik('update_qc', $lokusBaru) ? ($_POST['status_qc'] ?? 'Belum QC') : 'Belum QC',
                        'tautan_bukti' => $_POST['tautan_bukti'] ?? null,
                        'catatan' => $_POST['catatan'] ?? null,
                        'created_by' => admin_id(),
                    ]);
                    $_SESSION['flash_success'] = 'Kegiatan POTIK berhasil dicatat.';
                }
                break;

            case 'hapus_kegiatan':
                $anchor = 'kegiatan';
                $tab = 'kegiatan';
                $existing = $potik->getKegiatan($id);
                if ($existing === null || !can_potik('delete_kegiatan', (string) $existing['lokus_kode'])) {
                    $deny('Hanya Admin POTIK yang dapat menghapus kegiatan.');
                    break;
                }
                $potik->deleteKegiatan($id);
                $_SESSION['flash_success'] = 'Kegiatan POTIK berhasil dihapus.';
                break;

            case 'verifikasi_kunjungan':
                $anchor = 'kunjungan';
                $rowKun = $db->fetch("SELECT lokus_kode FROM potik_kunjungan WHERE id = :id", ['id' => $id]);
                if ($rowKun === null || !can_potik('verify_kunjungan', (string) $rowKun['lokus_kode'])) {
                    $deny('Peran Anda tidak diizinkan memverifikasi kunjungan.');
                    break;
                }
                $agenId = (int) ($_POST['agen_user_id'] ?? 0);
                $potik->verifyKunjungan($id, (int) admin_id(), $agenId > 0 ? $agenId : null);
                $_SESSION['flash_success'] = 'Kunjungan berhasil diverifikasi.';
                break;

            default:
                $deny('Aksi tidak dikenal.');
        }
    } catch (Throwable $ex) {
        $_SESSION['flash_error'] = $ex->getMessage();
    }

    header('Location: ' . base_url('potik/dashboard/?tab=' . $tab . '&lokus=' . $lokusAktif . '&tahun=' . $tahun) . '#' . $anchor);
    exit;
}

// ------------------------------------------------------------------
// Data halaman
// ------------------------------------------------------------------
$banding = $potik->getPerbandinganLokus($tahun);
$lokusTampil = array_values(array_filter(
    PotikManager::LOKUS,
    fn($k) => can_potik('view', $k)
));
$checklist = $potik->getChecklist($lokusAktif, [
    'dimensi' => $_GET['dimensi'] ?? '',
    'status_bukti' => $_GET['status'] ?? '',
    'q' => $_GET['q'] ?? '',
], 1, 100);
$dimensiList = $potik->getDimensiList($lokusAktif);

$filterKegiatan = ['lokus_kode' => $lokusAktif, 'tahun' => $tahun, 'bulan' => (int) ($_GET['bulan'] ?? date('m')), 'q' => $_GET['keg_q'] ?? ''];
$kegiatan = $potik->getKegiatanFiltered($filterKegiatan, 1, 20);
$editKegiatan = isset($_GET['edit_kegiatan']) ? $potik->getKegiatan((int) $_GET['edit_kegiatan']) : null;
if ($editKegiatan !== null && $userLokus !== null && (string) $editKegiatan['lokus_kode'] !== $userLokus) {
    $editKegiatan = null;
}

$kunjungan = $potik->getKunjunganFiltered(['lokus_kode' => $lokusAktif], 1, 20);
$pegawaiPool = $piket->getPoolPiket();
$rosterAktif = [];
try {
    $rosterAktif = $userManager->getPotikPublicRoster($lokusAktif);
} catch (Throwable $ex) {
    $rosterAktif = [];
}

$canMoU = can_potik('update_lokus');
$canCreateKeg = can_potik('create_kegiatan', $lokusAktif);
$canEditKeg = can_potik('edit_kegiatan', $lokusAktif);
$canPSV = can_potik('update_psv', $lokusAktif);
$canQC = can_potik('update_qc', $lokusAktif);
$canUsers = can_potik('manage_users');
$maxBulan = 1;
foreach ($lokusTampil as $k) {
    $maxBulan = max($maxBulan, (int) max($banding['lokus'][$k]['kunjungan']['per_bulan'] ?? [0]), (int) max($banding['lokus'][$k]['kegiatan']['per_bulan'] ?? [0]));
}

$pageTitle = 'Workspace POTIK';
include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800"><i class="fa-solid fa-building-columns text-bps-blue mr-2"></i>Workspace Pojok Statistik</h1>
            <p class="text-slate-500"><?= $userLokus ? $e(PotikManager::LOKUS_NAMA[$userLokus]) : 'UM Jember &amp; ITS Mandala' ?> — checklist IPotik, kegiatan PSV/QC, dan buku tamu mahasiswa.</p>
        </div>
        <form method="GET" class="flex gap-2 items-end">
            <?php if ($userLokus === null): ?>
                <select name="lokus" class="border border-gray-300 rounded-xl px-3 py-2 bg-white text-sm" onchange="this.form.submit()">
                    <?php foreach (PotikManager::LOKUS as $lk): ?><option value="<?= $e($lk) ?>" <?= $lk === $lokusAktif ? 'selected' : '' ?>><?= $e(PotikManager::LOKUS_NAMA[$lk]) ?></option><?php endforeach; ?>
                </select>
            <?php endif; ?>
            <select name="tahun" class="border border-gray-300 rounded-xl px-3 py-2 bg-white text-sm" onchange="this.form.submit()">
                <?php foreach (range(2024, 2030) as $y): ?><option value="<?= $y ?>" <?= $y === $tahun ? 'selected' : '' ?>><?= $y ?></option><?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if ($canUsers): ?>
        <div class="bg-blue-50 border border-blue-200 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-bps-blue font-medium"><i class="fa-solid fa-users-gear mr-1"></i> Anda dapat mengelola akun POTIK (buat akun, atur peran per modul, angkat magang menjadi Agen Statistik, reset password).</p>
            <a href="<?= base_url('admin/users/') ?>" class="bg-bps-blue text-white px-4 py-2 rounded-xl text-sm font-semibold hover:bg-bps-dark">Manajemen User POTIK</a>
        </div>
    <?php endif; ?>

    <!-- Ringkasan & Grafik Perbandingan -->
    <section id="ringkasan" class="space-y-6">
        <h2 class="text-lg font-bold text-slate-800"><i class="fa-solid fa-chart-pie text-bps-blue mr-2"></i>Ringkasan &amp; Grafik Perbandingan <?= (int) $tahun ?></h2>
        <div class="grid md:grid-cols-2 gap-6">
            <?php foreach ($lokusTampil as $kode): $d = $banding['lokus'][$kode]; ?>
                <div class="bg-white rounded-2xl shadow-sm p-6 border-l-4 <?= $d['zona'] === 'Hijau' ? 'border-green-500' : ($d['zona'] === 'Kuning' ? 'border-yellow-500' : 'border-red-500') ?>">
                    <div class="flex items-start justify-between">
                        <div><p class="text-xs font-bold uppercase text-slate-400"><?= $e($kode) ?></p><h3 class="font-bold text-slate-800"><?= $e($d['nama_lokus']) ?></h3></div>
                        <div class="text-right"><p class="text-3xl font-black"><?=$e(number_format((float) $d['skor_total'], 2, ',', '.'))?></p><p class="text-xs text-slate-400">IPotik / 4,00 — Zona <?= $e($d['zona']) ?></p></div>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-2.5 mt-3 overflow-hidden"><div class="h-2.5 bg-bps-blue rounded-full" style="width:<?= min(100, (float) $d['persentase']) ?>%"></div></div>
                    <div class="grid grid-cols-2 gap-3 mt-4 text-sm">
                        <div class="bg-slate-50 rounded-xl p-3">Kunjungan terverifikasi<br><b><?= (int) $d['kunjungan']['terverifikasi'] ?></b> / <?= (int) $d['kunjungan']['total'] ?></div>
                        <div class="bg-slate-50 rounded-xl p-3">Kegiatan<br><b><?= (int) $d['kegiatan']['total'] ?></b> kegiatan</div>
                        <div class="bg-slate-50 rounded-xl p-3">Kepatuhan PSV<br><b><?= $e(number_format((float) $d['kegiatan']['persen_psv'], 1, ',', '.')) ?>%</b></div>
                        <div class="bg-slate-50 rounded-xl p-3">Lolos QC<br><b><?= $e(number_format((float) $d['kegiatan']['persen_qc'], 1, ',', '.')) ?>%</b></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="bg-white rounded-2xl shadow-sm p-6">
            <h3 class="font-bold text-slate-700 mb-4">Skor 5 Dimensi IPotik (UMJ vs ITSM)</h3>
            <div class="space-y-4">
                <?php foreach (PotikManager::DIMENSI as $dim): ?>
                    <div>
                        <p class="text-sm font-semibold text-slate-600 mb-1"><?= $e($dim) ?></p>
                        <?php foreach ($lokusTampil as $kode): $skorDim = (float) ($banding['dimensi'][$dim][$kode]['skor'] ?? 0); ?>
                            <div class="flex items-center gap-2 text-xs mb-1">
                                <span class="w-12 font-bold text-slate-500"><?= $e($kode) ?></span>
                                <div class="flex-1 bg-slate-100 rounded-full h-2.5 overflow-hidden"><div class="h-2.5 rounded-full <?= $kode === 'UMJ' ? 'bg-bps-blue' : 'bg-se-orange' ?>" style="width:<?= min(100, $skorDim / 4 * 100) ?>%"></div></div>
                                <span class="w-10 text-right font-semibold"><?= $e(number_format($skorDim, 2, ',', '.')) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm p-6">
            <h3 class="font-bold text-slate-700 mb-4">Tren Kunjungan &amp; Kegiatan per Bulan — <?= (int) $tahun ?></h3>
            <div class="flex items-end gap-2 h-44 border-b border-gray-200 pb-0">
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <div class="flex-1 flex items-end justify-center gap-0.5 h-full">
                        <?php foreach ($lokusTampil as $kode): $kv = (int) ($banding['lokus'][$kode]['kunjungan']['per_bulan'][$m] ?? 0); $kg = (int) ($banding['lokus'][$kode]['kegiatan']['per_bulan'][$m] ?? 0); ?>
                            <div title="<?= $e($kode) ?> <?= $e(get_nama_bulan($m)) ?>: <?= $kv ?> kunjungan, <?= $kg ?> kegiatan" class="w-2.5 rounded-t <?= $kode === 'UMJ' ? 'bg-bps-blue' : 'bg-se-orange' ?>" style="height:<?= max(2, round(($kv + $kg) / max(1, $maxBulan) * 100)) ?>%"></div>
                        <?php endforeach; ?>
                    </div>
                <?php endfor; ?>
            </div>
            <div class="flex gap-2 mt-2">
                <?php for ($m = 1; $m <= 12; $m++): ?><span class="flex-1 text-center text-[10px] text-slate-400"><?= $e(substr(get_nama_bulan($m), 0, 3)) ?></span><?php endfor; ?>
            </div>
            <p class="text-xs text-slate-400 mt-2">Bar Biru = UMJ, Bar Oranye = ITSM (tampilan hanya lokus yang boleh Anda lihat). Arahkan kursor pada bar untuk detail bulan.</p>
        </div>
    </section>

    <!-- Checklist 33 Butir -->
    <section id="checklist" class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 border-b flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-bold text-slate-700"><i class="fa-solid fa-list-check text-bps-blue mr-2"></i>Checklist 33 Butir — <?= $e(PotikManager::LOKUS_NAMA[$lokusAktif]) ?></h2>
            <form method="GET" class="flex gap-2 items-center">
                <input type="hidden" name="lokus" value="<?= $e($lokusAktif) ?>"><input type="hidden" name="tahun" value="<?= (int) $tahun ?>">
                <select name="dimensi" class="border border-gray-300 rounded-lg px-2 py-1.5 text-sm bg-white"><option value="">Semua dimensi</option><?php foreach ($dimensiList as $dim): ?><option value="<?= $e($dim) ?>" <?= ($_GET['dimensi'] ?? '') === $dim ? 'selected' : '' ?>><?= $e($dim) ?></option><?php endforeach; ?></select>
                <select name="status" class="border border-gray-300 rounded-lg px-2 py-1.5 text-sm bg-white"><option value="">Semua status</option><?php foreach (PotikManager::STATUS_BUKTI as $sb): ?><option value="<?= $e($sb) ?>" <?= ($_GET['status'] ?? '') === $sb ? 'selected' : '' ?>><?= $e($sb) ?></option><?php endforeach; ?></select>
                <input type="text" name="q" value="<?= $e($_GET['q'] ?? '') ?>" placeholder="Cari butir/aspek" class="border border-gray-300 rounded-lg px-2 py-1.5 text-sm">
                <button class="bg-bps-blue text-white px-3 py-1.5 rounded-lg text-sm"><i class="fa-solid fa-filter"></i></button>
            </form>
        </div>
        <div class="overflow-x-auto"><table class="w-full min-w-[980px]">
            <thead class="bg-gray-50"><tr><th class="px-3 py-3 text-left text-xs uppercase text-gray-500">No</th><th class="px-3 py-3 text-left text-xs uppercase text-gray-500">Butir</th><th class="px-3 py-3 text-left text-xs uppercase text-gray-500">Dimensi</th><th class="px-3 py-3 text-left text-xs uppercase text-gray-500">Status</th><th class="px-3 py-3 text-left text-xs uppercase text-gray-500">Pembaruan</th></tr></thead>
            <tbody class="divide-y">
            <?php if (!$checklist): ?><tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Tidak ada butir pada filter ini.</td></tr><?php endif; ?>
            <?php foreach ($checklist as $butir): $canButir = can_potik('update_butir', $lokusAktif); $canLengkap = can_potik('set_lengkap', $lokusAktif); ?>
                <tr class="hover:bg-gray-50 align-top">
                    <td class="px-3 py-3 text-sm font-bold"><?= (int) $butir['no_butir'] ?></td>
                    <td class="px-3 py-3 text-sm max-w-[320px]"><?= $e($butir['butir_penilaian']) ?><div class="text-xs text-slate-400"><?= $e($butir['aspek'] ?? '-') ?></div></td>
                    <td class="px-3 py-3 text-sm"><?= $e($butir['dimensi'] ?? '-') ?></td>
                    <td class="px-3 py-3"><span class="px-2 py-1 rounded-full text-xs font-semibold <?= $butir['status_bukti'] === 'Lengkap' ? 'bg-green-100 text-green-700' : ($butir['status_bukti'] === 'Sebagian' ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700') ?>"><?= $e($butir['status_bukti']) ?></span></td>
                    <td class="px-3 py-3">
                        <?php if ($canButir): ?>
                            <form method="POST" class="grid grid-cols-2 gap-2">
                                <?= csrf_field() ?><input type="hidden" name="aksi" value="update_butir"><input type="hidden" name="id" value="<?= (int) $butir['id'] ?>">
                                <select name="status_bukti" class="border border-gray-300 rounded px-2 py-1 text-xs bg-white">
                                    <?php foreach (PotikManager::STATUS_BUKTI as $sb): $dis = ($sb === 'Lengkap' && !$canLengkap) ? 'disabled' : ''; ?>
                                        <option value="<?= $e($sb) ?>" <?= $butir['status_bukti'] === $sb ? 'selected' : '' ?> <?= $dis ?>><?= $e($sb) ?><?= $dis ? ' (memerlukan Agen/Anggota/Admin)' : '' ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="bg-bps-blue text-white px-2 py-1 rounded text-xs font-semibold">Simpan</button>
                                <input type="text" name="tautan_bukti" value="<?= $e($butir['tautan_bukti'] ?? '') ?>" placeholder="Tautan bukti" class="border border-gray-300 rounded px-2 py-1 text-xs col-span-2">
                                <input type="date" name="target_tanggal" value="<?= $e($butir['target_tanggal'] ?? '') ?>" class="border border-gray-300 rounded px-2 py-1 text-xs">
                                <input type="text" name="catatan" value="<?= $e($butir['catatan'] ?? '') ?>" placeholder="Catatan" class="border border-gray-300 rounded px-2 py-1 text-xs">
                            </form>
                        <?php else: ?>
                            <span class="text-xs text-slate-400">Read-only untuk peran Anda.</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>

    <!-- Log Kegiatan & PSV/QC -->
    <section id="kegiatan" class="space-y-4">
        <h2 class="text-lg font-bold text-slate-800"><i class="fa-solid fa-clipboard-list text-bps-blue mr-2"></i>Log Kegiatan &amp; PSV/QC — <?= $e(PotikManager::LOKUS_NAMA[$lokusAktif]) ?></h2>
        <?php if ($canCreateKeg || $editKegiatan): ?>
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h3 class="font-bold text-slate-700 mb-4"><?= $editKegiatan ? 'Ubah Kegiatan #' . (int) $editKegiatan['id'] : 'Catat Kegiatan Baru' ?></h3>
                <form method="POST" class="grid md:grid-cols-4 gap-4">
                    <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan_kegiatan"><input type="hidden" name="id" value="<?= $editKegiatan ? (int) $editKegiatan['id'] : 0 ?>">
                    <div><label class="block text-sm font-semibold text-slate-600 mb-1">Lokus</label>
                        <select name="lokus_kode" class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-white" <?= $userLokus ? 'disabled' : '' ?>>
                            <?php foreach ($lokusTampil as $lk): ?><option value="<?= $e($lk) ?>" <?= (($editKegiatan['lokus_kode'] ?? $lokusAktif) === $lk) ? 'selected' : '' ?>><?= $e(PotikManager::LOKUS_NAMA[$lk]) ?></option><?php endforeach; ?>
                        </select>
                        <?php if ($userLokus): ?><input type="hidden" name="lokus_kode" value="<?= $e($userLokus) ?>"><?php endif; ?>
                    </div>
                    <div><label class="block text-sm font-semibold text-slate-600 mb-1">Tanggal Kegiatan *</label><input type="date" name="tanggal_kegiatan" required value="<?= $e($editKegiatan['tanggal_kegiatan'] ?? date('Y-m-d')) ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2"></div>
                    <div><label class="block text-sm font-semibold text-slate-600 mb-1">Jenis</label><select name="jenis_kegiatan" class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-white"><?php foreach (PotikManager::JENIS_KEGIATAN as $jk): ?><option value="<?= $e($jk) ?>" <?= (($editKegiatan['jenis_kegiatan'] ?? '') === $jk) ? 'selected' : '' ?>><?= $e($jk) ?></option><?php endforeach; ?></select></div>
                    <div><label class="block text-sm font-semibold text-slate-600 mb-1">Judul *</label><input type="text" name="judul_kegiatan" required value="<?= $e($editKegiatan['judul_kegiatan'] ?? '') ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2"></div>
                    <div><label class="block text-sm font-semibold text-slate-600 mb-1">Peserta</label><input type="number" min="0" name="jumlah_peserta" value="<?= (int) ($editKegiatan['jumlah_peserta'] ?? 0) ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2"></div>
                    <div><label class="block text-sm font-semibold text-slate-600 mb-1">PIC</label><select name="pic_nama" class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-white"><option value="">-</option><?php foreach ($pegawaiPool as $p): ?><option value="<?= $e($p['nama']) ?>" <?= (($editKegiatan['pic_nama'] ?? '') === $p['nama']) ? 'selected' : '' ?>>#<?= (int) $p['no_pool'] ?> · <?= $e($p['nama']) ?></option><?php endforeach; ?></select></div>
                    <div><label class="block text-sm font-semibold text-slate-600 mb-1">Status PSV <?= $canPSV ? '' : '(read-only)' ?></label><select name="status_psv" class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-white" <?= $canPSV ? '' : 'disabled' ?>><?php foreach (PotikManager::STATUS_PSV as $sp): ?><option value="<?= $e($sp) ?>" <?= (($editKegiatan['status_psv'] ?? 'Belum Entri') === $sp) ? 'selected' : '' ?>><?= $e($sp) ?></option><?php endforeach; ?></select></div>
                    <div><label class="block text-sm font-semibold text-slate-600 mb-1">Status QC <?= $canQC ? '' : '(Admin POTIK)' ?></label><select name="status_qc" class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-white" <?= $canQC ? '' : 'disabled' ?>><?php foreach (PotikManager::STATUS_QC as $sq): ?><option value="<?= $e($sq) ?>" <?= (($editKegiatan['status_qc'] ?? 'Belum QC') === $sq) ? 'selected' : '' ?>><?= $e($sq) ?></option><?php endforeach; ?></select></div>
                    <div><label class="block text-sm font-semibold text-slate-600 mb-1">Tanggal TTD Laporan</label><input type="date" name="tanggal_ttd_laporan" value="<?= $e($editKegiatan['tanggal_ttd_laporan'] ?? '') ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2"></div>
                    <div><label class="block text-sm font-semibold text-slate-600 mb-1">Tautan Bukti</label><input type="text" name="tautan_bukti" value="<?= $e($editKegiatan['tautan_bukti'] ?? '') ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2"></div>
                    <div class="md:col-span-2"><label class="block text-sm font-semibold text-slate-600 mb-1">Catatan</label><input type="text" name="catatan" value="<?= $e($editKegiatan['catatan'] ?? '') ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2"></div>
                    <div class="flex items-end"><button class="bg-bps-blue text-white px-5 py-2.5 rounded-xl font-semibold hover:bg-bps-dark w-full">Simpan Kegiatan</button></div>
                </form>
            </div>
        <?php endif; ?>
        <div class="bg-white rounded-2xl shadow-sm overflow-hidden"><div class="overflow-x-auto"><table class="w-full min-w-[900px]">
            <thead class="bg-gray-50"><tr><th class="px-3 py-3 text-left text-xs uppercase text-gray-500">Tanggal</th><th class="px-3 py-3 text-left text-xs uppercase text-gray-500">Kegiatan</th><th class="px-3 py-3 text-left text-xs uppercase text-gray-500">PSV / QC</th><th class="px-3 py-3 text-left text-xs uppercase text-gray-500">Aksi</th></tr></thead>
            <tbody class="divide-y">
            <?php if (!$kegiatan): ?><tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">Belum ada kegiatan.</td></tr><?php endif; ?>
            <?php foreach ($kegiatan as $keg): ?>
                <tr class="hover:bg-gray-50 align-top">
                    <td class="px-3 py-3 text-sm"><?= $e(format_tanggal((string) $keg['tanggal_kegiatan'], 'd/m/Y')) ?></td>
                    <td class="px-3 py-3 text-sm"><b><?= $e($keg['judul_kegiatan']) ?></b><div class="text-xs text-slate-400"><?= $e($keg['jenis_kegiatan']) ?> · <?= (int) $keg['jumlah_peserta'] ?> peserta · PIC <?= $e($keg['pic_nama'] ?? '-') ?></div></td>
                    <td class="px-3 py-3 text-sm"><span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100"><?= $e($keg['status_psv']) ?></span> <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100"><?= $e($keg['status_qc']) ?></span><div class="text-xs text-slate-400 mt-1">TTD: <?= !empty($keg['tanggal_ttd_laporan']) ? $e(format_tanggal((string) $keg['tanggal_ttd_laporan'], 'd/m/Y')) : '-' ?></div></td>
                    <td class="px-3 py-3"><div class="flex gap-1">
                        <?php if (can_potik('edit_kegiatan', (string) $keg['lokus_kode'])): ?><a href="?lokus=<?= $e($lokusAktif) ?>&tahun=<?= (int) $tahun ?>&tab=kegiatan&edit_kegiatan=<?= (int) $keg['id'] ?>#kegiatan" class="bg-bps-blue text-white px-2.5 py-1 rounded-lg text-xs">Ubah</a><?php endif; ?>
                        <?php if (can_potik('delete_kegiatan', (string) $keg['lokus_kode'])): ?>
                            <form method="POST" onsubmit="return confirm('Hapus kegiatan ini?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus_kegiatan"><input type="hidden" name="id" value="<?= (int) $keg['id'] ?>"><button class="bg-red-400 text-white px-2.5 py-1 rounded-lg text-xs hover:bg-red-600">Hapus</button></form>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div></div>
    </section>

    <!-- Buku Tamu Mahasiswa -->
    <section id="kunjungan" class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 border-b"><h2 class="font-bold text-slate-700"><i class="fa-solid fa-book-open text-bps-blue mr-2"></i>Buku Tamu Mahasiswa — <?= $e(PotikManager::LOKUS_NAMA[$lokusAktif]) ?></h2></div>
        <div class="overflow-x-auto"><table class="w-full min-w-[900px]">
            <thead class="bg-gray-50"><tr><th class="px-3 py-3 text-left text-xs uppercase text-gray-500">Tanggal / Pengunjung</th><th class="px-3 py-3 text-left text-xs uppercase text-gray-500">Layanan</th><th class="px-3 py-3 text-left text-xs uppercase text-gray-500">Agen</th><th class="px-3 py-3 text-left text-xs uppercase text-gray-500">Verifikasi</th></tr></thead>
            <tbody class="divide-y">
            <?php if (!$kunjungan): ?><tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">Belum ada kunjungan tercatat.</td></tr><?php endif; ?>
            <?php foreach ($kunjungan as $kun): ?>
                <tr class="hover:bg-gray-50 align-top">
                    <td class="px-3 py-3 text-sm"><b><?= $e($kun['nama_pengunjung']) ?></b><div class="text-xs text-slate-400"><?= $e($kun['tanggal_kunjungan']) ?> · <?= $e($kun['status_pengunjung']) ?> · <?= $e($kun['prodi_instansi'] ?? '-') ?></div></td>
                    <td class="px-3 py-3 text-sm"><?= $e($kun['jenis_layanan']) ?><div class="text-xs text-slate-400"><?= $e($kun['topik']) ?></div></td>
                    <td class="px-3 py-3 text-sm"><?= $e($kun['agen_nama'] ?? 'Belum ditentukan') ?></td>
                    <td class="px-3 py-3 text-sm">
                        <?php if (($kun['status_verifikasi'] ?? '') === 'Terverifikasi'): ?>
                            <span class="px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">Terverifikasi</span><div class="text-xs text-slate-400 mt-1">oleh <?= $e($kun['verifier_nama'] ?? '-') ?></div>
                        <?php elseif (can_potik('verify_kunjungan', (string) $kun['lokus_kode'])): ?>
                            <form method="POST" class="flex gap-2 items-center"><?= csrf_field() ?><input type="hidden" name="aksi" value="verifikasi_kunjungan"><input type="hidden" name="id" value="<?= (int) $kun['id'] ?>">
                                <select name="agen_user_id" class="border border-gray-300 rounded px-2 py-1 text-xs bg-white"><option value="">Agen: belum ditentukan</option><?php foreach ($rosterAktif as $p): if (($p['role'] ?? '') === 'agen_statistik'): ?><option value="<?= (int) $p['id'] ?>" <?= (int) ($kun['agen_user_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>><?= $e($p['nama']) ?></option><?php endif; endforeach; ?></select>
                                <button class="bg-se-teal text-white px-2.5 py-1 rounded-lg text-xs font-semibold">Verifikasi</button>
                            </form>
                        <?php else: ?>
                            <span class="px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700">Menunggu Verifikasi</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
    </section>

    <!-- Status MoU -->
    <section id="mou" class="bg-white rounded-2xl shadow-sm p-6">
        <h2 class="font-bold text-slate-700 mb-4"><i class="fa-solid fa-file-contract text-bps-blue mr-2"></i>Status MoU/PKS</h2>
        <div class="grid md:grid-cols-2 gap-4">
            <?php foreach ($potik->getLokusList() as $lokus): if (!can_potik('view', (string) $lokus['kode_lokus'])) continue; ?>
                <div class="border border-gray-200 rounded-2xl p-4">
                    <p class="font-bold text-slate-800"><?= $e($lokus['nama_lokus']) ?> <span class="text-xs text-slate-400">(<?= $e($lokus['kode_lokus']) ?>)</span></p>
                    <p class="text-sm text-slate-600 mt-1">Status: <b><?= $e($lokus['status_mou']) ?></b> · Nomor: <?= $e($lokus['nomor_mou'] ?? '-') ?> · Berlaku sampai: <?= !empty($lokus['berlaku_sampai']) ? $e(format_tanggal((string) $lokus['berlaku_sampai'], 'd/m/Y')) : '-' ?> · PIC: <?= $e($lokus['pic_nama'] ?? '-') ?></p>
                    <?php if ($canMoU): ?>
                        <form method="POST" class="grid grid-cols-2 gap-2 mt-3">
                            <?= csrf_field() ?><input type="hidden" name="aksi" value="update_lokus"><input type="hidden" name="kode_lokus" value="<?= $e($lokus['kode_lokus']) ?>">
                            <select name="status_mou" class="border border-gray-300 rounded px-2 py-1.5 text-sm bg-white"><?php foreach (PotikManager::STATUS_MOU as $sm): ?><option value="<?= $e($sm) ?>" <?= ($lokus['status_mou'] ?? '') === $sm ? 'selected' : '' ?>><?= $e($sm) ?></option><?php endforeach; ?></select>
                            <input type="text" name="nomor_mou" value="<?= $e($lokus['nomor_mou'] ?? '') ?>" placeholder="Nomor MoU" class="border border-gray-300 rounded px-2 py-1.5 text-sm">
                            <input type="date" name="berlaku_sampai" value="<?= $e($lokus['berlaku_sampai'] ?? '') ?>" class="border border-gray-300 rounded px-2 py-1.5 text-sm">
                            <input type="text" name="pic_nama" value="<?= $e($lokus['pic_nama'] ?? '') ?>" placeholder="PIC" class="border border-gray-300 rounded px-2 py-1.5 text-sm">
                            <input type="text" name="catatan_mou" value="<?= $e($lokus['catatan'] ?? '') ?>" placeholder="Catatan" class="border border-gray-300 rounded px-2 py-1.5 text-sm col-span-2">
                            <button class="bg-bps-blue text-white px-3 py-2 rounded-lg text-sm font-semibold col-span-2">Simpan MoU</button>
                        </form>
                    <?php else: ?>
                        <p class="text-xs text-slate-400 mt-2">Pengelolaan MoU hanya untuk Admin POTIK.</p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
