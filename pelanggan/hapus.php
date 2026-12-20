<?php
// ================= BACKEND =================
// FR-PLG-05: hapus pelanggan. File ini tidak punya tampilan; selalu kembali ke index.php.
$base = '../';
require $base . 'koneksi.php';

// Hapus hanya lewat POST (tombol + confirm() di index.php), bukan link GET (NFR-03)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$id = trim($_POST['id'] ?? '');

$pelanggan = null;
if (ctype_digit($id)) {
    $stmt = mysqli_prepare($koneksi, "SELECT id_pelanggan, nama FROM pelanggan WHERE id_pelanggan = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $pelanggan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

if (!$pelanggan) {
    set_flash('gagal', 'Data tidak ditemukan.');
    redirect('index.php');
}

// Query 6.4 docs/02: tolak jika pelanggan sedang punya sesi Aktif.
// Kode komputer diambil sekalian untuk pesan "sedang bermain di PC-03".
$stmt = mysqli_prepare($koneksi,
    "SELECT k.kode_komputer
     FROM transaksi t
     JOIN komputer k ON k.id_komputer = t.id_komputer
     WHERE t.id_pelanggan = ? AND t.status = 'Aktif'
     LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $pelanggan['id_pelanggan']);
mysqli_stmt_execute($stmt);
$sesi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($sesi) {
    set_flash('gagal', 'Gagal menghapus: ' . $pelanggan['nama'] . ' sedang bermain di ' . $sesi['kode_komputer'] . '.');
    redirect('index.php');
}

// BR-09: transaksi lama TIDAK ikut terhapus. Foreign key ON DELETE SET NULL
// mengubah id_pelanggan-nya menjadi NULL, sehingga tampil sebagai pelanggan Umum.
$stmt = mysqli_prepare($koneksi, "DELETE FROM pelanggan WHERE id_pelanggan = ?");
mysqli_stmt_bind_param($stmt, 'i', $pelanggan['id_pelanggan']);

if (mysqli_stmt_execute($stmt)) {
    set_flash('sukses', 'Pelanggan ' . $pelanggan['nama'] . ' berhasil dihapus.');
} else {
    set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.'); // NFR-10
}
redirect('index.php');
