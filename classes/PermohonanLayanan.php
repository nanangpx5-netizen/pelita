<?php

/**
 * PermohonanLayanan Model Class
 * Log permohonan & konsultasi PST multi-kanal, SLA, eskalasi tim teknis, dan SKM.
 * @package PELITA
 * @version 1.0.0
 */
class PermohonanLayanan {
    private Database $db;
    private string $table = 'permohonan_layanan';
    private string $pegawaiTable = 'pegawai_pst';

    public const KANAL = [
        'Tatap Muka',
        'Halo PST',
        'PST RI',
        'WhatsApp',
        'Email',
        'Surat OPD',
        'Humas-PPID',
    ];

    public const JENIS_LAYANAN = [
        'Konsultasi',
        'Permintaan Data',
        'Publikasi',
        'Rekomendasi',
        'Lainnya',
    ];

    public const TIM_TEKNIS = ['PST', 'Sosial', 'Produksi', 'Distribusi', 'Nerwilis', 'IPDS', 'Umum'];

    public const STATUS = ['Belum', 'Proses', 'Selesai', 'Tertunda'];

    public const STATUS_SKM = ['Belum', 'Sudah'];

    public const VERIFIKASI = ['Belum', 'Terverifikasi', 'Perlu Revisi'];

    public const FUNGSI_TIM_INTI = [
        'Front Office',
        'Daring',
        'Data, Publikasi & Konsultasi',
        'Perpustakaan Digital, Romantik, SKM & ZI-WBK',
        'Humas-PPID',
    ];

    public function __construct() {
        $this->db = Database::getInstance();
    }

    private function now(): string {
        return date('Y-m-d H:i:s');
    }

    // ------------------------------------------------------------------
    // Tiket
    // ------------------------------------------------------------------

    /**
     * Buat tiket permohonan baru. Field wajib: kanal, nama_pemohon,
     * jenis_layanan, ringkasan_kebutuhan.
     */
    public function create(array $data): int {
        $kanal = trim((string) ($data['kanal'] ?? ''));
        if (!in_array($kanal, self::KANAL, true)) {
            throw new InvalidArgumentException('Kanal layanan tidak valid.');
        }

        $nama = trim((string) ($data['nama_pemohon'] ?? ''));
        if ($nama === '') {
            throw new InvalidArgumentException('Nama pemohon wajib diisi.');
        }

        $jenis = (string) ($data['jenis_layanan'] ?? '');
        if (!in_array($jenis, self::JENIS_LAYANAN, true)) {
            throw new InvalidArgumentException('Jenis layanan tidak valid.');
        }

        $ringkasan = trim((string) ($data['ringkasan_kebutuhan'] ?? ''));
        if ($ringkasan === '') {
            throw new InvalidArgumentException('Ringkasan kebutuhan wajib diisi.');
        }

        $tanggalMasuk = $this->normalizeDateTime($data['tanggal_masuk'] ?? null) ?: $this->now();

        $timTeknis = (string) ($data['tim_teknis'] ?? '');
        $timTeknis = in_array($timTeknis, self::TIM_TEKNIS, true) ? $timTeknis : null;

        $pic = isset($data['pic_pegawai_id']) && $data['pic_pegawai_id'] !== ''
            ? (int) $data['pic_pegawai_id']
            : null;
        if ($pic !== null && $this->db->fetch(
            "SELECT id FROM {$this->pegawaiTable} WHERE id = :id",
            ['id' => $pic]
        ) === null) {
            $pic = null;
        }

        $status = (string) ($data['status'] ?? 'Belum');
        $status = in_array($status, self::STATUS, true) ? $status : 'Belum';

        $statusSkm = (string) ($data['status_skm'] ?? 'Belum');
        $statusSkm = in_array($statusSkm, self::STATUS_SKM, true) ? $statusSkm : 'Belum';

        $batasSla = $this->normalizeDateTime($data['batas_sla'] ?? null)
            ?: $this->hitungBatasSla($tanggalMasuk, $timTeknis !== null ? 2 : 1);

        $kode = trim((string) ($data['kode_tiket'] ?? ''));
        if ($kode === '') {
            $kode = $this->generateKodeTiket($tanggalMasuk);
        }

        return $this->db->insert($this->table, [
            'kode_tiket' => $kode,
            'kanal' => $kanal,
            'nomor_tiket_eksternal' => $this->nullableString($data['nomor_tiket_eksternal'] ?? null),
            'tanggal_masuk' => $tanggalMasuk,
            'nama_pemohon' => $nama,
            'instansi' => $this->nullableString($data['instansi'] ?? null),
            'kontak' => $this->nullableString($data['kontak'] ?? null),
            'jenis_layanan' => $jenis,
            'ringkasan_kebutuhan' => $ringkasan,
            'tim_teknis' => $timTeknis,
            'pic_pegawai_id' => $pic,
            'batas_sla' => $batasSla,
            'status' => $status,
            'tanggal_selesai' => $status === 'Selesai' ? $this->now() : null,
            'status_skm' => $statusSkm,
            'bukti_tautan' => $this->nullableString($data['bukti_tautan'] ?? null),
            'catatan_penyelesaian' => $this->nullableString($data['catatan_penyelesaian'] ?? null),
            'created_by' => $this->nullableString($data['created_by'] ?? null),
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ]);
    }

    /**
     * Generator kode tiket: PST-YYMMDD-XXX (urut per tanggal masuk).
     */
    public function generateKodeTiket(?string $tanggal = null): string {
        $ts = $tanggal !== null ? strtotime($tanggal) : time();
        if ($ts === false) {
            $ts = time();
        }

        $prefix = 'PST-' . date('ymd', $ts) . '-';
        $row = $this->db->fetch(
            "SELECT kode_tiket FROM {$this->table}
             WHERE kode_tiket LIKE :prefix
             ORDER BY kode_tiket DESC LIMIT 1",
            ['prefix' => $prefix . '%']
        );

        $urut = 1;
        if ($row !== null) {
            $urut = (int) substr((string) $row['kode_tiket'], -3) + 1;
        }

        return $prefix . str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Batas SLA: N hari kerja ke depan (Sabtu/Minggu dilewati).
     */
    public function hitungBatasSla(string $mulai, int $hariKerja = 1): string {
        $ts = strtotime($mulai);
        if ($ts === false) {
            $ts = time();
        }

        $hariKerja = max(1, $hariKerja);
        $ditambah = 0;

        while ($ditambah < $hariKerja) {
            $ts = strtotime('+1 day', $ts);
            $dow = (int) date('N', $ts);
            if ($dow < 6) {
                $ditambah++;
            }
        }

        return date('Y-m-d H:i:s', $ts);
    }

    public function getById(int $id): ?array {
        return $this->db->fetch(
            "SELECT p.*, pg.nama AS pic_nama
             FROM {$this->table} p
             LEFT JOIN {$this->pegawaiTable} pg ON p.pic_pegawai_id = pg.id
             WHERE p.id = :id",
            ['id' => $id]
        );
    }

    /**
     * Tentukan fungsi Tim Inti yang relevan berdasarkan kanal/jenis layanan.
     */
    public function tentukanFungsiPic(string $kanal, ?string $jenisLayanan = null): string {
        $kanal = trim($kanal);
        $jenis = trim((string) $jenisLayanan);

        if ($kanal === 'Humas-PPID') {
            return 'Humas-PPID';
        }
        if ($kanal === 'Surat OPD') {
            return 'Data, Publikasi & Konsultasi';
        }
        if ($kanal === 'Tatap Muka') {
            return 'Front Office';
        }
        if (in_array($kanal, ['Halo PST', 'PST RI', 'WhatsApp', 'Email'], true)) {
            return 'Daring';
        }
        if ($jenis === 'Rekomendasi') {
            return 'Perpustakaan Digital, Romantik, SKM & ZI-WBK';
        }
        if (in_array($jenis, ['Permintaan Data', 'Publikasi', 'Konsultasi'], true)) {
            return 'Data, Publikasi & Konsultasi';
        }

        return 'Front Office';
    }

    /**
     * Saran PIC otomatis (utama + pendukung) untuk kanal/jenis layanan.
     */
    public function sarankanPic(string $kanal, ?string $jenisLayanan = null): array {
        $fungsi = $this->tentukanFungsiPic($kanal, $jenisLayanan);

        return array_merge(['fungsi' => $fungsi], $this->getPegawaiFungsi($fungsi));
    }

    /**
     * Peta saran PIC seluruh fungsi (untuk panel interaktif di form admin).
     */
    public function getPetaSaranPic(): array {
        $peta = [];
        foreach (self::FUNGSI_TIM_INTI as $fungsi) {
            $peta[$fungsi] = $this->getPegawaiFungsi($fungsi);
        }

        return $peta;
    }

    private function getPegawaiFungsi(string $fungsi): array {
        $rows = $this->db->fetchAll(
            "SELECT id, nama, jabatan, no_pool, spesialisasi_fungsional
             FROM {$this->pegawaiTable}
             WHERE status_aktif = 1 AND spesialisasi_fungsional LIKE :fungsi
             ORDER BY CASE WHEN spesialisasi_fungsional LIKE '% - Utama' THEN 0 ELSE 1 END, nama ASC",
            ['fungsi' => $fungsi . ' - %']
        );

        $utama = null;
        $pendukung = null;
        foreach ($rows as $row) {
            if (str_ends_with((string) $row['spesialisasi_fungsional'], ' - Utama') && $utama === null) {
                $utama = $row;
            }
            if (str_ends_with((string) $row['spesialisasi_fungsional'], ' - Pendukung') && $pendukung === null) {
                $pendukung = $row;
            }
        }

        return ['utama' => $utama, 'pendukung' => $pendukung, 'pegawai' => $rows];
    }

    /**
     * Ubah status tiket. Saat Selesai, tanggal_selesai otomatis diisi.
     */
    public function updateStatus(int $id, string $status, ?string $catatan = null): bool {
        if (!in_array($status, self::STATUS, true)) {
            throw new InvalidArgumentException('Status permohonan tidak valid.');
        }

        if ($this->getById($id) === null) {
            return false;
        }

        $fields = [
            'status' => $status,
            'tanggal_selesai' => $status === 'Selesai' ? $this->now() : null,
            'updated_at' => $this->now(),
        ];

        if ($catatan !== null) {
            $fields['catatan_penyelesaian'] = $catatan;
        }

        $this->db->update($this->table, $fields, 'id = :id', ['id' => $id]);

        return true;
    }

    /**
     * Verifikasi Ketua/Koordinator atas tiket.
     * Status: Belum | Terverifikasi | Perlu Revisi.
     */
    public function verifikasi(int $id, string $status, string $oleh, ?string $catatan = null): bool {
        if (!in_array($status, self::VERIFIKASI, true)) {
            throw new InvalidArgumentException('Status verifikasi tidak valid.');
        }

        $oleh = trim($oleh);
        if ($oleh === '') {
            throw new InvalidArgumentException('Nama verifikator wajib diisi.');
        }

        if ($this->getById($id) === null) {
            return false;
        }

        $belum = $status === 'Belum';

        $this->db->update($this->table, [
            'verifikasi_status' => $status,
            'verifikasi_oleh' => $belum ? null : $oleh,
            'verifikasi_at' => $belum ? null : $this->now(),
            'verifikasi_catatan' => $this->nullableString($catatan),
            'updated_at' => $this->now(),
        ], 'id = :id', ['id' => $id]);

        return true;
    }

    /**
     * Tiket aktif (Belum/Proses) yang mendekati atau melewati batas SLA,
     * diurutkan dari yang paling mendesak.
     */
    public function getPrioritasSla(int $limit = 10): array {
        $limit = max(1, $limit);
        $batas = date('Y-m-d H:i:s', strtotime('+1 day'));

        $rows = $this->db->fetchAll(
            "SELECT p.*, pg.nama AS pic_nama
             FROM {$this->table} p
             LEFT JOIN {$this->pegawaiTable} pg ON p.pic_pegawai_id = pg.id
             WHERE p.status IN ('Belum', 'Proses')
               AND p.batas_sla IS NOT NULL
               AND p.batas_sla <= :batas
             ORDER BY p.batas_sla ASC, p.id ASC
             LIMIT {$limit}",
            ['batas' => $batas]
        );

        foreach ($rows as &$row) {
            $row['sla'] = $this->getSlaInfo($row);
        }
        unset($row);

        return $rows;
    }

    /**
     * Jumlah tiket selesai yang menunggu verifikasi Ketua/Koordinator.
     */
    public function countMenungguVerifikasi(): int {
        return $this->db->count(
            $this->table,
            "status = 'Selesai' AND verifikasi_status = 'Belum'"
        );
    }

    /**
     * Update field tiket secara terbatas (whitelist).
     */
    public function update(int $id, array $data): bool {
        $existing = $this->getById($id);
        if ($existing === null) {
            return false;
        }

        $fields = [];

        foreach (['nama_pemohon', 'instansi', 'kontak', 'ringkasan_kebutuhan', 'nomor_tiket_eksternal', 'bukti_tautan', 'catatan_penyelesaian'] as $key) {
            if (array_key_exists($key, $data)) {
                $fields[$key] = $key === 'nama_pemohon' || $key === 'ringkasan_kebutuhan'
                    ? trim((string) $data[$key])
                    : $this->nullableString($data[$key]);
            }
        }

        if (array_key_exists('kanal', $data)) {
            if (!in_array($data['kanal'], self::KANAL, true)) {
                throw new InvalidArgumentException('Kanal layanan tidak valid.');
            }
            $fields['kanal'] = $data['kanal'];
        }

        if (array_key_exists('jenis_layanan', $data)) {
            if (!in_array($data['jenis_layanan'], self::JENIS_LAYANAN, true)) {
                throw new InvalidArgumentException('Jenis layanan tidak valid.');
            }
            $fields['jenis_layanan'] = $data['jenis_layanan'];
        }

        if (array_key_exists('tim_teknis', $data)) {
            $tim = (string) $data['tim_teknis'];
            if ($tim !== '' && !in_array($tim, self::TIM_TEKNIS, true)) {
                throw new InvalidArgumentException('Tim teknis tidak valid.');
            }
            $fields['tim_teknis'] = $tim === '' ? null : $tim;
        }

        if (array_key_exists('pic_pegawai_id', $data)) {
            $pic = $data['pic_pegawai_id'] === '' || $data['pic_pegawai_id'] === null
                ? null
                : (int) $data['pic_pegawai_id'];
            if ($pic !== null && $this->db->fetch(
                "SELECT id FROM {$this->pegawaiTable} WHERE id = :id",
                ['id' => $pic]
            ) === null) {
                throw new InvalidArgumentException('PIC tidak ditemukan.');
            }
            $fields['pic_pegawai_id'] = $pic;
        }

        if (array_key_exists('batas_sla', $data)) {
            $fields['batas_sla'] = $this->normalizeDateTime($data['batas_sla']);
        }

        if (array_key_exists('status_skm', $data)) {
            if (!in_array($data['status_skm'], self::STATUS_SKM, true)) {
                throw new InvalidArgumentException('Status SKM tidak valid.');
            }
            $fields['status_skm'] = $data['status_skm'];
        }

        if (array_key_exists('status', $data)) {
            if (!in_array($data['status'], self::STATUS, true)) {
                throw new InvalidArgumentException('Status permohonan tidak valid.');
            }
            $fields['status'] = $data['status'];
            $fields['tanggal_selesai'] = $data['status'] === 'Selesai' ? $this->now() : null;
        }

        if ($fields === []) {
            return true;
        }

        $fields['updated_at'] = $this->now();
        $this->db->update($this->table, $fields, 'id = :id', ['id' => $id]);

        return true;
    }

    public function assignPic(int $id, ?int $pegawaiId): bool {
        return $this->update($id, ['pic_pegawai_id' => $pegawaiId]);
    }

    public function setStatusSkm(int $id, string $status): bool {
        return $this->update($id, ['status_skm' => $status]);
    }

    public function delete(int $id): bool {
        return $this->db->delete($this->table, 'id = :id', ['id' => $id]) > 0;
    }

    // ------------------------------------------------------------------
    // Query & filter
    // ------------------------------------------------------------------

    /**
     * Daftar tiket terfilter dengan pagination.
     * Filter: kanal, status, tim_teknis, pic_pegawai_id, jenis_layanan,
     *         tanggal_dari, tanggal_sampai, q (kode/nama/instansi).
     */
    public function getFiltered(array $filters = [], int $page = 1, int $limit = ITEMS_PER_PAGE): array {
        $page = max(1, $page);
        $limit = max(1, $limit);
        $offset = ($page - 1) * $limit;

        [$where, $params] = $this->buildFilter($filters);

        $sql = "SELECT p.*, pg.nama AS pic_nama
                FROM {$this->table} p
                LEFT JOIN {$this->pegawaiTable} pg ON p.pic_pegawai_id = pg.id
                {$where}
                ORDER BY p.tanggal_masuk DESC, p.id DESC
                LIMIT {$limit} OFFSET {$offset}";

        return $this->db->fetchAll($sql, $params);
    }

    public function getTotalFiltered(array $filters = []): int {
        [$where, $params] = $this->buildFilter($filters);

        $sql = "SELECT COUNT(*) AS total
                FROM {$this->table} p
                {$where}";

        $row = $this->db->fetch($sql, $params);

        return (int) ($row['total'] ?? 0);
    }

    private function buildFilter(array $filters): array {
        $conditions = [];
        $params = [];

        if (!empty($filters['kanal'])) {
            $conditions[] = 'p.kanal = :kanal';
            $params['kanal'] = $filters['kanal'];
        }

        if (!empty($filters['status'])) {
            $conditions[] = 'p.status = :status';
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['verifikasi_status'])) {
            $conditions[] = 'p.verifikasi_status = :verifikasi';
            $params['verifikasi'] = $filters['verifikasi_status'];
        }

        if (!empty($filters['tim_teknis'])) {
            $conditions[] = 'p.tim_teknis = :tim';
            $params['tim'] = $filters['tim_teknis'];
        }

        if (!empty($filters['pic_pegawai_id'])) {
            $conditions[] = 'p.pic_pegawai_id = :pic';
            $params['pic'] = (int) $filters['pic_pegawai_id'];
        }

        if (!empty($filters['jenis_layanan'])) {
            $conditions[] = 'p.jenis_layanan = :jenis';
            $params['jenis'] = $filters['jenis_layanan'];
        }

        if (!empty($filters['tanggal_dari'])) {
            $conditions[] = 'p.tanggal_masuk >= :dari';
            $params['dari'] = $filters['tanggal_dari'] . ' 00:00:00';
        }

        if (!empty($filters['tanggal_sampai'])) {
            $conditions[] = 'p.tanggal_masuk <= :sampai';
            $params['sampai'] = $filters['tanggal_sampai'] . ' 23:59:59';
        }

        if (!empty($filters['q'])) {
            $like = '%' . trim((string) $filters['q']) . '%';
            $conditions[] = '(p.kode_tiket LIKE :q1 OR p.nama_pemohon LIKE :q2 OR p.instansi LIKE :q3)';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        return [$where, $params];
    }

    // ------------------------------------------------------------------
    // SLA & statistik
    // ------------------------------------------------------------------

    /**
     * Indikator SLA sebuah tiket.
     * state: aman | mendekati | lewat | selesai | selesai_lewat | tanpa_sla
     */
    public function getSlaInfo(array $row, ?string $sekarang = null): array {
        $now = strtotime($sekarang ?? $this->now()) ?: time();

        if (empty($row['batas_sla'])) {
            return [
                'state' => 'tanpa_sla',
                'label' => 'Tanpa SLA',
                'sisa_hari' => null,
                'class' => 'bg-slate-100 text-slate-600',
            ];
        }

        $batas = strtotime((string) $row['batas_sla']);
        if ($batas === false) {
            return [
                'state' => 'tanpa_sla',
                'label' => 'Tanpa SLA',
                'sisa_hari' => null,
                'class' => 'bg-slate-100 text-slate-600',
            ];
        }

        if (($row['status'] ?? '') === 'Selesai') {
            $selesai = !empty($row['tanggal_selesai']) ? strtotime((string) $row['tanggal_selesai']) : $now;
            $selesai = $selesai ?: $now;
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

    public function getStats(): array {
        $now = $this->now();
        $today = date('Y-m-d');

        $row = $this->db->fetch(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status = 'Belum' THEN 1 ELSE 0 END) AS belum,
                    SUM(CASE WHEN status = 'Proses' THEN 1 ELSE 0 END) AS proses,
                    SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai,
                    SUM(CASE WHEN status = 'Tertunda' THEN 1 ELSE 0 END) AS tertunda,
                    SUM(CASE WHEN status <> 'Selesai' AND batas_sla IS NOT NULL AND batas_sla < :now1 THEN 1 ELSE 0 END) AS lewat_sla,
                    SUM(CASE WHEN DATE(tanggal_masuk) = :today THEN 1 ELSE 0 END) AS hari_ini,
                    SUM(CASE WHEN status_skm = 'Sudah' THEN 1 ELSE 0 END) AS skm_sudah,
                    SUM(CASE WHEN status_skm = 'Belum' THEN 1 ELSE 0 END) AS skm_belum
             FROM {$this->table}",
            ['now1' => $now, 'today' => $today]
        );

        $perKanal = $this->db->fetchAll(
            "SELECT kanal, COUNT(*) AS jumlah FROM {$this->table} GROUP BY kanal ORDER BY jumlah DESC"
        );

        return [
            'total' => (int) ($row['total'] ?? 0),
            'belum' => (int) ($row['belum'] ?? 0),
            'proses' => (int) ($row['proses'] ?? 0),
            'selesai' => (int) ($row['selesai'] ?? 0),
            'tertunda' => (int) ($row['tertunda'] ?? 0),
            'lewat_sla' => (int) ($row['lewat_sla'] ?? 0),
            'hari_ini' => (int) ($row['hari_ini'] ?? 0),
            'skm_sudah' => (int) ($row['skm_sudah'] ?? 0),
            'skm_belum' => (int) ($row['skm_belum'] ?? 0),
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

    private function normalizeDateTime(mixed $value): ?string {
        if ($value === null || $value === '') {
            return null;
        }

        $ts = strtotime((string) $value);
        if ($ts === false) {
            throw new InvalidArgumentException('Format tanggal/waktu tidak valid.');
        }

        return date('Y-m-d H:i:s', $ts);
    }
}
