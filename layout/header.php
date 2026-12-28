<?php
// Layout atas untuk semua halaman, kecuali struk (FR-UMM-01).
// Variabel yang wajib disiapkan halaman sebelum require file ini:
//   $base   awalan path relatif ('' untuk index.php, '../' untuk modul)
//   $judul  judul halaman, tampil di <title> dan di bagian atas konten
//   $menu   kunci menu aktif: dashboard, billing, komputer, pelanggan,
//           paket, transaksi, laporan, pengaturan

// Nama warnet diambil dari tabel pengaturan (fungsi di fungsi.php)
$profil_warnet = ambil_pengaturan($koneksi);
$nama_warnet   = $profil_warnet['nama_warnet'];

// Daftar 8 menu sidebar: kunci => [label, file tujuan, ikon SVG]
// Ikon berupa teks tetap (bukan input pengguna), jadi dicetak langsung.
$daftar_menu = [
    'dashboard'  => ['Dashboard',  'index.php',            '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>'],
    'billing'    => ['Billing',    'billing/index.php',    '<circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/>'],
    'komputer'   => ['Komputer',   'komputer/index.php',   '<rect x="3" y="4" width="18" height="12" rx="2"/><line x1="8" y1="20" x2="16" y2="20"/><line x1="12" y1="16" x2="12" y2="20"/>'],
    'pelanggan'  => ['Pelanggan',  'pelanggan/index.php',  '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.3c2 .7 3.5 2.7 3.5 5.7"/>'],
    'paket'      => ['Paket',      'paket/index.php',      '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.2"/>'],
    'transaksi'  => ['Transaksi',  'transaksi/index.php',  '<path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2z"/><line x1="8" y1="8" x2="16" y2="8"/><line x1="8" y1="12" x2="16" y2="12"/>'],
    'laporan'    => ['Laporan',    'laporan/index.php',    '<line x1="5" y1="20" x2="5" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="19" y1="20" x2="19" y2="14"/>'],
    'pengaturan' => ['Pengaturan', 'pengaturan/index.php', '<line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="17" x2="20" y2="17"/><circle cx="9" cy="7" r="2.5"/><circle cx="15" cy="17" r="2.5"/>'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> – <?= e($nama_warnet) ?></title>
    <!-- Tailwind (hasil build src/input.css) dimuat dulu, lalu style.css -->
    <link rel="stylesheet" href="<?= $base ?>src/output.css">
    <link rel="stylesheet" href="<?= $base ?>assets/style.css">
</head>
<body>
<div class="app">

    <aside class="sidebar">
        <a class="sidebar-brand" href="<?= $base ?>index.php">
            <span class="brand-tanda">N</span>
            <span class="brand-nama"><?= e($nama_warnet) ?>
                <span class="brand-sub">Sistem billing warnet</span>
            </span>
        </a>

        <ul class="sidebar-nav">
            <?php foreach ($daftar_menu as $kunci_menu => $isi_menu): ?>
                <li>
                    <a href="<?= $base . $isi_menu[1] ?>" class="<?= $kunci_menu === $menu ? 'aktif' : '' ?>">
                        <svg class="ikon" viewBox="0 0 24 24"><?= $isi_menu[2] ?></svg>
                        <span><?= e($isi_menu[0]) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </aside>

    <div class="app-body">
        <header class="topbar">
            <h1 class="topbar-judul"><?= e($judul) ?></h1>
            <div style="display: flex; align-items: center; gap: .6rem;">
                <span class="topbar-info"><?= e(date('d/m/Y')) ?></span>
                <?php if (sudah_login()): ?>
                    <span class="topbar-info"><?= e($_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Operator') ?></span>
                    <form method="post" action="<?= $base ?>logout.php" class="no-print" style="margin: 0;">
                        <button type="submit" class="btn btn-bahaya btn-kecil">Logout</button>
                    </form>
                <?php endif; ?>
            </div>
        </header>

        <main class="konten">
            <?php tampil_flash(); // notifikasi hijau/merah hasil aksi sebelumnya (FR-UMM-02) ?>
