<?php
/**
 * PELITA - Login Workspace POTIK (dual-portal: terpisah dari /admin/)
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/Admin.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/csrf.php';

if (is_logged_in()) {
    redirect('potik/dashboard/');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $error = 'Sesi tidak valid. Silakan refresh halaman.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = 'Username dan password wajib diisi.';
        } else {
            $result = login($username, $password);
            if (!$result['success']) {
                $error = $result['message'];
            } elseif (!has_module_access('potik')) {
                logout();
                $error = 'Akun ini tidak memiliki akses ke Workspace POTIK.';
            } else {
                redirect('potik/dashboard/');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Workspace POTIK - PELITA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={theme:{extend:{fontFamily:{sans:['Poppins','sans-serif']},colors:{'bps-blue':'#003D7A','bps-dark':'#002855','se-orange':'#F47920'}}}}</script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>body{font-family:'Poppins',sans-serif}.glass-card{background:rgba(255,255,255,.88);backdrop-filter:blur(16px);border:1px solid rgba(255,255,255,.6);box-shadow:0 20px 60px rgba(0,0,0,.12)}</style>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4 relative overflow-hidden">
    <div class="fixed inset-0 pointer-events-none overflow-hidden">
        <div class="absolute w-[480px] h-[480px] bg-se-orange/25 -top-40 -left-20 rounded-full" style="filter:blur(90px)"></div>
        <div class="absolute w-[420px] h-[420px] bg-bps-blue/20 bottom-0 right-0 rounded-full" style="filter:blur(90px)"></div>
    </div>
    <div class="glass-card rounded-[2rem] p-8 md:p-10 w-full max-w-md relative">
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-bps-blue shadow-lg mb-4"><i class="fa-solid fa-building-columns text-2xl text-white"></i></div>
            <h1 class="text-2xl font-extrabold text-bps-blue">Workspace POTIK</h1>
            <p class="text-slate-500 text-sm mt-1">Pojok Statistik UM Jember &amp; ITS Mandala<br><span class="text-xs">Terintegrasi dengan PELITA — BPS Kabupaten Jember</span></p>
        </div>
        <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl mb-5 flex items-start gap-2 text-sm"><i class="fa-solid fa-circle-exclamation mt-0.5"></i><span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span></div>
        <?php endif; ?>
        <?php if (has_flash('error')): ?>
            <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl mb-5 flex items-start gap-2 text-sm"><i class="fa-solid fa-circle-exclamation mt-0.5"></i><span><?= htmlspecialchars((string) flash('error'), ENT_QUOTES, 'UTF-8') ?></span></div>
        <?php endif; ?>
        <form method="POST" action="" class="space-y-5">
            <?= csrf_field() ?>
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Username</label>
                <input type="text" name="username" required value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="w-full px-4 py-3.5 rounded-xl border border-gray-200 bg-white/60 focus:border-bps-blue focus:ring-4 focus:ring-bps-blue/10 outline-none font-medium text-slate-700" placeholder="Username POTIK">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Password</label>
                <input type="password" name="password" required class="w-full px-4 py-3.5 rounded-xl border border-gray-200 bg-white/60 focus:border-bps-blue focus:ring-4 focus:ring-bps-blue/10 outline-none font-medium text-slate-700" placeholder="Password">
            </div>
            <button type="submit" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-bps-blue to-bps-dark text-white font-bold shadow-lg hover:scale-[1.01] transition flex items-center justify-center gap-2">MASUK WORKSPACE <i class="fa-solid fa-arrow-right-to-bracket"></i></button>
        </form>
        <div class="text-center mt-6 space-x-4">
            <a href="<?= base_url('potik/') ?>" class="text-sm font-semibold text-slate-500 hover:text-bps-blue">Portal Publik POTIK</a>
            <a href="<?= base_url() ?>" class="text-sm font-semibold text-slate-500 hover:text-bps-blue">Beranda PELITA</a>
        </div>
    </div>
</body>
</html>
