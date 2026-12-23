<?php

/**
 * HumasPengaduan Model Class
 * Log pengaduan/DM/email/PPID/SP4N-LAPOR!, SLA 2 jam kerja atau 1 hari kerja,
 * jawaban final, dan penerusan ke tiket PST (kanal Humas-PPID).
 * @package PELITA
 * @version 1.0.0
 */
class HumasPengaduan {
    private Database $db;
    private string $table = 'humas_pengaduan';
    private string $pegawaiTable = 'pegawai_pst';
    private string $permohonanTable = 'permohonan_layanan';

    public const KANAL_MASUK = [
        'Instagram DM',
        'Komentar IG',
        'Facebook',
        'TikTok',
        'YouTube',
        'Email Resmi',
        'PPID',
        'SP4N-LAPOR!',
    ];

    public const KATEGORI = [
        'Permintaan Data',
        'Korespondensi',
        'Informasi Publik',
        'Pengaduan',
        'Konsultasi',
        'Lainnya',
    ];

    public const DITERUSKAN_KE = [
        'PST / Tim PLS',
        'PPID',
        'SP4N-LAPOR!',
        'Kasubbag Umum / Pimpinan',
        'Tim Teknis',
    ];

    public const STATUS = ['Menunggu', 'Proses', 'Dijawab', 'Diteruskan', 'Selesai'];

    public const JAM_KERJA_MULAI = 8;
    public const JAM_KERJA_SELESAI = 16;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    private function now(): string {
        return date('Y-m-d H:i:s');
    }

    /**
     * SLA bawaan: 2 jam kerja untuk DM/komentar media sosial,
     * 24 jam (1 hari kerja) untuk Email Resmi, PPID, dan SP4N-LAPOR!.
     */
    public function defaultBatasSlaJam(string $kanalMasuk): int {
        $medsos = ['Instagram DM', 'Komentar IG', 'Facebook', 'TikTok', 'YouTube'];

        return in_array($kanalMasuk, $medsos, true) ? 2 : 24;
    }

    /**
     * Hitung batas SLA dalam jam kerja (Senin-Jumat, 08.00-16.00).
     * Nilai 24 jam diperlakukan sebagai 1 hari kerja.
     */
    public function hitungBatasSla(string $waktuMasuk, int $jam): string {
        $ts = strtotime($waktuMasuk);
        if ($ts === false) {
            $ts = time();
        }

        $jam = max(1, $jam);

        if ($jam >= 24) {
            $hari = max(1, intdiv($jam, 24));
            return date('Y-m-d H:i:s', $this->tambahHariKerja($ts, $hari));
        }

        return date('Y-m-d H:i:s', $this->tambahJamKerja($ts, $jam));
    }

    /**
     * Catat pengaduan/DM baru. Wajib: kanal_masuk, nama_akun_pengirim,
     * ringkasan_pesan, kategori.
     */
    public function create(array $data): int {
        $kanal = trim((string) ($data['kanal_masuk'] ?? ''));
        if (!in_array($kanal, self::KANAL_MASUK, true)) {
            throw new InvalidArgumentException('Kanal masuk tidak valid.');
        }

        $nama = trim((string) ($data['nama_akun_pengirim'] ?? ''));
        if ($nama === '') {
            throw new InvalidArgumentException('Nama akun pengirim wajib diisi.');
        }

        $ringkasan = trim((string) ($data['ringkasan_pesan'] ?? ''));
        if ($ringkasan === '') {
            throw new InvalidArgumentException('Ringkasan pesan wajib diisi.');
        }

        $kategori = (string) ($data['kategori'] ?? '');
        if (!in_array($kategori, self::KATEGORI, true)) {
            throw new InvalidArgumentException('Kategori pengaduan tidak valid.');
        }

        $waktuMasuk = $this->normalizeDateTime($data['waktu_masuk'] ?? null) ?: $this->now();

        $slaJam = isset($data['batas_sla_jam']) && $data['batas_sla_jam'] !== ''
            ? (int) $data['batas_sla_jam']
            : $this->defaultBatasSlaJam($kanal);
        if (!in_array($slaJam, [2, 24], true)) {
            throw new InvalidArgumentException('Batas SLA harus 2 jam (medsos) atau 24 jam (1 hari kerja).');
        }

        $batasAt = $this->normalizeDateTime($data['batas_sla_at'] ?? null)
            ?: $this->hitungBatasSla($waktuMasuk, $slaJam);

        $status = (string) ($data['status'] ?? 'Menunggu');
        if (!in_array($status, self::STATUS, true)) {
            $status = 'Menunggu';
        }

        $diteruskan = (string) ($data['diteruskan_ke'] ?? '');
        $diteruskan = in_array($diteruskan, self::DITERUSKAN_KE, true) ? $diteruskan : null;

        $kode = trim((string) ($data['kode_tiket'] ?? ''));
        if ($kode === '') {
            $kode = $this->generateKodeTiket($waktuMasuk);
        }

        return $this->db->insert($this->table, [
            'kode_tiket' => $kode,
            'waktu_masuk' => $waktuMasuk,
            'kanal_masuk' => $kanal,
            'nama_akun_pengirim' => $nama,
            'ringkasan_pesan' => $ringkasan,
            'kategori' => $kategori,
            'diteruskan_ke' => $diteruskan,
            'pic_pegawai_id' => $this->resolvePicId($data['pic_pegawai_id'] ?? null),
            'jawaban_final' => $this->nullableString($data['jawaban_final'] ?? null),
            'batas_sla_jam' => $slaJam,
            'batas_sla_at' => $batasAt,
            'status' => $status,
            'waktu_selesai' => $status === 'Selesai' ? $this->now() : null,
            'tautan_bukti' => $this->nullableString($data['tautan_bukti'] ?? null),
            'permohonan_id' => $this->resolvePermohonanId($data['permohonan_id'] ?? null),
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ]);
    }

    /**
     * Generator kode tiket: HMS-YYMMDD-XXX.
     */
    public function generateKodeTiket(?string $waktu = null): string {
        $ts = $waktu !== null ? strtotime($waktu) : time();
        if ($ts === false) {
            $ts = time();
        }

        $prefix = 'HMS-' . date('ymd', $ts) . '-';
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

    public function update(int $id, array $data): bool {
        $existing = $this->getById($id);
        if ($existing === null) {
            return false;
        }

        $fields = [];

        foreach (['ringkasan_pesan', 'nama_akun_pengirim'] as $key) {
            if (array_key_exists($key, $data)) {
                $value = trim((string) $data[$key]);
                if ($value === '') {
                    throw new InvalidArgumentException('Field ' . $key . ' wajib diisi.');
                }
                $fields[$key] = $value;
            }
        }

        foreach (['jawaban_final', 'tautan_bukti'] as $key) {
            if (array_key_exists($key, $data)) {
                $fields[$key] = $this->nullableString($data[$key]);
            }
        }

        if (array_key_exists('kanal_masuk', $data)) {
            if (!in_array($data['kanal_masuk'], self::KANAL_MASUK, true)) {
                throw new InvalidArgumentException('Kanal masuk tidak valid.');
            }
            $fields['kanal_masuk'] = $data['kanal_masuk'];
        }

        if (array_key_exists('kategori', $data)) {
            if (!in_array($data['kategori'], self::KATEGORI, true)) {
                throw new InvalidArgumentException('Kategori pengaduan tidak valid.');
            }
            $fields['kategori'] = $data['kategori'];
        }

        if (array_key_exists('diteruskan_ke', $data)) {
            $tujuan = (string) $data['diteruskan_ke'];
            if ($tujuan !== '' && !in_array($tujuan, self::DITERUSKAN_KE, true)) {
                throw new InvalidArgumentException('Tujuan penerusan tidak valid.');
            }
            $fields['diteruskan_ke'] = $tujuan === '' ? null : $tujuan;
        }

        if (array_key_exists('pic_pegawai_id', $data)) {
            $fields['pic_pegawai_id'] = $this->resolvePicId($data['pic_pegawai_id']);
        }

        if (array_key_exists('waktu_masuk', $data)) {
            $waktu = $this->normalizeDateTime($data['waktu_masuk']);
            if ($waktu === null) {
                throw new InvalidArgumentException('Waktu masuk tidak valid.');
            }
            $fields['waktu_masuk'] = $waktu;
        }

        if (array_key_exists('batas_sla_jam', $data)) {
            $slaJam = (int) $data['batas_sla_jam'];
            if (!in_array($slaJam, [2, 24], true)) {
                throw new InvalidArgumentException('Batas SLA harus 2 jam (medsos) atau 24 jam (1 hari kerja).');
            }
            $waktuMasuk = $fields['waktu_masuk'] ?? $existing['waktu_masuk'];
            $fields['batas_sla_jam'] = $slaJam;
            $fields['batas_sla_at'] = $this->hitungBatasSla((string) $waktuMasuk, $slaJam);
        } elseif (array_key_exists('batas_sla_at', $data)) {
            $fields['batas_sla_at'] = $this->normalizeDateTime($data['batas_sla_at']);
        }

        if (array_key_exists('status', $data)) {
            if (!in_array($data['status'], self::STATUS, true)) {
                throw new InvalidArgumentException('Status pengaduan tidak valid.');
            }
            $fields['status'] = $data['status'];
            if ($data['status'] === 'Selesai') {
                $fields['waktu_selesai'] = $existing['waktu_selesai'] ?: $this->now();
            }
        }

        if ($fields === []) {
            return true;
        }

        $fields['updated_at'] = $this->now();
        $this->db->update($this->table, $fields, 'id = :id', ['id' => $id]);

        return true;
    }

    public function updateStatus(int $id, string $status): bool {
        return $this->update($id, ['status' => $status]);
    }

    /**
     * Simpan jawaban final dari pegawai berkompeten (untuk disalin admin sosmed).
     */
    public function simpanJawabanFinal(int $id, string $jawaban): bool {
        $jawaban = trim($jawaban);
        if ($jawaban === '') {
            throw new InvalidArgumentException('Jawaban final wajib diisi.');
        }

        return $this->update($id, ['jawaban_final' => $jawaban, 'status' => 'Dijawab']);
    }

    /**
     * Teruskan pengaduan menjadi tiket PST (kanal Humas-PPID).
     * Idempotent: bila sudah pernah diteruskan, kembalikan id tiket lama.
     * @return int id permohonan_layanan
     */
    public function teruskanKePst(int $id): int {
        $row = $this->getById($id);
        if ($row === null) {
            throw new InvalidArgumentException('Pengaduan tidak ditemukan.');
        }

        if (!empty($row['permohonan_id'])) {
            return (int) $row['permohonan_id'];
        }

        if (!class_exists('PermohonanLayanan')) {
            require_once __DIR__ . '/PermohonanLayanan.php';
        }

        $jenisMap = [
            'Permintaan Data' => 'Permintaan Data',
            'Konsultasi' => 'Konsultasi',
            'Informasi Publik' => 'Lainnya',
            'Pengaduan' => 'Lainnya',
            'Korespondensi' => 'Lainnya',
            'Lainnya' => 'Lainnya',
        ];

        $timMap = [
            'PST / Tim PLS' => 'PST',
            'PPID' => 'IPDS',
            'Kasubbag Umum / Pimpinan' => 'Umum',
        ];

        $permohonan = new PermohonanLayanan();
        $permohonanId = $permohonan->create([
            'kanal' => 'Humas-PPID',
            'nomor_tiket_eksternal' => $row['kode_tiket'],
            'tanggal_masuk' => $this->now(),
            'nama_pemohon' => $row['nama_akun_pengirim'],
            'instansi' => 'Humas/PPID',
            'jenis_layanan' => $jenisMap[$row['kategori']] ?? 'Lainnya',
            'ringkasan_kebutuhan' => '[Humas ' . $row['kode_tiket'] . '] ' . $row['ringkasan_pesan'],
            'tim_teknis' => $timMap[$row['diteruskan_ke'] ?? ''] ?? null,
            'pic_pegawai_id' => $row['pic_pegawai_id'],
            'created_by' => 'humas',
        ]);

        $this->db->update($this->table, [
            'permohonan_id' => $permohonanId,
            'status' => 'Diteruskan',
            'updated_at' => $this->now(),
        ], 'id = :id', ['id' => $id]);

        return $permohonanId;
    }

    public function delete(int $id): bool {
        return $this->db->delete($this->table, 'id = :id', ['id' => $id]) > 0;
    }

    public function getById(int $id): ?array {
        return $this->db->fetch(
            "SELECT h.*, pg.nama AS pic_nama, pm.kode_tiket AS kode_permohonan
             FROM {$this->table} h
             LEFT JOIN {$this->pegawaiTable} pg ON h.pic_pegawai_id = pg.id
             LEFT JOIN {$this->permohonanTable} pm ON h.permohonan_id = pm.id
             WHERE h.id = :id",
            ['id' => $id]
        );
    }

    public function getFiltered(array $filters = [], int $page = 1, int $limit = ITEMS_PER_PAGE): array {
        $page = max(1, $page);
        $limit = max(1, $limit);
        $offset = ($page - 1) * $limit;

        [$where, $params] = $this->buildFilter($filters);

        $sql = "SELECT h.*, pg.nama AS pic_nama, pm.kode_tiket AS kode_permohonan
                FROM {$this->table} h
                LEFT JOIN {$this->pegawaiTable} pg ON h.pic_pegawai_id = pg.id
                LEFT JOIN {$this->permohonanTable} pm ON h.permohonan_id = pm.id
                {$where}
                ORDER BY h.waktu_masuk DESC, h.id DESC
                LIMIT {$limit} OFFSET {$offset}";

        return $this->db->fetchAll($sql, $params);
    }

    public function getTotalFiltered(array $filters = []): int {
        [$where, $params] = $this->buildFilter($filters);

        $row = $this->db->fetch(
            "SELECT COUNT(*) AS total FROM {$this->table} h {$where}",
            $params
        );

        return (int) ($row['total'] ?? 0);
    }

    private function buildFilter(array $filters): array {
        $conditions = [];
        $params = [];

        if (!empty($filters['kanal_masuk'])) {
            $conditions[] = 'h.kanal_masuk = :kanal';
            $params['kanal'] = $filters['kanal_masuk'];
        }

        if (!empty($filters['status'])) {
            $conditions[] = 'h.status = :status';
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['kategori'])) {
            $conditions[] = 'h.kategori = :kategori';
            $params['kategori'] = $filters['kategori'];
        }

        if (!empty($filters['diteruskan_ke'])) {
            $conditions[] = 'h.diteruskan_ke = :tujuan';
            $params['tujuan'] = $filters['diteruskan_ke'];
        }

        if (!empty($filters['pic_pegawai_id'])) {
            $conditions[] = 'h.pic_pegawai_id = :pic';
            $params['pic'] = (int) $filters['pic_pegawai_id'];
        }

        if (!empty($filters['tanggal_dari'])) {
            $conditions[] = 'h.waktu_masuk >= :dari';
            $params['dari'] = $filters['tanggal_dari'] . ' 00:00:00';
        }

        if (!empty($filters['tanggal_sampai'])) {
            $conditions[] = 'h.waktu_masuk <= :sampai';
            $params['sampai'] = $filters['tanggal_sampai'] . ' 23:59:59';
        }

        if (!empty($filters['q'])) {
            $like = '%' . trim((string) $filters['q']) . '%';
            $conditions[] = '(h.kode_tiket LIKE :q1 OR h.nama_akun_pengirim LIKE :q2 OR h.ringkasan_pesan LIKE :q3)';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        return [$where, $params];
    }

    /**
     * Indikator SLA pengaduan.
     * state: aman | mendekati | lewat | selesai | selesai_lewat | tanpa_sla
     */
    public function getSlaInfo(array $row, ?string $sekarang = null): array {
        $now = strtotime($sekarang ?? $this->now()) ?: time();

        if (empty($row['batas_sla_at'])) {
            return ['state' => 'tanpa_sla', 'label' => 'Tanpa SLA', 'sisa_menit' => null, 'class' => 'bg-slate-100 text-slate-600'];
        }

        $batas = strtotime((string) $row['batas_sla_at']);
        if ($batas === false) {
            return ['state' => 'tanpa_sla', 'label' => 'Tanpa SLA', 'sisa_menit' => null, 'class' => 'bg-slate-100 text-slate-600'];
        }

        if (in_array($row['status'] ?? '', ['Dijawab', 'Diteruskan', 'Selesai'], true)) {
            $selesai = !empty($row['waktu_selesai']) ? strtotime((string) $row['waktu_selesai']) : $now;
            $selesai = $selesai ?: $now;
            $tepat = $selesai <= $batas;

            return [
                'state' => $tepat ? 'selesai' : 'selesai_lewat',
                'label' => $tepat ? 'Selesai tepat waktu' : 'Selesai melewati SLA',
                'sisa_menit' => (int) round(($batas - $selesai) / 60),
                'class' => $tepat ? 'bg-emerald-100 text-emerald-700' : 'bg-orange-100 text-orange-700',
            ];
        }

        $selisih = $batas - $now;
        $sisaMenit = (int) round($selisih / 60);

        if ($selisih < 0) {
            return ['state' => 'lewat', 'label' => 'Lewat SLA', 'sisa_menit' => $sisaMenit, 'class' => 'bg-red-100 text-red-700'];
        }

        $ambang = ((int) ($row['batas_sla_jam'] ?? 24)) <= 2 ? 1800 : 7200;
        if ($selisih <= $ambang) {
            return ['state' => 'mendekati', 'label' => 'Mendekati batas', 'sisa_menit' => $sisaMenit, 'class' => 'bg-yellow-100 text-yellow-700'];
        }

        return ['state' => 'aman', 'label' => 'Aman', 'sisa_menit' => $sisaMenit, 'class' => 'bg-green-100 text-green-700'];
    }

    public function getStats(): array {
        $now = $this->now();

        $row = $this->db->fetch(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status = 'Menunggu' THEN 1 ELSE 0 END) AS menunggu,
                    SUM(CASE WHEN status = 'Proses' THEN 1 ELSE 0 END) AS proses,
                    SUM(CASE WHEN status = 'Dijawab' THEN 1 ELSE 0 END) AS dijawab,
                    SUM(CASE WHEN status = 'Diteruskan' THEN 1 ELSE 0 END) AS diteruskan,
                    SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai,
                    SUM(CASE WHEN status NOT IN ('Dijawab', 'Diteruskan', 'Selesai') AND batas_sla_at IS NOT NULL AND batas_sla_at < :now THEN 1 ELSE 0 END) AS lewat_sla,
                    SUM(CASE WHEN DATE(waktu_masuk) = :today THEN 1 ELSE 0 END) AS hari_ini
             FROM {$this->table}",
            ['now' => $now, 'today' => date('Y-m-d')]
        );

        $perKanal = $this->db->fetchAll(
            "SELECT kanal_masuk, COUNT(*) AS jumlah FROM {$this->table} GROUP BY kanal_masuk ORDER BY jumlah DESC"
        );

        return [
            'total' => (int) ($row['total'] ?? 0),
            'menunggu' => (int) ($row['menunggu'] ?? 0),
            'proses' => (int) ($row['proses'] ?? 0),
            'dijawab' => (int) ($row['dijawab'] ?? 0),
            'diteruskan' => (int) ($row['diteruskan'] ?? 0),
            'selesai' => (int) ($row['selesai'] ?? 0),
            'lewat_sla' => (int) ($row['lewat_sla'] ?? 0),
            'hari_ini' => (int) ($row['hari_ini'] ?? 0),
            'per_kanal' => $perKanal,
        ];
    }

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

        return $ts === false ? null : date('Y-m-d H:i:s', $ts);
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

    private function tambahJamKerja(int $ts, int $jam): int {
        $sisa = $jam;
        $cursor = $this->normalisasiJamKerja($ts);

        while ($sisa > 0) {
            $akhirHari = strtotime(date('Y-m-d', $cursor) . ' ' . self::JAM_KERJA_SELESAI . ':00:00');
            $tersedia = (int) round(($akhirHari - $cursor) / 3600);

            if ($tersedia >= $sisa) {
                return $cursor + $sisa * 3600;
            }

            $sisa -= max(0, $tersedia);
            $cursor = $this->awalHariKerjaBerikutnya($cursor);
        }

        return $cursor;
    }

    private function normalisasiJamKerja(int $ts): int {
        while (true) {
            $dow = (int) date('N', $ts);
            if ($dow >= 6) {
                $ts = strtotime('next monday 08:00', $ts);
                continue;
            }

            $jam = (int) date('G', $ts);
            if ($jam < self::JAM_KERJA_MULAI) {
                return strtotime(date('Y-m-d', $ts) . ' 08:00:00');
            }
            if ($jam >= self::JAM_KERJA_SELESAI) {
                $ts = $this->awalHariKerjaBerikutnya($ts);
                continue;
            }

            return $ts;
        }
    }

    private function awalHariKerjaBerikutnya(int $ts): int {
        $cursor = strtotime('+1 day', strtotime(date('Y-m-d', $ts) . ' 08:00:00'));

        while ((int) date('N', $cursor) >= 6) {
            $cursor = strtotime('+1 day', $cursor);
        }

        return $cursor;
    }

    private function tambahHariKerja(int $ts, int $hari): int {
        $cursor = $ts;

        for ($i = 0; $i < $hari; $i++) {
            do {
                $cursor = strtotime('+1 day', $cursor);
            } while ((int) date('N', $cursor) >= 6);
        }

        return $cursor;
    }
}
