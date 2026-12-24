<?php
declare(strict_types=1);

/**
 * RBAC & POTIK unit tests (P2).
 * Dipakai tests/run.php (sebagai pelita_run_rbac_potik_tests) atau langsung:
 *   php tests/RbacPotikTest.php
 */

if (!function_exists('pelita_run_rbac_potik_tests')) {
    function pelita_run_rbac_potik_tests(callable $test_assert, Database $db): void {
        $pelita = new PiketPst();
        $userManager = new UserManager();
        $potik = new PotikManager();
        $permohonan = new PermohonanLayanan();
        $adminModel = new Admin();

        $sesiLama = $_SESSION['pelita_admin'] ?? null;
        $setSesi = static function (array $sessionUser): void {
            $_SESSION['pelita_admin'] = $sessionUser;
        };
        $buatSesi = static function (array $user): array {
            $admin = new Admin();

            return [
                'id' => (int) $user['id'],
                'username' => $user['username'],
                'nama' => $user['nama'],
                'email' => $user['email'] ?? null,
                'tipe_akun' => $user['tipe_akun'] ?? 'internal_bps',
                'lokus_kode' => $user['lokus_kode'] ?? null,
                'instansi' => $user['instansi'] ?? null,
                'module_roles' => $admin->getModuleRoles((int) $user['id']),
                'logged_in_at' => time(),
            ];
        };

        $conn = $db->getConnection();
        $conn->beginTransaction();

        try {
            // --- Akun uji ---
            $dwiId = $userManager->createUser([
                'username' => 'dwi_rbac_test',
                'password' => 'RbacUji123!',
                'nama' => 'Dwi RBAC Test',
                'email' => 'dwi@example.test',
                'tipe_akun' => 'internal_bps',
            ], [
                'pst' => 'admin',
                'humas' => 'anggota',
            ]);

            $kepalaId = $userManager->createUser([
                'username' => 'kepala_rbac_test',
                'password' => 'RbacUji123!',
                'nama' => 'Kepala Kantor Test',
            ], [
                'pst' => 'viewer',
                'humas' => 'viewer',
                'ppid' => 'viewer',
                'pekppp' => 'viewer',
                'potik' => 'viewer',
                'mph' => 'viewer',
                'sync' => 'viewer',
                'users' => 'viewer',
            ]);

            $dosenUmjId = $userManager->createUser([
                'username' => 'dosen_umj_test',
                'password' => 'RbacUji123!',
                'nama' => 'Dosen UMJ Test',
                'tipe_akun' => 'eksternal_potik',
                'lokus_kode' => 'UMJ',
                'instansi' => 'UM Jember',
            ], [
                'potik' => ['role' => 'dosen_mitra', 'lokus_kode' => 'UMJ'],
            ]);

            $agenUmjId = $userManager->createUser([
                'username' => 'agen_umj_test',
                'password' => 'RbacUji123!',
                'nama' => 'Agen UMJ Test',
                'tipe_akun' => 'eksternal_potik',
                'lokus_kode' => 'UMJ',
                'instansi' => 'UM Jember',
            ], [
                'potik' => ['role' => 'agen_statistik', 'lokus_kode' => 'UMJ'],
            ]);

            $magangId = $userManager->createUser([
                'username' => 'magang_test',
                'password' => 'RbacUji123!',
                'nama' => 'Magang Test',
                'tipe_akun' => 'eksternal_potik',
                'lokus_kode' => 'ITSM',
                'instansi' => 'ITS Mandala',
            ], [
                'potik' => ['role' => 'magang_potik', 'lokus_kode' => 'ITSM'],
            ]);

            $adminPotikId = $userManager->createUser([
                'username' => 'admin_potik_test',
                'password' => 'RbacUji123!',
                'nama' => 'Admin POTIK Test',
                'tipe_akun' => 'internal_bps',
            ], [
                'potik' => 'admin_potik',
            ]);

            // --- Multi-role: Dwi admin@pst anggota@humas tanpa sync ---
            $dwi = $userManager->getUser($dwiId);
            $setSesi($buatSesi($dwi));
            $test_assert(module_role('pst') === 'admin', 'multi-role: Dwi admin di pst');
            $test_assert(module_role('humas') === 'anggota', 'multi-role: Dwi anggota di humas');
            $test_assert(module_role('sync') === null, 'multi-role: Dwi tanpa akses sync');
            $test_assert(has_module_access('pst') === true, 'multi-role: has_module_access pst');
            $test_assert(has_module_access('sync') === false, 'multi-role: has_module_access sync false');
            $test_assert(is_super_admin() === false, 'multi-role: bukan super admin');
            $test_assert(is_potik_only_user() === false, 'multi-role: bukan potik-only');
            $test_assert(can_mutate_module('pst') === true && can_mutate_module('humas') === true, 'multi-role: boleh mutasi pst & humas');
            $test_assert(can_mutate_module('sync') === false, 'multi-role: tidak boleh mutasi sync tanpa akses');

            $rolesDwi = (new Admin())->getModuleRoles($dwiId);
            $test_assert(
                ($rolesDwi['pst']['role'] ?? null) === 'admin' && ($rolesDwi['humas']['role'] ?? null) === 'anggota',
                'Admin::getModuleRoles memuat map multi-role'
            );

            // --- Kepala Kantor: viewer read-only ---
            $setSesi($buatSesi($userManager->getUser($kepalaId)));
            $test_assert(module_role('potik') === 'viewer', 'kepala: viewer di potik');
            $test_assert(can_mutate_module('pst') === false, 'kepala: can_mutate_module false');
            $test_assert(can_mutate_module('potik') === false, 'kepala: can_mutate_module potik false');
            $test_assert(can_potik('view') === true, 'kepala: boleh view potik');
            $test_assert(can_potik('update_butir') === false, 'kepala: ditolak update_butir');
            $test_assert(can_potik('set_lengkap') === false, 'kepala: ditolak set_lengkap');
            $test_assert(can_potik('create_kegiatan') === false, 'kepala: ditolak create_kegiatan');
            $test_assert(is_super_admin() === false, 'kepala: bukan super admin');

            // --- Dosen mitra: isolasi lokus UMJ ---
            $setSesi($buatSesi($userManager->getUser($dosenUmjId)));
            $test_assert(is_potik_only_user() === true, 'dosen: potik-only user');
            $test_assert(user_potik_lokus() === 'UMJ', 'dosen: lokus terikat UMJ');
            $test_assert(can_potik('view', 'UMJ') === true, 'dosen: boleh view UMJ');
            $test_assert(can_potik('view', 'ITSM') === false, 'dosen: ditolak view ITSM');
            $test_assert(can_potik('create_kunjungan', 'UMJ') === true, 'dosen: boleh create_kunjungan UMJ');
            $test_assert(can_potik('create_kunjungan', 'ITSM') === false, 'dosen: ditolak create_kunjungan ITSM');
            $test_assert(can_potik('catatan', 'UMJ') === true, 'dosen: boleh catatan UMJ');
            $test_assert(can_potik('update_butir', 'UMJ') === false, 'dosen: tidak boleh update_butir');

            // --- Agen vs Magang ---
            $setSesi($buatSesi($userManager->getUser($agenUmjId)));
            $test_assert(can_potik('set_lengkap', 'UMJ') === true, 'agen: boleh set_lengkap di lokusnya');
            $test_assert(can_potik('set_lengkap', 'ITSM') === false, 'agen: ditolak set_lengkap lokus lain');
            $test_assert(can_potik('update_qc', 'UMJ') === false, 'agen: ditolak update_qc');
            $test_assert(can_potik('update_psv', 'UMJ') === true, 'agen: boleh update_psv di lokusnya');
            $test_assert(can_potik('delete_kegiatan', 'UMJ') === false, 'agen: ditolak delete_kegiatan');
            $test_assert(can_potik('update_lokus') === false, 'agen: ditolak update_lokus/MoU');

            $setSesi($buatSesi($userManager->getUser($magangId)));
            $test_assert(can_potik('view', 'ITSM') === true, 'magang: boleh view lokusnya');
            $test_assert(can_potik('set_lengkap', 'ITSM') === false, 'magang: ditolak set_lengkap');
            $test_assert(can_potik('update_lokus') === false, 'magang: ditolak update_lokus');
            $test_assert(can_potik('update_qc', 'ITSM') === false, 'magang: ditolak update_qc');
            $test_assert(can_potik('delete_kegiatan', 'ITSM') === false, 'magang: ditolak delete_kegiatan');
            $test_assert(can_potik('create_kegiatan', 'ITSM') === true, 'magang: boleh input draf kegiatan');
            $test_assert(can_potik('update_psv', 'ITSM') === false, 'magang: ditolak update_psv');

            $setSesi($buatSesi($userManager->getUser($adminPotikId)));
            $test_assert(can_potik('update_lokus') === true, 'admin_potik: boleh update_lokus');
            $test_assert(can_potik('update_qc') === true, 'admin_potik: boleh update_qc');
            $test_assert(can_potik('delete_kegiatan') === true, 'admin_potik: boleh delete_kegiatan');
            $test_assert(can_potik('manage_users') === true, 'admin_potik: boleh manage_users');

            // --- Promosi magang -> agen ---
            $test_assert($userManager->promoteMagangToAgen($magangId) === true, 'promoteMagangToAgen berhasil');
            $magangSesudah = $userManager->getUser($magangId);
            $test_assert(
                ($magangSesudah['module_roles']['potik']['role'] ?? null) === 'agen_statistik'
                    && ($magangSesudah['module_roles']['potik']['lokus_kode'] ?? null) === 'ITSM',
                'promosi: peran menjadi agen_statistik dengan lokus sama'
            );
            $test_assert($userManager->promoteMagangToAgen($magangId) === false, 'promosi kedua kali ditolak (bukan magang)');

            $setSesi($buatSesi($userManager->getUser($magangId)));
            $test_assert(can_potik('set_lengkap', 'ITSM') === true, 'promosi: kini boleh set_lengkap');

            // --- Roster publik POTIK ---
            $rosterUmj = $userManager->getPotikPublicRoster('UMJ');
            $rosterItsm = $userManager->getPotikPublicRoster('ITSM');
            $test_assert(
                count(array_filter($rosterUmj, fn($r) => $r['role'] === 'dosen_mitra')) === 1
                    && count(array_filter($rosterUmj, fn($r) => $r['role'] === 'agen_statistik')) === 1,
                'getPotikPublicRoster(UMJ) memuat dosen_mitra + agen_statistik'
            );
            $test_assert(
                count(array_filter($rosterItsm, fn($r) => $r['role'] === 'agen_statistik')) === 1,
                'getPotikPublicRoster(ITSM) memuat agen hasil promosi'
            );

            // --- POTIK kunjungan ---
            $kunId = $potik->createKunjungan([
                'lokus_kode' => 'UMJ',
                'tanggal_kunjungan' => '2027-02-01',
                'nama_pengunjung' => 'Mahasiswa Uji',
                'status_pengunjung' => 'Mahasiswa',
                'prodi_instansi' => 'Teknik Informatika',
                'jenis_layanan' => 'Konsultasi Data',
                'topik' => 'Data UMKM',
                'agen_user_id' => $agenUmjId,
            ]);
            $test_assert($kunId > 0, 'PotikManager: createKunjungan inserts row');

            $kunFilter = $potik->getKunjunganFiltered(['lokus_kode' => 'UMJ'], 1, 50);
            $test_assert(count($kunFilter) >= 1, 'PotikManager: getKunjunganFiltered by lokus');

            $test_assert($potik->verifyKunjungan($kunId, $adminPotikId, $agenUmjId) === true, 'PotikManager: verifyKunjungan works');
            $kunRow = $potik->getKunjunganFiltered(['lokus_kode' => 'UMJ'], 1, 1)[0];
            $test_assert(
                $kunRow['status_verifikasi'] === 'Terverifikasi' && (int) $kunRow['verified_by'] === $adminPotikId,
                'PotikManager: kunjungan terverifikasi oleh verifier'
            );

            $statsKun = $potik->getStatsKunjungan('UMJ', 2027);
            $test_assert($statsKun['total'] >= 1 && $statsKun['terverifikasi'] >= 1, 'PotikManager: getStatsKunjungan menghitung');

            try {
                $potik->createKunjungan([
                    'lokus_kode' => 'Lokus Ngawur',
                    'nama_pengunjung' => 'X',
                    'status_pengunjung' => 'Mahasiswa',
                    'jenis_layanan' => 'Edukasi',
                    'topik' => 'X',
                ]);
                $test_assert(false, 'PotikManager: createKunjungan menolak lokus invalid');
            } catch (InvalidArgumentException $e) {
                $test_assert(true, 'PotikManager: createKunjungan menolak lokus invalid');
            }

            // --- Perbandingan lokus ---
            $banding = $potik->getPerbandinganLokus(2027);
            $test_assert(
                isset($banding['lokus']['UMJ'], $banding['lokus']['ITSM'])
                    && count($banding['dimensi']) === 5,
                'getPerbandinganLokus memuat UMJ, ITSM, dan 5 dimensi'
            );
            $test_assert(
                isset($banding['lokus']['UMJ']['kunjungan'], $banding['lokus']['UMJ']['kegiatan']['per_bulan']),
                'getPerbandinganLokus memuat rekap kunjungan & kegiatan bulanan'
            );

            // --- Audit created_by/updated_by ---
            $kegiatanId = $potik->createKegiatan([
                'lokus_kode' => 'UMJ',
                'tanggal_kegiatan' => '2027-02-02',
                'jenis_kegiatan' => 'Edukasi',
                'judul_kegiatan' => 'Uji audit RBAC',
                'created_by' => $adminPotikId,
            ]);
            $kegRow = $potik->getKegiatan($kegiatanId);
            $test_assert((int) ($kegRow['created_by'] ?? 0) === $adminPotikId, 'PotikManager: created_by tersimpan');

            $butirUmj = $potik->getChecklist('UMJ', [], 1, 1)[0];
            $potik->updateButir((int) $butirUmj['id'], ['status_bukti' => 'Sebagian', 'updated_by' => $dosenUmjId]);
            $butirBaru = $potik->getChecklist('UMJ', [], 1, 1)[0];
            $test_assert((int) ($butirBaru['updated_by'] ?? 0) === $dosenUmjId, 'PotikManager: updated_by tersimpan');

            // --- Login memuat module_roles ke session ---
            ob_start();
            $hasilLogin = login('dwi_rbac_test', 'RbacUji123!');
            ob_end_clean();
            $test_assert($hasilLogin['success'] === true, 'login() berhasil untuk user RBAC');
            $test_assert(
                module_role('pst') === 'admin' && module_role('humas') === 'anggota',
                'login() memuat module_roles ke session'
            );
            $test_assert(
                ($_SESSION['pelita_admin']['tipe_akun'] ?? null) === 'internal_bps',
                'login() memuat tipe_akun ke session'
            );

            // Pulihkan sesi pemanggil.
            if ($sesiLama !== null) {
                $_SESSION['pelita_admin'] = $sesiLama;
            } else {
                unset($_SESSION['pelita_admin']);
            }
        } finally {
            $conn->rollBack();
            if ($sesiLama !== null) {
                $_SESSION['pelita_admin'] = $sesiLama;
            }
        }
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';

    require_once __DIR__ . '/../config/app.php';
    require_once __DIR__ . '/../config/database.php';
    require_once CLASSES_PATH . '/Database.php';
    require_once CLASSES_PATH . '/Admin.php';
    require_once CLASSES_PATH . '/UserManager.php';
    require_once CLASSES_PATH . '/PiketPst.php';
    require_once CLASSES_PATH . '/PermohonanLayanan.php';
    require_once CLASSES_PATH . '/PotikManager.php';
    require_once INCLUDES_PATH . '/functions.php';
    require_once INCLUDES_PATH . '/auth.php';
    require_once INCLUDES_PATH . '/csrf.php';

    $results = ['passed' => 0, 'failed' => 0];
    $assert = static function (bool $cond, string $msg) use (&$results): void {
        if ($cond) {
            $results['passed']++;
            echo "[PASS] {$msg}\n";
            return;
        }
        $results['failed']++;
        echo "[FAIL] {$msg}\n";
    };

    pelita_run_rbac_potik_tests($assert, Database::getInstance());
    echo "\nPassed: {$results['passed']}, Failed: {$results['failed']}\n";
    exit($results['failed'] > 0 ? 1 : 0);
}
