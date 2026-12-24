<?php

/**
 * UserManager
 * CRUD akun (tabel admin) + sinkronisasi Per-Module RBAC (user_module_roles).
 * @package PELITA
 * @version 1.0.0
 */
class UserManager {
    private Database $db;
    private string $table = 'admin';
    private string $rolesTable = 'user_module_roles';

    public const MODULES = ['pst', 'humas', 'ppid', 'pekppp', 'potik', 'mph', 'sync', 'users'];
    public const INTERNAL_MODULES = ['pst', 'humas', 'ppid', 'pekppp', 'mph', 'sync', 'users'];
    public const TIPE_AKUN = ['internal_bps', 'eksternal_potik'];
    public const LOKUS = ['UMJ', 'ITSM'];

    public const INTERNAL_ROLES = ['admin', 'anggota', 'viewer'];

    public const POTIK_ROLES = [
        'admin_potik',
        'anggota_potik',
        'dosen_mitra',
        'agen_statistik',
        'magang_potik',
        'viewer',
    ];

    /** Peran yang wajib terikat satu lokus. */
    public const POTIK_LOKUS_WAJIB = ['dosen_mitra', 'agen_statistik', 'magang_potik'];

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /** Mulai transaksi hanya bila belum berjalan (aman di dalam transaksi pemanggil/test). */
    private function beginTx(): bool {
        if ($this->db->getConnection()->inTransaction()) {
            return false;
        }
        $this->db->beginTransaction();
        return true;
    }

    private function commitTx(bool $started): void {
        if ($started) {
            $this->db->commit();
        }
    }

    private function rollbackTx(bool $started): void {
        if ($started) {
            try {
                $this->db->getConnection()->rollBack();
            } catch (Throwable $ignored) {
            }
        }
    }

    private function now(): string {
        return date('Y-m-d H:i:s');
    }

    /**
     * Normalisasi input module_roles.
     * Mendukung format peta ['pst' => 'admin', 'potik' => ['role' => ..., 'lokus_kode' => ...]]
     * maupun daftar [['module_code' => ..., 'module_role' => ..., 'lokus_kode' => ...], ...].
     */
    public function normalizeModuleRoles(array $input): array {
        $normalized = [];

        foreach ($input as $key => $value) {
            if (is_string($key) && !is_int($key)) {
                // Format peta.
                if (is_array($value)) {
                    $role = (string) ($value['role'] ?? $value['module_role'] ?? '');
                    $lokus = $value['lokus_kode'] ?? null;
                    $normalized[$key] = ['role' => $role, 'lokus_kode' => $lokus];
                } else {
                    $normalized[$key] = ['role' => (string) $value, 'lokus_kode' => null];
                }
                continue;
            }

            if (is_array($value)) {
                $module = trim((string) ($value['module_code'] ?? $value['module'] ?? $value[0] ?? ''));
                $role = trim((string) ($value['module_role'] ?? $value['role'] ?? $value[1] ?? ''));
                if ($module !== '') {
                    $normalized[$module] = [
                        'role' => $role,
                        'lokus_kode' => $value['lokus_kode'] ?? null,
                    ];
                }
            }
        }

        return $this->validateModuleRoles($normalized);
    }

    private function validateModuleRoles(array $roles): array {
        $valid = [];

        foreach ($roles as $module => $entry) {
            $module = trim((string) $module);
            $role = trim((string) ($entry['role'] ?? ''));
            $lokus = $entry['lokus_kode'] ?? null;
            $lokus = is_string($lokus) && trim($lokus) !== '' ? trim($lokus) : null;

            if (!in_array($module, self::MODULES, true)) {
                throw new InvalidArgumentException("Modul tidak dikenal: {$module}");
            }

            $allowed = $module === 'potik' ? self::POTIK_ROLES : self::INTERNAL_ROLES;
            if (!in_array($role, $allowed, true)) {
                throw new InvalidArgumentException("Peran '{$role}' tidak valid untuk modul {$module}.");
            }

            if ($lokus !== null && !in_array($lokus, self::LOKUS, true)) {
                throw new InvalidArgumentException("Lokus tidak valid: {$lokus} (harus UMJ/ITSM).");
            }

            if ($module === 'potik' && in_array($role, self::POTIK_LOKUS_WAJIB, true) && $lokus === null) {
                throw new InvalidArgumentException("Peran {$role} wajib memiliki lokus_kode (UMJ/ITSM).");
            }

            $valid[$module] = ['role' => $role, 'lokus_kode' => $lokus];
        }

        return $valid;
    }

    private function nullableString(mixed $value): ?string {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function normalizeLokus(mixed $value): ?string {
        $value = $this->nullableString($value);

        if ($value === null) {
            return null;
        }

        if (!in_array($value, self::LOKUS, true)) {
            throw new InvalidArgumentException("Lokus tidak valid: {$value} (harus UMJ/ITSM).");
        }

        return $value;
    }

    /**
     * Lokus turunan dari peran potik terikat (untuk kolom admin.lokus_kode).
     */
    private function deriveLokus(array $moduleRoles): ?string {
        $potik = $moduleRoles['potik'] ?? null;

        return $potik['lokus_kode'] ?? null;
    }

    private function deriveTipeAkun(array $moduleRoles, ?string $explicit): string {
        if ($explicit !== null && $explicit !== '') {
            return $explicit;
        }

        $modules = array_keys($moduleRoles);
        $hasInternal = array_intersect($modules, self::INTERNAL_MODULES) !== [];

        return $modules === ['potik'] || (!$hasInternal && in_array('potik', $modules, true))
            ? 'eksternal_potik'
            : 'internal_bps';
    }

    private function syncModuleRoles(int $userId, array $normalizedRoles): void {
        $this->db->delete($this->rolesTable, 'user_id = :userId', ['userId' => $userId]);

        foreach ($normalizedRoles as $module => $entry) {
            $this->db->insert($this->rolesTable, [
                'user_id' => $userId,
                'module_code' => $module,
                'module_role' => $entry['role'],
                'lokus_kode' => $entry['lokus_kode'],
                'created_at' => $this->now(),
                'updated_at' => $this->now(),
            ]);
        }
    }

    public function createUser(array $data, array $moduleRoles = []): int {
        $username = trim((string) ($data['username'] ?? ''));
        if ($username === '') {
            throw new InvalidArgumentException('Username wajib diisi.');
        }

        $existing = $this->db->fetch(
            "SELECT id FROM {$this->table} WHERE username = :username",
            ['username' => $username]
        );
        if ($existing !== null) {
            throw new InvalidArgumentException("Username {$username} sudah digunakan.");
        }

        $password = (string) ($data['password'] ?? '');
        if (strlen($password) < 5) {
            throw new InvalidArgumentException('Password minimal 5 karakter.');
        }

        $nama = trim((string) ($data['nama'] ?? ''));
        if ($nama === '') {
            throw new InvalidArgumentException('Nama wajib diisi.');
        }

        $roles = $this->normalizeModuleRoles($moduleRoles);
        $lokus = array_key_exists('lokus_kode', $data)
            ? $this->normalizeLokus($data['lokus_kode'])
            : $this->deriveLokus($roles);

        $tipe = $this->nullableString($data['tipe_akun'] ?? null);
        if ($tipe !== null && !in_array($tipe, self::TIPE_AKUN, true)) {
            throw new InvalidArgumentException("Tipe akun tidak valid: {$tipe}");
        }
        $tipe = $this->deriveTipeAkun($roles, $tipe);

        $tx = $this->beginTx();
        try {
            $id = $this->db->insert($this->table, [
                'username' => $username,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'nama' => $nama,
                'email' => $this->nullableString($data['email'] ?? null),
                'is_active' => array_key_exists('is_active', $data) ? (int) (bool) $data['is_active'] : 1,
                'tipe_akun' => $tipe,
                'lokus_kode' => $lokus,
                'instansi' => $this->nullableString($data['instansi'] ?? null),
                'created_at' => $this->now(),
                'updated_at' => $this->now(),
            ]);

            $this->syncModuleRoles($id, $roles);
            $this->commitTx($tx);

            return $id;
        } catch (Throwable $e) {
            $this->rollbackTx($tx);
            throw $e;
        }
    }

    /**
     * Perbarui akun dan ganti seluruh module_roles (bila tidak kosong/diberikan).
     */
    public function updateUser(int $id, array $data, array $moduleRoles = []): bool {
        $existing = $this->getUser($id);
        if ($existing === null) {
            return false;
        }

        $roles = $this->normalizeModuleRoles($moduleRoles);

        $fields = [];

        if (array_key_exists('username', $data)) {
            $username = trim((string) $data['username']);
            if ($username === '') {
                throw new InvalidArgumentException('Username wajib diisi.');
            }
            $bentrok = $this->db->fetch(
                "SELECT id FROM {$this->table} WHERE username = :username AND id <> :id",
                ['username' => $username, 'id' => $id]
            );
            if ($bentrok !== null) {
                throw new InvalidArgumentException("Username {$username} sudah digunakan.");
            }
            $fields['username'] = $username;
        }

        if (array_key_exists('password', $data) && $data['password'] !== '' && $data['password'] !== null) {
            if (strlen((string) $data['password']) < 5) {
                throw new InvalidArgumentException('Password minimal 5 karakter.');
            }
            $fields['password'] = password_hash((string) $data['password'], PASSWORD_DEFAULT);
        }

        if (array_key_exists('nama', $data)) {
            $nama = trim((string) $data['nama']);
            if ($nama === '') {
                throw new InvalidArgumentException('Nama wajib diisi.');
            }
            $fields['nama'] = $nama;
        }

        if (array_key_exists('email', $data)) {
            $fields['email'] = $this->nullableString($data['email']);
        }

        if (array_key_exists('is_active', $data)) {
            $fields['is_active'] = (int) (bool) $data['is_active'];
        }

        if (array_key_exists('instansi', $data)) {
            $fields['instansi'] = $this->nullableString($data['instansi']);
        }

        if (array_key_exists('tipe_akun', $data)) {
            $tipe = $this->nullableString($data['tipe_akun']);
            if ($tipe !== null && !in_array($tipe, self::TIPE_AKUN, true)) {
                throw new InvalidArgumentException("Tipe akun tidak valid: {$tipe}");
            }
        }

        $lokusBaru = null;
        if (array_key_exists('lokus_kode', $data)) {
            $lokusBaru = $this->normalizeLokus($data['lokus_kode']);
        } elseif ($roles !== []) {
            $lokusBaru = $this->deriveLokus($roles);
        }

        if (array_key_exists('lokus_kode', $data) || $roles !== []) {
            $fields['lokus_kode'] = $lokusBaru;
        }

        $tipeBaru = isset($data['tipe_akun']) ? $this->nullableString($data['tipe_akun']) : null;
        if ($roles !== [] || $tipeBaru !== null) {
            $fields['tipe_akun'] = $this->deriveTipeAkun($roles !== [] ? $roles : ($existing['module_roles'] ?? []), $tipeBaru);
        }

        if ($fields === [] && $roles === []) {
            return true;
        }

        $tx = $this->beginTx();
        try {
            if ($fields !== []) {
                $fields['updated_at'] = $this->now();
                $this->db->update($this->table, $fields, 'id = :id', ['id' => $id]);
            }
            if ($roles !== []) {
                $this->syncModuleRoles($id, $roles);
            }
            $this->commitTx($tx);

            return true;
        } catch (Throwable $e) {
            $this->rollbackTx($tx);
            throw $e;
        }
    }

    public function deleteUser(int $id): bool {
        return $this->db->delete($this->table, 'id = :id', ['id' => $id]) > 0;
    }

    public function getUser(int $id): ?array {
        $user = $this->db->fetch(
            "SELECT * FROM {$this->table} WHERE id = :id",
            ['id' => $id]
        );

        if ($user === null) {
            return null;
        }

        $user['module_roles'] = $this->getModuleRoles($id);

        return $user;
    }

    public function getModuleRoles(int $userId): array {
        try {
            $rows = $this->db->fetchAll(
                "SELECT module_code, module_role, lokus_kode
                 FROM {$this->rolesTable}
                 WHERE user_id = :userId
                 ORDER BY module_code ASC",
                ['userId' => $userId]
            );
        } catch (PDOException $e) {
            return [];
        }

        $roles = [];
        foreach ($rows as $row) {
            $roles[(string) $row['module_code']] = [
                'role' => (string) $row['module_role'],
                'lokus_kode' => $row['lokus_kode'] !== null ? (string) $row['lokus_kode'] : null,
            ];
        }

        return $roles;
    }

    public function getAllUsers(): array {
        $rows = $this->db->fetchAll(
            "SELECT * FROM {$this->table} ORDER BY username ASC"
        );

        foreach ($rows as &$row) {
            $row['module_roles'] = $this->getModuleRoles((int) $row['id']);
        }
        unset($row);

        return $rows;
    }

    /**
     * Promosikan magang_potik menjadi agen_statistik pada lokus yang sama
     * (atau lokus yang diberikan).
     */
    public function promoteMagangToAgen(int $userId, ?string $lokusKode = null): bool {
        $user = $this->db->fetch(
            "SELECT * FROM {$this->table} WHERE id = :id",
            ['id' => $userId]
        );
        if ($user === null) {
            return false;
        }

        $roles = $this->getModuleRoles($userId);
        $potik = $roles['potik'] ?? null;
        if ($potik === null || ($potik['role'] ?? null) !== 'magang_potik') {
            return false;
        }

        $lokus = $lokusKode !== null && trim($lokusKode) !== ''
            ? $this->normalizeLokus($lokusKode)
            : ($potik['lokus_kode'] ?? ($user['lokus_kode'] ?? null));

        if ($lokus === null) {
            throw new InvalidArgumentException('Lokus agen wajib ditentukan (UMJ/ITSM).');
        }

        $tx = $this->beginTx();
        try {
            $this->db->update($this->rolesTable, [
                'module_role' => 'agen_statistik',
                'lokus_kode' => $lokus,
                'updated_at' => $this->now(),
            ], 'user_id = :userId AND module_code = :module', ['userId' => $userId, 'module' => 'potik']);

            $this->db->update($this->table, [
                'lokus_kode' => $lokus,
                'updated_at' => $this->now(),
            ], 'id = :id', ['id' => $userId]);

            $this->commitTx($tx);

            return true;
        } catch (Throwable $e) {
            $this->rollbackTx($tx);
            throw $e;
        }
    }

    /**
     * Roster publik POTIK untuk satu lokus (dosen_mitra & agen_statistik aktif).
     */
    public function getPotikPublicRoster(string $lokusKode): array {
        $lokusKode = $this->normalizeLokus($lokusKode);
        if ($lokusKode === null) {
            throw new InvalidArgumentException('Lokus tidak valid (harus UMJ/ITSM).');
        }

        $rows = $this->db->fetchAll(
            "SELECT a.id, a.username, a.nama, a.email, a.instansi, a.lokus_kode AS user_lokus,
                    r.module_role, r.lokus_kode AS role_lokus
             FROM {$this->table} a
             JOIN {$this->rolesTable} r ON r.user_id = a.id
             WHERE a.is_active = 1
               AND r.module_code = 'potik'
               AND r.module_role IN ('dosen_mitra', 'agen_statistik')
               AND COALESCE(r.lokus_kode, a.lokus_kode) = :lokus
             ORDER BY CASE WHEN r.module_role = 'dosen_mitra' THEN 0 ELSE 1 END, a.nama ASC",
            ['lokus' => $lokusKode]
        );

        $roster = [];
        foreach ($rows as $row) {
            $roster[] = [
                'id' => (int) $row['id'],
                'nama' => $row['nama'],
                'username' => $row['username'],
                'email' => $row['email'],
                'instansi' => $row['instansi'],
                'role' => $row['module_role'],
                'module_role' => $row['module_role'],
                'lokus_kode' => $lokusKode,
            ];
        }

        return $roster;
    }
}
