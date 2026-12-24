<?php
/**
 * PELITA - Admin Catatan Konsultasi PST
 * Daftar, tambah/edit, upload bukti, dan cetak laporan konsultasi.
 * @version 1.0.0
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/LampiranUploader.php';
require_once CLASSES_PATH . '/PiketPst.php';
require_once CLASSES_PATH . '/PermohonanLayanan.php';
require_once CLASSES_PATH . '/KonsultasiCatatan.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/csrf.php';

require_login();
$currentModule = 'pst';
require_module_role('pst');

$konsultasi = new KonsultasiCatatan();
$piket = new PiketPst();
$permohonanModel = new PermohonanLayanan();

// ------------------------------------------------------------------
// Aksi POST (PRG)
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $_SESSION['flash_error'] = 'Sesi telah berakhir. Silakan coba lagi.';
        redirect('admin/konsultasi/');
    }

    if (!can_mutate_module('pst')) {
        $_SESSION['flash_error'] = 'Akun Anda hanya memiliki akses baca (viewer) pada modul ini.';
        redirect('admin/konsultasi/');
    }

    $aksiPost = (string) ($_POST['aksi'] ?? '');
    if (module_role('pst') === 'anggota' && (str_contains($aksiPost, 'hapus') || str_contains($aksiPost, 'delete'))) {
        $_SESSION['flash_error'] = 'Penghapusan data hanya untuk Admin modul ini. Hubungi Admin/Super Admin.';
        redirect('admin/konsultasi/');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    try {
        switch ($aksi) {
            case 'simpan':
                $data = [
                    'permohonan_id' => $_POST['permohonan_id'] ?? null,
                    'tanggal_konsultasi' => $_POST['tanggal_konsultasi'] ?? date('Y-m-d'),
                    'waktu_konsultasi' => $_POST['waktu_konsultasi'] ?? null,
                    'kanal' => $_POST['kanal'] ?? '',
                    'nama_konsumen' => $_POST['nama_konsumen'] ?? '',
                    'instansi' => $_POST['instansi'] ?? null,
                    'kontak' => $_POST['kontak'] ?? null,
                    'topik_diskusi' => $_POST['topik_diskusi'] ?? null,
                    'uraian_layanan' => $_POST['uraian_layanan'] ?? '',
                    'tindak_lanjut' => $_POST['tindak_lanjut'] ?? null,
                    'tujuan_pelayanan' => $_POST['tujuan_pelayanan'] ?? null,
                    'petugas_id' => $_POST['petugas_id'] ?? null,
                    'nama_petugas' => $_POST['nama_petugas'] ?? null,
                ];

                // Upload lampiran (opsional, jpg/jpeg/png/pdf maks 5 MB).
                if (!empty($_FILES['lampiran']['name'])) {
                    $path = $konsultasi->simpanLampiran($_FILES['lampiran']);
                    if ($path !== null) {
                        if ($id > 0) {
                            $lama = $konsultasi->getById($id);
                            if (!empty($lama['lampiran_path'])) {
                                LampiranUploader::remove((string) $lama['lampiran_path']);
                            }
                        }
                        $data['lampiran_path'] = $path;
                    }
                }

                if ($id > 0) {
                    $konsultasi->update($id, $data);
                    $_SESSION['flash_success'] = 'Catatan konsultasi berhasil diperbarui.';
                } else {
                    $newId = $konsultasi->create($data);
                    $_SESSION['flash_success'] = 'Catatan konsultasi berhasil dibuat (ID ' . $newId . ').';
                }
                break;

            case 'hapus':
                if ($konsultasi->delete($id)) {
                    $_SESSION['flash_success'] = 'Catatan konsultasi berhasil dihapus.';
                } else {
                    $_SESSION['flash_error'] = 'Catatan konsultasi tidak ditemukan.';
                }
                break;
        }
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }

    redirect('admin/konsultasi/');
}

// ------------------------------------------------------------------
// Data halaman
// ------------------------------------------------------------------
$filters = [
    'kanal' => $_GET['kanal'] ?? '',
    'petugas_id' => $_GET['petugas'] ?? '',
    'tanggal_dari' => $_GET['dari'] ?? '',
    'tanggal_sampai' => $_GET['sampai'] ?? '',
    'q' => $_GET['q'] ?? '',
];

$page = max(1, (int) ($_GET['page'] ?? 1));
$data = $konsultasi->getFiltered($filters, $page);
$total = $konsultasi->getTotalFiltered($filters);
$totalPages = (int) ceil($total / ITEMS_PER_PAGE);
$stats = $konsultasi->getStats();
$pegawaiList = $piket->getPoolPiket();
$permohonanList = $permohonanModel->getFiltered([], 1, 100);
$edit = isset($_GET['edit']) ? $konsultasi->getById((int) $_GET['edit']) : null;

$queryString = http_build_query(array_filter([
    'kanal' => $filters['kanal'],
    'petugas' => $filters['petugas_id'],
    'dari' => $filters['tanggal_dari'],
    'sampai' => $filters['tanggal_sampai'],
    'q' => $filters['q'],
]));

$pageTitle = 'Catatan Konsultasi';

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800"><i class="fa-solid fa-comments text-bps-blue mr-2"></i>Catatan Konsultasi PST</h1>
            <p class="text-slate-500">Bukti konsultasi statistik, tindak lanjut, dan lampiran pendukung.</p>
        </div>
        <?php if ($edit): ?>
            <a href="<?= base_url('admin/konsultasi/') ?>" class="inline-flex items-center gap-2 bg-gray-200 text-gray-700 px-5 py-2.5 rounded-xl font-semibold hover:bg-gray-300 transition w-fit">
                <i class="fa-solid fa-xmark"></i> Batal Edit
            </a>
        <?php endif; ?>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="glass-card rounded-xl p-4 border-l-4 border-bps-blue">
            <p class="text-xs text-slate-500 font-semibold uppercase">Total Catatan</p>
            <p class="text-2xl font-bold text-slate-800"><?= $stats['total'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-se-orange">
            <p class="text-xs text-slate-500 font-semibold uppercase">Bulan Ini</p>
            <p class="text-2xl font-bold text-se-orange"><?= $stats['bulan_ini'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-se-teal">
            <p class="text-xs text-slate-500 font-semibold uppercase">Dengan Lampiran</p>
            <p class="text-2xl font-bold text-se-teal"><?= $stats['dengan_lampiran'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-purple-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Kanal Terbanyak</p>
            <p class="text-lg font-bold text-purple-600"><?= sanitize($stats['per_kanal'][0]['kanal'] ?? '-') ?></p>
        </div>
    </div>

    <!-- Form Catatan -->
    <div class="bg-white rounded-2xl shadow-sm p-6">
        <h3 class="font-bold text-slate-700 mb-4">
            <i class="fa-solid fa-pen-to-square mr-2 text-se-orange"></i>
            <?= $edit ? 'Ubah Catatan ' . sanitize($edit['kode_catatan']) : 'Tambah Catatan Konsultasi' ?>
        </h3>

        <form method="POST" action="" enctype="multipart/form-data" class="space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="simpan">
            <?php if ($edit): ?>
                <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
            <?php endif; ?>

            <div class="grid md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Tanggal <span class="text-red-500">*</span></label>
                    <input type="date" name="tanggal_konsultasi" required
                        value="<?= sanitize($edit['tanggal_konsultasi'] ?? date('Y-m-d')) ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Waktu</label>
                    <input type="time" name="waktu_konsultasi"
                        value="<?= sanitize($edit ? str_replace(' WIB', '', (string) ($edit['waktu_konsultasi'] ?? '')) : date('H:i')) ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Kanal <span class="text-red-500">*</span></label>
                    <select name="kanal" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                        <option value="">-- Pilih Kanal --</option>
                        <?php foreach (KonsultasiCatatan::KANAL as $k): ?>
                            <option value="<?= sanitize($k) ?>" <?= ($edit['kanal'] ?? '') === $k ? 'selected' : '' ?>><?= sanitize($k) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Nama Konsumen <span class="text-red-500">*</span></label>
                    <input type="text" name="nama_konsumen" required value="<?= sanitize($edit['nama_konsumen'] ?? '') ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Instansi</label>
                    <input type="text" name="instansi" value="<?= sanitize($edit['instansi'] ?? '') ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Kontak (HP/WA/Email)</label>
                    <input type="text" name="kontak" value="<?= sanitize($edit['kontak'] ?? '') ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-600 mb-1">Topik Diskusi</label>
                <input type="text" name="topik_diskusi" value="<?= sanitize($edit['topik_diskusi'] ?? '') ?>"
                    placeholder="mis. Kebutuhan data produksi pertanian"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
            </div>

            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Uraian Layanan <span class="text-red-500">*</span></label>
                    <textarea name="uraian_layanan" rows="3" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue"><?= sanitize($edit['uraian_layanan'] ?? '') ?></textarea>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Tindak Lanjut</label>
                    <textarea name="tindak_lanjut" rows="3" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue"><?= sanitize($edit['tindak_lanjut'] ?? '') ?></textarea>
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-600 mb-1">Tujuan Pelayanan</label>
                <textarea name="tujuan_pelayanan" rows="2" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue"><?= sanitize($edit['tujuan_pelayanan'] ?? '') ?></textarea>
            </div>

            <div class="grid md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Petugas PST</label>
                    <select name="petugas_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                        <option value="">-</option>
                        <?php foreach ($pegawaiList as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= (int) ($edit['petugas_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>
                                #<?= (int) $p['no_pool'] ?> &middot; <?= sanitize($p['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Nama Petugas (manual)</label>
                    <input type="text" name="nama_petugas" value="<?= sanitize($edit['nama_petugas'] ?? '') ?>"
                        placeholder="Kosongkan untuk mengikuti pilihan petugas"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Tautkan Tiket</label>
                    <select name="permohonan_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                        <option value="">- Tidak ditautkan -</option>
                        <?php foreach ($permohonanList as $pm): ?>
                            <option value="<?= (int) $pm['id'] ?>" <?= (int) ($edit['permohonan_id'] ?? 0) === (int) $pm['id'] ? 'selected' : '' ?>>
                                <?= sanitize($pm['kode_tiket']) ?> &middot; <?= sanitize($pm['nama_pemohon']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid md:grid-cols-2 gap-4 items-end">
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Lampiran Bukti (jpg/jpeg/png/pdf, maks 5 MB)</label>
                    <input type="file" name="lampiran" accept=".jpg,.jpeg,.png,.pdf"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <?php if ($edit && !empty($edit['lampiran_path'])): ?>
                        <p class="text-xs text-slate-500 mt-1">
                            Lampiran saat ini:
                            <a href="<?= base_url($edit['lampiran_path']) ?>" target="_blank" class="text-bps-blue hover:underline"><?= sanitize($edit['lampiran_path']) ?></a>
                        </p>
                    <?php endif; ?>
                </div>
                <div>
                    <button type="submit" class="bg-bps-blue text-white px-6 py-3 rounded-xl font-semibold hover:bg-bps-dark transition">
                        <i class="fa-solid fa-floppy-disk mr-2"></i> <?= $edit ? 'Perbarui Catatan' : 'Simpan Catatan' ?>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Filter -->
    <div class="bg-white rounded-2xl shadow-sm p-4">
        <form method="GET" action="" class="grid md:grid-cols-3 lg:grid-cols-6 gap-3 items-end">
            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-slate-500 mb-1">Cari</label>
                <input type="text" name="q" value="<?= sanitize($filters['q']) ?>" placeholder="kode / konsumen / topik"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Kanal</label>
                <select name="kanal" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <option value="">Semua</option>
                    <?php foreach (KonsultasiCatatan::KANAL as $k): ?>
                        <option value="<?= sanitize($k) ?>" <?= $filters['kanal'] === $k ? 'selected' : '' ?>><?= sanitize($k) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Petugas</label>
                <select name="petugas" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <option value="">Semua</option>
                    <?php foreach ($pegawaiList as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= (int) $filters['petugas_id'] === (int) $p['id'] ? 'selected' : '' ?>>#<?= (int) $p['no_pool'] ?> &middot; <?= sanitize($p['nama']) ?></option>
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
            <div class="flex gap-2 lg:col-span-6">
                <button type="submit" class="bg-bps-blue text-white px-4 py-2 rounded-lg hover:bg-bps-dark transition text-sm"><i class="fa-solid fa-filter mr-1"></i> Filter</button>
                <a href="<?= base_url('admin/konsultasi/') ?>" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition text-sm"><i class="fa-solid fa-rotate-left mr-1"></i> Reset</a>
            </div>
        </form>
    </div>

    <!-- Daftar Catatan -->
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 border-b flex items-center justify-between">
            <h3 class="font-bold text-slate-700"><i class="fa-solid fa-list-check mr-2 text-bps-blue"></i>Daftar Catatan</h3>
            <span class="text-sm text-slate-500"><?= $total ?> catatan</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kode / Tanggal</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Konsumen</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kanal</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Petugas</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tiket</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Lampiran</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if (empty($data)): ?>
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                <i class="fa-solid fa-comment-slash text-3xl text-gray-300 block mb-2"></i>
                                Belum ada catatan konsultasi
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($data as $row): ?>
                            <?php
                            $ext = !empty($row['lampiran_path']) ? strtolower(pathinfo((string) $row['lampiran_path'], PATHINFO_EXTENSION)) : '';
                            $extIcon = match ($ext) {
                                'pdf' => 'fa-file-pdf text-red-500',
                                'png', 'jpg', 'jpeg' => 'fa-file-image text-blue-500',
                                default => 'fa-paperclip text-slate-400',
                            };
                            ?>
                            <tr class="hover:bg-gray-50 align-top">
                                <td class="px-4 py-3 text-sm">
                                    <div class="font-bold text-bps-blue"><?= sanitize($row['kode_catatan']) ?></div>
                                    <div class="text-xs text-slate-500"><?= format_tanggal($row['tanggal_konsultasi'], 'd/m/Y') ?> <?= sanitize($row['waktu_konsultasi'] ?? '') ?></div>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <div class="font-semibold text-slate-800"><?= sanitize($row['nama_konsumen']) ?></div>
                                    <div class="text-xs text-slate-500"><?= sanitize($row['instansi'] ?? '-') ?></div>
                                    <?php if (!empty($row['topik_diskusi'])): ?>
                                        <div class="text-xs text-slate-400 italic mt-1"><?= sanitize($row['topik_diskusi']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full text-xs font-semibold"><?= sanitize($row['kanal']) ?></span>
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-600"><?= sanitize($row['petugas_nama'] ?? $row['nama_petugas'] ?? '-') ?></td>
                                <td class="px-4 py-3 text-sm">
                                    <?= $row['kode_tiket'] ? '<span class="text-xs bg-blue-50 text-blue-700 px-2 py-0.5 rounded-full">' . sanitize($row['kode_tiket']) . '</span>' : '<span class="text-gray-400 text-xs">-</span>' ?>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <?php if (!empty($row['lampiran_path'])): ?>
                                        <a href="<?= base_url($row['lampiran_path']) ?>" target="_blank" class="hover:underline">
                                            <i class="fa-solid <?= $extIcon ?> mr-1"></i><?= strtoupper($ext) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-gray-400 text-xs">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-1">
                                        <a href="?edit=<?= (int) $row['id'] ?>&<?= $queryString ?>"
                                            class="bg-bps-blue text-white px-2.5 py-1 rounded-lg text-xs hover:bg-bps-dark transition" title="Edit">
                                            <i class="fa-solid fa-pen"></i>
                                        </a>
                                        <a href="<?= base_url('admin/konsultasi/cetak.php') ?>?id=<?= (int) $row['id'] ?>" target="_blank"
                                            class="bg-se-teal text-white px-2.5 py-1 rounded-lg text-xs hover:bg-teal-700 transition" title="Cetak Laporan">
                                            <i class="fa-solid fa-print"></i>
                                        </a>
                                        <form method="POST" action="" class="inline" onsubmit="return confirm('Hapus catatan ini?')">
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
