<?php
/**
 * Workspace POTIK — Header (terisolasi dari modul PST/Humas/PPID/PEKPPP)
 * Diasumsikan pemanggil sudah memuat config, Database, functions, auth, csrf.
 */
$potikRoleLabel = [
    'admin_potik' => 'Admin POTIK',
    'anggota_potik' => 'Anggota POTIK',
    'dosen_mitra' => 'Dosen Mitra',
    'agen_statistik' => 'Agen Statistik',
    'magang_potik' => 'Magang POTIK',
    'viewer' => 'Viewer (Read-Only)',
];
$potikRole = function_exists('module_role') ? module_role('potik') : null;
$potikRoleText = $potikRoleLabel[$potikRole] ?? ($potikRole ?? '—');
$potikLokus = function_exists('user_potik_lokus') ? user_potik_lokus() : null;
$potikIsSuper = function_exists('is_super_admin') ? is_super_admin() : false;
$potikCanUsers = $potikIsSuper || (function_exists('can_potik') && can_potik('manage_users'));
$potikNav = [
    ['#ringkasan', 'fa-chart-pie', 'Ringkasan & Grafik'],
    ['#checklist', 'fa-list-check', 'Checklist 33 Butir'],
    ['#kegiatan', 'fa-clipboard-list', 'Log Kegiatan & PSV/QC'],
    ['#kunjungan', 'fa-book-open', 'Buku Tamu Mahasiswa'],
    ['#mou', 'fa-file-contract', 'Status MoU'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Workspace POTIK', ENT_QUOTES, 'UTF-8') ?> - PELITA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: {
            fontFamily: { sans: ['Poppins', 'sans-serif'] },
            colors: { 'bps-blue': '#003D7A', 'bps-dark': '#002855', 'se-orange': '#F47920', 'se-teal': '#00A19B', 'se-coral': '#E85D4C' },
        } } };
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>body{font-family:'Poppins',sans-serif}.glass-sidebar{background:rgba(255,255,255,.9);backdrop-filter:blur(20px);border-right:1px solid rgba(0,0,0,.06)}</style>
</head>
<body class="bg-gray-50 min-h-screen text-slate-800">
<div class="flex h-screen overflow-hidden relative">
    <aside id="potikSidebar" class="w-72 glass-sidebar hidden lg:flex flex-col h-full absolute lg:relative z-30 bg-white/90">
        <div class="h-20 flex items-center px-6 border-b border-gray-100">
            <a href="<?= base_url('potik/dashboard/') ?>" class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-bps-blue flex items-center justify-center text-white shadow-md"><i class="fa-solid fa-building-columns"></i></div>
                <div>
                    <h1 class="text-lg font-bold text-bps-blue leading-tight">POTIK PELITA</h1>
                    <p class="text-[10px] text-slate-500 font-semibold uppercase tracking-widest">Workspace Pojok Statistik</p>
                </div>
            </a>
        </div>
        <nav class="flex-1 overflow-y-auto p-4 space-y-1">
            <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2 mt-2">Workspace POTIK</p>
            <?php foreach ($potikNav as [$href, $icon, $label]): ?>
                <a href="<?= base_url('potik/dashboard/') ?><?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                    <i class="fa-solid <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?> w-5"></i> <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
            <?php if ($potikCanUsers): ?>
                <a href="<?= base_url('admin/users/') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                    <i class="fa-solid fa-users-gear w-5"></i> Manajemen User POTIK
                </a>
            <?php endif; ?>
            <div class="my-4 border-t border-gray-100"></div>
            <a href="<?= base_url('potik/') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-globe w-5"></i> Portal Publik POTIK
            </a>
            <a href="<?= base_url() ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-table-columns w-5"></i> Beranda PELITA
            </a>
            <a href="<?= base_url('potik/logout.php') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-red-500 hover:bg-red-50 transition-all">
                <i class="fa-solid fa-right-from-bracket w-5"></i> Keluar
            </a>
        </nav>
        <div class="p-4 border-t border-gray-100 text-center">
            <p class="text-xs font-semibold text-slate-600">BPS Kabupaten Jember</p>
            <p class="text-[11px] text-slate-400 mt-1">Terintegrasi dengan PELITA</p>
        </div>
    </aside>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="bg-white/80 backdrop-blur border-b border-gray-100 h-20 flex items-center justify-between px-6 lg:px-8 z-20 shrink-0">
            <div class="flex items-center gap-4">
                <button onclick="document.getElementById('potikSidebar').classList.toggle('hidden')" class="lg:hidden w-10 h-10 rounded-xl bg-white flex items-center justify-center text-slate-600 shadow-sm border"><i class="fa-solid fa-bars"></i></button>
                <h2 class="text-xl font-bold text-slate-800 tracking-tight"><?= htmlspecialchars($pageTitle ?? 'Workspace POTIK', ENT_QUOTES, 'UTF-8') ?></h2>
            </div>
            <div class="flex items-center gap-4">
                <div class="hidden sm:flex flex-col items-end mr-2">
                    <span class="text-sm font-bold text-slate-700"><?= htmlspecialchars(admin_name(), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="text-xs text-slate-500"><?= htmlspecialchars($potikRoleText, ENT_QUOTES, 'UTF-8') ?><?= $potikLokus ? ' &middot; ' . htmlspecialchars($potikLokus, ENT_QUOTES, 'UTF-8') : '' ?><?= $potikIsSuper ? ' &middot; Super Admin' : '' ?></span>
                </div>
                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-bps-blue to-bps-dark text-white flex items-center justify-center font-bold shadow-md border-2 border-white"><?= htmlspecialchars(strtoupper(substr(admin_name(), 0, 1)), ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        </header>
        <div class="flex-1 overflow-y-auto p-6 lg:p-8">
            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div class="bg-green-50 border border-green-200 rounded-xl p-4 mb-6 flex items-center gap-3 text-green-700"><i class="fa-solid fa-circle-check"></i><span class="text-sm font-medium"><?= htmlspecialchars((string) $_SESSION['flash_success'], ENT_QUOTES, 'UTF-8') ?></span></div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>
            <?php if (!empty($_SESSION['flash_error'])): ?>
                <div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-6 flex items-center gap-3 text-red-700"><i class="fa-solid fa-circle-exclamation"></i><span class="text-sm font-medium"><?= htmlspecialchars((string) $_SESSION['flash_error'], ENT_QUOTES, 'UTF-8') ?></span></div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>
