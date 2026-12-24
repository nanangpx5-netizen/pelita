<?php
/**
 * PELITA - Admin Dashboard
 * @version 2.0.0
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/BukuTamu.php';
require_once CLASSES_PATH . '/Kepuasan.php';
require_once CLASSES_PATH . '/Antrian.php';
require_once CLASSES_PATH . '/Admin.php';
require_once CLASSES_PATH . '/PiketPst.php';
require_once CLASSES_PATH . '/PermohonanLayanan.php';
require_once CLASSES_PATH . '/SuratPermintaanData.php';
require_once CLASSES_PATH . '/PotikManager.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';

// Require login
require_login();

// Get statistics
$bukuTamu = new BukuTamu();
$kepuasan = new Kepuasan();
$antrian = new Antrian();
$piket = new PiketPst();
$permohonan = new PermohonanLayanan();
$suratModel = new SuratPermintaanData();

$statsBT = $bukuTamu->getStats();
$statsKP = $kepuasan->getStats();
$statsAntrian = $antrian->getStats();
$keperluanStats = $bukuTamu->getKeperluanStats(null, date('Y'));
$monthlyTrend = $bukuTamu->getMonthlyTrend(date('Y'));

// Monitoring PST & SLA
$piketHariIni = $piket->getPiketHariIni();
$statsPermohonan = $permohonan->getStats();
$tiketAktif = $statsPermohonan['belum'] + $statsPermohonan['proses'] + $statsPermohonan['tertunda'];
$menungguVerifikasi = $permohonan->countMenungguVerifikasi() + $piket->countMenungguVerifikasi();

$prioritasSla = [];
foreach ($permohonan->getPrioritasSla(500) as $item) {
    $prioritasSla[] = [
        'jenis' => 'Permohonan',
        'kode' => $item['kode_tiket'],
        'judul' => $item['nama_pemohon'],
        'batas' => $item['batas_sla'],
        'sla' => $item['sla'],
        'url' => base_url('admin/permohonan/?q=' . urlencode((string) $item['kode_tiket'])),
    ];
}
foreach ($suratModel->getPrioritasSla(500) as $item) {
    $prioritasSla[] = [
        'jenis' => 'Surat OPD',
        'kode' => $item['nomor_surat_masuk'],
        'judul' => $item['instansi_pengirim'],
        'batas' => $item['batas_sla'],
        'sla' => $item['sla'],
        'url' => base_url('admin/surat/?q=' . urlencode((string) $item['nomor_surat_masuk'])),
    ];
}
usort($prioritasSla, fn($a, $b) => strcmp((string) $a['batas'], (string) $b['batas']));
$jumlahMendekati = count(array_filter($prioritasSla, fn($x) => $x['sla']['state'] === 'mendekati'));
$jumlahLewat = count(array_filter($prioritasSla, fn($x) => $x['sla']['state'] === 'lewat'));
$prioritasTampil = array_slice($prioritasSla, 0, 8);

// Ringkasan POTIK (hanya bila memiliki akses modul potik)
$potikBanding = null;
if (has_module_access('potik')) {
    try {
        $potikBanding = (new PotikManager())->getPerbandinganLokus((int) date('Y'));
    } catch (Throwable $e) {
        $potikBanding = null;
    }
}

// Page title
$pageTitle = 'Dashboard';

include __DIR__ . '/includes/header.php';
?>

<!-- Welcome Banner -->
<div class="glass-card rounded-[2rem] p-8 mb-8 relative overflow-hidden group animate-slide-up">
    <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-se-orange to-se-coral"></div>
    <div class="absolute -right-10 -bottom-10 w-40 h-40 bg-se-orange/10 rounded-full group-hover:scale-110 transition-transform duration-500"></div>
    
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between relative z-10">
        <div>
            <h1 class="text-3xl font-bold text-slate-800 mb-2">Selamat Datang, <?= admin_name() ?>! 👋</h1>
            <p class="text-slate-500 text-lg">Pantau aktifitas pelayanan BPS Kabupaten Jember secara real-time.</p>
        </div>
        <div class="mt-4 md:mt-0 text-right">
            <p class="text-sm font-semibold text-bps-blue bg-blue-50 px-4 py-2 rounded-lg inline-block">
                <?= format_tanggal(date('Y-m-d'), 'l, d F Y') ?>
            </p>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8 animate-slide-up" style="animation-delay: 0.1s;">
    
    <!-- Kunjungan Hari Ini -->
    <div class="glass-card rounded-2xl p-6 border-l-4 border-se-orange">
        <div class="flex items-center justify-between mb-4">
            <span class="text-slate-500 text-sm font-semibold uppercase tracking-wider">Hari Ini</span>
            <div class="w-10 h-10 rounded-lg bg-orange-50 flex items-center justify-center text-se-orange">
                <i class="fa-solid fa-users text-lg"></i>
            </div>
        </div>
        <div class="flex items-baseline gap-2">
            <h3 class="text-3xl font-bold text-slate-800"><?= $statsBT['hari_ini'] ?></h3>
            <span class="text-xs text-slate-400">Tamu</span>
        </div>
    </div>

    <!-- Kunjungan Bulan Ini -->
    <div class="glass-card rounded-2xl p-6 border-l-4 border-se-coral">
        <div class="flex items-center justify-between mb-4">
            <span class="text-slate-500 text-sm font-semibold uppercase tracking-wider">Bulan Ini</span>
            <div class="w-10 h-10 rounded-lg bg-red-50 flex items-center justify-center text-se-coral">
                <i class="fa-regular fa-calendar-check text-lg"></i>
            </div>
        </div>
        <div class="flex items-baseline gap-2">
            <h3 class="text-3xl font-bold text-slate-800"><?= $statsBT['bulan_ini'] ?></h3>
            <span class="text-xs text-slate-400">Tamu</span>
        </div>
    </div>

    <!-- Total Kunjungan -->
    <div class="glass-card rounded-2xl p-6 border-l-4 border-bps-blue">
        <div class="flex items-center justify-between mb-4">
            <span class="text-slate-500 text-sm font-semibold uppercase tracking-wider">Total Data</span>
            <div class="w-10 h-10 rounded-lg bg-blue-50 flex items-center justify-center text-bps-blue">
                <i class="fa-solid fa-database text-lg"></i>
            </div>
        </div>
        <div class="flex items-baseline gap-2">
            <h3 class="text-3xl font-bold text-slate-800"><?= number_format($statsBT['total']) ?></h3>
            <span class="text-xs text-slate-400">Total Tamu</span>
        </div>
    </div>

    <!-- Total Survey -->
    <div class="glass-card rounded-2xl p-6 border-l-4 border-se-teal">
        <div class="flex items-center justify-between mb-4">
            <span class="text-slate-500 text-sm font-semibold uppercase tracking-wider">Total Survei</span>
            <div class="w-10 h-10 rounded-lg bg-teal-50 flex items-center justify-center text-se-teal">
                <i class="fa-solid fa-star text-lg"></i>
            </div>
        </div>
        <div class="flex items-baseline gap-2">
            <h3 class="text-3xl font-bold text-slate-800"><?= number_format($statsKP['total']) ?></h3>
            <span class="text-xs text-slate-400">Responden</span>
        </div>
    </div>

    <!-- Antrian Hari Ini -->
    <div class="glass-card rounded-2xl p-6 border-l-4 border-purple-500">
        <div class="flex items-center justify-between mb-4">
            <span class="text-slate-500 text-sm font-semibold uppercase tracking-wider">Antrian Hari Ini</span>
            <div class="w-10 h-10 rounded-lg bg-purple-50 flex items-center justify-center text-purple-600">
                <i class="fa-solid fa-ticket text-lg"></i>
            </div>
        </div>
        <div class="flex items-baseline gap-2">
            <h3 class="text-3xl font-bold text-slate-800"><?= $statsAntrian['menunggu'] ?></h3>
            <span class="text-xs text-slate-400">Menunggu</span>
        </div>
        <div class="flex gap-2 mt-2 text-xs">
            <span class="text-blue-600"><?= $statsAntrian['dipanggil'] ?> dipanggil</span>
            <span class="text-green-600"><?= $statsAntrian['selesai'] ?> selesai</span>
        </div>
    </div>

</div>

<!-- Monitoring PST & SLA Hari Ini -->
<div class="mb-8 animate-slide-up" style="animation-delay: 0.15s;">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-bold text-slate-800"><i class="fa-solid fa-tower-broadcast text-bps-blue mr-2"></i>Monitoring PST &amp; SLA Hari Ini</h2>
        <a href="<?= base_url('admin/mph/') ?>" class="text-sm font-semibold text-bps-blue hover:underline">Rekap MPH &amp; SLA &rarr;</a>
    </div>

    <div class="grid md:grid-cols-2 lg:grid-cols-6 gap-4">
        <!-- Petugas Piket Hari Ini -->
        <div class="lg:col-span-2 glass-card rounded-2xl p-6 border-l-4 border-bps-blue">
            <div class="flex items-center justify-between mb-3">
                <span class="text-slate-500 text-xs font-semibold uppercase tracking-wider">Petugas Piket Hari Ini</span>
                <i class="fa-solid fa-users text-bps-blue"></i>
            </div>
            <p class="text-xs text-slate-400 mb-2"><?= format_tanggal($piketHariIni['tanggal'], 'l, d F Y') ?></p>
            <?php if ($piketHariIni['p1']): ?>
                <p class="text-sm font-bold text-slate-800"><span class="text-se-orange">P1</span> <?= sanitize($piketHariIni['p1']['nama']) ?></p>
                <?php if ($piketHariIni['p2']): ?>
                    <p class="text-sm font-semibold text-slate-600 mt-1"><span class="text-se-teal">P2</span> <?= sanitize($piketHariIni['p2']['nama']) ?></p>
                <?php endif; ?>
            <?php else: ?>
                <p class="text-sm text-slate-500"><?= sanitize($piketHariIni['pesan']) ?></p>
            <?php endif; ?>
        </div>

        <!-- Tiket Aktif -->
        <div class="glass-card rounded-2xl p-6 border-l-4 border-purple-500">
            <p class="text-slate-500 text-xs font-semibold uppercase tracking-wider mb-3">Tiket Aktif</p>
            <p class="text-3xl font-bold text-purple-600"><?= $tiketAktif ?></p>
            <p class="text-xs text-slate-400 mt-1">Belum / Proses / Tertunda</p>
        </div>

        <!-- Mendekati SLA -->
        <div class="glass-card rounded-2xl p-6 border-l-4 border-yellow-500">
            <p class="text-slate-500 text-xs font-semibold uppercase tracking-wider mb-3">Mendekati SLA</p>
            <p class="text-3xl font-bold text-yellow-600"><?= $jumlahMendekati ?></p>
            <p class="text-xs text-slate-400 mt-1">&le; 1 hari dari batas</p>
        </div>

        <!-- Lewat SLA -->
        <div class="glass-card rounded-2xl p-6 border-l-4 border-red-500">
            <p class="text-slate-500 text-xs font-semibold uppercase tracking-wider mb-3">Lewat SLA</p>
            <p class="text-3xl font-bold text-red-600"><?= $jumlahLewat ?></p>
            <p class="text-xs text-slate-400 mt-1">Perlu tindak lanjut</p>
        </div>

        <!-- Menunggu Verifikasi -->
        <div class="glass-card rounded-2xl p-6 border-l-4 border-se-teal">
            <p class="text-slate-500 text-xs font-semibold uppercase tracking-wider mb-3">Menunggu Verifikasi</p>
            <p class="text-3xl font-bold text-se-teal"><?= $menungguVerifikasi ?></p>
            <p class="text-xs text-slate-400 mt-1">Tiket &amp; jadwal piket</p>
        </div>
    </div>

    <!-- Tabel prioritas -->
    <div class="glass-card rounded-2xl overflow-hidden mt-4">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-700"><i class="fa-solid fa-triangle-exclamation text-se-orange mr-2"></i>Prioritas Tindak Lanjut SLA</h3>
            <span class="text-xs text-slate-400">maks. 8 item &middot; permohonan &amp; surat OPD</span>
        </div>

        <?php if (empty($prioritasTampil)): ?>
            <div class="p-8 text-center text-slate-500">
                <i class="fa-solid fa-circle-check text-3xl text-green-300 block mb-2"></i>
                Tidak ada tiket atau surat yang mendekati / melewati SLA.
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jenis</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kode / Nomor</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pemohon / Instansi</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Batas SLA</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status SLA</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tindak</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($prioritasTampil as $item): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-xs font-semibold text-slate-600"><?= sanitize($item['jenis']) ?></td>
                                <td class="px-4 py-3 text-sm font-bold text-bps-blue"><?= sanitize((string) $item['kode']) ?></td>
                                <td class="px-4 py-3 text-sm text-slate-700"><?= sanitize((string) $item['judul']) ?></td>
                                <td class="px-4 py-3 text-xs text-slate-500"><?= $item['batas'] ? format_tanggal((string) $item['batas'], 'd/m/Y H:i') : '-' ?></td>
                                <td class="px-4 py-3">
                                    <span class="<?= $item['sla']['class'] ?> px-2 py-1 rounded-full text-xs font-semibold"><?= sanitize($item['sla']['label']) ?></span>
                                </td>
                                <td class="px-4 py-3">
                                    <a href="<?= $item['url'] ?>" class="text-xs font-semibold text-bps-blue hover:underline">Buka <i class="fa-solid fa-arrow-right text-[10px]"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($potikBanding !== null): ?>
<!-- Ringkasan POTIK: UMJ vs ITSM -->
<div class="mb-8 animate-slide-up" style="animation-delay: 0.18s;">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-bold text-slate-800"><i class="fa-solid fa-building-columns text-bps-blue mr-2"></i>Pojok Statistik — UMJ vs ITSM (<?= (int) date('Y') ?>)</h2>
        <span class="flex gap-3 text-sm font-semibold">
            <a href="<?= base_url('potik/dashboard/') ?>" class="text-bps-blue hover:underline">Workspace POTIK &rarr;</a>
            <a href="<?= base_url('admin/potik/') ?>" class="text-bps-blue hover:underline">Admin POTIK &rarr;</a>
        </span>
    </div>
    <div class="grid md:grid-cols-2 gap-4 mb-4">
        <?php foreach (['UMJ', 'ITSM'] as $kodePotik): $dPotik = $potikBanding['lokus'][$kodePotik]; ?>
            <div class="glass-card rounded-2xl p-5 border-l-4 <?= $dPotik['zona'] === 'Hijau' ? 'border-green-500' : ($dPotik['zona'] === 'Kuning' ? 'border-yellow-500' : 'border-red-500') ?>">
                <div class="flex items-start justify-between">
                    <div><p class="text-xs font-bold uppercase text-slate-400"><?= htmlspecialchars($kodePotik, ENT_QUOTES, 'UTF-8') ?></p><h3 class="font-bold text-slate-800"><?= htmlspecialchars($dPotik['nama_lokus'], ENT_QUOTES, 'UTF-8') ?></h3></div>
                    <div class="text-right"><p class="text-2xl font-black"><?= htmlspecialchars(number_format((float) $dPotik['skor_total'], 2, ',', '.'), ENT_QUOTES, 'UTF-8') ?></p><p class="text-xs text-slate-400">IPotik · Zona <?= htmlspecialchars($dPotik['zona'], ENT_QUOTES, 'UTF-8') ?></p></div>
                </div>
                <div class="grid grid-cols-4 gap-2 mt-3 text-center text-xs">
                    <div class="bg-slate-50 rounded-lg p-2">Kunjungan<br><b><?= (int) $dPotik['kunjungan']['terverifikasi'] ?></b></div>
                    <div class="bg-slate-50 rounded-lg p-2">Kegiatan<br><b><?= (int) $dPotik['kegiatan']['total'] ?></b></div>
                    <div class="bg-slate-50 rounded-lg p-2">PSV<br><b><?= htmlspecialchars(number_format((float) $dPotik['kegiatan']['persen_psv'], 1, ',', '.'), ENT_QUOTES, 'UTF-8') ?>%</b></div>
                    <div class="bg-slate-50 rounded-lg p-2">QC<br><b><?= htmlspecialchars(number_format((float) $dPotik['kegiatan']['persen_qc'], 1, ',', '.'), ENT_QUOTES, 'UTF-8') ?>%</b></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="glass-card rounded-2xl p-5">
        <h3 class="text-sm font-bold text-slate-700 mb-3">Skor 5 Dimensi IPotik</h3>
        <div class="grid md:grid-cols-5 gap-4">
            <?php foreach (PotikManager::DIMENSI as $dimensiPotik): ?>
                <div class="text-xs">
                    <p class="font-semibold text-slate-600 mb-1.5 h-8"><?= htmlspecialchars($dimensiPotik, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php foreach (['UMJ' => 'bg-bps-blue', 'ITSM' => 'bg-se-orange'] as $kodePotik => $warna): $skorDimensi = (float) ($potikBanding['dimensi'][$dimensiPotik][$kodePotik]['skor'] ?? 0); ?>
                        <div class="flex items-center gap-1.5 mb-1"><span class="w-9 font-bold text-slate-400"><?= $kodePotik ?></span><div class="flex-1 bg-slate-100 rounded-full h-2 overflow-hidden"><div class="h-2 <?= $warna ?> rounded-full" style="width:<?= min(100, $skorDimensi / 4 * 100) ?>%"></div></div><span class="font-semibold"><?= htmlspecialchars(number_format($skorDimensi, 2, ',', '.'), ENT_QUOTES, 'UTF-8') ?></span></div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Content Grid -->
<div class="grid lg:grid-cols-2 gap-8 mb-8 animate-slide-up" style="animation-delay: 0.2s;">
    
    <!-- Kepuasan Pelanggan -->
    <div class="glass-card rounded-3xl p-8">
        <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 rounded-full bg-se-teal/10 flex items-center justify-center text-se-teal">
                <i class="fa-solid fa-chart-simple"></i>
            </div>
            <h3 class="text-lg font-bold text-slate-800">Statistik Kepuasan</h3>
        </div>
        
        <?php if ($statsKP['total'] > 0): ?>
        <div class="space-y-6">
            <!-- Sangat Puas -->
            <div>
                <div class="flex justify-between text-sm font-medium mb-2">
                    <span class="text-green-600 flex items-center gap-2"><i class="fa-regular fa-face-laugh-beam"></i> Sangat Puas</span>
                    <span class="text-slate-700"><?= $statsKP['persen_sangat_puas'] ?>%</span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-3 overflow-hidden">
                    <div class="bg-gradient-to-r from-green-400 to-green-600 h-3 rounded-full shadow-md" style="width: <?= $statsKP['persen_sangat_puas'] ?>%"></div>
                </div>
            </div>
            
            <!-- Puas -->
            <div>
                <div class="flex justify-between text-sm font-medium mb-2">
                    <span class="text-blue-500 flex items-center gap-2"><i class="fa-regular fa-face-smile"></i> Puas</span>
                    <span class="text-slate-700"><?= $statsKP['persen_puas'] ?>%</span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-3 overflow-hidden">
                    <div class="bg-gradient-to-r from-blue-400 to-blue-600 h-3 rounded-full shadow-md" style="width: <?= $statsKP['persen_puas'] ?>%"></div>
                </div>
            </div>
            
            <!-- Kurang Puas -->
            <div>
                <div class="flex justify-between text-sm font-medium mb-2">
                    <span class="text-red-500 flex items-center gap-2"><i class="fa-regular fa-face-frown"></i> Kurang Puas</span>
                    <span class="text-slate-700"><?= $statsKP['persen_kurang_puas'] ?>%</span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-3 overflow-hidden">
                    <div class="bg-gradient-to-r from-red-400 to-red-600 h-3 rounded-full shadow-md" style="width: <?= $statsKP['persen_kurang_puas'] ?>%"></div>
                </div>
            </div>
        </div>
        
        <div class="mt-8 p-4 bg-slate-50 rounded-2xl border border-slate-100 flex items-center justify-between">
            <span class="text-slate-500 font-medium">Indeks Kepuasan</span>
            <?php 
            $indeks = $statsKP['total'] > 0 
                ? round((($statsKP['Sangat Puas'] * 3 + $statsKP['Puas'] * 2 + $statsKP['Kurang Puas'] * 1) / $statsKP['total']) / 3 * 100, 1)
                : 0;
            $indeksColor = $indeks >= 80 ? 'text-green-600' : ($indeks >= 60 ? 'text-blue-600' : 'text-red-600');
            ?>
            <span class="text-3xl font-black <?= $indeksColor ?>"><?= $indeks ?>%</span>
        </div>
        <?php else: ?>
        <div class="text-center py-12">
            <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fa-solid fa-inbox text-slate-300 text-3xl"></i>
            </div>
            <p class="text-slate-500">Belum ada data survei.</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Top Keperluan -->
    <div class="glass-card rounded-3xl p-8">
        <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 rounded-full bg-se-orange/10 flex items-center justify-center text-se-orange">
                <i class="fa-solid fa-list-check"></i>
            </div>
            <h3 class="text-lg font-bold text-slate-800">Top Layanan</h3>
        </div>
        
        <?php if (!empty($keperluanStats)): ?>
        <div class="space-y-4">
            <?php 
            $maxJumlah = max(array_column($keperluanStats, 'jumlah'));
            $colors = ['from-blue-400 to-blue-600', 'from-orange-400 to-orange-600', 'from-teal-400 to-teal-600', 'from-purple-400 to-purple-600'];
            $i = 0;
            foreach (array_slice($keperluanStats, 0, 5) as $kp): 
                $persen = $maxJumlah > 0 ? round(($kp['jumlah'] / $maxJumlah) * 100) : 0;
                $grad = $colors[$i % count($colors)];
            ?>
            <div>
                <div class="flex justify-between text-sm mb-1.5 align-middle">
                    <span class="text-slate-600 font-medium truncate w-3/4" title="<?= $kp['keperluan'] ?>"><?= $kp['keperluan'] ?></span>
                    <span class="font-bold text-slate-800"><?= $kp['jumlah'] ?></span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-2">
                    <div class="bg-gradient-to-r <?= $grad ?> h-2 rounded-full transition-all duration-1000" style="width: <?= $persen ?>%"></div>
                </div>
            </div>
            <?php $i++; endforeach; ?>
        </div>
        <?php else: ?>
        <div class="text-center py-12">
            <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fa-solid fa-magnifying-glass text-slate-300 text-3xl"></i>
            </div>
            <p class="text-slate-500">Belum ada data kunjungan.</p>
        </div>
        <?php endif; ?>
    </div>

</div>

<!-- Quick Actions -->
<div class="glass-card rounded-2xl p-6 animate-slide-up" style="animation-delay: 0.3s;">
    <h3 class="text-lg font-bold text-slate-800 mb-4">Aksi Cepat</h3>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <a href="<?= base_url('admin/buku-tamu/') ?>" class="group p-4 bg-white border border-slate-100 rounded-2xl hover:border-bps-blue hover:shadow-lg transition-all text-center">
            <div class="w-12 h-12 mx-auto bg-blue-50 rounded-xl flex items-center justify-center text-bps-blue mb-3 group-hover:scale-110 transition-transform">
                <i class="fa-solid fa-table-list text-xl"></i>
            </div>
            <span class="text-sm font-semibold text-slate-600 group-hover:text-bps-blue">Data Tamu</span>
        </a>
        
        <a href="<?= base_url('admin/kepuasan/') ?>" class="group p-4 bg-white border border-slate-100 rounded-2xl hover:border-se-teal hover:shadow-lg transition-all text-center">
            <div class="w-12 h-12 mx-auto bg-teal-50 rounded-xl flex items-center justify-center text-se-teal mb-3 group-hover:scale-110 transition-transform">
                <i class="fa-solid fa-star-half-stroke text-xl"></i>
            </div>
            <span class="text-sm font-semibold text-slate-600 group-hover:text-se-teal">Data Kepuasan</span>
        </a>

        <a href="<?= base_url('admin/antrian/') ?>" class="group p-4 bg-white border border-slate-100 rounded-2xl hover:border-purple-500 hover:shadow-lg transition-all text-center">
            <div class="w-12 h-12 mx-auto bg-purple-50 rounded-xl flex items-center justify-center text-purple-600 mb-3 group-hover:scale-110 transition-transform">
                <i class="fa-solid fa-ticket text-xl"></i>
            </div>
            <span class="text-sm font-semibold text-slate-600 group-hover:text-purple-600">Antrian</span>
        </a>

        <a href="<?= base_url('admin/buku-tamu/export-excel.php') ?>" class="group p-4 bg-white border border-slate-100 rounded-2xl hover:border-green-500 hover:shadow-lg transition-all text-center">
            <div class="w-12 h-12 mx-auto bg-green-50 rounded-xl flex items-center justify-center text-green-600 mb-3 group-hover:scale-110 transition-transform">
                <i class="fa-solid fa-file-excel text-xl"></i>
            </div>
            <span class="text-sm font-semibold text-slate-600 group-hover:text-green-600">Export Excel</span>
        </a>

        <a href="<?= base_url('admin/buku-tamu/export-pdf.php') ?>" class="group p-4 bg-white border border-slate-100 rounded-2xl hover:border-red-500 hover:shadow-lg transition-all text-center">
            <div class="w-12 h-12 mx-auto bg-red-50 rounded-xl flex items-center justify-center text-red-600 mb-3 group-hover:scale-110 transition-transform">
                <i class="fa-solid fa-file-pdf text-xl"></i>
            </div>
            <span class="text-sm font-semibold text-slate-600 group-hover:text-red-600">Export PDF</span>
        </a>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
