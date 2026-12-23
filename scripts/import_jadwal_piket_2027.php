<?php
/**
 * Import jadwal piket PST tahun 2027 dari matriks Excel SK Tim PST.
 *
 * Sumber default: D:\New PLS\2026\Teknis\PST\Matrik_Piket_PST_2027_Final.xlsx
 * (13 sheet: Rekapitulasi 2027 + 12 sheet "Piket <Bulan>", tanggal di baris 5
 *  kolom D-AH, pegawai mulai baris 7, nilai sel P1 = Petugas Utama dan
 *  P2 = Backup/Online). Roster supervisinya sesuai SK Tim PST 2027:
 *  Koordinator & Ketua Tim tidak terjadwal piket meja (pool aktif 34).
 *
 * Pembacaan .xlsx memakai ZipArchive + SimpleXML bawaan PHP (tanpa dependency).
 * Import bersifat idempotent melalui PiketPst::importJadwal() -> simpanJadwal() (upsert).
 *
 * Usage: php scripts/import_jadwal_piket_2027.php [path-xlsx] [--dry-run]
 *   --dry-run : tampilkan perbedaan dengan jadwal di database, tanpa menulis.
 */

require_once __DIR__ . '/../config/app.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/PiketPst.php';

const PIKET_TAHUN = 2027;
const PIKET_HARI_KERJA = 260;

/**
 * Baca peta nama sheet => path XML di dalam workbook.
 */
function xlsx_sheet_map(ZipArchive $zip): array {
    $workbook = $zip->getFromName('xl/workbook.xml');
    $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');

    if ($workbook === false || $rels === false) {
        throw new RuntimeException('Struktur workbook .xlsx tidak lengkap.');
    }

    $wbXml = simplexml_load_string($workbook);
    $relsXml = simplexml_load_string($rels);

    if ($wbXml === false || $relsXml === false) {
        throw new RuntimeException('Gagal membaca XML workbook .xlsx.');
    }

    $targets = [];
    foreach ($relsXml->Relationship as $rel) {
        $targets[(string) $rel['Id']] = (string) $rel['Target'];
    }

    $map = [];
    $relNs = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    foreach ($wbXml->sheets->sheet as $sheet) {
        $rid = (string) $sheet->attributes($relNs)['id'];
        $target = $targets[$rid] ?? null;
        if ($target === null) {
            continue;
        }

        $path = str_starts_with($target, '/')
            ? ltrim($target, '/')
            : 'xl/' . ltrim($target, '/');
        $map[(string) $sheet['name']] = $path;
    }

    return $map;
}

/**
 * Baca shared strings dari workbook.
 */
function xlsx_shared_strings(ZipArchive $zip): array {
    $data = $zip->getFromName('xl/sharedStrings.xml');
    if ($data === false) {
        return [];
    }

    $xml = simplexml_load_string($data);
    if ($xml === false) {
        return [];
    }

    $strings = [];
    foreach ($xml->si as $si) {
        $text = '';
        if (isset($si->t)) {
            $text .= (string) $si->t;
        }
        foreach ($si->r as $run) {
            if (isset($run->t)) {
                $text .= (string) $run->t;
            }
        }
        $strings[] = $text;
    }

    return $strings;
}

/**
 * Baca isi satu sheet menjadi array [baris][kolom] => nilai string.
 */
function xlsx_sheet_cells(ZipArchive $zip, string $path, array $sharedStrings): array {
    $data = $zip->getFromName($path);
    if ($data === false) {
        return [];
    }

    $xml = simplexml_load_string($data);
    if ($xml === false) {
        return [];
    }

    $cells = [];
    foreach ($xml->sheetData->row as $row) {
        $rowNum = (int) $row['r'];
        foreach ($row->c as $cell) {
            $ref = (string) $cell['r'];
            $col = preg_replace('/[0-9]/', '', $ref);
            $type = (string) $cell['t'];

            if ($type === 's') {
                $value = $sharedStrings[(int) $cell->v] ?? '';
            } elseif ($type === 'inlineStr') {
                $value = (string) $cell->is->t;
            } else {
                $value = (string) $cell->v;
            }

            if ($value !== '') {
                $cells[$rowNum][$col] = $value;
            }
        }
    }

    return $cells;
}

$bulanMap = [
    'Januari' => 1, 'Februari' => 2, 'Maret' => 3, 'April' => 4,
    'Mei' => 5, 'Juni' => 6, 'Juli' => 7, 'Agustus' => 8,
    'September' => 9, 'Oktober' => 10, 'November' => 11, 'Desember' => 12,
];

$args = array_slice($argv, 1);
$dryRun = in_array('--dry-run', $args, true);
$pathArgs = array_values(array_filter($args, fn($a) => $a !== '--dry-run'));
$xlsxPath = $pathArgs[0] ?? 'D:\\New PLS\\2026\\Teknis\\PST\\Matrik_Piket_PST_2027_Final.xlsx';

if (!is_file($xlsxPath)) {
    fwrite(STDERR, "File Excel tidak ditemukan: {$xlsxPath}\n");
    exit(1);
}

try {
    $zip = new ZipArchive();
    if ($zip->open($xlsxPath) !== true) {
        throw new RuntimeException("Gagal membuka file Excel: {$xlsxPath}");
    }

    $sheetMap = xlsx_sheet_map($zip);
    $sharedStrings = xlsx_shared_strings($zip);

    $assignments = [];
    $errors = [];

    foreach ($bulanMap as $namaBulan => $bulan) {
        $sheetName = 'Piket ' . $namaBulan;
        if (!isset($sheetMap[$sheetName])) {
            $errors[] = "Sheet tidak ditemukan: {$sheetName}";
            continue;
        }

        $cells = xlsx_sheet_cells($zip, $sheetMap[$sheetName], $sharedStrings);

        // Baris 5: nomor tanggal pada kolom D-AH.
        $dayByColumn = [];
        foreach ($cells[5] ?? [] as $col => $day) {
            if (ctype_digit((string) $day) && (int) $day >= 1 && (int) $day <= 31) {
                $dayByColumn[$col] = (int) $day;
            }
        }

        $maxRow = $cells ? max(array_keys($cells)) : 0;
        for ($rowNum = 7; $rowNum <= $maxRow; $rowNum++) {
            $nama = trim((string) ($cells[$rowNum]['B'] ?? ''));
            if ($nama === '') {
                continue;
            }

            foreach ($dayByColumn as $col => $day) {
                $nilai = strtoupper(trim((string) ($cells[$rowNum][$col] ?? '')));
                if ($nilai !== 'P1' && $nilai !== 'P2') {
                    continue;
                }

                if (!checkdate($bulan, $day, PIKET_TAHUN)) {
                    $errors[] = sprintf('%s: tanggal %d-%d tidak valid', $sheetName, $day, $bulan);
                    continue;
                }

                $tanggal = sprintf('%04d-%02d-%02d', PIKET_TAHUN, $bulan, $day);

                if ((int) date('N', strtotime($tanggal)) >= 6) {
                    $errors[] = "{$tanggal}: penugasan akhir pekan ({$nama} {$nilai}) ditolak";
                    continue;
                }

                $posisi = strtolower($nilai);

                if (isset($assignments[$tanggal][$posisi])) {
                    $errors[] = "{$tanggal}: {$nilai} ganda ({$assignments[$tanggal][$posisi]} vs {$nama})";
                    continue;
                }

                $assignments[$tanggal][$posisi] = $nama;
            }
        }
    }

    $zip->close();

    ksort($assignments);

    $rows = [];
    foreach ($assignments as $tanggal => $petugas) {
        if (empty($petugas['p1'])) {
            $errors[] = "{$tanggal}: P1 tidak ada";
            continue;
        }
        $rows[] = [
            'tanggal' => $tanggal,
            'p1' => $petugas['p1'],
            'p2' => $petugas['p2'] ?? null,
            'status' => 'terjadwal',
        ];
    }

    echo 'Jadwal terbaca dari Excel: ' . count($rows) . " hari.\n";

    if ($errors !== []) {
        foreach ($errors as $error) {
            echo "  [ERROR] {$error}\n";
        }
    }

    if ($dryRun) {
        $dbDry = Database::getInstance();
        $existing = [];
        foreach ($dbDry->fetchAll(
            "SELECT j.tanggal, p1.nama AS p1, p2.nama AS p2
             FROM piket_jadwal j
             JOIN pegawai_pst p1 ON j.p1_pegawai_id = p1.id
             LEFT JOIN pegawai_pst p2 ON j.p2_pegawai_id = p2.id
             WHERE j.tanggal BETWEEN :awal AND :akhir",
            ['awal' => PIKET_TAHUN . '-01-01', 'akhir' => PIKET_TAHUN . '-12-31']
        ) as $r) {
            $existing[$r['tanggal']] = ['p1' => $r['p1'], 'p2' => $r['p2']];
        }

        $diffs = [];
        foreach ($rows as $row) {
            $old = $existing[$row['tanggal']] ?? null;
            if ($old === null || $old['p1'] !== $row['p1'] || $old['p2'] !== ($row['p2'] ?? null)) {
                $diffs[] = $row['tanggal'] . ': DB=' . ($old ? "{$old['p1']} / {$old['p2']}" : '(kosong)')
                    . ' -> Excel=' . "{$row['p1']} / {$row['p2']}";
            }
        }

        echo '[DRY-RUN] ' . count($diffs) . " tanggal berbeda dari database (" . count($existing) . " jadwal tersimpan).\n";
        foreach (array_slice($diffs, 0, 10) as $diff) {
            echo "  {$diff}\n";
        }
        if (count($diffs) > 10) {
            echo '  ... dan ' . (count($diffs) - 10) . " tanggal lainnya.\n";
        }
        echo $errors === [] && count($rows) === PIKET_HARI_KERJA
            ? "[DRY-RUN] File valid: " . PIKET_HARI_KERJA . " hari kerja, tanpa error. Tidak ada yang ditulis.\n"
            : "[DRY-RUN] File BELUM valid (error di atas / jumlah hari bukan " . PIKET_HARI_KERJA . ").\n";

        exit($errors === [] && count($rows) === PIKET_HARI_KERJA ? 0 : 1);
    }

    $piket = new PiketPst();
    $hasil = $piket->importJadwal($rows);

    echo "Import: {$hasil['imported']} tersimpan, {$hasil['skipped']} dilewati.\n";
    foreach ($hasil['errors'] as $error) {
        echo "  [IMPORT ERROR] {$error}\n";
    }

    $db = Database::getInstance();
    $total = $db->count(
        'piket_jadwal',
        'tanggal BETWEEN :awal AND :akhir',
        ['awal' => PIKET_TAHUN . '-01-01', 'akhir' => PIKET_TAHUN . '-12-31']
    );

    echo 'Total jadwal ' . PIKET_TAHUN . " di database: {$total}.\n";

    if ($errors !== [] || $hasil['errors'] !== [] || $hasil['skipped'] > 0 || $total !== PIKET_HARI_KERJA) {
        fwrite(STDERR, "Import BELUM sesuai target (" . PIKET_HARI_KERJA . " hari kerja, tanpa error).\n");
        exit(1);
    }

    echo "OK: import jadwal piket " . PIKET_TAHUN . ' selesai (' . PIKET_HARI_KERJA . " hari kerja, idempotent).\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Import gagal: ' . $e->getMessage() . "\n");
    exit(1);
}
