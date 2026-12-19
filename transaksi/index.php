<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';

// TODO (Shamas): Query riwayat transaksi Selesai (FR-TRX-01, FR-TRX-02) sesuai query 6.2 docs/02.
// Validasi tanggal dari & sampai (checkdate, dari <= sampai); jika tidak valid abaikan filter tanggal
// dan tampilkan notifikasi gagal. Hitung $jumlah dan $total_pendapatan dari hasil query.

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

$daftar_transaksi = [ // DUMMY
    [
        'id_transaksi'   => 12,
        'waktu_selesai'  => '2026-12-17 14:30:00',
        'kode_komputer'  => 'PC-03',
        'nama_pelanggan' => 'Umum',
        'nama_paket'     => 'Paket Reguler 3 Jam',
        'durasi_menit'   => 192,
        'total'          => 16500,
        'metode_bayar'   => 'QRIS',
    ],
    [
        'id_transaksi'   => 11,
        'waktu_selesai'  => '2026-12-17 12:15:00',
        'kode_komputer'  => 'PC-09',
        'nama_pelanggan' => 'Budi Santoso',
        'nama_paket'     => 'Paket VIP 3 Jam',
        'durasi_menit'   => 175,
        'total'          => 18000,
        'metode_bayar'   => 'Transfer',
    ],
    [
        'id_transaksi'   => 10,
        'waktu_selesai'  => '2026-12-17 10:47:00',
        'kode_komputer'  => 'PC-01',
        'nama_pelanggan' => 'Umum',
        'nama_paket'     => 'Reguler Per Jam',
        'durasi_menit'   => 47,
        'total'          => 6000,
        'metode_bayar'   => 'Tunai',
    ],
];

$cari             = '';    // DUMMY
$dari             = '';    // DUMMY
$sampai           = '';    // DUMMY
$metode           = '';    // DUMMY
$ada_filter       = false; // DUMMY
$jumlah           = 3;     // DUMMY
$total_pendapatan = 40500; // DUMMY

$judul = 'Riwayat Transaksi';
$menu  = 'transaksi';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-header">
    <h1>Riwayat Transaksi</h1>
</div>

<div class="kartu">
    <form method="get" action="<?= $base ?>transaksi/index.php" class="form-filter">
        <div class="filter-grup">
            <label for="cari">Cari</label>
            <input type="text"
                   id="cari"
                   name="cari"
                   value="<?= e($cari) ?>"
                   placeholder="No. transaksi, pelanggan, PC, paket...">
        </div>

        <div class="filter-grup">
            <label for="dari">Dari Tanggal</label>
            <input type="date" id="dari" name="dari" value="<?= e($dari) ?>">
        </div>

        <div class="filter-grup">
            <label for="sampai">Sampai Tanggal</label>
            <input type="date" id="sampai" name="sampai" value="<?= e($sampai) ?>">
        </div>

        <div class="filter-grup">
            <label for="metode">Metode Bayar</label>
            <select id="metode" name="metode">
                <option value="">Semua</option>
                <?php foreach (['Tunai', 'QRIS', 'Transfer'] as $opsi_metode): ?>
                    <option value="<?= e($opsi_metode) ?>"<?= $metode === $opsi_metode ? ' selected' : '' ?>>
                        <?= e($opsi_metode) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-aksi">
            <button type="submit" class="tombol tombol-utama">Cari</button>
            <a href="<?= $base ?>transaksi/index.php" class="tombol tombol-sekunder">Reset</a>
        </div>
    </form>
</div>

<?php if ($ada_filter): ?>
    <p class="info-jumlah">Ditemukan <?= e((string) $jumlah) ?> data.</p>
<?php endif; ?>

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
                <th>Total</th>
                <th>Metode Bayar</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($daftar_transaksi)): ?>
                <tr>
                    <td colspan="10" class="teks-tengah">
                        <?php if ($ada_filter && $cari !== ''): ?>
                            Data dengan kata kunci "<?= e($cari) ?>" tidak ditemukan.
                        <?php elseif ($ada_filter): ?>
                            Data tidak ditemukan.
                        <?php else: ?>
                            Belum ada data.
                        <?php endif; ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php $no = 1; ?>
                <?php foreach ($daftar_transaksi as $trx): ?>
                    <?php
                    $nomor_trx     = no_transaksi($trx['id_transaksi']);
                    $total_teks    = rupiah($trx['total']);
                    $pesan_confirm = 'Hapus transaksi ' . $nomor_trx . ' (' . $total_teks . ')? Pendapatan di laporan akan berkurang.';
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= e($nomor_trx) ?></td>
                        <td><?= e(tgl($trx['waktu_selesai'])) ?></td>
                        <td><?= e($trx['kode_komputer']) ?></td>
                        <td><?= e($trx['nama_pelanggan']) ?></td>
                        <td><?= e($trx['nama_paket']) ?></td>
                        <td><?= e(durasi($trx['durasi_menit'])) ?></td>
                        <td class="teks-kanan"><?= e($total_teks) ?></td>
                        <td>
                            <span class="badge badge-metode">
                                <?= e($trx['metode_bayar'] ?? '-') ?>
                            </span>
                        </td>
                        <td class="kolom-aksi">
                            <a href="<?= $base ?>transaksi/struk.php?id=<?= e((string) $trx['id_transaksi']) ?>"
                               class="tombol tombol-sekunder tombol-kecil">Struk</a>
                            <a href="<?= $base ?>transaksi/edit.php?id=<?= e((string) $trx['id_transaksi']) ?>"
                               class="tombol tombol-utama tombol-kecil">Edit</a>
                            <form method="post"
                                  action="<?= $base ?>transaksi/hapus.php"
                                  class="form-inline"
                                  onsubmit="return confirm('<?= e($pesan_confirm) ?>');">
                                <input type="hidden" name="id" value="<?= e((string) $trx['id_transaksi']) ?>">
                                <button type="submit" class="tombol tombol-bahaya tombol-kecil">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <?php if (!empty($daftar_transaksi)): ?>
            <tfoot>
                <tr class="baris-total">
                    <td colspan="7" class="teks-kanan"><strong>Total Pendapatan</strong></td>
                    <td class="teks-kanan"><strong><?= e(rupiah($total_pendapatan)) ?></strong></td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        <?php endif; ?>
    </table>
</div>

<?php require $base . 'layout/footer.php'; ?>
