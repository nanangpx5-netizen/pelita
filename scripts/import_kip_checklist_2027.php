<?php
/**
 * Import 75 item Checklist Bukti Dukung KIP (Halo KIP) 2027.
 *
 * Sumber default: D:\New PLS\2026\Teknis\HUMAS\Tim_PPID_BPS_Jember_Deskripsi_Tugas_dan_MPH_2027.xlsx
 * Sheet: Checklist Bukti Dukung KIP, baris 9-83.
 *
 * Pembacaan .xlsx memakai ZipArchive + SimpleXML bawaan PHP (tanpa dependency).
 * Upsert idempotent melalui KipChecklist::upsertItem() (kunci no_item).
 *
 * Usage: php scripts/import_kip_checklist_2027.php [path-xlsx]
 */

require_once __DIR__ . '/../config/app.php';
require_once CLASSES_PATH . '/Database.php';
require_once CLASSES_PATH . '/PiketPst.php';
require_once CLASSES_PATH . '/KipChecklist.php';

const KIP_TOTAL_ITEM = 75;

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

function normalisasi_nama(string $nama): string {
    $nama = str_replace('.', '', $nama);
    $nama = preg_replace('/\s+/', ' ', $nama);

    return trim(mb_strtolower($nama));
}

$xlsxPath = $argv[1] ?? 'D:\\New PLS\\2026\\Teknis\\HUMAS\\Tim_PPID_BPS_Jember_Deskripsi_Tugas_dan_MPH_2027.xlsx';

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

    $sheetName = 'Checklist Bukti Dukung KIP';
    if (!isset($sheetMap[$sheetName])) {
        throw new RuntimeException("Sheet tidak ditemukan: {$sheetName}");
    }

    $cells = xlsx_sheet_cells($zip, $sheetMap[$sheetName], $sharedStrings);
    $zip->close();

    // Resolusi PIC Excel ke pegawai_pst (nama kadang berbeda titik gelar).
    $roster = (new PiketPst())->getAllPegawai();
    $pegawaiByName = [];
    foreach ($roster as $pegawai) {
        $pegawaiByName[normalisasi_nama((string) $pegawai['nama'])] = (int) $pegawai['id'];
    }

    $checklist = new KipChecklist();
    $errors = [];
    $unresolved = [];
    $diproses = 0;

    for ($row = 9; $row <= 83; $row++) {
        $noItem = (int) ($cells[$row]['A'] ?? 0);
        $item = trim((string) ($cells[$row]['B'] ?? ''));

        if ($noItem < 1 || $noItem > KIP_TOTAL_ITEM || $item === '') {
            $errors[] = "Baris {$row}: nomor item / item bukti dukung tidak valid.";
            continue;
        }

        $picNama = trim((string) ($cells[$row]['D'] ?? ''));
        $picId = $pegawaiByName[normalisasi_nama($picNama)] ?? null;
        if ($picId === null) {
            $unresolved[] = "{$noItem}: {$picNama}";
        }

        $checklist->upsertItem([
            'no_item' => $noItem,
            'item_bukti_dukung' => $item,
            'kategori_saq' => $cells[$row]['C'] ?? null,
            'pic_nama' => $picNama !== '' ? $picNama : null,
            'pic_pegawai_id' => $picId,
            'target_waktu' => $cells[$row]['E'] ?? null,
            'baseline_2026' => $cells[$row]['F'] ?? 'Kosong',
            'status_2027' => $cells[$row]['G'] ?? 'Kosong',
            'tautan_bukti' => $cells[$row]['H'] ?? null,
            'catatan_tindak_lanjut' => $cells[$row]['I'] ?? null,
        ]);
        $diproses++;
    }

    $db = Database::getInstance();
    $total = $db->count('kip_checklist');
    $ringkasan = $checklist->getRingkasan();

    echo "Item diproses: {$diproses}.\n";
    echo "Total kip_checklist: {$total} item.\n";
    echo "Ringkasan: Lengkap {$ringkasan['lengkap']}, Sebagian {$ringkasan['sebagian']}, Kosong {$ringkasan['kosong']}, "
        . "Perlu Pemutakhiran {$ringkasan['perlu_pemutakhiran']}, Ada Bukti {$ringkasan['persen_ada_bukti']}%.\n";

    if ($unresolved !== []) {
        echo "PIC belum terhubung ke pegawai_pst:\n";
        foreach ($unresolved as $u) {
            echo "  - {$u}\n";
        }
    }

    foreach ($errors as $error) {
        echo "  [ERROR] {$error}\n";
    }

    if ($errors !== [] || $total !== KIP_TOTAL_ITEM) {
        fwrite(STDERR, "Import BELUM sesuai target (" . KIP_TOTAL_ITEM . " item).\n");
        exit(1);
    }

    echo "OK: import checklist Halo KIP 2027 selesai (" . KIP_TOTAL_ITEM . " item, idempotent).\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Import gagal: ' . $e->getMessage() . "\n");
    exit(1);
}
