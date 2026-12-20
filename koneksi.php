<?php
// Koneksi database untuk semua halaman (FR-UMM-07).
// Dipanggil di baris paling atas setiap halaman: require $base . 'koneksi.php';

// Data koneksi (XAMPP/Laragon bawaan: user root tanpa password)
$host     = "localhost";
$username = "root";
$password = "";
$database = "warnet";

// Error mysqli tidak dilempar sebagai exception; dicek manual di setiap query
// supaya pesan error MySQL mentah tidak tampil ke pengguna (NFR-10).
mysqli_report(MYSQLI_REPORT_OFF);

// Tanda @ menyembunyikan warning PHP; pesan yang jelas ditampilkan di bawah.
$koneksi = @mysqli_connect($host, $username, $password, $database);

if (!$koneksi) {
    die('Koneksi database gagal. Pastikan MySQL di XAMPP sudah berjalan dan database warnet sudah diimpor.');
}

// NFR-07: karakter utf8mb4
mysqli_set_charset($koneksi, 'utf8mb4');

// NFR-06: zona waktu WIB untuk PHP dan MySQL (NOW() di MySQL ikut WIB)
date_default_timezone_set('Asia/Jakarta');
mysqli_query($koneksi, "SET time_zone = '+07:00'");

// Session dipakai untuk notifikasi (set_flash / tampil_flash)
session_start();

require $base . 'fungsi.php';
