<?php
/**
 * ============================================================
 *  PLANtera SAGELY — Personal Academic Planner Mahasiswa
 *  File konfigurasi dasar aplikasi
 * ============================================================
 */

define('APP_NAME', 'Plantera Sagely');
define('APP_TAGLINE', 'Personal Academic Planner');
define('APP_VERSION', '1.0.0');
define('ROOT_PATH', dirname(__DIR__));

/* Zona waktu Indonesia agar sapaan & hitung deadline tepat */
date_default_timezone_set('Asia/Jakarta');

/**
 * Membentuk URL dasar aplikasi secara dinamis.
 * Tetap bekerja meskipun folder proyek diganti nama
 * atau diletakkan di subfolder mana pun di dalam Laragon (www).
 */
function base_url(string $path = ''): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir    = rtrim(str_replace('\\', '/', dirname($script)), '/');

    // Jika skrip dijalankan dari folder /page, naik satu tingkat ke akar proyek
    if (basename($dir) === 'page') {
        $dir = rtrim(dirname($dir), '/');
    }

    return $dir . '/' . ltrim($path, '/');
}

/** Membuat URL aset (CSS, JS, gambar) */
function asset(string $path): string
{
    return base_url($path);
}

/** Escape output agar aman ditampilkan di HTML */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

require_once __DIR__ . '/helpers.php';
