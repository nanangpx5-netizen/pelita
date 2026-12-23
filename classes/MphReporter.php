<?php

/**
 * MphReporter
 * Agregasi Matriks Peran Hasil (MPH) PST bulanan dan ekspor CSV yang aman
 * terhadap CSV Formula Injection.
 * @package PELITA
 * @version 1.0.0
 */
class MphReporter {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Rekap kinerja per pegawai PST untuk satu bulan.
     */
    public function getRekapBulanan(int $tahun, int $bulan): array {
        [$awal, $akhir] = $this->normalizePeriode($tahun, $bulan);
        $now = date('Y-m-d H:i:s');

        // $awal/$akhir/$now adalah nilai internal tervalidasi (bukan input mentah),
        // sehingga aman diinterpolasi untuk puluhan subquery bertanggal sama.
        $sql = "SELECT pg.id, pg.nama, pg.no_pool, pg.peran_sk, pg.status_aktif,
                    (SELECT COUNT(*) FROM piket_jadwal j
                        WHERE j.p1_pegawai_id = pg.id AND j.tanggal BETWEEN '{$awal}' AND '{$akhir}') AS jumlah_p1,
                    (SELECT COUNT(*) FROM piket_jadwal j
                        WHERE j.p2_pegawai_id = pg.id AND j.tanggal BETWEEN '{$awal}' AND '{$akhir}') AS jumlah_p2,
                    (SELECT COUNT(*) FROM piket_jadwal j
                        WHERE (j.p1_pegawai_id = pg.id OR j.p2_pegawai_id = pg.id)
                          AND j.tanggal BETWEEN '{$awal}' AND '{$akhir}') AS total_piket,
                    (SELECT COUNT(*) FROM piket_jadwal j
                        WHERE (j.p1_pegawai_id = pg.id OR j.p2_pegawai_id = pg.id)
                          AND j.status = 'selesai'
                          AND j.tanggal BETWEEN '{$awal}' AND '{$akhir}') AS piket_selesai,
                    (SELECT COUNT(*) FROM piket_jadwal j
                        WHERE (j.p1_pegawai_id = pg.id OR j.p2_pegawai_id = pg.id)
                          AND j.verifikasi_status = 'Terverifikasi'
                          AND j.tanggal BETWEEN '{$awal}' AND '{$akhir}') AS piket_terverifikasi,
                    (SELECT COUNT(*) FROM permohonan_layanan m
                        WHERE m.pic_pegawai_id = pg.id
                          AND m.tanggal_masuk BETWEEN '{$awal} 00:00:00' AND '{$akhir} 23:59:59') AS tiket_pic,
                    (SELECT COUNT(*) FROM permohonan_layanan m
                        WHERE m.pic_pegawai_id = pg.id
                          AND m.status = 'Selesai'
                          AND m.tanggal_masuk BETWEEN '{$awal} 00:00:00' AND '{$akhir} 23:59:59') AS tiket_selesai,
                    (SELECT COUNT(*) FROM permohonan_layanan m
                        WHERE m.pic_pegawai_id = pg.id
                          AND m.batas_sla IS NOT NULL
                          AND ((m.status = 'Selesai' AND m.tanggal_selesai IS NOT NULL AND m.tanggal_selesai > m.batas_sla)
                               OR (m.status <> 'Selesai' AND m.batas_sla < '{$now}'))
                          AND m.tanggal_masuk BETWEEN '{$awal} 00:00:00' AND '{$akhir} 23:59:59') AS tiket_lewat_sla,
                    (SELECT COUNT(*) FROM konsultasi_catatan k
                        WHERE k.petugas_id = pg.id
                          AND k.tanggal_konsultasi BETWEEN '{$awal}' AND '{$akhir}') AS konsultasi,
                    (SELECT COUNT(*) FROM surat_permintaan_data s
                        WHERE s.pic_pegawai_id = pg.id
                          AND s.tanggal_diterima BETWEEN '{$awal}' AND '{$akhir}') AS surat
             FROM pegawai_pst pg
             ORDER BY CASE WHEN pg.no_pool IS NULL THEN 1 ELSE 0 END ASC, pg.no_pool ASC, pg.nama ASC";

        $rows = $this->db->fetchAll($sql);

        foreach ($rows as &$row) {
            foreach (['jumlah_p1', 'jumlah_p2', 'total_piket', 'piket_selesai', 'piket_terverifikasi', 'tiket_pic', 'tiket_selesai', 'tiket_lewat_sla', 'konsultasi', 'surat'] as $key) {
                $row[$key] = (int) ($row[$key] ?? 0);
            }
            $row['no_pool'] = $row['no_pool'] !== null ? (int) $row['no_pool'] : null;
        }
        unset($row);

        return $rows;
    }

    /**
     * Ringkasan SLA & verifikasi bulanan.
     */
    public function getRingkasanSla(int $tahun, int $bulan): array {
        [$awal, $akhir] = $this->normalizePeriode($tahun, $bulan);
        $now = date('Y-m-d H:i:s');
        $range = "m.tanggal_masuk BETWEEN '{$awal} 00:00:00' AND '{$akhir} 23:59:59'";

        $total = (int) $this->db->fetch(
            "SELECT COUNT(*) AS total FROM permohonan_layanan m WHERE {$range}"
        )['total'];

        $denganSla = (int) $this->db->fetch(
            "SELECT COUNT(*) AS total FROM permohonan_layanan m
             WHERE {$range} AND m.batas_sla IS NOT NULL"
        )['total'];

        $tepatWaktu = (int) $this->db->fetch(
            "SELECT COUNT(*) AS total FROM permohonan_layanan m
             WHERE {$range} AND m.batas_sla IS NOT NULL
               AND ((m.status = 'Selesai' AND m.tanggal_selesai IS NOT NULL AND m.tanggal_selesai <= m.batas_sla)
                    OR (m.status <> 'Selesai' AND m.batas_sla >= '{$now}'))"
        )['total'];

        $menungguPermohonan = (int) $this->db->fetch(
            "SELECT COUNT(*) AS total FROM permohonan_layanan m
             WHERE {$range} AND m.status = 'Selesai' AND m.verifikasi_status = 'Belum'"
        )['total'];

        $menungguPiket = (int) $this->db->fetch(
            "SELECT COUNT(*) AS total FROM piket_jadwal j
             WHERE j.tanggal BETWEEN '{$awal}' AND '{$akhir}'
               AND j.status = 'selesai' AND j.verifikasi_status = 'Belum'"
        )['total'];

        $perKanal = $this->db->fetchAll(
            "SELECT m.kanal,
                    COUNT(*) AS total,
                    SUM(CASE WHEN m.batas_sla IS NOT NULL
                              AND ((m.status = 'Selesai' AND m.tanggal_selesai IS NOT NULL AND m.tanggal_selesai > m.batas_sla)
                                   OR (m.status <> 'Selesai' AND m.batas_sla < '{$now}'))
                        THEN 1 ELSE 0 END) AS lewat_sla
             FROM permohonan_layanan m
             WHERE {$range}
             GROUP BY m.kanal
             ORDER BY total DESC"
        );

        foreach ($perKanal as &$kanal) {
            $kanal['total'] = (int) ($kanal['total'] ?? 0);
            $kanal['lewat_sla'] = (int) ($kanal['lewat_sla'] ?? 0);
        }
        unset($kanal);

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'total_tiket' => $total,
            'dengan_sla' => $denganSla,
            'tepat_waktu' => $tepatWaktu,
            'persen_tepat_waktu' => $denganSla > 0 ? round($tepatWaktu / $denganSla * 100, 1) : 0.0,
            'menunggu_verifikasi' => $menungguPermohonan + $menungguPiket,
            'menunggu_verifikasi_permohonan' => $menungguPermohonan,
            'menunggu_verifikasi_piket' => $menungguPiket,
            'per_kanal' => $perKanal,
        ];
    }

    /**
     * Ringkasan lintas unit (PST, Humas, PPID) untuk pimpinan dalam satu tampilan.
     */
    public function getRingkasanLintasUnit(int $tahun, int $bulan): array {
        [$awal, $akhir] = $this->normalizePeriode($tahun, $bulan);
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');

        $pst = $this->getRingkasanSla($tahun, $bulan);

        $humasRow = $this->db->fetch(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status IN ('Dijawab', 'Diteruskan', 'Selesai') THEN 1 ELSE 0 END) AS selesai,
                    SUM(CASE WHEN status = 'Diteruskan' THEN 1 ELSE 0 END) AS diteruskan,
                    SUM(CASE WHEN status NOT IN ('Dijawab', 'Diteruskan', 'Selesai')
                              AND batas_sla_at IS NOT NULL AND batas_sla_at < :now THEN 1 ELSE 0 END) AS lewat_sla
             FROM humas_pengaduan
             WHERE waktu_masuk BETWEEN :awal1 AND :akhir1",
            [
                'now' => $now,
                'awal1' => $awal . ' 00:00:00',
                'akhir1' => $akhir . ' 23:59:59',
            ]
        );

        $ppidRow = $this->db->fetch(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status NOT IN ('Dijawab', 'Ditolak Sebagian/Seluruhnya', 'Selesai') THEN 1 ELSE 0 END) AS aktif,
                    SUM(CASE WHEN status = 'Keberatan' THEN 1 ELSE 0 END) AS keberatan,
                    SUM(CASE WHEN status NOT IN ('Dijawab', 'Ditolak Sebagian/Seluruhnya', 'Selesai')
                              AND batas_akhir IS NOT NULL AND batas_akhir < :today THEN 1 ELSE 0 END) AS lewat_sla,
                    SUM(CASE WHEN klasifikasi = 'DIP' THEN 1 ELSE 0 END) AS dip,
                    SUM(CASE WHEN klasifikasi = 'DIK' THEN 1 ELSE 0 END) AS dik
             FROM ppid_permohonan
             WHERE tanggal_masuk BETWEEN :awal2 AND :akhir2",
            [
                'today' => $today,
                'awal2' => $awal,
                'akhir2' => $akhir,
            ]
        );

        $humas = [
            'total' => (int) ($humasRow['total'] ?? 0),
            'selesai' => (int) ($humasRow['selesai'] ?? 0),
            'diteruskan' => (int) ($humasRow['diteruskan'] ?? 0),
            'lewat_sla' => (int) ($humasRow['lewat_sla'] ?? 0),
        ];

        $ppid = [
            'total' => (int) ($ppidRow['total'] ?? 0),
            'aktif' => (int) ($ppidRow['aktif'] ?? 0),
            'keberatan' => (int) ($ppidRow['keberatan'] ?? 0),
            'lewat_sla' => (int) ($ppidRow['lewat_sla'] ?? 0),
            'dip' => (int) ($ppidRow['dip'] ?? 0),
            'dik' => (int) ($ppidRow['dik'] ?? 0),
        ];

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'pst' => [
                'total_tiket' => $pst['total_tiket'],
                'tepat_waktu' => $pst['tepat_waktu'],
                'persen_tepat_waktu' => $pst['persen_tepat_waktu'],
                'menunggu_verifikasi' => $pst['menunggu_verifikasi'],
                'per_kanal' => $pst['per_kanal'],
            ],
            'humas' => $humas,
            'ppid' => $ppid,
            'total_layanan' => $pst['total_tiket'] + $humas['total'] + $ppid['total'],
        ];
    }

    /**
     * CSV rekap MPH bulanan (UTF-8 BOM + netralisasi formula injection).
     */
    public function exportCsvRekapBulanan(int $tahun, int $bulan): string {
        $this->normalizePeriode($tahun, $bulan);

        $rekap = $this->getRekapBulanan($tahun, $bulan);
        $ringkasan = $this->getRingkasanSla($tahun, $bulan);

        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            throw new RuntimeException('Gagal menyiapkan buffer CSV.');
        }

        $tulis = function (array $cells) use ($handle): void {
            fputcsv($handle, array_map(fn($cell) => $this->csvCell($cell), $cells));
        };

        $tulis(['Rekap MPH PST - BPS Kabupaten Jember']);
        $tulis(['Periode', sprintf('%04d-%02d', $tahun, $bulan)]);
        $tulis([]);
        $tulis([
            'Total Piket', array_sum(array_column($rekap, 'total_piket')),
            'Total Permohonan', $ringkasan['total_tiket'],
            '% Tepat SLA', $ringkasan['persen_tepat_waktu'],
            'Menunggu Verifikasi', $ringkasan['menunggu_verifikasi'],
        ]);
        $tulis([]);
        $tulis([
            'No Pool', 'Nama', 'Peran SK', 'P1', 'P2', 'Total Piket', 'Piket Selesai',
            'Piket Terverifikasi', 'Tiket PIC', 'Tiket Selesai', 'Tiket Lewat SLA',
            'Konsultasi', 'Surat OPD',
        ]);

        foreach ($rekap as $row) {
            $tulis([
                $row['no_pool'] ?? '-',
                $row['nama'],
                $row['peran_sk'],
                $row['jumlah_p1'],
                $row['jumlah_p2'],
                $row['total_piket'],
                $row['piket_selesai'],
                $row['piket_terverifikasi'],
                $row['tiket_pic'],
                $row['tiket_selesai'],
                $row['tiket_lewat_sla'],
                $row['konsultasi'],
                $row['surat'],
            ]);
        }

        $tulis([
            'TOTAL', count($rekap) . ' pegawai', '',
            array_sum(array_column($rekap, 'jumlah_p1')),
            array_sum(array_column($rekap, 'jumlah_p2')),
            array_sum(array_column($rekap, 'total_piket')),
            array_sum(array_column($rekap, 'piket_selesai')),
            array_sum(array_column($rekap, 'piket_terverifikasi')),
            array_sum(array_column($rekap, 'tiket_pic')),
            array_sum(array_column($rekap, 'tiket_selesai')),
            array_sum(array_column($rekap, 'tiket_lewat_sla')),
            array_sum(array_column($rekap, 'konsultasi')),
            array_sum(array_column($rekap, 'surat')),
        ]);

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return "\xEF\xBB\xBF" . $csv;
    }

    // ------------------------------------------------------------------
    // Internal helpers
    // ------------------------------------------------------------------

    private function normalizePeriode(int $tahun, int $bulan): array {
        if ($tahun < 2000 || $tahun > 2100) {
            throw new InvalidArgumentException('Tahun tidak valid (2000-2100).');
        }
        if ($bulan < 1 || $bulan > 12) {
            throw new InvalidArgumentException('Bulan harus 1-12.');
        }

        $awal = sprintf('%04d-%02d-01', $tahun, $bulan);
        $akhir = date('Y-m-t', strtotime($awal));

        return [$awal, $akhir];
    }

    /**
     * Netralisasi CSV Formula Injection: sel yang diawali = + - @ TAB CR
     * diberi prefiks apostrof agar diperlakukan sebagai teks oleh Excel/LibreOffice.
     */
    private function csvCell(mixed $value): string {
        $text = $value === null ? '' : (string) $value;

        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            $text = "'" . $text;
        }

        return $text;
    }
}
