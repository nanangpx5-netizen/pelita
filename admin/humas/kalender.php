<?php
/**
 * PELITA - Admin Kalender Konten Humas
 * Kalender konten bulanan (20 slot/siklus) dengan PIC utama dan backup.
 * @version 1.0.0
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/PiketPst.php';
require_once CLASSES_PATH . '/HumasKalender.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/csrf.php';

require_login();
$currentModule = 'humas';
require_module_role('humas');

$kalender = new HumasKalender();
$piket = new PiketPst();
$pegawaiPool = $piket->getPoolPiket();

// ------------------------------------------------------------------
// Aksi POST (PRG)
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $_SESSION['flash_error'] = 'Sesi telah berakhir. Silakan coba lagi.';
        redirect('admin/humas/kalender.php');
    }

    if (!can_mutate_module('humas')) {
        $_SESSION['flash_error'] = 'Akun Anda hanya memiliki akses baca (viewer) pada modul ini.';
        redirect('admin/humas/kalender.php');
    }

    $aksiPost = (string) ($_POST['aksi'] ?? '');
    if (module_role('humas') === 'anggota' && (str_contains($aksiPost, 'hapus') || str_contains($aksiPost, 'delete'))) {
        $_SESSION['flash_error'] = 'Penghapusan data hanya untuk Admin modul ini. Hubungi Admin/Super Admin.';
        redirect('admin/humas/kalender.php');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $bulanKembali = (int) ($_POST['bulan'] ?? date('m'));
    $tahunKembali = (int) ($_POST['tahun'] ?? date('Y'));

    try {
        if ($aksi === 'simpan') {
            $data = [
                'tanggal_rencana' => $_POST['tanggal_rencana'] ?? '',
                'judul_konten' => $_POST['judul_konten'] ?? '',
                'sumber_tim_teknis' => $_POST['sumber_tim_teknis'] ?? '',
                'format_konten' => $_POST['format_konten'] ?? '',
                'kanal_publikasi' => $_POST['kanal_publikasi'] ?? '',
                'pic_pegawai_id' => $_POST['pic_pegawai_id'] ?? null,
                'pic_backup_id' => $_POST['pic_backup_id'] ?? null,
                'status' => $_POST['status'] ?? 'Terjadwal',
                'tautan_tayang' => $_POST['tautan_tayang'] ?? null,
                'catatan' => $_POST['catatan'] ?? null,
            ];

            if ($id > 0) {
                $kalender->update($id, $data);
                $_SESSION['flash_success'] = 'Konten kalender berhasil diperbarui.';
            } else {
                $newId = $kalender->create($data);
                $_SESSION['flash_success'] = 'Konten kalender berhasil dibuat (ID ' . $newId . ').';
            }
        } elseif ($aksi === 'hapus') {
            if ($kalender->delete($id)) {
                $_SESSION['flash_success'] = 'Konten kalender berhasil dihapus.';
            } else {
                $_SESSION['flash_error'] = 'Konten kalender tidak ditemukan.';
            }
        }
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }

    redirect('admin/humas/kalender.php?bulan=' . $bulanKembali . '&tahun=' . $tahunKembali);
}

// ------------------------------------------------------------------
// Data halaman
// ------------------------------------------------------------------
$bulan = (int) ($_GET['bulan'] ?? date('m'));
$tahun = (int) ($_GET['tahun'] ?? date('Y'));
if ($bulan < 1 || $bulan > 12) {
    $bulan = (int) date('m');
}
if ($tahun < 2026 || $tahun > 2027) {
    $tahun = in_array((int) date('Y'), [2026, 2027], true) ? (int) date('Y') : 2026;
}

$filters = [
    'bulan' => $bulan,
    'tahun' => $tahun,
    'kanal_publikasi' => $_GET['kanal'] ?? '',
    'status' => $_GET['status'] ?? '',
    'q' => $_GET['q'] ?? '',
];

$page = max(1, (int) ($_GET['page'] ?? 1));
$data = $kalender->getFiltered($filters, $page);
$total = $kalender->getTotalFiltered($filters);
$totalPages = (int) ceil($total / ITEMS_PER_PAGE);
$rekap = $kalender->getRekapBulanan($tahun, $bulan);
$edit = isset($_GET['edit']) ? $kalender->getById((int) $_GET['edit']) : null;

$queryString = http_build_query(array_filter([
    'bulan' => $bulan,
    'tahun' => $tahun,
    'kanal' => $filters['kanal_publikasi'],
    'status' => $filters['status'],
    'q' => $filters['q'],
]));

$statusColor = [
    'Terjadwal' => 'bg-slate-100 text-slate-600',
    'Draft' => 'bg-yellow-100 text-yellow-700',
    'Review' => 'bg-blue-100 text-blue-700',
    'Siap Tayang' => 'bg-purple-100 text-purple-700',
    'Terbit' => 'bg-green-100 text-green-700',
    'Ditunda' => 'bg-red-100 text-red-700',
];

$pageTitle = 'Kalender Konten Humas';

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800"><i class="fa-solid fa-calendar-days text-bps-blue mr-2"></i>Kalender Konten Humas</h1>
            <p class="text-slate-500">Perencanaan konten bulanan (target 20 slot) lintas kanal media sosial dan website.</p>
        </div>
        <div class="flex flex-wrap items-end gap-2">
            <form method="GET" action="" class="flex items-end gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Bulan</label>
                    <select name="bulan" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?= $m ?>" <?= $m === $bulan ? 'selected' : '' ?>><?= get_nama_bulan($m) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Tahun</label>
                    <select name="tahun" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        <?php foreach ([2026, 2027] as $y): ?>
                            <option value="<?= $y ?>" <?= $y === $tahun ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="bg-bps-blue text-white px-4 py-2 rounded-lg hover:bg-bps-dark transition text-sm"><i class="fa-solid fa-filter mr-1"></i> Tampilkan</button>
            </form>
            <a href="<?= base_url('admin/humas/') ?>" class="bg-white text-slate-600 border border-gray-200 px-4 py-2 rounded-lg hover:bg-gray-50 transition text-sm font-semibold">
                <i class="fa-solid fa-arrow-left mr-1"></i> Hub Humas
            </a>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
        <div class="glass-card rounded-xl p-4 border-l-4 border-bps-blue">
            <p class="text-xs text-slate-500 font-semibold uppercase">Total Slot</p>
            <p class="text-2xl font-bold text-slate-800"><?= $rekap['total_slot'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-green-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Terbit</p>
            <p class="text-2xl font-bold text-green-600"><?= $rekap['terbit'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-slate-400">
            <p class="text-xs text-slate-500 font-semibold uppercase">Target</p>
            <p class="text-2xl font-bold text-slate-600"><?= $rekap['target'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-se-orange">
            <p class="text-xs text-slate-500 font-semibold uppercase">Realisasi</p>
            <p class="text-2xl font-bold text-se-orange"><?= $rekap['persen_realisasi'] ?>%</p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-purple-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Siap Tayang</p>
            <p class="text-2xl font-bold text-purple-600"><?= $rekap['per_status']['Siap Tayang'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-red-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Ditunda</p>
            <p class="text-2xl font-bold text-red-500"><?= $rekap['per_status']['Ditunda'] ?></p>
        </div>
    </div>

    <!-- Progress -->
    <div class="bg-white rounded-2xl shadow-sm p-6">
        <div class="flex items-center justify-between mb-3">
            <h3 class="font-bold text-slate-700"><i class="fa-solid fa-chart-simple mr-2 text-se-teal"></i>Progres <?= get_nama_bulan($bulan) ?> <?= $tahun ?></h3>
            <span class="text-sm text-slate-500"><?= $rekap['terbit'] ?> / <?= $rekap['target'] ?> slot terbit</span>
        </div>
        <div class="w-full bg-slate-100 rounded-full h-4 overflow-hidden">
            <div class="bg-gradient-to-r from-se-teal to-green-500 h-4 rounded-full transition-all duration-700" style="width: <?= min(100, $rekap['persen_realisasi']) ?>%"></div>
        </div>
        <div class="flex flex-wrap gap-3 mt-3 text-xs text-slate-500">
            <?php foreach (HumasKalender::STATUS as $s): ?>
                <span><span class="font-bold text-slate-700"><?= $rekap['per_status'][$s] ?></span> <?= sanitize($s) ?></span>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Form Konten -->
    <div class="bg-white rounded-2xl shadow-sm p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-slate-700">
                <i class="fa-solid fa-pen-to-square mr-2 text-se-orange"></i>
                <?= $edit ? 'Ubah Konten ID ' . (int) $edit['id'] : 'Tambah Konten' ?>
            </h3>
            <?php if ($edit): ?>
                <a href="?<?= $queryString ?>" class="text-sm text-slate-500 hover:text-slate-700"><i class="fa-solid fa-xmark mr-1"></i>Batal</a>
            <?php endif; ?>
        </div>

        <form method="POST" action="" class="space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="bulan" value="<?= $bulan ?>">
            <input type="hidden" name="tahun" value="<?= $tahun ?>">
            <?php if ($edit): ?>
                <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
            <?php endif; ?>

            <div class="grid md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Tanggal Rencana <span class="text-red-500">*</span></label>
                    <input type="date" name="tanggal_rencana" required
                        value="<?= sanitize($edit['tanggal_rencana'] ?? sprintf('%04d-%02d-01', $tahun, $bulan)) ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Judul Konten <span class="text-red-500">*</span></label>
                    <input type="text" name="judul_konten" required value="<?= sanitize($edit['judul_konten'] ?? '') ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Status</label>
                    <select name="status" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                        <?php foreach (HumasKalender::STATUS as $s): ?>
                            <option value="<?= sanitize($s) ?>" <?= ($edit['status'] ?? 'Terjadwal') === $s ? 'selected' : '' ?>><?= sanitize($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Sumber Tim Teknis</label>
                    <select name="sumber_tim_teknis" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                        <?php foreach (HumasKalender::SUMBER_TIM as $t): ?>
                            <option value="<?= sanitize($t) ?>" <?= ($edit['sumber_tim_teknis'] ?? 'Humas') === $t ? 'selected' : '' ?>><?= sanitize($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Format Konten</label>
                    <select name="format_konten" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                        <?php foreach (HumasKalender::FORMAT_KONTEN as $f): ?>
                            <option value="<?= sanitize($f) ?>" <?= ($edit['format_konten'] ?? 'Infografis Carousel') === $f ? 'selected' : '' ?>><?= sanitize($f) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Kanal Publikasi</label>
                    <select name="kanal_publikasi" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                        <?php foreach (HumasKalender::KANAL_PUBLIKASI as $k): ?>
                            <option value="<?= sanitize($k) ?>" <?= ($edit['kanal_publikasi'] ?? 'Instagram') === $k ? 'selected' : '' ?>><?= sanitize($k) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">PIC Utama</label>
                    <select name="pic_pegawai_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                        <option value="">-</option>
                        <?php foreach ($pegawaiPool as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= (int) ($edit['pic_pegawai_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>#<?= (int) $p['no_pool'] ?> &middot; <?= sanitize($p['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">PIC Backup</label>
                    <select name="pic_backup_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                        <option value="">-</option>
                        <?php foreach ($pegawaiPool as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= (int) ($edit['pic_backup_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>#<?= (int) $p['no_pool'] ?> &middot; <?= sanitize($p['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Tautan Tayang</label>
                    <input type="text" name="tautan_tayang" value="<?= sanitize($edit['tautan_tayang'] ?? '') ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full bg-se-teal text-white py-2.5 rounded-xl font-semibold hover:bg-teal-700 transition">
                        <i class="fa-solid fa-floppy-disk mr-2"></i><?= $edit ? 'Perbarui' : 'Simpan' ?>
                    </button>
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-600 mb-1">Catatan</label>
                <textarea name="catatan" rows="2" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue"><?= sanitize($edit['catatan'] ?? '') ?></textarea>
            </div>
        </form>
    </div>

    <!-- Filter -->
    <div class="bg-white rounded-2xl shadow-sm p-4">
        <form method="GET" action="" class="grid md:grid-cols-5 gap-3 items-end">
            <input type="hidden" name="bulan" value="<?= $bulan ?>">
            <input type="hidden" name="tahun" value="<?= $tahun ?>">
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Cari</label>
                <input type="text" name="q" value="<?= sanitize($filters['q']) ?>" placeholder="judul / catatan"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Kanal</label>
                <select name="kanal" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <option value="">Semua</option>
                    <?php foreach (HumasKalender::KANAL_PUBLIKASI as $k): ?>
                        <option value="<?= sanitize($k) ?>" <?= $filters['kanal_publikasi'] === $k ? 'selected' : '' ?>><?= sanitize($k) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Status</label>
                <select name="status" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <option value="">Semua</option>
                    <?php foreach (HumasKalender::STATUS as $s): ?>
                        <option value="<?= sanitize($s) ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= sanitize($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex gap-2 md:col-span-2">
                <button type="submit" class="bg-bps-blue text-white px-4 py-2 rounded-lg hover:bg-bps-dark transition text-sm"><i class="fa-solid fa-filter mr-1"></i> Filter</button>
                <a href="?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition text-sm"><i class="fa-solid fa-rotate-left"></i> Reset</a>
            </div>
        </form>
    </div>

    <!-- Tabel Kalender -->
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 border-b flex items-center justify-between">
            <h3 class="font-bold text-slate-700"><i class="fa-solid fa-table-list mr-2 text-bps-blue"></i>Konten <?= get_nama_bulan($bulan) ?> <?= $tahun ?></h3>
            <span class="text-sm text-slate-500"><?= $total ?> konten</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Judul</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sumber / Format</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kanal</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">PIC / Backup</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if (empty($data)): ?>
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                <i class="fa-solid fa-calendar-xmark text-3xl text-gray-300 block mb-2"></i>
                                Belum ada konten pada periode ini
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($data as $row): ?>
                            <tr class="hover:bg-gray-50 align-top">
                                <td class="px-4 py-3 text-sm font-semibold text-slate-700"><?= format_tanggal($row['tanggal_rencana'], 'd/m/Y') ?></td>
                                <td class="px-4 py-3 text-sm">
                                    <div class="font-semibold text-slate-800"><?= sanitize($row['judul_konten']) ?></div>
                                    <?php if (!empty($row['tautan_tayang'])): ?>
                                        <a href="<?= sanitize($row['tautan_tayang']) ?>" target="_blank" rel="noopener" class="text-xs text-bps-blue hover:underline"><i class="fa-solid fa-up-right-from-square mr-1"></i>Tautan tayang</a>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <div class="text-slate-700"><?= sanitize($row['sumber_tim_teknis']) ?></div>
                                    <div class="text-xs text-slate-500"><?= sanitize($row['format_konten']) ?></div>
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-600"><?= sanitize($row['kanal_publikasi']) ?></td>
                                <td class="px-4 py-3 text-sm">
                                    <div class="text-slate-700"><?= sanitize($row['pic_nama'] ?? '-') ?></div>
                                    <div class="text-xs text-slate-500"><?= sanitize($row['backup_nama'] ?? '-') ?></div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 rounded-full text-xs font-semibold <?= $statusColor[$row['status']] ?? 'bg-slate-100 text-slate-600' ?>"><?= sanitize($row['status']) ?></span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-1">
                                        <a href="?<?= $queryString ?>&edit=<?= (int) $row['id'] ?>"
                                            class="bg-bps-blue text-white px-2.5 py-1 rounded-lg text-xs hover:bg-bps-dark transition" title="Edit">
                                            <i class="fa-solid fa-pen"></i>
                                        </a>
                                        <form method="POST" action="" class="inline" onsubmit="return confirm('Hapus konten ini?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                            <input type="hidden" name="bulan" value="<?= $bulan ?>">
                                            <input type="hidden" name="tahun" value="<?= $tahun ?>">
                                            <button type="submit" class="bg-red-400 text-white px-2.5 py-1 rounded-lg text-xs hover:bg-red-600 transition" title="Hapus">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="px-4 py-3 border-t flex items-center justify-between">
                <div class="text-sm text-gray-500">
                    Menampilkan <?= (($page - 1) * ITEMS_PER_PAGE) + 1 ?> - <?= min($page * ITEMS_PER_PAGE, $total) ?> dari <?= $total ?>
                </div>
                <div class="flex gap-1">
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <a href="?page=<?= $i ?>&<?= $queryString ?>"
                            class="px-3 py-1 border rounded <?= $i === $page ? 'bg-bps-blue text-white' : 'hover:bg-gray-50' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
