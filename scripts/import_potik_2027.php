<?php
/**
 * Import 33 butir IPotik untuk 2 lokus POTIK (UM Jember & ITS Mandala) = 66 baris.
 *
 * Sumber default: D:\New PLS\2026\Teknis\POTIK\Tim_POTIK_BPS_Jember_Matriks_dan_Kinerja_2027.xlsx
 * Sheet: Checklist 33 Butir IPotik, baris 9-41.
 *
 * Pembacaan .xlsx memakai ZipArchive + SimpleXML bawaan PHP (tanpa dependency).
 * Upsert idempotent melalui PotikManager::upsertButir() (kunci lokus_kode + no_butir).
 *
 * Usage: php scripts/import_potik_2027.php [path-xlsx]
 */

require_once __DIR__ . '/../config/app.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/PotikManager.php';

const POTIK_TOTAL_BUTIR = 33;
const POTIK_TOTAL_BARIS = 66;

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

function normalize_tanggal_target(?string $value): ?string {
    if ($value === null || trim($value) === '') {
        return null;
    }

    $value = trim($value);
    $dt = DateTime::createFromFormat('d/m/Y', $value);
    if ($dt !== false) {
        return $dt->format('Y-m-d');
    }

    $ts = strtotime($value);

    return $ts === false ? null : date('Y-m-d', $ts);
}

$xlsxPath = $argv[1] ?? 'D:\\New PLS\\2026\\Teknis\\POTIK\\Tim_POTIK_BPS_Jember_Matriks_dan_Kinerja_2027.xlsx';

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

    $sheetName = 'Checklist 33 Butir IPotik';
    if (!isset($sheetMap[$sheetName])) {
        throw new RuntimeException("Sheet tidak ditemukan: {$sheetName}");
    }

    $cells = xlsx_sheet_cells($zip, $sheetMap[$sheetName], $sharedStrings);
    $zip->close();

    $manager = new PotikManager();
    $errors = [];
    $diproses = 0;

    for ($row = 9; $row <= 41; $row++) {
        $noButir = (int) ($cells[$row]['A'] ?? 0);
        $butir = trim((string) ($cells[$row]['E'] ?? ''));

        if ($noButir < 1 || $noButir > POTIK_TOTAL_BUTIR || $butir === '') {
            $errors[] = "Baris {$row}: nomor butir / butir penilaian tidak valid.";
            continue;
        }

        foreach (['UMJ' => 'I', 'ITSM' => 'J'] as $lokus => $kolomStatus) {
            $manager->upsertButir([
                'lokus_kode' => $lokus,
                'no_butir' => $noButir,
                'kode_butir' => $cells[$row]['B'] ?? null,
                'dimensi' => $cells[$row]['C'] ?? null,
                'aspek' => $cells[$row]['D'] ?? null,
                'butir_penilaian' => $butir,
                'bobot_aspek' => $cells[$row]['F'] ?? 0,
                'kontribusi_maks' => $cells[$row]['G'] ?? 0,
                'pic_jabatan' => $cells[$row]['H'] ?? null,
                'status_bukti' => $cells[$row][$kolomStatus] ?? 'Belum',
                'target_tanggal' => normalize_tanggal_target($cells[$row]['K'] ?? null),
                'lokasi_arsip' => $cells[$row]['L'] ?? null,
                'catatan' => $cells[$row]['M'] ?? null,
            ]);
            $diproses++;
        }
    }

    $db = Database::getInstance();
    $total = $db->count('potik_checklist');

    echo "Baris butir diproses: {$diproses} (33 butir x 2 lokus).\n";
    echo "Total potik_checklist: {$total} baris.\n";

    foreach ($manager->getRingkasanLokus() as $ringkasan) {
        echo "  {$ringkasan['nama_lokus']}: skor IPotik {$ringkasan['skor_total']} / 4,00 ({$ringkasan['persentase']}%), zona {$ringkasan['zona']}, MoU {$ringkasan['status_mou']}.\n";
    }

    foreach ($errors as $error) {
        echo "  [ERROR] {$error}\n";
    }

    if ($errors !== [] || $total !== POTIK_TOTAL_BARIS) {
        fwrite(STDERR, "Import BELUM sesuai target (" . POTIK_TOTAL_BARIS . " baris).\n");
        exit(1);
    }

    echo "OK: import 33 butir IPotik x 2 lokus selesai (" . POTIK_TOTAL_BARIS . " baris, idempotent).\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Import gagal: ' . $e->getMessage() . "\n");
    exit(1);
}
