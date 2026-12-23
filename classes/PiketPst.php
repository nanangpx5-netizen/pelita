<?php

/**
 * PiketPst Model Class
 * Mengelola pool pegawai PST dan jadwal piket harian P1 (utama) / P2 (backup/online).
 * @package PELITA
 * @version 1.0.0
 */
class PiketPst {
    private Database $db;
    private string $pegawaiTable = 'pegawai_pst';
    private string $jadwalTable = 'piket_jadwal';

    public const PERAN_SK = [
        'Penanggung Jawab',
        'Supervisi PST',
        'Ketua Tim PST',
        'Koordinator',
        'Anggota Tim Inti',
        'Anggota / Petugas Piket',
        'Dikecualikan',
    ];

    /**
     * Pemetaan sub-role 10 Anggota Tim Inti (5 fungsi x Utama/Pendukung)
     * sesuai docs/REKOMENDASI_SUBROLE_PST_2027.md.
     */
    public const SPESIALISASI_FUNGSI = [
        'Front Office' => [
            'utama' => 'Arumita Hertriesa, A.Md.',
            'pendukung' => 'Sakura Ayu Oktaviasari, S.Si.',
        ],
        'Daring' => [
            'utama' => 'Wahyu Wijayanti, A.Md.',
            'pendukung' => 'Qudrat Jufrian Bharata, S.T.',
        ],
        'Data, Publikasi & Konsultasi' => [
            'utama' => 'Dian Anggraeni Rahayuningtyas, S.ST.',
            'pendukung' => 'Silvie Kristya Ardearista, S.Tr.Stat.',
        ],
        'Perpustakaan Digital, Romantik, SKM & ZI-WBK' => [
            'utama' => 'Husnul Chotimah, M.Stat.',
            'pendukung' => 'Nindy Alfioreta, A.Md.',
        ],
        'Humas-PPID' => [
            'utama' => 'Puji Hidayatus Sholikhah, S.Stat.',
            'pendukung' => 'Siti Azizah, S.Si.',
        ],
    ];

    private string $liburTable = 'hari_libur';

    public const STATUS_JADWAL = ['terjadwal', 'selesai', 'libur'];

    public const VERIFIKASI = ['Belum', 'Terverifikasi'];

    private const HARI = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    public function __construct() {
        $this->db = Database::getInstance();
    }

    private function now(): string {
        return date('Y-m-d H:i:s');
    }

    // ------------------------------------------------------------------
    // Pegawai PST
    // ------------------------------------------------------------------

    /**
     * Tambah pegawai PST. Field wajib: nama.
     */
    public function createPegawai(array $data): int {
        $nama = trim((string) ($data['nama'] ?? ''));
        if ($nama === '') {
            throw new InvalidArgumentException('Nama pegawai wajib diisi.');
        }

        $peran = (string) ($data['peran_sk'] ?? 'Anggota / Petugas Piket');
        if (!in_array($peran, self::PERAN_SK, true)) {
            throw new InvalidArgumentException('Peran SK tidak valid.');
        }

        return $this->db->insert($this->pegawaiTable, [
            'nama' => $nama,
            'nip' => $this->nullableString($data['nip'] ?? null),
            'jabatan' => $this->nullableString($data['jabatan'] ?? null),
            'peran_sk' => $peran,
            'no_pool' => isset($data['no_pool']) && $data['no_pool'] !== '' ? (int) $data['no_pool'] : null,
            'status_aktif' => array_key_exists('status_aktif', $data) ? (int) (bool) $data['status_aktif'] : 1,
            'catatan' => $this->nullableString($data['catatan'] ?? null),
            'spesialisasi_fungsional' => $this->nullableString($data['spesialisasi_fungsional'] ?? null),
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ]);
    }

    /**
     * Perbarui pegawai PST. Hanya field yang diizinkan yang diproses.
     */
    public function updatePegawai(int $id, array $data): bool {
        if ($this->getPegawai($id) === null) {
            return false;
        }

        $fields = [];

        if (array_key_exists('nama', $data)) {
            $nama = trim((string) $data['nama']);
            if ($nama === '') {
                throw new InvalidArgumentException('Nama pegawai wajib diisi.');
            }
            $fields['nama'] = $nama;
        }

        if (array_key_exists('nip', $data)) {
            $fields['nip'] = $this->nullableString($data['nip']);
        }

        if (array_key_exists('jabatan', $data)) {
            $fields['jabatan'] = $this->nullableString($data['jabatan']);
        }

        if (array_key_exists('peran_sk', $data)) {
            if (!in_array($data['peran_sk'], self::PERAN_SK, true)) {
                throw new InvalidArgumentException('Peran SK tidak valid.');
            }
            $fields['peran_sk'] = $data['peran_sk'];
        }

        if (array_key_exists('no_pool', $data)) {
            $fields['no_pool'] = $data['no_pool'] === '' || $data['no_pool'] === null ? null : (int) $data['no_pool'];
        }

        if (array_key_exists('status_aktif', $data)) {
            $fields['status_aktif'] = (int) (bool) $data['status_aktif'];
        }

        if (array_key_exists('catatan', $data)) {
            $fields['catatan'] = $this->nullableString($data['catatan']);
        }

        if (array_key_exists('spesialisasi_fungsional', $data)) {
            $fields['spesialisasi_fungsional'] = $this->nullableString($data['spesialisasi_fungsional']);
        }

        if ($fields === []) {
            return true;
        }

        $fields['updated_at'] = $this->now();
        $this->db->update($this->pegawaiTable, $fields, 'id = :id', ['id' => $id]);

        return true;
    }

    /**
     * Hapus pegawai PST. Gagal (false) bila masih dirujuk jadwal/permohonan.
     */
    public function deletePegawai(int $id): bool {
        try {
            return $this->db->delete($this->pegawaiTable, 'id = :id', ['id' => $id]) > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getPegawai(int $id): ?array {
        return $this->db->fetch(
            "SELECT * FROM {$this->pegawaiTable} WHERE id = :id",
            ['id' => $id]
        );
    }

    /**
     * Daftar pegawai. Diurutkan: pool aktif berdasarkan no_pool, lalu non-pool.
     */
    public function getAllPegawai(bool $hanyaAktif = false, ?string $peran = null): array {
        $conditions = [];
        $params = [];

        if ($hanyaAktif) {
            $conditions[] = 'status_aktif = :aktif';
            $params['aktif'] = 1;
        }

        if ($peran !== null && $peran !== '') {
            $conditions[] = 'peran_sk = :peran';
            $params['peran'] = $peran;
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        return $this->db->fetchAll(
            "SELECT * FROM {$this->pegawaiTable}
             {$where}
             ORDER BY CASE WHEN no_pool IS NULL THEN 1 ELSE 0 END ASC, no_pool ASC, nama ASC",
            $params
        );
    }

    /**
     * Pegawai yang boleh dijadwalkan piket (punya no_pool dan aktif).
     */
    public function getPoolPiket(): array {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->pegawaiTable}
             WHERE status_aktif = 1 AND no_pool IS NOT NULL
             ORDER BY no_pool ASC"
        );
    }

    /**
     * Cari pegawai berdasarkan nama/nip/jabatan (prepared statement).
     */
    public function cariPegawai(string $q): array {
        $like = '%' . trim($q) . '%';

        return $this->db->fetchAll(
            "SELECT * FROM {$this->pegawaiTable}
             WHERE nama LIKE :q1 OR nip LIKE :q2 OR jabatan LIKE :q3
             ORDER BY CASE WHEN no_pool IS NULL THEN 1 ELSE 0 END ASC, no_pool ASC, nama ASC",
            ['q1' => $like, 'q2' => $like, 'q3' => $like]
        );
    }

    // ------------------------------------------------------------------
    // Jadwal piket
    // ------------------------------------------------------------------

    public function createJadwal(
        string $tanggal,
        int $p1PegawaiId,
        ?int $p2PegawaiId = null,
        string $status = 'terjadwal',
        ?string $catatan = null
    ): int {
        $tanggal = $this->normalizeTanggal($tanggal);
        $this->assertPetugas($p1PegawaiId, 'P1');
        if ($p2PegawaiId !== null) {
            $this->assertPetugas($p2PegawaiId, 'P2');
            if ($p2PegawaiId === $p1PegawaiId) {
                throw new InvalidArgumentException('P1 dan P2 tidak boleh pegawai yang sama.');
            }
        }

        if ($this->getJadwalByTanggal($tanggal) !== null) {
            throw new RuntimeException("Jadwal piket tanggal {$tanggal} sudah ada.");
        }

        if (!in_array($status, self::STATUS_JADWAL, true)) {
            $status = 'terjadwal';
        }

        return $this->db->insert($this->jadwalTable, [
            'tanggal' => $tanggal,
            'p1_pegawai_id' => $p1PegawaiId,
            'p2_pegawai_id' => $p2PegawaiId,
            'status' => $status,
            'catatan' => $this->nullableString($catatan),
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ]);
    }

    /**
     * Simpan jadwal: update bila tanggal sudah ada, create bila belum (upsert).
     */
    public function simpanJadwal(
        string $tanggal,
        int $p1PegawaiId,
        ?int $p2PegawaiId = null,
        string $status = 'terjadwal',
        ?string $catatan = null
    ): int {
        $tanggal = $this->normalizeTanggal($tanggal);
        $existing = $this->getJadwalByTanggal($tanggal);

        if ($existing === null) {
            return $this->createJadwal($tanggal, $p1PegawaiId, $p2PegawaiId, $status, $catatan);
        }

        $this->updateJadwal((int) $existing['id'], [
            'p1_pegawai_id' => $p1PegawaiId,
            'p2_pegawai_id' => $p2PegawaiId,
            'status' => $status,
            'catatan' => $catatan,
        ]);

        return (int) $existing['id'];
    }

    public function updateJadwal(int $id, array $data): bool {
        $existing = $this->db->fetch(
            "SELECT * FROM {$this->jadwalTable} WHERE id = :id",
            ['id' => $id]
        );
        if ($existing === null) {
            return false;
        }

        $fields = [];
        $p1 = array_key_exists('p1_pegawai_id', $data) ? (int) $data['p1_pegawai_id'] : (int) $existing['p1_pegawai_id'];
        $p2 = array_key_exists('p2_pegawai_id', $data)
            ? ($data['p2_pegawai_id'] === null || $data['p2_pegawai_id'] === '' ? null : (int) $data['p2_pegawai_id'])
            : ($existing['p2_pegawai_id'] !== null ? (int) $existing['p2_pegawai_id'] : null);

        if (array_key_exists('p1_pegawai_id', $data) || array_key_exists('p2_pegawai_id', $data)) {
            $this->assertPetugas($p1, 'P1');
            if ($p2 !== null) {
                $this->assertPetugas($p2, 'P2');
            }
            if ($p2 !== null && $p2 === $p1) {
                throw new InvalidArgumentException('P1 dan P2 tidak boleh pegawai yang sama.');
            }
            $fields['p1_pegawai_id'] = $p1;
            $fields['p2_pegawai_id'] = $p2;
        }

        if (array_key_exists('status', $data)) {
            if (!in_array($data['status'], self::STATUS_JADWAL, true)) {
                throw new InvalidArgumentException('Status jadwal tidak valid.');
            }
            $fields['status'] = $data['status'];
        }

        if (array_key_exists('catatan', $data)) {
            $fields['catatan'] = $this->nullableString($data['catatan']);
        }

        if ($fields === []) {
            return true;
        }

        $fields['updated_at'] = $this->now();
        $this->db->update($this->jadwalTable, $fields, 'id = :id', ['id' => $id]);

        return true;
    }

    /**
     * Verifikasi Ketua/Koordinator atas jadwal piket.
     */
    public function verifikasiJadwal(int $id, string $status, string $oleh): bool {
        if (!in_array($status, self::VERIFIKASI, true)) {
            throw new InvalidArgumentException('Status verifikasi jadwal tidak valid.');
        }

        $oleh = trim($oleh);
        if ($oleh === '') {
            throw new InvalidArgumentException('Nama verifikator wajib diisi.');
        }

        $jadwal = $this->db->fetch(
            "SELECT id FROM {$this->jadwalTable} WHERE id = :id",
            ['id' => $id]
        );
        if ($jadwal === null) {
            return false;
        }

        $belum = $status === 'Belum';

        $this->db->update($this->jadwalTable, [
            'verifikasi_status' => $status,
            'verifikasi_oleh' => $belum ? null : $oleh,
            'verifikasi_at' => $belum ? null : $this->now(),
            'updated_at' => $this->now(),
        ], 'id = :id', ['id' => $id]);

        return true;
    }

    /**
     * Jumlah jadwal selesai yang menunggu verifikasi Ketua/Koordinator.
     */
    public function countMenungguVerifikasi(): int {
        return $this->db->count(
            $this->jadwalTable,
            "status = 'selesai' AND verifikasi_status = 'Belum'"
        );
    }

    /**
     * Tukar posisi P1 <-> P2 pada satu tanggal.
     */
    public function tukarPetugas(string $tanggal): bool {
        $jadwal = $this->getJadwalByTanggal($tanggal);
        if ($jadwal === null || empty($jadwal['p2_pegawai_id'])) {
            return false;
        }

        return $this->updateJadwal((int) $jadwal['id'], [
            'p1_pegawai_id' => (int) $jadwal['p2_pegawai_id'],
            'p2_pegawai_id' => (int) $jadwal['p1_pegawai_id'],
        ]);
    }

    /**
     * Ganti petugas pada posisi tertentu (p1 / p2).
     */
    public function gantiPetugas(string $tanggal, string $posisi, int $pegawaiId, ?string $catatan = null): bool {
        $jadwal = $this->getJadwalByTanggal($tanggal);
        if ($jadwal === null) {
            return false;
        }

        $posisi = strtolower($posisi);
        if (!in_array($posisi, ['p1', 'p2'], true)) {
            throw new InvalidArgumentException('Posisi harus p1 atau p2.');
        }

        $data = [
            'p1_pegawai_id' => $posisi === 'p1' ? $pegawaiId : (int) $jadwal['p1_pegawai_id'],
            'p2_pegawai_id' => $posisi === 'p2' ? $pegawaiId : ($jadwal['p2_pegawai_id'] !== null ? (int) $jadwal['p2_pegawai_id'] : null),
        ];

        if ($catatan !== null) {
            $data['catatan'] = $catatan;
        }

        return $this->updateJadwal((int) $jadwal['id'], $data);
    }

    public function getJadwalByTanggal(string $tanggal): ?array {
        return $this->db->fetch(
            "SELECT j.*,
                    p1.nama AS p1_nama, p1.jabatan AS p1_jabatan,
                    p2.nama AS p2_nama, p2.jabatan AS p2_jabatan
             FROM {$this->jadwalTable} j
             LEFT JOIN {$this->pegawaiTable} p1 ON j.p1_pegawai_id = p1.id
             LEFT JOIN {$this->pegawaiTable} p2 ON j.p2_pegawai_id = p2.id
             WHERE j.tanggal = :tanggal",
            ['tanggal' => $tanggal]
        );
    }

    /**
     * Data piket untuk ditampilkan (front-office / dashboard).
     * Selalu mengembalikan struktur lengkap dengan pesan ramah.
     */
    public function getPiketHariIni(?string $tanggal = null): array {
        $tanggal = $tanggal ?: date('Y-m-d');
        $jadwal = $this->getJadwalByTanggal($tanggal);

        $ts = strtotime($tanggal) ?: time();
        $nomorHari = (int) date('N', $ts);
        $hari = self::HARI[$nomorHari] ?? '';
        $akhirPekan = in_array($nomorHari, [6, 7], true);

        $libur = $this->getHariLibur($tanggal);
        $status = $jadwal['status'] ?? ($akhirPekan || $libur !== null ? 'libur' : 'belum_dijadwalkan');

        if ($jadwal === null && $libur !== null) {
            $pesan = 'Layanan PST libur pada tanggal ini'
                . (!empty($libur['keterangan']) ? ': ' . $libur['keterangan'] : '.');
        } elseif ($jadwal === null) {
            $pesan = $akhirPekan
                ? 'Hari ini akhir pekan, layanan PST tidak buka. Silakan kembali pada hari kerja.'
                : 'Jadwal petugas piket hari ini belum diatur.';
        } elseif ($status === 'libur') {
            $pesan = 'Layanan PST libur pada tanggal ini.';
        } else {
            $namaP1 = $jadwal['p1_nama'] ?? 'P1';
            $namaP2 = $jadwal['p2_nama'] ?? null;
            $pesan = $namaP2
                ? "Petugas piket hari ini: P1 {$namaP1} (Utama), P2 {$namaP2} (Backup/Online)."
                : "Petugas piket hari ini: P1 {$namaP1} (Utama).";
        }

        return [
            'tanggal' => $tanggal,
            'hari' => $hari,
            'akhir_pekan' => $akhirPekan,
            'jadwal' => $jadwal,
            'p1' => $jadwal !== null ? [
                'id' => (int) $jadwal['p1_pegawai_id'],
                'nama' => $jadwal['p1_nama'],
                'jabatan' => $jadwal['p1_jabatan'],
            ] : null,
            'p2' => $jadwal !== null && !empty($jadwal['p2_pegawai_id']) ? [
                'id' => (int) $jadwal['p2_pegawai_id'],
                'nama' => $jadwal['p2_nama'],
                'jabatan' => $jadwal['p2_jabatan'],
            ] : null,
            'status' => $status,
            'pesan' => $pesan,
            'libur' => $libur,
        ];
    }

    /**
     * Jadwal satu bulan (untuk filter admin).
     */
    public function getJadwalByBulan(int $tahun, int $bulan): array {
        if ($bulan < 1 || $bulan > 12) {
            throw new InvalidArgumentException('Bulan harus 1-12.');
        }

        $awal = sprintf('%04d-%02d-01', $tahun, $bulan);
        $akhir = date('Y-m-t', strtotime($awal));

        return $this->db->fetchAll(
            "SELECT j.*,
                    p1.nama AS p1_nama, p1.jabatan AS p1_jabatan,
                    p2.nama AS p2_nama, p2.jabatan AS p2_jabatan
             FROM {$this->jadwalTable} j
             LEFT JOIN {$this->pegawaiTable} p1 ON j.p1_pegawai_id = p1.id
             LEFT JOIN {$this->pegawaiTable} p2 ON j.p2_pegawai_id = p2.id
             WHERE j.tanggal BETWEEN :awal AND :akhir
             ORDER BY j.tanggal ASC",
            ['awal' => $awal, 'akhir' => $akhir]
        );
    }

    public function hapusJadwal(int $id): bool {
        return $this->db->delete($this->jadwalTable, 'id = :id', ['id' => $id]) > 0;
    }

    /**
     * Import jadwal massal, mis. dari matriks piket tahunan.
     * Setiap baris: ['tanggal' => 'YYYY-MM-DD', 'p1' => id|nama, 'p2' => id|nama|null,
     *                'status' => opsional, 'catatan' => opsional]
     */
    public function importJadwal(array $rows): array {
        $hasil = ['imported' => 0, 'skipped' => 0, 'errors' => []];

        foreach ($rows as $index => $row) {
            try {
                $tanggal = (string) ($row['tanggal'] ?? '');
                $p1 = $this->resolvePegawaiId($row['p1'] ?? null);
                $p2 = $this->resolvePegawaiId($row['p2'] ?? null);

                $this->simpanJadwal(
                    $tanggal,
                    $p1,
                    $p2,
                    (string) ($row['status'] ?? 'terjadwal'),
                    $row['catatan'] ?? null
                );
                $hasil['imported']++;
            } catch (Throwable $e) {
                $hasil['skipped']++;
                $hasil['errors'][] = 'Baris ' . ($index + 1) . ': ' . $e->getMessage();
            }
        }

        return $hasil;
    }

    private function resolvePegawaiId(int|string|null $value): int {
        if ($value === null || $value === '') {
            throw new InvalidArgumentException('Petugas piket belum diisi.');
        }

        if (is_int($value) || ctype_digit((string) $value)) {
            $id = (int) $value;
            if ($this->getPegawai($id) === null) {
                throw new InvalidArgumentException("Pegawai id {$id} tidak ditemukan.");
            }
            return $id;
        }

        $row = $this->db->fetch(
            "SELECT id FROM {$this->pegawaiTable} WHERE nama = :nama",
            ['nama' => trim((string) $value)]
        );
        if ($row === null) {
            throw new InvalidArgumentException('Pegawai tidak ditemukan: ' . $value);
        }

        return (int) $row['id'];
    }

    // ------------------------------------------------------------------
    // Seed & statistik
    // ------------------------------------------------------------------

    /**
     * Seed awal pool pegawai PST (42 pegawai: 34 pool aktif + non-pool) dari SK Tim PST 2027 Final.
     * Idempotent: baris dengan nama yang sama dilewati (tidak memperbarui).
     * @return int jumlah pegawai baru yang ditambahkan
     */
    public function seedPegawaiAwal(): int {
        $ditambahkan = 0;

        foreach ($this->rosterAwal() as $pegawai) {
            $exists = $this->db->fetch(
                "SELECT id FROM {$this->pegawaiTable} WHERE nama = :nama",
                ['nama' => $pegawai['nama']]
            );
            if ($exists !== null) {
                continue;
            }

            $this->createPegawai($pegawai);
            $ditambahkan++;
        }

        return $ditambahkan;
    }

    /**
     * Sinkronkan roster pegawai PST 2027 Final ke database (upsert berdasarkan nama).
     * Memperbarui jabatan/peran_sk/no_pool/status_aktif/catatan baris yang sudah ada,
     * sehingga perubahan SK (mis. Koordinator & Ketua menjadi supervisi non-pool)
     * benar-benar diterapkan pada database lama. Idempotent.
     *
     * @return array{inserted:int, updated:int}
     */
    public function sinkronkanRosterAwal(): array {
        $inserted = 0;
        $updated = 0;

        foreach ($this->rosterAwal() as $pegawai) {
            $exists = $this->db->fetch(
                "SELECT id FROM {$this->pegawaiTable} WHERE nama = :nama",
                ['nama' => $pegawai['nama']]
            );

            if ($exists === null) {
                $this->createPegawai($pegawai);
                $inserted++;
            } else {
                $this->updatePegawai((int) $exists['id'], $pegawai);
                $updated++;
            }
        }

        // Pemetaan sub-role 10 Anggota Tim Inti (5 fungsi x Utama/Pendukung).
        $spesialisasi = 0;
        foreach (self::SPESIALISASI_FUNGSI as $fungsi => $pasangan) {
            foreach (['utama' => 'Utama', 'pendukung' => 'Pendukung'] as $posisi => $label) {
                $nama = $pasangan[$posisi] ?? null;
                if ($nama === null) {
                    continue;
                }

                $exists = $this->db->fetch(
                    "SELECT id FROM {$this->pegawaiTable} WHERE nama = :nama",
                    ['nama' => $nama]
                );
                if ($exists !== null) {
                    $this->updatePegawai((int) $exists['id'], [
                        'spesialisasi_fungsional' => $fungsi . ' - ' . $label,
                    ]);
                    $spesialisasi++;
                }
            }
        }

        return ['inserted' => $inserted, 'updated' => $updated, 'spesialisasi' => $spesialisasi];
    }

    /**
     * Daftar opsi sub-role untuk form admin: "Front Office - Utama", dst.
     */
    public function getSpesialisasiOptions(): array {
        $options = [];
        foreach (self::SPESIALISASI_FUNGSI as $fungsi => $pasangan) {
            foreach (['utama' => 'Utama', 'pendukung' => 'Pendukung'] as $posisi => $label) {
                if (!empty($pasangan[$posisi])) {
                    $options[] = $fungsi . ' - ' . $label;
                }
            }
        }

        return $options;
    }

    // ------------------------------------------------------------------
    // Hari libur (di luar akhir pekan; mis. Tahun Baru 1 Januari 2027
    // yang tidak ada penugasan dalam Matriks Piket 2027 Final)
    // ------------------------------------------------------------------

    public function getHariLibur(string $tanggal): ?array {
        $tanggal = $this->normalizeTanggal($tanggal);

        try {
            return $this->db->fetch(
                "SELECT * FROM {$this->liburTable} WHERE tanggal = :tanggal",
                ['tanggal' => $tanggal]
            );
        } catch (PDOException $e) {
            // Tabel belum dibuat pada database lama (sebelum migrasi hari_libur).
            return null;
        }
    }

    public function tambahHariLibur(string $tanggal, string $keterangan): bool {
        $tanggal = $this->normalizeTanggal($tanggal);
        $keterangan = trim($keterangan);
        if ($keterangan === '') {
            throw new InvalidArgumentException('Keterangan hari libur wajib diisi.');
        }

        if ($this->getHariLibur($tanggal) !== null) {
            return $this->db->update(
                $this->liburTable,
                ['keterangan' => $keterangan],
                'tanggal = :tanggal',
                ['tanggal' => $tanggal]
            ) >= 0;
        }

        $this->db->insert($this->liburTable, [
            'tanggal' => $tanggal,
            'keterangan' => $keterangan,
        ]);

        return true;
    }

    public function getStats(?string $bulan = null): array {
        $bulan = $bulan ?: date('Y-m');

        try {
            $awal = $this->normalizeTanggal($bulan . '-01');
        } catch (InvalidArgumentException $e) {
            $awal = date('Y-m-01');
        }
        $akhir = date('Y-m-t', strtotime($awal));

        $jadwalBulan = (int) $this->db->fetch(
            "SELECT COUNT(*) AS total FROM {$this->jadwalTable} WHERE tanggal BETWEEN :awal AND :akhir",
            ['awal' => $awal, 'akhir' => $akhir]
        )['total'];

        $jadwalHariIni = $this->getJadwalByTanggal(date('Y-m-d')) !== null ? 1 : 0;

        return [
            'total_pegawai' => $this->db->count($this->pegawaiTable),
            'pegawai_aktif' => $this->db->count($this->pegawaiTable, 'status_aktif = :a', ['a' => 1]),
            'pegawai_pool' => $this->db->count($this->pegawaiTable, 'no_pool IS NOT NULL AND status_aktif = :a', ['a' => 1]),
            'pegawai_non_pool' => $this->db->count($this->pegawaiTable, 'no_pool IS NULL'),
            'jadwal_bulan_ini' => $jadwalBulan,
            'jadwal_hari_ini' => $jadwalHariIni,
            'bulan' => substr($awal, 0, 7),
        ];
    }

    /**
     * Daftar roster awal sesuai SK Tim PST 2027 (Matrik Piket PST 2027).
     */
    private function rosterAwal(): array {
        return [
            ['nama' => 'Peni Dwi Wahyu Winarsi, S.Stat.', 'jabatan' => 'Kepala BPS', 'peran_sk' => 'Penanggung Jawab', 'no_pool' => null, 'status_aktif' => 1, 'catatan' => 'Kepala BPS; penanggung jawab, tidak piket'],
            ['nama' => 'Muhamad Suharsa, S.ST., M.Si.', 'jabatan' => 'Statistisi Ahli Madya', 'peran_sk' => 'Supervisi PST', 'no_pool' => null, 'status_aktif' => 1, 'catatan' => 'Supervisi PST; tidak dijadwalkan piket meja'],
            ['nama' => 'Nanang Pamungkas, A.Md., S.M.', 'jabatan' => 'Statistisi Ahli Pertama', 'peran_sk' => 'Koordinator', 'no_pool' => null, 'status_aktif' => 1, 'catatan' => 'Koordinator / Supervisi PST; tidak dijadwalkan piket meja (SK 2027)'],
            ['nama' => 'Arumita Hertriesa, A.Md.', 'jabatan' => 'Statistisi Mahir', 'peran_sk' => 'Anggota Tim Inti', 'no_pool' => 1, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Wahyu Wijayanti, A.Md.', 'jabatan' => 'Pranata Komputer Mahir', 'peran_sk' => 'Anggota Tim Inti', 'no_pool' => 2, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Qudrat Jufrian Bharata, S.T.', 'jabatan' => 'Statistisi Ahli Pertama', 'peran_sk' => 'Anggota Tim Inti', 'no_pool' => 3, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Silvie Kristya Ardearista, S.Tr.Stat.', 'jabatan' => 'Staf BPS', 'peran_sk' => 'Anggota Tim Inti', 'no_pool' => 4, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Lailul Gufron', 'jabatan' => 'Staf Subbagian Umum', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 5, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Didik Abidin, S.ST.', 'jabatan' => 'Kepala Subbagian Umum', 'peran_sk' => 'Dikecualikan', 'no_pool' => null, 'status_aktif' => 1, 'catatan' => 'Kasubbag Umum; tidak dijadwalkan piket'],
            ['nama' => 'Diyan Kasihati, A.P., S.E.', 'jabatan' => 'Statistisi Ahli Pertama Subbagian Umum', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 6, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Eko Sunantiyo Ady', 'jabatan' => 'Staf Subbagian Umum', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 7, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Maisara', 'jabatan' => 'Bendahara Subbagian Umum', 'peran_sk' => 'Dikecualikan', 'no_pool' => null, 'status_aktif' => 1, 'catatan' => 'Bendahara Subbagian Umum; tidak dijadwalkan piket'],
            ['nama' => 'Muhammad Khoirul Mukminiin, S.Ag.', 'jabatan' => 'Statistisi Penyelia', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 8, 'status_aktif' => 0, 'catatan' => 'Dikecualikan sementara - sakit'],
            ['nama' => 'Puji Hidayatus Sholikhah, S.Stat.', 'jabatan' => 'Statistisi Ahli Pertama', 'peran_sk' => 'Anggota Tim Inti', 'no_pool' => 9, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Nindy Alfioreta, A.Md.', 'jabatan' => 'Pranata Keuangan APBN Terampil', 'peran_sk' => 'Anggota Tim Inti', 'no_pool' => 10, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Mohammad Holil', 'jabatan' => 'Staf Subbagian Umum', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 11, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Maulana Firmansyah Hadi Prayogi', 'jabatan' => 'Staf Subbagian Umum', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 12, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Moh Yusup', 'jabatan' => 'Staf Subbagian Umum', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 13, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Wahyu Adi Setiawan', 'jabatan' => 'Staf Subbagian Umum', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 14, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Dian Anggraeni Rahayuningtyas, S.ST.', 'jabatan' => 'Statistisi Ahli Muda', 'peran_sk' => 'Anggota Tim Inti', 'no_pool' => 15, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Sakura Ayu Oktaviasari, S.Si.', 'jabatan' => 'Statistisi Ahli Pertama', 'peran_sk' => 'Anggota Tim Inti', 'no_pool' => 16, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Dewi Sunyi Apriani, A.Md., S.M.', 'jabatan' => 'Statistisi Ahli Muda', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 17, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Hery Yahman', 'jabatan' => 'Statistisi Mahir', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 18, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Hajar Lutfi Rachman', 'jabatan' => 'Statistisi Mahir', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 19, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Agus Salim, S.Si.', 'jabatan' => 'Statistisi Ahli Pertama', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 20, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Ahmad Iswardi, S.E.', 'jabatan' => 'Statistisi Ahli Muda', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 21, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Agus Bedjo, S.ST.', 'jabatan' => 'Statistisi Ahli Muda', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 22, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Husnul Chotimah, M.Stat.', 'jabatan' => 'Statistisi Ahli Muda', 'peran_sk' => 'Anggota Tim Inti', 'no_pool' => 23, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Angga Wahyu Firdaus Kusuma Wardana, S.M.', 'jabatan' => 'Statistisi Mahir', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 24, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Meri Vita Zulfa Faizatin, S.ST.', 'jabatan' => 'Statistisi Ahli Muda', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 25, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Ike Noor Hayati, S.P.', 'jabatan' => 'Statistisi Ahli Muda', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 26, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Siti Azizah, S.Si.', 'jabatan' => 'Statistisi Ahli Pertama', 'peran_sk' => 'Anggota Tim Inti', 'no_pool' => 27, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Dian Dwi Susanti, A.P.', 'jabatan' => 'Statistisi Mahir', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 28, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Dwi Suryaning Asih, S.ST.', 'jabatan' => 'Statistisi Ahli Muda', 'peran_sk' => 'Ketua Tim PST', 'no_pool' => null, 'status_aktif' => 1, 'catatan' => 'Ketua Tim PST / Supervisi PST; tidak dijadwalkan piket meja (SK 2027)'],
            ['nama' => 'Ratna Achdiati Permatasari, S.Si.', 'jabatan' => 'Statistisi Ahli Pertama', 'peran_sk' => 'Dikecualikan', 'no_pool' => null, 'status_aktif' => 1, 'catatan' => 'Di luar pool piket'],
            ['nama' => 'Mochammad Eman Rochman, S.Pd.', 'jabatan' => 'Staf BPS', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 29, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Rizqi Elviah, S.ST.', 'jabatan' => 'Statistisi Ahli Muda', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 30, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Junaidi Ari Siswanto, S.M.', 'jabatan' => 'Statistisi Mahir', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 31, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Nurhidayat, A.Md.', 'jabatan' => 'Statistisi Penyelia', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 32, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Ratna Wijayanti, S.ST.', 'jabatan' => 'Statistisi Ahli Muda', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 33, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Mohamad Aripin, S.E.', 'jabatan' => 'Statistisi Ahli Muda', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 34, 'status_aktif' => 1, 'catatan' => null],
            ['nama' => 'Eka Wijaya, S.E.', 'jabatan' => 'Staf BPS', 'peran_sk' => 'Anggota / Petugas Piket', 'no_pool' => 35, 'status_aktif' => 1, 'catatan' => null],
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

    private function normalizeTanggal(string $tanggal): string {
        $tanggal = trim($tanggal);
        $dt = DateTime::createFromFormat('!Y-m-d', $tanggal);

        if ($dt === false || $dt->format('Y-m-d') !== $tanggal) {
            throw new InvalidArgumentException('Format tanggal harus YYYY-MM-DD.');
        }

        return $tanggal;
    }

    private function assertPetugas(int $pegawaiId, string $label): void {
        $pegawai = $this->getPegawai($pegawaiId);

        if ($pegawai === null) {
            throw new InvalidArgumentException("Pegawai {$label} tidak ditemukan.");
        }

        if ((int) $pegawai['status_aktif'] !== 1) {
            throw new InvalidArgumentException("Pegawai {$label} sedang tidak aktif.");
        }

        if (empty($pegawai['no_pool'])) {
            throw new InvalidArgumentException("Pegawai {$label} bukan pool piket (supervisi/non-pool tidak dijadwalkan).");
        }
    }
}
