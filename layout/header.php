<?php


// --- 1. Awalan path relatif ke akar aplikasi --------------------------------
$akar_app   = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
$folder_ini = str_replace('\\', '/', (string) realpath(dirname($_SERVER['SCRIPT_FILENAME'])));
$sisa_path  = trim(substr($folder_ini, strlen($akar_app)), '/');
$ke_root    = ($sisa_path === '') ? '' : str_repeat('../', substr_count($sisa_path, '/') + 1);

// --- 2. Nama warnet dari tabel pengaturan -----------------------------------
// Sesuaikan dengan fungsi buatan Arkan. Jika belum ada, tampil "NEXUS".
$nama_warnet = 'NEXUS';
if (function_exists('get_pengaturan')) {
    $nilai = get_pengaturan('nama_warnet');
    if (!empty($nilai)) { $nama_warnet = $nilai; }
} elseif (!empty($pengaturan['nama_warnet'])) {
    $nama_warnet = $pengaturan['nama_warnet'];
}

// --- 3. Daftar menu (8 menu): kunci => [label, file tujuan, isi ikon SVG] ---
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

// --- 4. Penanda menu aktif ---------------------------------------------------
if (empty($menu_aktif)) {
    $folder_modul = ($sisa_path === '') ? '' : explode('/', $sisa_path)[0];
    $menu_aktif   = isset($daftar_menu[$folder_modul]) ? $folder_modul : 'dashboard';
}

// --- 5. Judul halaman --------------------------------------------------------
$judul_halaman = $judul_halaman ?? $daftar_menu[$menu_aktif][0];
$e = function ($teks) { return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8'); };
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($judul_halaman) ?> - <?= $e($nama_warnet) ?></title>
    <link rel="stylesheet" href="<?= $e($ke_root) ?>assets/style.css">
</head>
<body>
<div class="app">

    <aside class="sidebar" aria-label="Menu utama">
        <a class="sidebar-brand" href="<?= $e($ke_root) ?>index.php">
            <span class="brand-tanda" aria-hidden="true">N</span>
            <span class="brand-nama"><?= $e($nama_warnet) ?>
                <span class="brand-sub">Sistem billing warnet</span>
            </span>
        </a>

        <ul class="sidebar-nav">
            <?php foreach ($daftar_menu as $kunci => $menu): ?>
                <li>
                    <a href="<?= $e($ke_root . $menu[1]) ?>"
                       class="<?= $kunci === $menu_aktif ? 'aktif' : '' ?>"
                       <?= $kunci === $menu_aktif ? 'aria-current="page"' : '' ?>>
                        <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><?= $menu[2] ?></svg>
                        <span><?= $e($menu[0]) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </aside>

    <div class="app-body">
        <header class="topbar">
            <h1 class="topbar-judul"><?= $e($judul_halaman) ?></h1>
            <span class="topbar-info"><?= $e(date('d/m/Y')) ?></span>
        </header>

        <main class="konten">
            <?php
            // Notifikasi hasil aksi sebelumnya; fungsi dibuat oleh backend (Arkan).
            if (function_exists('tampil_flash')) { tampil_flash(); }
            ?>