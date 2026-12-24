<?php
/**
 * PELITA - Admin Humas PST
 * Log pengaduan/DM, antrean wadah jawaban, dan bank FAQ siap copy-paste.
 * @version 1.0.0
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/PiketPst.php';
require_once CLASSES_PATH . '/PermohonanLayanan.php';
require_once CLASSES_PATH . '/HumasFaq.php';
require_once CLASSES_PATH . '/HumasPengaduan.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/csrf.php';

require_login();
$currentModule = 'humas';
require_module_role('humas');

$faqModel = new HumasFaq();
$pengaduanModel = new HumasPengaduan();
$piket = new PiketPst();
$pegawaiPool = $piket->getPoolPiket();

$tab = ($_GET['tab'] ?? 'log') === 'faq' ? 'faq' : 'log';

// ------------------------------------------------------------------
// Aksi POST (PRG)
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $_SESSION['flash_error'] = 'Sesi telah berakhir. Silakan coba lagi.';
        redirect('admin/humas/');
    }

    if (!can_mutate_module('humas')) {
        $_SESSION['flash_error'] = 'Akun Anda hanya memiliki akses baca (viewer) pada modul ini.';
        redirect('admin/humas/');
    }

    $aksiPost = (string) ($_POST['aksi'] ?? '');
    if (module_role('humas') === 'anggota' && (str_contains($aksiPost, 'hapus') || str_contains($aksiPost, 'delete'))) {
        $_SESSION['flash_error'] = 'Penghapusan data hanya untuk Admin modul ini. Hubungi Admin/Super Admin.';
        redirect('admin/humas/');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    try {
        switch ($aksi) {
            case 'faq_simpan':
                $data = [
                    'kode_faq' => $_POST['kode_faq'] ?? '',
                    'kategori' => $_POST['kategori'] ?? '',
                    'kata_kunci' => $_POST['kata_kunci'] ?? null,
                    'tautan_pendukung' => $_POST['tautan_pendukung'] ?? null,
                    'draf_jawaban' => $_POST['draf_jawaban'] ?? '',
                    'disetujui_oleh' => $_POST['disetujui_oleh'] ?? null,
                    'catatan_tambahan' => $_POST['catatan_tambahan'] ?? null,
                    'status' => $_POST['status'] ?? 'Aktif',
                ];
                if ($id > 0) {
                    $faqModel->update($id, $data);
                    $_SESSION['flash_success'] = 'FAQ berhasil diperbarui.';
                } else {
                    $newId = $faqModel->create($data);
                    $_SESSION['flash_success'] = 'FAQ berhasil dibuat (ID ' . $newId . ').';
                }
                break;

            case 'faq_hapus':
                if ($faqModel->delete($id)) {
                    $_SESSION['flash_success'] = 'FAQ berhasil dihapus.';
                } else {
                    $_SESSION['flash_error'] = 'FAQ tidak ditemukan.';
                }
                break;

            case 'pengaduan_simpan':
                $newId = $pengaduanModel->create([
                    'waktu_masuk' => $_POST['waktu_masuk'] ?? null,
                    'kanal_masuk' => $_POST['kanal_masuk'] ?? '',
                    'nama_akun_pengirim' => $_POST['nama_akun_pengirim'] ?? '',
                    'ringkasan_pesan' => $_POST['ringkasan_pesan'] ?? '',
                    'kategori' => $_POST['kategori'] ?? '',
                    'diteruskan_ke' => $_POST['diteruskan_ke'] ?? null,
                    'pic_pegawai_id' => $_POST['pic_pegawai_id'] ?? null,
                    'batas_sla_jam' => $_POST['batas_sla_jam'] ?? null,
                    'tautan_bukti' => $_POST['tautan_bukti'] ?? null,
                ]);
                $_SESSION['flash_success'] = 'Pengaduan berhasil dicatat (ID ' . $newId . ').';
                break;

            case 'pengaduan_jawaban':
                $pengaduanModel->simpanJawabanFinal($id, $_POST['jawaban_final'] ?? '');
                $_SESSION['flash_success'] = 'Jawaban final berhasil disimpan.';
                break;

            case 'pengaduan_status':
                $pengaduanModel->updateStatus($id, $_POST['status'] ?? 'Proses');
                $_SESSION['flash_success'] = 'Status pengaduan diperbarui.';
                break;

            case 'pengaduan_teruskan':
                $permohonanId = $pengaduanModel->teruskanKePst($id);
                $_SESSION['flash_success'] = 'Pengaduan diteruskan ke PST sebagai tiket permohonan ID ' . $permohonanId . '.';
                break;

            case 'pengaduan_hapus':
                if ($pengaduanModel->delete($id)) {
                    $_SESSION['flash_success'] = 'Pengaduan berhasil dihapus.';
                } else {
                    $_SESSION['flash_error'] = 'Pengaduan tidak ditemukan.';
                }
                break;
        }
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }

    redirect('admin/humas/?tab=' . $tab);
}

// ------------------------------------------------------------------
// Data halaman
// ------------------------------------------------------------------
$filterLog = [
    'kanal_masuk' => $_GET['kanal'] ?? '',
    'status' => $_GET['status'] ?? '',
    'q' => $_GET['q'] ?? '',
];
$pageLog = max(1, (int) ($_GET['page'] ?? 1));
$dataPengaduan = $pengaduanModel->getFiltered($filterLog, $pageLog);
$totalPengaduan = $pengaduanModel->getTotalFiltered($filterLog);
$totalPages = (int) ceil($totalPengaduan / ITEMS_PER_PAGE);
$statsPengaduan = $pengaduanModel->getStats();

$faqQuery = trim((string) ($_GET['faq_q'] ?? ''));
$daftarFaq = $faqQuery !== '' ? $faqModel->cari($faqQuery, false) : $faqModel->getAll();
$statsFaq = $faqModel->getStats();
$editFaq = isset($_GET['edit_faq']) ? $faqModel->getById((int) $_GET['edit_faq']) : null;

$queryLog = http_build_query(array_filter([
    'kanal' => $filterLog['kanal_masuk'],
    'status' => $filterLog['status'],
    'q' => $filterLog['q'],
]));

$pageTitle = 'Humas PST';

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800"><i class="fa-solid fa-bullhorn text-bps-blue mr-2"></i>Humas PST</h1>
            <p class="text-slate-500">Log pengaduan multi-kanal, antrean wadah jawaban, dan bank FAQ siap copy-paste.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="?tab=log" class="px-4 py-2 rounded-xl text-sm font-semibold <?= $tab === 'log' ? 'bg-bps-blue text-white' : 'bg-white text-slate-600 border border-gray-200 hover:bg-gray-50' ?>">
                <i class="fa-solid fa-inbox mr-1"></i> Log &amp; Antrean
            </a>
            <a href="?tab=faq" class="px-4 py-2 rounded-xl text-sm font-semibold <?= $tab === 'faq' ? 'bg-bps-blue text-white' : 'bg-white text-slate-600 border border-gray-200 hover:bg-gray-50' ?>">
                <i class="fa-solid fa-book mr-1"></i> Wadah Jawaban (FAQ)
            </a>
            <a href="<?= base_url('admin/humas/kalender.php') ?>" class="px-4 py-2 rounded-xl text-sm font-semibold bg-white text-slate-600 border border-gray-200 hover:bg-gray-50">
                <i class="fa-solid fa-calendar-days mr-1"></i> Kalender Konten
            </a>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
        <div class="glass-card rounded-xl p-4 border-l-4 border-bps-blue">
            <p class="text-xs text-slate-500 font-semibold uppercase">Total Pengaduan</p>
            <p class="text-2xl font-bold text-slate-800"><?= $statsPengaduan['total'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-yellow-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Menunggu</p>
            <p class="text-2xl font-bold text-yellow-600"><?= $statsPengaduan['menunggu'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-blue-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Proses</p>
            <p class="text-2xl font-bold text-blue-600"><?= $statsPengaduan['proses'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-se-teal">
            <p class="text-xs text-slate-500 font-semibold uppercase">Dijawab</p>
            <p class="text-2xl font-bold text-se-teal"><?= $statsPengaduan['dijawab'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-purple-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Diteruskan</p>
            <p class="text-2xl font-bold text-purple-600"><?= $statsPengaduan['diteruskan'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-red-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Lewat SLA</p>
            <p class="text-2xl font-bold text-red-600"><?= $statsPengaduan['lewat_sla'] ?></p>
        </div>
    </div>

    <?php if ($tab === 'log'): ?>
        <!-- ================= LOG & ANTREAN ================= -->

        <!-- Filter -->
        <div class="bg-white rounded-2xl shadow-sm p-4">
            <form method="GET" action="" class="grid md:grid-cols-4 gap-3 items-end">
                <input type="hidden" name="tab" value="log">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Cari</label>
                    <input type="text" name="q" value="<?= sanitize($filterLog['q']) ?>" placeholder="kode / akun / isi pesan"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Kanal</label>
                    <select name="kanal" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                        <option value="">Semua</option>
                        <?php foreach (HumasPengaduan::KANAL_MASUK as $k): ?>
                            <option value="<?= sanitize($k) ?>" <?= $filterLog['kanal_masuk'] === $k ? 'selected' : '' ?>><?= sanitize($k) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Status</label>
                    <select name="status" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                        <option value="">Semua</option>
                        <?php foreach (HumasPengaduan::STATUS as $s): ?>
                            <option value="<?= sanitize($s) ?>" <?= $filterLog['status'] === $s ? 'selected' : '' ?>><?= sanitize($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="bg-bps-blue text-white px-4 py-2 rounded-lg hover:bg-bps-dark transition text-sm"><i class="fa-solid fa-filter mr-1"></i> Filter</button>
                    <a href="?tab=log" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition text-sm"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>
        </div>

        <!-- Form Pengaduan -->
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <h3 class="font-bold text-slate-700 mb-4"><i class="fa-solid fa-plus mr-2 text-se-orange"></i>Catat Pengaduan / DM Baru</h3>
            <form method="POST" action="" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="pengaduan_simpan">

                <div class="grid md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Waktu Masuk</label>
                        <input type="datetime-local" name="waktu_masuk" value="<?= date('Y-m-d\TH:i') ?>"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Kanal Masuk <span class="text-red-500">*</span></label>
                        <select name="kanal_masuk" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                            <option value="">-- Pilih Kanal --</option>
                            <?php foreach (HumasPengaduan::KANAL_MASUK as $k): ?>
                                <option value="<?= sanitize($k) ?>"><?= sanitize($k) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">Medsos = SLA 2 jam, Email/PPID/SP4N = 1 hari kerja.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Nama Akun Pengirim <span class="text-red-500">*</span></label>
                        <input type="text" name="nama_akun_pengirim" required placeholder="@akun / email / nomor"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Kategori <span class="text-red-500">*</span></label>
                        <select name="kategori" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach (HumasPengaduan::KATEGORI as $k): ?>
                                <option value="<?= sanitize($k) ?>"><?= sanitize($k) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Ringkasan Pesan <span class="text-red-500">*</span></label>
                    <textarea name="ringkasan_pesan" rows="2" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue" placeholder="Isi pesan/DM yang masuk..."></textarea>
                </div>

                <div class="grid md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Diteruskan Ke</label>
                        <select name="diteruskan_ke" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                            <option value="">-</option>
                            <?php foreach (HumasPengaduan::DITERUSKAN_KE as $t): ?>
                                <option value="<?= sanitize($t) ?>"><?= sanitize($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">PIC PST</label>
                        <select name="pic_pegawai_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                            <option value="">-</option>
                            <?php foreach ($pegawaiPool as $p): ?>
                                <option value="<?= (int) $p['id'] ?>">#<?= (int) $p['no_pool'] ?> &middot; <?= sanitize($p['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Batas SLA (jam)</label>
                        <select name="batas_sla_jam" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                            <option value="">Otomatis sesuai kanal</option>
                            <option value="2">2 jam (medsos)</option>
                            <option value="24">24 jam (1 hari kerja)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Tautan Bukti</label>
                        <input type="text" name="tautan_bukti" placeholder="URL tangkapan layar / arsip"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                    </div>
                </div>

                <button type="submit" class="bg-bps-blue text-white px-6 py-2.5 rounded-xl font-semibold hover:bg-bps-dark transition">
                    <i class="fa-solid fa-floppy-disk mr-2"></i> Simpan Pengaduan
                </button>
            </form>
        </div>

        <!-- Tabel Pengaduan -->
        <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
            <div class="p-4 border-b flex items-center justify-between">
                <h3 class="font-bold text-slate-700"><i class="fa-solid fa-inbox mr-2 text-bps-blue"></i>Log Pengaduan &amp; Antrean DM</h3>
                <span class="text-sm text-slate-500"><?= $totalPengaduan ?> data</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kode / Waktu</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pengirim / Kanal</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pesan / Kategori</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tujuan / PIC</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">SLA</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (empty($dataPengaduan)): ?>
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                    <i class="fa-solid fa-inbox text-3xl text-gray-300 block mb-2"></i>
                                    Belum ada pengaduan tercatat
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($dataPengaduan as $row): ?>
                                <?php
                                $sla = $pengaduanModel->getSlaInfo($row);
                                $statusColor = match ($row['status']) {
                                    'Menunggu' => 'bg-yellow-100 text-yellow-700',
                                    'Proses' => 'bg-blue-100 text-blue-700',
                                    'Dijawab' => 'bg-teal-100 text-teal-700',
                                    'Diteruskan' => 'bg-purple-100 text-purple-700',
                                    'Selesai' => 'bg-green-100 text-green-700',
                                    default => 'bg-slate-100 text-slate-600',
                                };
                                ?>
                                <tr class="hover:bg-gray-50 align-top">
                                    <td class="px-4 py-3 text-sm">
                                        <div class="font-bold text-bps-blue"><?= sanitize($row['kode_tiket']) ?></div>
                                        <div class="text-xs text-slate-500"><?= format_tanggal($row['waktu_masuk'], 'd/m/Y H:i') ?></div>
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="font-semibold text-slate-800"><?= sanitize($row['nama_akun_pengirim']) ?></div>
                                        <div class="text-xs text-slate-500"><?= sanitize($row['kanal_masuk']) ?></div>
                                    </td>
                                    <td class="px-4 py-3 text-sm max-w-[280px]">
                                        <div class="text-slate-700 line-clamp-2"><?= sanitize($row['ringkasan_pesan']) ?></div>
                                        <div class="text-xs text-slate-400 mt-1"><?= sanitize($row['kategori']) ?></div>
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="text-slate-700"><?= $row['diteruskan_ke'] ? sanitize($row['diteruskan_ke']) : '-' ?></div>
                                        <div class="text-xs text-slate-500"><?= $row['pic_nama'] ? sanitize($row['pic_nama']) : 'PIC belum ditentukan' ?></div>
                                        <?php if (!empty($row['permohonan_id'])): ?>
                                            <a href="<?= base_url('admin/permohonan/') ?>?q=<?= urlencode((string) $row['kode_permohonan']) ?>" class="text-xs text-bps-blue hover:underline">
                                                <i class="fa-solid fa-link mr-1"></i><?= sanitize((string) $row['kode_permohonan']) ?>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <span class="<?= $sla['class'] ?> px-2 py-1 rounded-full text-xs font-semibold inline-flex items-center gap-1">
                                            <i class="fa-solid fa-clock"></i> <?= sanitize($sla['label']) ?>
                                        </span>
                                        <div class="text-xs text-slate-400 mt-1"><?= $row['batas_sla_jam'] ?> jam &middot; <?= $row['batas_sla_at'] ? format_tanggal($row['batas_sla_at'], 'd/m H:i') : '-' ?></div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="<?= $statusColor ?> px-2 py-1 rounded-full text-xs font-semibold"><?= sanitize($row['status']) ?></span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <details class="group">
                                            <summary class="cursor-pointer text-xs font-semibold text-bps-blue hover:underline list-none">
                                                <i class="fa-solid fa-pen-to-square mr-1"></i>Kelola
                                            </summary>
                                            <div class="mt-2 space-y-2 w-64">
                                                <form method="POST" action="" class="space-y-1">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="aksi" value="pengaduan_jawaban">
                                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                    <textarea name="jawaban_final" rows="2" placeholder="Jawaban final..." class="w-full border border-gray-300 rounded-lg px-2 py-1 text-xs"><?= sanitize($row['jawaban_final'] ?? '') ?></textarea>
                                                    <div class="flex gap-1">
                                                        <button type="submit" class="bg-se-teal text-white px-2 py-1 rounded text-xs hover:bg-teal-700">Simpan</button>
                                                        <?php if (!empty($row['jawaban_final'])): ?>
                                                            <button type="button" class="bg-slate-600 text-white px-2 py-1 rounded text-xs hover:bg-slate-700"
                                                                data-copy="<?= sanitize($row['jawaban_final']) ?>" onclick="salinTeks(this.dataset.copy, this)">
                                                                <i class="fa-solid fa-copy"></i> Salin
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </form>

                                                <form method="POST" action="" class="flex gap-1 items-center">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="aksi" value="pengaduan_status">
                                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                    <select name="status" class="border border-gray-300 rounded px-1 py-1 text-xs flex-1">
                                                        <?php foreach (HumasPengaduan::STATUS as $s): ?>
                                                            <option value="<?= sanitize($s) ?>" <?= $row['status'] === $s ? 'selected' : '' ?>><?= sanitize($s) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="submit" class="bg-bps-blue text-white px-2 py-1 rounded text-xs hover:bg-bps-dark">Set</button>
                                                </form>

                                                <?php if (empty($row['permohonan_id'])): ?>
                                                    <form method="POST" action="">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="aksi" value="pengaduan_teruskan">
                                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                        <button type="submit" class="w-full bg-purple-600 text-white px-2 py-1 rounded text-xs hover:bg-purple-700">
                                                            <i class="fa-solid fa-share mr-1"></i>Teruskan ke PST
                                                        </button>
                                                    </form>
                                                <?php endif; ?>

                                                <form method="POST" action="" onsubmit="return confirm('Hapus pengaduan ini?')">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="aksi" value="pengaduan_hapus">
                                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                    <button type="submit" class="w-full bg-red-400 text-white px-2 py-1 rounded text-xs hover:bg-red-600">Hapus</button>
                                                </form>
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
                        Menampilkan <?= (($pageLog - 1) * ITEMS_PER_PAGE) + 1 ?> - <?= min($pageLog * ITEMS_PER_PAGE, $totalPengaduan) ?> dari <?= $totalPengaduan ?>
                    </div>
                    <div class="flex gap-1">
                        <?php for ($i = max(1, $pageLog - 2); $i <= min($totalPages, $pageLog + 2); $i++): ?>
                            <a href="?tab=log&page=<?= $i ?>&<?= $queryLog ?>"
                                class="px-3 py-1 border rounded <?= $i === $pageLog ? 'bg-bps-blue text-white' : 'hover:bg-gray-50' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <!-- ================= FAQ / WADAH JAWABAN ================= -->

        <div class="bg-white rounded-2xl shadow-sm p-4">
            <form method="GET" action="" class="flex flex-wrap gap-3 items-end">
                <input type="hidden" name="tab" value="faq">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Cari FAQ (kode, kategori, kata kunci, jawaban)</label>
                    <input type="text" name="faq_q" value="<?= sanitize($faqQuery) ?>" placeholder="mis. permintaan data"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <button type="submit" class="bg-bps-blue text-white px-4 py-2 rounded-lg hover:bg-bps-dark transition text-sm"><i class="fa-solid fa-magnifying-glass mr-1"></i> Cari</button>
                <a href="?tab=faq" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition text-sm"><i class="fa-solid fa-rotate-left"></i></a>
            </form>
        </div>

        <div class="grid lg:grid-cols-3 gap-6">
            <!-- Form FAQ -->
            <div class="lg:col-span-1 bg-white rounded-2xl shadow-sm p-6 h-fit">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-slate-700">
                        <i class="fa-solid fa-book mr-2 text-se-teal"></i><?= $editFaq ? 'Ubah ' . sanitize($editFaq['kode_faq']) : 'Tambah FAQ' ?>
                    </h3>
                    <?php if ($editFaq): ?>
                        <a href="?tab=faq" class="text-sm text-slate-500 hover:text-slate-700"><i class="fa-solid fa-xmark"></i></a>
                    <?php endif; ?>
                </div>

                <form method="POST" action="" class="space-y-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="faq_simpan">
                    <?php if ($editFaq): ?>
                        <input type="hidden" name="id" value="<?= (int) $editFaq['id'] ?>">
                    <?php endif; ?>

                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Kode FAQ</label>
                        <input type="text" name="kode_faq" value="<?= sanitize($editFaq['kode_faq'] ?? '') ?>" placeholder="otomatis bila kosong"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Kategori</label>
                        <select name="kategori" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                            <?php foreach (HumasFaq::KATEGORI as $k): ?>
                                <option value="<?= sanitize($k) ?>" <?= ($editFaq['kategori'] ?? '') === $k ? 'selected' : '' ?>><?= sanitize($k) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Kata Kunci</label>
                        <input type="text" name="kata_kunci" value="<?= sanitize($editFaq['kata_kunci'] ?? '') ?>" placeholder="pisahkan dengan koma"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Tautan Pendukung</label>
                        <input type="text" name="tautan_pendukung" value="<?= sanitize($editFaq['tautan_pendukung'] ?? '') ?>"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Draf Jawaban <span class="text-red-500">*</span></label>
                        <textarea name="draf_jawaban" rows="5" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"><?= sanitize($editFaq['draf_jawaban'] ?? '') ?></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-sm font-semibold text-slate-600 mb-1">Disetujui Oleh</label>
                            <input type="text" name="disetujui_oleh" value="<?= sanitize($editFaq['disetujui_oleh'] ?? '') ?>"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-600 mb-1">Status</label>
                            <select name="status" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                                <?php foreach (HumasFaq::STATUS as $s): ?>
                                    <option value="<?= sanitize($s) ?>" <?= ($editFaq['status'] ?? 'Aktif') === $s ? 'selected' : '' ?>><?= sanitize($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Catatan Tambahan</label>
                        <textarea name="catatan_tambahan" rows="2" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"><?= sanitize($editFaq['catatan_tambahan'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="w-full bg-se-teal text-white py-2.5 rounded-xl font-semibold hover:bg-teal-700 transition">
                        <i class="fa-solid fa-floppy-disk mr-2"></i><?= $editFaq ? 'Perbarui FAQ' : 'Simpan FAQ' ?>
                    </button>
                </form>
            </div>

            <!-- Daftar FAQ -->
            <div class="lg:col-span-2 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-slate-700"><i class="fa-solid fa-book-open mr-2 text-bps-blue"></i>Wadah Jawaban (Bank FAQ)</h3>
                    <span class="text-sm text-slate-500"><?= count($daftarFaq) ?> FAQ &middot; <?= $statsFaq['aktif'] ?> aktif</span>
                </div>

                <?php if (empty($daftarFaq)): ?>
                    <div class="bg-white rounded-2xl p-8 text-center text-slate-500">
                        <i class="fa-solid fa-book text-3xl text-gray-300 block mb-2"></i>
                        Tidak ada FAQ yang cocok.
                    </div>
                <?php else: ?>
                    <?php foreach ($daftarFaq as $faq): ?>
                        <div class="bg-white rounded-2xl shadow-sm p-5 border-l-4 <?= $faq['status'] === 'Aktif' ? 'border-se-teal' : 'border-slate-300' ?>">
                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                <span class="font-bold text-bps-blue"><?= sanitize($faq['kode_faq']) ?></span>
                                <span class="bg-bps-blue/10 text-bps-blue px-2 py-0.5 rounded-full text-xs font-semibold"><?= sanitize($faq['kategori']) ?></span>
                                <span class="text-xs <?= $faq['status'] === 'Aktif' ? 'text-green-600' : 'text-slate-400' ?>"><i class="fa-solid fa-circle text-[6px] mr-1"></i><?= sanitize($faq['status']) ?></span>
                                <?php if (!empty($faq['kata_kunci'])): ?>
                                    <span class="text-xs text-slate-400 italic ml-auto"><?= sanitize($faq['kata_kunci']) ?></span>
                                <?php endif; ?>
                            </div>

                            <p class="text-sm text-slate-600 whitespace-pre-line mb-3"><?= nl2br(sanitize($faq['draf_jawaban'])) ?></p>

                            <?php if (!empty($faq['catatan_tambahan'])): ?>
                                <p class="text-xs text-slate-400 mb-3"><i class="fa-solid fa-circle-info mr-1"></i><?= sanitize($faq['catatan_tambahan']) ?></p>
                            <?php endif; ?>

                            <div class="flex flex-wrap gap-2">
                                <button type="button" class="bg-se-teal text-white px-3 py-1.5 rounded-lg text-xs font-semibold hover:bg-teal-700 transition"
                                    data-copy="<?= sanitize($faq['draf_jawaban']) ?>" onclick="salinTeks(this.dataset.copy, this)">
                                    <i class="fa-solid fa-copy mr-1"></i> Salin Teks
                                </button>
                                <a href="?tab=faq&edit_faq=<?= (int) $faq['id'] ?>&faq_q=<?= urlencode($faqQuery) ?>"
                                    class="bg-bps-blue text-white px-3 py-1.5 rounded-lg text-xs font-semibold hover:bg-bps-dark transition">
                                    <i class="fa-solid fa-pen mr-1"></i> Edit
                                </a>
                                <form method="POST" action="" class="inline" onsubmit="return confirm('Hapus FAQ ini?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="aksi" value="faq_hapus">
                                    <input type="hidden" name="id" value="<?= (int) $faq['id'] ?>">
                                    <button type="submit" class="bg-red-400 text-white px-3 py-1.5 rounded-lg text-xs font-semibold hover:bg-red-600 transition">
                                        <i class="fa-solid fa-trash mr-1"></i> Hapus
                                    </button>
                                </form>
                                <?php if (!empty($faq['tautan_pendukung'])): ?>
                                    <a href="<?= sanitize($faq['tautan_pendukung']) ?>" target="_blank" rel="noopener"
                                        class="bg-slate-100 text-slate-600 px-3 py-1.5 rounded-lg text-xs font-semibold hover:bg-slate-200 transition">
                                        <i class="fa-solid fa-up-right-from-square mr-1"></i> Tautan
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

</div>

<script>
    function salinTeks(teks, tombol) {
        if (!teks) {
            return;
        }

        const asli = tombol.innerHTML;
        const sukses = () => {
            tombol.innerHTML = '<i class="fa-solid fa-check"></i> Tersalin';
            setTimeout(() => { tombol.innerHTML = asli; }, 1500);
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(teks).then(sukses).catch(() => {});
            return;
        }

        const area = document.createElement('textarea');
        area.value = teks;
        document.body.appendChild(area);
        area.select();
        document.execCommand('copy');
        document.body.removeChild(area);
        sukses();
    }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
