<?php
/**
 * PELITA - Admin Tracker Permohonan Informasi Publik (PPID)
 * UU 14/2008 & Perki 1/2021: registrasi 3 hari kerja, jawaban 10 hari kerja,
 * perpanjangan 7 hari kerja (total maksimal 17 hari kerja).
 * @version 1.0.0
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/PiketPst.php';
require_once CLASSES_PATH . '/HumasPengaduan.php';
require_once CLASSES_PATH . '/PpidPermohonan.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/csrf.php';

require_login();
$currentModule = 'ppid';
require_module_role('ppid');

$ppid = new PpidPermohonan();
$piket = new PiketPst();
$humasModel = new HumasPengaduan();
$pegawaiPool = $piket->getPoolPiket();
$humasList = $humasModel->getFiltered([], 1, 100);

// ------------------------------------------------------------------
// Aksi POST (PRG)
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $_SESSION['flash_error'] = 'Sesi telah berakhir. Silakan coba lagi.';
        redirect('admin/ppid/');
    }

    if (!can_mutate_module('ppid')) {
        $_SESSION['flash_error'] = 'Akun Anda hanya memiliki akses baca (viewer) pada modul ini.';
        redirect('admin/ppid/');
    }

    $aksiPost = (string) ($_POST['aksi'] ?? '');
    if (module_role('ppid') === 'anggota' && (str_contains($aksiPost, 'hapus') || str_contains($aksiPost, 'delete'))) {
        $_SESSION['flash_error'] = 'Penghapusan data hanya untuk Admin modul ini. Hubungi Admin/Super Admin.';
        redirect('admin/ppid/');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    try {
        switch ($aksi) {
            case 'simpan':
                $newId = $ppid->create([
                    'tanggal_masuk' => $_POST['tanggal_masuk'] ?? null,
                    'kanal' => $_POST['kanal'] ?? '',
                    'nama_pemohon' => $_POST['nama_pemohon'] ?? '',
                    'identitas_pemohon' => $_POST['identitas_pemohon'] ?? null,
                    'rincian_informasi' => $_POST['rincian_informasi'] ?? '',
                    'klasifikasi' => $_POST['klasifikasi'] ?? 'Belum Ditentukan',
                    'unsur_pelaksana' => $_POST['unsur_pelaksana'] ?? 'PPID',
                    'pic_pegawai_id' => $_POST['pic_pegawai_id'] ?? null,
                    'humas_pengaduan_id' => $_POST['humas_pengaduan_id'] ?? null,
                ]);
                $_SESSION['flash_success'] = 'Permohonan PPID berhasil dicatat (ID ' . $newId . ').';
                break;

            case 'update':
                $ppid->update($id, [
                    'klasifikasi' => $_POST['klasifikasi'] ?? 'Belum Ditentukan',
                    'unsur_pelaksana' => $_POST['unsur_pelaksana'] ?? 'PPID',
                    'pic_pegawai_id' => $_POST['pic_pegawai_id'] ?? null,
                    'tautan_jawaban' => $_POST['tautan_jawaban'] ?? null,
                    'catatan_keberatan' => $_POST['catatan_keberatan'] ?? null,
                ]);
                $_SESSION['flash_success'] = 'Data permohonan PPID berhasil diperbarui.';
                break;

            case 'status':
                $ppid->updateStatus(
                    $id,
                    $_POST['status'] ?? 'Diproses',
                    $_POST['catatan'] ?? null,
                    $_POST['tautan'] ?? null
                );
                $_SESSION['flash_success'] = 'Status permohonan PPID diperbarui.';
                break;

            case 'perpanjang':
                $ppid->perpanjang($id, $_POST['alasan'] ?? '');
                $_SESSION['flash_success'] = 'Perpanjangan 7 hari kerja berhasil dicatat.';
                break;

            case 'hapus':
                if ($ppid->delete($id)) {
                    $_SESSION['flash_success'] = 'Permohonan PPID berhasil dihapus.';
                } else {
                    $_SESSION['flash_error'] = 'Permohonan PPID tidak ditemukan.';
                }
                break;
        }
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }

    redirect('admin/ppid/');
}

// ------------------------------------------------------------------
// Data halaman
// ------------------------------------------------------------------
$filters = [
    'status' => $_GET['status'] ?? '',
    'klasifikasi' => $_GET['klasifikasi'] ?? '',
    'unsur_pelaksana' => $_GET['unsur'] ?? '',
    'q' => $_GET['q'] ?? '',
];

$page = max(1, (int) ($_GET['page'] ?? 1));
$data = $ppid->getFiltered($filters, $page);
$total = $ppid->getTotalFiltered($filters);
$totalPages = (int) ceil($total / ITEMS_PER_PAGE);
$stats = $ppid->getStats();
$edit = isset($_GET['edit']) ? $ppid->getById((int) $_GET['edit']) : null;

$queryString = http_build_query(array_filter([
    'status' => $filters['status'],
    'klasifikasi' => $filters['klasifikasi'],
    'unsur' => $filters['unsur_pelaksana'],
    'q' => $filters['q'],
]));

$statusColor = [
    'Diterima' => 'bg-slate-100 text-slate-600',
    'Registrasi' => 'bg-blue-100 text-blue-700',
    'Diproses' => 'bg-indigo-100 text-indigo-700',
    'Perpanjangan' => 'bg-orange-100 text-orange-700',
    'Dijawab' => 'bg-teal-100 text-teal-700',
    'Ditolak Sebagian/Seluruhnya' => 'bg-red-100 text-red-700',
    'Keberatan' => 'bg-purple-100 text-purple-700',
    'Selesai' => 'bg-green-100 text-green-700',
];

$pageTitle = 'PPID (UU KIP)';

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800"><i class="fa-solid fa-scale-balanced text-bps-blue mr-2"></i>PPID (UU KIP)</h1>
            <p class="text-slate-500">Tracker permohonan informasi publik dengan SLA registrasi 3 hari kerja, jawaban 10 hari kerja, dan perpanjangan 7 hari kerja.</p>
        </div>
        <a href="<?= base_url('admin/ppid/checklist.php') ?>" class="inline-flex items-center gap-2 bg-white text-slate-600 border border-gray-200 px-5 py-2.5 rounded-xl font-semibold hover:bg-gray-50 transition w-fit">
            <i class="fa-solid fa-list-check"></i> Checklist Halo KIP
        </a>
    </div>

    <!-- KPI -->
    <div class="grid grid-cols-2 lg:grid-cols-7 gap-4">
        <div class="glass-card rounded-xl p-4 border-l-4 border-bps-blue">
            <p class="text-xs text-slate-500 font-semibold uppercase">Total</p>
            <p class="text-2xl font-bold text-slate-800"><?= $stats['total'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-indigo-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Aktif</p>
            <p class="text-2xl font-bold text-indigo-600"><?= $stats['aktif'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-yellow-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Mendekati SLA</p>
            <p class="text-2xl font-bold text-yellow-600"><?= $stats['mendekati_sla'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-red-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Lewat SLA</p>
            <p class="text-2xl font-bold text-red-600"><?= $stats['lewat_sla'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-purple-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Keberatan</p>
            <p class="text-2xl font-bold text-purple-600"><?= $stats['keberatan'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-green-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Klasifikasi DIP</p>
            <p class="text-2xl font-bold text-green-600"><?= $stats['dip'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-se-coral">
            <p class="text-xs text-slate-500 font-semibold uppercase">Klasifikasi DIK</p>
            <p class="text-2xl font-bold text-se-coral"><?= $stats['dik'] ?></p>
        </div>
    </div>

    <!-- Edit Panel -->
    <?php if ($edit): ?>
        <div class="bg-white rounded-2xl shadow-sm p-6 border-l-4 border-se-orange">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-slate-700"><i class="fa-solid fa-pen-to-square mr-2 text-se-orange"></i>Kelola <?= sanitize($edit['kode_tiket']) ?></h3>
                <a href="<?= base_url('admin/ppid/') ?>" class="text-sm text-slate-500 hover:text-slate-700"><i class="fa-solid fa-xmark mr-1"></i>Tutup</a>
            </div>

            <div class="grid md:grid-cols-2 gap-4 mb-5 text-sm">
                <div class="bg-slate-50 rounded-xl p-4">
                    <p class="font-semibold text-slate-700 mb-1"><?= sanitize($edit['nama_pemohon']) ?></p>
                    <p class="text-xs text-slate-500 mb-2"><?= sanitize($edit['identitas_pemohon'] ?? '-') ?> &middot; <?= sanitize($edit['kanal']) ?></p>
                    <p class="text-slate-600 whitespace-pre-line"><?= sanitize($edit['rincian_informasi']) ?></p>
                </div>
                <div class="bg-slate-50 rounded-xl p-4 text-xs text-slate-600 space-y-1">
                    <p>Masuk: <b><?= format_tanggal($edit['tanggal_masuk'], 'd/m/Y') ?></b></p>
                    <p>Batas registrasi (+3 HK): <b><?= format_tanggal($edit['batas_registrasi'], 'd/m/Y') ?></b></p>
                    <p>Batas jawaban (+10 HK): <b><?= format_tanggal($edit['batas_jawaban'], 'd/m/Y') ?></b></p>
                    <p>Batas akhir: <b><?= format_tanggal($edit['batas_akhir'], 'd/m/Y') ?></b> (perpanjangan <?= (int) $edit['perpanjangan_hari'] ?> hari)</p>
                    <?php if (!empty($edit['alasan_perpanjangan'])): ?>
                        <p class="text-orange-600">Alasan: <?= sanitize($edit['alasan_perpanjangan']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <form method="POST" action="" class="grid md:grid-cols-3 gap-4">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="update">
                <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">

                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Klasifikasi</label>
                    <select name="klasifikasi" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        <?php foreach (PpidPermohonan::KLASIFIKASI as $k): ?>
                            <option value="<?= sanitize($k) ?>" <?= $edit['klasifikasi'] === $k ? 'selected' : '' ?>><?= sanitize($k) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Unsur Pelaksana</label>
                    <select name="unsur_pelaksana" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        <?php foreach (PpidPermohonan::UNSUR_PELAKSANA as $u): ?>
                            <option value="<?= sanitize($u) ?>" <?= $edit['unsur_pelaksana'] === $u ? 'selected' : '' ?>><?= sanitize($u) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">PIC</label>
                    <select name="pic_pegawai_id" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        <option value="">-</option>
                        <?php foreach ($pegawaiPool as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= (int) ($edit['pic_pegawai_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>#<?= (int) $p['no_pool'] ?> &middot; <?= sanitize($p['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Tautan Jawaban</label>
                    <input type="text" name="tautan_jawaban" value="<?= sanitize($edit['tautan_jawaban'] ?? '') ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Catatan Keberatan / Penyelesaian</label>
                    <input type="text" name="catatan_keberatan" value="<?= sanitize($edit['catatan_keberatan'] ?? '') ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>
                <div class="md:col-span-3">
                    <button type="submit" class="bg-se-orange text-white px-5 py-2.5 rounded-xl font-semibold hover:bg-orange-600 transition">
                        <i class="fa-solid fa-floppy-disk mr-2"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Form Tambah -->
    <div id="formPPID" class="bg-white rounded-2xl shadow-sm p-6">
        <h3 class="font-bold text-slate-700 mb-4"><i class="fa-solid fa-plus mr-2 text-bps-blue"></i>Catat Permohonan Informasi Publik</h3>
        <form method="POST" action="" class="space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="simpan">

            <div class="grid md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Tanggal Masuk</label>
                    <input type="date" name="tanggal_masuk" value="<?= date('Y-m-d') ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Kanal <span class="text-red-500">*</span></label>
                    <select name="kanal" required class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        <option value="">-- Pilih Kanal --</option>
                        <?php foreach (PpidPermohonan::KANAL as $k): ?>
                            <option value="<?= sanitize($k) ?>"><?= sanitize($k) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Nama Pemohon <span class="text-red-500">*</span></label>
                    <input type="text" name="nama_pemohon" required class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Identitas (KTP/Instansi/Kontak)</label>
                    <input type="text" name="identitas_pemohon" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-600 mb-1">Rincian Informasi yang Diminta <span class="text-red-500">*</span></label>
                <textarea name="rincian_informasi" rows="2" required class="w-full border border-gray-300 rounded-lg px-3 py-2"></textarea>
            </div>

            <div class="grid md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Klasifikasi</label>
                    <select name="klasifikasi" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        <?php foreach (PpidPermohonan::KLASIFIKASI as $k): ?>
                            <option value="<?= sanitize($k) ?>"><?= sanitize($k) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Unsur Pelaksana</label>
                    <select name="unsur_pelaksana" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        <?php foreach (PpidPermohonan::UNSUR_PELAKSANA as $u): ?>
                            <option value="<?= sanitize($u) ?>"><?= sanitize($u) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">PIC</label>
                    <select name="pic_pegawai_id" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        <option value="">-</option>
                        <?php foreach ($pegawaiPool as $p): ?>
                            <option value="<?= (int) $p['id'] ?>">#<?= (int) $p['no_pool'] ?> &middot; <?= sanitize($p['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Terkait Pengaduan Humas</label>
                    <select name="humas_pengaduan_id" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        <option value="">- Tidak ditautkan -</option>
                        <?php foreach ($humasList as $h): ?>
                            <option value="<?= (int) $h['id'] ?>"><?= sanitize($h['kode_tiket']) ?> &middot; <?= sanitize($h['nama_akun_pengirim']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <button type="submit" class="bg-bps-blue text-white px-6 py-2.5 rounded-xl font-semibold hover:bg-bps-dark transition">
                <i class="fa-solid fa-floppy-disk mr-2"></i> Simpan Permohonan
            </button>
        </form>
    </div>

    <!-- Filter -->
    <div class="bg-white rounded-2xl shadow-sm p-4">
        <form method="GET" action="" class="grid md:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Cari</label>
                <input type="text" name="q" value="<?= sanitize($filters['q']) ?>" placeholder="kode / pemohon / rincian"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Status</label>
                <select name="status" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <option value="">Semua</option>
                    <?php foreach (PpidPermohonan::STATUS as $s): ?>
                        <option value="<?= sanitize($s) ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= sanitize($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Klasifikasi</label>
                <select name="klasifikasi" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <option value="">Semua</option>
                    <?php foreach (PpidPermohonan::KLASIFIKASI as $k): ?>
                        <option value="<?= sanitize($k) ?>" <?= $filters['klasifikasi'] === $k ? 'selected' : '' ?>><?= sanitize($k) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Unsur</label>
                <select name="unsur" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <option value="">Semua</option>
                    <?php foreach (PpidPermohonan::UNSUR_PELAKSANA as $u): ?>
                        <option value="<?= sanitize($u) ?>" <?= $filters['unsur_pelaksana'] === $u ? 'selected' : '' ?>><?= sanitize($u) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-bps-blue text-white px-4 py-2 rounded-lg hover:bg-bps-dark transition text-sm"><i class="fa-solid fa-filter mr-1"></i> Filter</button>
                <a href="<?= base_url('admin/ppid/') ?>" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition text-sm"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>
    </div>

    <!-- Tabel -->
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 border-b flex items-center justify-between">
            <h3 class="font-bold text-slate-700"><i class="fa-solid fa-list-check mr-2 text-bps-blue"></i>Daftar Permohonan</h3>
            <span class="text-sm text-slate-500"><?= $total ?> permohonan</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kode / Tanggal</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pemohon / Kanal</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rincian / Klasifikasi</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Unsur / PIC</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">SLA</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if (empty($data)): ?>
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                <i class="fa-solid fa-folder-open text-3xl text-gray-300 block mb-2"></i>
                                Belum ada permohonan PPID
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($data as $row): ?>
                            <?php
                            $sla = $ppid->getSlaInfo($row);
                            $final = in_array($row['status'], ['Dijawab', 'Ditolak Sebagian/Seluruhnya', 'Selesai'], true);
                            ?>
                            <tr class="hover:bg-gray-50 align-top">
                                <td class="px-4 py-3 text-sm">
                                    <div class="font-bold text-bps-blue"><?= sanitize($row['kode_tiket']) ?></div>
                                    <div class="text-xs text-slate-500"><?= format_tanggal($row['tanggal_masuk'], 'd/m/Y') ?></div>
                                    <?php if (!empty($row['kode_humas'])): ?>
                                        <div class="text-xs text-purple-600"><i class="fa-solid fa-link mr-1"></i><?= sanitize($row['kode_humas']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <div class="font-semibold text-slate-800"><?= sanitize($row['nama_pemohon']) ?></div>
                                    <div class="text-xs text-slate-500"><?= sanitize($row['kanal']) ?></div>
                                </td>
                                <td class="px-4 py-3 text-sm max-w-[260px]">
                                    <div class="text-slate-700 line-clamp-2"><?= sanitize($row['rincian_informasi']) ?></div>
                                    <span class="inline-block mt-1 text-xs px-2 py-0.5 rounded-full <?= $row['klasifikasi'] === 'DIK' ? 'bg-red-100 text-red-700' : ($row['klasifikasi'] === 'DIP' ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-600') ?>">
                                        <?= sanitize($row['klasifikasi']) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <div class="text-slate-700"><?= sanitize($row['unsur_pelaksana']) ?></div>
                                    <div class="text-xs text-slate-500"><?= $row['pic_nama'] ? sanitize($row['pic_nama']) : 'PIC belum ditentukan' ?></div>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="<?= $sla['class'] ?> px-2 py-1 rounded-full text-xs font-semibold inline-flex items-center gap-1">
                                        <i class="fa-solid fa-clock"></i> <?= sanitize($sla['label']) ?>
                                    </span>
                                    <div class="text-xs text-slate-400 mt-1">Akhir: <?= $row['batas_akhir'] ? format_tanggal($row['batas_akhir'], 'd/m/Y') : '-' ?></div>
                                    <?php if ((int) $row['perpanjangan_hari'] > 0): ?>
                                        <div class="text-xs text-orange-500 mt-0.5"><i class="fa-solid fa-hourglass-half mr-1"></i>+<?= (int) $row['perpanjangan_hari'] ?> HK</div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 rounded-full text-xs font-semibold <?= $statusColor[$row['status']] ?? 'bg-slate-100 text-slate-600' ?>"><?= sanitize($row['status']) ?></span>
                                </td>
                                <td class="px-4 py-3">
                                    <details class="group">
                                        <summary class="cursor-pointer text-xs font-semibold text-bps-blue hover:underline list-none"><i class="fa-solid fa-pen-to-square mr-1"></i>Kelola</summary>
                                        <div class="mt-2 space-y-2 w-64">
                                            <form method="POST" action="" class="space-y-1">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="aksi" value="status">
                                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                <select name="status" class="w-full border border-gray-300 rounded px-2 py-1 text-xs">
                                                    <?php foreach (PpidPermohonan::STATUS as $s): ?>
                                                        <option value="<?= sanitize($s) ?>" <?= $row['status'] === $s ? 'selected' : '' ?>><?= sanitize($s) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <input type="text" name="tautan" placeholder="Tautan jawaban (opsional)" class="w-full border border-gray-300 rounded px-2 py-1 text-xs">
                                                <input type="text" name="catatan" placeholder="Catatan (opsional)" class="w-full border border-gray-300 rounded px-2 py-1 text-xs">
                                                <button type="submit" class="bg-bps-blue text-white px-2 py-1 rounded text-xs hover:bg-bps-dark">Ubah Status</button>
                                            </form>

                                            <?php if (!$final && (int) $row['perpanjangan_hari'] === 0): ?>
                                                <form method="POST" action="" class="space-y-1 border-t pt-2">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="aksi" value="perpanjang">
                                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                    <textarea name="alasan" rows="2" required placeholder="Alasan perpanjangan (wajib)..." class="w-full border border-gray-300 rounded px-2 py-1 text-xs"></textarea>
                                                    <button type="submit" class="w-full bg-orange-500 text-white px-2 py-1 rounded text-xs hover:bg-orange-600">
                                                        <i class="fa-solid fa-hourglass-half mr-1"></i>Perpanjang +7 HK
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <div class="flex gap-1 border-t pt-2">
                                                <a href="?edit=<?= (int) $row['id'] ?>&<?= $queryString ?>" class="bg-bps-blue text-white px-2 py-1 rounded text-xs hover:bg-bps-dark"><i class="fa-solid fa-pen"></i></a>
                                                <form method="POST" action="" onsubmit="return confirm('Hapus permohonan ini?')">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="aksi" value="hapus">
                                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                    <button type="submit" class="bg-red-400 text-white px-2 py-1 rounded text-xs hover:bg-red-600"><i class="fa-solid fa-trash"></i></button>
                                                </form>
                                            </div>
                                        </div>
                                    </details>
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
