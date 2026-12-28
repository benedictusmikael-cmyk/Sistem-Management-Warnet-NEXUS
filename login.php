<?php
// ================= BACKEND =================
$base = '';
require $base . 'koneksi.php';

// Jika sudah login, langsung arahkan ke dashboard
if (sudah_login()) {
    redirect($base . 'index.php');
}

// KONTRAK DATA untuk frontend:
//   $nama_warnet  string nama warnet dari tabel pengaturan
//   $pesan_error  string pesan error umum login ('' jika tidak ada)
//   $error        array pesan error per field ('username', 'password')
//   $old          array isian lama ('username' saja; password tidak pernah diisi ulang)

$profil_warnet = ambil_pengaturan($koneksi);
$nama_warnet   = $profil_warnet['nama_warnet'];
$pesan_error   = '';
$error         = [];
$old           = ['username' => ''];

// Proses form login (hanya POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $old['username'] = $username;

    // Validasi sisi server
    if ($username === '') {
        $error['username'] = 'Username wajib diisi.';
    }
    if ($password === '') {
        $error['password'] = 'Password wajib diisi.';
    }

    // Jika input lengkap, cek akun di database memakai prepared statement
    if (empty($error)) {
        $sql  = 'SELECT id_pengguna, username, password, nama_lengkap FROM pengguna WHERE username = ? LIMIT 1';
        $stmt = mysqli_prepare($koneksi, $sql);

        if (!$stmt) {
            $pesan_error = 'Terjadi kesalahan pada database. Silakan coba lagi.';
        } else {
            mysqli_stmt_bind_param($stmt, 's', $username);
            $berhasil_eksekusi = mysqli_stmt_execute($stmt);

            if (!$berhasil_eksekusi) {
                $pesan_error = 'Terjadi kesalahan pada database. Silakan coba lagi.';
            } else {
                $hasil    = mysqli_stmt_get_result($stmt);
                $pengguna = $hasil ? mysqli_fetch_assoc($hasil) : null;

                // Verifikasi password hash; jangan bocorkan apakah username atau password yang salah
                if ($pengguna && password_verify($password, $pengguna['password'])) {
                    session_regenerate_id(true);

                    $_SESSION['id_pengguna']  = (int) $pengguna['id_pengguna'];
                    $_SESSION['username']     = $pengguna['username'];
                    $_SESSION['nama_lengkap'] = $pengguna['nama_lengkap'];

                    mysqli_stmt_close($stmt);

                    set_flash('sukses', 'Selamat datang, ' . $pengguna['nama_lengkap'] . '.');
                    redirect($base . 'index.php');
                } else {
                    $pesan_error = 'Username atau password salah.';
                }
            }

            mysqli_stmt_close($stmt);
        }
    }
}
// ================= FRONTEND =================
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login – <?= e($nama_warnet) ?></title>
    <link rel="stylesheet" href="<?= $base ?>src/output.css">
    <link rel="stylesheet" href="<?= $base ?>assets/style.css">
</head>
<body style="background: var(--abu-kartu);">
<main style="min-height: 100vh; display: grid; place-items: center; padding: 1.5rem;">
    <div style="width: 100%; max-width: 420px;">
        <div class="kartu" style="margin-bottom: 0;">
            <div class="kartu-isi">
                <div style="display: flex; align-items: center; gap: .75rem; margin-bottom: 1.5rem;">
                    <span class="brand-tanda" style="width: 40px; height: 40px; font-size: 1.15rem;">N</span>
                    <div>
                        <h1 style="font-size: 1.35rem; margin: 0;"><?= e($nama_warnet) ?></h1>
                        <p class="teks-redup" style="margin: 0; font-size: .85rem;">Masuk ke Sistem Billing Warnet</p>
                    </div>
                </div>

                <?php tampil_flash(); ?>

                <?php if ($pesan_error !== ''): ?>
                    <div class="flash flash-gagal" role="alert"><?= e($pesan_error) ?></div>
                <?php endif; ?>

                <form method="post" action="login.php" novalidate>
                    <div style="margin-bottom: 1rem;">
                        <label class="label" for="username">Username <span class="wajib">*</span></label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            class="input <?= isset($error['username']) ? 'salah' : '' ?>"
                            value="<?= e($old['username']) ?>"
                            maxlength="50"
                            autocomplete="username"
                            autofocus
                            required
                        >
                        <?php if (isset($error['username'])): ?>
                            <div class="pesan-salah"><?= e($error['username']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div style="margin-bottom: 1.25rem;">
                        <label class="label" for="password">Password <span class="wajib">*</span></label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="input <?= isset($error['password']) ? 'salah' : '' ?>"
                            autocomplete="current-password"
                            required
                        >
                        <?php if (isset($error['password'])): ?>
                            <div class="pesan-salah"><?= e($error['password']) ?></div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-utama" style="width: 100%; padding: .7rem 1.2rem;">
                        Masuk
                    </button>
                </form>
            </div>
        </div>

        <p class="teks-redup rata-tengah" style="margin-top: 1rem; font-size: .8rem;">
            &copy; <?= date('Y') ?> <?= e($nama_warnet) ?> &middot; Sistem Billing Warnet
        </p>
    </div>
</main>
</body>
</html>
