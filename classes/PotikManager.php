<?php

/**
 * PotikManager Model Class
 * Mengelola 2 lokus Pojok Statistik (UM Jember & ITS Mandala), 33 butir IPotik,
 * log kegiatan/PSV/QC, dan kalkulator skor IPotik 0-4.
 * @package PELITA
 * @version 1.0.0
 */
class PotikManager {
    private Database $db;
    private string $lokusTable = 'potik_lokus';
    private string $checklistTable = 'potik_checklist';
    private string $kegiatanTable = 'potik_kegiatan';

    public const LOKUS = ['UMJ', 'ITSM'];
    public const LOKUS_NAMA = ['UMJ' => 'UM Jember', 'ITSM' => 'ITS Mandala'];
    public const STATUS_MOU = ['Belum', 'Draft', 'Aktif', 'Kedaluwarsa'];
    public const STATUS_BUKTI = ['Belum', 'Sebagian', 'Lengkap'];
    public const SKOR_RASIO = ['Belum' => 0.0, 'Sebagian' => 0.5, 'Lengkap' => 1.0];
    public const JENIS_KEGIATAN = ['Kunjungan', 'Edukasi', 'Konsultasi', 'Pembinaan Agen', 'Rapat', 'Lainnya'];
    public const STATUS_PSV = ['Belum Entri', 'Sudah Entri', 'Perlu Perbaikan'];
    public const STATUS_QC = ['Belum QC', 'Lolos QC', 'Perlu Perbaikan'];

    public function __construct() {
        $this->db = Database::getInstance();
    }

    private function now(): string {
        return date('Y-m-d H:i:s');
    }

    // ------------------------------------------------------------------
    // Lokus
    // ------------------------------------------------------------------

    public function getLokusList(): array {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->lokusTable} ORDER BY kode_lokus ASC"
        );
    }

    public function getLokus(string $kodeLokus): ?array {
        return $this->db->fetch(
            "SELECT * FROM {$this->lokusTable} WHERE kode_lokus = :kode",
            ['kode' => $kodeLokus]
        );
    }

    public function updateLokus(string $kodeLokus, array $data): bool {
        if ($this->getLokus($kodeLokus) === null) {
            return false;
        }

        $fields = [];

        if (array_key_exists('status_mou', $data)) {
            if (!in_array($data['status_mou'], self::STATUS_MOU, true)) {
                throw new InvalidArgumentException('Status MoU tidak valid.');
            }
            $fields['status_mou'] = $data['status_mou'];
        }

        foreach (['nomor_mou', 'pic_nama', 'catatan'] as $key) {
            if (array_key_exists($key, $data)) {
                $fields[$key] = $this->nullableString($data[$key]);
            }
        }

        if (array_key_exists('berlaku_sampai', $data)) {
            $fields['berlaku_sampai'] = $this->normalizeDate($data['berlaku_sampai']);
        }

        if ($fields === []) {
            return true;
        }

        $fields['updated_at'] = $this->now();
        $this->db->update($this->lokusTable, $fields, 'kode_lokus = :kode', ['kode' => $kodeLokus]);

        return true;
    }

    // ------------------------------------------------------------------
    // Checklist IPotik
    // ------------------------------------------------------------------

    /**
     * Upsert satu butir untuk satu lokus (kunci lokus_kode + no_butir).
     */
    public function upsertButir(array $data): bool {
        $lokus = (string) ($data['lokus_kode'] ?? '');
        if (!in_array($lokus, self::LOKUS, true)) {
            throw new InvalidArgumentException('Lokus harus UMJ atau ITSM.');
        }

        $noButir = (int) ($data['no_butir'] ?? 0);
        if ($noButir < 1 || $noButir > 33) {
            throw new InvalidArgumentException('Nomor butir harus 1-33.');
        }

        $butir = trim((string) ($data['butir_penilaian'] ?? ''));
        if ($butir === '') {
            throw new InvalidArgumentException('Butir penilaian wajib diisi.');
        }

        $status = $this->normalizeBukti($data['status_bukti'] ?? 'Belum');

        $fields = [
            'kode_butir' => $this->nullableString($data['kode_butir'] ?? null),
            'dimensi' => $this->nullableString($data['dimensi'] ?? null),
            'aspek' => $this->nullableString($data['aspek'] ?? null),
            'butir_penilaian' => $butir,
            'bobot_aspek' => (float) ($data['bobot_aspek'] ?? 0),
            'kontribusi_maks' => (float) ($data['kontribusi_maks'] ?? 0),
            'pic_jabatan' => $this->nullableString($data['pic_jabatan'] ?? null),
            'status_bukti' => $status,
            'skor_rasio' => self::SKOR_RASIO[$status],
            'target_tanggal' => $this->nullableString($data['target_tanggal'] ?? null),
            'lokasi_arsip' => $this->nullableString($data['lokasi_arsip'] ?? null),
            'updated_at' => $this->now(),
        ];

        $existing = $this->db->fetch(
            "SELECT * FROM {$this->checklistTable} WHERE lokus_kode = :lokus AND no_butir = :no",
            ['lokus' => $lokus, 'no' => $noButir]
        );

        if ($existing !== null) {
            // Tautan & catatan hasil kerja admin dipertahankan bila import tidak mengirim ulang.
            foreach (['tautan_bukti', 'catatan'] as $key) {
                if (array_key_exists($key, $data)) {
                    $fields[$key] = $this->nullableString($data[$key]);
                }
            }
            $this->db->update(
                $this->checklistTable,
                $fields,
                'lokus_kode = :lokus AND no_butir = :no',
                ['lokus' => $lokus, 'no' => $noButir]
            );
            return true;
        }

        $fields['lokus_kode'] = $lokus;
        $fields['no_butir'] = $noButir;
        $fields['tautan_bukti'] = $this->nullableString($data['tautan_bukti'] ?? null);
        $fields['catatan'] = $this->nullableString($data['catatan'] ?? null);
        $this->db->insert($this->checklistTable, $fields);

        return true;
    }

    public function getChecklist(string $lokusKode, array $filters = [], int $page = 1, int $limit = 100): array {
        if (!in_array($lokusKode, self::LOKUS, true)) {
            throw new InvalidArgumentException('Lokus harus UMJ atau ITSM.');
        }

        $page = max(1, $page);
        $limit = max(1, $limit);
        $offset = ($page - 1) * $limit;

        $conditions = ['lokus_kode = :lokus'];
        $params = ['lokus' => $lokusKode];

        if (!empty($filters['dimensi'])) {
            $conditions[] = 'dimensi = :dimensi';
            $params['dimensi'] = $filters['dimensi'];
        }
        if (!empty($filters['status_bukti'])) {
            $conditions[] = 'status_bukti = :status';
            $params['status'] = $filters['status_bukti'];
        }
        if (!empty($filters['q'])) {
            $like = '%' . trim((string) $filters['q']) . '%';
            $conditions[] = '(butir_penilaian LIKE :q1 OR aspek LIKE :q2)';
            $params['q1'] = $like;
            $params['q2'] = $like;
        }

        $where = 'WHERE ' . implode(' AND ', $conditions);

        return $this->db->fetchAll(
            "SELECT * FROM {$this->checklistTable} {$where} ORDER BY no_butir ASC LIMIT {$limit} OFFSET {$offset}",
            $params
        );
    }

    public function updateButir(int $id, array $data): bool {
        $row = $this->db->fetch(
            "SELECT * FROM {$this->checklistTable} WHERE id = :id",
            ['id' => $id]
        );
        if ($row === null) {
            return false;
        }

        $fields = [];

        if (array_key_exists('status_bukti', $data)) {
            $status = $this->normalizeBukti($data['status_bukti']);
            $fields['status_bukti'] = $status;
            $fields['skor_rasio'] = self::SKOR_RASIO[$status];
        }

        foreach (['tautan_bukti', 'catatan', 'target_tanggal'] as $key) {
            if (array_key_exists($key, $data)) {
                $fields[$key] = $this->nullableString($data[$key]);
            }
        }

        if ($fields === []) {
            return true;
        }

        $fields['updated_at'] = $this->now();
        $this->db->update($this->checklistTable, $fields, 'id = :id', ['id' => $id]);

        return true;
    }

    public function getDimensiList(string $lokusKode): array {
        $rows = $this->db->fetchAll(
            "SELECT DISTINCT dimensi FROM {$this->checklistTable}
             WHERE lokus_kode = :lokus AND dimensi IS NOT NULL AND dimensi <> ''
             ORDER BY dimensi ASC",
            ['lokus' => $lokusKode]
        );

        return array_column($rows, 'dimensi');
    }

    // ------------------------------------------------------------------
    // Log kegiatan, PSV & QC
    // ------------------------------------------------------------------

    public function createKegiatan(array $data): int {
        $lokus = (string) ($data['lokus_kode'] ?? '');
        if (!in_array($lokus, self::LOKUS, true)) {
            throw new InvalidArgumentException('Lokus harus UMJ atau ITSM.');
        }

        $tanggal = $this->normalizeDate($data['tanggal_kegiatan'] ?? null);
        if ($tanggal === null) {
            throw new InvalidArgumentException('Tanggal kegiatan wajib diisi.');
        }

        $jenis = (string) ($data['jenis_kegiatan'] ?? '');
        if (!in_array($jenis, self::JENIS_KEGIATAN, true)) {
            throw new InvalidArgumentException('Jenis kegiatan tidak valid.');
        }

        $judul = trim((string) ($data['judul_kegiatan'] ?? ''));
        if ($judul === '') {
            throw new InvalidArgumentException('Judul kegiatan wajib diisi.');
        }

        $ttd = $this->normalizeDate($data['tanggal_ttd_laporan'] ?? null);
        $this->validasiTanggalTtd($tanggal, $ttd);

        $psv = (string) ($data['status_psv'] ?? 'Belum Entri');
        $psv = in_array($psv, self::STATUS_PSV, true) ? $psv : 'Belum Entri';

        $qc = (string) ($data['status_qc'] ?? 'Belum QC');
        $qc = in_array($qc, self::STATUS_QC, true) ? $qc : 'Belum QC';

        return $this->db->insert($this->kegiatanTable, [
            'lokus_kode' => $lokus,
            'tanggal_kegiatan' => $tanggal,
            'jenis_kegiatan' => $jenis,
            'judul_kegiatan' => $judul,
            'jumlah_peserta' => max(0, (int) ($data['jumlah_peserta'] ?? 0)),
            'pic_nama' => $this->nullableString($data['pic_nama'] ?? null),
            'status_psv' => $psv,
            'tanggal_ttd_laporan' => $ttd,
            'status_qc' => $qc,
            'tautan_bukti' => $this->nullableString($data['tautan_bukti'] ?? null),
            'catatan' => $this->nullableString($data['catatan'] ?? null),
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ]);
    }

    public function updateKegiatan(int $id, array $data): bool {
        $existing = $this->getKegiatan($id);
        if ($existing === null) {
            return false;
        }

        $tanggal = array_key_exists('tanggal_kegiatan', $data)
            ? $this->normalizeDate($data['tanggal_kegiatan'])
            : (string) $existing['tanggal_kegiatan'];
        $ttd = array_key_exists('tanggal_ttd_laporan', $data)
            ? $this->normalizeDate($data['tanggal_ttd_laporan'])
            : ($existing['tanggal_ttd_laporan'] !== null ? (string) $existing['tanggal_ttd_laporan'] : null);

        $this->validasiTanggalTtd($tanggal, $ttd);

        $fields = [];

        if (array_key_exists('lokus_kode', $data)) {
            if (!in_array($data['lokus_kode'], self::LOKUS, true)) {
                throw new InvalidArgumentException('Lokus harus UMJ atau ITSM.');
            }
            $fields['lokus_kode'] = $data['lokus_kode'];
        }

        if (array_key_exists('tanggal_kegiatan', $data)) {
            if ($tanggal === null) {
                throw new InvalidArgumentException('Tanggal kegiatan wajib diisi.');
            }
            $fields['tanggal_kegiatan'] = $tanggal;
        }

        if (array_key_exists('jenis_kegiatan', $data)) {
            if (!in_array($data['jenis_kegiatan'], self::JENIS_KEGIATAN, true)) {
                throw new InvalidArgumentException('Jenis kegiatan tidak valid.');
            }
            $fields['jenis_kegiatan'] = $data['jenis_kegiatan'];
        }

        if (array_key_exists('judul_kegiatan', $data)) {
            $judul = trim((string) $data['judul_kegiatan']);
            if ($judul === '') {
                throw new InvalidArgumentException('Judul kegiatan wajib diisi.');
            }
            $fields['judul_kegiatan'] = $judul;
        }

        if (array_key_exists('jumlah_peserta', $data)) {
            $fields['jumlah_peserta'] = max(0, (int) $data['jumlah_peserta']);
        }

        if (array_key_exists('pic_nama', $data)) {
            $fields['pic_nama'] = $this->nullableString($data['pic_nama']);
        }

        if (array_key_exists('status_psv', $data)) {
            if (!in_array($data['status_psv'], self::STATUS_PSV, true)) {
                throw new InvalidArgumentException('Status PSV tidak valid.');
            }
            $fields['status_psv'] = $data['status_psv'];
        }

        if (array_key_exists('tanggal_ttd_laporan', $data)) {
            $fields['tanggal_ttd_laporan'] = $ttd;
        }

        if (array_key_exists('status_qc', $data)) {
            if (!in_array($data['status_qc'], self::STATUS_QC, true)) {
                throw new InvalidArgumentException('Status QC tidak valid.');
            }
            $fields['status_qc'] = $data['status_qc'];
        }

        foreach (['tautan_bukti', 'catatan'] as $key) {
            if (array_key_exists($key, $data)) {
                $fields[$key] = $this->nullableString($data[$key]);
            }
        }

        if ($fields === []) {
            return true;
        }

        $fields['updated_at'] = $this->now();
        $this->db->update($this->kegiatanTable, $fields, 'id = :id', ['id' => $id]);

        return true;
    }

    /**
     * Validasi wajib: tanggal TTD laporan tidak boleh mendahului tanggal kegiatan.
     */
    private function validasiTanggalTtd(?string $tanggalKegiatan, ?string $tanggalTtd): void {
        if ($tanggalTtd === null || $tanggalTtd === '') {
            return;
        }

        if ($tanggalKegiatan === null || $tanggalKegiatan === '') {
            throw new InvalidArgumentException('Tanggal kegiatan wajib diisi.');
        }

        if (strtotime($tanggalTtd) < strtotime($tanggalKegiatan)) {
            throw new InvalidArgumentException('Tanggal TTD laporan tidak boleh mendahului tanggal kegiatan.');
        }
    }

    public function deleteKegiatan(int $id): bool {
        return $this->db->delete($this->kegiatanTable, 'id = :id', ['id' => $id]) > 0;
    }

    public function getKegiatan(int $id): ?array {
        return $this->db->fetch(
            "SELECT * FROM {$this->kegiatanTable} WHERE id = :id",
            ['id' => $id]
        );
    }

    public function getKegiatanFiltered(array $filters = [], int $page = 1, int $limit = ITEMS_PER_PAGE): array {
        $page = max(1, $page);
        $limit = max(1, $limit);
        $offset = ($page - 1) * $limit;

        [$where, $params] = $this->buildKegiatanFilter($filters);

        return $this->db->fetchAll(
            "SELECT * FROM {$this->kegiatanTable} {$where} ORDER BY tanggal_kegiatan DESC, id DESC LIMIT {$limit} OFFSET {$offset}",
            $params
        );
    }

    public function getTotalKegiatan(array $filters = []): int {
        [$where, $params] = $this->buildKegiatanFilter($filters);

        $row = $this->db->fetch(
            "SELECT COUNT(*) AS total FROM {$this->kegiatanTable} {$where}",
            $params
        );

        return (int) ($row['total'] ?? 0);
    }

    private function buildKegiatanFilter(array $filters): array {
        $conditions = [];
        $params = [];

        foreach (['lokus_kode' => 'lokus', 'status_psv' => 'psv', 'status_qc' => 'qc'] as $key => $param) {
            if (!empty($filters[$key])) {
                $conditions[] = "{$key} = :{$param}";
                $params[$param] = $filters[$key];
            }
        }

        if (!empty($filters['tahun']) && !empty($filters['bulan'])) {
            $awal = sprintf('%04d-%02d-01', (int) $filters['tahun'], (int) $filters['bulan']);
            $akhir = date('Y-m-t', strtotime($awal));
            $conditions[] = 'tanggal_kegiatan BETWEEN :awal AND :akhir';
            $params['awal'] = $awal;
            $params['akhir'] = $akhir;
        }

        if (!empty($filters['q'])) {
            $like = '%' . trim((string) $filters['q']) . '%';
            $conditions[] = '(judul_kegiatan LIKE :q1 OR pic_nama LIKE :q2)';
            $params['q1'] = $like;
            $params['q2'] = $like;
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        return [$where, $params];
    }

    // ------------------------------------------------------------------
    // Kalkulator IPotik
    // ------------------------------------------------------------------

    /**
     * Skor IPotik satu lokus pada skala 0-4 (per aspek dan total).
     */
    public function getSkorIpotik(string $lokusKode): array {
        if (!in_array($lokusKode, self::LOKUS, true)) {
            throw new InvalidArgumentException('Lokus harus UMJ atau ITSM.');
        }

        $rows = $this->db->fetchAll(
            "SELECT * FROM {$this->checklistTable} WHERE lokus_kode = :lokus ORDER BY no_butir ASC",
            ['lokus' => $lokusKode]
        );

        $totalRaw = 0.0;
        $totalMaks = 0.0;
        $lengkap = 0;
        $sebagian = 0;
        $belum = 0;
        $aspekRows = [];

        foreach ($rows as $row) {
            $kontribusi = (float) $row['kontribusi_maks'];
            $rasio = (float) $row['skor_rasio'];
            $raw = $kontribusi * $rasio;

            $totalRaw += $raw;
            $totalMaks += $kontribusi;

            if ($row['status_bukti'] === 'Lengkap') {
                $lengkap++;
            } elseif ($row['status_bukti'] === 'Sebagian') {
                $sebagian++;
            } else {
                $belum++;
            }

            $aspek = (string) ($row['aspek'] ?? '-');
            if (!isset($aspekRows[$aspek])) {
                $aspekRows[$aspek] = ['aspek' => $aspek, 'raw' => 0.0, 'maks' => 0.0, 'butir' => 0, 'lengkap' => 0];
            }
            $aspekRows[$aspek]['raw'] += $raw;
            $aspekRows[$aspek]['maks'] += $kontribusi;
            $aspekRows[$aspek]['butir']++;
            if ($row['status_bukti'] === 'Lengkap') {
                $aspekRows[$aspek]['lengkap']++;
            }
        }

        $perAspek = [];
        foreach ($aspekRows as $aspek) {
            $perAspek[] = [
                'aspek' => $aspek['aspek'],
                'skor' => $aspek['maks'] > 0 ? round($aspek['raw'] / $aspek['maks'] * 4, 2) : 0.0,
                'kontribusi' => round($aspek['raw'], 4),
                'kontribusi_maks' => round($aspek['maks'], 4),
                'butir' => $aspek['butir'],
                'lengkap' => $aspek['lengkap'],
            ];
        }

        $skorTotal = round($totalRaw, 2);
        $zona = $skorTotal >= 2.67 ? 'Hijau' : ($skorTotal >= 1.34 ? 'Kuning' : 'Merah');

        return [
            'lokus_kode' => $lokusKode,
            'nama_lokus' => self::LOKUS_NAMA[$lokusKode],
            'skor_total' => $skorTotal,
            'skor_maks' => 4.0,
            'persentase' => $totalMaks > 0 ? round($totalRaw / $totalMaks * 100, 2) : 0.0,
            'zona' => $zona,
            'per_aspek' => $perAspek,
            'jumlah_butir' => count($rows),
            'lengkap' => $lengkap,
            'sebagian' => $sebagian,
            'belum' => $belum,
        ];
    }

    /**
     * Ringkasan skor + status MoU untuk kedua lokus.
     */
    public function getRingkasanLokus(): array {
        $hasil = [];

        foreach ($this->getLokusList() as $lokus) {
            $skor = $this->getSkorIpotik((string) $lokus['kode_lokus']);
            $skor['status_mou'] = $lokus['status_mou'];
            $skor['nomor_mou'] = $lokus['nomor_mou'];
            $skor['berlaku_sampai'] = $lokus['berlaku_sampai'];
            $hasil[] = $skor;
        }

        return $hasil;
    }

    private function normalizeBukti(mixed $value): string {
        $value = trim((string) $value);

        return in_array($value, self::STATUS_BUKTI, true) ? $value : 'Belum';
    }

    private function nullableString(mixed $value): ?string {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' || $value === '-' ? null : $value;
    }

    private function normalizeDate(mixed $value): ?string {
        if ($value === null || $value === '') {
            return null;
        }

        $ts = strtotime((string) $value);

        return $ts === false ? null : date('Y-m-d', $ts);
    }
}
