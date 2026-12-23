<?php

/**
 * PpidPermohonan Model Class
 * Tracker permohonan informasi publik (UU 14/2008 & Perki 1/2021) dengan
 * SLA registrasi 3 hari kerja, jawaban 10 hari kerja, dan perpanjangan 7 hari kerja.
 * @package PELITA
 * @version 1.0.0
 */
class PpidPermohonan {
    private Database $db;
    private string $table = 'ppid_permohonan';
    private string $pegawaiTable = 'pegawai_pst';
    private string $humasTable = 'humas_pengaduan';

    public const KANAL = [
        'Portal PPID',
        'Email Resmi',
        'Tatap Muka',
        'Surat Dinas',
        'Terusan Humas',
        'SP4N-LAPOR!',
    ];

    public const KLASIFIKASI = ['DIP', 'DIK', 'Belum Ditentukan'];

    public const UNSUR_PELAKSANA = ['PPID', 'PIKS', 'IDD', 'Administrasi Keuangan'];

    public const STATUS = [
        'Diterima',
        'Registrasi',
        'Diproses',
        'Perpanjangan',
        'Dijawab',
        'Ditolak Sebagian/Seluruhnya',
        'Keberatan',
        'Selesai',
    ];

    public const SLA_REGISTRASI = 3;
    public const SLA_JAWABAN = 10;
    public const SLA_PERPANJANGAN = 7;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    private function now(): string {
        return date('Y-m-d H:i:s');
    }

    /**
     * Tambah permohonan informasi publik.
     * Wajib: kanal, nama_pemohon, rincian_informasi.
     */
    public function create(array $data): int {
        $kanal = trim((string) ($data['kanal'] ?? ''));
        if (!in_array($kanal, self::KANAL, true)) {
            throw new InvalidArgumentException('Kanal permohonan tidak valid.');
        }

        $nama = trim((string) ($data['nama_pemohon'] ?? ''));
        if ($nama === '') {
            throw new InvalidArgumentException('Nama pemohon wajib diisi.');
        }

        $rincian = trim((string) ($data['rincian_informasi'] ?? ''));
        if ($rincian === '') {
            throw new InvalidArgumentException('Rincian informasi wajib diisi.');
        }

        $klasifikasi = (string) ($data['klasifikasi'] ?? 'Belum Ditentukan');
        if (!in_array($klasifikasi, self::KLASIFIKASI, true)) {
            throw new InvalidArgumentException('Klasifikasi informasi tidak valid.');
        }

        $unsur = (string) ($data['unsur_pelaksana'] ?? 'PPID');
        if (!in_array($unsur, self::UNSUR_PELAKSANA, true)) {
            throw new InvalidArgumentException('Unsur pelaksana tidak valid.');
        }

        $tanggalMasuk = $this->normalizeDate($data['tanggal_masuk'] ?? null) ?: date('Y-m-d');
        $batasRegistrasi = $this->hitungHariKerja($tanggalMasuk, self::SLA_REGISTRASI);
        $batasJawaban = $this->hitungHariKerja($tanggalMasuk, self::SLA_JAWABAN);

        $status = (string) ($data['status'] ?? 'Diterima');
        if (!in_array($status, self::STATUS, true)) {
            $status = 'Diterima';
        }

        $kode = trim((string) ($data['kode_tiket'] ?? ''));
        if ($kode === '') {
            $kode = $this->generateKodeTiket($tanggalMasuk);
        }

        return $this->db->insert($this->table, [
            'kode_tiket' => $kode,
            'tanggal_masuk' => $tanggalMasuk,
            'kanal' => $kanal,
            'nama_pemohon' => $nama,
            'identitas_pemohon' => $this->nullableString($data['identitas_pemohon'] ?? null),
            'rincian_informasi' => $rincian,
            'klasifikasi' => $klasifikasi,
            'unsur_pelaksana' => $unsur,
            'pic_pegawai_id' => $this->resolvePicId($data['pic_pegawai_id'] ?? null),
            'batas_registrasi' => $batasRegistrasi,
            'batas_jawaban' => $batasJawaban,
            'perpanjangan_hari' => 0,
            'batas_akhir' => $batasJawaban,
            'alasan_perpanjangan' => null,
            'status' => $status,
            'tanggal_selesai' => $status === 'Selesai' ? date('Y-m-d') : null,
            'tautan_jawaban' => $this->nullableString($data['tautan_jawaban'] ?? null),
            'catatan_keberatan' => $this->nullableString($data['catatan_keberatan'] ?? null),
            'humas_pengaduan_id' => $this->resolveHumasId($data['humas_pengaduan_id'] ?? null),
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ]);
    }

    /**
     * Generator kode tiket: PPID-YYMMDD-XXX.
     */
    public function generateKodeTiket(?string $tanggal = null): string {
        $ts = $tanggal !== null ? strtotime($tanggal) : time();
        if ($ts === false) {
            $ts = time();
        }

        $prefix = 'PPID-' . date('ymd', $ts) . '-';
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
     * Tambah N hari kerja (Senin-Jumat) dari tanggal awal.
     */
    public function hitungHariKerja(string $mulai, int $hari): string {
        $ts = strtotime($mulai);
        if ($ts === false) {
            $ts = time();
        }

        $hari = max(0, $hari);
        for ($i = 0; $i < $hari; $i++) {
            do {
                $ts = strtotime('+1 day', $ts);
            } while ((int) date('N', $ts) >= 6);
        }

        return date('Y-m-d', $ts);
    }

    /**
     * Perpanjangan sekali: +7 hari kerja, total maksimal 17 hari kerja.
     */
    public function perpanjang(int $id, string $alasan): bool {
        $row = $this->getById($id);
        if ($row === null) {
            return false;
        }

        if ((int) $row['perpanjangan_hari'] > 0) {
            throw new InvalidArgumentException('Perpanjangan hanya dapat dilakukan sekali (maksimal 17 hari kerja).');
        }

        $alasan = trim($alasan);
        if ($alasan === '') {
            throw new InvalidArgumentException('Alasan perpanjangan wajib diisi.');
        }

        $batasAkhir = $this->hitungHariKerja((string) $row['batas_jawaban'], self::SLA_PERPANJANGAN);

        $this->db->update($this->table, [
            'perpanjangan_hari' => self::SLA_PERPANJANGAN,
            'batas_akhir' => $batasAkhir,
            'alasan_perpanjangan' => $alasan,
            'status' => 'Perpanjangan',
            'updated_at' => $this->now(),
        ], 'id = :id', ['id' => $id]);

        return true;
    }

    public function updateStatus(int $id, string $status, ?string $catatan = null, ?string $tautan = null): bool {
        if (!in_array($status, self::STATUS, true)) {
            throw new InvalidArgumentException('Status permohonan tidak valid.');
        }

        if ($this->getById($id) === null) {
            return false;
        }

        $fields = [
            'status' => $status,
            'tanggal_selesai' => $status === 'Selesai' ? date('Y-m-d') : null,
            'updated_at' => $this->now(),
        ];

        if ($catatan !== null) {
            $fields['catatan_keberatan'] = $this->nullableString($catatan);
        }

        if ($tautan !== null) {
            $fields['tautan_jawaban'] = $this->nullableString($tautan);
        }

        $this->db->update($this->table, $fields, 'id = :id', ['id' => $id]);

        return true;
    }

    public function update(int $id, array $data): bool {
        if ($this->getById($id) === null) {
            return false;
        }

        $fields = [];

        foreach (['identitas_pemohon', 'tautan_jawaban', 'catatan_keberatan', 'alasan_perpanjangan'] as $key) {
            if (array_key_exists($key, $data)) {
                $fields[$key] = $this->nullableString($data[$key]);
            }
        }

        if (array_key_exists('nama_pemohon', $data)) {
            $nama = trim((string) $data['nama_pemohon']);
            if ($nama === '') {
                throw new InvalidArgumentException('Nama pemohon wajib diisi.');
            }
            $fields['nama_pemohon'] = $nama;
        }

        if (array_key_exists('rincian_informasi', $data)) {
            $rincian = trim((string) $data['rincian_informasi']);
            if ($rincian === '') {
                throw new InvalidArgumentException('Rincian informasi wajib diisi.');
            }
            $fields['rincian_informasi'] = $rincian;
        }

        if (array_key_exists('klasifikasi', $data)) {
            if (!in_array($data['klasifikasi'], self::KLASIFIKASI, true)) {
                throw new InvalidArgumentException('Klasifikasi informasi tidak valid.');
            }
            $fields['klasifikasi'] = $data['klasifikasi'];
        }

        if (array_key_exists('unsur_pelaksana', $data)) {
            if (!in_array($data['unsur_pelaksana'], self::UNSUR_PELAKSANA, true)) {
                throw new InvalidArgumentException('Unsur pelaksana tidak valid.');
            }
            $fields['unsur_pelaksana'] = $data['unsur_pelaksana'];
        }

        if (array_key_exists('kanal', $data)) {
            if (!in_array($data['kanal'], self::KANAL, true)) {
                throw new InvalidArgumentException('Kanal permohonan tidak valid.');
            }
            $fields['kanal'] = $data['kanal'];
        }

        if (array_key_exists('pic_pegawai_id', $data)) {
            $fields['pic_pegawai_id'] = $this->resolvePicId($data['pic_pegawai_id']);
        }

        if (array_key_exists('humas_pengaduan_id', $data)) {
            $fields['humas_pengaduan_id'] = $this->resolveHumasId($data['humas_pengaduan_id']);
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
            "SELECT p.*, pg.nama AS pic_nama, h.kode_tiket AS kode_humas
             FROM {$this->table} p
             LEFT JOIN {$this->pegawaiTable} pg ON p.pic_pegawai_id = pg.id
             LEFT JOIN {$this->humasTable} h ON p.humas_pengaduan_id = h.id
             WHERE p.id = :id",
            ['id' => $id]
        );
    }

    public function getFiltered(array $filters = [], int $page = 1, int $limit = ITEMS_PER_PAGE): array {
        $page = max(1, $page);
        $limit = max(1, $limit);
        $offset = ($page - 1) * $limit;

        [$where, $params] = $this->buildFilter($filters);

        $sql = "SELECT p.*, pg.nama AS pic_nama, h.kode_tiket AS kode_humas
                FROM {$this->table} p
                LEFT JOIN {$this->pegawaiTable} pg ON p.pic_pegawai_id = pg.id
                LEFT JOIN {$this->humasTable} h ON p.humas_pengaduan_id = h.id
                {$where}
                ORDER BY p.tanggal_masuk DESC, p.id DESC
                LIMIT {$limit} OFFSET {$offset}";

        return $this->db->fetchAll($sql, $params);
    }

    public function getTotalFiltered(array $filters = []): int {
        [$where, $params] = $this->buildFilter($filters);

        $row = $this->db->fetch(
            "SELECT COUNT(*) AS total FROM {$this->table} p {$where}",
            $params
        );

        return (int) ($row['total'] ?? 0);
    }

    private function buildFilter(array $filters): array {
        $conditions = [];
        $params = [];

        foreach (['status' => 'status', 'klasifikasi' => 'klasifikasi', 'unsur_pelaksana' => 'unsur'] as $key => $param) {
            if (!empty($filters[$key])) {
                $conditions[] = "p.{$key} = :{$param}";
                $params[$param] = $filters[$key];
            }
        }

        if (!empty($filters['pic_pegawai_id'])) {
            $conditions[] = 'p.pic_pegawai_id = :pic';
            $params['pic'] = (int) $filters['pic_pegawai_id'];
        }

        if (!empty($filters['tanggal_dari'])) {
            $conditions[] = 'p.tanggal_masuk >= :dari';
            $params['dari'] = $filters['tanggal_dari'];
        }

        if (!empty($filters['tanggal_sampai'])) {
            $conditions[] = 'p.tanggal_masuk <= :sampai';
            $params['sampai'] = $filters['tanggal_sampai'];
        }

        if (!empty($filters['q'])) {
            $like = '%' . trim((string) $filters['q']) . '%';
            $conditions[] = '(p.kode_tiket LIKE :q1 OR p.nama_pemohon LIKE :q2 OR p.rincian_informasi LIKE :q3)';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        return [$where, $params];
    }

    /**
     * Indikator SLA permohonan PPID.
     * state: aman | mendekati | lewat | selesai | selesai_lewat | tanpa_sla
     */
    public function getSlaInfo(array $row, ?string $sekarang = null): array {
        $now = strtotime($sekarang ?? $this->now()) ?: time();
        $batasStr = $row['batas_akhir'] ?: ($row['batas_jawaban'] ?? null);

        if (empty($batasStr)) {
            return ['state' => 'tanpa_sla', 'label' => 'Tanpa SLA', 'sisa_hari' => null, 'class' => 'bg-slate-100 text-slate-600'];
        }

        $batas = strtotime((string) $batasStr . ' 23:59:59');
        if ($batas === false) {
            return ['state' => 'tanpa_sla', 'label' => 'Tanpa SLA', 'sisa_hari' => null, 'class' => 'bg-slate-100 text-slate-600'];
        }

        $final = ['Dijawab', 'Ditolak Sebagian/Seluruhnya', 'Selesai'];
        if (in_array($row['status'] ?? '', $final, true)) {
            $selesai = !empty($row['tanggal_selesai'])
                ? (strtotime((string) $row['tanggal_selesai'] . ' 23:59:59') ?: $now)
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
            return ['state' => 'lewat', 'label' => 'Lewat SLA', 'sisa_hari' => $sisaHari, 'class' => 'bg-red-100 text-red-700'];
        }

        if ($selisih <= 86400) {
            return ['state' => 'mendekati', 'label' => 'Mendekati batas', 'sisa_hari' => $sisaHari, 'class' => 'bg-yellow-100 text-yellow-700'];
        }

        return ['state' => 'aman', 'label' => 'Aman', 'sisa_hari' => $sisaHari, 'class' => 'bg-green-100 text-green-700'];
    }

    public function getStats(): array {
        $today = date('Y-m-d');
        $besok = date('Y-m-d', strtotime('+1 day'));

        $row = $this->db->fetch(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status NOT IN ('Dijawab', 'Ditolak Sebagian/Seluruhnya', 'Selesai') THEN 1 ELSE 0 END) AS aktif,
                    SUM(CASE WHEN status = 'Diterima' THEN 1 ELSE 0 END) AS diterima,
                    SUM(CASE WHEN status = 'Registrasi' THEN 1 ELSE 0 END) AS registrasi,
                    SUM(CASE WHEN status = 'Diproses' THEN 1 ELSE 0 END) AS diproses,
                    SUM(CASE WHEN status = 'Perpanjangan' THEN 1 ELSE 0 END) AS perpanjangan,
                    SUM(CASE WHEN status = 'Dijawab' THEN 1 ELSE 0 END) AS dijawab,
                    SUM(CASE WHEN status = 'Ditolak Sebagian/Seluruhnya' THEN 1 ELSE 0 END) AS ditolak,
                    SUM(CASE WHEN status = 'Keberatan' THEN 1 ELSE 0 END) AS keberatan,
                    SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai,
                    SUM(CASE WHEN status NOT IN ('Dijawab', 'Ditolak Sebagian/Seluruhnya', 'Selesai')
                              AND batas_akhir IS NOT NULL AND batas_akhir < :today1 THEN 1 ELSE 0 END) AS lewat_sla,
                    SUM(CASE WHEN status NOT IN ('Dijawab', 'Ditolak Sebagian/Seluruhnya', 'Selesai')
                              AND batas_akhir IS NOT NULL AND batas_akhir >= :today2 AND batas_akhir <= :besok THEN 1 ELSE 0 END) AS mendekati_sla,
                    SUM(CASE WHEN klasifikasi = 'DIP' THEN 1 ELSE 0 END) AS dip,
                    SUM(CASE WHEN klasifikasi = 'DIK' THEN 1 ELSE 0 END) AS dik,
                    SUM(CASE WHEN klasifikasi = 'Belum Ditentukan' THEN 1 ELSE 0 END) AS belum_ditentukan,
                    SUM(CASE WHEN tanggal_masuk = :today3 THEN 1 ELSE 0 END) AS hari_ini
             FROM {$this->table}",
            ['today1' => $today, 'today2' => $today, 'besok' => $besok, 'today3' => $today]
        );

        return [
            'total' => (int) ($row['total'] ?? 0),
            'aktif' => (int) ($row['aktif'] ?? 0),
            'diterima' => (int) ($row['diterima'] ?? 0),
            'registrasi' => (int) ($row['registrasi'] ?? 0),
            'diproses' => (int) ($row['diproses'] ?? 0),
            'perpanjangan' => (int) ($row['perpanjangan'] ?? 0),
            'dijawab' => (int) ($row['dijawab'] ?? 0),
            'ditolak' => (int) ($row['ditolak'] ?? 0),
            'keberatan' => (int) ($row['keberatan'] ?? 0),
            'selesai' => (int) ($row['selesai'] ?? 0),
            'lewat_sla' => (int) ($row['lewat_sla'] ?? 0),
            'mendekati_sla' => (int) ($row['mendekati_sla'] ?? 0),
            'dip' => (int) ($row['dip'] ?? 0),
            'dik' => (int) ($row['dik'] ?? 0),
            'belum_ditentukan' => (int) ($row['belum_ditentukan'] ?? 0),
            'hari_ini' => (int) ($row['hari_ini'] ?? 0),
        ];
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

    private function resolveHumasId(mixed $value): ?int {
        if ($value === null || $value === '') {
            return null;
        }

        $id = (int) $value;
        $row = $this->db->fetch(
            "SELECT id FROM {$this->humasTable} WHERE id = :id",
            ['id' => $id]
        );

        if ($row === null) {
            throw new InvalidArgumentException('Pengaduan Humas tidak ditemukan.');
        }

        return $id;
    }
}
