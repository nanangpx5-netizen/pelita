<?php

/**
 * KipChecklist Model Class
 * Checklist 75 item bukti dukung Portal PPID & Halo KIP.
 * @package PELITA
 * @version 1.0.0
 */
class KipChecklist {
    private Database $db;
    private string $table = 'kip_checklist';
    private string $pegawaiTable = 'pegawai_pst';

    public const BASELINE = ['Kosong', 'Sebagian', 'Lengkap', 'Perlu Verifikasi'];
    public const STATUS = ['Kosong', 'Sebagian', 'Lengkap', 'Perlu Pemutakhiran'];
    public const TOTAL_ITEM = 75;
    public const GAP_ITEMS = [57, 58];

    public const PRIORITAS = ['OK', 'P0', 'P1', 'P2'];
    public const STATUS_DRIVE = ['Ada', 'Sebagian', 'Kosong'];
    public const STATUS_PORTAL = ['Sudah Tayang', 'Belum Tayang', 'Perlu Update'];
    public const TARGET_SKOR_SAQ = 80.0;

    /**
     * Bobot per butir SAQ (skala 0-100) mengikuti bobot indikator resmi
     * Pedoman Umum Monev KIP 2026 dibagi jumlah butir indikator.
     */
    public const BOBOT_INDIKATOR = [
        'Kualitas Informasi' => 1.1765,
        'Jenis Informasi' => 1.5385,
        'Pelayanan Informasi' => 2.2222,
        'Sarana Prasarana' => 0.5882,
        'Digitalisasi' => 2.5000,
        'Komitmen Organisasi' => 1.0714,
    ];

    public function __construct() {
        $this->db = Database::getInstance();
    }

    private function now(): string {
        return date('Y-m-d H:i:s');
    }

    /**
     * Upsert satu item berdasarkan no_item (dipakai skrip import, idempotent).
     */
    public function upsertItem(array $data): bool {
        $noItem = (int) ($data['no_item'] ?? 0);
        if ($noItem < 1 || $noItem > self::TOTAL_ITEM) {
            throw new InvalidArgumentException('Nomor item harus 1-75.');
        }

        $item = trim((string) ($data['item_bukti_dukung'] ?? ''));
        if ($item === '') {
            throw new InvalidArgumentException('Item bukti dukung wajib diisi.');
        }

        $baseline = $this->normalizeBaseline($data['baseline_2026'] ?? 'Kosong');
        $kategori = $this->nullableString($data['kategori_saq'] ?? null);

        $fields = [
            'item_bukti_dukung' => $item,
            'kategori_saq' => $kategori,
            'pic_nama' => $this->nullableString($data['pic_nama'] ?? null),
            'pic_pegawai_id' => $this->resolvePicId($data['pic_pegawai_id'] ?? null),
            'target_waktu' => $this->nullableString($data['target_waktu'] ?? null),
            'baseline_2026' => $baseline,
            'status_2027' => $this->normalizeStatus($data['status_2027'] ?? 'Kosong'),
            'tautan_bukti' => $this->nullableString($data['tautan_bukti'] ?? null),
            'catatan_tindak_lanjut' => $this->nullableString($data['catatan_tindak_lanjut'] ?? null),
            'bobot_poin' => array_key_exists('bobot_poin', $data)
                ? (float) $data['bobot_poin']
                : $this->bobotUntukKategori($kategori),
            'updated_at' => $this->now(),
        ];

        $opsional = [
            'prioritas_audit' => $this->normalizePrioritas($data['prioritas_audit'] ?? 'OK'),
            'status_drive' => array_key_exists('status_drive', $data)
                ? $this->normalizeStatusDrive($data['status_drive'])
                : $this->deriveStatusDrive($baseline),
            'status_portal_ppid' => $this->normalizeStatusPortal($data['status_portal_ppid'] ?? 'Belum Tayang'),
        ];

        $existing = $this->getByNoItem($noItem);
        if ($existing !== null) {
            // Keputusan audit admin dipertahankan bila import tidak mengirim ulang.
            foreach ($opsional as $key => $value) {
                if (array_key_exists($key, $data)) {
                    $fields[$key] = $value;
                }
            }
            $this->db->update($this->table, $fields, 'no_item = :no', ['no' => $noItem]);
            return true;
        }

        $fields = array_merge($fields, $opsional, ['no_item' => $noItem]);
        $this->db->insert($this->table, $fields);

        return true;
    }

    /**
     * Bobot butir SAQ (0-100) dari kategori/indikator.
     */
    public function bobotUntukKategori(?string $kategori): float {
        $kategori = trim((string) $kategori);

        if (str_starts_with($kategori, 'Kualitas Informasi')) {
            return self::BOBOT_INDIKATOR['Kualitas Informasi'];
        }
        if (str_starts_with($kategori, 'Jenis Informasi')
            || $kategori === 'Daftar Informasi Publik'
            || $kategori === 'Informasi Dikecualikan') {
            return self::BOBOT_INDIKATOR['Jenis Informasi'];
        }
        if (str_starts_with($kategori, 'Pelayanan Informasi')) {
            return self::BOBOT_INDIKATOR['Pelayanan Informasi'];
        }
        if (str_starts_with($kategori, 'Sarana')) {
            return self::BOBOT_INDIKATOR['Sarana Prasarana'];
        }
        if (str_starts_with($kategori, 'Digitalisasi')) {
            return self::BOBOT_INDIKATOR['Digitalisasi'];
        }
        if (str_starts_with($kategori, 'Komitmen Organisasi')) {
            return self::BOBOT_INDIKATOR['Komitmen Organisasi'];
        }

        return 0.0;
    }

    public function getByNoItem(int $noItem): ?array {
        return $this->db->fetch(
            "SELECT * FROM {$this->table} WHERE no_item = :no",
            ['no' => $noItem]
        );
    }

    public function getById(int $id): ?array {
        return $this->db->fetch(
            "SELECT * FROM {$this->table} WHERE id = :id",
            ['id' => $id]
        );
    }

    public function getAll(): array {
        return $this->db->fetchAll("SELECT * FROM {$this->table} ORDER BY no_item ASC");
    }

    public function getFiltered(array $filters = [], int $page = 1, int $limit = ITEMS_PER_PAGE): array {
        $page = max(1, $page);
        $limit = max(1, $limit);
        $offset = ($page - 1) * $limit;

        [$where, $params] = $this->buildFilter($filters);

        $sql = "SELECT * FROM {$this->table} {$where} ORDER BY no_item ASC LIMIT {$limit} OFFSET {$offset}";

        return $this->db->fetchAll($sql, $params);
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

        if (!empty($filters['status_2027'])) {
            $conditions[] = 'status_2027 = :status';
            $params['status'] = $filters['status_2027'];
        }

        if (!empty($filters['kategori_saq'])) {
            $conditions[] = 'kategori_saq = :kategori';
            $params['kategori'] = $filters['kategori_saq'];
        }

        if (!empty($filters['baseline_2026'])) {
            $conditions[] = 'baseline_2026 = :baseline';
            $params['baseline'] = $filters['baseline_2026'];
        }

        if (!empty($filters['prioritas_audit'])) {
            $conditions[] = 'prioritas_audit = :prioritas';
            $params['prioritas'] = $filters['prioritas_audit'];
        }

        if (!empty($filters['q'])) {
            $like = '%' . trim((string) $filters['q']) . '%';
            $conditions[] = '(item_bukti_dukung LIKE :q1 OR pic_nama LIKE :q2 OR catatan_tindak_lanjut LIKE :q3)';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        return [$where, $params];
    }

    /**
     * Update cepat status, tautan bukti, catatan, PIC, atau baseline.
     */
    public function updateItem(int $id, array $data): bool {
        if ($this->getById($id) === null) {
            return false;
        }

        $fields = [];

        if (array_key_exists('status_2027', $data)) {
            $fields['status_2027'] = $this->normalizeStatus($data['status_2027']);
        }

        if (array_key_exists('baseline_2026', $data)) {
            $fields['baseline_2026'] = $this->normalizeBaseline($data['baseline_2026']);
        }

        foreach (['tautan_bukti', 'catatan_tindak_lanjut'] as $key) {
            if (array_key_exists($key, $data)) {
                $fields[$key] = $this->nullableString($data[$key]);
            }
        }

        if (array_key_exists('pic_pegawai_id', $data)) {
            $fields['pic_pegawai_id'] = $this->resolvePicId($data['pic_pegawai_id']);
        }

        if (array_key_exists('bobot_poin', $data)) {
            $fields['bobot_poin'] = max(0, (float) $data['bobot_poin']);
        }

        if (array_key_exists('prioritas_audit', $data)) {
            $fields['prioritas_audit'] = $this->normalizePrioritas($data['prioritas_audit']);
        }

        if (array_key_exists('status_drive', $data)) {
            $fields['status_drive'] = $this->normalizeStatusDrive($data['status_drive']);
        }

        if (array_key_exists('status_portal_ppid', $data)) {
            $fields['status_portal_ppid'] = $this->normalizeStatusPortal($data['status_portal_ppid']);
        }

        if ($fields === []) {
            return true;
        }

        $fields['updated_at'] = $this->now();
        $this->db->update($this->table, $fields, 'id = :id', ['id' => $id]);

        return true;
    }

    public function getKategoriList(): array {
        $rows = $this->db->fetchAll(
            "SELECT DISTINCT kategori_saq FROM {$this->table}
             WHERE kategori_saq IS NOT NULL AND kategori_saq <> ''
             ORDER BY kategori_saq ASC"
        );

        return array_column($rows, 'kategori_saq');
    }

    /**
     * Ringkasan progres Halo KIP.
     * Persentase ada bukti = (Lengkap + Sebagian) / total x 100.
     */
    public function getRingkasan(): array {
        $row = $this->db->fetch(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status_2027 = 'Lengkap' THEN 1 ELSE 0 END) AS lengkap,
                    SUM(CASE WHEN status_2027 = 'Sebagian' THEN 1 ELSE 0 END) AS sebagian,
                    SUM(CASE WHEN status_2027 = 'Kosong' THEN 1 ELSE 0 END) AS kosong,
                    SUM(CASE WHEN status_2027 = 'Perlu Pemutakhiran' THEN 1 ELSE 0 END) AS perlu_pemutakhiran
             FROM {$this->table}"
        );

        $total = (int) ($row['total'] ?? 0);
        $lengkap = (int) ($row['lengkap'] ?? 0);
        $sebagian = (int) ($row['sebagian'] ?? 0);

        return [
            'total' => $total,
            'lengkap' => $lengkap,
            'sebagian' => $sebagian,
            'kosong' => (int) ($row['kosong'] ?? 0),
            'perlu_pemutakhiran' => (int) ($row['perlu_pemutakhiran'] ?? 0),
            'persen_ada_bukti' => $total > 0 ? round(($lengkap + $sebagian) / $total * 100, 1) : 0.0,
            'gap_items' => $this->db->fetchAll(
                "SELECT * FROM {$this->table} WHERE no_item IN (57, 58) ORDER BY no_item ASC"
            ),
        ];
    }

    /**
     * Simulasi skor SAQ (skala 0-100) berdasarkan bobot butir yang
     * berstatus Lengkap dan sudah tayang di portal PPID.
     */
    public function getSimulasiSkorSaq(): array {
        $rows = $this->getAll();

        $totalBobot = 0.0;
        $skor = 0.0;
        $jumlahLengkapTayang = 0;
        $prioritasP0 = [];

        foreach ($rows as $row) {
            $bobot = (float) ($row['bobot_poin'] ?? 0);
            $totalBobot += $bobot;

            if ($row['status_2027'] === 'Lengkap' && $row['status_portal_ppid'] === 'Sudah Tayang') {
                $skor += $bobot;
                $jumlahLengkapTayang++;
            }

            if (($row['prioritas_audit'] ?? 'OK') === 'P0') {
                $prioritasP0[] = $row;
            }
        }

        usort($prioritasP0, fn($a, $b) => ((float) $b['bobot_poin']) <=> ((float) $a['bobot_poin']));

        $target = self::TARGET_SKOR_SAQ;
        $skor = round($skor, 4);

        return [
            'skor' => $skor,
            'target' => $target,
            'jarak' => round(max(0.0, $target - $skor), 4),
            'lolos' => $skor >= $target,
            'total_bobot' => round($totalBobot, 4),
            'persen_capaian' => $totalBobot > 0 ? round($skor / $totalBobot * 100, 2) : 0.0,
            'jumlah_butir_lengkap_tayang' => $jumlahLengkapTayang,
            'jumlah_butir' => count($rows),
            'prioritas_p0' => array_slice($prioritasP0, 0, 10),
        ];
    }

    public function getStats(): array {
        return $this->getRingkasan();
    }

    private function normalizePrioritas(mixed $value): string {
        $value = trim((string) $value);

        return in_array($value, self::PRIORITAS, true) ? $value : 'OK';
    }

    private function normalizeStatusDrive(mixed $value): string {
        $value = trim((string) $value);

        return in_array($value, self::STATUS_DRIVE, true) ? $value : 'Kosong';
    }

    private function normalizeStatusPortal(mixed $value): string {
        $value = trim((string) $value);

        return in_array($value, self::STATUS_PORTAL, true) ? $value : 'Belum Tayang';
    }

    private function deriveStatusDrive(string $baseline): string {
        return match ($baseline) {
            'Lengkap' => 'Ada',
            'Sebagian', 'Perlu Verifikasi' => 'Sebagian',
            default => 'Kosong',
        };
    }

    private function nullableString(mixed $value): ?string {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' || $value === '-' ? null : $value;
    }

    private function normalizeBaseline(mixed $value): string {
        $value = trim((string) $value);

        if (str_starts_with($value, 'Kosong')) {
            return 'Kosong';
        }

        return in_array($value, self::BASELINE, true) ? $value : 'Kosong';
    }

    private function normalizeStatus(mixed $value): string {
        $value = trim((string) $value);

        return in_array($value, self::STATUS, true) ? $value : 'Kosong';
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
