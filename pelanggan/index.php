<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// ----- 1. Baca kata kunci search dari URL (FR-PLG-02) -----
$cari = trim($_GET['cari'] ?? '');
$like = '%' . $cari . '%';

// ----- 2. Daftar pelanggan (FR-PLG-01) -----
// LEFT JOIN supaya pelanggan yang belum pernah main tetap tampil (kunjungan 0).
// Syarat status 'Selesai' ditulis di ON, bukan di WHERE: jika ditulis di WHERE,
// pelanggan tanpa transaksi ikut terbuang.
// Search memakai pola "(? = '' OR ...)" seperti query 6.2 docs/02.
$stmt = mysqli_prepare($koneksi,
    "SELECT pl.id_pelanggan, pl.nama, pl.no_hp, pl.email, pl.dibuat_pada,
            COUNT(t.id_transaksi) AS jumlah_kunjungan
     FROM pelanggan pl
     LEFT JOIN transaksi t ON t.id_pelanggan = pl.id_pelanggan AND t.status = 'Selesai'
     WHERE (? = '' OR pl.nama LIKE ? OR pl.no_hp LIKE ? OR pl.email LIKE ?)
     GROUP BY pl.id_pelanggan, pl.nama, pl.no_hp, pl.email, pl.dibuat_pada
     ORDER BY pl.nama");
mysqli_stmt_bind_param($stmt, 'ssss', $cari, $like, $like, $like);

$daftar = [];
if (mysqli_stmt_execute($stmt)) {
    $daftar = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
} else {
    set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.'); // NFR-10
}

$ada_filter = $cari !== '';
$jumlah     = count($daftar);

// KONTRAK DATA untuk frontend:
//   $daftar      array baris: id_pelanggan, nama, no_hp, email (bisa NULL),
//                jumlah_kunjungan (int), dibuat_pada (datetime)
//   $cari        string kata kunci (boleh '')
//   $ada_filter  bool true jika cari diisi
//   $jumlah      int jumlah baris hasil search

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
