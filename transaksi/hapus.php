<?php
// ================= BACKEND =================
// FR-TRX-04: hapus transaksi. File ini tidak punya tampilan; selalu kembali ke index.php.
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// Hapus hanya lewat POST (tombol + confirm() di index.php), bukan link GET (NFR-03)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$id = trim($_POST['id'] ?? '');

$transaksi = null;
if (ctype_digit($id)) {
    $stmt = mysqli_prepare($koneksi, "SELECT id_transaksi, status FROM transaksi WHERE id_transaksi = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $transaksi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

if (!$transaksi) {
    set_flash('gagal', 'Data tidak ditemukan.');
    redirect('index.php');
}

// BR-07: transaksi Aktif tidak bisa dihapus dari modul Transaksi
if ($transaksi['status'] === 'Aktif') {
    set_flash('gagal', 'Gagal: sesi masih berjalan. Hentikan dulu melalui menu Billing.');
    redirect('index.php');
}

$stmt = mysqli_prepare($koneksi, "DELETE FROM transaksi WHERE id_transaksi = ? AND status = 'Selesai'");
mysqli_stmt_bind_param($stmt, 'i', $transaksi['id_transaksi']);

if (mysqli_stmt_execute($stmt)) {
    set_flash('sukses', 'Transaksi ' . no_transaksi($transaksi['id_transaksi']) . ' berhasil dihapus.');
} else {
    set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.'); // NFR-10
}
redirect('index.php');
