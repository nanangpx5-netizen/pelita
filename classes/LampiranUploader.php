<?php

/**
 * LampiranUploader
 * Validasi & penyimpanan lampiran upload secara aman (ekstensi, MIME, ukuran,
 * nama file acak) untuk modul PST.
 * @package PELITA
 * @version 1.0.0
 */
class LampiranUploader {
    public const MIME_MAP = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'pdf' => 'application/pdf',
    ];

    public const DEFAULT_EXT = ['jpg', 'jpeg', 'png', 'pdf'];

    /**
     * Validasi file upload. Mengembalikan ekstensi yang sudah dinormalisasi.
     * @throws InvalidArgumentException|RuntimeException
     */
    public static function validate(array $file, array $allowedExt = self::DEFAULT_EXT, ?int $maxSize = null): string {
        $maxSize = $maxSize ?? (defined('MAX_UPLOAD_SIZE') ? MAX_UPLOAD_SIZE : 5 * 1024 * 1024);

        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            throw new InvalidArgumentException('Tidak ada file yang diunggah.');
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Upload file gagal (kode ' . $error . ').');
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_file($tmp)) {
            throw new InvalidArgumentException('File upload tidak valid.');
        }

        $size = (int) ($file['size'] ?? filesize($tmp));
        if ($size <= 0) {
            throw new InvalidArgumentException('File upload kosong.');
        }
        if ($size > $maxSize) {
            throw new InvalidArgumentException('Ukuran file melebihi batas ' . round($maxSize / 1048576, 1) . ' MB.');
        }

        $nama = basename((string) ($file['name'] ?? ''));
        $ext = strtolower(pathinfo($nama, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExt, true) || !isset(self::MIME_MAP[$ext])) {
            throw new InvalidArgumentException('Ekstensi file tidak diizinkan: ' . ($ext !== '' ? $ext : '(kosong)'));
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);
        if ($mime !== self::MIME_MAP[$ext]) {
            throw new InvalidArgumentException("Tipe file tidak sesuai ekstensi .{$ext} (terdeteksi: {$mime}).");
        }

        return $ext;
    }

    /**
     * Simpan file upload ke uploads/<subdir>/ dengan nama acak.
     * Mengembalikan path relatif (contoh: uploads/konsultasi/20261223_..._ab12.png)
     * atau null bila tidak ada file.
     */
    public static function store(array $file, string $subdir, array $allowedExt = self::DEFAULT_EXT, ?int $maxSize = null): ?string {
        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $ext = self::validate($file, $allowedExt, $maxSize);

        $subdir = trim(str_replace('\\', '/', $subdir), '/');
        if ($subdir === '' || str_contains($subdir, '..') || preg_match('/[^a-zA-Z0-9_\/-]/', $subdir) === 1) {
            throw new InvalidArgumentException('Subdirektori lampiran tidak valid.');
        }

        $root = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__);
        $dir = $root . '/uploads/' . $subdir;

        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Gagal membuat direktori upload.');
        }

        $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $target = $dir . '/' . $filename;

        if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
            throw new RuntimeException('Gagal menyimpan file upload.');
        }

        return 'uploads/' . $subdir . '/' . $filename;
    }

    /**
     * Hapus lampiran berdasarkan path relatif (dibatasi ke folder uploads/).
     */
    public static function remove(?string $relativePath): bool {
        if ($relativePath === null || $relativePath === '') {
            return false;
        }

        $relativePath = str_replace('\\', '/', $relativePath);
        if (!str_starts_with($relativePath, 'uploads/') || str_contains($relativePath, '..')) {
            return false;
        }

        $root = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__);
        $path = $root . '/' . $relativePath;

        return is_file($path) && @unlink($path);
    }
}
