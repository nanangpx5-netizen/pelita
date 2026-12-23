<?php
/**
 * Import 58 item Checklist Bukti Dukung PEKPPP 2027 (6 aspek).
 *
 * Sumber default: D:\New PLS\2026\Teknis\PEKPPP\Tim_PEKPPP_BPS_Jember_Matriks_dan_Kinerja_2027.xlsx
 * Sheet: Checklist Bukti Dukung PEKPPP, baris 5-62.
 *
 * Pembacaan .xlsx memakai ZipArchive + SimpleXML bawaan PHP (tanpa dependency).
 * Upsert idempotent melalui PekpppChecklist::upsertItem() (kunci kode_item).
 *
 * Usage: php scripts/import_pekppp_2027.php [path-xlsx]
 */

require_once __DIR__ . '/../config/app.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/PekpppChecklist.php';

const PEKPPP_TOTAL_ITEM = 58;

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

$xlsxPath = $argv[1] ?? 'D:\\New PLS\\2026\\Teknis\\PEKPPP\\Tim_PEKPPP_BPS_Jember_Matriks_dan_Kinerja_2027.xlsx';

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

    $sheetName = 'Checklist Bukti Dukung PEKPPP';
    if (!isset($sheetMap[$sheetName])) {
        throw new RuntimeException("Sheet tidak ditemukan: {$sheetName}");
    }

    $cells = xlsx_sheet_cells($zip, $sheetMap[$sheetName], $sharedStrings);
    $zip->close();

    $checklist = new PekpppChecklist();
    $errors = [];
    $diproses = 0;

    for ($row = 5; $row <= 62; $row++) {
        $kode = trim((string) ($cells[$row]['A'] ?? ''));
        $aspek = (int) ($cells[$row]['B'] ?? 0);
        $dokumen = trim((string) ($cells[$row]['C'] ?? ''));

        if ($kode === '' || $dokumen === '' || !isset(PekpppChecklist::ASPEK_NAMA[$aspek])) {
            $errors[] = "Baris {$row}: kode/aspek/nama dokumen tidak valid.";
            continue;
        }

        $checklist->upsertItem([
            'kode_item' => $kode,
            'aspek' => $aspek,
            'nama_dokumen' => $dokumen,
            'format_dokumen' => $cells[$row]['D'] ?? null,
            'pic_utama' => $cells[$row]['E'] ?? null,
            'pic_backup' => $cells[$row]['F'] ?? null,
            'target_selesai' => $cells[$row]['G'] ?? null,
            'status_kelengkapan' => $cells[$row]['H'] ?? 'Belum Ada',
            'tautan_bukti' => $cells[$row]['I'] ?? null,
            'catatan_verifikator' => $cells[$row]['J'] ?? null,
        ]);
        $diproses++;
    }

    $db = Database::getInstance();
    $total = $db->count('pekppp_checklist');
    $skor = $checklist->getSkorKesiapan();

    echo "Item diproses: {$diproses}.\n";
    echo "Total pekppp_checklist: {$total} item.\n";
    echo "Kesiapan: {$skor['lengkap']} terverifikasi, {$skor['draf']} draf, {$skor['belum']} belum, {$skor['persen_kesiapan']} persen.\n";

    foreach ($errors as $error) {
        echo "  [ERROR] {$error}\n";
    }

    if ($errors !== [] || $total !== PEKPPP_TOTAL_ITEM) {
        fwrite(STDERR, "Import BELUM sesuai target (" . PEKPPP_TOTAL_ITEM . " item).\n");
        exit(1);
    }

    echo "OK: import checklist PEKPPP 2027 selesai (" . PEKPPP_TOTAL_ITEM . " item, idempotent).\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Import gagal: ' . $e->getMessage() . "\n");
    exit(1);
}
