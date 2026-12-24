<?php
/**
 * PELITA - Admin Checklist PEKPPP (58 Item, 6 Aspek)
 * Pemantauan bukti dukung Penyelenggaraan Pelayanan Publik.
 * @version 1.0.0
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/PekpppChecklist.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/csrf.php';

require_login();
$currentModule = 'pekppp';
require_module_role('pekppp');

$pekppp = new PekpppChecklist();

// ------------------------------------------------------------------
// Aksi POST (PRG)
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $_SESSION['flash_error'] = 'Sesi telah berakhir. Silakan coba lagi.';
        redirect('admin/pekppp/');
    }

    if (!can_mutate_module('pekppp')) {
        $_SESSION['flash_error'] = 'Akun Anda hanya memiliki akses baca (viewer) pada modul ini.';
        redirect('admin/pekppp/');
    }

    $aksiPost = (string) ($_POST['aksi'] ?? '');
    if (module_role('pekppp') === 'anggota' && (str_contains($aksiPost, 'hapus') || str_contains($aksiPost, 'delete'))) {
        $_SESSION['flash_error'] = 'Penghapusan data hanya untuk Admin modul ini. Hubungi Admin/Super Admin.';
        redirect('admin/pekppp/');
    }

    $id = (int) ($_POST['id'] ?? 0);

    try {
        if (($_POST['aksi'] ?? '') === 'update_item') {
            $pekppp->updateItem($id, [
                'status_kelengkapan' => $_POST['status_kelengkapan'] ?? 'Belum Ada',
                'tautan_bukti' => $_POST['tautan_bukti'] ?? null,
                'catatan_verifikator' => $_POST['catatan_verifikator'] ?? null,
                'target_selesai' => $_POST['target_selesai'] ?? null,
                'pic_utama' => $_POST['pic_utama'] ?? null,
                'pic_backup' => $_POST['pic_backup'] ?? null,
            ]);
            $_SESSION['flash_success'] = 'Item PEKPPP berhasil diperbarui.';
        }
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }

    $back = http_build_query(array_filter([
        'page' => $_POST['page'] ?? null,
        'aspek' => $_POST['filter_aspek'] ?? null,
        'status' => $_POST['filter_status'] ?? null,
        'q' => $_POST['filter_q'] ?? null,
    ]));
    redirect('admin/pekppp/' . ($back ? '?' . $back : ''));
}

// ------------------------------------------------------------------
// Data halaman
// ------------------------------------------------------------------
$filters = [
    'aspek' => $_GET['aspek'] ?? '',
    'status_kelengkapan' => $_GET['status'] ?? '',
    'q' => $_GET['q'] ?? '',
];

$page = max(1, (int) ($_GET['page'] ?? 1));
$data = $pekppp->getFiltered($filters, $page);
$total = $pekppp->getTotalFiltered($filters);
$totalPages = (int) ceil($total / ITEMS_PER_PAGE);
$skor = $pekppp->getSkorKesiapan();
$perAspek = $pekppp->getRingkasanAspek();

$queryString = http_build_query(array_filter([
    'aspek' => $filters['aspek'],
    'status' => $filters['status_kelengkapan'],
    'q' => $filters['q'],
]));

$statusColor = [
    'Belum Ada' => 'bg-red-100 text-red-700',
    'Draf' => 'bg-yellow-100 text-yellow-700',
    'Lengkap & Terverifikasi' => 'bg-green-100 text-green-700',
];

$pageTitle = 'PEKPPP (58 Item)';

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800"><i class="fa-solid fa-clipboard-check text-bps-blue mr-2"></i>PEKPPP (58 Item)</h1>
            <p class="text-slate-500">Pemantauan bukti dukung Penyelenggaraan Pelayanan Publik - 6 aspek penilaian.</p>
        </div>
        <div class="glass-card rounded-xl px-5 py-3 border-l-4 border-se-teal">
            <p class="text-xs text-slate-500 font-semibold uppercase">Skor Kesiapan (F-01/F-02)</p>
            <p class="text-2xl font-bold text-se-teal"><?= $skor['persen_kesiapan'] ?>%</p>
            <p class="text-[11px] text-slate-400"><?= $skor['lengkap'] ?> terverifikasi &middot; <?= $skor['draf'] ?> draf &middot; <?= $skor['belum'] ?> belum</p>
        </div>
    </div>

    <!-- Kartu 6 Aspek -->
    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
        <?php foreach ($perAspek as $aspek): ?>
            <div class="bg-white rounded-2xl shadow-sm p-5 border-l-4 <?= $aspek['persen'] >= 80 ? 'border-green-500' : ($aspek['persen'] >= 40 ? 'border-yellow-500' : 'border-red-400') ?>">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Aspek <?= $aspek['aspek'] ?></p>
                        <h3 class="font-bold text-slate-800 leading-tight"><?= sanitize($aspek['nama_aspek']) ?></h3>
                    </div>
                    <span class="text-2xl font-black <?= $aspek['persen'] >= 80 ? 'text-green-600' : ($aspek['persen'] >= 40 ? 'text-yellow-600' : 'text-red-500') ?>"><?= $aspek['persen'] ?>%</span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-2 mt-3 overflow-hidden">
                    <div class="bg-gradient-to-r from-bps-blue to-se-teal h-2 rounded-full" style="width: <?= $aspek['persen'] ?>%"></div>
                </div>
                <p class="text-xs text-slate-500 mt-2">
                    <?= $aspek['lengkap'] ?>/<?= $aspek['total'] ?> terverifikasi &middot;
                    <?= $aspek['draf'] ?> draf &middot; <?= $aspek['belum'] ?> belum
                </p>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Filter -->
    <div class="bg-white rounded-2xl shadow-sm p-4">
        <form method="GET" action="" class="grid md:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Cari</label>
                <input type="text" name="q" value="<?= sanitize($filters['q']) ?>" placeholder="kode / dokumen / PIC / catatan"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Aspek</label>
                <select name="aspek" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <option value="">Semua</option>
                    <?php foreach (PekpppChecklist::ASPEK_NAMA as $no => $nama): ?>
                        <option value="<?= $no ?>" <?= (int) $filters['aspek'] === $no ? 'selected' : '' ?>>Aspek <?= $no ?> - <?= sanitize($nama) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Status</label>
                <select name="status" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <option value="">Semua</option>
                    <?php foreach (PekpppChecklist::STATUS as $s): ?>
                        <option value="<?= sanitize($s) ?>" <?= $filters['status_kelengkapan'] === $s ? 'selected' : '' ?>><?= sanitize($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-bps-blue text-white px-4 py-2 rounded-lg hover:bg-bps-dark transition text-sm"><i class="fa-solid fa-filter mr-1"></i> Filter</button>
                <a href="<?= base_url('admin/pekppp/') ?>" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition text-sm"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>
    </div>

    <!-- Tabel 58 Item -->
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 border-b flex items-center justify-between">
            <h3 class="font-bold text-slate-700"><i class="fa-solid fa-table-list mr-2 text-bps-blue"></i>58 Item Bukti Dukung PEKPPP</h3>
            <span class="text-sm text-slate-500"><?= $total ?> item ditampilkan</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1080px]">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kode</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aspek</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dokumen / Format</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">PIC</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th colspan="3" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tautan / Target / Catatan Verifikator</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if (empty($data)): ?>
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                <i class="fa-solid fa-inbox text-3xl text-gray-300 block mb-2"></i>
                                Tidak ada item. Jalankan scripts/import_pekppp_2027.php.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($data as $item): ?>
                            <tr class="hover:bg-gray-50 align-top">
                                <td class="px-3 py-3 text-sm font-bold text-bps-blue"><?= sanitize($item['kode_item']) ?></td>
                                <td class="px-3 py-3 text-sm">
                                    <div class="font-semibold text-slate-700">Aspek <?= (int) $item['aspek'] ?></div>
                                    <div class="text-xs text-slate-400 max-w-[180px]"><?= sanitize($item['nama_aspek'] ?? '-') ?></div>
                                </td>
                                <td class="px-3 py-3 text-sm max-w-[300px]">
                                    <div class="text-slate-700"><?= sanitize($item['nama_dokumen']) ?></div>
                                    <div class="text-xs text-slate-400 mt-1"><?= sanitize($item['format_dokumen'] ?? '-') ?></div>
                                </td>
                                <td class="px-3 py-3 text-sm">
                                    <div class="text-xs text-slate-600"><?= sanitize($item['pic_utama'] ?? '-') ?></div>
                                    <div class="text-xs text-slate-400 mt-1">Backup: <?= sanitize($item['pic_backup'] ?? '-') ?></div>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="<?= $statusColor[$item['status_kelengkapan']] ?? 'bg-slate-100 text-slate-600' ?> px-2 py-1 rounded-full text-xs font-semibold"><?= sanitize($item['status_kelengkapan']) ?></span>
                                </td>
                                <td colspan="3" class="px-3 py-3">
                                    <form method="POST" action="" class="grid md:grid-cols-6 gap-2 items-start">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="aksi" value="update_item">
                                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                        <input type="hidden" name="page" value="<?= $page ?>">
                                        <input type="hidden" name="filter_aspek" value="<?= sanitize($filters['aspek']) ?>">
                                        <input type="hidden" name="filter_status" value="<?= sanitize($filters['status_kelengkapan']) ?>">
                                        <input type="hidden" name="filter_q" value="<?= sanitize($filters['q']) ?>">

                                        <select name="status_kelengkapan" class="border border-gray-300 rounded px-2 py-1 text-xs md:col-span-1">
                                            <?php foreach (PekpppChecklist::STATUS as $s): ?>
                                                <option value="<?= sanitize($s) ?>" <?= $item['status_kelengkapan'] === $s ? 'selected' : '' ?>><?= sanitize($s) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="text" name="tautan_bukti" value="<?= sanitize($item['tautan_bukti'] ?? '') ?>" placeholder="URL / path bukti"
                                            class="border border-gray-300 rounded px-2 py-1 text-xs md:col-span-1">
                                        <input type="text" name="target_selesai" value="<?= sanitize($item['target_selesai'] ?? '') ?>" placeholder="Target selesai"
                                            class="border border-gray-300 rounded px-2 py-1 text-xs md:col-span-1">
                                        <input type="text" name="pic_utama" value="<?= sanitize($item['pic_utama'] ?? '') ?>" placeholder="PIC utama"
                                            class="border border-gray-300 rounded px-2 py-1 text-xs md:col-span-1">
                                        <input type="text" name="pic_backup" value="<?= sanitize($item['pic_backup'] ?? '') ?>" placeholder="PIC backup"
                                            class="border border-gray-300 rounded px-2 py-1 text-xs md:col-span-1">
                                        <textarea name="catatan_verifikator" rows="2" placeholder="Catatan verifikator..."
                                            class="border border-gray-300 rounded px-2 py-1 text-xs md:col-span-1"><?= sanitize($item['catatan_verifikator'] ?? '') ?></textarea>

                                        <button type="submit" class="bg-bps-blue text-white px-3 py-1.5 rounded-lg text-xs font-semibold hover:bg-bps-dark transition md:col-span-1 w-fit">
                                            <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan
                                        </button>
                                        <div class="text-[10px] text-slate-400 md:col-span-5 md:text-right"><?= $item['updated_at'] ? 'Diperbarui ' . format_tanggal($item['updated_at'], 'd/m/Y H:i') : 'Belum diperbarui' ?></div>
                                    </form>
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
