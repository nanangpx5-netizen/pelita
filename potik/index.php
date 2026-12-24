<?php
/**
 * PELITA - Portal Publik Pojok Statistik (POTIK)
 * Frontend publik terpisah; wajib melewati gateway Beranda PELITA (public/index.php).
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/PotikManager.php';
require_once CLASSES_PATH . '/UserManager.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek gateway wajib (berlaku 6 jam sejak terakhir membuka Beranda PELITA).
$gatewayPassedAt = $_SESSION['pelita_gateway_passed'] ?? null;
if (!is_int($gatewayPassedAt) || (time() - $gatewayPassedAt) > 6 * 3600) {
    header('Location: ../public/index.php?msg=potik_gateway');
    exit;
}

$potik = new PotikManager();
$userManager = new UserManager();
$messageError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $messageError = 'Sesi telah berakhir. Silakan muat ulang halaman lalu kirim kembali.';
    } else {
        try {
            $lokus = (string) ($_POST['lokus_kode'] ?? '');
            $agenId = (int) ($_POST['agen_user_id'] ?? 0);

            if ($agenId > 0) {
                $agenValid = false;
                foreach (['UMJ', 'ITSM'] as $lk) {
                    foreach ($userManager->getPotikPublicRoster($lk) as $person) {
                        if ($person['role'] === 'agen_statistik' && (int) $person['id'] === $agenId && $person['lokus_kode'] === $lokus) {
                            $agenValid = true;
                        }
                    }
                }
                if (!$agenValid) {
                    throw new InvalidArgumentException('Agen yang dipilih tidak terdaftar pada lokus tersebut.');
                }
            }

            $potik->createKunjungan([
                'lokus_kode' => $lokus,
                'tanggal_kunjungan' => date('Y-m-d'),
                'nama_pengunjung' => $_POST['nama_pengunjung'] ?? '',
                'status_pengunjung' => $_POST['status_pengunjung'] ?? '',
                'prodi_instansi' => $_POST['prodi_instansi'] ?? null,
                'no_hp' => $_POST['no_hp'] ?? null,
                'jenis_layanan' => $_POST['jenis_layanan'] ?? '',
                'topik' => $_POST['topik'] ?? '',
                'agen_user_id' => $agenId > 0 ? $agenId : null,
            ]);

            flash('success', 'Terima kasih! Kunjungan/konsultasi Anda tercatat dan menunggu verifikasi petugas POTIK.');
            redirect('potik/?sent=1#form-kunjungan');
        } catch (Throwable $e) {
            $messageError = $e->getMessage();
        }
    }
}

$lokuses = $potik->getLokusList();
$rosterByLokus = [];
$agenByLokus = [];
$statsByLokus = [];
try {
    $banding = $potik->getPerbandinganLokus((int) date('Y'));
} catch (Throwable $e) {
    $banding = ['lokus' => []];
}
foreach (PotikManager::LOKUS as $kode) {
    try {
        $rosterByLokus[$kode] = $userManager->getPotikPublicRoster($kode);
    } catch (Throwable $e) {
        $rosterByLokus[$kode] = [];
    }
    $agenByLokus[$kode] = array_values(array_filter(
        $rosterByLokus[$kode],
        fn($p) => ($p['role'] ?? '') === 'agen_statistik'
    ));
    $statsByLokus[$kode] = $banding['lokus'][$kode] ?? null;
}
$e = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Pojok Statistik - PELITA BPS Jember</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={theme:{extend:{fontFamily:{sans:['Poppins','sans-serif']},colors:{'bps-blue':'#003D7A','bps-dark':'#002855','se-orange':'#F47920','se-teal':'#00A19B'}}}}</script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>body{font-family:'Poppins',sans-serif}.glass-card{background:rgba(255,255,255,.88);backdrop-filter:blur(14px);border:1px solid rgba(255,255,255,.6);box-shadow:0 12px 40px rgba(0,0,0,.08)}</style>
</head>
<body class="bg-gray-50 min-h-screen text-slate-800">
    <header class="bg-white/85 backdrop-blur sticky top-0 z-20 border-b border-gray-100">
        <div class="max-w-6xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-bps-blue flex items-center justify-center text-white shadow"><i class="fa-solid fa-building-columns"></i></div>
                <div>
                    <p class="font-extrabold text-bps-blue leading-tight">Portal Pojok Statistik</p>
                    <p class="text-[11px] text-slate-500">Terintegrasi dengan PELITA — BPS Kabupaten Jember</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="<?= base_url() ?>" class="px-4 py-2 rounded-xl bg-white border border-gray-200 text-sm font-semibold text-slate-600 hover:text-bps-blue"><i class="fa-solid fa-arrow-left mr-1"></i> Beranda PELITA</a>
                <a href="<?= base_url('potik/login.php') ?>" class="px-4 py-2 rounded-xl bg-bps-blue text-sm font-semibold text-white hover:bg-bps-dark shadow"><i class="fa-solid fa-right-to-bracket mr-1"></i> Login Workspace POTIK</a>
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 py-8 space-y-8">
        <?php if (($_GET['sent'] ?? '') === '1' || has_flash('success')): ?>
            <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl text-sm font-medium flex gap-2"><i class="fa-solid fa-circle-check mt-0.5"></i><span><?= $e(flash('success') ?: 'Kunjungan Anda tercatat dan menunggu verifikasi petugas POTIK.') ?></span></div>
        <?php endif; ?>
        <?php if ($messageError !== ''): ?>
            <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl text-sm font-medium flex gap-2"><i class="fa-solid fa-circle-exclamation mt-0.5"></i><span><?= $e($messageError) ?></span></div>
        <?php endif; ?>
        <?php if (has_flash('error')): ?>
            <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl text-sm font-medium flex gap-2"><i class="fa-solid fa-circle-exclamation mt-0.5"></i><span><?= $e(flash('error')) ?></span></div>
        <?php endif; ?>

        <section class="text-center py-4">
            <h1 class="text-3xl md:text-4xl font-extrabold text-slate-800">Pojok Statistik <span class="text-bps-blue">UM Jember</span> &amp; <span class="text-se-orange">ITS Mandala</span></h1>
            <p class="text-slate-500 mt-3 max-w-2xl mx-auto">Layanan konsultasi data dan statistik di kampus mitra, didampingi Dosen Pembina dan Agen Statistik. Catat kunjungan Anda melalui formulir di bawah.</p>
        </section>

        <section class="grid md:grid-cols-2 gap-6">
            <?php foreach ($lokuses as $lokus): ?>
                <?php $kode = (string) $lokus['kode_lokus']; $stats = $statsByLokus[$kode] ?? null; ?>
                <article class="glass-card rounded-3xl p-6 border-t-4 <?= $kode === 'UMJ' ? 'border-bps-blue' : 'border-se-orange' ?>">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-widest text-slate-400"><?= $e($kode) ?></p>
                            <h2 class="text-xl font-bold text-slate-800"><?= $e($lokus['nama_lokus'] ?? PotikManager::LOKUS_NAMA[$kode] ?? $kode) ?></h2>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold <?= ($lokus['status_mou'] ?? '') === 'Aktif' ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-700' ?>">MoU/PKS: <?= $e($lokus['status_mou'] ?? '-') ?></span>
                    </div>
                    <dl class="grid grid-cols-2 gap-3 mt-4 text-sm">
                        <div class="bg-slate-50 rounded-xl p-3"><dt class="text-xs text-slate-400">Nomor MoU/PKS</dt><dd class="font-semibold text-slate-700"><?= $e($lokus['nomor_mou'] ?? '-') ?></dd></div>
                        <div class="bg-slate-50 rounded-xl p-3"><dt class="text-xs text-slate-400">Berlaku Sampai</dt><dd class="font-semibold text-slate-700"><?= !empty($lokus['berlaku_sampai']) ? $e(format_tanggal((string) $lokus['berlaku_sampai'], 'd/m/Y')) : '-' ?></dd></div>
                        <div class="bg-slate-50 rounded-xl p-3"><dt class="text-xs text-slate-400">PIC Lokus</dt><dd class="font-semibold text-slate-700"><?= $e($lokus['pic_nama'] ?? '-') ?></dd></div>
                        <div class="bg-slate-50 rounded-xl p-3"><dt class="text-xs text-slate-400">Jadwal Layanan</dt><dd class="font-semibold text-slate-700">Senin–Jumat (mengikuti kalender kampus)</dd></div>
                    </dl>
                    <?php if (!empty($lokus['catatan'])): ?><p class="text-xs text-slate-500 mt-3"><?= $e($lokus['catatan']) ?></p><?php endif; ?>

                    <div class="grid grid-cols-3 gap-3 mt-4 text-center">
                        <div class="rounded-xl bg-bps-blue/5 p-3"><p class="text-xl font-extrabold text-bps-blue"><?= (int) ($stats['kegiatan']['total'] ?? 0) ?></p><p class="text-[11px] text-slate-500">Kegiatan <?= $e(date('Y')) ?></p></div>
                        <div class="rounded-xl bg-se-teal/10 p-3"><p class="text-xl font-extrabold text-se-teal"><?= (int) ($stats['kunjungan']['terverifikasi'] ?? 0) ?></p><p class="text-[11px] text-slate-500">Kunjungan Terverifikasi</p></div>
                        <div class="rounded-xl bg-se-orange/10 p-3"><p class="text-xl font-extrabold text-se-orange"><?= (int) ($stats['kunjungan']['total'] ?? 0) ?></p><p class="text-[11px] text-slate-500">Total Kunjungan</p></div>
                    </div>

                    <?php foreach (['dosen_mitra' => 'Dosen Pembina', 'agen_statistik' => 'Agen Statistik'] as $role => $label): ?>
                        <?php $people = array_values(array_filter($rosterByLokus[$kode] ?? [], fn($p) => ($p['role'] ?? '') === $role)); ?>
                        <h3 class="text-sm font-bold text-slate-700 mt-5 mb-2"><i class="fa-solid fa-user-group text-bps-blue mr-1"></i> <?= $e($label) ?></h3>
                        <?php if ($people): ?>
                            <ul class="space-y-2">
                                <?php foreach ($people as $person): ?>
                                    <li class="flex items-center gap-3 bg-white/70 border border-gray-100 rounded-xl px-3 py-2">
                                        <span class="w-8 h-8 rounded-full bg-bps-blue/10 text-bps-blue flex items-center justify-center text-xs font-bold"><?= $e(strtoupper(substr((string) $person['nama'], 0, 1))) ?></span>
                                        <span class="min-w-0"><span class="block text-sm font-semibold text-slate-700 truncate"><?= $e($person['nama']) ?></span><span class="block text-xs text-slate-400 truncate"><?= $e($person['instansi'] ?? PotikManager::LOKUS_NAMA[$kode] ?? '') ?></span></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="text-xs text-slate-400">Belum ada data <?= $e(strtolower($label)) ?> aktif pada lokus ini.</p>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </article>
            <?php endforeach; ?>
        </section>

        <section id="form-kunjungan" class="glass-card rounded-3xl p-6 md:p-8 border-t-4 border-se-teal">
            <h2 class="text-xl font-bold text-slate-800"><i class="fa-solid fa-book-open text-se-teal mr-2"></i>Buku Tamu / Konsultasi Mahasiswa POTIK</h2>
            <p class="text-sm text-slate-500 mt-1 mb-6">Isi formulir berikut; petugas akan memverifikasi kunjungan Anda.</p>
            <form method="POST" action="" class="grid md:grid-cols-3 gap-4">
                <?= csrf_field() ?>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Lokus <span class="text-red-500">*</span></label>
                    <select id="lokusKunjungan" name="lokus_kode" required class="w-full border border-gray-300 rounded-xl px-3 py-2.5 bg-white">
                        <?php foreach (PotikManager::LOKUS as $lk): ?>
                            <option value="<?= $e($lk) ?>"><?= $e(PotikManager::LOKUS_NAMA[$lk]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Nama Pengunjung <span class="text-red-500">*</span></label>
                    <input type="text" name="nama_pengunjung" required value="<?= $e($_POST['nama_pengunjung'] ?? '') ?>" class="w-full border border-gray-300 rounded-xl px-3 py-2.5" placeholder="Nama lengkap">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Status <span class="text-red-500">*</span></label>
                    <select name="status_pengunjung" required class="w-full border border-gray-300 rounded-xl px-3 py-2.5 bg-white">
                        <?php foreach (PotikManager::STATUS_PENGUNJUNG as $sp): ?>
                            <option value="<?= $e($sp) ?>" <?= (($_POST['status_pengunjung'] ?? '') === $sp) ? 'selected' : '' ?>><?= $e($sp) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Prodi / Instansi</label>
                    <input type="text" name="prodi_instansi" value="<?= $e($_POST['prodi_instansi'] ?? '') ?>" class="w-full border border-gray-300 rounded-xl px-3 py-2.5" placeholder="mis. Teknik Informatika">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">No. HP (opsional)</label>
                    <input type="tel" name="no_hp" value="<?= $e($_POST['no_hp'] ?? '') ?>" class="w-full border border-gray-300 rounded-xl px-3 py-2.5" placeholder="08xxxxxxxxxx">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Jenis Layanan <span class="text-red-500">*</span></label>
                    <select name="jenis_layanan" required class="w-full border border-gray-300 rounded-xl px-3 py-2.5 bg-white">
                        <?php foreach (PotikManager::JENIS_LAYANAN_KUNJUNGAN as $jl): ?>
                            <option value="<?= $e($jl) ?>" <?= (($_POST['jenis_layanan'] ?? '') === $jl) ? 'selected' : '' ?>><?= $e($jl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Topik / Keperluan <span class="text-red-500">*</span></label>
                    <input type="text" name="topik" required value="<?= $e($_POST['topik'] ?? '') ?>" class="w-full border border-gray-300 rounded-xl px-3 py-2.5" placeholder="mis. Konsultasi data UMKM untuk skripsi">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Agen yang Melayani (opsional)</label>
                    <select id="agenKunjungan" name="agen_user_id" class="w-full border border-gray-300 rounded-xl px-3 py-2.5 bg-white">
                        <option value="">Belum ditentukan / Dilayani di tempat</option>
                    </select>
                </div>
                <div class="md:col-span-3 flex items-end">
                    <button type="submit" class="bg-se-teal text-white px-6 py-3 rounded-xl font-bold hover:bg-teal-700 transition shadow w-full md:w-auto"><i class="fa-solid fa-paper-plane mr-2"></i>Kirim Kunjungan</button>
                </div>
            </form>
        </section>
    </main>
    <footer class="text-center text-xs text-slate-400 py-8">&copy; <?= (int) date('Y') ?> BPS Kabupaten Jember — Terintegrasi dengan PELITA</footer>

    <script>
        const agenByLokus = <?= json_encode($agenByLokus, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
        const lokusSelect = document.getElementById('lokusKunjungan');
        const agenSelect = document.getElementById('agenKunjungan');
        function isiAgen() {
            const list = agenByLokus[lokusSelect.value] || [];
            agenSelect.innerHTML = '<option value="">Belum ditentukan / Dilayani di tempat</option>';
            list.forEach(function (a) {
                const opt = document.createElement('option');
                opt.value = a.id;
                opt.textContent = a.nama;
                agenSelect.appendChild(opt);
            });
        }
        lokusSelect.addEventListener('change', isiAgen);
        isiAgen();
    </script>
</body>
</html>
