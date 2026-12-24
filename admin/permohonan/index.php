<?php
/**
 * PELITA - Admin Log Permohonan & Konsultasi PST
 * Ticketing multi-kanal, SLA, eskalasi tim teknis, PIC, dan SKM.
 * @version 1.0.0
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/PiketPst.php';
require_once CLASSES_PATH . '/PermohonanLayanan.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/csrf.php';

require_login();
$currentModule = 'pst';
require_module_role('pst');

$permohonan = new PermohonanLayanan();
$piket = new PiketPst();

// ------------------------------------------------------------------
// Aksi POST (PRG)
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $_SESSION['flash_error'] = 'Sesi telah berakhir. Silakan coba lagi.';
        redirect('admin/permohonan/');
    }

    if (!can_mutate_module('pst')) {
        $_SESSION['flash_error'] = 'Akun Anda hanya memiliki akses baca (viewer) pada modul ini.';
        redirect('admin/permohonan/');
    }

    $aksiPost = (string) ($_POST['aksi'] ?? '');
    if (module_role('pst') === 'anggota' && (str_contains($aksiPost, 'hapus') || str_contains($aksiPost, 'delete'))) {
        $_SESSION['flash_error'] = 'Penghapusan data hanya untuk Admin modul ini. Hubungi Admin/Super Admin.';
        redirect('admin/permohonan/');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    try {
        switch ($aksi) {
            case 'tambah_tiket':
                $admin = current_admin();
                $newId = $permohonan->create([
                    'kanal' => $_POST['kanal'] ?? '',
                    'nomor_tiket_eksternal' => $_POST['nomor_tiket_eksternal'] ?? null,
                    'tanggal_masuk' => $_POST['tanggal_masuk'] ?? null,
                    'nama_pemohon' => $_POST['nama_pemohon'] ?? '',
                    'instansi' => $_POST['instansi'] ?? null,
                    'kontak' => $_POST['kontak'] ?? null,
                    'jenis_layanan' => $_POST['jenis_layanan'] ?? '',
                    'ringkasan_kebutuhan' => $_POST['ringkasan_kebutuhan'] ?? '',
                    'tim_teknis' => $_POST['tim_teknis'] ?? null,
                    'pic_pegawai_id' => $_POST['pic_pegawai_id'] ?? null,
                    'bukti_tautan' => $_POST['bukti_tautan'] ?? null,
                    'created_by' => $admin['username'] ?? null,
                ]);
                $_SESSION['flash_success'] = 'Tiket permohonan berhasil dibuat (ID ' . $newId . ').';
                break;

            case 'update_tiket':
                $permohonan->update($id, [
                    'status' => $_POST['status'] ?? 'Belum',
                    'tim_teknis' => $_POST['tim_teknis'] ?? '',
                    'pic_pegawai_id' => $_POST['pic_pegawai_id'] ?? null,
                    'status_skm' => $_POST['status_skm'] ?? 'Belum',
                    'batas_sla' => $_POST['batas_sla'] ?? null,
                    'catatan_penyelesaian' => $_POST['catatan_penyelesaian'] ?? null,
                    'bukti_tautan' => $_POST['bukti_tautan'] ?? null,
                ]);
                $_SESSION['flash_success'] = 'Tiket berhasil diperbarui.';
                break;

            case 'ubah_status':
                $permohonan->updateStatus($id, $_POST['status'] ?? 'Proses', $_POST['catatan'] ?? null);
                $_SESSION['flash_success'] = 'Status tiket diperbarui.';
                break;

            case 'ubah_skm':
                $permohonan->setStatusSkm($id, $_POST['status_skm'] ?? 'Sudah');
                $_SESSION['flash_success'] = 'Status SKM diperbarui.';
                break;

            case 'hapus_tiket':
                $permohonan->delete($id);
                $_SESSION['flash_success'] = 'Tiket berhasil dihapus.';
                break;
        }
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }

    redirect('admin/permohonan/');
}

// ------------------------------------------------------------------
// Data halaman
// ------------------------------------------------------------------
$filters = [
    'kanal' => $_GET['kanal'] ?? '',
    'status' => $_GET['status'] ?? '',
    'tim_teknis' => $_GET['tim_teknis'] ?? '',
    'pic_pegawai_id' => $_GET['pic'] ?? '',
    'jenis_layanan' => $_GET['jenis'] ?? '',
    'q' => $_GET['q'] ?? '',
    'tanggal_dari' => $_GET['dari'] ?? '',
    'tanggal_sampai' => $_GET['sampai'] ?? '',
];

$page = max(1, (int) ($_GET['page'] ?? 1));
$data = $permohonan->getFiltered($filters, $page);
$total = $permohonan->getTotalFiltered($filters);
$totalPages = (int) ceil($total / ITEMS_PER_PAGE);
$stats = $permohonan->getStats();
$pegawaiList = $piket->getPoolPiket();
$editTiket = isset($_GET['edit']) ? $permohonan->getById((int) $_GET['edit']) : null;
$petaSaranPic = $permohonan->getPetaSaranPic();
$saranEdit = $editTiket !== null
    ? $permohonan->sarankanPic((string) $editTiket['kanal'], $editTiket['jenis_layanan'])
    : null;

$queryString = http_build_query(array_filter([
    'kanal' => $filters['kanal'],
    'status' => $filters['status'],
    'tim_teknis' => $filters['tim_teknis'],
    'pic' => $filters['pic_pegawai_id'],
    'jenis' => $filters['jenis_layanan'],
    'q' => $filters['q'],
    'dari' => $filters['tanggal_dari'],
    'sampai' => $filters['tanggal_sampai'],
]));

$pageTitle = 'Log Permohonan PST';

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800"><i class="fa-solid fa-inbox text-bps-blue mr-2"></i>Log Permohonan &amp; Konsultasi</h1>
            <p class="text-slate-500">Tiket multi-kanal PST dengan SLA respon awal &le; 1 hari kerja dan konfirmasi teknis &le; 2 hari kerja.</p>
        </div>
        <a href="#formTiket" class="inline-flex items-center gap-2 bg-bps-blue text-white px-5 py-2.5 rounded-xl font-semibold hover:bg-bps-dark transition w-fit">
            <i class="fa-solid fa-plus"></i> Tambah Tiket
        </a>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="glass-card rounded-xl p-4 border-l-4 border-bps-blue">
            <p class="text-xs text-slate-500 font-semibold uppercase">Total Tiket</p>
            <p class="text-2xl font-bold text-slate-800"><?= $stats['total'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-yellow-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Belum</p>
            <p class="text-2xl font-bold text-yellow-600"><?= $stats['belum'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-blue-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Proses</p>
            <p class="text-2xl font-bold text-blue-600"><?= $stats['proses'] ?></p>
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

    <!-- Edit Panel -->
    <?php if ($editTiket): ?>
        <div class="bg-white rounded-2xl shadow-sm p-6 border-l-4 border-se-orange">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-slate-700">
                    <i class="fa-solid fa-pen-to-square mr-2 text-se-orange"></i>
                    Edit Tiket <?= sanitize($editTiket['kode_tiket']) ?>
                </h3>
                <a href="<?= base_url('admin/permohonan/') ?>" class="text-sm text-slate-500 hover:text-slate-700"><i class="fa-solid fa-xmark mr-1"></i>Tutup</a>
            </div>
            <form method="POST" action="" class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="update_tiket">
                <input type="hidden" name="id" value="<?= (int) $editTiket['id'] ?>">

                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Status</label>
                    <select name="status" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        <?php foreach (PermohonanLayanan::STATUS as $s): ?>
                            <option value="<?= sanitize($s) ?>" <?= $editTiket['status'] === $s ? 'selected' : '' ?>><?= sanitize($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Tim Teknis</label>
                    <select name="tim_teknis" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        <option value="">-</option>
                        <?php foreach (PermohonanLayanan::TIM_TEKNIS as $t): ?>
                            <option value="<?= sanitize($t) ?>" <?= $editTiket['tim_teknis'] === $t ? 'selected' : '' ?>><?= sanitize($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">PIC</label>
                    <select name="pic_pegawai_id" id="picEdit" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        <option value="">-</option>
                        <?php foreach ($pegawaiList as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= (int) $editTiket['pic_pegawai_id'] === (int) $p['id'] ? 'selected' : '' ?>>#<?= (int) $p['no_pool'] ?> &middot; <?= sanitize($p['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($saranEdit !== null && $saranEdit['utama'] !== null): ?>
                        <p class="text-xs text-blue-600 mt-1">
                            <i class="fa-solid fa-lightbulb mr-1"></i>Saran <?= sanitize($saranEdit['fungsi']) ?>:
                            <b><?= sanitize($saranEdit['utama']['nama']) ?></b>
                            <button type="button" class="underline font-semibold ml-1"
                                onclick="document.getElementById('picEdit').value='<?= (int) $saranEdit['utama']['id'] ?>'">Gunakan</button>
                        </p>
                    <?php endif; ?>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Batas SLA</label>
                    <input type="datetime-local" name="batas_sla" value="<?= $editTiket['batas_sla'] ? date('Y-m-d\TH:i', strtotime($editTiket['batas_sla'])) : '' ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Status SKM</label>
                    <select name="status_skm" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        <?php foreach (PermohonanLayanan::STATUS_SKM as $s): ?>
                            <option value="<?= sanitize($s) ?>" <?= $editTiket['status_skm'] === $s ? 'selected' : '' ?>><?= sanitize($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Bukti / Tautan</label>
                    <input type="text" name="bukti_tautan" value="<?= sanitize($editTiket['bukti_tautan'] ?? '') ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>
                <div class="md:col-span-2 lg:col-span-3">
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Catatan Penyelesaian</label>
                    <textarea name="catatan_penyelesaian" rows="2" class="w-full border border-gray-300 rounded-lg px-3 py-2"><?= sanitize($editTiket['catatan_penyelesaian'] ?? '') ?></textarea>
                </div>
                <div class="md:col-span-2 lg:col-span-3">
                    <button type="submit" class="bg-se-orange text-white px-5 py-2.5 rounded-xl font-semibold hover:bg-orange-600 transition">
                        <i class="fa-solid fa-floppy-disk mr-2"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Form Tambah Tiket -->
    <div id="formTiket" class="bg-white rounded-2xl shadow-sm p-6">
        <h3 class="font-bold text-slate-700 mb-4"><i class="fa-solid fa-plus mr-2 text-bps-blue"></i>Tambah Tiket Permohonan</h3>
        <form method="POST" action="" class="space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="tambah_tiket">

            <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Kanal <span class="text-red-500">*</span></label>
                    <select name="kanal" id="kanalMasuk" required class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        <option value="">-- Pilih Kanal --</option>
                        <?php foreach (PermohonanLayanan::KANAL as $k): ?>
                            <option value="<?= sanitize($k) ?>"><?= sanitize($k === 'PST RI' ? 'PST RI / Silastik' : $k) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Tanggal Masuk</label>
                    <input type="datetime-local" name="tanggal_masuk" value="<?= date('Y-m-d\TH:i') ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">No. Tiket Eksternal</label>
                    <input type="text" name="nomor_tiket_eksternal" placeholder="mis. nomor Halo PST"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Jenis Layanan <span class="text-red-500">*</span></label>
                    <select name="jenis_layanan" id="jenisLayanan" required class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        <option value="">-- Pilih Jenis --</option>
                        <?php foreach (PermohonanLayanan::JENIS_LAYANAN as $j): ?>
                            <option value="<?= sanitize($j) ?>"><?= sanitize($j) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Saran PIC otomatis berdasarkan kanal/jenis layanan -->
            <div id="panelSaranPic" class="hidden bg-blue-50 border border-blue-100 rounded-xl p-4 text-sm">
                <p class="font-semibold text-blue-800 mb-1">
                    <i class="fa-solid fa-lightbulb mr-1"></i>Saran PIC otomatis: <span id="saranFungsi">-</span>
                </p>
                <p class="text-blue-700">
                    <span id="saranUtama">-</span>
                    <span id="saranPendukung" class="text-blue-500"></span>
                </p>
                <button type="button" id="pakaiSaran" class="mt-2 bg-blue-600 text-white px-3 py-1 rounded-lg text-xs font-semibold hover:bg-blue-700 disabled:opacity-50">
                    Gunakan PIC Utama
                </button>
            </div>

            <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Nama Pemohon <span class="text-red-500">*</span></label>
                    <input type="text" name="nama_pemohon" required class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Instansi</label>
                    <input type="text" name="instansi" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Kontak (HP/WA/Email)</label>
                    <input type="text" name="kontak" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Tim Teknis</label>
                    <select name="tim_teknis" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        <option value="">-</option>
                        <?php foreach (PermohonanLayanan::TIM_TEKNIS as $t): ?>
                            <option value="<?= sanitize($t) ?>"><?= sanitize($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Ringkasan Kebutuhan <span class="text-red-500">*</span></label>
                    <textarea name="ringkasan_kebutuhan" rows="2" required class="w-full border border-gray-300 rounded-lg px-3 py-2" placeholder="Kebutuhan data/konsultasi pemohon..."></textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">PIC</label>
                        <select name="pic_pegawai_id" id="picTambah" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                            <option value="">-</option>
                            <?php foreach ($pegawaiList as $p): ?>
                                <option value="<?= (int) $p['id'] ?>">#<?= (int) $p['no_pool'] ?> &middot; <?= sanitize($p['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Bukti / Tautan</label>
                        <input type="text" name="bukti_tautan" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="bg-bps-blue text-white px-5 py-2.5 rounded-xl font-semibold hover:bg-bps-dark transition">
                    <i class="fa-solid fa-paper-plane mr-2"></i> Simpan Tiket
                </button>
                <p class="text-xs text-slate-400">Kode tiket dan batas SLA dibuat otomatis. SLA +2 hari kerja bila tim teknis diisi.</p>
            </div>
        </form>
    </div>

    <!-- Filter -->
    <div class="bg-white rounded-2xl shadow-sm p-4">
        <form method="GET" action="" class="grid md:grid-cols-4 lg:grid-cols-8 gap-3 items-end">
            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-slate-500 mb-1">Cari</label>
                <input type="text" name="q" value="<?= sanitize($filters['q']) ?>" placeholder="kode / nama / instansi"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Kanal</label>
                <select name="kanal" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <option value="">Semua</option>
                    <?php foreach (PermohonanLayanan::KANAL as $k): ?>
                        <option value="<?= sanitize($k) ?>" <?= $filters['kanal'] === $k ? 'selected' : '' ?>><?= sanitize($k) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Status</label>
                <select name="status" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <option value="">Semua</option>
                    <?php foreach (PermohonanLayanan::STATUS as $s): ?>
                        <option value="<?= sanitize($s) ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= sanitize($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Tim Teknis</label>
                <select name="tim_teknis" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <option value="">Semua</option>
                    <?php foreach (PermohonanLayanan::TIM_TEKNIS as $t): ?>
                        <option value="<?= sanitize($t) ?>" <?= $filters['tim_teknis'] === $t ? 'selected' : '' ?>><?= sanitize($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Jenis</label>
                <select name="jenis" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <option value="">Semua</option>
                    <?php foreach (PermohonanLayanan::JENIS_LAYANAN as $j): ?>
                        <option value="<?= sanitize($j) ?>" <?= $filters['jenis_layanan'] === $j ? 'selected' : '' ?>><?= sanitize($j) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Dari</label>
                <input type="date" name="dari" value="<?= sanitize($filters['tanggal_dari']) ?>"
                    class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Sampai</label>
                <input type="date" name="sampai" value="<?= sanitize($filters['tanggal_sampai']) ?>"
                    class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-bps-blue text-white px-4 py-2 rounded-lg hover:bg-bps-dark transition text-sm"><i class="fa-solid fa-filter mr-1"></i> Filter</button>
                <a href="<?= base_url('admin/permohonan/') ?>" class="bg-gray-200 text-gray-700 px-3 py-2 rounded-lg hover:bg-gray-300 transition text-sm"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>
    </div>

    <!-- Tabel Tiket -->
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 border-b flex items-center justify-between">
            <h3 class="font-bold text-slate-700"><i class="fa-solid fa-list-check mr-2 text-bps-blue"></i>Daftar Tiket</h3>
            <span class="text-sm text-slate-500"><?= $total ?> tiket</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tiket</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pemohon</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kanal / Jenis</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tim / PIC</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">SLA</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status / SKM</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if (empty($data)): ?>
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                <i class="fa-solid fa-inbox text-3xl text-gray-300 block mb-2"></i>
                                Tidak ada tiket ditemukan
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($data as $row): ?>
                            <?php
                            $sla = $permohonan->getSlaInfo($row);
                            $statusColor = match ($row['status']) {
                                'Selesai' => 'bg-green-100 text-green-700',
                                'Proses' => 'bg-blue-100 text-blue-700',
                                'Tertunda' => 'bg-orange-100 text-orange-700',
                                default => 'bg-yellow-100 text-yellow-700',
                            };
                            ?>
                            <tr class="hover:bg-gray-50 align-top">
                                <td class="px-4 py-3 text-sm">
                                    <div class="font-bold text-bps-blue"><?= sanitize($row['kode_tiket']) ?></div>
                                    <div class="text-xs text-slate-500"><?= format_tanggal($row['tanggal_masuk'], 'd/m/Y H:i') ?></div>
                                    <?php if (!empty($row['nomor_tiket_eksternal'])): ?>
                                        <div class="text-xs text-slate-400">Ext: <?= sanitize($row['nomor_tiket_eksternal']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <div class="font-semibold text-slate-800"><?= sanitize($row['nama_pemohon']) ?></div>
                                    <div class="text-xs text-slate-500"><?= sanitize($row['instansi'] ?? '-') ?></div>
                                    <?php if (!empty($row['kontak'])): ?>
                                        <div class="text-xs text-slate-400"><i class="fa-solid fa-phone mr-1"></i><?= sanitize($row['kontak']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full text-xs font-semibold"><?= sanitize($row['kanal']) ?></span>
                                    <div class="text-xs text-slate-500 mt-1"><?= sanitize($row['jenis_layanan']) ?></div>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <div class="text-slate-700"><?= $row['tim_teknis'] ? sanitize($row['tim_teknis']) : '-' ?></div>
                                    <div class="text-xs text-slate-500"><?= $row['pic_nama'] ? sanitize($row['pic_nama']) : 'PIC belum ditentukan' ?></div>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="<?= $sla['class'] ?> px-2 py-1 rounded-full text-xs font-semibold inline-flex items-center gap-1">
                                        <i class="fa-solid fa-clock"></i> <?= sanitize($sla['label']) ?>
                                    </span>
                                    <div class="text-xs text-slate-400 mt-1"><?= $row['batas_sla'] ? format_tanggal($row['batas_sla'], 'd/m/Y H:i') : '-' ?></div>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="<?= $statusColor ?> px-2 py-1 rounded-full text-xs font-semibold"><?= sanitize($row['status']) ?></span>
                                    <div class="mt-1">
                                        <form method="POST" action="" class="inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="aksi" value="ubah_skm">
                                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                            <input type="hidden" name="status_skm" value="<?= $row['status_skm'] === 'Sudah' ? 'Belum' : 'Sudah' ?>">
                                            <button type="submit" class="text-xs <?= $row['status_skm'] === 'Sudah' ? 'text-green-600' : 'text-slate-400' ?> hover:underline" title="Toggle SKM">
                                                <i class="fa-solid fa-star mr-1"></i>SKM: <?= sanitize($row['status_skm']) ?>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <div class="flex flex-wrap gap-1">
                                        <a href="?edit=<?= (int) $row['id'] ?>&<?= $queryString ?>"
                                            class="bg-bps-blue text-white px-2.5 py-1 rounded-lg text-xs hover:bg-bps-dark transition" title="Edit">
                                            <i class="fa-solid fa-pen"></i>
                                        </a>

                                        <?php if ($row['status'] !== 'Proses' && $row['status'] !== 'Selesai'): ?>
                                            <form method="POST" action="" class="inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="aksi" value="ubah_status">
                                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                <input type="hidden" name="status" value="Proses">
                                                <button type="submit" class="bg-blue-500 text-white px-2.5 py-1 rounded-lg text-xs hover:bg-blue-600 transition" title="Proses">
                                                    <i class="fa-solid fa-play"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($row['status'] !== 'Selesai'): ?>
                                            <form method="POST" action="" class="inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="aksi" value="ubah_status">
                                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                <input type="hidden" name="status" value="Selesai">
                                                <button type="submit" class="bg-green-500 text-white px-2.5 py-1 rounded-lg text-xs hover:bg-green-600 transition" title="Selesai">
                                                    <i class="fa-solid fa-check"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <form method="POST" action="" class="inline" onsubmit="return confirm('Hapus tiket ini?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="aksi" value="hapus_tiket">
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

<script>
    const SARAN_PIC = <?= json_encode($petaSaranPic, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    function fungsiPic(kanal, jenis) {
        if (kanal === 'Humas-PPID') return 'Humas-PPID';
        if (kanal === 'Surat OPD') return 'Data, Publikasi & Konsultasi';
        if (kanal === 'Tatap Muka') return 'Front Office';
        if (['Halo PST', 'PST RI', 'WhatsApp', 'Email'].includes(kanal)) return 'Daring';
        if (jenis === 'Rekomendasi') return 'Perpustakaan Digital, Romantik, SKM & ZI-WBK';
        if (['Permintaan Data', 'Publikasi', 'Konsultasi'].includes(jenis)) return 'Data, Publikasi & Konsultasi';
        return 'Front Office';
    }

    document.addEventListener('DOMContentLoaded', function () {
        const kanal = document.getElementById('kanalMasuk');
        const jenis = document.getElementById('jenisLayanan');
        const panel = document.getElementById('panelSaranPic');
        const tombol = document.getElementById('pakaiSaran');

        if (!kanal || !jenis || !panel || !tombol) return;

        function perbaruiSaran() {
            if (!kanal.value) {
                panel.classList.add('hidden');
                return;
            }

            const fungsi = fungsiPic(kanal.value, jenis.value);
            const saran = SARAN_PIC[fungsi] || {};

            document.getElementById('saranFungsi').textContent = fungsi;
            document.getElementById('saranUtama').textContent = saran.utama ? ('Utama: ' + saran.utama.nama) : 'Utama: belum dipetakan';
            document.getElementById('saranPendukung').textContent = saran.pendukung ? (' | Pendukung: ' + saran.pendukung.nama) : '';
            tombol.disabled = !saran.utama;
            tombol.dataset.id = saran.utama ? saran.utama.id : '';
            panel.classList.remove('hidden');
        }

        kanal.addEventListener('change', perbaruiSaran);
        jenis.addEventListener('change', perbaruiSaran);
        tombol.addEventListener('click', function () {
            if (this.dataset.id) {
                document.getElementById('picTambah').value = this.dataset.id;
            }
        });
        perbaruiSaran();
    });
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
