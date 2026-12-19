<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';

// TODO (Shamas): Validasi id transaksi Selesai (FR-TRX-05), ambil detail transaksi (JOIN komputer,
// paket, LEFT JOIN pelanggan) dan profil warnet dari ambil_pengaturan($koneksi).
// Halaman struk tidak memakai layout/header.php maupun layout/footer.php (FR-UMM-01).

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

$pengaturan = [ // DUMMY
    'nama_warnet' => 'NEXUS Net Gaming',
    'alamat'      => 'Jl. Merdeka No. 12, Jakarta',
    'no_telepon'  => '0215551234',
    'pesan_struk' => 'Terima kasih, selamat bermain lagi!',
];

$transaksi = [ // DUMMY
    'id_transaksi'       => 12,
    'kode_komputer'      => 'PC-03',
    'tipe_komputer'      => 'Reguler',
    'nama_pelanggan'     => 'Umum',
    'nama_paket'         => 'Paket Reguler 3 Jam',
    'jenis_paket'        => 'Paket',
    'harga_paket'        => 15000,
    'durasi_paket_menit' => 180,
    'tarif_lebih'        => 6000,
    'waktu_mulai'        => '2026-12-17 11:18:00',
    'waktu_selesai'      => '2026-12-17 14:30:00',
    'durasi_menit'       => 192,
    'menit_tagih'        => 195,
    'biaya_tambahan'     => 1500,
    'subtotal'           => 16500,
    'diskon'             => 0,
    'total'              => 16500,
    'metode_bayar'       => 'QRIS',
];

$nomor_trx = no_transaksi($transaksi['id_transaksi']);
$judul     = 'Struk ' . $nomor_trx;
// ================= FRONTEND =================
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul . ' – ' . $pengaturan['nama_warnet']) ?></title>
    <link rel="stylesheet" href="<?= $base ?>assets/style.css">
</head>
<body class="halaman-struk">

    <div class="struk-notifikasi tanpa-cetak">
        <?php tampil_flash(); ?>
    </div>

    <div class="struk">
        <div class="struk-header">
            <h1 class="struk-nama"><?= e($pengaturan['nama_warnet']) ?></h1>
            <p class="struk-alamat"><?= e($pengaturan['alamat']) ?></p>
            <p class="struk-telepon">Telp: <?= e($pengaturan['no_telepon']) ?></p>
        </div>

        <hr class="struk-garis">

        <table class="struk-tabel">
            <tbody>
                <tr>
                    <td>No. Transaksi</td>
                    <td class="teks-kanan"><?= e($nomor_trx) ?></td>
                </tr>
                <tr>
                    <td>Komputer</td>
                    <td class="teks-kanan"><?= e($transaksi['kode_komputer'] . ' (' . $transaksi['tipe_komputer'] . ')') ?></td>
                </tr>
                <tr>
                    <td>Pelanggan</td>
                    <td class="teks-kanan"><?= e($transaksi['nama_pelanggan']) ?></td>
                </tr>
                <tr>
                    <td>Paket</td>
                    <td class="teks-kanan"><?= e($transaksi['nama_paket']) ?></td>
                </tr>
                <tr>
                    <td>Mulai</td>
                    <td class="teks-kanan"><?= e(tgl($transaksi['waktu_mulai'])) ?></td>
                </tr>
                <tr>
                    <td>Selesai</td>
                    <td class="teks-kanan"><?= e(tgl($transaksi['waktu_selesai'])) ?></td>
                </tr>
                <tr>
                    <td>Durasi</td>
                    <td class="teks-kanan"><?= e(durasi($transaksi['durasi_menit'])) ?></td>
                </tr>
            </tbody>
        </table>

        <hr class="struk-garis">

        <table class="struk-tabel">
            <tbody>
                <?php if ($transaksi['jenis_paket'] === 'Per Jam'): ?>
                    <tr>
                        <td>
                            Pemakaian<br>
                            <span class="struk-sub"><?= e((string) $transaksi['menit_tagih']) ?> mnt &times; <?= e(rupiah($transaksi['harga_paket'])) ?>/jam</span>
                        </td>
                        <td class="teks-kanan"><?= e(rupiah($transaksi['subtotal'])) ?></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td>
                            Harga Paket<br>
                            <span class="struk-sub"><?= e(durasi($transaksi['durasi_paket_menit'])) ?></span>
                        </td>
                        <td class="teks-kanan"><?= e(rupiah($transaksi['harga_paket'])) ?></td>
                    </tr>
                    <?php if ($transaksi['biaya_tambahan'] > 0): ?>
                        <tr>
                            <td>
                                Kelebihan Waktu
                                <?php if ($transaksi['tarif_lebih'] !== null): ?>
                                    <br><span class="struk-sub">Tarif <?= e(rupiah($transaksi['tarif_lebih'])) ?>/jam</span>
                                <?php endif; ?>
                            </td>
                            <td class="teks-kanan"><?= e(rupiah($transaksi['biaya_tambahan'])) ?></td>
                        </tr>
                    <?php endif; ?>
                <?php endif; ?>

                <tr>
                    <td>Subtotal</td>
                    <td class="teks-kanan"><?= e(rupiah($transaksi['subtotal'])) ?></td>
                </tr>

                <?php if ($transaksi['diskon'] > 0): ?>
                    <tr>
                        <td>Diskon Member</td>
                        <td class="teks-kanan">- <?= e(rupiah($transaksi['diskon'])) ?></td>
                    </tr>
                <?php endif; ?>

                <tr class="struk-total">
                    <td><strong>TOTAL</strong></td>
                    <td class="teks-kanan"><strong><?= e(rupiah($transaksi['total'])) ?></strong></td>
                </tr>
                <tr>
                    <td>Metode Bayar</td>
                    <td class="teks-kanan"><?= e($transaksi['metode_bayar']) ?></td>
                </tr>
            </tbody>
        </table>

        <?php if (!empty($pengaturan['pesan_struk'])): ?>
            <hr class="struk-garis">
            <p class="struk-pesan"><?= e($pengaturan['pesan_struk']) ?></p>
        <?php endif; ?>
    </div>

    <div class="struk-aksi tanpa-cetak">
        <button type="button" class="tombol tombol-utama" onclick="window.print()">Cetak</button>
        <a href="<?= $base ?>transaksi/index.php" class="tombol tombol-sekunder">Kembali ke Transaksi</a>
        <a href="<?= $base ?>billing/index.php" class="tombol tombol-sekunder">Kembali ke Billing</a>
    </div>

</body>
</html>
