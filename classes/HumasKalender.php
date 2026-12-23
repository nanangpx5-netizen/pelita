<?php

/**
 * HumasKalender Model Class
 * Kalender konten bulanan Humas (20 slot per siklus) beserta progres realisasi.
 * @package PELITA
 * @version 1.0.0
 */
class HumasKalender {
    private Database $db;
    private string $table = 'humas_kalender_konten';
    private string $pegawaiTable = 'pegawai_pst';

    public const TARGET_BULANAN = 20;

    public const SUMBER_TIM = ['PST', 'Sosial', 'Produksi', 'Distribusi', 'Nerwilis', 'IPDS', 'Umum', 'Humas'];

    public const FORMAT_KONTEN = [
        'Infografis Carousel',
        'Video Pendek',
        'Artikel + Foto HD',
        'Poster',
        'Story Interaktif',
        'Video HD Landscape',
        'Lainnya',
    ];

    public const KANAL_PUBLIKASI = ['Instagram', 'Facebook', 'TikTok', 'YouTube', 'Website', 'Email', 'Lintas Kanal'];

    public const STATUS = ['Terjadwal', 'Draft', 'Review', 'Siap Tayang', 'Terbit', 'Ditunda'];

    public function __construct() {
        $this->db = Database::getInstance();
    }

    private function now(): string {
        return date('Y-m-d H:i:s');
    }

    public function create(array $data): int {
        $judul = trim((string) ($data['judul_konten'] ?? ''));
        if ($judul === '') {
            throw new InvalidArgumentException('Judul konten wajib diisi.');
        }

        $tanggal = $this->normalizeDate($data['tanggal_rencana'] ?? null);
        if ($tanggal === null) {
            throw new InvalidArgumentException('Tanggal rencana tidak valid.');
        }

        return $this->db->insert($this->table, [
            'tanggal_rencana' => $tanggal,
            'judul_konten' => $judul,
            'sumber_tim_teknis' => $this->normalizeEnum($data['sumber_tim_teknis'] ?? '', self::SUMBER_TIM, 'Sumber tim teknis'),
            'format_konten' => $this->normalizeEnum($data['format_konten'] ?? '', self::FORMAT_KONTEN, 'Format konten'),
            'kanal_publikasi' => $this->normalizeEnum($data['kanal_publikasi'] ?? '', self::KANAL_PUBLIKASI, 'Kanal publikasi'),
            'pic_pegawai_id' => $this->resolvePicId($data['pic_pegawai_id'] ?? null),
            'pic_backup_id' => $this->resolvePicId($data['pic_backup_id'] ?? null),
            'status' => $this->normalizeStatus($data['status'] ?? 'Terjadwal'),
            'tautan_tayang' => $this->nullableString($data['tautan_tayang'] ?? null),
            'catatan' => $this->nullableString($data['catatan'] ?? null),
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ]);
    }

    public function update(int $id, array $data): bool {
        if ($this->getById($id) === null) {
            return false;
        }

        $fields = [];

        if (array_key_exists('judul_konten', $data)) {
            $judul = trim((string) $data['judul_konten']);
            if ($judul === '') {
                throw new InvalidArgumentException('Judul konten wajib diisi.');
            }
            $fields['judul_konten'] = $judul;
        }

        if (array_key_exists('tanggal_rencana', $data)) {
            $tanggal = $this->normalizeDate($data['tanggal_rencana']);
            if ($tanggal === null) {
                throw new InvalidArgumentException('Tanggal rencana tidak valid.');
            }
            $fields['tanggal_rencana'] = $tanggal;
        }

        if (array_key_exists('sumber_tim_teknis', $data)) {
            $fields['sumber_tim_teknis'] = $this->normalizeEnum($data['sumber_tim_teknis'], self::SUMBER_TIM, 'Sumber tim teknis');
        }

        if (array_key_exists('format_konten', $data)) {
            $fields['format_konten'] = $this->normalizeEnum($data['format_konten'], self::FORMAT_KONTEN, 'Format konten');
        }

        if (array_key_exists('kanal_publikasi', $data)) {
            $fields['kanal_publikasi'] = $this->normalizeEnum($data['kanal_publikasi'], self::KANAL_PUBLIKASI, 'Kanal publikasi');
        }

        if (array_key_exists('pic_pegawai_id', $data)) {
            $fields['pic_pegawai_id'] = $this->resolvePicId($data['pic_pegawai_id']);
        }

        if (array_key_exists('pic_backup_id', $data)) {
            $fields['pic_backup_id'] = $this->resolvePicId($data['pic_backup_id']);
        }

        if (array_key_exists('status', $data)) {
            $fields['status'] = $this->normalizeStatus($data['status']);
        }

        foreach (['tautan_tayang', 'catatan'] as $key) {
            if (array_key_exists($key, $data)) {
                $fields[$key] = $this->nullableString($data[$key]);
            }
        }

        if ($fields === []) {
            return true;
        }

        $fields['updated_at'] = $this->now();
        $this->db->update($this->table, $fields, 'id = :id', ['id' => $id]);

        return true;
    }

    public function delete(int $id): bool {
        return $this->db->delete($this->table, 'id = :id', ['id' => $id]) > 0;
    }

    public function getById(int $id): ?array {
        return $this->db->fetch(
            "SELECT k.*, pg.nama AS pic_nama, pb.nama AS backup_nama
             FROM {$this->table} k
             LEFT JOIN {$this->pegawaiTable} pg ON k.pic_pegawai_id = pg.id
             LEFT JOIN {$this->pegawaiTable} pb ON k.pic_backup_id = pb.id
             WHERE k.id = :id",
            ['id' => $id]
        );
    }

    public function getFiltered(array $filters = [], int $page = 1, int $limit = ITEMS_PER_PAGE): array {
        $page = max(1, $page);
        $limit = max(1, $limit);
        $offset = ($page - 1) * $limit;

        [$where, $params] = $this->buildFilter($filters);

        $sql = "SELECT k.*, pg.nama AS pic_nama, pb.nama AS backup_nama
                FROM {$this->table} k
                LEFT JOIN {$this->pegawaiTable} pg ON k.pic_pegawai_id = pg.id
                LEFT JOIN {$this->pegawaiTable} pb ON k.pic_backup_id = pb.id
                {$where}
                ORDER BY k.tanggal_rencana ASC, k.id ASC
                LIMIT {$limit} OFFSET {$offset}";

        return $this->db->fetchAll($sql, $params);
    }

    public function getTotalFiltered(array $filters = []): int {
        [$where, $params] = $this->buildFilter($filters);

        $row = $this->db->fetch(
            "SELECT COUNT(*) AS total FROM {$this->table} k {$where}",
            $params
        );

        return (int) ($row['total'] ?? 0);
    }

    private function buildFilter(array $filters): array {
        $conditions = [];
        $params = [];

        if (!empty($filters['tahun']) && !empty($filters['bulan'])) {
            $awal = sprintf('%04d-%02d-01', (int) $filters['tahun'], (int) $filters['bulan']);
            $akhir = date('Y-m-t', strtotime($awal));
            $conditions[] = 'k.tanggal_rencana BETWEEN :awal AND :akhir';
            $params['awal'] = $awal;
            $params['akhir'] = $akhir;
        }

        if (!empty($filters['kanal_publikasi'])) {
            $conditions[] = 'k.kanal_publikasi = :kanal';
            $params['kanal'] = $filters['kanal_publikasi'];
        }

        if (!empty($filters['status'])) {
            $conditions[] = 'k.status = :status';
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['q'])) {
            $like = '%' . trim((string) $filters['q']) . '%';
            $conditions[] = '(k.judul_konten LIKE :q1 OR k.catatan LIKE :q2)';
            $params['q1'] = $like;
            $params['q2'] = $like;
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        return [$where, $params];
    }

    /**
     * Rekap progres satu bulan: realisasi Terbit dibanding target 20 slot.
     */
    public function getRekapBulanan(int $tahun, int $bulan): array {
        if ($bulan < 1 || $bulan > 12) {
            throw new InvalidArgumentException('Bulan harus 1-12.');
        }

        $awal = sprintf('%04d-%02d-01', $tahun, $bulan);
        $akhir = date('Y-m-t', strtotime($awal));

        $rows = $this->db->fetchAll(
            "SELECT status, COUNT(*) AS jumlah
             FROM {$this->table}
             WHERE tanggal_rencana BETWEEN :awal AND :akhir
             GROUP BY status",
            ['awal' => $awal, 'akhir' => $akhir]
        );

        $perStatus = array_fill_keys(self::STATUS, 0);
        $total = 0;
        foreach ($rows as $row) {
            $jumlah = (int) $row['jumlah'];
            $perStatus[$row['status']] = $jumlah;
            $total += $jumlah;
        }

        $terbit = $perStatus['Terbit'] ?? 0;

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'total_slot' => $total,
            'target' => self::TARGET_BULANAN,
            'terbit' => $terbit,
            'sisa_target' => max(0, self::TARGET_BULANAN - $terbit),
            'persen_realisasi' => self::TARGET_BULANAN > 0 ? round($terbit / self::TARGET_BULANAN * 100, 1) : 0.0,
            'per_status' => $perStatus,
        ];
    }

    public function getStats(int $tahun, int $bulan): array {
        return $this->getRekapBulanan($tahun, $bulan);
    }

    private function nullableString(mixed $value): ?string {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function normalizeDate(mixed $value): ?string {
        if ($value === null || $value === '') {
            return null;
        }

        $ts = strtotime((string) $value);

        return $ts === false ? null : date('Y-m-d', $ts);
    }

    private function normalizeEnum(mixed $value, array $allowed, string $label): string {
        $value = trim((string) $value);

        if (!in_array($value, $allowed, true)) {
            throw new InvalidArgumentException($label . ' tidak valid.');
        }

        return $value;
    }

    private function normalizeStatus(mixed $value): string {
        $value = trim((string) $value);

        return in_array($value, self::STATUS, true) ? $value : 'Terjadwal';
    }

    private function resolvePicId(mixed $value): ?int {
        if ($value === null || $value === '') {
            return null;
        }

        $id = (int) $value;
        $row = $this->db->fetch(
            "SELECT id FROM {$this->pegawaiTable} WHERE id = :id",
            ['id' => $id]
        );

        if ($row === null) {
            throw new InvalidArgumentException('PIC PST tidak ditemukan.');
        }

        return $id;
    }
}
