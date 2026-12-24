<?php
/**
 * PELITA - Cetak Laporan Layanan Konsultasi Statistik PST
 * Halaman siap cetak / Save as PDF.
 * @version 1.0.0
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/LampiranUploader.php';
require_once CLASSES_PATH . '/KonsultasiCatatan.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';

require_login();
$currentModule = 'pst';
require_module_role('pst');

$id = (int) ($_GET['id'] ?? 0);
$konsultasi = new KonsultasiCatatan();
$row = $id > 0 ? $konsultasi->getForPrint($id) : null;

if ($row === null) {
    http_response_code(404);
    echo 'Catatan konsultasi tidak ditemukan.';
    exit;
}

$petugasNama = $row['petugas_nama'] ?: ($row['nama_petugas'] ?: '-');
$petugasJabatan = $row['petugas_jabatan'] ?: '-';
$petugasNip = $row['petugas_nip'] ?? '';
$lampiranExt = strtolower((string) ($row['lampiran_ext'] ?? ''));
$isImage = in_array($lampiranExt, ['jpg', 'jpeg', 'png'], true);
$lampiranUrl = !empty($row['lampiran_url']) ? base_url($row['lampiran_url']) : null;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Konsultasi <?= sanitize($row['kode_catatan']) ?> - <?= APP_NAME ?></title>
    <style>
        @page {
            size: A4;
            margin: 18mm 16mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: "Times New Roman", Times, serif;
            color: #111;
            font-size: 12pt;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }

        .kop {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 10px;
            margin-bottom: 6px;
        }

        .kop .instansi {
            font-size: 15pt;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .kop .alamat {
            font-size: 9.5pt;
        }

        .judul {
            text-align: center;
            font-weight: bold;
            font-size: 13pt;
            text-decoration: underline;
            margin: 18px 0 2px;
            text-transform: uppercase;
        }

        .subjudul {
            text-align: center;
            font-size: 11pt;
            margin-bottom: 18px;
        }

        table {
            border-collapse: collapse;
        }

        table.identitas {
            width: 100%;
            margin-bottom: 14px;
        }

        table.identitas td {
            padding: 3px 6px;
            vertical-align: top;
        }

        table.identitas td:first-child {
            width: 30%;
            font-weight: bold;
        }

        table.identitas td:nth-child(2) {
            width: 2%;
        }

        .section {
            margin-top: 14px;
        }

        .section h3 {
            font-size: 11.5pt;
            margin: 0 0 4px;
            text-transform: uppercase;
        }

        .box {
            border: 1px solid #777;
            padding: 10px;
            min-height: 42px;
            white-space: pre-wrap;
            text-align: justify;
        }

        .ttd {
            width: 100%;
            margin-top: 36px;
        }

        .ttd td {
            width: 50%;
            vertical-align: top;
        }

        .ttd .kanan {
            text-align: center;
        }

        .ttd .nama {
            font-weight: bold;
            text-decoration: underline;
            margin-top: 64px;
        }

        .lampiran img {
            max-width: 100%;
            max-height: 160mm;
            border: 1px solid #ccc;
        }

        .small {
            font-size: 9.5pt;
            color: #444;
        }

        .no-print {
            position: fixed;
            top: 12px;
            right: 12px;
            display: flex;
            gap: 8px;
            font-family: Arial, sans-serif;
        }

        .no-print a,
        .no-print button {
            background: #003D7A;
            color: #fff;
            border: 0;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
        }

        .no-print a {
            background: #64748b;
        }

        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body>

    <div class="no-print">
        <a href="<?= base_url('admin/konsultasi/') ?>">&larr; Kembali</a>
        <button onclick="window.print()">Cetak / Save PDF</button>
    </div>

    <div class="kop">
        <div class="instansi">BADAN PUSAT STATISTIK</div>
        <div class="instansi">KABUPATEN JEMBER</div>
        <div class="alamat"><?= INSTITUTION_ADDRESS ?></div>
        <div class="alamat">Telp. <?= INSTITUTION_PHONE ?> &middot; email: <?= INSTITUTION_EMAIL ?></div>
    </div>

    <div class="judul">Laporan Layanan Konsultasi Statistik PST</div>
    <div class="subjudul">Pelayanan Statistik Terpadu BPS Kabupaten Jember</div>

    <table class="identitas">
        <tr>
            <td>Kode Catatan</td>
            <td>:</td>
            <td><?= sanitize($row['kode_catatan']) ?></td>
        </tr>
        <tr>
            <td>Tanggal / Waktu</td>
            <td>:</td>
            <td><?= format_tanggal($row['tanggal_konsultasi'], 'd F Y') ?><?= !empty($row['waktu_konsultasi']) ? ' &middot; ' . sanitize($row['waktu_konsultasi']) : '' ?></td>
        </tr>
        <tr>
            <td>Kanal Layanan</td>
            <td>:</td>
            <td><?= sanitize($row['kanal']) ?></td>
        </tr>
        <tr>
            <td>Nama Konsumen</td>
            <td>:</td>
            <td><?= sanitize($row['nama_konsumen']) ?></td>
        </tr>
        <tr>
            <td>Instansi</td>
            <td>:</td>
            <td><?= sanitize($row['instansi'] ?? '-') ?></td>
        </tr>
        <tr>
            <td>Kontak</td>
            <td>:</td>
            <td><?= sanitize($row['kontak'] ?? '-') ?></td>
        </tr>
        <tr>
            <td>Topik Diskusi</td>
            <td>:</td>
            <td><?= sanitize($row['topik_diskusi'] ?? '-') ?></td>
        </tr>
        <tr>
            <td>Petugas PST</td>
            <td>:</td>
            <td><?= sanitize($petugasNama) ?><?= $petugasJabatan !== '-' ? ' &middot; ' . sanitize($petugasJabatan) : '' ?></td>
        </tr>
        <tr>
            <td>Tiket Terkait</td>
            <td>:</td>
            <td><?= sanitize($row['kode_tiket'] ?? '-') ?></td>
        </tr>
    </table>

    <div class="section">
        <h3>Uraian Layanan</h3>
        <div class="box"><?= sanitize($row['uraian_layanan']) ?></div>
    </div>

    <div class="section">
        <h3>Tindak Lanjut</h3>
        <div class="box"><?= sanitize($row['tindak_lanjut'] ?: '-') ?></div>
    </div>

    <div class="section">
        <h3>Tujuan Pelayanan</h3>
        <div class="box"><?= sanitize($row['tujuan_pelayanan'] ?: '-') ?></div>
    </div>

    <?php if ($lampiranUrl !== null): ?>
        <div class="section lampiran">
            <h3>Lampiran Bukti</h3>
            <?php if ($isImage): ?>
                <img src="<?= $lampiranUrl ?>" alt="Lampiran konsultasi">
            <?php else: ?>
                <p class="small">Berkas lampiran: <a href="<?= $lampiranUrl ?>" target="_blank"><?= sanitize($row['lampiran_path']) ?></a></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <table class="ttd">
        <tr>
            <td></td>
            <td class="kanan">
                Jember, <?= format_tanggal(date('Y-m-d'), 'd F Y') ?><br>
                Petugas PST,
                <div class="nama"><?= sanitize($petugasNama) ?></div>
                <?php if ($petugasNip !== ''): ?>
                    NIP. <?= sanitize($petugasNip) ?>
                <?php endif; ?>
            </td>
        </tr>
    </table>

</body>

</html>
