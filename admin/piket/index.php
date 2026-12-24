<?php
/**
 * PELITA - Admin Jadwal Piket PST
 * Kelola pool pegawai PST dan jadwal piket harian P1/P2.
 * @version 1.0.0
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/PiketPst.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/csrf.php';

require_login();
$currentModule = 'pst';
require_module_role('pst');

$piket = new PiketPst();

// ------------------------------------------------------------------
// Aksi POST (PRG)
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $_SESSION['flash_error'] = 'Sesi telah berakhir. Silakan coba lagi.';
        redirect('admin/piket/');
    }

    if (!can_mutate_module('pst')) {
        $_SESSION['flash_error'] = 'Akun Anda hanya memiliki akses baca (viewer) pada modul ini.';
        redirect('admin/piket/');
    }

    $aksiPost = (string) ($_POST['aksi'] ?? '');
    if (module_role('pst') === 'anggota' && (str_contains($aksiPost, 'hapus') || str_contains($aksiPost, 'delete'))) {
        $_SESSION['flash_error'] = 'Penghapusan data hanya untuk Admin modul ini. Hubungi Admin/Super Admin.';
        redirect('admin/piket/');
    }

    $aksi = $_POST['aksi'] ?? '';

    try {
        switch ($aksi) {
            case 'tambah_pegawai':
                $piket->createPegawai([
                    'nama' => $_POST['nama'] ?? '',
                    'nip' => $_POST['nip'] ?? null,
                    'jabatan' => $_POST['jabatan'] ?? null,
                    'peran_sk' => $_POST['peran_sk'] ?? 'Anggota / Petugas Piket',
                    'no_pool' => $_POST['no_pool'] ?? null,
                    'status_aktif' => $_POST['status_aktif'] ?? 1,
                    'catatan' => $_POST['catatan'] ?? null,
                    'spesialisasi_fungsional' => $_POST['spesialisasi_fungsional'] ?? null,
                ]);
                $_SESSION['flash_success'] = 'Pegawai PST berhasil ditambahkan.';
                break;

            case 'update_pegawai':
                $piket->updatePegawai((int) ($_POST['id'] ?? 0), [
                    'nama' => $_POST['nama'] ?? '',
                    'nip' => $_POST['nip'] ?? null,
                    'jabatan' => $_POST['jabatan'] ?? null,
                    'peran_sk' => $_POST['peran_sk'] ?? 'Anggota / Petugas Piket',
                    'no_pool' => $_POST['no_pool'] ?? null,
                    'status_aktif' => $_POST['status_aktif'] ?? 0,
                    'catatan' => $_POST['catatan'] ?? null,
                    'spesialisasi_fungsional' => $_POST['spesialisasi_fungsional'] ?? null,
                ]);
                $_SESSION['flash_success'] = 'Data pegawai PST berhasil diperbarui.';
                break;

            case 'hapus_pegawai':
                if ($piket->deletePegawai((int) ($_POST['id'] ?? 0))) {
                    $_SESSION['flash_success'] = 'Pegawai PST berhasil dihapus.';
                } else {
                    $_SESSION['flash_error'] = 'Pegawai tidak bisa dihapus karena masih dipakai pada jadwal/permohonan. Nonaktifkan saja.';
                }
                break;

            case 'simpan_jadwal':
                $tanggal = $_POST['tanggal'] ?? '';
                $p1 = (int) ($_POST['p1_pegawai_id'] ?? 0);
                $p2Raw = $_POST['p2_pegawai_id'] ?? '';
                $p2 = $p2Raw === '' ? null : (int) $p2Raw;
                $piket->simpanJadwal(
                    $tanggal,
                    $p1,
                    $p2,
                    $_POST['status'] ?? 'terjadwal',
                    $_POST['catatan'] ?? null
                );
                $_SESSION['flash_success'] = 'Jadwal piket berhasil disimpan.';
                break;

            case 'tukar_jadwal':
                $tanggal = $_POST['tanggal'] ?? '';
                if ($piket->tukarPetugas($tanggal)) {
                    $_SESSION['flash_success'] = 'Petugas P1 dan P2 berhasil ditukar.';
                } else {
                    $_SESSION['flash_error'] = 'Jadwal tidak ditemukan atau belum ada P2 untuk ditukar.';
                }
                break;

            case 'hapus_jadwal':
                $piket->hapusJadwal((int) ($_POST['id'] ?? 0));
                $_SESSION['flash_success'] = 'Jadwal piket berhasil dihapus.';
                break;
        }
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }

    redirect('admin/piket/');
}

// ------------------------------------------------------------------
// Data halaman
// ------------------------------------------------------------------
$bulan = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $bulan)) {
    $bulan = date('Y-m');
}
[$tahun, $bulanAngka] = array_map('intval', explode('-', $bulan));

$stats = $piket->getStats($bulan);
$jadwalBulan = $piket->getJadwalByBulan($tahun, $bulanAngka);
$pegawaiList = $piket->getAllPegawai();
$poolPiket = $piket->getPoolPiket();
$spesialisasiOptions = $piket->getSpesialisasiOptions();
$piketHariIni = $piket->getPiketHariIni();
$editPegawai = isset($_GET['edit']) ? $piket->getPegawai((int) $_GET['edit']) : null;

$pageTitle = 'Jadwal Piket PST';

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800"><i class="fa-solid fa-calendar-check text-bps-blue mr-2"></i>Jadwal Piket PST</h1>
            <p class="text-slate-500">Kelola pool pegawai dan jadwal P1 (utama) / P2 (backup &amp; online).</p>
        </div>
        <form method="GET" action="" class="flex items-center gap-2">
            <label for="bulan" class="text-sm font-semibold text-slate-600">Bulan</label>
            <input type="month" id="bulan" name="bulan" value="<?= sanitize($bulan) ?>"
                class="border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
            <button type="submit" class="bg-bps-blue text-white px-4 py-2 rounded-lg hover:bg-bps-dark transition">
                <i class="fa-solid fa-filter mr-1"></i> Tampilkan
            </button>
        </form>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
        <div class="glass-card rounded-xl p-4 border-l-4 border-bps-blue">
            <p class="text-xs text-slate-500 font-semibold uppercase">Total Pegawai</p>
            <p class="text-2xl font-bold text-slate-800"><?= $stats['total_pegawai'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-green-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Aktif</p>
            <p class="text-2xl font-bold text-green-600"><?= $stats['pegawai_aktif'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-se-teal">
            <p class="text-xs text-slate-500 font-semibold uppercase">Pool Piket</p>
            <p class="text-2xl font-bold text-se-teal"><?= $stats['pegawai_pool'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-slate-400">
            <p class="text-xs text-slate-500 font-semibold uppercase">Non-Pool</p>
            <p class="text-2xl font-bold text-slate-600"><?= $stats['pegawai_non_pool'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-se-orange">
            <p class="text-xs text-slate-500 font-semibold uppercase">Jadwal Bulan Ini</p>
            <p class="text-2xl font-bold text-se-orange"><?= $stats['jadwal_bulan_ini'] ?></p>
        </div>
        <div class="glass-card rounded-xl p-4 border-l-4 border-purple-500">
            <p class="text-xs text-slate-500 font-semibold uppercase">Piket Hari Ini</p>
            <p class="text-2xl font-bold text-purple-600"><?= $stats['jadwal_hari_ini'] ? 'Ada' : 'Belum' ?></p>
        </div>
    </div>

    <!-- Piket Hari Ini -->
    <div class="glass-card rounded-2xl p-6 flex flex-col md:flex-row md:items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-bps-blue/10 text-bps-blue flex items-center justify-center shrink-0">
            <i class="fa-solid fa-users text-xl"></i>
        </div>
        <div class="flex-1">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Petugas Piket Hari Ini &middot; <?= format_tanggal($piketHariIni['tanggal'], 'l, d F Y') ?></p>
            <p class="font-semibold text-slate-700"><?= sanitize($piketHariIni['pesan']) ?></p>
        </div>
        <?php if ($piketHariIni['p1']): ?>
            <div class="flex flex-wrap gap-2">
                <span class="px-3 py-1 rounded-full bg-se-orange/10 text-se-orange text-sm font-semibold">P1: <?= sanitize($piketHariIni['p1']['nama']) ?></span>
                <?php if ($piketHariIni['p2']): ?>
                    <span class="px-3 py-1 rounded-full bg-se-teal/10 text-se-teal text-sm font-semibold">P2: <?= sanitize($piketHariIni['p2']['nama']) ?></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Jadwal Bulanan -->
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="p-5 border-b flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <h3 class="font-bold text-slate-700"><i class="fa-solid fa-calendar-days mr-2 text-bps-blue"></i>Jadwal <?= get_nama_bulan($bulanAngka) ?> <?= $tahun ?></h3>
            <span class="text-sm text-slate-500"><?= count($jadwalBulan) ?> jadwal tersimpan</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">P1 Utama</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">P2 Backup / Online</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Catatan</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if (empty($jadwalBulan)): ?>
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                <i class="fa-solid fa-calendar-xmark text-3xl text-gray-300 block mb-2"></i>
                                Belum ada jadwal pada bulan ini
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($jadwalBulan as $row): ?>
                            <?php
                            $statusColor = match ($row['status']) {
                                'selesai' => 'bg-green-100 text-green-700',
                                'libur' => 'bg-slate-200 text-slate-700',
                                default => 'bg-blue-100 text-blue-700',
                            };
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm font-semibold text-slate-700"><?= format_tanggal($row['tanggal'], 'l, d F Y') ?></td>
                                <td class="px-4 py-3 text-sm"><?= sanitize($row['p1_nama'] ?? '-') ?></td>
                                <td class="px-4 py-3 text-sm"><?= sanitize($row['p2_nama'] ?? '-') ?></td>
                                <td class="px-4 py-3"><span class="<?= $statusColor ?> px-2 py-1 rounded-full text-xs font-semibold"><?= ucfirst($row['status']) ?></span></td>
                                <td class="px-4 py-3 text-sm text-slate-500"><?= $row['catatan'] ? sanitize($row['catatan']) : '-' ?></td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-1">
                                        <?php if (!empty($row['p2_pegawai_id'])): ?>
                                            <form method="POST" action="" class="inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="aksi" value="tukar_jadwal">
                                                <input type="hidden" name="tanggal" value="<?= sanitize($row['tanggal']) ?>">
                                                <button type="submit" class="bg-se-teal text-white px-3 py-1 rounded-lg text-xs hover:bg-teal-700 transition" title="Tukar P1/P2">
                                                    <i class="fa-solid fa-right-left"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="POST" action="" class="inline" onsubmit="return confirm('Hapus jadwal ini?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="aksi" value="hapus_jadwal">
                                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                            <button type="submit" class="bg-red-400 text-white px-3 py-1 rounded-lg text-xs hover:bg-red-600 transition" title="Hapus">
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
    </div>

    <!-- Form Jadwal + Form Pegawai -->
    <div class="grid lg:grid-cols-2 gap-6">

        <!-- Form Jadwal -->
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <h3 class="font-bold text-slate-700 mb-4"><i class="fa-solid fa-calendar-plus mr-2 text-se-orange"></i>Tambah / Ubah Jadwal Piket</h3>
            <form method="POST" action="" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="simpan_jadwal">

                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Tanggal <span class="text-red-500">*</span></label>
                    <input type="date" name="tanggal" required value="<?= date('Y-m-d') ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                    <p class="text-xs text-slate-400 mt-1">Bila tanggal sudah ada, jadwal akan diperbarui.</p>
                </div>

                <div class="grid md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">P1 Utama <span class="text-red-500">*</span></label>
                        <select name="p1_pegawai_id" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                            <option value="">-- Pilih Petugas --</option>
                            <?php foreach ($poolPiket as $p): ?>
                                <option value="<?= (int) $p['id'] ?>">#<?= (int) $p['no_pool'] ?> &middot; <?= sanitize($p['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">P2 Backup / Online</label>
                        <select name="p2_pegawai_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                            <option value="">-- Tanpa P2 --</option>
                            <?php foreach ($poolPiket as $p): ?>
                                <option value="<?= (int) $p['id'] ?>">#<?= (int) $p['no_pool'] ?> &middot; <?= sanitize($p['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Status</label>
                        <select name="status" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                            <option value="terjadwal">Terjadwal</option>
                            <option value="selesai">Selesai</option>
                            <option value="libur">Libur</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Catatan</label>
                        <input type="text" name="catatan" placeholder="mis. tukar piket"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                    </div>
                </div>

                <button type="submit" class="w-full bg-bps-blue text-white py-3 rounded-xl font-semibold hover:bg-bps-dark transition">
                    <i class="fa-solid fa-floppy-disk mr-2"></i> Simpan Jadwal
                </button>
            </form>
        </div>

        <!-- Form Pegawai -->
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-slate-700">
                    <i class="fa-solid fa-user-plus mr-2 text-se-teal"></i>
                    <?= $editPegawai ? 'Ubah Pegawai PST' : 'Tambah Pegawai PST' ?>
                </h3>
                <?php if ($editPegawai): ?>
                    <a href="<?= base_url('admin/piket/') ?>" class="text-sm text-slate-500 hover:text-slate-700"><i class="fa-solid fa-xmark mr-1"></i>Batal</a>
                <?php endif; ?>
            </div>

            <form method="POST" action="" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="<?= $editPegawai ? 'update_pegawai' : 'tambah_pegawai' ?>">
                <?php if ($editPegawai): ?>
                    <input type="hidden" name="id" value="<?= (int) $editPegawai['id'] ?>">
                <?php endif; ?>

                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Nama <span class="text-red-500">*</span></label>
                    <input type="text" name="nama" required value="<?= sanitize($editPegawai['nama'] ?? '') ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                </div>

                <div class="grid md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">NIP</label>
                        <input type="text" name="nip" value="<?= sanitize($editPegawai['nip'] ?? '') ?>"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">No. Pool</label>
                        <input type="number" name="no_pool" min="1" value="<?= $editPegawai['no_pool'] ?? '' ?>"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Jabatan</label>
                    <input type="text" name="jabatan" value="<?= sanitize($editPegawai['jabatan'] ?? '') ?>"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                </div>

                <div class="grid md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Peran dalam SK</label>
                        <select name="peran_sk" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                            <?php foreach (PiketPst::PERAN_SK as $peran): ?>
                                <option value="<?= sanitize($peran) ?>" <?= ($editPegawai['peran_sk'] ?? '') === $peran ? 'selected' : '' ?>><?= sanitize($peran) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Status Aktif</label>
                        <select name="status_aktif" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                            <option value="1" <?= (int) ($editPegawai['status_aktif'] ?? 1) === 1 ? 'selected' : '' ?>>Aktif</option>
                            <option value="0" <?= (int) ($editPegawai['status_aktif'] ?? 1) === 0 ? 'selected' : '' ?>>Nonaktif (sakit/cuti)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Catatan</label>
                    <input type="text" name="catatan" value="<?= sanitize($editPegawai['catatan'] ?? '') ?>" placeholder="mis. sakit, cuti, di luar pool"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Sub-Role Tim Inti</label>
                    <select name="spesialisasi_fungsional" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-bps-blue">
                        <option value="">- Bukan sub-role Tim Inti -</option>
                        <?php foreach ($spesialisasiOptions as $opsi): ?>
                            <option value="<?= sanitize($opsi) ?>" <?= ($editPegawai['spesialisasi_fungsional'] ?? '') === $opsi ? 'selected' : '' ?>><?= sanitize($opsi) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="w-full bg-se-teal text-white py-3 rounded-xl font-semibold hover:bg-teal-700 transition">
                    <i class="fa-solid fa-floppy-disk mr-2"></i> <?= $editPegawai ? 'Perbarui Pegawai' : 'Tambah Pegawai' ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Daftar Pegawai -->
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="p-5 border-b flex items-center justify-between">
            <h3 class="font-bold text-slate-700"><i class="fa-solid fa-users mr-2 text-bps-blue"></i>Pool Pegawai PST</h3>
            <span class="text-sm text-slate-500"><?= count($pegawaiList) ?> pegawai</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">No Pool</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama / Jabatan</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Peran SK</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Catatan</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if (empty($pegawaiList)): ?>
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-500">Belum ada pegawai. Jalankan seed atau tambahkan manual.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($pegawaiList as $p): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm font-bold text-slate-700"><?= $p['no_pool'] !== null ? '#' . (int) $p['no_pool'] : '-' ?></td>
                                <td class="px-4 py-3 text-sm">
                                    <div class="font-semibold text-slate-800"><?= sanitize($p['nama']) ?></div>
                                    <div class="text-xs text-slate-500"><?= sanitize($p['jabatan'] ?? '-') ?><?= !empty($p['nip']) ? ' &middot; NIP ' . sanitize($p['nip']) : '' ?></div>
                                    <?php if (!empty($p['spesialisasi_fungsional'])): ?>
                                        <div class="mt-1">
                                            <span class="bg-se-teal/10 text-se-teal px-2 py-0.5 rounded-full text-[10px] font-semibold">
                                                <i class="fa-solid fa-user-tag mr-1"></i><?= sanitize($p['spesialisasi_fungsional']) ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <span class="bg-bps-blue/10 text-bps-blue px-2 py-1 rounded-full font-semibold"><?= sanitize($p['peran_sk']) ?></span>
                                </td>
                                <td class="px-4 py-3">
                                    <?php if ((int) $p['status_aktif'] === 1): ?>
                                        <span class="bg-green-100 text-green-700 px-2 py-1 rounded-full text-xs font-semibold">Aktif</span>
                                    <?php else: ?>
                                        <span class="bg-red-100 text-red-700 px-2 py-1 rounded-full text-xs font-semibold">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-500 max-w-[220px]"><?= $p['catatan'] ? sanitize($p['catatan']) : '-' ?></td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-1">
                                        <a href="?bulan=<?= sanitize($bulan) ?>&edit=<?= (int) $p['id'] ?>"
                                            class="bg-bps-blue text-white px-3 py-1 rounded-lg text-xs hover:bg-bps-dark transition" title="Edit">
                                            <i class="fa-solid fa-pen"></i>
                                        </a>
                                        <form method="POST" action="" class="inline" onsubmit="return confirm('Hapus pegawai ini?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="aksi" value="hapus_pegawai">
                                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                            <button type="submit" class="bg-red-400 text-white px-3 py-1 rounded-lg text-xs hover:bg-red-600 transition" title="Hapus">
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
    </div>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
