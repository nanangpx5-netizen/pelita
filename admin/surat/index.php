<?php
/**
 * PELITA - Admin Tracking Surat Permintaan Data PST
 * Surat masuk lintas instansi, PIC/tim teknis, balasan, arsip PDF, dan SLA.
 * @version 1.0.0
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/LampiranUploader.php';
require_once CLASSES_PATH . '/PiketPst.php';
require_once CLASSES_PATH . '/PermohonanLayanan.php';
require_once CLASSES_PATH . '/SuratPermintaanData.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/csrf.php';

require_login();
$currentModule = 'pst';
require_module_role('pst');

$surat = new SuratPermintaanData();
$piket = new PiketPst();
$permohonanModel = new PermohonanLayanan();

// ------------------------------------------------------------------
// Aksi POST (PRG)
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $_SESSION['flash_error'] = 'Sesi telah berakhir. Silakan coba lagi.';
        redirect('admin/surat/');
    }

    if (!can_mutate_module('pst')) {
        $_SESSION['flash_error'] = 'Akun Anda hanya memiliki akses baca (viewer) pada modul ini.';
        redirect('admin/surat/');
    }

    $aksiPost = (string) ($_POST['aksi'] ?? '');
    if (module_role('pst') === 'anggota' && (str_contains($aksiPost, 'hapus') || str_contains($aksiPost, 'delete'))) {
        $_SESSION['flash_error'] = 'Penghapusan data hanya untuk Admin modul ini. Hubungi Admin/Super Admin.';
        redirect('admin/surat/');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    try {
        switch ($aksi) {
            case 'simpan':
                $data = [
                    'permohonan_id' => $_POST['permohonan_id'] ?? null,
                    'nomor_surat_masuk' => $_POST['nomor_surat_masuk'] ?? '',
                    'tanggal_surat' => $_POST['tanggal_surat'] ?? null,
                    'tanggal_diterima' => $_POST['tanggal_diterima'] ?? null,
                    'instansi_pengirim' => $_POST['instansi_pengirim'] ?? '',
                    'perihal' => $_POST['perihal'] ?? null,
                    'daftar_indikator' => $_POST['daftar_indikator'] ?? null,
                    'tim_teknis' => $_POST['tim_teknis'] ?? null,
                    'pic_pegawai_id' => $_POST['pic_pegawai_id'] ?? null,
                    'batas_sla' => $_POST['batas_sla'] ?? null,
                    'status' => $_POST['status'] ?? 'Masuk',
                    'nomor_surat_balasan' => $_POST['nomor_surat_balasan'] ?? null,
                    'tanggal_balasan' => $_POST['tanggal_balasan'] ?? null,
                    'catatan' => $_POST['catatan'] ?? null,
                ];

                // Arsip PDF surat masuk / balasan (opsional).
                if (!empty($_FILES['arsip_masuk']['name'])) {
                    $path = $surat->simpanArsip($_FILES['arsip_masuk']);
                    if ($path !== null) {
                        if ($id > 0) {
                            $lama = $surat->getById($id);
                            LampiranUploader::remove($lama['arsip_masuk_path'] ?? null);
                        }
                        $data['arsip_masuk_path'] = $path;
                    }
                }
                if (!empty($_FILES['arsip_balasan']['name'])) {
                    $path = $surat->simpanArsip($_FILES['arsip_balasan']);
                    if ($path !== null) {
                        if ($id > 0) {
                            $lama = $surat->getById($id);
                            LampiranUploader::remove($lama['arsip_balasan_path'] ?? null);
                        }
                        $data['arsip_balasan_path'] = $path;
                    }
                }

                if ($id > 0) {
                    $surat->update($id, $data);
                    $_SESSION['flash_success'] = 'Surat permintaan data berhasil diperbarui.';
                } else {
                    $newId = $surat->create($data);
                    $_SESSION['flash_success'] = 'Surat permintaan data berhasil dicatat (ID ' . $newId . ').';
                }
                break;

            case 'selesai':
                $surat->selesai($id);
                $_SESSION['flash_success'] = 'Surat ditandai selesai.';
                break;

            case 'hapus':
                if ($surat->delete($id)) {
                    $_SESSION['flash_success'] = 'Surat berhasil dihapus.';
                } else {
                    $_SESSION['flash_error'] = 'Surat tidak ditemukan.';
                }
                break;
        }
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }

    redirect('admin/surat/');
}

// ------------------------------------------------------------------
// Data halaman
// ------------------------------------------------------------------
$filters = [
    'status' => $_GET['status'] ?? '',
    'tim_teknis' => $_GET['tim'] ?? '',
    'pic_pegawai_id' => $_GET['pic'] ?? '',
    'tanggal_dari' => $_GET['dari'] ?? '',
    'tanggal_sampai' => $_GET['sampai'] ?? '',
    'q' => $_GET['q'] ?? '',
];

$page = max(1, (int) ($_GET['page'] ?? 1));
$data = $surat->getFiltered($filters, $page);
$total = $surat->getTotalFiltered($filters);
$totalPages = (int) ceil($total / ITEMS_PER_PAGE);
$stats = $surat->getStats();
$pegawaiList = $piket->getPoolPiket();
$permohonanList = $permohonanModel->getFiltered([], 1, 100);
$edit = isset($_GET['edit']) ? $surat->getById((int) $_GET['edit']) : null;

$queryString = http_build_query(array_filter([
    'status' => $filters['status'],
    'tim' => $filters['tim_teknis'],
    'pic' => $filters['pic_pegawai_id'],
    'dari' => $filters['tanggal_dari'],
    'sampai' => $filters['tanggal_sampai'],
    'q' => $filters['q'],
]));

$pageTitle = 'Surat Permintaan Data';

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800"><i class="fa-solid fa-envelope-open-text text-bps-blue mr-2"></i>Surat Permintaan Data</h1>
            <p class="text-slate-500">Tracking surat masuk OPD/instansi, PIC, balasan, arsip PDF, dan SLA.</p>
        </div>
        <?php if ($edit): ?>
            <a href="<?= base_url('admin/surat/') ?>" class="inline-flex items-center gap-2 bg-gray-200 text-gray-700 px-5 py-2.5 rounded-xl font-semibold hover:bg-gray-300 transition w-fit">
                <i class="fa-solid fa-xmark"></i> Batal Edit
            </a>
        <?php endif; ?>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
        <div class="glass-card rounded-xl p-4 border-l-4 border-bps-blue">
            <p class="text-xs text-slate-500 font-semibold uppercase">Total</p>
            <p class="text-2xl font-bold text-slate-800"><?= $stats['total'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-yellow-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Masuk</p>
            <p class="text-2xl font-bold text-yellow-600"><?= $stats['masuk'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-blue-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Diproses</p>
            <p class="text-2xl font-bold text-blue-600"><?= $stats['diproses'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-se-teal">
            <p class="text-xs text-slate-500 font-semibold uppercase">Dibalas</p>
            <p class="text-2xl font-bold text-se-teal"><?= $stats['dibalas'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-green-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Selesai</p>
            <p class="text-2xl font-bold text-green-600"><?= $stats['selesai'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-red-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Lewat SLA</p>
            <p class="text-2xl font-bold text-red-600"><?= $stats['lewat_sla'] ?></p>
        </div>
    </div>

    <!-- Form Surat -->
    <div class="bg-white rounded-2xl shadow-sm p-6">
        <h3 class="font-bold text-slate-700 mb-4">
            <i class="fa-solid fa-envelope-circle-check mr-2 text-se-orange"></i>
            <?= $edit ? 'Ubah Surat ID ' . (int) $edit['id'] : 'Tambah Surat Masuk' ?>
        </h3>

        <form method="POST" action="" enctype="multipart/form-data" class="space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="simpan">
            <?php if ($edit): ?>
                <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
            <?php endif; ?>

            <div class="grid md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Nomor Surat Masuk <span class="text-red-500">*</span></label>
                    <input type="text" name="nomor_surat_masuk" required value="<?= sanitize($edit['nomor_surat_masuk'] ?? '') ?>"
                        placeholder="mis. 470/1234/2026"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Tanggal Surat</label>
                    <input type="date" name="tanggal_surat" value="<?= sanitize($edit['tanggal_surat'] ?? '') ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Tanggal Diterima</label>
                    <input type="date" name="tanggal_diterima" value="<?= sanitize($edit['tanggal_diterima'] ?? date('Y-m-d')) ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Batas SLA</label>
                    <input type="date" name="batas_sla" value="<?= sanitize($edit['batas_sla'] ?? '') ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                    <p class="text-xs text-slate-400 mt-1">Kosong = otomatis +<?= SuratPermintaanData::SLA_HARI_KERJA ?> hari kerja dari tanggal diterima.</p>
                </div>
            </div>

            <div class="grid md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Instansi Pengirim <span class="text-red-500">*</span></label>
                    <input type="text" name="instansi_pengirim" required value="<?= sanitize($edit['instansi_pengirim'] ?? '') ?>"
                        placeholder="mis. Dinas Pertanian Kab. Jember"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Perihal</label>
                    <input type="text" name="perihal" value="<?= sanitize($edit['perihal'] ?? '') ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Tim Teknis</label>
                    <select name="tim_teknis" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                        <option value="">-</option>
                        <?php foreach (SuratPermintaanData::TIM_TEKNIS as $t): ?>
                            <option value="<?= sanitize($t) ?>" <?= ($edit['tim_teknis'] ?? '') === $t ? 'selected' : '' ?>><?= sanitize($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-600 mb-1">Daftar Indikator / Data yang Diminta</label>
                <textarea name="daftar_indikator" rows="2" placeholder="mis. Luas panen padi, produksi jagung, harga gabah"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue"><?= sanitize($edit['daftar_indikator'] ?? '') ?></textarea>
            </div>

            <div class="grid md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">PIC</label>
                    <select name="pic_pegawai_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                        <option value="">-</option>
                        <?php foreach ($pegawaiList as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= (int) ($edit['pic_pegawai_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>#<?= (int) $p['no_pool'] ?> &middot; <?= sanitize($p['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Status</label>
                    <select name="status" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                        <?php foreach (SuratPermintaanData::STATUS as $s): ?>
                            <option value="<?= sanitize($s) ?>" <?= ($edit['status'] ?? 'Masuk') === $s ? 'selected' : '' ?>><?= sanitize($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Tautkan Tiket</label>
                    <select name="permohonan_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                        <option value="">- Tidak ditautkan -</option>
                        <?php foreach ($permohonanList as $pm): ?>
                            <option value="<?= (int) $pm['id'] ?>" <?= (int) ($edit['permohonan_id'] ?? 0) === (int) $pm['id'] ? 'selected' : '' ?>><?= sanitize($pm['kode_tiket']) ?> &middot; <?= sanitize($pm['nama_pemohon']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Arsip Surat Masuk (PDF)</label>
                    <input type="file" name="arsip_masuk" accept=".pdf" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <?php if ($edit && !empty($edit['arsip_masuk_path'])): ?>
                        <p class="text-xs text-slate-500 mt-1">
                            <a href="<?= base_url($edit['arsip_masuk_path']) ?>" target="_blank" class="text-bps-blue hover:underline">Arsip saat ini</a>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="grid md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Nomor Surat Balasan</label>
                    <input type="text" name="nomor_surat_balasan" value="<?= sanitize($edit['nomor_surat_balasan'] ?? '') ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Tanggal Balasan</label>
                    <input type="date" name="tanggal_balasan" value="<?= sanitize($edit['tanggal_balasan'] ?? '') ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Arsip Balasan (PDF)</label>
                    <input type="file" name="arsip_balasan" accept=".pdf" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <?php if ($edit && !empty($edit['arsip_balasan_path'])): ?>
                        <p class="text-xs text-slate-500 mt-1">
                            <a href="<?= base_url($edit['arsip_balasan_path']) ?>" target="_blank" class="text-bps-blue hover:underline">Arsip saat ini</a>
                        </p>
                    <?php endif; ?>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="bg-bps-blue text-white px-6 py-2.5 rounded-xl font-semibold hover:bg-bps-dark transition w-full">
                        <i class="fa-solid fa-floppy-disk mr-2"></i> <?= $edit ? 'Perbarui' : 'Simpan' ?>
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
        <form method="GET" action="" class="grid md:grid-cols-3 lg:grid-cols-7 gap-3 items-end">
            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-slate-500 mb-1">Cari</label>
                <input type="text" name="q" value="<?= sanitize($filters['q']) ?>" placeholder="nomor surat / instansi / perihal"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Status</label>
                <select name="status" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <option value="">Semua</option>
                    <?php foreach (SuratPermintaanData::STATUS as $s): ?>
                        <option value="<?= sanitize($s) ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= sanitize($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Tim Teknis</label>
                <select name="tim" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <option value="">Semua</option>
                    <?php foreach (SuratPermintaanData::TIM_TEKNIS as $t): ?>
                        <option value="<?= sanitize($t) ?>" <?= $filters['tim_teknis'] === $t ? 'selected' : '' ?>><?= sanitize($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Dari</label>
                <input type="date" name="dari" value="<?= sanitize($filters['tanggal_dari']) ?>" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Sampai</label>
                <input type="date" name="sampai" value="<?= sanitize($filters['tanggal_sampai']) ?>" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-bps-blue text-white px-4 py-2 rounded-lg hover:bg-bps-dark transition text-sm"><i class="fa-solid fa-filter mr-1"></i> Filter</button>
                <a href="<?= base_url('admin/surat/') ?>" class="bg-gray-200 text-gray-700 px-3 py-2 rounded-lg hover:bg-gray-300 transition text-sm"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>
    </div>

    <!-- Daftar Surat -->
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 border-b flex items-center justify-between">
            <h3 class="font-bold text-slate-700"><i class="fa-solid fa-list-check mr-2 text-bps-blue"></i>Daftar Surat</h3>
            <span class="text-sm text-slate-500"><?= $total ?> surat</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nomor / Tanggal</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Instansi / Perihal</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tim / PIC</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">SLA</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Balasan</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if (empty($data)): ?>
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                <i class="fa-solid fa-envelope-open text-3xl text-gray-300 block mb-2"></i>
                                Belum ada surat permintaan data
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($data as $row): ?>
                            <?php
                            $sla = $surat->getSlaInfo($row);
                            $statusColor = match ($row['status']) {
                                'Masuk' => 'bg-yellow-100 text-yellow-700',
                                'Diproses' => 'bg-blue-100 text-blue-700',
                                'Dibalas' => 'bg-teal-100 text-teal-700',
                                'Selesai' => 'bg-green-100 text-green-700',
                                default => 'bg-slate-100 text-slate-600',
                            };
                            ?>
                            <tr class="hover:bg-gray-50 align-top">
                                <td class="px-4 py-3 text-sm">
                                    <div class="font-bold text-bps-blue"><?= sanitize($row['nomor_surat_masuk']) ?></div>
                                    <div class="text-xs text-slate-500">Surat: <?= $row['tanggal_surat'] ? format_tanggal($row['tanggal_surat'], 'd/m/Y') : '-' ?></div>
                                    <div class="text-xs text-slate-500">Diterima: <?= $row['tanggal_diterima'] ? format_tanggal($row['tanggal_diterima'], 'd/m/Y') : '-' ?></div>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <div class="font-semibold text-slate-800"><?= sanitize($row['instansi_pengirim']) ?></div>
                                    <div class="text-xs text-slate-500"><?= sanitize($row['perihal'] ?? '-') ?></div>
                                    <?php if (!empty($row['daftar_indikator'])): ?>
                                        <div class="text-xs text-slate-400 italic mt-1 line-clamp-2"><?= sanitize($row['daftar_indikator']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <div class="text-slate-700"><?= $row['tim_teknis'] ? sanitize($row['tim_teknis']) : '-' ?></div>
                                    <div class="text-xs text-slate-500"><?= $row['pic_nama'] ? sanitize($row['pic_nama']) : 'PIC belum ditentukan' ?></div>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="<?= $sla['class'] ?> px-2 py-1 rounded-full text-xs font-semibold inline-flex items-center gap-1">
                                        <i class="fa-solid fa-clock"></i> <?= sanitize($sla['label']) ?>
                                    </span>
                                    <div class="text-xs text-slate-400 mt-1"><?= $row['batas_sla'] ? format_tanggal($row['batas_sla'], 'd/m/Y') : '-' ?></div>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="<?= $statusColor ?> px-2 py-1 rounded-full text-xs font-semibold"><?= sanitize($row['status']) ?></span>
                                    <?php if (!empty($row['arsip_masuk_path'])): ?>
                                        <div class="mt-1"><a href="<?= base_url($row['arsip_masuk_path']) ?>" target="_blank" class="text-xs text-bps-blue hover:underline"><i class="fa-solid fa-file-pdf mr-1"></i>Arsip masuk</a></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <?php if (!empty($row['nomor_surat_balasan'])): ?>
                                        <div class="font-semibold text-slate-700"><?= sanitize($row['nomor_surat_balasan']) ?></div>
                                        <div class="text-xs text-slate-500"><?= $row['tanggal_balasan'] ? format_tanggal($row['tanggal_balasan'], 'd/m/Y') : '-' ?></div>
                                    <?php else: ?>
                                        <span class="text-gray-400 text-xs">Belum dibalas</span>
                                    <?php endif; ?>
                                    <?php if (!empty($row['arsip_balasan_path'])): ?>
                                        <div class="mt-1"><a href="<?= base_url($row['arsip_balasan_path']) ?>" target="_blank" class="text-xs text-bps-blue hover:underline"><i class="fa-solid fa-file-pdf mr-1"></i>Arsip balasan</a></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        <a href="?edit=<?= (int) $row['id'] ?>&<?= $queryString ?>"
                                            class="bg-bps-blue text-white px-2.5 py-1 rounded-lg text-xs hover:bg-bps-dark transition" title="Edit">
                                            <i class="fa-solid fa-pen"></i>
                                        </a>
                                        <?php if ($row['status'] !== 'Selesai'): ?>
                                            <form method="POST" action="" class="inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="aksi" value="selesai">
                                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                <button type="submit" class="bg-green-500 text-white px-2.5 py-1 rounded-lg text-xs hover:bg-green-600 transition" title="Tandai Selesai">
                                                    <i class="fa-solid fa-check"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="POST" action="" class="inline" onsubmit="return confirm('Hapus surat ini?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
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

        <!-- Pagination -->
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
