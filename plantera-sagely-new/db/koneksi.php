<?php
// Konfigurasi database Plantera Sagely

$host     = "localhost";
$username = "root";
$password = "apah8";
$database = "plantera_sagely";

// Membuat koneksi
$conn = mysqli_connect($host, $username, $password, $database);

// Memeriksa koneksi
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Mengatur karakter database
mysqli_set_charset($conn, "utf8mb4");

// Memastikan koneksi $conn tersedia secara global
$GLOBALS['conn'] = $conn;
if (!($conn instanceof mysqli)) {
    die('Koneksi database $conn belum tersedia!');
}
