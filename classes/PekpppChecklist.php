<?php

/**
 * PekpppChecklist Model Class
 * Checklist 58 item bukti dukung PEKPPP (6 aspek penilaian).
 * @package PELITA
 * @version 1.0.0
 */
class PekpppChecklist {
    private Database $db;
    private string $table = 'pekppp_checklist';

    public const STATUS = ['Belum Ada', 'Draf', 'Lengkap & Terverifikasi'];
    public const TOTAL_ITEM = 58;

    public const ASPEK_NAMA = [
        1 => 'Kebijakan Pelayanan',
        2 => 'Profesionalisme SDM',
        3 => 'Sarana dan Prasarana',
        4 => 'Sistem Informasi Pelayanan Publik (SIPP/SIPPN)',
        5 => 'Konsultasi dan Pengaduan',
        6 => 'Inovasi Pelayanan Publik',
    ];

    public function __construct() {
        $this->db = Database::getInstance();
    }

    private function now(): string {
        return date('Y-m-d H:i:s');
    }

    /**
     * Upsert item berdasarkan kode_item (dipakai skrip import, idempotent).
     */
    public function upsertItem(array $data): bool {
        $kode = trim((string) ($data['kode_item'] ?? ''));
        if ($kode === '') {
            throw new InvalidArgumentException('Kode item wajib diisi.');
        }

        $aspek = (int) ($data['aspek'] ?? 0);
        if (!isset(self::ASPEK_NAMA[$aspek])) {
            throw new InvalidArgumentException('Aspek harus 1-6.');
        }

        $dokumen = trim((string) ($data['nama_dokumen'] ?? ''));
        if ($dokumen === '') {
            throw new InvalidArgumentException('Nama dokumen wajib diisi.');
        }

        $fields = [
            'aspek' => $aspek,
            'nama_aspek' => self::ASPEK_NAMA[$aspek],
            'nama_dokumen' => $dokumen,
            'format_dokumen' => $this->nullableString($data['format_dokumen'] ?? null),
            'pic_utama' => $this->nullableString($data['pic_utama'] ?? null),
            'pic_backup' => $this->nullableString($data['pic_backup'] ?? null),
            'target_selesai' => $this->nullableString($data['target_selesai'] ?? null),
            'updated_at' => $this->now(),
        ];

        $opsional = [
            'status_kelengkapan' => $this->normalizeStatus($data['status_kelengkapan'] ?? 'Belum Ada'),
            'tautan_bukti' => $this->nullableString($data['tautan_bukti'] ?? null),
            'catatan_verifikator' => $this->nullableString($data['catatan_verifikator'] ?? null),
        ];

        $existing = $this->getByKode($kode);
        if ($existing !== null) {
            foreach ($opsional as $key => $value) {
                if (array_key_exists($key, $data)) {
                    $fields[$key] = $value;
                }
            }
            $this->db->update($this->table, $fields, 'kode_item = :kode', ['kode' => $kode]);
            return true;
        }

        $fields = array_merge($fields, $opsional, ['kode_item' => $kode]);
        $this->db->insert($this->table, $fields);

        return true;
    }

    public function getByKode(string $kode): ?array {
        return $this->db->fetch(
            "SELECT * FROM {$this->table} WHERE kode_item = :kode",
            ['kode' => $kode]
        );
    }

    public function getById(int $id): ?array {
        return $this->db->fetch(
            "SELECT * FROM {$this->table} WHERE id = :id",
            ['id' => $id]
        );
    }

    public function getAll(): array {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} ORDER BY aspek ASC, kode_item ASC"
        );
    }

    public function getFiltered(array $filters = [], int $page = 1, int $limit = ITEMS_PER_PAGE): array {
        $page = max(1, $page);
        $limit = max(1, $limit);
        $offset = ($page - 1) * $limit;

        [$where, $params] = $this->buildFilter($filters);

        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} {$where} ORDER BY aspek ASC, kode_item ASC LIMIT {$limit} OFFSET {$offset}",
            $params
        );
    }

    public function getTotalFiltered(array $filters = []): int {
        [$where, $params] = $this->buildFilter($filters);

        $row = $this->db->fetch(
            "SELECT COUNT(*) AS total FROM {$this->table} {$where}",
            $params
        );

        return (int) ($row['total'] ?? 0);
    }

    private function buildFilter(array $filters): array {
        $conditions = [];
        $params = [];

        if (!empty($filters['aspek'])) {
            $conditions[] = 'aspek = :aspek';
            $params['aspek'] = (int) $filters['aspek'];
        }

        if (!empty($filters['status_kelengkapan'])) {
            $conditions[] = 'status_kelengkapan = :status';
            $params['status'] = $filters['status_kelengkapan'];
        }

        if (!empty($filters['q'])) {
            $like = '%' . trim((string) $filters['q']) . '%';
            $conditions[] = '(kode_item LIKE :q1 OR nama_dokumen LIKE :q2 OR pic_utama LIKE :q3 OR catatan_verifikator LIKE :q4)';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        return [$where, $params];
    }

    public function updateItem(int $id, array $data): bool {
        if ($this->getById($id) === null) {
            return false;
        }

        $fields = [];

        foreach (['tautan_bukti', 'catatan_verifikator', 'target_selesai', 'pic_utama', 'pic_backup'] as $key) {
            if (array_key_exists($key, $data)) {
                $fields[$key] = $this->nullableString($data[$key]);
            }
        }

        if (array_key_exists('status_kelengkapan', $data)) {
            $fields['status_kelengkapan'] = $this->normalizeStatus($data['status_kelengkapan']);
        }

        if ($fields === []) {
            return true;
        }

        $fields['updated_at'] = $this->now();
        $this->db->update($this->table, $fields, 'id = :id', ['id' => $id]);

        return true;
    }

    /**
     * Ringkasan per aspek (1-6) beserta persentase item terverifikasi.
     */
    public function getRingkasanAspek(): array {
        $rows = $this->db->fetchAll(
            "SELECT aspek,
                    COUNT(*) AS total,
                    SUM(CASE WHEN status_kelengkapan = 'Belum Ada' THEN 1 ELSE 0 END) AS belum,
                    SUM(CASE WHEN status_kelengkapan = 'Draf' THEN 1 ELSE 0 END) AS draf,
                    SUM(CASE WHEN status_kelengkapan = 'Lengkap & Terverifikasi' THEN 1 ELSE 0 END) AS lengkap
             FROM {$this->table}
             GROUP BY aspek"
        );

        $byAspek = [];
        foreach ($rows as $row) {
            $byAspek[(int) $row['aspek']] = $row;
        }

        $hasil = [];
        foreach (self::ASPEK_NAMA as $aspek => $nama) {
            $row = $byAspek[$aspek] ?? null;
            $total = (int) ($row['total'] ?? 0);
            $lengkap = (int) ($row['lengkap'] ?? 0);
            $hasil[$aspek] = [
                'aspek' => $aspek,
                'nama_aspek' => $nama,
                'total' => $total,
                'belum' => (int) ($row['belum'] ?? 0),
                'draf' => (int) ($row['draf'] ?? 0),
                'lengkap' => $lengkap,
                'persen' => $total > 0 ? round($lengkap / $total * 100, 1) : 0.0,
            ];
        }

        return $hasil;
    }

    /**
     * Skor kesiapan PEKPPP: persentase item Lengkap & Terverifikasi.
     */
    public function getSkorKesiapan(): array {
        $total = $this->db->count($this->table);
        $lengkap = $this->db->count($this->table, "status_kelengkapan = 'Lengkap & Terverifikasi'");
        $draf = $this->db->count($this->table, "status_kelengkapan = 'Draf'");

        return [
            'total' => $total,
            'lengkap' => $lengkap,
            'draf' => $draf,
            'belum' => max(0, $total - $lengkap - $draf),
            'persen_kesiapan' => $total > 0 ? round($lengkap / $total * 100, 1) : 0.0,
        ];
    }

    private function nullableString(mixed $value): ?string {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' || $value === '-' ? null : $value;
    }

    private function normalizeStatus(mixed $value): string {
        $value = trim((string) $value);

        return in_array($value, self::STATUS, true) ? $value : 'Belum Ada';
    }
}
