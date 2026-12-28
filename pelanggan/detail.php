<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// ----- 1. Ambil data pelanggan (?id=) -----
$id = trim($_GET['id'] ?? '');

$pelanggan = null;
if (ctype_digit($id)) {
    $stmt = mysqli_prepare($koneksi,
        "SELECT id_pelanggan, nama, no_hp, email, alamat, dibuat_pada FROM pelanggan WHERE id_pelanggan = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $pelanggan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

if (!$pelanggan) {
    set_flash('gagal', 'Data tidak ditemukan.');
    redirect('index.php');
}

$id_pelanggan = (int) $pelanggan['id_pelanggan'];

// ----- 2. Total kunjungan, jam main, pembayaran (FR-PLG-06) -----
// Hanya transaksi Selesai. COALESCE: SUM bernilai NULL jika belum pernah main, diganti 0.
$stmt = mysqli_prepare($koneksi,
    "SELECT COUNT(*) AS kunjungan,
            COALESCE(SUM(durasi_menit), 0) AS menit,
            COALESCE(SUM(total), 0)        AS bayar
     FROM transaksi
     WHERE id_pelanggan = ? AND status = 'Selesai'");
mysqli_stmt_bind_param($stmt, 'i', $id_pelanggan);
mysqli_stmt_execute($stmt);
$ringkas = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$total_kunjungan = (int) $ringkas['kunjungan'];
$total_menit     = (int) $ringkas['menit'];
$total_bayar     = (int) $ringkas['bayar'];

// ----- 3. Sesi yang sedang berjalan (jika ada) -----
// Teks "Sedang bermain di PC-xx sejak 14:30"; jam diformat langsung di MySQL.
$stmt = mysqli_prepare($koneksi,
    "SELECT k.kode_komputer, DATE_FORMAT(t.waktu_mulai, '%H:%i') AS jam_mulai
     FROM transaksi t
     JOIN komputer k ON k.id_komputer = t.id_komputer
     WHERE t.id_pelanggan = ? AND t.status = 'Aktif'
     LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id_pelanggan);
mysqli_stmt_execute($stmt);
$sesi_aktif = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)); // null jika tidak sedang main

// ----- 4. Riwayat transaksi Selesai, urut terbaru -----
$stmt = mysqli_prepare($koneksi,
    "SELECT t.id_transaksi, t.waktu_selesai, k.kode_komputer, p.nama_paket, t.durasi_menit, t.total
     FROM transaksi t
     JOIN komputer k ON k.id_komputer = t.id_komputer
     JOIN paket p    ON p.id_paket    = t.id_paket
     WHERE t.id_pelanggan = ? AND t.status = 'Selesai'
     ORDER BY t.waktu_selesai DESC");
mysqli_stmt_bind_param($stmt, 'i', $id_pelanggan);
mysqli_stmt_execute($stmt);
$riwayat = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// KONTRAK DATA untuk frontend:
//   $pelanggan        array: id_pelanggan, nama, no_hp, email (bisa NULL),
//                     alamat (bisa NULL), dibuat_pada (datetime)
//   $total_kunjungan  int jumlah transaksi Selesai
//   $total_menit      int jumlah durasi_menit transaksi Selesai
//   $total_bayar      int jumlah total transaksi Selesai
//   $sesi_aktif       null jika tidak sedang main, atau array: kode_komputer,
//                     jam_mulai (string 'HH:MM')
//   $riwayat          array baris: id_transaksi, waktu_selesai, kode_komputer,
//                     nama_paket, durasi_menit, total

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
