<?php
// ================= BACKEND =================
// FR-PKT-05: hapus paket. File ini tidak punya tampilan; selalu kembali ke index.php.
$base = '../';
require $base . 'koneksi.php';

// Hapus hanya lewat POST (tombol + confirm() di index.php), bukan link GET (NFR-03)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$id = trim($_POST['id'] ?? '');

$paket = null;
if (ctype_digit($id)) {
    $stmt = mysqli_prepare($koneksi, "SELECT id_paket, nama_paket FROM paket WHERE id_paket = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $paket = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

if (!$paket) {
    set_flash('gagal', 'Data tidak ditemukan.');
    redirect('index.php');
}

// Query 6.4 docs/02 / BR-08: paket yang pernah dipakai transaksi tidak boleh dihapus
// (foreign key RESTRICT juga akan menolaknya). Operator diarahkan menonaktifkan paket.
$stmt = mysqli_prepare($koneksi, "SELECT COUNT(*) AS jumlah FROM transaksi WHERE id_paket = ?");
mysqli_stmt_bind_param($stmt, 'i', $paket['id_paket']);
mysqli_stmt_execute($stmt);
$jumlah = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['jumlah'];

if ($jumlah > 0) {
    set_flash('gagal', 'Gagal menghapus: ' . $paket['nama_paket'] . ' sudah pernah dipakai. Nonaktifkan paket ini.');
    redirect('index.php');
}

$stmt = mysqli_prepare($koneksi, "DELETE FROM paket WHERE id_paket = ?");
mysqli_stmt_bind_param($stmt, 'i', $paket['id_paket']);

if (mysqli_stmt_execute($stmt)) {
    set_flash('sukses', $paket['nama_paket'] . ' berhasil dihapus.');
} else {
    set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.'); // NFR-10
}
redirect('index.php');
