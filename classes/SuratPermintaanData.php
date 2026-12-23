<?php

/**
 * SuratPermintaanData Model Class
 * Tracking surat permintaan data lintas instansi (OPD/BI/Disnaker, dll.),
 * status balasan, arsip PDF, SLA, dan statistik ringkas.
 * @package PELITA
 * @version 1.0.0
 */
class SuratPermintaanData {
    private Database $db;
    private string $table = 'surat_permintaan_data';
    private string $pegawaiTable = 'pegawai_pst';
    private string $permohonanTable = 'permohonan_layanan';

    public const STATUS = ['Masuk', 'Diproses', 'Dibalas', 'Selesai'];
    public const TIM_TEKNIS = ['PST', 'Sosial', 'Produksi', 'Distribusi', 'Nerwilis', 'IPDS', 'Umum'];
    public const SLA_HARI_KERJA = 5;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    private function now(): string {
        return date('Y-m-d H:i:s');
    }

    /**
     * Simpan surat permintaan data masuk.
     * Wajib: nomor_surat_masuk, instansi_pengirim.
     */
    public function create(array $data): int {
        $nomor = trim((string) ($data['nomor_surat_masuk'] ?? ''));
        if ($nomor === '') {
            throw new InvalidArgumentException('Nomor surat masuk wajib diisi.');
        }

        $instansi = trim((string) ($data['instansi_pengirim'] ?? ''));
        if ($instansi === '') {
            throw new InvalidArgumentException('Instansi pengirim wajib diisi.');
        }

        $tanggalDiterima = $this->normalizeDate($data['tanggal_diterima'] ?? null) ?: date('Y-m-d');
        $status = (string) ($data['status'] ?? 'Masuk');
        if (!in_array($status, self::STATUS, true)) {
            $status = 'Masuk';
        }

        $batasSla = $this->normalizeDate($data['batas_sla'] ?? null)
            ?: $this->hitungBatasSla($tanggalDiterima, self::SLA_HARI_KERJA);

        return $this->db->insert($this->table, [
            'permohonan_id' => $this->resolvePermohonanId($data['permohonan_id'] ?? null),
            'nomor_surat_masuk' => $nomor,
            'tanggal_surat' => $this->normalizeDate($data['tanggal_surat'] ?? null),
            'tanggal_diterima' => $tanggalDiterima,
            'instansi_pengirim' => $instansi,
            'perihal' => $this->nullableString($data['perihal'] ?? null),
            'daftar_indikator' => $this->nullableString($data['daftar_indikator'] ?? null),
            'tim_teknis' => $this->normalizeTim($data['tim_teknis'] ?? null),
            'pic_pegawai_id' => $this->resolvePicId($data['pic_pegawai_id'] ?? null),
            'batas_sla' => $batasSla,
            'status' => $status,
            'nomor_surat_balasan' => $this->nullableString($data['nomor_surat_balasan'] ?? null),
            'tanggal_balasan' => $this->normalizeDate($data['tanggal_balasan'] ?? null),
            'arsip_masuk_path' => $this->nullableString($data['arsip_masuk_path'] ?? null),
            'arsip_balasan_path' => $this->nullableString($data['arsip_balasan_path'] ?? null),
            'catatan' => $this->nullableString($data['catatan'] ?? null),
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ]);
    }

    /**
     * Batas SLA: N hari kerja sejak tanggal mulai (Sabtu/Minggu dilewati).
     */
    public function hitungBatasSla(string $mulai, int $hariKerja = self::SLA_HARI_KERJA): string {
        $ts = strtotime($mulai);
        if ($ts === false) {
            $ts = time();
        }

        $hariKerja = max(1, $hariKerja);
        $ditambah = 0;

        while ($ditambah < $hariKerja) {
            $ts = strtotime('+1 day', $ts);
            if ((int) date('N', $ts) < 6) {
                $ditambah++;
            }
        }

        return date('Y-m-d', $ts);
    }

    public function getById(int $id): ?array {
        return $this->db->fetch(
            "SELECT s.*,
                    pg.nama AS pic_nama, pg.jabatan AS pic_jabatan,
                    pm.kode_tiket
             FROM {$this->table} s
             LEFT JOIN {$this->pegawaiTable} pg ON s.pic_pegawai_id = pg.id
             LEFT JOIN {$this->permohonanTable} pm ON s.permohonan_id = pm.id
             WHERE s.id = :id",
            ['id' => $id]
        );
    }

    /**
     * Update field surat (whitelist).
     */
    public function update(int $id, array $data): bool {
        if ($this->getById($id) === null) {
            return false;
        }

        $fields = [];

        foreach (['perihal', 'daftar_indikator', 'nomor_surat_balasan', 'arsip_masuk_path', 'arsip_balasan_path', 'catatan'] as $key) {
            if (array_key_exists($key, $data)) {
                $fields[$key] = $this->nullableString($data[$key]);
            }
        }

        if (array_key_exists('nomor_surat_masuk', $data)) {
            $nomor = trim((string) $data['nomor_surat_masuk']);
            if ($nomor === '') {
                throw new InvalidArgumentException('Nomor surat masuk wajib diisi.');
            }
            $fields['nomor_surat_masuk'] = $nomor;
        }

        if (array_key_exists('instansi_pengirim', $data)) {
            $instansi = trim((string) $data['instansi_pengirim']);
            if ($instansi === '') {
                throw new InvalidArgumentException('Instansi pengirim wajib diisi.');
            }
            $fields['instansi_pengirim'] = $instansi;
        }

        foreach (['tanggal_surat', 'tanggal_diterima', 'batas_sla', 'tanggal_balasan'] as $dateField) {
            if (array_key_exists($dateField, $data)) {
                $fields[$dateField] = $this->normalizeDate($data[$dateField]);
            }
        }

        if (array_key_exists('tim_teknis', $data)) {
            $fields['tim_teknis'] = $this->normalizeTim($data['tim_teknis']);
        }

        if (array_key_exists('pic_pegawai_id', $data)) {
            $fields['pic_pegawai_id'] = $this->resolvePicId($data['pic_pegawai_id']);
        }

        if (array_key_exists('permohonan_id', $data)) {
            $fields['permohonan_id'] = $this->resolvePermohonanId($data['permohonan_id']);
        }

        if (array_key_exists('status', $data)) {
            if (!in_array($data['status'], self::STATUS, true)) {
                throw new InvalidArgumentException('Status surat tidak valid.');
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

    /**
     * Catat surat balasan: nomor, tanggal, arsip, dan status (default Dibalas).
     */
    public function updateBalasan(
        int $id,
        string $nomorSuratBalasan,
        ?string $tanggalBalasan = null,
        ?string $arsipBalasanPath = null,
        string $status = 'Dibalas'
    ): bool {
        $nomor = trim($nomorSuratBalasan);
        if ($nomor === '') {
            throw new InvalidArgumentException('Nomor surat balasan wajib diisi.');
        }
        if (!in_array($status, self::STATUS, true)) {
            throw new InvalidArgumentException('Status surat tidak valid.');
        }
        if ($this->getById($id) === null) {
            return false;
        }

        $fields = [
            'nomor_surat_balasan' => $nomor,
            'tanggal_balasan' => $this->normalizeDate($tanggalBalasan) ?: date('Y-m-d'),
            'status' => $status,
            'updated_at' => $this->now(),
        ];

        if ($arsipBalasanPath !== null && $arsipBalasanPath !== '') {
            $fields['arsip_balasan_path'] = $arsipBalasanPath;
        }

        $this->db->update($this->table, $fields, 'id = :id', ['id' => $id]);

        return true;
    }

    public function selesai(int $id): bool {
        return $this->update($id, ['status' => 'Selesai']);
    }

    public function delete(int $id): bool {
        $row = $this->getById($id);
        if ($row === null) {
            return false;
        }

        $deleted = $this->db->delete($this->table, 'id = :id', ['id' => $id]) > 0;
        if ($deleted) {
            LampiranUploader::remove($row['arsip_masuk_path'] ?? null);
            LampiranUploader::remove($row['arsip_balasan_path'] ?? null);
        }

        return $deleted;
    }

    /**
     * Simpan arsip PDF surat (masuk/balasan).
     */
    public function simpanArsip(array $file): ?string {
        return LampiranUploader::store($file, 'surat', ['pdf']);
    }

    // ------------------------------------------------------------------
    // Query & filter
    // ------------------------------------------------------------------

    public function getFiltered(array $filters = [], int $page = 1, int $limit = ITEMS_PER_PAGE): array {
        $page = max(1, $page);
        $limit = max(1, $limit);
        $offset = ($page - 1) * $limit;

        [$where, $params] = $this->buildFilter($filters);

        $sql = "SELECT s.*,
                       pg.nama AS pic_nama,
                       pm.kode_tiket
                FROM {$this->table} s
                LEFT JOIN {$this->pegawaiTable} pg ON s.pic_pegawai_id = pg.id
                LEFT JOIN {$this->permohonanTable} pm ON s.permohonan_id = pm.id
                {$where}
                ORDER BY s.tanggal_diterima DESC, s.id DESC
                LIMIT {$limit} OFFSET {$offset}";

        return $this->db->fetchAll($sql, $params);
    }

    public function getTotalFiltered(array $filters = []): int {
        [$where, $params] = $this->buildFilter($filters);

        $row = $this->db->fetch(
            "SELECT COUNT(*) AS total FROM {$this->table} s {$where}",
            $params
        );

        return (int) ($row['total'] ?? 0);
    }

    private function buildFilter(array $filters): array {
        $conditions = [];
        $params = [];

        if (!empty($filters['status'])) {
            $conditions[] = 's.status = :status';
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['tim_teknis'])) {
            $conditions[] = 's.tim_teknis = :tim';
            $params['tim'] = $filters['tim_teknis'];
        }

        if (!empty($filters['pic_pegawai_id'])) {
            $conditions[] = 's.pic_pegawai_id = :pic';
            $params['pic'] = (int) $filters['pic_pegawai_id'];
        }

        if (!empty($filters['tanggal_dari'])) {
            $conditions[] = 's.tanggal_diterima >= :dari';
            $params['dari'] = $filters['tanggal_dari'];
        }

        if (!empty($filters['tanggal_sampai'])) {
            $conditions[] = 's.tanggal_diterima <= :sampai';
            $params['sampai'] = $filters['tanggal_sampai'];
        }

        if (!empty($filters['q'])) {
            $like = '%' . trim((string) $filters['q']) . '%';
            $conditions[] = '(s.nomor_surat_masuk LIKE :q1 OR s.instansi_pengirim LIKE :q2 OR s.perihal LIKE :q3 OR s.daftar_indikator LIKE :q4 OR s.nomor_surat_balasan LIKE :q5)';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
            $params['q5'] = $like;
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        return [$where, $params];
    }

    /**
     * Surat aktif yang mendekati / melewati SLA, paling mendesak lebih dulu.
     */
    public function getPrioritasSla(int $limit = 10): array {
        $limit = max(1, $limit);

        $rows = $this->db->fetchAll(
            "SELECT s.*, pg.nama AS pic_nama
             FROM {$this->table} s
             LEFT JOIN {$this->pegawaiTable} pg ON s.pic_pegawai_id = pg.id
             WHERE s.status NOT IN ('Dibalas', 'Selesai')
               AND s.batas_sla IS NOT NULL
               AND s.batas_sla <= :batas
             ORDER BY s.batas_sla ASC, s.id ASC",
            ['batas' => date('Y-m-d', strtotime('+1 day'))]
        );

        $prioritas = [];
        foreach ($rows as $row) {
            $sla = $this->getSlaInfo($row);
            if (!in_array($sla['state'], ['mendekati', 'lewat'], true)) {
                continue;
            }
            $row['sla'] = $sla;
            $prioritas[] = $row;
            if (count($prioritas) >= $limit) {
                break;
            }
        }

        return $prioritas;
    }

    /**
     * Indikator SLA surat.
     * state: aman | mendekati | lewat | selesai | selesai_lewat | tanpa_sla
     */    public function getSlaInfo(array $row, ?string $sekarang = null): array {
        $now = strtotime($sekarang ?? $this->now()) ?: time();

        if (empty($row['batas_sla'])) {
            return [
                'state' => 'tanpa_sla',
                'label' => 'Tanpa SLA',
                'sisa_hari' => null,
                'class' => 'bg-slate-100 text-slate-600',
            ];
        }

        $batas = strtotime((string) $row['batas_sla'] . ' 23:59:59');
        if ($batas === false) {
            return [
                'state' => 'tanpa_sla',
                'label' => 'Tanpa SLA',
                'sisa_hari' => null,
                'class' => 'bg-slate-100 text-slate-600',
            ];
        }

        if (in_array($row['status'] ?? '', ['Dibalas', 'Selesai'], true)) {
            $selesai = !empty($row['tanggal_balasan'])
                ? (strtotime((string) $row['tanggal_balasan'] . ' 23:59:59') ?: $now)
                : $now;
            $tepat = $selesai <= $batas;

            return [
                'state' => $tepat ? 'selesai' : 'selesai_lewat',
                'label' => $tepat ? 'Selesai tepat waktu' : 'Selesai melewati SLA',
                'sisa_hari' => round(($batas - $selesai) / 86400, 1),
                'class' => $tepat ? 'bg-emerald-100 text-emerald-700' : 'bg-orange-100 text-orange-700',
            ];
        }

        $selisih = $batas - $now;
        $sisaHari = round($selisih / 86400, 1);

        if ($selisih < 0) {
            return [
                'state' => 'lewat',
                'label' => 'Lewat SLA',
                'sisa_hari' => $sisaHari,
                'class' => 'bg-red-100 text-red-700',
            ];
        }

        if ($selisih <= 86400) {
            return [
                'state' => 'mendekati',
                'label' => 'Mendekati batas',
                'sisa_hari' => $sisaHari,
                'class' => 'bg-yellow-100 text-yellow-700',
            ];
        }

        return [
            'state' => 'aman',
            'label' => 'Aman',
            'sisa_hari' => $sisaHari,
            'class' => 'bg-green-100 text-green-700',
        ];
    }

    public function getStats(?string $bulan = null): array {
        $bulan = $bulan ?: date('Y-m');
        $awal = $bulan . '-01';
        $akhir = date('Y-m-t', strtotime($awal));
        $today = date('Y-m-d');

        $row = $this->db->fetch(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status = 'Masuk' THEN 1 ELSE 0 END) AS masuk,
                    SUM(CASE WHEN status = 'Diproses' THEN 1 ELSE 0 END) AS diproses,
                    SUM(CASE WHEN status = 'Dibalas' THEN 1 ELSE 0 END) AS dibalas,
                    SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai,
                    SUM(CASE WHEN status NOT IN ('Dibalas', 'Selesai') AND batas_sla IS NOT NULL AND batas_sla < :today THEN 1 ELSE 0 END) AS lewat_sla,
                    SUM(CASE WHEN tanggal_diterima BETWEEN :awal AND :akhir THEN 1 ELSE 0 END) AS bulan_ini
             FROM {$this->table}",
            ['today' => $today, 'awal' => $awal, 'akhir' => $akhir]
        );

        $perTim = $this->db->fetchAll(
            "SELECT tim_teknis, COUNT(*) AS jumlah
             FROM {$this->table}
             WHERE tim_teknis IS NOT NULL
             GROUP BY tim_teknis ORDER BY jumlah DESC"
        );

        return [
            'total' => (int) ($row['total'] ?? 0),
            'masuk' => (int) ($row['masuk'] ?? 0),
            'diproses' => (int) ($row['diproses'] ?? 0),
            'dibalas' => (int) ($row['dibalas'] ?? 0),
            'selesai' => (int) ($row['selesai'] ?? 0),
            'lewat_sla' => (int) ($row['lewat_sla'] ?? 0),
            'bulan_ini' => (int) ($row['bulan_ini'] ?? 0),
            'per_tim' => $perTim,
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

    private function normalizeTim(mixed $value): ?string {
        $tim = trim((string) $value);

        if ($tim === '') {
            return null;
        }

        if (!in_array($tim, self::TIM_TEKNIS, true)) {
            throw new InvalidArgumentException('Tim teknis tidak valid.');
        }

        return $tim;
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
