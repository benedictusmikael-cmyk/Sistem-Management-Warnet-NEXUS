<?php
// Proses logout operator (hanya menerima POST, pola Post/Redirect/Get).
$base = '';
require $base . 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (sudah_login()) {
        redirect($base . 'index.php');
    }
    redirect($base . 'login.php');
}

// 1. Hapus seluruh data session
$_SESSION = [];

// 2. Hapus cookie session di browser jika digunakan
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// 3. Hancurkan session di server
session_destroy();

// 4. Mulai session baru hanya untuk menampilkan flash message di halaman login
session_start();
session_regenerate_id(true);
set_flash('sukses', 'Anda berhasil logout.');

// 5. Redirect ke halaman login
redirect($base . 'login.php');
