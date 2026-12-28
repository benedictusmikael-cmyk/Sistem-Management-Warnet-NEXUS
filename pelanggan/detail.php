<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// TODO (Arkan): Validasi ?id= (tidak valid → 'Data tidak ditemukan.'). Ambil data pelanggan,
// total kunjungan/menit/pembayaran dari transaksi Selesai, sesi Aktif (jika ada),
// dan riwayat transaksi Selesai urut terbaru (FR-PLG-06).

// KONTRAK DATA untuk frontend:
//   $pelanggan        array: id_pelanggan, nama, no_hp, email (bisa NULL),
//                     alamat (bisa NULL), dibuat_pada (datetime)
//   $total_kunjungan  int jumlah transaksi Selesai
//   $total_menit      int jumlah durasi_menit transaksi Selesai
//   $total_bayar      int jumlah total transaksi Selesai
//   $sesi_aktif       null jika tidak sedang main, atau array: kode_komputer,
//                     jam_mulai (string 'HH:MM', mis. DATE_FORMAT(waktu_mulai, '%H:%i'))
//   $riwayat          array baris: id_transaksi, waktu_selesai, kode_komputer,
//                     nama_paket, durasi_menit, total

$pelanggan = [ // DUMMY
    'id_pelanggan' => 1,
    'nama'         => 'Budi Santoso',
    'no_hp'        => '081234567890',
    'email'        => 'budi@contoh.com',
    'alamat'       => null,
    'dibuat_pada'  => '2026-11-20 10:00:00',
];
$total_kunjungan = 2;     // DUMMY
$total_menit     = 367;   // DUMMY
$total_bayar     = 33000; // DUMMY
$sesi_aktif      = ['kode_komputer' => 'PC-02', 'jam_mulai' => '11:35']; // DUMMY
$riwayat = [ // DUMMY
    ['id_transaksi' => 11, 'waktu_selesai' => '2026-12-17 12:15:00', 'kode_komputer' => 'PC-09', 'nama_paket' => 'Paket VIP 3 Jam',     'durasi_menit' => 175, 'total' => 18000],
    ['id_transaksi' => 7,  'waktu_selesai' => '2026-12-12 19:40:00', 'kode_komputer' => 'PC-04', 'nama_paket' => 'Paket Reguler 3 Jam', 'durasi_menit' => 192, 'total' => 15000],
];

$judul = 'Detail Pelanggan';
$menu  = 'pelanggan';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-kepala">
    <div>
        <h2><?= e($pelanggan['nama']) ?></h2>
        <p>Terdaftar sejak <?= e(tgl($pelanggan['dibuat_pada'])) ?></p>
    </div>
    <div>
        <a href="<?= $base ?>pelanggan/edit.php?id=<?= e($pelanggan['id_pelanggan']) ?>" class="btn btn-utama">Edit</a>
        <a href="<?= $base ?>pelanggan/index.php" class="btn">Kembali</a>
    </div>
</div>

<?php if ($sesi_aktif !== null): ?>
    <div class="info-kotak">
        Sedang bermain di <?= e($sesi_aktif['kode_komputer']) ?> sejak <?= e($sesi_aktif['jam_mulai']) ?>
    </div>
<?php endif; ?>

<div class="grid-statistik">
    <div class="statistik sorot">
        <div class="label">Total Kunjungan</div>
        <div class="nilai"><?= e($total_kunjungan) ?></div>
    </div>
    <div class="statistik aksen">
        <div class="label">Total Jam Main</div>
        <div class="nilai sedang"><?= e(durasi($total_menit)) ?></div>
    </div>
    <div class="statistik hijau">
        <div class="label">Total Pembayaran</div>
        <div class="nilai sedang"><?= e(rupiah($total_bayar)) ?></div>
    </div>
</div>

<div class="grid-dua">
    <div class="kartu">
        <div class="kartu-kepala"><h2>Data Pelanggan</h2></div>
        <div class="kartu-isi">
            <table class="tabel-detail">
                <tr><th>Nama</th><td><?= e($pelanggan['nama']) ?></td></tr>
                <tr><th>No. HP</th><td><?= e($pelanggan['no_hp']) ?></td></tr>
                <tr><th>Email</th><td><?= e($pelanggan['email'] ?? '-') ?></td></tr>
                <tr><th>Alamat</th><td><?= e($pelanggan['alamat'] ?? '-') ?></td></tr>
                <tr><th>Tanggal Daftar</th><td><?= e(tgl($pelanggan['dibuat_pada'])) ?></td></tr>
            </table>
        </div>
    </div>

    <div class="kartu">
        <div class="kartu-kepala"><h2>Riwayat Main</h2></div>
        <div class="kartu-isi tanpa-padding">
            <?php if (empty($riwayat)): ?>
                <div class="kosong">Belum ada data.</div>
            <?php else: ?>
                <div class="tabel-bungkus">
                    <table class="tabel">
                        <thead>
                            <tr>
                                <th>No. Transaksi</th>
                                <th>Tanggal</th>
                                <th>Komputer</th>
                                <th>Paket</th>
                                <th>Durasi</th>
                                <th class="rata-kanan">Total</th>
                                <th class="aksi">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($riwayat as $trx): ?>
                                <tr>
                                    <td><?= e(no_transaksi($trx['id_transaksi'])) ?></td>
                                    <td><?= e(tgl($trx['waktu_selesai'])) ?></td>
                                    <td><?= e($trx['kode_komputer']) ?></td>
                                    <td><?= e($trx['nama_paket']) ?></td>
                                    <td><?= e(durasi($trx['durasi_menit'])) ?></td>
                                    <td class="rata-kanan angka"><?= e(rupiah($trx['total'])) ?></td>
                                    <td class="aksi">
                                        <a href="<?= $base ?>transaksi/struk.php?id=<?= e($trx['id_transaksi']) ?>" class="btn btn-kecil">Struk</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require $base . 'layout/footer.php'; ?>
