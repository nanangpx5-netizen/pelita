<?php
/**
 * PELITA - Admin Checklist Halo KIP (75 Item Bukti Dukung)
 * Portal PPID & Halo KIP BPS Kabupaten Jember.
 * @version 1.0.0
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/PiketPst.php';
require_once CLASSES_PATH . '/KipChecklist.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/csrf.php';

require_login();
$currentModule = 'ppid';
require_module_role('ppid');

$checklist = new KipChecklist();
$piket = new PiketPst();
$pegawaiPool = $piket->getPoolPiket();

// ------------------------------------------------------------------
// Aksi POST (PRG)
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $_SESSION['flash_error'] = 'Sesi telah berakhir. Silakan coba lagi.';
        redirect('admin/ppid/checklist.php');
    }

    if (!can_mutate_module('ppid')) {
        $_SESSION['flash_error'] = 'Akun Anda hanya memiliki akses baca (viewer) pada modul ini.';
        redirect('admin/ppid/checklist.php');
    }

    $aksiPost = (string) ($_POST['aksi'] ?? '');
    if (module_role('ppid') === 'anggota' && (str_contains($aksiPost, 'hapus') || str_contains($aksiPost, 'delete'))) {
        $_SESSION['flash_error'] = 'Penghapusan data hanya untuk Admin modul ini. Hubungi Admin/Super Admin.';
        redirect('admin/ppid/checklist.php');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    try {
        if ($aksi === 'update_item') {
            $updateData = [
                'status_2027' => $_POST['status_2027'] ?? 'Kosong',
                'baseline_2026' => $_POST['baseline_2026'] ?? 'Kosong',
                'tautan_bukti' => $_POST['tautan_bukti'] ?? null,
                'catatan_tindak_lanjut' => $_POST['catatan_tindak_lanjut'] ?? null,
                'pic_pegawai_id' => $_POST['pic_pegawai_id'] ?? null,
                'prioritas_audit' => $_POST['prioritas_audit'] ?? 'OK',
                'status_drive' => $_POST['status_drive'] ?? 'Kosong',
                'status_portal_ppid' => $_POST['status_portal_ppid'] ?? 'Belum Tayang',
            ];
            if (isset($_POST['bobot_poin']) && $_POST['bobot_poin'] !== '') {
                $updateData['bobot_poin'] = $_POST['bobot_poin'];
            }
            $checklist->updateItem($id, $updateData);
            $_SESSION['flash_success'] = 'Item Halo KIP berhasil diperbarui.';
        }
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }

    $back = http_build_query(array_filter([
        'page' => $_POST['page'] ?? null,
        'status' => $_POST['filter_status'] ?? null,
        'kategori' => $_POST['filter_kategori'] ?? null,
        'baseline' => $_POST['filter_baseline'] ?? null,
        'prioritas' => $_POST['filter_prioritas'] ?? null,
        'q' => $_POST['filter_q'] ?? null,
    ]));
    redirect('admin/ppid/checklist.php' . ($back ? '?' . $back : ''));
}

// ------------------------------------------------------------------
// Data halaman
// ------------------------------------------------------------------
$filters = [
    'status_2027' => $_GET['status'] ?? '',
    'kategori_saq' => $_GET['kategori'] ?? '',
    'baseline_2026' => $_GET['baseline'] ?? '',
    'prioritas_audit' => $_GET['prioritas'] ?? '',
    'q' => $_GET['q'] ?? '',
];

$page = max(1, (int) ($_GET['page'] ?? 1));
$data = $checklist->getFiltered($filters, $page);
$total = $checklist->getTotalFiltered($filters);
$totalPages = (int) ceil($total / ITEMS_PER_PAGE);
$ringkasan = $checklist->getRingkasan();
$simulasiSaq = $checklist->getSimulasiSkorSaq();
$kategoriList = $checklist->getKategoriList();

$gapItems = array_filter(
    $ringkasan['gap_items'],
    fn($item) => $item['status_2027'] !== 'Lengkap'
);

$queryString = http_build_query(array_filter([
    'status' => $filters['status_2027'],
    'kategori' => $filters['kategori_saq'],
    'baseline' => $filters['baseline_2026'],
    'prioritas' => $filters['prioritas_audit'],
    'q' => $filters['q'],
]));

$statusColor = [
    'Kosong' => 'bg-red-100 text-red-700',
    'Sebagian' => 'bg-yellow-100 text-yellow-700',
    'Lengkap' => 'bg-green-100 text-green-700',
    'Perlu Pemutakhiran' => 'bg-blue-100 text-blue-700',
];

$pageTitle = 'Checklist Halo KIP';

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800"><i class="fa-solid fa-list-check text-bps-blue mr-2"></i>Checklist Halo KIP</h1>
            <p class="text-slate-500">75 item bukti dukung Portal PPID &amp; Halo KIP, beserta PIC dan catatan tindak lanjut.</p>
        </div>
        <a href="<?= base_url('admin/ppid/') ?>" class="inline-flex items-center gap-2 bg-white text-slate-600 border border-gray-200 px-5 py-2.5 rounded-xl font-semibold hover:bg-gray-50 transition w-fit">
            <i class="fa-solid fa-scale-balanced"></i> Tracker PPID
        </a>
    </div>

    <!-- KPI -->
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
        <div class="glass-card rounded-xl p-4 border-l-4 border-bps-blue">
            <p class="text-xs text-slate-500 font-semibold uppercase">Total Item</p>
            <p class="text-2xl font-bold text-slate-800"><?= $ringkasan['total'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-green-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Lengkap</p>
            <p class="text-2xl font-bold text-green-600"><?= $ringkasan['lengkap'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-yellow-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Sebagian</p>
            <p class="text-2xl font-bold text-yellow-600"><?= $ringkasan['sebagian'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-red-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Kosong</p>
            <p class="text-2xl font-bold text-red-600"><?= $ringkasan['kosong'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-blue-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Perlu Pemutakhiran</p>
            <p class="text-2xl font-bold text-blue-600"><?= $ringkasan['perlu_pemutakhiran'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-se-orange">
            <p class="text-xs text-slate-500 font-semibold uppercase">% Ada Bukti</p>
            <p class="text-2xl font-bold text-se-orange"><?= $ringkasan['persen_ada_bukti'] ?>%</p>
        </div>
    </div>

    <!-- Simulasi Skor SAQ -->
    <div class="bg-white rounded-2xl shadow-sm p-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
                <h3 class="font-bold text-slate-700"><i class="fa-solid fa-gauge-high mr-2 text-se-orange"></i>Simulasi Skor SAQ (Target &ge; 80,00)</h3>
                <p class="text-sm text-slate-500">Estimasi dari bobot butir berstatus <b>Lengkap</b> dan <b>Sudah Tayang</b> di portal PPID.</p>
            </div>
            <div class="flex items-end gap-2">
                <span class="text-4xl font-black <?= $simulasiSaq['lolos'] ? 'text-green-600' : 'text-se-orange' ?>"><?= number_format($simulasiSaq['skor'], 2, ',', '.') ?></span>
                <span class="text-slate-400 text-sm mb-1">/ <?= number_format($simulasiSaq['target'], 2, ',', '.') ?></span>
                <span class="mb-1 px-2 py-0.5 rounded-full text-xs font-bold <?= $simulasiSaq['lolos'] ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                    <?= $simulasiSaq['lolos'] ? 'LOLOS' : 'BELUM' ?>
                </span>
            </div>
        </div>

        <div class="w-full bg-slate-100 rounded-full h-4 mt-4 overflow-hidden">
            <div class="h-4 rounded-full <?= $simulasiSaq['lolos'] ? 'bg-gradient-to-r from-green-400 to-green-600' : 'bg-gradient-to-r from-se-orange to-se-coral' ?>"
                style="width: <?= min(100, $simulasiSaq['skor']) ?>%"></div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-4 text-sm">
            <div class="bg-slate-50 rounded-xl p-3">
                <p class="text-xs text-slate-400">Total bobot butir</p>
                <p class="font-bold text-slate-700"><?= number_format($simulasiSaq['total_bobot'], 2, ',', '.') ?></p>
            </div>
            <div class="bg-slate-50 rounded-xl p-3">
                <p class="text-xs text-slate-400">Jarak ke target</p>
                <p class="font-bold text-red-600"><?= number_format($simulasiSaq['jarak'], 2, ',', '.') ?></p>
            </div>
            <div class="bg-slate-50 rounded-xl p-3">
                <p class="text-xs text-slate-400">Butir Lengkap &amp; Tayang</p>
                <p class="font-bold text-slate-700"><?= $simulasiSaq['jumlah_butir_lengkap_tayang'] ?> / <?= $simulasiSaq['jumlah_butir'] ?></p>
            </div>
            <div class="bg-slate-50 rounded-xl p-3">
                <p class="text-xs text-slate-400">P0 tercatat</p>
                <p class="font-bold text-se-coral"><?= count($simulasiSaq['prioritas_p0']) ?></p>
            </div>
        </div>

        <?php if ($simulasiSaq['prioritas_p0'] !== []): ?>
            <div class="mt-4 border-t pt-3">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Prioritas P0 bobot tertinggi</p>
                <ul class="space-y-1 text-sm text-slate-600">
                    <?php foreach ($simulasiSaq['prioritas_p0'] as $p0): ?>
                        <li>
                            <span class="font-bold text-red-600">P0</span>
                            No. <?= (int) $p0['no_item'] ?> &middot; <?= sanitize($p0['item_bukti_dukung']) ?>
                            <span class="text-slate-400">(bobot <?= number_format((float) $p0['bobot_poin'], 4, ',', '.') ?>)</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>

    <!-- Gap 57-58 -->
    <?php if ($gapItems !== []): ?>
        <div class="bg-orange-50 border border-orange-200 rounded-2xl p-5">
            <h3 class="font-bold text-orange-700 mb-2"><i class="fa-solid fa-triangle-exclamation mr-2"></i>Pengingat Gap Monev KIP 2026 - Item 57 &amp; 58</h3>
            <ul class="space-y-1 text-sm text-orange-700">
                <?php foreach ($gapItems as $gap): ?>
                    <li>
                        <b>No. <?= (int) $gap['no_item'] ?>:</b> <?= sanitize($gap['item_bukti_dukung']) ?>
                        <span class="ml-1 px-2 py-0.5 rounded-full text-xs bg-white text-orange-600"><?= sanitize($gap['status_2027']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="text-xs text-orange-500 mt-2">Isi folder dengan SK PPID 2027, struktur, visi-misi, dan uraian tugas-fungsi PPID.</p>
        </div>
    <?php endif; ?>

    <!-- Filter -->
    <div class="bg-white rounded-2xl shadow-sm p-4">
        <form method="GET" action="" class="grid md:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Cari</label>
                <input type="text" name="q" value="<?= sanitize($filters['q']) ?>" placeholder="item / PIC / catatan"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Kategori SAQ</label>
                <select name="kategori" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <option value="">Semua</option>
                    <?php foreach ($kategoriList as $k): ?>
                        <option value="<?= sanitize($k) ?>" <?= $filters['kategori_saq'] === $k ? 'selected' : '' ?>><?= sanitize($k) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Status 2027</label>
                <select name="status" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <option value="">Semua</option>
                    <?php foreach (KipChecklist::STATUS as $s): ?>
                        <option value="<?= sanitize($s) ?>" <?= $filters['status_2027'] === $s ? 'selected' : '' ?>><?= sanitize($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Baseline 2026</label>
                <select name="baseline" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <option value="">Semua</option>
                    <?php foreach (KipChecklist::BASELINE as $b): ?>
                        <option value="<?= sanitize($b) ?>" <?= $filters['baseline_2026'] === $b ? 'selected' : '' ?>><?= sanitize($b) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Prioritas Audit</label>
                <select name="prioritas" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <option value="">Semua</option>
                    <?php foreach (KipChecklist::PRIORITAS as $p): ?>
                        <option value="<?= sanitize($p) ?>" <?= $filters['prioritas_audit'] === $p ? 'selected' : '' ?>><?= sanitize($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-bps-blue text-white px-4 py-2 rounded-lg hover:bg-bps-dark transition text-sm"><i class="fa-solid fa-filter mr-1"></i> Filter</button>
                <a href="<?= base_url('admin/ppid/checklist.php') ?>" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition text-sm"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>
    </div>

    <!-- Tabel Checklist -->
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 border-b flex items-center justify-between">
            <h3 class="font-bold text-slate-700"><i class="fa-solid fa-table-list mr-2 text-bps-blue"></i>75 Item Bukti Dukung</h3>
            <span class="text-sm text-slate-500"><?= $total ?> item ditampilkan</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1080px]">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">No</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Item Bukti Dukung</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">PIC / Target</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Baseline</th>
                        <th colspan="4" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status / Tautan Bukti / Catatan Tindak Lanjut</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if (empty($data)): ?>
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                                <i class="fa-solid fa-inbox text-3xl text-gray-300 block mb-2"></i>
                                Tidak ada item. Jalankan scripts/import_kip_checklist_2027.php.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($data as $item): ?>
                            <tr class="hover:bg-gray-50 align-top">
                                <td class="px-3 py-3 text-sm font-bold text-slate-700"><?= (int) $item['no_item'] ?></td>
                                <td class="px-3 py-3 text-sm max-w-[280px]">
                                    <div class="text-slate-700"><?= sanitize($item['item_bukti_dukung']) ?></div>
                                    <div class="text-xs text-slate-400 mt-1"><?= sanitize($item['kategori_saq'] ?? '-') ?></div>
                                </td>
                                <td class="px-3 py-3 text-sm">
                                    <div class="text-slate-600 text-xs"><?= sanitize($item['pic_nama'] ?? '-') ?></div>
                                    <div class="text-xs text-slate-400 mt-1"><?= sanitize($item['target_waktu'] ?? '-') ?></div>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="px-2 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600"><?= sanitize($item['baseline_2026']) ?></span>
                                </td>
                                <td colspan="4" class="px-3 py-3">
                                    <form method="POST" action="" class="grid md:grid-cols-6 gap-2 items-start">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="aksi" value="update_item">
                                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                        <input type="hidden" name="page" value="<?= $page ?>">
                                        <input type="hidden" name="filter_status" value="<?= sanitize($filters['status_2027']) ?>">
                                        <input type="hidden" name="filter_kategori" value="<?= sanitize($filters['kategori_saq']) ?>">
                                        <input type="hidden" name="filter_baseline" value="<?= sanitize($filters['baseline_2026']) ?>">
                                        <input type="hidden" name="filter_prioritas" value="<?= sanitize($filters['prioritas_audit']) ?>">
                                        <input type="hidden" name="filter_q" value="<?= sanitize($filters['q']) ?>">

                                        <select name="status_2027" class="border border-gray-300 rounded px-2 py-1 text-xs md:col-span-1">
                                            <?php foreach (KipChecklist::STATUS as $s): ?>
                                                <option value="<?= sanitize($s) ?>" <?= $item['status_2027'] === $s ? 'selected' : '' ?>><?= sanitize($s) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <select name="baseline_2026" class="border border-gray-300 rounded px-2 py-1 text-xs md:col-span-1">
                                            <?php foreach (KipChecklist::BASELINE as $b): ?>
                                                <option value="<?= sanitize($b) ?>" <?= $item['baseline_2026'] === $b ? 'selected' : '' ?>><?= sanitize($b) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <select name="pic_pegawai_id" class="border border-gray-300 rounded px-2 py-1 text-xs md:col-span-1">
                                            <option value="">PIC: <?= sanitize($item['pic_nama'] ?? '-') ?></option>
                                            <?php foreach ($pegawaiPool as $p): ?>
                                                <option value="<?= (int) $p['id'] ?>" <?= (int) ($item['pic_pegawai_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>#<?= (int) $p['no_pool'] ?> &middot; <?= sanitize($p['nama']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <select name="prioritas_audit" class="border border-gray-300 rounded px-2 py-1 text-xs md:col-span-1" title="Prioritas audit">
                                            <?php foreach (KipChecklist::PRIORITAS as $pr): ?>
                                                <option value="<?= sanitize($pr) ?>" <?= ($item['prioritas_audit'] ?? 'OK') === $pr ? 'selected' : '' ?>>Prioritas: <?= sanitize($pr) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <select name="status_drive" class="border border-gray-300 rounded px-2 py-1 text-xs md:col-span-1" title="Status Drive">
                                            <?php foreach (KipChecklist::STATUS_DRIVE as $sd): ?>
                                                <option value="<?= sanitize($sd) ?>" <?= ($item['status_drive'] ?? 'Kosong') === $sd ? 'selected' : '' ?>>Drive: <?= sanitize($sd) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <select name="status_portal_ppid" class="border border-gray-300 rounded px-2 py-1 text-xs md:col-span-1" title="Status Portal PPID">
                                            <?php foreach (KipChecklist::STATUS_PORTAL as $sp): ?>
                                                <option value="<?= sanitize($sp) ?>" <?= ($item['status_portal_ppid'] ?? 'Belum Tayang') === $sp ? 'selected' : '' ?>>Portal: <?= sanitize($sp) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="number" step="0.0001" min="0" name="bobot_poin" value="<?= sanitize((string) ($item['bobot_poin'] ?? '0')) ?>" placeholder="Bobot"
                                            class="border border-gray-300 rounded px-2 py-1 text-xs md:col-span-1" title="Bobot poin SAQ">
                                        <input type="text" name="tautan_bukti" value="<?= sanitize($item['tautan_bukti'] ?? '') ?>" placeholder="URL / path bukti"
                                            class="border border-gray-300 rounded px-2 py-1 text-xs md:col-span-1">
                                        <textarea name="catatan_tindak_lanjut" rows="2" placeholder="Catatan tindak lanjut..."
                                            class="border border-gray-300 rounded px-2 py-1 text-xs md:col-span-2"><?= sanitize($item['catatan_tindak_lanjut'] ?? '') ?></textarea>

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
