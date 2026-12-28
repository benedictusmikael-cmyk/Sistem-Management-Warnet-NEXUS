<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// FR-TRX-05: struk hanya untuk transaksi Selesai.
// Halaman struk tidak memakai layout/header.php maupun layout/footer.php (FR-UMM-01).
$id = trim($_GET['id'] ?? '');

$transaksi = null;
if (ctype_digit($id)) {
    $stmt = mysqli_prepare($koneksi,
        "SELECT t.id_transaksi, k.kode_komputer, k.tipe AS tipe_komputer,
                COALESCE(pl.nama, 'Umum') AS nama_pelanggan,
                p.nama_paket, p.jenis AS jenis_paket,
                t.harga_paket, t.durasi_paket_menit, t.tarif_lebih,
                t.waktu_mulai, t.waktu_selesai, t.durasi_menit, t.menit_tagih,
                t.biaya_tambahan, t.subtotal, t.diskon, t.total, t.metode_bayar
         FROM transaksi t
         JOIN komputer k        ON k.id_komputer   = t.id_komputer
         JOIN paket p           ON p.id_paket      = t.id_paket
         LEFT JOIN pelanggan pl ON pl.id_pelanggan = t.id_pelanggan
         WHERE t.id_transaksi = ? AND t.status = 'Selesai'");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $transaksi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

if (!$transaksi) {
    set_flash('gagal', 'Data tidak ditemukan.');
    redirect('index.php');
}

// Profil warnet untuk kepala struk
$pengaturan = ambil_pengaturan($koneksi);

// KONTRAK DATA untuk frontend:
//   $pengaturan array baris tabel pengaturan:
//               - nama_warnet (string)
//               - alamat      (string)
//               - no_telepon  (string)
//               - pesan_struk (string|null)
//   $transaksi  array data transaksi Selesai:
//               - id_transaksi       (int)
//               - kode_komputer      (string)
//               - tipe_komputer      (string)
//               - nama_pelanggan     (string, nama member atau 'Umum')
//               - nama_paket         (string)
//               - jenis_paket        (string, 'Per Jam'|'Paket')
//               - harga_paket        (int, snapshot)
//               - durasi_paket_menit (int, snapshot)
//               - tarif_lebih        (int|null, snapshot)
//               - waktu_mulai        (string datetime)
//               - waktu_selesai      (string datetime)
//               - durasi_menit       (int)
//               - menit_tagih        (int)
//               - biaya_tambahan     (int)
//               - subtotal           (int)
//               - diskon             (int)
//               - total              (int)
//               - metode_bayar       (string, 'Tunai'|'QRIS'|'Transfer')

$nomor_trx = no_transaksi($transaksi['id_transaksi']);
$judul     = 'Struk ' . $nomor_trx;
// ================= FRONTEND =================
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> – <?= e($pengaturan['nama_warnet']) ?></title>
    <!-- Tailwind (hasil build src/input.css) dimuat dulu, lalu style.css -->
    <link rel="stylesheet" href="<?= $base ?>src/output.css">
    <link rel="stylesheet" href="<?= $base ?>assets/style.css">
</head>
<!-- Struk tanpa sidebar, lebar ±80 mm (FR-TRX-05). Saat dicetak hanya kotak .struk yang tampil. -->
<body class="halaman-struk">

    <div class="struk-flash no-print">
        <?php tampil_flash(); ?>
    </div>

    <div class="struk">
        <h1><?= e($pengaturan['nama_warnet']) ?></h1>
        <p class="tengah kecil"><?= e($pengaturan['alamat']) ?></p>
        <p class="tengah kecil">Telp. <?= e($pengaturan['no_telepon']) ?></p>

        <div class="garis"></div>
        <div class="struk-baris"><span>No.</span><span><?= e($nomor_trx) ?></span></div>
        <div class="struk-baris"><span>Komputer</span><span><?= e($transaksi['kode_komputer'] . ' (' . $transaksi['tipe_komputer'] . ')') ?></span></div>
        <div class="struk-baris"><span>Pelanggan</span><span><?= e($transaksi['nama_pelanggan']) ?></span></div>
        <div class="struk-baris"><span>Paket</span><span><?= e($transaksi['nama_paket']) ?></span></div>
        <div class="struk-baris"><span>Mulai</span><span><?= e(tgl($transaksi['waktu_mulai'])) ?></span></div>
        <div class="struk-baris"><span>Selesai</span><span><?= e(tgl($transaksi['waktu_selesai'])) ?></span></div>
        <div class="struk-baris"><span>Durasi</span><span><?= e(durasi($transaksi['durasi_menit'])) ?></span></div>

        <div class="garis"></div>
        <?php if ($transaksi['jenis_paket'] === 'Per Jam'): ?>
            <!-- Per Jam: menit ditagih × tarif -->
            <div class="struk-baris">
                <span><?= e($transaksi['menit_tagih']) ?> mnt × <?= e(rupiah($transaksi['harga_paket'])) ?>/jam</span>
                <span><?= e(rupiah($transaksi['subtotal'])) ?></span>
            </div>
        <?php else: ?>
            <!-- Paket: harga paket + kelebihan waktu -->
            <div class="struk-baris">
                <span>Harga paket (<?= e(durasi($transaksi['durasi_paket_menit'])) ?>)</span>
                <span><?= e(rupiah($transaksi['harga_paket'])) ?></span>
            </div>
            <?php if ($transaksi['biaya_tambahan'] > 0): ?>
                <div class="struk-baris">
                    <span>Kelebihan waktu (<?= e(rupiah($transaksi['tarif_lebih'])) ?>/jam)</span>
                    <span><?= e(rupiah($transaksi['biaya_tambahan'])) ?></span>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="garis"></div>
        <div class="struk-baris"><span>Subtotal</span><span><?= e(rupiah($transaksi['subtotal'])) ?></span></div>
        <?php if ($transaksi['diskon'] > 0): ?>
            <div class="struk-baris"><span>Diskon member</span><span>- <?= e(rupiah($transaksi['diskon'])) ?></span></div>
        <?php endif; ?>
        <div class="struk-baris total"><span>TOTAL</span><span><?= e(rupiah($transaksi['total'])) ?></span></div>
        <div class="struk-baris"><span>Bayar</span><span><?= e($transaksi['metode_bayar']) ?></span></div>

        <?php if (!empty($pengaturan['pesan_struk'])): ?>
            <div class="garis"></div>
            <p class="tengah"><?= e($pengaturan['pesan_struk']) ?></p>
        <?php endif; ?>
    </div>

    <div class="struk-aksi no-print">
        <button type="button" class="btn btn-utama" onclick="window.print()">Cetak</button>
        <a href="<?= $base ?>transaksi/index.php" class="btn">Kembali</a>
    </div>

</body>
</html>
