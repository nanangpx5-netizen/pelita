<?php
/**
 * PELITA - Rekap MPH & SLA Bulanan PST
 * Agregasi kinerja per anggota, ringkasan SLA, dan antrian verifikasi Ketua/Koordinator.
 * @version 1.0.0
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/PiketPst.php';
require_once CLASSES_PATH . '/PermohonanLayanan.php';
require_once CLASSES_PATH . '/SuratPermintaanData.php';
require_once CLASSES_PATH . '/MphReporter.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/csrf.php';

require_login();
$currentModule = 'mph';
require_module_role('mph');

$piket = new PiketPst();
$permohonan = new PermohonanLayanan();
$mph = new MphReporter();

$tahun = (int) ($_GET['tahun'] ?? date('Y'));
$bulan = (int) ($_GET['bulan'] ?? date('m'));
if (!in_array($tahun, [2026, 2027], true)) {
    $tahun = in_array((int) date('Y'), [2026, 2027], true) ? (int) date('Y') : 2026;
}
if ($bulan < 1 || $bulan > 12) {
    $bulan = (int) date('m');
}

// ------------------------------------------------------------------
// Aksi POST verifikasi (PRG)
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $_SESSION['flash_error'] = 'Sesi telah berakhir. Silakan coba lagi.';
        redirect('admin/mph/');
    }

    if (!can_mutate_module('mph')) {
        $_SESSION['flash_error'] = 'Akun Anda hanya memiliki akses baca (viewer) pada modul ini.';
        redirect('admin/mph/');
    }

    $aksiPost = (string) ($_POST['aksi'] ?? '');
    if (module_role('mph') === 'anggota' && (str_contains($aksiPost, 'hapus') || str_contains($aksiPost, 'delete'))) {
        $_SESSION['flash_error'] = 'Penghapusan data hanya untuk Admin modul ini. Hubungi Admin/Super Admin.';
        redirect('admin/mph/');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $tahun = (int) ($_POST['tahun'] ?? $tahun);
    $bulan = (int) ($_POST['bulan'] ?? $bulan);

    try {
        if ($aksi === 'verifikasi_tiket') {
            $permohonan->verifikasi(
                $id,
                $_POST['status'] ?? 'Terverifikasi',
                admin_name(),
                $_POST['catatan'] ?? null
            );
            $_SESSION['flash_success'] = 'Verifikasi tiket berhasil disimpan.';
        } elseif ($aksi === 'verifikasi_piket') {
            $piket->verifikasiJadwal($id, $_POST['status'] ?? 'Terverifikasi', admin_name());
            $_SESSION['flash_success'] = 'Verifikasi jadwal piket berhasil disimpan.';
        }
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }

    redirect('admin/mph/?tahun=' . $tahun . '&bulan=' . $bulan);
}

// ------------------------------------------------------------------
// Data laporan
// ------------------------------------------------------------------
$rekap = $mph->getRekapBulanan($tahun, $bulan);
$ringkasan = $mph->getRingkasanSla($tahun, $bulan);
$lintasUnit = $mph->getRingkasanLintasUnit($tahun, $bulan);
$tiketQueue = $permohonan->getFiltered(['status' => 'Selesai', 'verifikasi_status' => 'Belum'], 1, 50);
$jadwalQueue = array_values(array_filter(
    $piket->getJadwalByBulan($tahun, $bulan),
    fn($j) => $j['status'] === 'selesai' && $j['verifikasi_status'] === 'Belum'
));

$totalPiket = array_sum(array_column($rekap, 'total_piket'));
$totalKonsultasi = array_sum(array_column($rekap, 'konsultasi'));
$totalSurat = array_sum(array_column($rekap, 'surat'));

$pageTitle = 'Rekap MPH & SLA';

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800"><i class="fa-solid fa-chart-line text-bps-blue mr-2"></i>Rekap MPH &amp; SLA</h1>
            <p class="text-slate-500">Monitoring kinerja PST, SLA layanan, dan antrian verifikasi Ketua/Koordinator.</p>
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
                <button type="submit" class="bg-bps-blue text-white px-4 py-2 rounded-lg hover:bg-bps-dark transition text-sm">
                    <i class="fa-solid fa-filter mr-1"></i> Tampilkan
                </button>
            </form>

            <a href="<?= base_url('admin/mph/export.php') ?>?tahun=<?= $tahun ?>&bulan=<?= $bulan ?>"
                class="inline-flex items-center gap-2 bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition text-sm font-semibold">
                <i class="fa-solid fa-file-csv"></i> Ekspor CSV
            </a>
        </div>
    </div>

    <!-- KPI -->
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
        <div class="glass-card rounded-xl p-4 border-l-4 border-bps-blue">
            <p class="text-xs text-slate-500 font-semibold uppercase">Total Piket</p>
            <p class="text-2xl font-bold text-slate-800"><?= $totalPiket ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-purple-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Total Permohonan</p>
            <p class="text-2xl font-bold text-purple-600"><?= $ringkasan['total_tiket'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-green-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">% Tepat SLA</p>
            <p class="text-2xl font-bold text-green-600"><?= $ringkasan['persen_tepat_waktu'] ?>%</p>
            <p class="text-[11px] text-slate-400"><?= $ringkasan['tepat_waktu'] ?>/<?= $ringkasan['dengan_sla'] ?> ber-SLA</p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-se-orange">
            <p class="text-xs text-slate-500 font-semibold uppercase">Total Konsultasi</p>
            <p class="text-2xl font-bold text-se-orange"><?= $totalKonsultasi ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-indigo-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Total Surat OPD</p>
            <p class="text-2xl font-bold text-indigo-600"><?= $totalSurat ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-se-teal">
            <p class="text-xs text-slate-500 font-semibold uppercase">Menunggu Verifikasi</p>
            <p class="text-2xl font-bold text-se-teal"><?= $ringkasan['menunggu_verifikasi'] ?></p>
            <p class="text-[11px] text-slate-400"><?= $ringkasan['menunggu_verifikasi_permohonan'] ?> tiket &middot; <?= $ringkasan['menunggu_verifikasi_piket'] ?> piket</p>
        </div>
    </div>

    <!-- Lintas Unit -->
    <div class="bg-white rounded-2xl shadow-sm p-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2 mb-4">
            <h3 class="font-bold text-slate-700"><i class="fa-solid fa-sitemap mr-2 text-bps-blue"></i>Ringkasan Lintas Unit - PST &middot; Humas &middot; PPID</h3>
            <span class="text-xs text-slate-400">Total layanan bulan ini: <b><?= $lintasUnit['total_layanan'] ?></b></span>
        </div>

        <div class="grid md:grid-cols-3 gap-4">
            <div class="rounded-2xl border border-blue-100 bg-blue-50/50 p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-blue-700 mb-3"><i class="fa-solid fa-chart-line mr-1"></i>PST</p>
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div><p class="text-slate-500 text-xs">Tiket</p><p class="text-xl font-bold text-slate-800"><?= $lintasUnit['pst']['total_tiket'] ?></p></div>
                    <div><p class="text-slate-500 text-xs">Tepat SLA</p><p class="text-xl font-bold text-green-600"><?= $lintasUnit['pst']['persen_tepat_waktu'] ?>%</p></div>
                    <div><p class="text-slate-500 text-xs">Menunggu verifikasi</p><p class="text-xl font-bold text-se-teal"><?= $lintasUnit['pst']['menunggu_verifikasi'] ?></p></div>
                    <div><p class="text-slate-500 text-xs">Kanal aktif</p><p class="text-xl font-bold text-slate-700"><?= count($lintasUnit['pst']['per_kanal']) ?></p></div>
                </div>
            </div>

            <div class="rounded-2xl border border-orange-100 bg-orange-50/50 p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-orange-700 mb-3"><i class="fa-solid fa-bullhorn mr-1"></i>Humas</p>
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div><p class="text-slate-500 text-xs">Total</p><p class="text-xl font-bold text-slate-800"><?= $lintasUnit['humas']['total'] ?></p></div>
                    <div><p class="text-slate-500 text-xs">Selesai</p><p class="text-xl font-bold text-green-600"><?= $lintasUnit['humas']['selesai'] ?></p></div>
                    <div><p class="text-slate-500 text-xs">Diteruskan</p><p class="text-xl font-bold text-purple-600"><?= $lintasUnit['humas']['diteruskan'] ?></p></div>
                    <div><p class="text-slate-500 text-xs">Lewat SLA</p><p class="text-xl font-bold text-red-600"><?= $lintasUnit['humas']['lewat_sla'] ?></p></div>
                </div>
            </div>

            <div class="rounded-2xl border border-teal-100 bg-teal-50/50 p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-teal-700 mb-3"><i class="fa-solid fa-scale-balanced mr-1"></i>PPID</p>
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div><p class="text-slate-500 text-xs">Total</p><p class="text-xl font-bold text-slate-800"><?= $lintasUnit['ppid']['total'] ?></p></div>
                    <div><p class="text-slate-500 text-xs">Aktif</p><p class="text-xl font-bold text-indigo-600"><?= $lintasUnit['ppid']['aktif'] ?></p></div>
                    <div><p class="text-slate-500 text-xs">Keberatan</p><p class="text-xl font-bold text-purple-600"><?= $lintasUnit['ppid']['keberatan'] ?></p></div>
                    <div><p class="text-slate-500 text-xs">Lewat SLA</p><p class="text-xl font-bold text-red-600"><?= $lintasUnit['ppid']['lewat_sla'] ?></p></div>
                </div>
                <p class="text-xs text-slate-500 mt-3">Klasifikasi: <b class="text-green-700">DIP <?= $lintasUnit['ppid']['dip'] ?></b> &middot; <b class="text-red-700">DIK <?= $lintasUnit['ppid']['dik'] ?></b></p>
            </div>
        </div>
    </div>

    <!-- Rekap Kinerja per Anggota -->
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 border-b flex items-center justify-between">
            <h3 class="font-bold text-slate-700"><i class="fa-solid fa-users-viewfinder mr-2 text-bps-blue"></i>Rekap Kinerja per Anggota Tim PST</h3>
            <span class="text-xs text-slate-400"><?= get_nama_bulan($bulan) ?> <?= $tahun ?> &middot; <?= count($rekap) ?> pegawai</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pool</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama / Peran</th>
                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">P1</th>
                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">P2</th>
                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">Total Piket</th>
                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">Piket Selesai</th>
                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">Terverifikasi</th>
                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">Tiket PIC</th>
                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">Selesai</th>
                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">Lewat SLA</th>
                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">Konsultasi</th>
                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">Surat OPD</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($rekap as $row): ?>
                        <tr class="hover:bg-gray-50 <?= (int) $row['status_aktif'] === 0 ? 'opacity-60' : '' ?>">
                            <td class="px-3 py-2 text-sm font-bold text-slate-700"><?= $row['no_pool'] !== null ? '#' . $row['no_pool'] : '-' ?></td>
                            <td class="px-3 py-2 text-sm">
                                <div class="font-semibold text-slate-800"><?= sanitize($row['nama']) ?></div>
                                <div class="text-[11px] text-slate-500"><?= sanitize($row['peran_sk']) ?></div>
                            </td>
                            <td class="px-3 py-2 text-center text-sm"><?= $row['jumlah_p1'] ?></td>
                            <td class="px-3 py-2 text-center text-sm"><?= $row['jumlah_p2'] ?></td>
                            <td class="px-3 py-2 text-center text-sm font-bold text-bps-blue"><?= $row['total_piket'] ?></td>
                            <td class="px-3 py-2 text-center text-sm text-green-600"><?= $row['piket_selesai'] ?></td>
                            <td class="px-3 py-2 text-center text-sm text-se-teal"><?= $row['piket_terverifikasi'] ?></td>
                            <td class="px-3 py-2 text-center text-sm"><?= $row['tiket_pic'] ?></td>
                            <td class="px-3 py-2 text-center text-sm text-green-600"><?= $row['tiket_selesai'] ?></td>
                            <td class="px-3 py-2 text-center text-sm <?= $row['tiket_lewat_sla'] > 0 ? 'text-red-600 font-bold' : 'text-slate-400' ?>"><?= $row['tiket_lewat_sla'] ?></td>
                            <td class="px-3 py-2 text-center text-sm"><?= $row['konsultasi'] ?></td>
                            <td class="px-3 py-2 text-center text-sm"><?= $row['surat'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Antrian Verifikasi -->
    <div class="grid lg:grid-cols-2 gap-6">

        <!-- Verifikasi Tiket -->
        <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
            <div class="p-4 border-b flex items-center justify-between">
                <h3 class="font-bold text-slate-700"><i class="fa-solid fa-inbox mr-2 text-purple-500"></i>Verifikasi Tiket Permohonan</h3>
                <span class="text-xs text-slate-400"><?= count($tiketQueue) ?> menunggu</span>
            </div>

            <?php if (empty($tiketQueue)): ?>
                <div class="p-8 text-center text-slate-500 text-sm">
                    <i class="fa-solid fa-circle-check text-3xl text-green-300 block mb-2"></i>
                    Tidak ada tiket selesai yang menunggu verifikasi.
                </div>
            <?php else: ?>
                <div class="divide-y divide-gray-100 max-h-[420px] overflow-y-auto">
                    <?php foreach ($tiketQueue as $tiket): ?>
                        <div class="p-4">
                            <div class="flex items-start justify-between gap-2 mb-2">
                                <div>
                                    <p class="text-sm font-bold text-bps-blue"><?= sanitize($tiket['kode_tiket']) ?></p>
                                    <p class="text-xs text-slate-500"><?= sanitize($tiket['nama_pemohon']) ?> &middot; <?= sanitize($tiket['kanal']) ?></p>
                                </div>
                                <span class="text-[11px] text-slate-400"><?= format_tanggal($tiket['tanggal_masuk'], 'd/m/Y') ?></span>
                            </div>
                            <form method="POST" action="" class="flex flex-wrap items-center gap-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="aksi" value="verifikasi_tiket">
                                <input type="hidden" name="id" value="<?= (int) $tiket['id'] ?>">
                                <input type="hidden" name="tahun" value="<?= $tahun ?>">
                                <input type="hidden" name="bulan" value="<?= $bulan ?>">
                                <input type="text" name="catatan" placeholder="Catatan verifikasi (opsional)"
                                    class="flex-1 min-w-[160px] border border-gray-300 rounded-lg px-2 py-1.5 text-xs">
                                <button type="submit" name="status" value="Terverifikasi"
                                    class="bg-green-500 text-white px-3 py-1.5 rounded-lg text-xs font-semibold hover:bg-green-600 transition">
                                    <i class="fa-solid fa-check mr-1"></i> Verifikasi
                                </button>
                                <button type="submit" name="status" value="Perlu Revisi"
                                    class="bg-orange-500 text-white px-3 py-1.5 rounded-lg text-xs font-semibold hover:bg-orange-600 transition">
                                    <i class="fa-solid fa-rotate-left mr-1"></i> Perlu Revisi
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Verifikasi Piket -->
        <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
            <div class="p-4 border-b flex items-center justify-between">
                <h3 class="font-bold text-slate-700"><i class="fa-solid fa-calendar-check mr-2 text-se-teal"></i>Verifikasi Jadwal Piket</h3>
                <span class="text-xs text-slate-400"><?= count($jadwalQueue) ?> menunggu</span>
            </div>

            <?php if (empty($jadwalQueue)): ?>
                <div class="p-8 text-center text-slate-500 text-sm">
                    <i class="fa-solid fa-circle-check text-3xl text-green-300 block mb-2"></i>
                    Tidak ada jadwal piket selesai yang menunggu verifikasi bulan ini.
                </div>
            <?php else: ?>
                <div class="divide-y divide-gray-100 max-h-[420px] overflow-y-auto">
                    <?php foreach ($jadwalQueue as $jadwal): ?>
                        <div class="p-4 flex items-center justify-between gap-2">
                            <div>
                                <p class="text-sm font-bold text-slate-700"><?= format_tanggal($jadwal['tanggal'], 'l, d F Y') ?></p>
                                <p class="text-xs text-slate-500">P1 <?= sanitize($jadwal['p1_nama'] ?? '-') ?><?= !empty($jadwal['p2_nama']) ? ' &middot; P2 ' . sanitize($jadwal['p2_nama']) : '' ?></p>
                            </div>
                            <form method="POST" action="">
                                <?= csrf_field() ?>
                                <input type="hidden" name="aksi" value="verifikasi_piket">
                                <input type="hidden" name="id" value="<?= (int) $jadwal['id'] ?>">
                                <input type="hidden" name="tahun" value="<?= $tahun ?>">
                                <input type="hidden" name="bulan" value="<?= $bulan ?>">
                                <input type="hidden" name="status" value="Terverifikasi">
                                <button type="submit" class="bg-se-teal text-white px-3 py-1.5 rounded-lg text-xs font-semibold hover:bg-teal-700 transition">
                                    <i class="fa-solid fa-check mr-1"></i> Verifikasi
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
