<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';

// ----- 1. Baca filter dari URL (FR-TRX-02) -----
$cari   = trim($_GET['cari'] ?? '');
$dari   = trim($_GET['dari'] ?? '');
$sampai = trim($_GET['sampai'] ?? '');
$metode = trim($_GET['metode'] ?? '');

// Metode di luar Tunai/QRIS/Transfer diabaikan
if (!in_array($metode, ['Tunai', 'QRIS', 'Transfer'], true)) {
    $metode = '';
}

// Validasi tanggal: format YYYY-MM-DD yang benar-benar ada di kalender (checkdate).
// Jika tidak valid, filter tanggal diabaikan dan tampil notifikasi gagal.
$tanggal_valid = true;
foreach ([$dari, $sampai] as $tanggal) {
    if ($tanggal !== '') {
        $bagian = explode('-', $tanggal);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || !checkdate((int) $bagian[1], (int) $bagian[2], (int) $bagian[0])) {
            $tanggal_valid = false;
        }
    }
}
if (!$tanggal_valid) {
    set_flash('gagal', 'Tanggal tidak valid.');
} elseif ($dari !== '' && $sampai !== '' && $dari > $sampai) {
    $tanggal_valid = false;
    set_flash('gagal', 'Tanggal awal tidak boleh setelah tanggal akhir.');
}

// ----- 2. Susun query 6.2 docs/02 sesuai filter yang diisi -----
// BR-07: hanya transaksi Selesai
$sql = "SELECT t.id_transaksi, t.waktu_selesai, t.durasi_menit, t.total, t.metode_bayar,
               k.kode_komputer, p.nama_paket, COALESCE(pl.nama, 'Umum') AS nama_pelanggan
        FROM transaksi t
        JOIN komputer k        ON k.id_komputer   = t.id_komputer
        JOIN paket p           ON p.id_paket      = t.id_paket
        LEFT JOIN pelanggan pl ON pl.id_pelanggan = t.id_pelanggan
        WHERE t.status = 'Selesai'";
$tipe_param = '';
$param      = [];

if ($cari !== '') {
    // No. transaksi bisa ditulis 'TRX-000012' atau '12'
    $id_cari = 0;
    if (preg_match('/^(TRX-)?0*(\d+)$/i', $cari, $cocok)) {
        $id_cari = (int) $cocok[2];
    }
    $sql .= " AND (t.id_transaksi = ? OR k.kode_komputer LIKE ? OR p.nama_paket LIKE ? OR pl.nama LIKE ?)";
    $like = '%' . $cari . '%';
    $tipe_param .= 'isss';
    array_push($param, $id_cari, $like, $like, $like);
}
if ($tanggal_valid && $dari !== '') {
    $sql .= " AND t.waktu_selesai >= ?";
    $tipe_param .= 's';
    $param[] = $dari . ' 00:00:00';
}
if ($tanggal_valid && $sampai !== '') {
    // "< sampai + 1 hari" agar index waktu_selesai tetap terpakai (docs/02 6.2)
    $sql .= " AND t.waktu_selesai < ? + INTERVAL 1 DAY";
    $tipe_param .= 's';
    $param[] = $sampai . ' 00:00:00';
}
if ($metode !== '') {
    $sql .= " AND t.metode_bayar = ?";
    $tipe_param .= 's';
    $param[] = $metode;
}
$sql .= " ORDER BY t.waktu_selesai DESC";

$stmt = mysqli_prepare($koneksi, $sql);
if ($param) {
    mysqli_stmt_bind_param($stmt, $tipe_param, ...$param);
}

$daftar_transaksi = [];
if (mysqli_stmt_execute($stmt)) {
    $daftar_transaksi = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
} else {
    set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.'); // NFR-10
}

$ada_filter = $cari !== '' || $metode !== '' || ($tanggal_valid && ($dari !== '' || $sampai !== ''));
$jumlah     = count($daftar_transaksi);

// FR-TRX-01: total pendapatan dari data yang sedang tampil
$total_pendapatan = 0;
foreach ($daftar_transaksi as $baris) {
    $total_pendapatan += (int) $baris['total'];
}

// KONTRAK DATA untuk frontend:
//   $daftar_transaksi array baris transaksi Selesai, masing-masing berisi:
//                     - id_transaksi   (int)
//                     - waktu_selesai  (string datetime)
//                     - kode_komputer  (string)
//                     - nama_pelanggan (string, nama member atau 'Umum')
//                     - nama_paket     (string)
//                     - durasi_menit   (int)
//                     - total          (int)
//                     - metode_bayar   (string, 'Tunai'|'QRIS'|'Transfer')
//   $cari             string kata kunci search (?cari=, boleh '')
//   $dari             string filter tanggal awal (?dari=YYYY-MM-DD, boleh '')
//   $sampai           string filter tanggal akhir (?sampai=YYYY-MM-DD, boleh '')
//   $metode           string filter metode bayar (?metode=, boleh '')
//   $ada_filter       bool true jika minimal satu dari cari/dari/sampai/metode aktif
//   $jumlah           int jumlah baris hasil yang tampil
//   $total_pendapatan int jumlah kolom total dari data yang sedang tampil

$judul = 'Riwayat Transaksi';
$menu  = 'transaksi';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="kartu">
    <form method="get" action="<?= $base ?>transaksi/index.php" class="bilah-alat">
        <input class="input cari" type="text" name="cari" value="<?= e($cari) ?>"
               placeholder="Cari no. transaksi, pelanggan, komputer, paket">
        <label for="dari">Dari</label>
        <input class="input" type="date" id="dari" name="dari" value="<?= e($dari) ?>">
        <label for="sampai">Sampai</label>
        <input class="input" type="date" id="sampai" name="sampai" value="<?= e($sampai) ?>">
        <select class="input" name="metode">
            <option value="">Semua metode</option>
            <?php foreach (['Tunai', 'QRIS', 'Transfer'] as $opsi_metode): ?>
                <option value="<?= e($opsi_metode) ?>" <?= $metode === $opsi_metode ? 'selected' : '' ?>><?= e($opsi_metode) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-utama">Cari</button>
        <a href="<?= $base ?>transaksi/index.php" class="btn">Reset</a>
    </form>

    <div class="kartu-isi tanpa-padding">
        <?php if ($ada_filter): ?>
            <p class="teks-redup">Ditemukan <?= e($jumlah) ?> data.</p>
        <?php endif; ?>

        <?php if (empty($daftar_transaksi)): ?>
            <div class="kosong">
                <?php if ($cari !== ''): ?>
                    Data dengan kata kunci "<?= e($cari) ?>" tidak ditemukan.
                <?php elseif ($ada_filter): ?>
                    Data tidak ditemukan.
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
                            <th>No. Transaksi</th>
                            <th>Waktu Selesai</th>
                            <th>Komputer</th>
                            <th>Pelanggan</th>
                            <th>Paket</th>
                            <th>Durasi</th>
                            <th class="rata-kanan">Total</th>
                            <th>Metode Bayar</th>
                            <th class="aksi">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; ?>
                        <?php foreach ($daftar_transaksi as $trx): ?>
                            <?php
                            // Teks dialog hapus (docs/03 bagian 10). json_encode membuat teks aman untuk JavaScript.
                            $pesan_hapus = 'Hapus transaksi ' . no_transaksi($trx['id_transaksi']) . ' (' . rupiah($trx['total']) . ')? Pendapatan di laporan akan berkurang.';
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= e(no_transaksi($trx['id_transaksi'])) ?></td>
                                <td><?= e(tgl($trx['waktu_selesai'])) ?></td>
                                <td><?= e($trx['kode_komputer']) ?></td>
                                <td><?= e($trx['nama_pelanggan']) ?></td>
                                <td><?= e($trx['nama_paket']) ?></td>
                                <td><?= e(durasi($trx['durasi_menit'])) ?></td>
                                <td class="rata-kanan angka"><?= e(rupiah($trx['total'])) ?></td>
                                <td><span class="badge"><?= e($trx['metode_bayar']) ?></span></td>
                                <td class="aksi">
                                    <a href="<?= $base ?>transaksi/struk.php?id=<?= e($trx['id_transaksi']) ?>" class="btn btn-kecil">Struk</a>
                                    <a href="<?= $base ?>transaksi/edit.php?id=<?= e($trx['id_transaksi']) ?>" class="btn btn-kecil">Edit</a>
                                    <form method="post" action="<?= $base ?>transaksi/hapus.php"
                                          onsubmit="return confirm(<?= e(json_encode($pesan_hapus)) ?>)">
                                        <input type="hidden" name="id" value="<?= e($trx['id_transaksi']) ?>">
                                        <button type="submit" class="btn btn-bahaya btn-kecil">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="7">Total Pendapatan</td>
                            <td class="rata-kanan angka"><?= e(rupiah($total_pendapatan)) ?></td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require $base . 'layout/footer.php'; ?>
