<?php
/**
 * PELITA - Manajemen User & Per-Module RBAC
 * Akses: Super Admin (users=admin) penuh; Admin POTIK hanya untuk akun POTIK.
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/Admin.php';
require_once CLASSES_PATH . '/UserManager.php';
require_once CLASSES_PATH . '/PotikManager.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/csrf.php';

require_login();
$currentModule = 'users';

$isSuper = is_super_admin();
$canPotikUsers = can_potik('manage_users');
if (!$isSuper && !$canPotikUsers) {
    flash('error', 'Anda tidak memiliki akses ke Manajemen User.');
    redirect(is_potik_only_user() ? 'potik/dashboard/' : 'admin/');
}

$userManager = new UserManager();
$e = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

/** Batasi Admin POTIK (non-super) hanya pada akun khusus POTIK. */
$assertPotikScope = static function (array $roles) use ($isSuper): void {
    if ($isSuper) {
        return;
    }
    $mods = array_keys($roles);
    if ($mods !== ['potik']) {
        throw new InvalidArgumentException('Admin POTIK hanya dapat mengelola akun dengan peran POTIK saja.');
    }
};
$isPotikOnlyRoles = static function (array $roles): bool {
    $mods = array_keys($roles);
    return $mods === ['potik'];
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $_SESSION['flash_error'] = 'Sesi telah berakhir. Silakan coba lagi.';
        redirect('admin/users/');
    }

    $aksi = (string) ($_POST['aksi'] ?? '');
    $targetId = (int) ($_POST['id'] ?? 0);

    try {
        if ($aksi === 'simpan') {
            $rolesInput = [];
            $postedRoles = $_POST['roles'] ?? [];
            if (is_array($postedRoles)) {
                foreach (UserManager::INTERNAL_MODULES as $mod) {
                    if (!$isSuper) {
                        continue;
                    }
                    $r = trim((string) ($postedRoles[$mod] ?? ''));
                    if ($r !== '') {
                        $rolesInput[$mod] = $r;
                    }
                }
            }
            $potikRole = trim((string) ($_POST['potik_role'] ?? ''));
            $potikLokus = trim((string) ($_POST['potik_lokus'] ?? ''));
            if ($potikRole !== '') {
                $rolesInput['potik'] = [
                    'role' => $potikRole,
                    'lokus_kode' => $potikLokus !== '' ? $potikLokus : null,
                ];
            }
            if (!$isSuper) {
                $rolesInput = array_intersect_key($rolesInput, ['potik' => true]);
            }
            $assertPotikScope($rolesInput);

            $data = [
                'username' => $_POST['username'] ?? '',
                'nama' => $_POST['nama'] ?? '',
                'email' => $_POST['email'] ?? null,
                'tipe_akun' => $_POST['tipe_akun'] ?? null,
                'lokus_kode' => $potikLokus !== '' ? $potikLokus : null,
                'instansi' => $_POST['instansi'] ?? null,
            ];

            if ($targetId > 0) {
                $target = $userManager->getUser($targetId);
                if ($target === null) {
                    throw new InvalidArgumentException('Akun tidak ditemukan.');
                }
                if (!$isSuper && !$isPotikOnlyRoles($target['module_roles'] ?? [])) {
                    throw new InvalidArgumentException('Admin POTIK tidak dapat mengubah akun internal/super admin.');
                }
                if (!$isSuper && ($target['module_roles']['users']['role'] ?? null) === 'admin') {
                    throw new InvalidArgumentException('Admin POTIK tidak dapat mengubah Super Admin.');
                }
                $pw = (string) ($_POST['password'] ?? '');
                if ($pw !== '') {
                    $data['password'] = $pw;
                }
                if (isset($_POST['is_active'])) {
                    $data['is_active'] = (int) $_POST['is_active'];
                }
                $userManager->updateUser($targetId, $data, $rolesInput);
                $_SESSION['flash_success'] = 'Akun berhasil diperbarui.';
            } else {
                $data['password'] = (string) ($_POST['password'] ?? '');
                $idBaru = $userManager->createUser($data, $rolesInput);
                $_SESSION['flash_success'] = 'Akun berhasil dibuat (ID ' . $idBaru . ').';
            }
        } elseif ($aksi === 'toggle_aktif') {
            $target = $userManager->getUser($targetId);
            if ($target === null) {
                throw new InvalidArgumentException('Akun tidak ditemukan.');
            }
            if ($targetId === (int) admin_id()) {
                throw new InvalidArgumentException('Anda tidak dapat menonaktifkan akun sendiri.');
            }
            if (!$isSuper && !$isPotikOnlyRoles($target['module_roles'] ?? [])) {
                throw new InvalidArgumentException('Admin POTIK hanya dapat menonaktifkan akun POTIK.');
            }
            $aktifBaru = ((int) ($target['is_active'] ?? 1)) === 1 ? 0 : 1;
            $userManager->updateUser($targetId, ['is_active' => $aktifBaru]);
            $_SESSION['flash_success'] = $aktifBaru ? 'Akun diaktifkan kembali.' : 'Akun dinonaktifkan.';
        } elseif ($aksi === 'reset_password') {
            $target = $userManager->getUser($targetId);
            if ($target === null) {
                throw new InvalidArgumentException('Akun tidak ditemukan.');
            }
            if (!$isSuper && !$isPotikOnlyRoles($target['module_roles'] ?? [])) {
                throw new InvalidArgumentException('Admin POTIK hanya dapat mereset password akun POTIK.');
            }
            $pwBaru = (string) ($_POST['password_baru'] ?? '');
            if (strlen($pwBaru) < 5) {
                throw new InvalidArgumentException('Password baru minimal 5 karakter.');
            }
            $userManager->updateUser($targetId, ['password' => $pwBaru]);
            $_SESSION['flash_success'] = 'Password berhasil direset.';
        } elseif ($aksi === 'angkat_magang') {
            $target = $userManager->getUser($targetId);
            if ($target === null) {
                throw new InvalidArgumentException('Akun tidak ditemukan.');
            }
            if (!$isSuper && !$isPotikOnlyRoles($target['module_roles'] ?? [])) {
                throw new InvalidArgumentException('Admin POTIK hanya dapat mengangkat magang POTIK.');
            }
            if (!$userManager->promoteMagangToAgen($targetId)) {
                throw new InvalidArgumentException('Akun ini bukan Magang POTIK atau sudah Agen Statistik.');
            }
            $_SESSION['flash_success'] = 'Magang berhasil diangkat menjadi Agen Statistik.';
        } else {
            throw new InvalidArgumentException('Aksi tidak dikenal.');
        }
    } catch (Throwable $ex) {
        $_SESSION['flash_error'] = $ex->getMessage();
    }

    redirect('admin/users/');
}

$users = $userManager->getAllUsers();
if (!$isSuper) {
    $users = array_values(array_filter($users, fn($u) => $isPotikOnlyRoles($u['module_roles'] ?? [])));
}
$editUser = null;
if (isset($_GET['edit'])) {
    $candidate = $userManager->getUser((int) $_GET['edit']);
    if ($candidate !== null && ($isSuper || $isPotikOnlyRoles($candidate['module_roles'] ?? []))) {
        $editUser = $candidate;
    }
}
$editRoles = $editUser['module_roles'] ?? [];

$pageTitle = 'Manajemen User';
include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">
    <div>
        <h1 class="text-2xl font-bold text-slate-800"><i class="fa-solid fa-users-gear text-bps-blue mr-2"></i>Manajemen User</h1>
        <p class="text-slate-500">
            Kelola akun dan <b>Role per Modul</b> (PST, Humas, PPID, PEKPPP, POTIK, MPH, Sync, Users).
            <?php if (!$isSuper): ?>Sebagai Admin POTIK, Anda hanya mengelola akun khusus POTIK.<?php endif; ?>
        </p>
    </div>

    <div class="bg-white rounded-2xl shadow-sm p-6">
        <h2 class="font-bold text-slate-700 mb-4"><?= $editUser ? 'Ubah Akun: ' . $e($editUser['username']) : 'Buat Akun Baru' ?></h2>
        <form method="POST" class="grid md:grid-cols-3 gap-4">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id" value="<?= $editUser ? (int) $editUser['id'] : 0 ?>">
            <div><label class="block text-sm font-semibold text-slate-600 mb-1">Username *</label><input type="text" name="username" required value="<?= $e($editUser['username'] ?? '') ?>" class="w-full border border-gray-300 rounded-xl px-3 py-2"></div>
            <div><label class="block text-sm font-semibold text-slate-600 mb-1">Nama *</label><input type="text" name="nama" required value="<?= $e($editUser['nama'] ?? '') ?>" class="w-full border border-gray-300 rounded-xl px-3 py-2"></div>
            <div><label class="block text-sm font-semibold text-slate-600 mb-1">Password <?= $editUser ? '(kosongkan bila tetap)' : '*' ?></label><input type="password" name="password" <?= $editUser ? '' : 'required' ?> class="w-full border border-gray-300 rounded-xl px-3 py-2"></div>
            <div><label class="block text-sm font-semibold text-slate-600 mb-1">Email</label><input type="email" name="email" value="<?= $e($editUser['email'] ?? '') ?>" class="w-full border border-gray-300 rounded-xl px-3 py-2"></div>
            <div><label class="block text-sm font-semibold text-slate-600 mb-1">Tipe Akun</label>
                <select name="tipe_akun" class="w-full border border-gray-300 rounded-xl px-3 py-2 bg-white">
                    <?php foreach (UserManager::TIPE_AKUN as $tipe): ?><option value="<?= $e($tipe) ?>" <?= (($editUser['tipe_akun'] ?? 'internal_bps') === $tipe) ? 'selected' : '' ?>><?= $e($tipe) ?></option><?php endforeach; ?>
                </select></div>
            <div><label class="block text-sm font-semibold text-slate-600 mb-1">Instansi</label><input type="text" name="instansi" value="<?= $e($editUser['instansi'] ?? '') ?>" class="w-full border border-gray-300 rounded-xl px-3 py-2"></div>

            <?php if ($isSuper): ?>
                <div class="md:col-span-3"><p class="text-sm font-bold text-slate-700 mb-2">Role per Modul Internal <span class="font-normal text-slate-400">(kosong = tidak ada akses)</span></p>
                    <div class="grid md:grid-cols-4 gap-3">
                        <?php foreach (UserManager::INTERNAL_MODULES as $mod): ?>
                            <div><label class="block text-xs font-semibold text-slate-500 mb-1"><?= $e(strtoupper($mod)) ?></label>
                                <select name="roles[<?= $e($mod) ?>]" class="w-full border border-gray-300 rounded-xl px-2 py-2 bg-white text-sm">
                                    <option value="">— Tidak ada —</option>
                                    <?php foreach (UserManager::INTERNAL_ROLES as $role): ?><option value="<?= $e($role) ?>" <?= (($editRoles[$mod]['role'] ?? '') === $role) ? 'selected' : '' ?>><?= $e($role) ?></option><?php endforeach; ?>
                                </select></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div><label class="block text-sm font-semibold text-slate-600 mb-1">Role POTIK</label>
                <select name="potik_role" class="w-full border border-gray-300 rounded-xl px-3 py-2 bg-white">
                    <option value="">— Tidak ada —</option>
                    <?php foreach (UserManager::POTIK_ROLES as $role): ?><option value="<?= $e($role) ?>" <?= (($editRoles['potik']['role'] ?? '') === $role) ? 'selected' : '' ?>><?= $e($role) ?></option><?php endforeach; ?>
                </select></div>
            <div><label class="block text-sm font-semibold text-slate-600 mb-1">Lokus POTIK</label>
                <select name="potik_lokus" class="w-full border border-gray-300 rounded-xl px-3 py-2 bg-white">
                    <option value="">— Lintas lokus —</option>
                    <?php foreach (UserManager::LOKUS as $lk): ?><option value="<?= $e($lk) ?>" <?= (($editRoles['potik']['lokus_kode'] ?? ($editUser['lokus_kode'] ?? '')) === $lk) ? 'selected' : '' ?>><?= $e($lk) ?> (<?= $e(PotikManager::LOKUS_NAMA[$lk] ?? $lk) ?>)</option><?php endforeach; ?>
                </select>
                <p class="text-xs text-slate-400 mt-1">Wajib untuk Dosen Mitra, Agen Statistik, dan Magang POTIK.</p></div>
            <?php if ($editUser): ?>
                <div><label class="block text-sm font-semibold text-slate-600 mb-1">Status Akun</label>
                    <select name="is_active" class="w-full border border-gray-300 rounded-xl px-3 py-2 bg-white">
                        <option value="1" <?= ((int) ($editUser['is_active'] ?? 1)) === 1 ? 'selected' : '' ?>>Aktif</option>
                        <option value="0" <?= ((int) ($editUser['is_active'] ?? 1)) === 0 ? 'selected' : '' ?>>Nonaktif</option>
                    </select></div>
            <?php endif; ?>

            <div class="md:col-span-3 flex gap-2">
                <button class="bg-bps-blue text-white px-5 py-2.5 rounded-xl font-semibold hover:bg-bps-dark"><?= $editUser ? 'Simpan Perubahan' : 'Buat Akun' ?></button>
                <?php if ($editUser): ?><a href="<?= base_url('admin/users/') ?>" class="bg-gray-200 text-gray-700 px-5 py-2.5 rounded-xl font-semibold">Batal</a><?php endif; ?>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 border-b flex items-center justify-between"><h2 class="font-bold text-slate-700">Daftar Akun (<?= count($users) ?>)</h2></div>
        <div class="overflow-x-auto"><table class="w-full min-w-[1000px]">
            <thead class="bg-gray-50"><tr><th class="px-3 py-3 text-left text-xs uppercase text-gray-500">Akun</th><th class="px-3 py-3 text-left text-xs uppercase text-gray-500">Tipe / Instansi</th><th class="px-3 py-3 text-left text-xs uppercase text-gray-500">Role per Modul</th><th class="px-3 py-3 text-left text-xs uppercase text-gray-500">Status</th><th class="px-3 py-3 text-left text-xs uppercase text-gray-500">Aksi</th></tr></thead>
            <tbody class="divide-y">
            <?php if (!$users): ?><tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Belum ada akun.</td></tr><?php endif; ?>
            <?php foreach ($users as $u): $roles = $u['module_roles'] ?? []; ?>
                <tr class="hover:bg-gray-50 align-top">
                    <td class="px-3 py-3 text-sm"><b><?= $e($u['username']) ?></b><div class="text-xs text-slate-400"><?= $e($u['nama']) ?> · <?= $e($u['email'] ?? '-') ?></div></td>
                    <td class="px-3 py-3 text-sm"><?= $e($u['tipe_akun'] ?? '-') ?><div class="text-xs text-slate-400"><?= $e($u['instansi'] ?? '-') ?><?= !empty($u['lokus_kode']) ? ' · ' . $e($u['lokus_kode']) : '' ?></div></td>
                    <td class="px-3 py-3 text-sm">
                        <?php if (!$roles): ?><span class="text-slate-400 text-xs">Tidak ada peran</span><?php endif; ?>
                        <?php foreach ($roles as $mod => $entry): ?>
                            <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-bps-blue mr-1 mb-1"><?= $e(strtoupper((string) $mod)) ?>: <?= $e($entry['role'] ?? '') ?><?= !empty($entry['lokus_kode']) ? ' (' . $e($entry['lokus_kode']) . ')' : '' ?></span>
                        <?php endforeach; ?>
                    </td>
                    <td class="px-3 py-3 text-sm"><?= ((int) ($u['is_active'] ?? 1)) === 1 ? '<span class="text-green-600 font-semibold">Aktif</span>' : '<span class="text-red-500 font-semibold">Nonaktif</span>' ?></td>
                    <td class="px-3 py-3"><div class="flex flex-wrap gap-1 items-start">
                        <a href="?edit=<?= (int) $u['id'] ?>" class="bg-bps-blue text-white px-2.5 py-1 rounded-lg text-xs font-semibold">Ubah</a>
                        <?php if (($roles['potik']['role'] ?? '') === 'magang_potik'): ?>
                            <form method="POST" onsubmit="return confirm('Angkat magang ini menjadi Agen Statistik?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="angkat_magang"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><button class="bg-se-teal text-white px-2.5 py-1 rounded-lg text-xs font-semibold">Angkat Magang → Agen</button></form>
                        <?php endif; ?>
                        <form method="POST" onsubmit="return confirm('Nonaktifkan/aktifkan akun ini?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="toggle_aktif"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><button class="bg-amber-500 text-white px-2.5 py-1 rounded-lg text-xs font-semibold" <?= (int) $u['id'] === (int) admin_id() ? 'disabled title="Tidak dapat menonaktifkan akun sendiri"' : '' ?>><?= ((int) ($u['is_active'] ?? 1)) === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
                        <details><summary class="bg-gray-200 text-gray-700 px-2.5 py-1 rounded-lg text-xs font-semibold cursor-pointer list-none">Reset Password</summary>
                            <form method="POST" class="flex gap-1 mt-1"><?= csrf_field() ?><input type="hidden" name="aksi" value="reset_password"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><input type="password" name="password_baru" required placeholder="Password baru (min. 5)" class="border border-gray-300 rounded px-2 py-1 text-xs"><button class="bg-red-500 text-white px-2 py-1 rounded text-xs font-semibold">Reset</button></form>
                        </details>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
