<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($base . 'komputer/index.php');
}

$id_komputer = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id_komputer || $id_komputer < 1) {
    set_flash('gagal', 'Data tidak ditemukan.');
    redirect($base . 'komputer/index.php');
}

$stmt = mysqli_prepare($koneksi, 'SELECT id_komputer, kode_komputer, kondisi FROM komputer WHERE id_komputer = ?');
if (!$stmt) {
    set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.');
    redirect($base . 'komputer/index.php');
}
mysqli_stmt_bind_param($stmt, 'i', $id_komputer);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.');
    redirect($base . 'komputer/index.php');
}
$result = mysqli_stmt_get_result($stmt);
$komputer = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if (!$komputer) {
    set_flash('gagal', 'Data tidak ditemukan.');
    redirect($base . 'komputer/index.php');
}

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT id_transaksi FROM transaksi WHERE id_komputer = ? AND status = 'Aktif' LIMIT 1"
);
if (!$stmt) {
    set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.');
    redirect($base . 'komputer/index.php');
}
mysqli_stmt_bind_param($stmt, 'i', $id_komputer);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.');
    redirect($base . 'komputer/index.php');
}
$result = mysqli_stmt_get_result($stmt);
if ($result && mysqli_num_rows($result) > 0) {
    mysqli_stmt_close($stmt);
    set_flash('gagal', 'Gagal menghapus: ' . $komputer['kode_komputer'] . ' sedang dipakai.');
    redirect($base . 'komputer/index.php');
}
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($koneksi, 'SELECT COUNT(*) AS jumlah FROM transaksi WHERE id_komputer = ?');
if (!$stmt) {
    set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.');
    redirect($base . 'komputer/index.php');
}
mysqli_stmt_bind_param($stmt, 'i', $id_komputer);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.');
    redirect($base . 'komputer/index.php');
}
$result = mysqli_stmt_get_result($stmt);
$riwayat = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if ($riwayat && (int) $riwayat['jumlah'] > 0) {
    set_flash(
        'gagal',
        'Gagal menghapus: ' . $komputer['kode_komputer'] . ' memiliki riwayat transaksi. Ubah kondisinya menjadi Perbaikan.'
    );
    redirect($base . 'komputer/index.php');
}

$stmt = mysqli_prepare($koneksi, 'DELETE FROM komputer WHERE id_komputer = ?');
if (!$stmt) {
    set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.');
    redirect($base . 'komputer/index.php');
}
mysqli_stmt_bind_param($stmt, 'i', $id_komputer);
if (mysqli_stmt_execute($stmt)) {
    set_flash('sukses', 'Komputer ' . $komputer['kode_komputer'] . ' berhasil dihapus.');
    mysqli_stmt_close($stmt);
    redirect($base . 'komputer/index.php');
}
mysqli_stmt_close($stmt);
set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.');
redirect($base . 'komputer/index.php');