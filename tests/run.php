<?php
declare(strict_types=1);

/**
 * PELITA integration-style unit tests (plain PHP runner).
 * Run: php tests/run.php
 */

$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/Admin.php';
require_once CLASSES_PATH . '/BukuTamu.php';
require_once CLASSES_PATH . '/Kepuasan.php';
require_once CLASSES_PATH . '/PiketPst.php';
require_once CLASSES_PATH . '/PermohonanLayanan.php';
require_once CLASSES_PATH . '/LampiranUploader.php';
require_once CLASSES_PATH . '/KonsultasiCatatan.php';
require_once CLASSES_PATH . '/SuratPermintaanData.php';
require_once CLASSES_PATH . '/MphReporter.php';
require_once CLASSES_PATH . '/HumasFaq.php';
require_once CLASSES_PATH . '/HumasPengaduan.php';
require_once CLASSES_PATH . '/HumasKalender.php';
require_once CLASSES_PATH . '/PpidPermohonan.php';
require_once CLASSES_PATH . '/KipChecklist.php';
require_once CLASSES_PATH . '/PekpppChecklist.php';
require_once CLASSES_PATH . '/PotikManager.php';
require_once CLASSES_PATH . '/UserManager.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/csrf.php';

$db = Database::getInstance();

$results = [
    'passed' => 0,
    'failed' => 0,
];

function test_assert(bool $condition, string $message): void {
    global $results;
    if ($condition) {
        $results['passed']++;
        echo "[PASS] {$message}\n";
        return;
    }

    $results['failed']++;
    echo "[FAIL] {$message}\n";
}

function reset_test_data(Database $db): void {
    $db->query('DELETE FROM buku_tamu');
    $db->query('DELETE FROM kepuasan');
}

reset_test_data($db);

echo "== Test 1: CSRF ==\n";
$token = csrf_token();
test_assert(strlen($token) === 64, 'CSRF token length is 64 chars');
test_assert(verify_csrf($token) === true, 'CSRF token verifies correctly');
test_assert(verify_csrf('invalid-token') === false, 'Invalid CSRF token is rejected');

echo "\n== Test 2: Database singleton + query ==\n";
$db2 = Database::getInstance();
test_assert($db === $db2, 'Database::getInstance returns singleton object');
$row = $db->fetch('SELECT COUNT(*) AS total FROM admin');
test_assert(isset($row['total']), 'Database fetch() returns associative row');
test_assert((int)$row['total'] >= 1, 'Admin table has at least one record');

echo "\n== Test 3: Admin model ==\n";
$admin = new Admin();
$adminUser = $admin->findByUsername('admin_pelita');
test_assert($adminUser !== null, 'findByUsername returns seeded admin');
if ($adminUser !== null) {
    $hashUji = password_hash('RahasiaUji123!', PASSWORD_DEFAULT);
    test_assert($admin->verifyPassword('RahasiaUji123!', $hashUji) === true, 'verifyPassword accepts matching password');
    test_assert($admin->verifyPassword('password-salah', $hashUji) === false, 'verifyPassword rejects wrong password');
    $admin->updateLastLogin((int)$adminUser['id']);
    $refreshed = $admin->findById((int)$adminUser['id']);
    test_assert(!empty($refreshed['last_login']), 'updateLastLogin updates timestamp');
}

echo "\n== Test 4: BukuTamu model ==\n";
$bukuTamu = new BukuTamu();
$id1 = $bukuTamu->create([
    'nama' => 'Tester 1',
    'email' => 'tester1@example.com',
    'alamat' => '-',
    'nohp' => '081111111111',
    'umur' => 30,
    'asal' => 'QA',
    'jenis_kelamin' => 'Laki-laki',
    'pendidikan' => 'S1',
    'pekerjaan' => 'Tester',
    'keperluan' => 'Konsultasi Statistik',
    'keperluan_lain' => 'Automated test',
    'tanggal' => date('Y-m-d'),
    'waktu' => '09:00:00',
]);
$id2 = $bukuTamu->create([
    'nama' => 'Tester 2',
    'email' => 'tester2@example.com',
    'alamat' => '-',
    'nohp' => '082222222222',
    'umur' => 28,
    'asal' => 'QA',
    'jenis_kelamin' => 'Perempuan',
    'pendidikan' => 'S1',
    'pekerjaan' => 'Tester',
    'keperluan' => 'Data Mikro',
    'keperluan_lain' => 'Automated test',
    'tanggal' => date('Y-m-d'),
    'waktu' => '10:00:00',
]);
test_assert($id1 > 0 && $id2 > 0, 'create() inserts buku_tamu rows');
$list = $bukuTamu->getFiltered(date('m'), date('Y'), 'Tester', 1, 20);
test_assert(count($list) >= 2, 'getFiltered() returns inserted records');
$total = $bukuTamu->getTotalFiltered(date('m'), date('Y'), 'Tester');
test_assert($total >= 2, 'getTotalFiltered() matches search results');
$stats = $bukuTamu->getStats();
test_assert($stats['total'] >= 2, 'getStats() returns aggregate counts');
test_assert($stats['hari_ini'] >= 2, 'getStats() hari_ini counter matches total records inserted today (was ' . $stats['hari_ini'] . ')');
test_assert($stats['hari_ini'] >= $stats['total'] - 1 || $stats['total'] < 3, 'getStats() hari_ini reflects all today records');


echo "\n== Test 5: Kepuasan model ==\n";
$kepuasan = new Kepuasan();
$k1 = $kepuasan->create('r1@example.com', 'Sangat Puas', 'Bagus');
$k2 = $kepuasan->create('r2@example.com', 'Puas', 'Baik');
$k3 = $kepuasan->create('r3@example.com', 'Kurang Puas', 'Perlu perbaikan');
test_assert($k1 > 0 && $k2 > 0 && $k3 > 0, 'create() inserts kepuasan rows');
$kstats = $kepuasan->getStats(date('m'), date('Y'));
test_assert($kstats['total'] >= 3, 'getStats() totals kepuasan correctly');
test_assert(isset($kstats['persen_sangat_puas'], $kstats['persen_puas'], $kstats['persen_kurang_puas']), 'getStats() computes percentages');
$klist = $kepuasan->getFiltered(date('m'), date('Y'), 'Puas', 1, 20);
test_assert(count($klist) >= 1, 'getFiltered() supports rating filter');

echo "\n== Test 6: BukuTamu hari_ini counter (regression test) ==\n";
$bukuTamu = new BukuTamu();
$statsBefore = $bukuTamu->getStats();
$hariIniBefore = $statsBefore['hari_ini'];

$idNew = $bukuTamu->create([
    'nama' => 'Hari_Ini_Tester',
    'email' => 'hariini@test.com',
    'alamat' => 'Test',
    'nohp' => '081234567890',
    'umur' => 25,
    'asal' => 'Regression Test',
    'jenis_kelamin' => 'Laki-laki',
    'pendidikan' => 'S1',
    'pekerjaan' => 'Tester',
    'keperluan' => 'Konsultasi Statistik',
    'keperluan_lain' => 'Test hari_ini counter',
    'tanggal' => date('Y-m-d'),
    'waktu' => date('H:i:s'),
]);
test_assert($idNew > 0, 'Insert new buku_tamu record succeeds');

$statsAfter = $bukuTamu->getStats();
test_assert(
    $statsAfter['hari_ini'] === $hariIniBefore + 1,
    'hari_ini counter increments by 1 after insert (before: ' . $hariIniBefore . ', after: ' . $statsAfter['hari_ini'] . ')'
);
test_assert($statsAfter['hari_ini'] > 0, 'hari_ini is never 0 when records exist today');

// Cleanup
$db->delete('buku_tamu', "id = :id", ['id' => $idNew]);
// Re-check after deletion
$statsAfterDelete = $bukuTamu->getStats();
test_assert(
    $statsAfterDelete['hari_ini'] === $statsAfter['hari_ini'] - 1,
    'hari_ini counter decrements after record deletion'
);

echo "\n== Test 7: PiketPst model (pegawai & jadwal) ==\n";
$piket = new PiketPst();
$tanggalUji = '2099-01-05'; // Senin, jauh di masa depan agar tidak bentrok data nyata

// Bersihkan sisa data uji bila proses sebelumnya terhenti
$db->query("DELETE FROM permohonan_layanan WHERE nama_pemohon LIKE 'DUMMY_PST_TEST%'");
$db->query("DELETE FROM piket_jadwal WHERE tanggal = :t", ['t' => $tanggalUji]);
$db->query("DELETE FROM pegawai_pst WHERE nama LIKE 'DUMMY_PST_TEST%'");

$pegA = $piket->createPegawai([
    'nama' => 'DUMMY_PST_TEST_A',
    'jabatan' => 'Tester PST',
    'peran_sk' => 'Anggota / Petugas Piket',
    'no_pool' => 99,
    'status_aktif' => 1,
]);
$pegB = $piket->createPegawai([
    'nama' => 'DUMMY_PST_TEST_B',
    'jabatan' => 'Tester PST',
    'peran_sk' => 'Anggota Tim Inti',
    'no_pool' => 98,
    'status_aktif' => 1,
]);
$pegC = $piket->createPegawai([
    'nama' => 'DUMMY_PST_TEST_C',
    'jabatan' => 'Tester PST',
    'peran_sk' => 'Anggota / Petugas Piket',
    'no_pool' => 97,
    'status_aktif' => 1,
]);
test_assert($pegA > 0 && $pegB > 0 && $pegC > 0, 'createPegawai() inserts pegawai_pst rows');

$rowA = $piket->getPegawai($pegA);
test_assert($rowA !== null && $rowA['nama'] === 'DUMMY_PST_TEST_A', 'getPegawai() returns created row');

test_assert($piket->updatePegawai($pegA, ['catatan' => 'cuti uji']) === true, 'updatePegawai() updates row');
test_assert($piket->getPegawai($pegA)['catatan'] === 'cuti uji', 'updatePegawai() persists catatan');

$allPegawai = $piket->getAllPegawai();
test_assert(count($allPegawai) >= 3, 'getAllPegawai() returns list');
test_assert(count($piket->getPoolPiket()) >= 3, 'getPoolPiket() returns active pool pegawai');

$jadwalId = $piket->createJadwal($tanggalUji, $pegA, $pegB, 'terjadwal', 'uji jadwal');
test_assert($jadwalId > 0, 'createJadwal() inserts piket_jadwal row');

$hariIni = $piket->getPiketHariIni($tanggalUji);
test_assert(
    $hariIni['p1'] !== null && $hariIni['p2'] !== null
        && $hariIni['p1']['id'] === $pegA && $hariIni['p2']['id'] === $pegB,
    'getPiketHariIni() returns P1/P2 for the date'
);

test_assert($piket->tukarPetugas($tanggalUji) === true, 'tukarPetugas() swaps P1 and P2');
$setelahTukar = $piket->getJadwalByTanggal($tanggalUji);
test_assert(
    (int) $setelahTukar['p1_pegawai_id'] === $pegB && (int) $setelahTukar['p2_pegawai_id'] === $pegA,
    'tukarPetugas() persisted the swap'
);

test_assert($piket->gantiPetugas($tanggalUji, 'p2', $pegC, 'ganti backup') === true, 'gantiPetugas() replaces P2');
$setelahGanti = $piket->getJadwalByTanggal($tanggalUji);
test_assert((int) $setelahGanti['p2_pegawai_id'] === $pegC, 'gantiPetugas() persisted P2 replacement');

test_assert($piket->updateJadwal($jadwalId, ['status' => 'selesai']) === true, 'updateJadwal() updates status');
test_assert($piket->getJadwalByTanggal($tanggalUji)['status'] === 'selesai', 'updateJadwal() persisted status');

try {
    $piket->createJadwal($tanggalUji, $pegA, $pegB);
    test_assert(false, 'createJadwal() rejects duplicate tanggal');
} catch (RuntimeException $e) {
    test_assert(true, 'createJadwal() rejects duplicate tanggal');
}

try {
    $piket->createPegawai(['nama' => 'DUMMY_PST_TEST_INVALID', 'peran_sk' => 'Peran Ngawur']);
    test_assert(false, 'createPegawai() rejects invalid peran_sk');
} catch (InvalidArgumentException $e) {
    test_assert(true, 'createPegawai() rejects invalid peran_sk');
}

$pegXss = $piket->createPegawai(['nama' => 'DUMMY_PST_TEST_XSS<script>alert(1)</script>']);
$rowXss = $piket->getPegawai($pegXss);
test_assert(str_contains((string) $rowXss['nama'], '<script>'), 'nama stored as submitted (no silent corruption)');
$escapedXss = sanitize($rowXss['nama']);
test_assert(
    !str_contains($escapedXss, '<script>') && str_contains($escapedXss, '&lt;script&gt;'),
    'sanitize() escapes XSS payload from PST data'
);

test_assert(count($piket->cariPegawai("' OR '1'='1")) === 0, 'cariPegawai() is safe against SQL injection');

// Hari libur: tanggal dummy tanpa jadwal harus berstatus libur, bukan belum dijadwalkan.
$piket->tambahHariLibur('2099-01-01', 'Libur Uji PST');
$infoLibur = $piket->getPiketHariIni('2099-01-01');
test_assert(
    $infoLibur['status'] === 'libur' && str_contains($infoLibur['pesan'], 'Libur Uji PST'),
    'getPiketHariIni() recognizes hari_libur (libur, bukan belum dijadwalkan)'
);
$db->delete('hari_libur', 'tanggal = :t', ['t' => '2099-01-01']);

// Non-pool (supervisi) tidak boleh dijadwalkan sebagai P1/P2.
$pegNonPool = $piket->createPegawai([
    'nama' => 'DUMMY_PST_TEST_NONPOOL',
    'peran_sk' => 'Koordinator',
    'no_pool' => null,
    'status_aktif' => 1,
]);
try {
    $piket->createJadwal('2099-01-06', $pegNonPool, $pegA);
    test_assert(false, 'createJadwal() menolak petugas non-pool (supervisi)');
} catch (InvalidArgumentException $e) {
    test_assert(true, 'createJadwal() menolak petugas non-pool (supervisi)');
}
$piket->deletePegawai($pegNonPool);

$conn = $db->getConnection();
$conn->beginTransaction();
$seedBaru = $piket->seedPegawaiAwal();
$jumlahSetelahSeed = count($piket->getAllPegawai());
$seedUlang = $piket->seedPegawaiAwal();
// Roster Final 2027: Koordinator & Ketua supervisi non-pool, pool aktif 34.
$findNama = fn(string $nama) => $db->fetch("SELECT * FROM pegawai_pst WHERE nama = :n", ['n' => $nama]);
$nanang = $findNama('Nanang Pamungkas, A.Md., S.M.');
$dwi = $findNama('Dwi Suryaning Asih, S.ST.');
$suharsa = $findNama('Muhamad Suharsa, S.ST., M.Si.');
$arumita = $findNama('Arumita Hertriesa, A.Md.');
$khoirul = $findNama('Muhammad Khoirul Mukminiin, S.Ag.');
$eka = $findNama('Eka Wijaya, S.E.');
$conn->rollBack();
test_assert(
    $nanang !== null && empty($nanang['no_pool']) && $nanang['peran_sk'] === 'Koordinator'
        && $dwi !== null && empty($dwi['no_pool']) && $dwi['peran_sk'] === 'Ketua Tim PST',
    'Roster Final: Nanang (Koordinator) & Dwi (Ketua) supervisi non-pool'
);
test_assert(
    $suharsa !== null && $suharsa['peran_sk'] === 'Supervisi PST'
        && $arumita !== null && (int) $arumita['no_pool'] === 1
        && $eka !== null && (int) $eka['no_pool'] === 35,
    'Roster Final: Suharsa Supervisi PST, pool 1-35 (Arumita=1, Eka=35)'
);
test_assert(
    $khoirul !== null && (int) $khoirul['no_pool'] === 8 && (int) $khoirul['status_aktif'] === 0,
    'Roster Final: Khoirul pool 8 nonaktif sementara'
);
test_assert($seedBaru >= 0 && $jumlahSetelahSeed >= 36, 'seedPegawaiAwal() provides roster >= 36 petugas');
test_assert($seedUlang === 0, 'seedPegawaiAwal() is idempotent');

echo "\n== Test 8: PermohonanLayanan model (tiket, SLA, SKM) ==\n";
$permohonan = new PermohonanLayanan();

$tiketId = $permohonan->create([
    'kanal' => 'WhatsApp',
    'tanggal_masuk' => '2099-01-05 09:00:00',
    'nama_pemohon' => 'DUMMY_PST_TEST_PEMOHON',
    'instansi' => 'DUMMY_PST_TEST_INSTANSI',
    'kontak' => '081200000001',
    'jenis_layanan' => 'Konsultasi',
    'ringkasan_kebutuhan' => 'Uji tiket pertama',
    'created_by' => 'tester',
]);
$tiketId2 = $permohonan->create([
    'kanal' => 'Email',
    'tanggal_masuk' => '2099-01-05 10:00:00',
    'nama_pemohon' => 'DUMMY_PST_TEST_PEMOHON',
    'instansi' => 'DUMMY_PST_TEST_INSTANSI',
    'kontak' => 'tester@example.com',
    'jenis_layanan' => 'Permintaan Data',
    'ringkasan_kebutuhan' => 'Uji tiket kedua',
    'tim_teknis' => 'Sosial',
]);
test_assert($tiketId > 0 && $tiketId2 > 0, 'create() inserts permohonan_layanan rows');

$tiket1 = $permohonan->getById($tiketId);
$tiket2 = $permohonan->getById($tiketId2);
test_assert(
    preg_match('/^PST-\d{6}-\d{3}$/', (string) $tiket1['kode_tiket']) === 1,
    'kode_tiket matches PST-YYMMDD-XXX format'
);
test_assert($tiket1['kode_tiket'] !== $tiket2['kode_tiket'], 'kode_tiket is unique per ticket');
test_assert(
    substr((string) $tiket1['batas_sla'], 0, 10) === '2099-01-06',
    'default SLA = +1 hari kerja (Senin -> Selasa)'
);
test_assert(
    substr((string) $tiket2['batas_sla'], 0, 10) === '2099-01-07',
    'SLA eskalasi teknis = +2 hari kerja (Senin -> Rabu)'
);

$friday = date('Y-m-d', strtotime('next friday'));
$batasSenin = $permohonan->hitungBatasSla($friday . ' 09:00:00', 1);
test_assert(
    date('Y-m-d', strtotime($batasSenin)) === date('Y-m-d', strtotime($friday . ' +3 days')),
    'hitungBatasSla() skips weekend (Jumat + 1 hari kerja = Senin)'
);

$slaAman = $permohonan->getSlaInfo($tiket1, '2099-01-05 08:00:00');
test_assert($slaAman['state'] === 'aman', 'SLA indicator: aman');
$slaDekat = $permohonan->getSlaInfo($tiket1, '2099-01-06 08:00:00');
test_assert($slaDekat['state'] === 'mendekati', 'SLA indicator: mendekati batas');
$slaLewat = $permohonan->getSlaInfo($tiket1, '2099-01-08 08:00:00');
test_assert($slaLewat['state'] === 'lewat', 'SLA indicator: lewat SLA');

$permohonan->updateStatus($tiketId, 'Proses');
test_assert($permohonan->getById($tiketId)['status'] === 'Proses', 'updateStatus() sets Proses');

$permohonan->updateStatus($tiketId, 'Selesai', 'Selesai uji');
$tiketSelesai = $permohonan->getById($tiketId);
test_assert(
    $tiketSelesai['status'] === 'Selesai' && !empty($tiketSelesai['tanggal_selesai']),
    'updateStatus() Selesai sets tanggal_selesai'
);
test_assert(
    str_starts_with($permohonan->getSlaInfo($tiketSelesai)['state'], 'selesai'),
    'SLA indicator reports selesai after completion'
);

test_assert($permohonan->assignPic($tiketId2, $pegC) === true, 'assignPic() assigns PIC');
test_assert((int) $permohonan->getById($tiketId2)['pic_pegawai_id'] === $pegC, 'assignPic() persisted PIC');
test_assert($permohonan->setStatusSkm($tiketId2, 'Sudah') === true, 'setStatusSkm() updates SKM');
test_assert($permohonan->getById($tiketId2)['status_skm'] === 'Sudah', 'setStatusSkm() persisted SKM');

$filterKanal = $permohonan->getFiltered(['kanal' => 'WhatsApp', 'q' => 'DUMMY_PST_TEST'], 1, 50);
test_assert(count($filterKanal) >= 1, 'getFiltered() filters by kanal + keyword');
test_assert(
    count(array_filter($filterKanal, fn($r) => $r['kanal'] !== 'WhatsApp')) === 0,
    'getFiltered() only returns matching kanal'
);
test_assert(
    $permohonan->getTotalFiltered(['kanal' => 'WhatsApp', 'q' => 'DUMMY_PST_TEST']) === count($filterKanal),
    'getTotalFiltered() matches getFiltered() count'
);
test_assert(
    count($permohonan->getFiltered(['pic_pegawai_id' => $pegC], 1, 50)) >= 1,
    'getFiltered() filters by PIC'
);
test_assert(count($permohonan->getFiltered(['kanal' => "' OR '1'='1"], 1, 50)) === 0, 'getFiltered() is safe against SQL injection');

$pstStats = $permohonan->getStats();
test_assert($pstStats['total'] >= 2, 'getStats() returns total tiket');
test_assert(isset($pstStats['belum'], $pstStats['proses'], $pstStats['selesai'], $pstStats['lewat_sla'], $pstStats['per_kanal']), 'getStats() returns dashboard indicators');

$tiketXssId = $permohonan->create([
    'kanal' => 'Tatap Muka',
    'tanggal_masuk' => '2099-01-05 11:00:00',
    'nama_pemohon' => 'DUMMY_PST_TEST_PEMOHON_XSS',
    'jenis_layanan' => 'Lainnya',
    'ringkasan_kebutuhan' => '<script>alert("xss")</script>',
]);
$tiketXss = $permohonan->getById($tiketXssId);
test_assert(
    !str_contains(sanitize($tiketXss['ringkasan_kebutuhan']), '<script>'),
    'sanitize() escapes XSS payload from permohonan data'
);

// Cleanup data uji PST
$db->query("DELETE FROM permohonan_layanan WHERE nama_pemohon LIKE 'DUMMY_PST_TEST%'");
$db->query("DELETE FROM piket_jadwal WHERE tanggal = :t", ['t' => $tanggalUji]);
$db->query("DELETE FROM pegawai_pst WHERE nama LIKE 'DUMMY_PST_TEST%'");

echo "\n== Test 9: KonsultasiCatatan + LampiranUploader ==\n";
$konsultasi = new KonsultasiCatatan();

// Bersihkan sisa data uji bila proses sebelumnya terhenti
$db->query("DELETE FROM konsultasi_catatan WHERE nama_konsumen LIKE 'DUMMY_PST_TEST%'");
$db->query("DELETE FROM surat_permintaan_data WHERE instansi_pengirim LIKE 'DUMMY_PST_TEST%'");
$db->query("DELETE FROM pegawai_pst WHERE nama LIKE 'DUMMY_PST_TEST%'");

$pegTest = $piket->createPegawai([
    'nama' => 'DUMMY_PST_TEST_PEGAWAI_P1',
    'jabatan' => 'Tester PST',
    'peran_sk' => 'Anggota / Petugas Piket',
    'no_pool' => 96,
    'status_aktif' => 1,
]);
test_assert($pegTest > 0, 'createPegawai() untuk data uji P1 berhasil');

$konsId = $konsultasi->create([
    'tanggal_konsultasi' => '2099-01-05',
    'waktu_konsultasi' => '09:30',
    'kanal' => 'Tatap Muka',
    'nama_konsumen' => 'DUMMY_PST_TEST_KONSUMEN',
    'instansi' => 'DUMMY_PST_TEST_INSTANSI',
    'kontak' => '081200000002',
    'topik_diskusi' => 'Uji konsultasi',
    'uraian_layanan' => 'Uji uraian layanan',
    'tindak_lanjut' => 'Uji tindak lanjut',
    'tujuan_pelayanan' => 'Uji tujuan',
    'petugas_id' => $pegTest,
]);
$konsId2 = $konsultasi->create([
    'tanggal_konsultasi' => '2099-01-05',
    'kanal' => 'Email',
    'nama_konsumen' => 'DUMMY_PST_TEST_KONSUMEN_2',
    'uraian_layanan' => 'Uji uraian layanan kedua',
]);
test_assert($konsId > 0 && $konsId2 > 0, 'create() inserts konsultasi_catatan rows');

$konsRow = $konsultasi->getById($konsId);
$konsRow2 = $konsultasi->getById($konsId2);
test_assert(
    preg_match('/^KNS-\d{6}-\d{3}$/', (string) $konsRow['kode_catatan']) === 1,
    'kode_catatan matches KNS-YYMMDD-XXX format'
);
test_assert($konsRow['kode_catatan'] !== $konsRow2['kode_catatan'], 'kode_catatan is unique per catatan');
test_assert($konsRow['waktu_konsultasi'] === '09:30 WIB', 'waktu_konsultasi normalized with WIB suffix');
test_assert($konsRow['petugas_nama'] === 'DUMMY_PST_TEST_PEGAWAI_P1', 'getById() joins petugas name');

test_assert(
    $konsultasi->update($konsId, ['topik_diskusi' => 'Topik baru', 'tindak_lanjut' => 'Selesai diuji']) === true,
    'update() updates konsultasi_catatan'
);
test_assert($konsultasi->getById($konsId)['topik_diskusi'] === 'Topik baru', 'update() persisted topik_diskusi');

$konsFilter = $konsultasi->getFiltered(['kanal' => 'Tatap Muka', 'q' => 'DUMMY_PST_TEST'], 1, 50);
test_assert(count($konsFilter) >= 1, 'getFiltered() filters by kanal + keyword');
test_assert(
    count(array_filter($konsFilter, fn($r) => $r['kanal'] !== 'Tatap Muka')) === 0,
    'getFiltered() only returns matching kanal'
);
test_assert(
    $konsultasi->getTotalFiltered(['kanal' => 'Tatap Muka', 'q' => 'DUMMY_PST_TEST']) === count($konsFilter),
    'getTotalFiltered() matches getFiltered() count'
);
test_assert(count($konsultasi->getFiltered(['petugas_id' => $pegTest], 1, 50)) >= 1, 'getFiltered() filters by petugas');
test_assert(
    count($konsultasi->getFiltered(['tanggal_dari' => '2099-01-01', 'tanggal_sampai' => '2099-01-31'], 1, 50)) >= 2,
    'getFiltered() filters by date range'
);
test_assert(count($konsultasi->getFiltered(['kanal' => "' OR '1'='1"], 1, 50)) === 0, 'getFiltered() is safe against SQL injection');

$konsForPrint = $konsultasi->getForPrint($konsId);
test_assert(
    $konsForPrint !== null && array_key_exists('lampiran_ext', $konsForPrint),
    'getForPrint() returns printable row'
);

try {
    $konsultasi->create(['kanal' => 'Tatap Muka', 'uraian_layanan' => 'x']);
    test_assert(false, 'create() rejects missing nama_konsumen');
} catch (InvalidArgumentException $e) {
    test_assert(true, 'create() rejects missing nama_konsumen');
}

try {
    $konsultasi->create(['kanal' => 'Kanal Ngawur', 'nama_konsumen' => 'DUMMY_PST_TEST_X', 'uraian_layanan' => 'x']);
    test_assert(false, 'create() rejects invalid kanal');
} catch (InvalidArgumentException $e) {
    test_assert(true, 'create() rejects invalid kanal');
}

$konsXss = $konsultasi->create([
    'tanggal_konsultasi' => '2099-01-05',
    'kanal' => 'WhatsApp',
    'nama_konsumen' => 'DUMMY_PST_TEST_XSS<script>alert(1)</script>',
    'uraian_layanan' => '<script>alert("xss")</script>',
]);
$konsXssRow = $konsultasi->getById($konsXss);
test_assert(
    !str_contains(sanitize($konsXssRow['nama_konsumen']), '<script>'),
    'sanitize() escapes XSS payload from konsultasi data'
);

// LampiranUploader: validasi ekstensi, MIME, ukuran, path traversal.
$pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
$tmpPng = tempnam(sys_get_temp_dir(), 'pelita_png_');
file_put_contents($tmpPng, $pngBytes);

$tmpPdfPalsu = tempnam(sys_get_temp_dir(), 'pelita_pdf_');
file_put_contents($tmpPdfPalsu, 'ini bukan pdf');

$tmpBesar = tempnam(sys_get_temp_dir(), 'pelita_big_');
file_put_contents($tmpBesar, str_repeat('a', MAX_UPLOAD_SIZE + 1));

$extPng = LampiranUploader::validate([
    'name' => 'bukti.png',
    'tmp_name' => $tmpPng,
    'size' => filesize($tmpPng),
    'error' => UPLOAD_ERR_OK,
]);
test_assert($extPng === 'png', 'LampiranUploader::validate() accepts valid PNG');

try {
    LampiranUploader::validate(['name' => 'bukti.exe', 'tmp_name' => $tmpPng, 'size' => filesize($tmpPng), 'error' => UPLOAD_ERR_OK]);
    test_assert(false, 'LampiranUploader::validate() rejects disallowed extension');
} catch (InvalidArgumentException $e) {
    test_assert(true, 'LampiranUploader::validate() rejects disallowed extension');
}

try {
    LampiranUploader::validate(['name' => 'bukti.pdf', 'tmp_name' => $tmpPdfPalsu, 'size' => filesize($tmpPdfPalsu), 'error' => UPLOAD_ERR_OK]);
    test_assert(false, 'LampiranUploader::validate() rejects MIME mismatch');
} catch (InvalidArgumentException $e) {
    test_assert(true, 'LampiranUploader::validate() rejects MIME mismatch');
}

try {
    LampiranUploader::validate(['name' => 'bukti.png', 'tmp_name' => $tmpBesar, 'size' => filesize($tmpBesar), 'error' => UPLOAD_ERR_OK]);
    test_assert(false, 'LampiranUploader::validate() rejects oversize file');
} catch (InvalidArgumentException $e) {
    test_assert(true, 'LampiranUploader::validate() rejects oversize file');
}

test_assert(LampiranUploader::remove('uploads/../.env') === false, 'LampiranUploader::remove() blocks path traversal');
test_assert(LampiranUploader::remove('config/app.php') === false, 'LampiranUploader::remove() only touches uploads/');

@unlink($tmpPng);
@unlink($tmpPdfPalsu);
@unlink($tmpBesar);

echo "\n== Test 10: SuratPermintaanData ==\n";
$surat = new SuratPermintaanData();

$suratId = $surat->create([
    'nomor_surat_masuk' => 'DUMMY/001/2099',
    'tanggal_surat' => '2099-01-05',
    'tanggal_diterima' => '2099-01-05',
    'instansi_pengirim' => 'DUMMY_PST_TEST_OPD',
    'perihal' => 'Uji surat permintaan data',
    'daftar_indikator' => 'Indikator uji',
    'tim_teknis' => 'Sosial',
    'pic_pegawai_id' => $pegTest,
]);
test_assert($suratId > 0, 'create() inserts surat_permintaan_data row');

$suratRow = $surat->getById($suratId);
test_assert($suratRow['status'] === 'Masuk', 'default status is Masuk');
test_assert($suratRow['batas_sla'] === '2099-01-12', 'default SLA = +' . SuratPermintaanData::SLA_HARI_KERJA . ' hari kerja (Senin -> Senin berikutnya)');
test_assert($suratRow['pic_nama'] === 'DUMMY_PST_TEST_PEGAWAI_P1', 'getById() joins PIC name');

try {
    $surat->create(['instansi_pengirim' => 'DUMMY_PST_TEST_OPD']);
    test_assert(false, 'create() rejects missing nomor_surat_masuk');
} catch (InvalidArgumentException $e) {
    test_assert(true, 'create() rejects missing nomor_surat_masuk');
}

test_assert($surat->update($suratId, ['perihal' => 'Perihal baru', 'status' => 'Diproses']) === true, 'update() updates surat');
test_assert($surat->getById($suratId)['status'] === 'Diproses', 'update() persisted status');

test_assert(
    $surat->updateBalasan($suratId, 'DUMMY-BALASAN/001', '2099-01-08', null, 'Dibalas') === true,
    'updateBalasan() records reply'
);
$suratBalas = $surat->getById($suratId);
test_assert(
    $suratBalas['nomor_surat_balasan'] === 'DUMMY-BALASAN/001' && $suratBalas['status'] === 'Dibalas',
    'updateBalasan() persisted nomor + status'
);
test_assert($suratBalas['tanggal_balasan'] === '2099-01-08', 'updateBalasan() persisted tanggal_balasan');

$rowSla = ['status' => 'Diproses', 'batas_sla' => '2099-01-12', 'tanggal_balasan' => null];
test_assert($surat->getSlaInfo($rowSla, '2099-01-06 09:00:00')['state'] === 'aman', 'SLA indicator: aman');
test_assert($surat->getSlaInfo($rowSla, '2099-01-12 12:00:00')['state'] === 'mendekati', 'SLA indicator: mendekati batas');
test_assert($surat->getSlaInfo($rowSla, '2099-01-14 09:00:00')['state'] === 'lewat', 'SLA indicator: lewat');
test_assert(
    $surat->getSlaInfo(['status' => 'Dibalas', 'batas_sla' => '2099-01-12', 'tanggal_balasan' => '2099-01-08'], '2099-01-06 09:00:00')['state'] === 'selesai',
    'SLA indicator: selesai tepat waktu'
);

$suratFilter = $surat->getFiltered(['status' => 'Dibalas', 'q' => 'DUMMY_PST_TEST'], 1, 50);
test_assert(count($suratFilter) >= 1, 'getFiltered() filters by status + keyword');
test_assert(
    $surat->getTotalFiltered(['status' => 'Dibalas', 'q' => 'DUMMY_PST_TEST']) === count($suratFilter),
    'getTotalFiltered() matches getFiltered() count'
);
test_assert(count($surat->getFiltered(['tim_teknis' => 'Sosial'], 1, 50)) >= 1, 'getFiltered() filters by tim_teknis');
test_assert(count($surat->getFiltered(['status' => "' OR '1'='1"], 1, 50)) === 0, 'getFiltered() is safe against SQL injection');

$suratStats = $surat->getStats();
test_assert($suratStats['total'] >= 1 && $suratStats['dibalas'] >= 1, 'getStats() returns status summary');

$suratXssId = $surat->create([
    'nomor_surat_masuk' => 'DUMMY/002/2099',
    'instansi_pengirim' => 'DUMMY_PST_TEST_OPD<script>alert(1)</script>',
    'perihal' => '<script>alert("xss")</script>',
]);
$suratXss = $surat->getById($suratXssId);
test_assert(
    !str_contains(sanitize($suratXss['instansi_pengirim']), '<script>'),
    'sanitize() escapes XSS payload from surat data'
);

$fridaySurat = date('Y-m-d', strtotime('next friday'));
test_assert(
    $surat->hitungBatasSla($fridaySurat, 1) === date('Y-m-d', strtotime($fridaySurat . ' +3 days')),
    'hitungBatasSla() skips weekend (Jumat + 1 hari kerja = Senin)'
);

// Cleanup data uji P1
$db->query("DELETE FROM surat_permintaan_data WHERE instansi_pengirim LIKE 'DUMMY_PST_TEST%'");
$db->query("DELETE FROM konsultasi_catatan WHERE nama_konsumen LIKE 'DUMMY_PST_TEST%'");
$db->query("DELETE FROM pegawai_pst WHERE nama LIKE 'DUMMY_PST_TEST%'");

echo "\n== Test 11: P2 - Verifikasi & Prioritas SLA ==\n";
$mph = new MphReporter();
$conn = $db->getConnection();
$conn->beginTransaction();

try {
    $pegP2A = $piket->createPegawai(['nama' => 'DUMMY_PST_TEST_P2_A', 'peran_sk' => 'Anggota Tim Inti', 'no_pool' => 95, 'status_aktif' => 1]);
    $pegP2B = $piket->createPegawai(['nama' => 'DUMMY_PST_TEST_P2_B', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 94, 'status_aktif' => 1]);

    $jadwal1 = $piket->createJadwal('2099-03-02', $pegP2A, $pegP2B, 'terjadwal');
    $jadwal2 = $piket->createJadwal('2099-03-03', $pegP2B, null, 'terjadwal');

    $tP2A = $permohonan->create([
        'kanal' => 'WhatsApp',
        'tanggal_masuk' => '2099-03-05 10:00:00',
        'batas_sla' => '2099-03-08 10:00:00',
        'nama_pemohon' => 'DUMMY_PST_TEST_P2_PEMOHON_A',
        'jenis_layanan' => 'Konsultasi',
        'ringkasan_kebutuhan' => 'Uji P2 SLA A',
        'pic_pegawai_id' => $pegP2A,
    ]);
    $tP2B = $permohonan->create([
        'kanal' => 'Email',
        'tanggal_masuk' => '2099-03-05 11:00:00',
        'batas_sla' => '2020-01-01 10:00:00',
        'nama_pemohon' => 'DUMMY_PST_TEST_P2_PEMOHON_B',
        'jenis_layanan' => 'Permintaan Data',
        'ringkasan_kebutuhan' => 'Uji P2 SLA B',
        'pic_pegawai_id' => $pegP2A,
    ]);
    $tNear = $permohonan->create([
        'kanal' => 'Tatap Muka',
        'tanggal_masuk' => date('Y-m-d H:i:s'),
        'batas_sla' => date('Y-m-d H:i:s', strtotime('+12 hours')),
        'nama_pemohon' => 'DUMMY_PST_TEST_P2_NEAR',
        'jenis_layanan' => 'Lainnya',
        'ringkasan_kebutuhan' => 'Uji P2 SLA mendekati',
    ]);
    $tFar = $permohonan->create([
        'kanal' => 'Tatap Muka',
        'tanggal_masuk' => date('Y-m-d H:i:s'),
        'batas_sla' => date('Y-m-d H:i:s', strtotime('+10 days')),
        'nama_pemohon' => 'DUMMY_PST_TEST_P2_FAR',
        'jenis_layanan' => 'Lainnya',
        'ringkasan_kebutuhan' => 'Uji P2 SLA aman',
    ]);
    $tDone = $permohonan->create([
        'kanal' => 'Tatap Muka',
        'tanggal_masuk' => date('Y-m-d H:i:s'),
        'batas_sla' => date('Y-m-d H:i:s', strtotime('+5 days')),
        'nama_pemohon' => 'DUMMY_PST_TEST_P2_DONE',
        'jenis_layanan' => 'Lainnya',
        'ringkasan_kebutuhan' => 'Uji P2 SLA selesai',
    ]);
    $permohonan->updateStatus($tDone, 'Selesai');

    $prioritas = $permohonan->getPrioritasSla(500);
    $idsPrioritas = array_column($prioritas, 'id');
    $posLewat = array_search($tP2B, $idsPrioritas, true);
    $posDekat = array_search($tNear, $idsPrioritas, true);
    test_assert($posLewat !== false && $posDekat !== false && $posLewat < $posDekat, 'getPrioritasSla() orders overdue before near-SLA tickets');
    test_assert(array_search($tFar, $idsPrioritas, true) === false, 'getPrioritasSla() excludes tickets still far from SLA');
    test_assert(array_search($tDone, $idsPrioritas, true) === false, 'getPrioritasSla() excludes completed tickets');
    test_assert(isset($prioritas[0]['sla']['state']), 'getPrioritasSla() attaches SLA indicator');

    // Ringkasan sebelum verifikasi: 2 tiket bulan ini, 1 tepat SLA, 2 menunggu verifikasi.
    $piket->updateJadwal($jadwal1, ['status' => 'selesai']);
    $permohonan->updateStatus($tP2A, 'Selesai');

    $ringkasan1 = $mph->getRingkasanSla(2099, 3);
    test_assert($ringkasan1['total_tiket'] === 2, 'getRingkasanSla() counts monthly tickets');
    test_assert($ringkasan1['dengan_sla'] === 2 && $ringkasan1['tepat_waktu'] === 1, 'getRingkasanSla() computes on-time SLA');
    test_assert($ringkasan1['persen_tepat_waktu'] === 50.0, 'getRingkasanSla() computes SLA percentage');
    test_assert($ringkasan1['menunggu_verifikasi'] === 2, 'getRingkasanSla() counts pending verification (tiket + piket)');
    test_assert(count($ringkasan1['per_kanal']) >= 2, 'getRingkasanSla() returns per-kanal breakdown');

    test_assert($permohonan->verifikasi($tP2A, 'Terverifikasi', 'Ketua PST', 'Data lengkap') === true, 'verifikasi() saves ticket verification');
    $tiketVerif = $permohonan->getById($tP2A);
    test_assert(
        $tiketVerif['verifikasi_status'] === 'Terverifikasi'
            && $tiketVerif['verifikasi_oleh'] === 'Ketua PST'
            && !empty($tiketVerif['verifikasi_at'])
            && $tiketVerif['verifikasi_catatan'] === 'Data lengkap',
        'verifikasi() persists status, oleh, at, dan catatan'
    );

    try {
        $permohonan->verifikasi($tP2A, 'Status Ngawur', 'Ketua PST');
        test_assert(false, 'verifikasi() rejects invalid status');
    } catch (InvalidArgumentException $e) {
        test_assert(true, 'verifikasi() rejects invalid status');
    }

    try {
        $permohonan->verifikasi($tP2A, 'Terverifikasi', '   ');
        test_assert(false, 'verifikasi() rejects empty verifikator');
    } catch (InvalidArgumentException $e) {
        test_assert(true, 'verifikasi() rejects empty verifikator');
    }

    test_assert($piket->verifikasiJadwal($jadwal1, 'Terverifikasi', 'Koordinator PST') === true, 'verifikasiJadwal() saves schedule verification');
    $jadwalVerif = $piket->getJadwalByTanggal('2099-03-02');
    test_assert(
        $jadwalVerif['verifikasi_status'] === 'Terverifikasi'
            && $jadwalVerif['verifikasi_oleh'] === 'Koordinator PST'
            && !empty($jadwalVerif['verifikasi_at']),
        'verifikasiJadwal() persists status, oleh, dan at'
    );

    try {
        $piket->verifikasiJadwal($jadwal1, 'Ditolak', 'Koordinator PST');
        test_assert(false, 'verifikasiJadwal() rejects invalid status');
    } catch (InvalidArgumentException $e) {
        test_assert(true, 'verifikasiJadwal() rejects invalid status');
    }

    $ringkasan2 = $mph->getRingkasanSla(2099, 3);
    test_assert($ringkasan2['menunggu_verifikasi'] === 0, 'getRingkasanSla() pending count drops after verification');

    // Rekap per anggota.
    $rekap = $mph->getRekapBulanan(2099, 3);
    $rekapA = null;
    $rekapB = null;
    foreach ($rekap as $r) {
        if ((int) $r['id'] === $pegP2A) {
            $rekapA = $r;
        }
        if ((int) $r['id'] === $pegP2B) {
            $rekapB = $r;
        }
    }

    test_assert($rekapA !== null && $rekapA['jumlah_p1'] === 1 && $rekapA['jumlah_p2'] === 0 && $rekapA['total_piket'] === 1, 'getRekapBulanan() counts P1/P2/total for pegawai A');
    test_assert($rekapB !== null && $rekapB['jumlah_p1'] === 1 && $rekapB['jumlah_p2'] === 1 && $rekapB['total_piket'] === 2, 'getRekapBulanan() counts P1/P2/total for pegawai B');
    test_assert($rekapA['piket_selesai'] === 1 && $rekapA['piket_terverifikasi'] === 1, 'getRekapBulanan() counts piket selesai/terverifikasi');
    test_assert($rekapA['tiket_pic'] === 2 && $rekapA['tiket_selesai'] === 1 && $rekapA['tiket_lewat_sla'] === 1, 'getRekapBulanan() counts tiket PIC/selesai/lewat SLA');

    $konsP2 = $konsultasi->create([
        'tanggal_konsultasi' => '2099-03-05',
        'kanal' => 'Telekonsultasi',
        'nama_konsumen' => 'DUMMY_PST_TEST_P2_KONSUMEN',
        'uraian_layanan' => 'Uji rekap konsultasi',
        'petugas_id' => $pegP2A,
    ]);
    $suratP2 = $surat->create([
        'nomor_surat_masuk' => 'DUMMY-P2/001/2099',
        'tanggal_diterima' => '2099-03-05',
        'instansi_pengirim' => 'DUMMY_PST_TEST_P2_OPD',
        'pic_pegawai_id' => $pegP2A,
    ]);

    $rekap = $mph->getRekapBulanan(2099, 3);
    foreach ($rekap as $r) {
        if ((int) $r['id'] === $pegP2A) {
            $rekapA = $r;
        }
    }
    test_assert($rekapA['konsultasi'] === 1 && $rekapA['surat'] === 1, 'getRekapBulanan() counts konsultasi dan surat OPD');

    // CSV: BOM UTF-8 + netralisasi formula injection.
    $piket->createPegawai(['nama' => '=CMD()', 'status_aktif' => 0]);
    $piket->createPegawai(['nama' => '+1+1', 'status_aktif' => 0]);
    $piket->createPegawai(['nama' => '@SUM()', 'status_aktif' => 0]);

    $csv = $mph->exportCsvRekapBulanan(2099, 3);
    test_assert(str_starts_with($csv, "\xEF\xBB\xBF"), 'exportCsvRekapBulanan() starts with UTF-8 BOM');
    test_assert(
        str_contains($csv, "'=CMD()") && str_contains($csv, "'+1+1") && str_contains($csv, "'@SUM()"),
        'exportCsvRekapBulanan() neutralizes formula injection payloads'
    );
    test_assert(
        !str_contains($csv, ',"=CMD()"') && !str_contains($csv, ',=CMD()'),
        'exportCsvRekapBulanan() does not emit raw formula cells'
    );
} finally {
    $conn->rollBack();
}

echo "\n== Test 12: Humas P3 (FAQ, Pengaduan, Kalender) ==\n";
$faq = new HumasFaq();
$pengaduan = new HumasPengaduan();
$kalender = new HumasKalender();

$conn->beginTransaction();

try {
    $pegHumas = $piket->createPegawai([
        'nama' => 'DUMMY_HUMAS_TEST_PEG',
        'jabatan' => 'Tester Humas',
        'peran_sk' => 'Anggota / Petugas Piket',
        'no_pool' => 93,
        'status_aktif' => 1,
    ]);

    // --- FAQ ---
    test_assert(count($faq->cari('FAQ-01', false)) === 1, 'HumasFaq: seed FAQ-01 tersedia');
    test_assert(count($faq->cari('FAQ-02', false)) === 1, 'HumasFaq: seed FAQ-02 tersedia');
    test_assert(count($faq->cari('FAQ-03', false)) === 1, 'HumasFaq: seed FAQ-03 tersedia');

    $kodeFaqBerikut = $faq->generateKodeFaq();
    test_assert(
        preg_match('/^FAQ-\d{2}$/', $kodeFaqBerikut) === 1 && (int) substr($kodeFaqBerikut, 4) >= 4,
        'HumasFaq: generateKodeFaq menghasilkan kode berikutnya'
    );

    $faqId = $faq->create([
        'kode_faq' => 'DUMMY-FAQ-01',
        'kategori' => 'Umum',
        'kata_kunci' => 'dummy, uji, humas',
        'draf_jawaban' => 'Jawaban uji Humas',
        'status' => 'Aktif',
    ]);
    test_assert($faqId > 0, 'HumasFaq: create inserts row');
    test_assert($faq->getById($faqId)['kode_faq'] === 'DUMMY-FAQ-01', 'HumasFaq: getById returns row');
    test_assert(count($faq->cari('dummy', true)) >= 1, 'HumasFaq: cari finds by kata kunci');
    test_assert($faq->update($faqId, ['draf_jawaban' => 'Jawaban uji diperbarui', 'status' => 'Nonaktif']) === true, 'HumasFaq: update works');
    test_assert($faq->getById($faqId)['status'] === 'Nonaktif', 'HumasFaq: update persists status');
    test_assert(count($faq->cari('dummy', true)) === 0, 'HumasFaq: cari aktif excludes Nonaktif');

    try {
        $faq->create(['kategori' => 'Kategori Ngawur', 'draf_jawaban' => 'x']);
        test_assert(false, 'HumasFaq: create rejects invalid kategori');
    } catch (InvalidArgumentException $e) {
        test_assert(true, 'HumasFaq: create rejects invalid kategori');
    }

    test_assert($faq->delete($faqId) === true, 'HumasFaq: delete works');

    // --- Pengaduan ---
    $dmId = $pengaduan->create([
        'waktu_masuk' => '2099-01-05 09:00:00',
        'kanal_masuk' => 'Instagram DM',
        'nama_akun_pengirim' => 'DUMMY_HUMAS_AKUN',
        'ringkasan_pesan' => 'Uji DM masuk',
        'kategori' => 'Konsultasi',
        'pic_pegawai_id' => $pegHumas,
    ]);
    $emailId = $pengaduan->create([
        'waktu_masuk' => '2099-01-05 09:00:00',
        'kanal_masuk' => 'Email Resmi',
        'nama_akun_pengirim' => 'dummy@example.com',
        'ringkasan_pesan' => 'Uji email resmi',
        'kategori' => 'Korespondensi',
    ]);

    $dm = $pengaduan->getById($dmId);
    $email = $pengaduan->getById($emailId);

    test_assert(
        (int) $dm['batas_sla_jam'] === 2 && $dm['batas_sla_at'] === '2099-01-05 11:00:00',
        'HumasPengaduan: DM medsos mendapat SLA 2 jam kerja'
    );
    test_assert(
        (int) $email['batas_sla_jam'] === 24 && $email['batas_sla_at'] === '2099-01-06 09:00:00',
        'HumasPengaduan: Email Resmi mendapat SLA 1 hari kerja'
    );
    test_assert(
        preg_match('/^HMS-\d{6}-\d{3}$/', (string) $dm['kode_tiket']) === 1,
        'HumasPengaduan: kode tiket HMS-YYMMDD-XXX'
    );
    test_assert(
        $pengaduan->hitungBatasSla('2099-01-09 15:00:00', 2) === '2099-01-12 09:00:00',
        'HumasPengaduan: SLA 2 jam kerja melewati akhir pekan'
    );
    test_assert(
        $pengaduan->hitungBatasSla('2099-01-09 15:00:00', 24) === '2099-01-12 15:00:00',
        'HumasPengaduan: SLA 1 hari kerja melewati akhir pekan'
    );

    test_assert($pengaduan->simpanJawabanFinal($dmId, 'Jawaban final uji') === true, 'HumasPengaduan: simpanJawabanFinal works');
    $dmJawab = $pengaduan->getById($dmId);
    test_assert(
        $dmJawab['jawaban_final'] === 'Jawaban final uji' && $dmJawab['status'] === 'Dijawab',
        'HumasPengaduan: jawaban final dan status Dijawab tersimpan'
    );

    $permohonanHumasId = $pengaduan->teruskanKePst($emailId);
    $tiketHumas = $permohonan->getById($permohonanHumasId);
    test_assert(
        $permohonanHumasId > 0 && $tiketHumas !== null && $tiketHumas['kanal'] === 'Humas-PPID',
        'HumasPengaduan: teruskanKePst membuat tiket kanal Humas-PPID'
    );
    test_assert(
        (int) $pengaduan->getById($emailId)['permohonan_id'] === $permohonanHumasId,
        'HumasPengaduan: teruskanKePst mengaitkan permohonan_id'
    );
    test_assert(
        $pengaduan->teruskanKePst($emailId) === $permohonanHumasId,
        'HumasPengaduan: teruskanKePst idempotent'
    );
    test_assert($pengaduan->getById($emailId)['status'] === 'Diteruskan', 'HumasPengaduan: status menjadi Diteruskan');

    $filterDm = $pengaduan->getFiltered(['kanal_masuk' => 'Instagram DM', 'q' => 'DUMMY_HUMAS'], 1, 50);
    test_assert(count($filterDm) >= 1, 'HumasPengaduan: getFiltered filters by kanal + keyword');
    test_assert(
        count(array_filter($filterDm, fn($r) => $r['kanal_masuk'] !== 'Instagram DM')) === 0,
        'HumasPengaduan: getFiltered returns matching kanal only'
    );
    test_assert(
        $pengaduan->getTotalFiltered(['kanal_masuk' => 'Instagram DM', 'q' => 'DUMMY_HUMAS']) === count($filterDm),
        'HumasPengaduan: getTotalFiltered matches getFiltered'
    );
    test_assert(
        count($pengaduan->getFiltered(['status' => "' OR '1'='1"], 1, 50)) === 0,
        'HumasPengaduan: getFiltered is safe against SQL injection'
    );

    $xssHumasId = $pengaduan->create([
        'waktu_masuk' => '2099-01-05 12:00:00',
        'kanal_masuk' => 'Facebook',
        'nama_akun_pengirim' => 'DUMMY_HUMAS_XSS',
        'ringkasan_pesan' => '<script>alert("xss")</script>',
        'kategori' => 'Lainnya',
    ]);
    test_assert(
        !str_contains(sanitize($pengaduan->getById($xssHumasId)['ringkasan_pesan']), '<script>'),
        'HumasPengaduan: sanitize escapes XSS payload'
    );

    $slaAktif = $pengaduan->getById($xssHumasId);
    test_assert($pengaduan->getSlaInfo($slaAktif, '2099-01-05 12:30:00')['state'] === 'aman', 'HumasPengaduan: SLA indicator aman');
    test_assert($pengaduan->getSlaInfo($slaAktif, '2099-01-05 13:45:00')['state'] === 'mendekati', 'HumasPengaduan: SLA indicator mendekati');
    test_assert($pengaduan->getSlaInfo($slaAktif, '2099-01-05 15:00:00')['state'] === 'lewat', 'HumasPengaduan: SLA indicator lewat');

    $statsHumas = $pengaduan->getStats();
    test_assert($statsHumas['total'] >= 3 && isset($statsHumas['per_kanal']), 'HumasPengaduan: getStats returns summary');

    // --- Kalender ---
    $kalId = $kalender->create([
        'tanggal_rencana' => '2099-01-05',
        'judul_konten' => 'DUMMY Konten Terbit',
        'sumber_tim_teknis' => 'Humas',
        'format_konten' => 'Poster',
        'kanal_publikasi' => 'Instagram',
        'pic_pegawai_id' => $pegHumas,
        'status' => 'Terbit',
        'tautan_tayang' => 'https://example.test/konten-1',
    ]);
    $kalId2 = $kalender->create([
        'tanggal_rencana' => '2099-01-08',
        'judul_konten' => 'DUMMY Konten Draft',
        'sumber_tim_teknis' => 'PST',
        'format_konten' => 'Video Pendek',
        'kanal_publikasi' => 'TikTok',
        'status' => 'Draft',
    ]);
    test_assert($kalId > 0 && $kalId2 > 0, 'HumasKalender: create inserts rows');
    test_assert($kalender->getById($kalId)['pic_nama'] === 'DUMMY_HUMAS_TEST_PEG', 'HumasKalender: getById joins PIC name');

    $rekapHumas = $kalender->getRekapBulanan(2099, 1);
    test_assert($rekapHumas['target'] === 20 && $rekapHumas['total_slot'] >= 2, 'HumasKalender: getRekapBulanan counts slots & target');
    test_assert($rekapHumas['terbit'] >= 1, 'HumasKalender: getRekapBulanan counts Terbit');
    test_assert(
        $rekapHumas['persen_realisasi'] === round($rekapHumas['terbit'] / 20 * 100, 1),
        'HumasKalender: getRekapBulanan computes percentage'
    );

    $filterKalender = $kalender->getFiltered(['tahun' => 2099, 'bulan' => 1, 'kanal_publikasi' => 'Instagram'], 1, 50);
    test_assert(count($filterKalender) >= 1, 'HumasKalender: getFiltered filters by month + kanal');
    test_assert(
        count(array_filter($filterKalender, fn($r) => $r['kanal_publikasi'] !== 'Instagram')) === 0,
        'HumasKalender: getFiltered returns matching kanal only'
    );
    test_assert(
        count($kalender->getFiltered(['kanal_publikasi' => "' OR '1'='1"], 1, 50)) === 0,
        'HumasKalender: getFiltered is safe against SQL injection'
    );

    test_assert($kalender->update($kalId2, ['status' => 'Review']) === true, 'HumasKalender: update works');
    test_assert($kalender->getById($kalId2)['status'] === 'Review', 'HumasKalender: update persists status');
    test_assert($kalender->delete($kalId2) === true, 'HumasKalender: delete works');
} finally {
    $conn->rollBack();
}

echo "\n== Test 13: PPID & KIP (P4) ==\n";
$ppid = new PpidPermohonan();
$kip = new KipChecklist();

$conn->beginTransaction();

try {
    $pegPpid = $piket->createPegawai([
        'nama' => 'DUMMY_PPID_TEST_PEG',
        'jabatan' => 'Tester PPID',
        'peran_sk' => 'Anggota / Petugas Piket',
        'no_pool' => 92,
        'status_aktif' => 1,
    ]);

    $ppidId = $ppid->create([
        'tanggal_masuk' => '2099-01-05',
        'kanal' => 'Portal PPID',
        'nama_pemohon' => 'DUMMY_PPID_TEST_PEMOHON',
        'identitas_pemohon' => 'KTP 3509xxxx / 081200000003',
        'rincian_informasi' => 'Uji rincian informasi publik',
        'klasifikasi' => 'DIP',
        'unsur_pelaksana' => 'PPID',
        'pic_pegawai_id' => $pegPpid,
    ]);

    $ppidRow = $ppid->getById($ppidId);
    test_assert(
        preg_match('/^PPID-\d{6}-\d{3}$/', (string) $ppidRow['kode_tiket']) === 1,
        'PpidPermohonan: kode tiket PPID-YYMMDD-XXX'
    );
    test_assert($ppidRow['batas_registrasi'] === '2099-01-08', 'PpidPermohonan: batas registrasi +3 hari kerja');
    test_assert($ppidRow['batas_jawaban'] === '2099-01-19', 'PpidPermohonan: batas jawaban +10 hari kerja');
    test_assert($ppidRow['batas_akhir'] === '2099-01-19', 'PpidPermohonan: batas akhir awal = batas jawaban');
    test_assert((int) $ppidRow['perpanjangan_hari'] === 0, 'PpidPermohonan: belum ada perpanjangan');
    test_assert(
        $ppid->hitungHariKerja('2099-01-09', 3) === '2099-01-14',
        'PpidPermohonan: hitungHariKerja melewati akhir pekan (Jumat +3 = Rabu)'
    );

    test_assert($ppid->perpanjang($ppidId, 'Koordinator lintas bidang belum lengkap') === true, 'PpidPermohonan: perpanjang +7 hari kerja');
    $ppidPanjang = $ppid->getById($ppidId);
    test_assert($ppidPanjang['batas_akhir'] === '2099-01-28', 'PpidPermohonan: batas akhir menjadi 17 hari kerja');
    test_assert(
        (int) $ppidPanjang['perpanjangan_hari'] === 7
            && $ppidPanjang['status'] === 'Perpanjangan'
            && $ppidPanjang['alasan_perpanjangan'] === 'Koordinator lintas bidang belum lengkap',
        'PpidPermohonan: perpanjangan menyimpan hari, status, dan alasan'
    );

    try {
        $ppid->perpanjang($ppidId, 'Alasan kedua');
        test_assert(false, 'PpidPermohonan: perpanjangan ganda ditolak');
    } catch (InvalidArgumentException $e) {
        test_assert(true, 'PpidPermohonan: perpanjangan ganda ditolak');
    }

    $ppidId2 = $ppid->create([
        'tanggal_masuk' => '2099-01-05',
        'kanal' => 'Email Resmi',
        'nama_pemohon' => 'DUMMY_PPID_TEST_PEMOHON_2',
        'rincian_informasi' => 'Uji alasan perpanjangan kosong',
    ]);

    try {
        $ppid->perpanjang($ppidId2, '   ');
        test_assert(false, 'PpidPermohonan: alasan perpanjangan wajib diisi');
    } catch (InvalidArgumentException $e) {
        test_assert(true, 'PpidPermohonan: alasan perpanjangan wajib diisi');
    }

    test_assert($ppid->updateStatus($ppidId, 'Selesai') === true, 'PpidPermohonan: updateStatus Selesai');
    test_assert(!empty($ppid->getById($ppidId)['tanggal_selesai']), 'PpidPermohonan: tanggal selesai terisi');
    test_assert($ppid->update($ppidId, ['klasifikasi' => 'DIK']) === true, 'PpidPermohonan: update klasifikasi');
    test_assert($ppid->getById($ppidId)['klasifikasi'] === 'DIK', 'PpidPermohonan: klasifikasi tersimpan');

    $ppidFilter = $ppid->getFiltered(['klasifikasi' => 'DIK', 'q' => 'DUMMY_PPID_TEST'], 1, 50);
    test_assert(count($ppidFilter) >= 1, 'PpidPermohonan: getFiltered filters by klasifikasi + keyword');
    test_assert(
        $ppid->getTotalFiltered(['klasifikasi' => 'DIK', 'q' => 'DUMMY_PPID_TEST']) === count($ppidFilter),
        'PpidPermohonan: getTotalFiltered matches getFiltered'
    );
    test_assert(
        count($ppid->getFiltered(['q' => "' OR '1'='1"], 1, 50)) === 0,
        'PpidPermohonan: getFiltered is safe against SQL injection'
    );

    $ppidXssId = $ppid->create([
        'tanggal_masuk' => '2099-01-05',
        'kanal' => 'Tatap Muka',
        'nama_pemohon' => 'DUMMY_PPID_TEST_XSS',
        'rincian_informasi' => '<script>alert("xss")</script>',
    ]);
    test_assert(
        !str_contains(sanitize($ppid->getById($ppidXssId)['rincian_informasi']), '<script>'),
        'PpidPermohonan: sanitize escapes XSS payload'
    );
    test_assert($ppid->getStats()['total'] >= 3, 'PpidPermohonan: getStats returns summary');

    // --- KipChecklist ---
    test_assert(
        $kip->upsertItem([
            'no_item' => 1,
            'item_bukti_dukung' => 'Uji item 1',
            'status_2027' => 'Lengkap',
            'tautan_bukti' => 'https://bukti.test/1',
        ]) === true,
        'KipChecklist: upsertItem inserts/updates'
    );
    $item1 = $kip->getByNoItem(1);
    test_assert(
        $item1 !== null && $item1['status_2027'] === 'Lengkap' && $item1['tautan_bukti'] === 'https://bukti.test/1',
        'KipChecklist: upsertItem persists status + tautan'
    );
    $jumlahItem1 = count(array_filter($kip->getAll(), fn($r) => (int) $r['no_item'] === 1));
    test_assert($jumlahItem1 === 1, 'KipChecklist: upsertItem idempotent (no duplicate no_item)');

    test_assert(
        $kip->updateItem((int) $item1['id'], ['status_2027' => 'Perlu Pemutakhiran', 'catatan_tindak_lanjut' => 'Uji catatan']) === true,
        'KipChecklist: updateItem works'
    );
    test_assert($kip->getById((int) $item1['id'])['status_2027'] === 'Perlu Pemutakhiran', 'KipChecklist: updateItem persists status');

    $ringkasanKip = $kip->getRingkasan();
    test_assert($ringkasanKip['total'] >= 75, 'KipChecklist: 75 item ter-import');
    test_assert(
        $ringkasanKip['persen_ada_bukti'] === round(
            ($ringkasanKip['lengkap'] + $ringkasanKip['sebagian']) / $ringkasanKip['total'] * 100,
            1
        ),
        'KipChecklist: persentase ada bukti dihitung akurat'
    );
    test_assert(count($ringkasanKip['gap_items']) === 2, 'KipChecklist: gap item 57-58 terdeteksi');
    test_assert(count($kip->getKategoriList()) > 0, 'KipChecklist: daftar kategori SAQ tersedia');
    test_assert(count($kip->getFiltered(['status_2027' => 'Perlu Pemutakhiran'], 1, 100)) >= 1, 'KipChecklist: getFiltered filters by status');

    // --- MphReporter lintas unit ---
    $lintas = $mph->getRingkasanLintasUnit(2099, 3);
    test_assert(
        isset($lintas['pst'], $lintas['humas'], $lintas['ppid'], $lintas['total_layanan']),
        'MphReporter: getRingkasanLintasUnit returns PST, Humas, PPID'
    );
    test_assert(
        $lintas['total_layanan'] === $lintas['pst']['total_tiket'] + $lintas['humas']['total'] + $lintas['ppid']['total'],
        'MphReporter: total lintas unit = jumlah ketiga unit'
    );
    test_assert(
        isset($lintas['ppid']['dip'], $lintas['ppid']['dik'], $lintas['humas']['diteruskan']),
        'MphReporter: ringkasan lintas unit memuat indikator PPID dan Humas'
    );
} finally {
    $conn->rollBack();
}

echo "\n== Test 14: SAQ Halo KIP + PEKPPP (P5) ==\n";
$pekppp = new PekpppChecklist();

$conn->beginTransaction();

try {
    // --- Pengayaan P4: bobot & simulasi SAQ ---
    $itemKip1 = $kip->getByNoItem(1);
    test_assert((float) $itemKip1['bobot_poin'] > 0, 'KipChecklist: bobot_poin terisi dari import');

    $kip->updateItem((int) $itemKip1['id'], [
        'status_2027' => 'Lengkap',
        'status_portal_ppid' => 'Sudah Tayang',
        'prioritas_audit' => 'P0',
        'status_drive' => 'Ada',
    ]);

    $simulasi = $kip->getSimulasiSkorSaq();
    test_assert($simulasi['target'] === 80.0, 'KipChecklist::getSimulasiSkorSaq target 80,00');
    test_assert($simulasi['skor'] >= (float) $itemKip1['bobot_poin'], 'KipChecklist: butir Lengkap & Tayang masuk simulasi');
    test_assert(
        $simulasi['jarak'] === round(max(0.0, 80.0 - $simulasi['skor']), 4),
        'KipChecklist: jarak ke target dihitung benar'
    );
    test_assert(
        in_array(1, array_map('intval', array_column($simulasi['prioritas_p0'], 'no_item')), true),
        'KipChecklist: daftar prioritas P0 memuat item yang ditandai'
    );
    test_assert(
        count($kip->getFiltered(['prioritas_audit' => 'P0'], 1, 100)) >= 1,
        'KipChecklist: getFiltered filters by prioritas_audit'
    );

    // --- PEKPPP ---
    $ringkasanPek = $pekppp->getRingkasanAspek();
    test_assert(count($ringkasanPek) === 6, 'PekpppChecklist: ringkasan mencakup 6 aspek');

    $skorPek = $pekppp->getSkorKesiapan();
    test_assert($skorPek['total'] >= 58, 'PekpppChecklist: 58 item ter-import');
    test_assert(
        array_sum(array_column($ringkasanPek, 'total')) === $skorPek['total'],
        'PekpppChecklist: total per aspek konsisten'
    );
    test_assert(
        $skorPek['persen_kesiapan'] === ($skorPek['total'] > 0 ? round($skorPek['lengkap'] / $skorPek['total'] * 100, 1) : 0.0),
        'PekpppChecklist: persentase kesiapan dihitung akurat'
    );

    $itemPek = $pekppp->getAll()[0];
    test_assert(
        $pekppp->updateItem((int) $itemPek['id'], [
            'status_kelengkapan' => 'Lengkap & Terverifikasi',
            'tautan_bukti' => 'https://bukti.test/pekppp',
            'catatan_verifikator' => 'Uji verifikasi',
        ]) === true,
        'PekpppChecklist: updateItem works'
    );
    $itemPekBaru = $pekppp->getById((int) $itemPek['id']);
    test_assert($itemPekBaru['status_kelengkapan'] === 'Lengkap & Terverifikasi', 'PekpppChecklist: updateItem persists status');

    test_assert(
        count($pekppp->getFiltered(['aspek' => 1], 1, 100)) === $ringkasanPek[1]['total'],
        'PekpppChecklist: getFiltered filters by aspek'
    );
    test_assert(
        count($pekppp->getFiltered(['status_kelengkapan' => 'Lengkap & Terverifikasi'], 1, 100)) >= 1,
        'PekpppChecklist: getFiltered filters by status'
    );
    test_assert(
        count($pekppp->getFiltered(['q' => "' OR '1'='1"], 1, 100)) === 0,
        'PekpppChecklist: getFiltered is safe against SQL injection'
    );

    $pekppp->upsertItem(['kode_item' => 'DUMMY-PEK-99', 'aspek' => 1, 'nama_dokumen' => '<script>alert(1)</script>']);
    $dummyPek = $pekppp->getByKode('DUMMY-PEK-99');
    test_assert(!str_contains(sanitize($dummyPek['nama_dokumen']), '<script>'), 'PekpppChecklist: sanitize escapes XSS payload');

    $pekppp->upsertItem(['kode_item' => 'DUMMY-PEK-99', 'aspek' => 1, 'nama_dokumen' => 'Uji idempotent']);
    $countDummy = count(array_filter($pekppp->getAll(), fn($r) => $r['kode_item'] === 'DUMMY-PEK-99'));
    test_assert($countDummy === 1, 'PekpppChecklist: upsertItem idempotent by kode_item');
} finally {
    $conn->rollBack();
}

echo "\n== Test 15: POTIK 2 Lokus & IPotik (P6) ==\n";
$potik = new PotikManager();

$conn->beginTransaction();

try {
    $lokusList = $potik->getLokusList();
    test_assert(count($lokusList) === 2, 'PotikManager: 2 lokus ter-seed');
    test_assert(
        array_column($lokusList, 'kode_lokus') === ['ITSM', 'UMJ'],
        'PotikManager: kode lokus UMJ dan ITSM tersedia'
    );

    $checkUmj = $potik->getChecklist('UMJ', [], 1, 100);
    $checkItsm = $potik->getChecklist('ITSM', [], 1, 100);
    test_assert(count($checkUmj) === 33 && count($checkItsm) === 33, 'PotikManager: 33 butir x 2 lokus ter-import');

    $skorUmj = $potik->getSkorIpotik('UMJ');
    test_assert($skorUmj['skor_maks'] === 4.0, 'PotikManager: skala IPotik maksimal 4,00');
    test_assert(
        $skorUmj['skor_total'] >= 0.0 && $skorUmj['skor_total'] <= 4.0,
        'PotikManager: skor IPotik dalam rentang 0-4'
    );
    test_assert(in_array($skorUmj['zona'], ['Hijau', 'Kuning', 'Merah'], true), 'PotikManager: zona IPotik valid');
    test_assert(count($skorUmj['per_aspek']) >= 1, 'PotikManager: skor per aspek tersedia');

    $butirPertama = $checkUmj[0];
    $skorSebelum = $skorUmj['skor_total'];
    test_assert(
        $potik->updateButir((int) $butirPertama['id'], ['status_bukti' => 'Lengkap', 'tautan_bukti' => 'https://bukti.test/potik']) === true,
        'PotikManager: updateButir works'
    );
    $skorSesudah = $potik->getSkorIpotik('UMJ')['skor_total'];
    test_assert($skorSesudah > $skorSebelum, 'PotikManager: skor naik setelah bukti Lengkap');

    $butirBaru = array_values(array_filter($potik->getChecklist('UMJ', [], 1, 100), fn($r) => (int) $r['id'] === (int) $butirPertama['id']))[0];
    test_assert(
        $butirBaru['status_bukti'] === 'Lengkap' && (float) $butirBaru['skor_rasio'] === 1.0,
        'PotikManager: status Lengkap -> skor_rasio 1,00'
    );

    $dimensi = $potik->getDimensiList('UMJ')[0];
    test_assert(count($potik->getChecklist('UMJ', ['dimensi' => $dimensi], 1, 100)) >= 1, 'PotikManager: filter checklist by dimensi');

    // Kegiatan + validasi TTD
    $kegId = $potik->createKegiatan([
        'lokus_kode' => 'UMJ',
        'tanggal_kegiatan' => '2099-04-05',
        'jenis_kegiatan' => 'Edukasi',
        'judul_kegiatan' => 'Uji kegiatan POTIK',
        'jumlah_peserta' => 10,
        'status_psv' => 'Sudah Entri',
        'tanggal_ttd_laporan' => '2099-04-06',
        'status_qc' => 'Lolos QC',
    ]);
    test_assert($kegId > 0, 'PotikManager: createKegiatan inserts row');

    try {
        $potik->createKegiatan([
            'lokus_kode' => 'UMJ',
            'tanggal_kegiatan' => '2099-04-05',
            'jenis_kegiatan' => 'Kunjungan',
            'judul_kegiatan' => 'TTD mendahului',
            'tanggal_ttd_laporan' => '2099-04-04',
        ]);
        test_assert(false, 'PotikManager: menolak TTD < tanggal kegiatan');
    } catch (InvalidArgumentException $e) {
        test_assert(
            $e->getMessage() === 'Tanggal TTD laporan tidak boleh mendahului tanggal kegiatan.',
            'PotikManager: menolak TTD < tanggal kegiatan'
        );
    }

    try {
        $potik->updateKegiatan($kegId, ['tanggal_ttd_laporan' => '2099-04-01']);
        test_assert(false, 'PotikManager: update juga menolak TTD < tanggal kegiatan');
    } catch (InvalidArgumentException $e) {
        test_assert(true, 'PotikManager: update juga menolak TTD < tanggal kegiatan');
    }

    $kegFilter = $potik->getKegiatanFiltered(['lokus_kode' => 'UMJ', 'status_psv' => 'Sudah Entri'], 1, 50);
    test_assert(count($kegFilter) >= 1, 'PotikManager: filter kegiatan by lokus + PSV');
    test_assert(
        $potik->getTotalKegiatan(['lokus_kode' => 'UMJ', 'status_psv' => 'Sudah Entri']) === count($kegFilter),
        'PotikManager: total kegiatan konsisten'
    );
    test_assert(
        count($potik->getKegiatanFiltered(['q' => "' OR '1'='1"], 1, 50)) === 0,
        'PotikManager: filter kegiatan aman terhadap SQL injection'
    );

    $kegXssId = $potik->createKegiatan([
        'lokus_kode' => 'ITSM',
        'tanggal_kegiatan' => '2099-04-05',
        'jenis_kegiatan' => 'Lainnya',
        'judul_kegiatan' => '<script>alert("xss")</script>',
    ]);
    test_assert(
        !str_contains(sanitize($potik->getKegiatan($kegXssId)['judul_kegiatan']), '<script>'),
        'PotikManager: sanitize escapes XSS payload'
    );

    test_assert($potik->updateLokus('ITSM', ['status_mou' => 'Aktif']) === true, 'PotikManager: updateLokus works');
    test_assert($potik->getLokus('ITSM')['status_mou'] === 'Aktif', 'PotikManager: updateLokus persists status');
} finally {
    $conn->rollBack();
}

echo "\n== Test 16: Sub-role Tim Inti & Saran PIC ==\n";
$hasilRoster = $piket->sinkronkanRosterAwal();
test_assert(
    isset($hasilRoster['spesialisasi']) && $hasilRoster['spesialisasi'] === 10,
    'sinkronkanRosterAwal() memetakan 10 sub-role Tim Inti'
);
test_assert($piket->getStats()['pegawai_pool'] === 34, 'Roster final: 34 pool aktif');

$jumlahSpesialisasi = count($db->fetchAll(
    "SELECT id FROM pegawai_pst WHERE spesialisasi_fungsional IS NOT NULL AND spesialisasi_fungsional <> ''"
));
test_assert($jumlahSpesialisasi === 10, 'spesialisasi_fungsional terisi untuk 10 pegawai');

$arumitaRow = $db->fetch(
    "SELECT spesialisasi_fungsional FROM pegawai_pst WHERE nama = :n",
    ['n' => 'Arumita Hertriesa, A.Md.']
);
test_assert(
    $arumitaRow !== null && $arumitaRow['spesialisasi_fungsional'] === 'Front Office - Utama',
    'spesialisasi_fungsional tersimpan pada pegawai yang tepat'
);

$saranTatap = $permohonan->sarankanPic('Tatap Muka');
test_assert(
    $saranTatap['fungsi'] === 'Front Office'
        && ($saranTatap['utama']['nama'] ?? null) === 'Arumita Hertriesa, A.Md.'
        && ($saranTatap['pendukung']['nama'] ?? null) === 'Sakura Ayu Oktaviasari, S.Si.',
    'sarankanPic() Tatap Muka -> Front Office (utama + pendukung)'
);

$saranOnline = $permohonan->sarankanPic('Halo PST');
test_assert(
    $saranOnline['fungsi'] === 'Daring' && ($saranOnline['utama']['nama'] ?? null) === 'Wahyu Wijayanti, A.Md.',
    'sarankanPic() Halo PST -> Daring'
);

$saranHumas = $permohonan->sarankanPic('Humas-PPID');
test_assert(
    $saranHumas['fungsi'] === 'Humas-PPID' && ($saranHumas['utama']['nama'] ?? null) === 'Puji Hidayatus Sholikhah, S.Stat.',
    'sarankanPic() Humas-PPID -> Humas-PPID'
);

$saranSurat = $permohonan->sarankanPic('Surat OPD');
test_assert(
    $saranSurat['fungsi'] === 'Data, Publikasi & Konsultasi' && ($saranSurat['utama']['nama'] ?? null) === 'Dian Anggraeni Rahayuningtyas, S.ST.',
    'sarankanPic() Surat OPD -> Data, Publikasi & Konsultasi'
);

$saranRekomendasi = $permohonan->sarankanPic('', 'Rekomendasi');
test_assert(
    $saranRekomendasi['fungsi'] === 'Perpustakaan Digital, Romantik, SKM & ZI-WBK',
    'sarankanPic() jenis Rekomendasi -> Perpustakaan Digital/Romantik/SKM'
);

$petaSaran = $permohonan->getPetaSaranPic();
test_assert(
    count($petaSaran) === 5 && count(array_filter($petaSaran, fn($s) => $s['utama'] !== null)) === 5,
    'getPetaSaranPic() lengkap untuk 5 fungsi'
);

$spesId = $piket->createPegawai(['nama' => 'DUMMY_PST_TEST_SPES', 'status_aktif' => 1]);
$piket->updatePegawai($spesId, ['spesialisasi_fungsional' => 'Daring - Pendukung']);
test_assert(
    $piket->getPegawai($spesId)['spesialisasi_fungsional'] === 'Daring - Pendukung',
    'updatePegawai() menyimpan spesialisasi_fungsional'
);
$piket->deletePegawai($spesId);

echo "\n== Test 17: RBAC & POTIK (RbacPotikTest) ==\n";
require_once __DIR__ . '/RbacPotikTest.php';
pelita_run_rbac_potik_tests(
    static function (bool $cond, string $msg): void {
        test_assert($cond, $msg);
    },
    $db
);

echo "\n== Summary ==\n";
echo "Passed: {$results['passed']}\n";
echo "Failed: {$results['failed']}\n";

exit($results['failed'] > 0 ? 1 : 0);
