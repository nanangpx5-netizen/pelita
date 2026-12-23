<?php

/**
 * KonsultasiCatatan Model Class
 * Catatan/bukti konsultasi statistik PST + lampiran + generator kode.
 * @package PELITA
 * @version 1.0.0
 */
class KonsultasiCatatan {
    private Database $db;
    private string $table = 'konsultasi_catatan';
    private string $pegawaiTable = 'pegawai_pst';
    private string $permohonanTable = 'permohonan_layanan';

    public const KANAL = ['Tatap Muka', 'Halo PST', 'WhatsApp', 'Telekonsultasi', 'Email'];

    public function __construct() {
        $this->db = Database::getInstance();
    }

    private function now(): string {
        return date('Y-m-d H:i:s');
    }

    /**
     * Simpan catatan konsultasi baru.
     * Wajib: kanal, nama_konsumen, uraian_layanan.
     */
    public function create(array $data): int {
        $kanal = trim((string) ($data['kanal'] ?? ''));
        if (!in_array($kanal, self::KANAL, true)) {
            throw new InvalidArgumentException('Kanal konsultasi tidak valid.');
        }

        $nama = trim((string) ($data['nama_konsumen'] ?? ''));
        if ($nama === '') {
            throw new InvalidArgumentException('Nama konsumen wajib diisi.');
        }

        $uraian = trim((string) ($data['uraian_layanan'] ?? ''));
        if ($uraian === '') {
            throw new InvalidArgumentException('Uraian layanan wajib diisi.');
        }

        $tanggal = $this->normalizeDate($data['tanggal_konsultasi'] ?? null) ?: date('Y-m-d');
        $petugasId = $this->resolvePetugasId($data['petugas_id'] ?? null);
        $namaPetugas = $this->nullableString($data['nama_petugas'] ?? null);

        if ($petugasId !== null && $namaPetugas === null) {
            $pegawai = $this->db->fetch(
                "SELECT nama FROM {$this->pegawaiTable} WHERE id = :id",
                ['id' => $petugasId]
            );
            $namaPetugas = $pegawai['nama'] ?? null;
        }

        $permohonanId = $this->resolvePermohonanId($data['permohonan_id'] ?? null);

        $kode = trim((string) ($data['kode_catatan'] ?? ''));
        if ($kode === '') {
            $kode = $this->generateKodeCatatan($tanggal);
        }

        return $this->db->insert($this->table, [
            'permohonan_id' => $permohonanId,
            'kode_catatan' => $kode,
            'tanggal_konsultasi' => $tanggal,
            'waktu_konsultasi' => $this->normalizeWaktu($data['waktu_konsultasi'] ?? null),
            'kanal' => $kanal,
            'nama_konsumen' => $nama,
            'instansi' => $this->nullableString($data['instansi'] ?? null),
            'kontak' => $this->nullableString($data['kontak'] ?? null),
            'topik_diskusi' => $this->nullableString($data['topik_diskusi'] ?? null),
            'uraian_layanan' => $uraian,
            'tindak_lanjut' => $this->nullableString($data['tindak_lanjut'] ?? null),
            'tujuan_pelayanan' => $this->nullableString($data['tujuan_pelayanan'] ?? null),
            'petugas_id' => $petugasId,
            'nama_petugas' => $namaPetugas,
            'lampiran_path' => $this->nullableString($data['lampiran_path'] ?? null),
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ]);
    }

    /**
     * Generator kode catatan: KNS-YYMMDD-XXX (urut per tanggal konsultasi).
     */
    public function generateKodeCatatan(?string $tanggal = null): string {
        $ts = $tanggal !== null ? strtotime($tanggal) : time();
        if ($ts === false) {
            $ts = time();
        }

        $prefix = 'KNS-' . date('ymd', $ts) . '-';
        $row = $this->db->fetch(
            "SELECT kode_catatan FROM {$this->table}
             WHERE kode_catatan LIKE :prefix
             ORDER BY kode_catatan DESC LIMIT 1",
            ['prefix' => $prefix . '%']
        );

        $urut = 1;
        if ($row !== null) {
            $urut = (int) substr((string) $row['kode_catatan'], -3) + 1;
        }

        return $prefix . str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
    }

    public function getById(int $id): ?array {
        return $this->db->fetch(
            "SELECT k.*,
                    pg.nama AS petugas_nama, pg.jabatan AS petugas_jabatan, pg.nip AS petugas_nip,
                    pm.kode_tiket
             FROM {$this->table} k
             LEFT JOIN {$this->pegawaiTable} pg ON k.petugas_id = pg.id
             LEFT JOIN {$this->permohonanTable} pm ON k.permohonan_id = pm.id
             WHERE k.id = :id",
            ['id' => $id]
        );
    }

    /**
     * Data lengkap untuk halaman cetak laporan konsultasi.
     */
    public function getForPrint(int $id): ?array {
        $row = $this->getById($id);
        if ($row === null) {
            return null;
        }

        $row['lampiran_url'] = !empty($row['lampiran_path']) ? $row['lampiran_path'] : null;
        $row['lampiran_ext'] = !empty($row['lampiran_path'])
            ? strtolower(pathinfo((string) $row['lampiran_path'], PATHINFO_EXTENSION))
            : null;

        return $row;
    }

    /**
     * Update catatan konsultasi (whitelist field).
     */
    public function update(int $id, array $data): bool {
        $existing = $this->getById($id);
        if ($existing === null) {
            return false;
        }

        $fields = [];

        foreach (['instansi', 'kontak', 'topik_diskusi', 'tindak_lanjut', 'tujuan_pelayanan', 'nama_petugas', 'lampiran_path'] as $key) {
            if (array_key_exists($key, $data)) {
                $fields[$key] = $this->nullableString($data[$key]);
            }
        }

        if (array_key_exists('nama_konsumen', $data)) {
            $nama = trim((string) $data['nama_konsumen']);
            if ($nama === '') {
                throw new InvalidArgumentException('Nama konsumen wajib diisi.');
            }
            $fields['nama_konsumen'] = $nama;
        }

        if (array_key_exists('uraian_layanan', $data)) {
            $uraian = trim((string) $data['uraian_layanan']);
            if ($uraian === '') {
                throw new InvalidArgumentException('Uraian layanan wajib diisi.');
            }
            $fields['uraian_layanan'] = $uraian;
        }

        if (array_key_exists('kanal', $data)) {
            if (!in_array($data['kanal'], self::KANAL, true)) {
                throw new InvalidArgumentException('Kanal konsultasi tidak valid.');
            }
            $fields['kanal'] = $data['kanal'];
        }

        if (array_key_exists('tanggal_konsultasi', $data)) {
            $tanggal = $this->normalizeDate($data['tanggal_konsultasi']);
            if ($tanggal === null) {
                throw new InvalidArgumentException('Tanggal konsultasi tidak valid.');
            }
            $fields['tanggal_konsultasi'] = $tanggal;
        }

        if (array_key_exists('waktu_konsultasi', $data)) {
            $fields['waktu_konsultasi'] = $this->normalizeWaktu($data['waktu_konsultasi']);
        }

        if (array_key_exists('petugas_id', $data)) {
            $fields['petugas_id'] = $this->resolvePetugasId($data['petugas_id']);
        }

        if (array_key_exists('permohonan_id', $data)) {
            $fields['permohonan_id'] = $this->resolvePermohonanId($data['permohonan_id']);
        }

        if ($fields === []) {
            return true;
        }

        $fields['updated_at'] = $this->now();
        $this->db->update($this->table, $fields, 'id = :id', ['id' => $id]);

        return true;
    }

    public function delete(int $id): bool {
        $row = $this->getById($id);
        if ($row === null) {
            return false;
        }

        $deleted = $this->db->delete($this->table, 'id = :id', ['id' => $id]) > 0;
        if ($deleted && !empty($row['lampiran_path'])) {
            LampiranUploader::remove((string) $row['lampiran_path']);
        }

        return $deleted;
    }

    /**
     * Simpan lampiran konsultasi (jpg/jpeg/png/pdf, maks 5 MB).
     */
    public function simpanLampiran(array $file): ?string {
        return LampiranUploader::store($file, 'konsultasi');
    }

    // ------------------------------------------------------------------
    // Query & filter
    // ------------------------------------------------------------------

    public function getFiltered(array $filters = [], int $page = 1, int $limit = ITEMS_PER_PAGE): array {
        $page = max(1, $page);
        $limit = max(1, $limit);
        $offset = ($page - 1) * $limit;

        [$where, $params] = $this->buildFilter($filters);

        $sql = "SELECT k.*,
                       pg.nama AS petugas_nama,
                       pm.kode_tiket
                FROM {$this->table} k
                LEFT JOIN {$this->pegawaiTable} pg ON k.petugas_id = pg.id
                LEFT JOIN {$this->permohonanTable} pm ON k.permohonan_id = pm.id
                {$where}
                ORDER BY k.tanggal_konsultasi DESC, k.id DESC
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

        if (!empty($filters['kanal'])) {
            $conditions[] = 'k.kanal = :kanal';
            $params['kanal'] = $filters['kanal'];
        }

        if (!empty($filters['petugas_id'])) {
            $conditions[] = 'k.petugas_id = :petugas';
            $params['petugas'] = (int) $filters['petugas_id'];
        }

        if (!empty($filters['tanggal_dari'])) {
            $conditions[] = 'k.tanggal_konsultasi >= :dari';
            $params['dari'] = $filters['tanggal_dari'];
        }

        if (!empty($filters['tanggal_sampai'])) {
            $conditions[] = 'k.tanggal_konsultasi <= :sampai';
            $params['sampai'] = $filters['tanggal_sampai'];
        }

        if (!empty($filters['q'])) {
            $like = '%' . trim((string) $filters['q']) . '%';
            $conditions[] = '(k.kode_catatan LIKE :q1 OR k.nama_konsumen LIKE :q2 OR k.instansi LIKE :q3 OR k.topik_diskusi LIKE :q4)';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        return [$where, $params];
    }

    public function getStats(?string $bulan = null): array {
        $bulan = $bulan ?: date('Y-m');
        $awal = $bulan . '-01';
        $akhir = date('Y-m-t', strtotime($awal));

        $bulanIni = (int) $this->db->fetch(
            "SELECT COUNT(*) AS total FROM {$this->table} WHERE tanggal_konsultasi BETWEEN :awal AND :akhir",
            ['awal' => $awal, 'akhir' => $akhir]
        )['total'];

        $perKanal = $this->db->fetchAll(
            "SELECT kanal, COUNT(*) AS jumlah FROM {$this->table} GROUP BY kanal ORDER BY jumlah DESC"
        );

        return [
            'total' => $this->db->count($this->table),
            'bulan_ini' => $bulanIni,
            'dengan_lampiran' => $this->db->count($this->table, 'lampiran_path IS NOT NULL'),
            'per_kanal' => $perKanal,
        ];
    }

    // ------------------------------------------------------------------
    // Internal helpers
    // ------------------------------------------------------------------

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

    private function normalizeWaktu(mixed $value): ?string {
        $waktu = $this->nullableString($value);
        if ($waktu === null) {
            return null;
        }

        if (preg_match('/^\d{2}:\d{2}$/', $waktu) === 1) {
            $waktu .= ' WIB';
        }

        return substr($waktu, 0, 20);
    }

    private function resolvePetugasId(mixed $value): ?int {
        if ($value === null || $value === '') {
            return null;
        }

        $id = (int) $value;
        $row = $this->db->fetch(
            "SELECT id FROM {$this->pegawaiTable} WHERE id = :id",
            ['id' => $id]
        );

        if ($row === null) {
            throw new InvalidArgumentException('Petugas PST tidak ditemukan.');
        }

        return $id;
    }

    private function resolvePermohonanId(mixed $value): ?int {
        if ($value === null || $value === '') {
            return null;
        }

        $id = (int) $value;
        $row = $this->db->fetch(
            "SELECT id FROM {$this->permohonanTable} WHERE id = :id",
            ['id' => $id]
        );

        if ($row === null) {
            throw new InvalidArgumentException('Tiket permohonan tidak ditemukan.');
        }

        return $id;
    }
}
