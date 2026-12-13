<?php
/**
 * Konfigurasi koneksi database & fungsi utilitas global.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = '';
$db_name = 'db_ecommerceaini';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = new mysqli($db_host, $db_user, $db_pass, $db_name);
    $koneksi->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    die('Koneksi database gagal: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}

/**
 * Format angka menjadi mata uang Rupiah.
 */
function rupiah($angka): string
{
    return 'Rp ' . number_format((int)$angka, 0, ',', '.');
}

/**
 * Escape string untuk output HTML yang aman.
 */
function e(?string $str): string
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/**
 * Hitung total kuantitas item di dalam keranjang session.
 */
function cart_count(): int
{
    if (empty($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
        return 0;
    }
    $total = 0;
    foreach ($_SESSION['keranjang'] as $qty) {
        $total += (int)$qty;
    }
    return $total;
}

/**
 * Ambil URL gambar yang valid atau fallback placeholder.
 */
function product_image(?string $path): string
{
    $clean = trim((string)$path);
    if ($clean !== '') {
        if (preg_match('#^https?://#i', $clean)) {
            return $clean;
        }
        $localPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($clean, '/\\'));
        if (is_file($localPath)) {
            return ltrim($clean, '/');
        }
    }
    return 'assets/img/placeholder.svg';
}
