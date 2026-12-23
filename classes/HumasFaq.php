<?php

/**
 * HumasFaq Model Class
 * Bank jawaban baku (wadah jawaban A) untuk Humas/PPID PST.
 * @package PELITA
 * @version 1.0.0
 */
class HumasFaq {
    private Database $db;
    private string $table = 'humas_faq';

    public const KATEGORI = [
        'Permintaan Data/PST',
        'Email / Korespondensi',
        'PPID / SP4N-LAPOR!',
        'Umum',
        'Teknis',
    ];

    public const STATUS = ['Aktif', 'Nonaktif'];

    public function __construct() {
        $this->db = Database::getInstance();
    }

    private function now(): string {
        return date('Y-m-d H:i:s');
    }

    public function create(array $data): int {
        $kategori = (string) ($data['kategori'] ?? '');
        if (!in_array($kategori, self::KATEGORI, true)) {
            throw new InvalidArgumentException('Kategori FAQ tidak valid.');
        }

        $jawaban = trim((string) ($data['draf_jawaban'] ?? ''));
        if ($jawaban === '') {
            throw new InvalidArgumentException('Draf jawaban wajib diisi.');
        }

        $status = (string) ($data['status'] ?? 'Aktif');
        if (!in_array($status, self::STATUS, true)) {
            $status = 'Aktif';
        }

        $kode = trim((string) ($data['kode_faq'] ?? ''));
        if ($kode === '') {
            $kode = $this->generateKodeFaq();
        }

        return $this->db->insert($this->table, [
            'kode_faq' => $kode,
            'kategori' => $kategori,
            'kata_kunci' => $this->nullableString($data['kata_kunci'] ?? null),
            'tautan_pendukung' => $this->nullableString($data['tautan_pendukung'] ?? null),
            'draf_jawaban' => $jawaban,
            'disetujui_oleh' => $this->nullableString($data['disetujui_oleh'] ?? null),
            'catatan_tambahan' => $this->nullableString($data['catatan_tambahan'] ?? null),
            'status' => $status,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ]);
    }

    public function update(int $id, array $data): bool {
        if ($this->getById($id) === null) {
            return false;
        }

        $fields = [];

        foreach (['kata_kunci', 'tautan_pendukung', 'disetujui_oleh', 'catatan_tambahan'] as $key) {
            if (array_key_exists($key, $data)) {
                $fields[$key] = $this->nullableString($data[$key]);
            }
        }

        if (array_key_exists('kategori', $data)) {
            if (!in_array($data['kategori'], self::KATEGORI, true)) {
                throw new InvalidArgumentException('Kategori FAQ tidak valid.');
            }
            $fields['kategori'] = $data['kategori'];
        }

        if (array_key_exists('draf_jawaban', $data)) {
            $jawaban = trim((string) $data['draf_jawaban']);
            if ($jawaban === '') {
                throw new InvalidArgumentException('Draf jawaban wajib diisi.');
            }
            $fields['draf_jawaban'] = $jawaban;
        }

        if (array_key_exists('status', $data)) {
            if (!in_array($data['status'], self::STATUS, true)) {
                throw new InvalidArgumentException('Status FAQ tidak valid.');
            }
            $fields['status'] = $data['status'];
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
            "SELECT * FROM {$this->table} WHERE id = :id",
            ['id' => $id]
        );
    }

    public function getAll(bool $aktifSaja = false): array {
        $where = $aktifSaja ? "WHERE status = 'Aktif'" : '';

        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} {$where} ORDER BY kode_faq ASC"
        );
    }

    /**
     * FAQ aktif siap copy-paste.
     */
    public function getAktif(): array {
        return $this->getAll(true);
    }

    /**
     * Pencarian kata kunci pada kode, kategori, kata kunci, dan jawaban.
     */
    public function cari(string $q, bool $aktifSaja = true): array {
        $like = '%' . trim($q) . '%';
        $conditions = '(kode_faq LIKE :q1 OR kategori LIKE :q2 OR kata_kunci LIKE :q3 OR draf_jawaban LIKE :q4)';
        $params = ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];

        if ($aktifSaja) {
            $conditions .= " AND status = 'Aktif'";
        }

        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} WHERE {$conditions} ORDER BY kode_faq ASC",
            $params
        );
    }

    /**
     * Kode FAQ berikutnya: FAQ-04, FAQ-05, dst.
     */
    public function generateKodeFaq(): string {
        $rows = $this->db->fetchAll(
            "SELECT kode_faq FROM {$this->table} WHERE kode_faq LIKE 'FAQ-%'"
        );

        $max = 0;
        foreach ($rows as $row) {
            $angka = (int) substr((string) $row['kode_faq'], 4);
            $max = max($max, $angka);
        }

        return sprintf('FAQ-%02d', $max + 1);
    }

    public function getStats(): array {
        return [
            'total' => $this->db->count($this->table),
            'aktif' => $this->db->count($this->table, "status = 'Aktif'"),
            'nonaktif' => $this->db->count($this->table, "status = 'Nonaktif'"),
        ];
    }

    private function nullableString(mixed $value): ?string {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
