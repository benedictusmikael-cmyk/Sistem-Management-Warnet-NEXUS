<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// TODO (Arkan): Ganti blok // DUMMY dengan query daftar pelanggan urut nama A–Z (FR-PLG-01).
// jumlah_kunjungan = jumlah transaksi Selesai (LEFT JOIN ... GROUP BY).
// Search ?cari= pada nama, no_hp, email (FR-PLG-02).

// KONTRAK DATA untuk frontend:
//   $daftar      array baris: id_pelanggan, nama, no_hp, email (bisa NULL),
//                jumlah_kunjungan (int), dibuat_pada (datetime)
//   $cari        string kata kunci (boleh '')
//   $ada_filter  bool true jika cari diisi
//   $jumlah      int jumlah baris hasil search

$daftar = [ // DUMMY
    ['id_pelanggan' => 1, 'nama' => 'Budi Santoso',  'no_hp' => '081234567890', 'email' => 'budi@contoh.com', 'jumlah_kunjungan' => 7, 'dibuat_pada' => '2026-11-20 10:00:00'],
    ['id_pelanggan' => 3, 'nama' => "Rina O'Neil",   'no_hp' => '085711112222', 'email' => null,              'jumlah_kunjungan' => 0, 'dibuat_pada' => '2026-12-10 16:20:00'],
    ['id_pelanggan' => 2, 'nama' => 'Siti Aminah',   'no_hp' => '081298765432', 'email' => 'siti@contoh.com', 'jumlah_kunjungan' => 4, 'dibuat_pada' => '2026-11-25 13:45:00'],
];
$cari       = '';    // DUMMY
$ada_filter = false; // DUMMY
$jumlah     = 3;     // DUMMY

$judul = 'Data Pelanggan';
$menu  = 'pelanggan';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-kepala">
    <div>
        <h2>Daftar pelanggan member</h2>
        <p>Pelanggan tanpa data tetap bisa main sebagai Umum.</p>
    </div>
    <a href="<?= $base ?>pelanggan/tambah.php" class="btn btn-utama">Tambah Pelanggan</a>
</div>

<div class="kartu">
    <!-- FR-PLG-02: search nama, no. HP, email -->
    <form method="get" action="<?= $base ?>pelanggan/index.php" class="bilah-alat">
        <input class="input cari" type="text" name="cari" value="<?= e($cari) ?>" placeholder="Cari nama, no. HP, atau email">
        <button type="submit" class="btn btn-utama">Cari</button>
        <a href="<?= $base ?>pelanggan/index.php" class="btn">Reset</a>
    </form>

    <div class="kartu-isi tanpa-padding">
        <?php if ($ada_filter): ?>
            <p class="teks-redup">Ditemukan <?= e($jumlah) ?> data.</p>
        <?php endif; ?>

        <?php if (empty($daftar)): ?>
            <div class="kosong">
                <?php if ($cari !== ''): ?>
                    Data dengan kata kunci "<?= e($cari) ?>" tidak ditemukan.
                <?php else: ?>
                    Belum ada data.
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="tabel-bungkus">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>No. HP</th>
                            <th>Email</th>
                            <th>Jumlah Kunjungan</th>
                            <th>Tanggal Daftar</th>
                            <th class="aksi">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; ?>
                        <?php foreach ($daftar as $plg): ?>
                            <?php $pesan_hapus = 'Hapus pelanggan ' . $plg['nama'] . '? Riwayat transaksinya akan tetap ada sebagai pelanggan Umum.'; ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><strong><?= e($plg['nama']) ?></strong></td>
                                <td><?= e($plg['no_hp']) ?></td>
                                <td><?= e($plg['email'] ?? '-') ?></td>
                                <td><?= e($plg['jumlah_kunjungan']) ?></td>
                                <td><?= e(tgl($plg['dibuat_pada'])) ?></td>
                                <td class="aksi">
                                    <a href="<?= $base ?>pelanggan/detail.php?id=<?= e($plg['id_pelanggan']) ?>" class="btn btn-kecil">Detail</a>
                                    <a href="<?= $base ?>pelanggan/edit.php?id=<?= e($plg['id_pelanggan']) ?>" class="btn btn-kecil">Edit</a>
                                    <form method="post" action="<?= $base ?>pelanggan/hapus.php"
                                          onsubmit="return confirm(<?= e(json_encode($pesan_hapus)) ?>)">
                                        <input type="hidden" name="id" value="<?= e($plg['id_pelanggan']) ?>">
                                        <button type="submit" class="btn btn-bahaya btn-kecil">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require $base . 'layout/footer.php'; ?>
