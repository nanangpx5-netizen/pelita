<?php
/**
 * PELITA - Admin POTIK (Pojok Statistik)
 * 2 lokus (UM Jember & ITS Mandala), 33 butir IPotik, kalkulator skor,
 * log kegiatan, PSV, dan QC tanggal TTD laporan.
 * @version 1.0.0
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/PiketPst.php';
require_once CLASSES_PATH . '/PotikManager.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/csrf.php';

require_login();
$currentModule = 'potik';
require_module_role('potik');

$potik = new PotikManager();
$piket = new PiketPst();
$pegawaiPool = $piket->getPoolPiket();

$tab = ($_GET['tab'] ?? 'checklist') === 'kegiatan' ? 'kegiatan' : 'checklist';
$lokusAktif = $_GET['lokus'] ?? 'UMJ';
if (!in_array($lokusAktif, PotikManager::LOKUS, true)) {
    $lokusAktif = 'UMJ';
}
$bulan = (int) ($_GET['bulan'] ?? date('m'));
$tahun = (int) ($_GET['tahun'] ?? date('Y'));
if ($bulan < 1 || $bulan > 12) {
    $bulan = (int) date('m');
}
if ($tahun < 2026 || $tahun > 2027) {
    $tahun = in_array((int) date('Y'), [2026, 2027], true) ? (int) date('Y') : 2026;
}

// ------------------------------------------------------------------
// Aksi POST (PRG)
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $_SESSION['flash_error'] = 'Sesi telah berakhir. Silakan coba lagi.';
        redirect('admin/potik/');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    try {
        // Validasi izin per aksi POTIK (server-side, sebelum mutasi apa pun).
        if ($aksi === 'update_butir') {
            $rowButir = Database::getInstance()->fetch("SELECT lokus_kode FROM potik_checklist WHERE id = :id", ['id' => $id]);
            if ($rowButir === null) {
                throw new InvalidArgumentException('Butir tidak ditemukan.');
            }
            $izin = ($_POST['status_bukti'] ?? '') === 'Lengkap'
                ? can_potik('set_lengkap', (string) $rowButir['lokus_kode'])
                : can_potik('update_butir', (string) $rowButir['lokus_kode']);
            if (!$izin) {
                throw new InvalidArgumentException('Peran Anda tidak diizinkan mengubah butir ini.');
            }
        } elseif ($aksi === 'update_lokus') {
            if (!can_potik('update_lokus', (string) ($_POST['kode_lokus'] ?? ''))) {
                throw new InvalidArgumentException('Hanya Admin POTIK yang dapat mengubah status MoU/PKS.');
            }
        } elseif ($aksi === 'simpan_kegiatan') {
            $lokusPost = (string) ($_POST['lokus_kode'] ?? '');
            if ($id > 0) {
                $existing = $potik->getKegiatan($id);
                if ($existing === null) {
                    throw new InvalidArgumentException('Kegiatan tidak ditemukan.');
                }
                if (!can_potik('edit_kegiatan', (string) $existing['lokus_kode'])) {
                    throw new InvalidArgumentException('Peran Anda tidak diizinkan mengedit kegiatan pada lokus ini.');
                }
                if ((string) ($_POST['status_psv'] ?? $existing['status_psv']) !== (string) $existing['status_psv'] && !can_potik('update_psv', (string) $existing['lokus_kode'])) {
                    throw new InvalidArgumentException('Peran Anda tidak diizinkan mengubah status PSV.');
                }
                if ((string) ($_POST['status_qc'] ?? $existing['status_qc']) !== (string) $existing['status_qc'] && !can_potik('update_qc', (string) $existing['lokus_kode'])) {
                    throw new InvalidArgumentException('Hanya Admin POTIK yang dapat mengubah status QC.');
                }
            } else {
                if (!can_potik('create_kegiatan', $lokusPost)) {
                    throw new InvalidArgumentException('Peran Anda tidak diizinkan mencatat kegiatan pada lokus ini.');
                }
                if ((string) ($_POST['status_qc'] ?? 'Belum QC') !== 'Belum QC' && !can_potik('update_qc', $lokusPost)) {
                    throw new InvalidArgumentException('Hanya Admin POTIK yang dapat menetapkan status QC.');
                }
                if ((string) ($_POST['status_psv'] ?? 'Belum Entri') !== 'Belum Entri' && !can_potik('update_psv', $lokusPost)) {
                    throw new InvalidArgumentException('Peran Anda tidak diizinkan menetapkan status PSV.');
                }
            }
        } elseif ($aksi === 'hapus_kegiatan') {
            $existing = $potik->getKegiatan($id);
            if ($existing === null || !can_potik('delete_kegiatan', (string) $existing['lokus_kode'])) {
                throw new InvalidArgumentException('Hanya Admin POTIK yang dapat menghapus kegiatan.');
            }
        }

        switch ($aksi) {
            case 'update_butir':
                $potik->updateButir($id, [
                    'status_bukti' => $_POST['status_bukti'] ?? 'Belum',
                    'tautan_bukti' => $_POST['tautan_bukti'] ?? null,
                    'target_tanggal' => $_POST['target_tanggal'] ?? null,
                    'catatan' => $_POST['catatan'] ?? null,
                ]);
                $_SESSION['flash_success'] = 'Butir IPotik berhasil diperbarui.';
                break;

            case 'update_lokus':
                $potik->updateLokus((string) ($_POST['kode_lokus'] ?? ''), [
                    'status_mou' => $_POST['status_mou'] ?? 'Belum',
                    'nomor_mou' => $_POST['nomor_mou'] ?? null,
                    'berlaku_sampai' => $_POST['berlaku_sampai'] ?? null,
                    'pic_nama' => $_POST['pic_nama'] ?? null,
                    'catatan' => $_POST['catatan_mou'] ?? null,
                ]);
                $_SESSION['flash_success'] = 'Status MoU/PKS lokus berhasil diperbarui.';
                break;

            case 'simpan_kegiatan':
                $dataKegiatan = [
                    'lokus_kode' => $_POST['lokus_kode'] ?? '',
                    'tanggal_kegiatan' => $_POST['tanggal_kegiatan'] ?? null,
                    'jenis_kegiatan' => $_POST['jenis_kegiatan'] ?? '',
                    'judul_kegiatan' => $_POST['judul_kegiatan'] ?? '',
                    'jumlah_peserta' => $_POST['jumlah_peserta'] ?? 0,
                    'pic_nama' => $_POST['pic_nama'] ?? null,
                    'status_psv' => $_POST['status_psv'] ?? 'Belum Entri',
                    'tanggal_ttd_laporan' => $_POST['tanggal_ttd_laporan'] ?? null,
                    'status_qc' => $_POST['status_qc'] ?? 'Belum QC',
                    'tautan_bukti' => $_POST['tautan_bukti'] ?? null,
                    'catatan' => $_POST['catatan'] ?? null,
                ];

                if ($id > 0) {
                    $potik->updateKegiatan($id, $dataKegiatan);
                    $_SESSION['flash_success'] = 'Kegiatan POTIK berhasil diperbarui.';
                } else {
                    $newId = $potik->createKegiatan($dataKegiatan);
                    $_SESSION['flash_success'] = 'Kegiatan POTIK berhasil dicatat (ID ' . $newId . ').';
                }
                break;

            case 'hapus_kegiatan':
                $potik->deleteKegiatan($id);
                $_SESSION['flash_success'] = 'Kegiatan POTIK berhasil dihapus.';
                break;
        }
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }

    $back = http_build_query([
        'tab' => $tab,
        'lokus' => $lokusAktif,
        'bulan' => $bulan,
        'tahun' => $tahun,
    ]);
    redirect('admin/potik/?' . $back);
}

// ------------------------------------------------------------------
// Data halaman
// ------------------------------------------------------------------
$ringkasanLokus = $potik->getRingkasanLokus();

$filterChecklist = [
    'dimensi' => $_GET['dimensi'] ?? '',
    'status_bukti' => $_GET['status'] ?? '',
    'q' => $_GET['q'] ?? '',
];
$checklist = $potik->getChecklist($lokusAktif, $filterChecklist, 1, 100);
$dimensiList = $potik->getDimensiList($lokusAktif);

$filterKegiatan = [
    'lokus_kode' => $_GET['keg_lokus'] ?? '',
    'status_psv' => $_GET['psv'] ?? '',
    'status_qc' => $_GET['qc'] ?? '',
    'tahun' => $tahun,
    'bulan' => $bulan,
    'q' => $_GET['keg_q'] ?? '',
];
$pageKegiatan = max(1, (int) ($_GET['page'] ?? 1));
$kegiatan = $potik->getKegiatanFiltered($filterKegiatan, $pageKegiatan);
$totalKegiatan = $potik->getTotalKegiatan($filterKegiatan);
$totalPagesKegiatan = (int) ceil($totalKegiatan / ITEMS_PER_PAGE);
$editKegiatan = isset($_GET['edit_kegiatan']) ? $potik->getKegiatan((int) $_GET['edit_kegiatan']) : null;

$queryChecklist = http_build_query(array_filter([
    'tab' => 'checklist',
    'lokus' => $lokusAktif,
    'dimensi' => $filterChecklist['dimensi'],
    'status' => $filterChecklist['status_bukti'],
    'q' => $filterChecklist['q'],
]));

$queryKegiatan = http_build_query(array_filter([
    'tab' => 'kegiatan',
    'bulan' => $bulan,
    'tahun' => $tahun,
    'keg_lokus' => $filterKegiatan['lokus_kode'],
    'psv' => $filterKegiatan['status_psv'],
    'qc' => $filterKegiatan['status_qc'],
    'keg_q' => $filterKegiatan['q'],
]));

$zonaClass = [
    'Hijau' => 'border-green-500 text-green-600',
    'Kuning' => 'border-yellow-500 text-yellow-600',
    'Merah' => 'border-red-500 text-red-600',
];

$pageTitle = 'POTIK (2 Lokus)';

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800"><i class="fa-solid fa-building-columns text-bps-blue mr-2"></i>POTIK (2 Lokus)</h1>
            <p class="text-slate-500">Pojok Statistik UM Jember &amp; ITS Mandala - 33 butir IPotik, skor 0-4, log kegiatan dan QC.</p>
        </div>
        <div class="flex gap-2">
            <a href="?tab=checklist&lokus=<?= $lokusAktif ?>" class="px-4 py-2 rounded-xl text-sm font-semibold <?= $tab === 'checklist' ? 'bg-bps-blue text-white' : 'bg-white text-slate-600 border border-gray-200 hover:bg-gray-50' ?>">
                <i class="fa-solid fa-list-check mr-1"></i> Checklist IPotik
            </a>
            <a href="?tab=kegiatan&bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="px-4 py-2 rounded-xl text-sm font-semibold <?= $tab === 'kegiatan' ? 'bg-bps-blue text-white' : 'bg-white text-slate-600 border border-gray-200 hover:bg-gray-50' ?>">
                <i class="fa-solid fa-clipboard-list mr-1"></i> Log Kegiatan &amp; QC
            </a>
        </div>
    </div>

    <!-- Kartu Skor 2 Lokus -->
    <div class="grid md:grid-cols-2 gap-6">
        <?php foreach ($ringkasanLokus as $lokus): ?>
            <div class="bg-white rounded-2xl shadow-sm p-6 border-l-4 <?= $zonaClass[$lokus['zona']] ?? 'border-slate-400' ?>">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400"><?= sanitize($lokus['lokus_kode']) ?></p>
                        <h3 class="text-lg font-bold text-slate-800"><?= sanitize($lokus['nama_lokus']) ?></h3>
                    </div>
                    <div class="text-right">
                        <p class="text-3xl font-black <?= $zonaClass[$lokus['zona']] ?? 'text-slate-600' ?>"><?= number_format($lokus['skor_total'], 2, ',', '.') ?></p>
                        <p class="text-xs text-slate-400">dari 4,00</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 mt-3">
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold <?= $lokus['zona'] === 'Hijau' ? 'bg-green-100 text-green-700' : ($lokus['zona'] === 'Kuning' ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700') ?>">
                        Zona <?= sanitize($lokus['zona']) ?>
                    </span>
                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold <?= $lokus['status_mou'] === 'Aktif' ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-700' ?>">
                        MoU/PKS: <?= sanitize($lokus['status_mou']) ?>
                    </span>
                    <span class="text-xs text-slate-400"><?= $lokus['persentase'] ?>% kesiapan</span>
                </div>

                <div class="w-full bg-slate-100 rounded-full h-2.5 mt-3 overflow-hidden">
                    <div class="h-2.5 rounded-full <?= $lokus['zona'] === 'Hijau' ? 'bg-green-500' : ($lokus['zona'] === 'Kuning' ? 'bg-yellow-500' : 'bg-red-400') ?>" style="width: <?= min(100, $lokus['persentase']) ?>%"></div>
                </div>

                <div class="flex gap-4 mt-3 text-xs text-slate-500">
                    <span><b class="text-green-600"><?= $lokus['lengkap'] ?></b> Lengkap</span>
                    <span><b class="text-yellow-600"><?= $lokus['sebagian'] ?></b> Sebagian</span>
                    <span><b class="text-red-500"><?= $lokus['belum'] ?></b> Belum</span>
                    <span><?= $lokus['jumlah_butir'] ?> butir</span>
                </div>

                <details class="mt-3">
                    <summary class="cursor-pointer text-xs font-semibold text-bps-blue hover:underline">Kelola MoU/PKS</summary>
                    <form method="POST" action="" class="grid grid-cols-2 gap-2 mt-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="update_lokus">
                        <input type="hidden" name="kode_lokus" value="<?= sanitize($lokus['lokus_kode']) ?>">
                        <select name="status_mou" class="border border-gray-300 rounded px-2 py-1 text-xs">
                            <?php foreach (PotikManager::STATUS_MOU as $sm): ?>
                                <option value="<?= sanitize($sm) ?>" <?= $lokus['status_mou'] === $sm ? 'selected' : '' ?>><?= sanitize($sm) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="nomor_mou" value="<?= sanitize($lokus['nomor_mou'] ?? '') ?>" placeholder="Nomor MoU/PKS" class="border border-gray-300 rounded px-2 py-1 text-xs">
                        <input type="date" name="berlaku_sampai" value="<?= sanitize($lokus['berlaku_sampai'] ?? '') ?>" class="border border-gray-300 rounded px-2 py-1 text-xs">
                        <input type="text" name="pic_nama" placeholder="PIC lokus" class="border border-gray-300 rounded px-2 py-1 text-xs">
                        <input type="text" name="catatan_mou" placeholder="Catatan" class="border border-gray-300 rounded px-2 py-1 text-xs col-span-2">
                        <button type="submit" class="bg-bps-blue text-white px-3 py-1 rounded text-xs font-semibold hover:bg-bps-dark col-span-2">Simpan MoU</button>
                    </form>
                </details>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($tab === 'checklist'): ?>
        <!-- ================= CHECKLIST 33 BUTIR ================= -->
        <div class="bg-white rounded-2xl shadow-sm p-4">
            <form method="GET" action="" class="grid md:grid-cols-6 gap-3 items-end">
                <input type="hidden" name="tab" value="checklist">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Lokus</label>
                    <select name="lokus" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                        <?php foreach (PotikManager::LOKUS as $lk): ?>
                            <option value="<?= $lk ?>" <?= $lokusAktif === $lk ? 'selected' : '' ?>><?= sanitize(PotikManager::LOKUS_NAMA[$lk]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Dimensi</label>
                    <select name="dimensi" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                        <option value="">Semua</option>
                        <?php foreach ($dimensiList as $dim): ?>
                            <option value="<?= sanitize($dim) ?>" <?= $filterChecklist['dimensi'] === $dim ? 'selected' : '' ?>><?= sanitize($dim) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Status Bukti</label>
                    <select name="status" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                        <option value="">Semua</option>
                        <?php foreach (PotikManager::STATUS_BUKTI as $sb): ?>
                            <option value="<?= sanitize($sb) ?>" <?= $filterChecklist['status_bukti'] === $sb ? 'selected' : '' ?>><?= sanitize($sb) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Cari</label>
                    <input type="text" name="q" value="<?= sanitize($filterChecklist['q']) ?>" placeholder="butir / aspek"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="bg-bps-blue text-white px-4 py-2 rounded-lg hover:bg-bps-dark transition text-sm"><i class="fa-solid fa-filter mr-1"></i> Filter</button>
                    <a href="?tab=checklist&lokus=<?= $lokusAktif ?>" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition text-sm"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
            <div class="p-4 border-b flex items-center justify-between">
                <h3 class="font-bold text-slate-700"><i class="fa-solid fa-list-check mr-2 text-bps-blue"></i>33 Butir IPotik - <?= sanitize(PotikManager::LOKUS_NAMA[$lokusAktif]) ?></h3>
                <span class="text-sm text-slate-500"><?= count($checklist) ?> butir ditampilkan</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1050px]">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">No</th>
                            <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Butir Penilaian</th>
                            <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dimensi / Aspek</th>
                            <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Bobot / Kontribusi</th>
                            <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th colspan="3" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tautan / Target / Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (empty($checklist)): ?>
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                    <i class="fa-solid fa-inbox text-3xl text-gray-300 block mb-2"></i>
                                    Tidak ada butir. Jalankan scripts/import_potik_2027.php.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($checklist as $butir): ?>
                                <?php $statusWarna = match ($butir['status_bukti']) {
                                    'Lengkap' => 'bg-green-100 text-green-700',
                                    'Sebagian' => 'bg-yellow-100 text-yellow-700',
                                    default => 'bg-red-100 text-red-700',
                                }; ?>
                                <tr class="hover:bg-gray-50 align-top">
                                    <td class="px-3 py-3 text-sm font-bold text-slate-700"><?= (int) $butir['no_butir'] ?><div class="text-[10px] text-slate-400">Kode <?= sanitize($butir['kode_butir'] ?? '-') ?></div></td>
                                    <td class="px-3 py-3 text-sm max-w-[300px]">
                                        <div class="text-slate-700"><?= sanitize($butir['butir_penilaian']) ?></div>
                                        <div class="text-xs text-slate-400 mt-1"><i class="fa-solid fa-folder mr-1"></i><?= sanitize($butir['lokasi_arsip'] ?? '-') ?></div>
                                    </td>
                                    <td class="px-3 py-3 text-sm">
                                        <div class="font-semibold text-slate-700 text-xs"><?= sanitize($butir['dimensi'] ?? '-') ?></div>
                                        <div class="text-xs text-slate-500"><?= sanitize($butir['aspek'] ?? '-') ?></div>
                                    </td>
                                    <td class="px-3 py-3 text-sm">
                                        <div class="text-xs text-slate-600">Bobot: <b><?= number_format((float) $butir['bobot_aspek'], 4, ',', '.') ?></b></div>
                                        <div class="text-xs text-slate-500">Maks: <?= number_format((float) $butir['kontribusi_maks'], 4, ',', '.') ?></div>
                                        <div class="text-xs text-slate-400">Rasio: <?= number_format((float) $butir['skor_rasio'], 2, ',', '.') ?></div>
                                    </td>
                                    <td class="px-3 py-3">
                                        <span class="<?= $statusWarna ?> px-2 py-1 rounded-full text-xs font-semibold"><?= sanitize($butir['status_bukti']) ?></span>
                                    </td>
                                    <td colspan="3" class="px-3 py-3">
                                        <form method="POST" action="" class="grid md:grid-cols-5 gap-2 items-start">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="aksi" value="update_butir">
                                            <input type="hidden" name="id" value="<?= (int) $butir['id'] ?>">

                                            <select name="status_bukti" class="border border-gray-300 rounded px-2 py-1 text-xs">
                                                <?php foreach (PotikManager::STATUS_BUKTI as $sb): ?>
                                                    <option value="<?= sanitize($sb) ?>" <?= $butir['status_bukti'] === $sb ? 'selected' : '' ?>><?= sanitize($sb) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <input type="text" name="tautan_bukti" value="<?= sanitize($butir['tautan_bukti'] ?? '') ?>" placeholder="URL bukti"
                                                class="border border-gray-300 rounded px-2 py-1 text-xs">
                                            <input type="date" name="target_tanggal" value="<?= sanitize($butir['target_tanggal'] ?? '') ?>"
                                                class="border border-gray-300 rounded px-2 py-1 text-xs">
                                            <textarea name="catatan" rows="2" placeholder="Catatan..."
                                                class="border border-gray-300 rounded px-2 py-1 text-xs"><?= sanitize($butir['catatan'] ?? '') ?></textarea>
                                            <button type="submit" class="bg-bps-blue text-white px-3 py-1.5 rounded-lg text-xs font-semibold hover:bg-bps-dark transition w-fit">
                                                <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php else: ?>
        <!-- ================= LOG KEGIATAN, PSV & QC ================= -->

        <?php if ($editKegiatan): ?>
            <div class="bg-white rounded-2xl shadow-sm p-6 border-l-4 border-se-orange">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-slate-700"><i class="fa-solid fa-pen-to-square mr-2 text-se-orange"></i>Ubah Kegiatan ID <?= (int) $editKegiatan['id'] ?></h3>
                    <a href="?<?= $queryKegiatan ?>" class="text-sm text-slate-500 hover:text-slate-700"><i class="fa-solid fa-xmark mr-1"></i>Tutup</a>
                </div>
                <form method="POST" action="" class="grid md:grid-cols-4 gap-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="simpan_kegiatan">
                    <input type="hidden" name="id" value="<?= (int) $editKegiatan['id'] ?>">
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Lokus</label>
                        <select name="lokus_kode" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                            <?php foreach (PotikManager::LOKUS as $lk): ?>
                                <option value="<?= $lk ?>" <?= $editKegiatan['lokus_kode'] === $lk ? 'selected' : '' ?>><?= sanitize(PotikManager::LOKUS_NAMA[$lk]) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Tanggal Kegiatan</label>
                        <input type="date" name="tanggal_kegiatan" value="<?= sanitize($editKegiatan['tanggal_kegiatan']) ?>" required
                            class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Jenis</label>
                        <select name="jenis_kegiatan" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                            <?php foreach (PotikManager::JENIS_KEGIATAN as $jk): ?>
                                <option value="<?= sanitize($jk) ?>" <?= $editKegiatan['jenis_kegiatan'] === $jk ? 'selected' : '' ?>><?= sanitize($jk) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Judul Kegiatan</label>
                        <input type="text" name="judul_kegiatan" value="<?= sanitize($editKegiatan['judul_kegiatan']) ?>" required
                            class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Jumlah Peserta</label>
                        <input type="number" name="jumlah_peserta" min="0" value="<?= (int) $editKegiatan['jumlah_peserta'] ?>"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">PIC</label>
                        <input type="text" name="pic_nama" value="<?= sanitize($editKegiatan['pic_nama'] ?? '') ?>"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Status PSV</label>
                        <select name="status_psv" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                            <?php foreach (PotikManager::STATUS_PSV as $sp): ?>
                                <option value="<?= sanitize($sp) ?>" <?= $editKegiatan['status_psv'] === $sp ? 'selected' : '' ?>><?= sanitize($sp) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Tanggal TTD Laporan</label>
                        <input type="date" name="tanggal_ttd_laporan" value="<?= sanitize($editKegiatan['tanggal_ttd_laporan'] ?? '') ?>"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Status QC</label>
                        <select name="status_qc" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                            <?php foreach (PotikManager::STATUS_QC as $sq): ?>
                                <option value="<?= sanitize($sq) ?>" <?= $editKegiatan['status_qc'] === $sq ? 'selected' : '' ?>><?= sanitize($sq) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Tautan Bukti</label>
                        <input type="text" name="tautan_bukti" value="<?= sanitize($editKegiatan['tautan_bukti'] ?? '') ?>"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Catatan</label>
                        <input type="text" name="catatan" value="<?= sanitize($editKegiatan['catatan'] ?? '') ?>"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="bg-se-orange text-white px-5 py-2.5 rounded-xl font-semibold hover:bg-orange-600 transition w-full">
                            <i class="fa-solid fa-floppy-disk mr-2"></i> Perbarui
                        </button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h3 class="font-bold text-slate-700 mb-4"><i class="fa-solid fa-plus mr-2 text-bps-blue"></i>Catat Kegiatan / PSV / QC Baru</h3>
                <form method="POST" action="" class="grid md:grid-cols-4 gap-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="simpan_kegiatan">
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Lokus <span class="text-red-500">*</span></label>
                        <select name="lokus_kode" required class="w-full border border-gray-300 rounded-lg px-3 py-2">
                            <?php foreach (PotikManager::LOKUS as $lk): ?>
                                <option value="<?= $lk ?>"><?= sanitize(PotikManager::LOKUS_NAMA[$lk]) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Tanggal Kegiatan <span class="text-red-500">*</span></label>
                        <input type="date" name="tanggal_kegiatan" value="<?= date('Y-m-d') ?>" required
                            class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Jenis <span class="text-red-500">*</span></label>
                        <select name="jenis_kegiatan" required class="w-full border border-gray-300 rounded-lg px-3 py-2">
                            <?php foreach (PotikManager::JENIS_KEGIATAN as $jk): ?>
                                <option value="<?= sanitize($jk) ?>"><?= sanitize($jk) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Judul Kegiatan <span class="text-red-500">*</span></label>
                        <input type="text" name="judul_kegiatan" required class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Jumlah Peserta</label>
                        <input type="number" name="jumlah_peserta" min="0" value="0" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">PIC</label>
                        <select name="pic_nama" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                            <option value="">-</option>
                            <?php foreach ($pegawaiPool as $p): ?>
                                <option value="<?= sanitize($p['nama']) ?>">#<?= (int) $p['no_pool'] ?> &middot; <?= sanitize($p['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Status PSV</label>
                        <select name="status_psv" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                            <?php foreach (PotikManager::STATUS_PSV as $sp): ?>
                                <option value="<?= sanitize($sp) ?>"><?= sanitize($sp) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Tanggal TTD Laporan</label>
                        <input type="date" name="tanggal_ttd_laporan" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Status QC</label>
                        <select name="status_qc" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                            <?php foreach (PotikManager::STATUS_QC as $sq): ?>
                                <option value="<?= sanitize($sq) ?>"><?= sanitize($sq) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Tautan Bukti</label>
                        <input type="text" name="tautan_bukti" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Catatan</label>
                        <input type="text" name="catatan" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="bg-bps-blue text-white px-5 py-2.5 rounded-xl font-semibold hover:bg-bps-dark transition w-full">
                            <i class="fa-solid fa-floppy-disk mr-2"></i> Simpan Kegiatan
                        </button>
                    </div>
                    <p class="md:col-span-4 text-xs text-slate-400">
                        <i class="fa-solid fa-circle-info mr-1"></i> Tanggal TTD laporan wajib &ge; tanggal kegiatan.
                    </p>
                </form>
            </div>
        <?php endif; ?>

        <!-- Filter kegiatan -->
        <div class="bg-white rounded-2xl shadow-sm p-4">
            <form method="GET" action="" class="grid md:grid-cols-6 gap-3 items-end">
                <input type="hidden" name="tab" value="kegiatan">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Bulan</label>
                    <select name="bulan" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?= $m ?>" <?= $m === $bulan ? 'selected' : '' ?>><?= get_nama_bulan($m) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Tahun</label>
                    <select name="tahun" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                        <?php foreach ([2026, 2027] as $y): ?>
                            <option value="<?= $y ?>" <?= $y === $tahun ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Lokus</label>
                    <select name="keg_lokus" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                        <option value="">Semua</option>
                        <?php foreach (PotikManager::LOKUS as $lk): ?>
                            <option value="<?= $lk ?>" <?= $filterKegiatan['lokus_kode'] === $lk ? 'selected' : '' ?>><?= sanitize(PotikManager::LOKUS_NAMA[$lk]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">PSV</label>
                    <select name="psv" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                        <option value="">Semua</option>
                        <?php foreach (PotikManager::STATUS_PSV as $sp): ?>
                            <option value="<?= sanitize($sp) ?>" <?= $filterKegiatan['status_psv'] === $sp ? 'selected' : '' ?>><?= sanitize($sp) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">QC</label>
                    <select name="qc" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                        <option value="">Semua</option>
                        <?php foreach (PotikManager::STATUS_QC as $sq): ?>
                            <option value="<?= sanitize($sq) ?>" <?= $filterKegiatan['status_qc'] === $sq ? 'selected' : '' ?>><?= sanitize($sq) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex gap-2">
                    <input type="text" name="keg_q" value="<?= sanitize($filterKegiatan['q']) ?>" placeholder="Cari judul / PIC"
                        class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <button type="submit" class="bg-bps-blue text-white px-3 py-2 rounded-lg hover:bg-bps-dark transition text-sm"><i class="fa-solid fa-filter"></i></button>
                </div>
            </form>
        </div>

        <!-- Tabel kegiatan -->
        <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
            <div class="p-4 border-b flex items-center justify-between">
                <h3 class="font-bold text-slate-700"><i class="fa-solid fa-clipboard-list mr-2 text-bps-blue"></i>Log Kegiatan, Edukasi &amp; PSV</h3>
                <span class="text-sm text-slate-500"><?= $totalKegiatan ?> kegiatan</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal / Lokus</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kegiatan</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Peserta / PIC</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">PSV / TTD</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">QC</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (empty($kegiatan)): ?>
                            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-inbox text-3xl text-gray-300 block mb-2"></i>Belum ada kegiatan pada periode ini</td></tr>
                        <?php else: ?>
                            <?php foreach ($kegiatan as $keg): ?>
                                <?php
                                $ttdBermasalah = !empty($keg['tanggal_ttd_laporan']) && $keg['tanggal_ttd_laporan'] < $keg['tanggal_kegiatan'];
                                $psvWarna = match ($keg['status_psv']) {
                                    'Sudah Entri' => 'bg-green-100 text-green-700',
                                    'Perlu Perbaikan' => 'bg-red-100 text-red-700',
                                    default => 'bg-yellow-100 text-yellow-700',
                                };
                                $qcWarna = match ($keg['status_qc']) {
                                    'Lolos QC' => 'bg-green-100 text-green-700',
                                    'Perlu Perbaikan' => 'bg-red-100 text-red-700',
                                    default => 'bg-slate-100 text-slate-600',
                                };
                                ?>
                                <tr class="hover:bg-gray-50 align-top">
                                    <td class="px-4 py-3 text-sm">
                                        <div class="font-semibold text-slate-700"><?= format_tanggal($keg['tanggal_kegiatan'], 'd/m/Y') ?></div>
                                        <div class="text-xs text-slate-500"><?= sanitize(PotikManager::LOKUS_NAMA[$keg['lokus_kode']] ?? $keg['lokus_kode']) ?></div>
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="font-semibold text-slate-800"><?= sanitize($keg['judul_kegiatan']) ?></div>
                                        <div class="text-xs text-slate-400"><?= sanitize($keg['jenis_kegiatan']) ?></div>
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="text-slate-700"><?= (int) $keg['jumlah_peserta'] ?> peserta</div>
                                        <div class="text-xs text-slate-500"><?= sanitize($keg['pic_nama'] ?? '-') ?></div>
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <span class="<?= $psvWarna ?> px-2 py-0.5 rounded-full text-xs font-semibold"><?= sanitize($keg['status_psv']) ?></span>
                                        <div class="text-xs mt-1 <?= $ttdBermasalah ? 'text-red-600 font-bold' : 'text-slate-500' ?>">
                                            TTD: <?= $keg['tanggal_ttd_laporan'] ? format_tanggal($keg['tanggal_ttd_laporan'], 'd/m/Y') : '-' ?>
                                            <?= $ttdBermasalah ? ' (mendahului!)' : '' ?>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="<?= $qcWarna ?> px-2 py-0.5 rounded-full text-xs font-semibold"><?= sanitize($keg['status_qc']) ?></span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex gap-1">
                                            <a href="?tab=kegiatan&bulan=<?= $bulan ?>&tahun=<?= $tahun ?>&edit_kegiatan=<?= (int) $keg['id'] ?>"
                                                class="bg-bps-blue text-white px-2.5 py-1 rounded-lg text-xs hover:bg-bps-dark transition"><i class="fa-solid fa-pen"></i></a>
                                            <form method="POST" action="" onsubmit="return confirm('Hapus kegiatan ini?')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="aksi" value="hapus_kegiatan">
                                                <input type="hidden" name="id" value="<?= (int) $keg['id'] ?>">
                                                <button type="submit" class="bg-red-400 text-white px-2.5 py-1 rounded-lg text-xs hover:bg-red-600 transition"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPagesKegiatan > 1): ?>
                <div class="px-4 py-3 border-t flex items-center justify-between">
                    <div class="text-sm text-gray-500">Menampilkan <?= (($pageKegiatan - 1) * ITEMS_PER_PAGE) + 1 ?> - <?= min($pageKegiatan * ITEMS_PER_PAGE, $totalKegiatan) ?> dari <?= $totalKegiatan ?></div>
                    <div class="flex gap-1">
                        <?php for ($i = max(1, $pageKegiatan - 2); $i <= min($totalPagesKegiatan, $pageKegiatan + 2); $i++): ?>
                            <a href="?page=<?= $i ?>&<?= $queryKegiatan ?>" class="px-3 py-1 border rounded <?= $i === $pageKegiatan ? 'bg-bps-blue text-white' : 'hover:bg-gray-50' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
