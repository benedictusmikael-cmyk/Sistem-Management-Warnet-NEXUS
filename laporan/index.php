<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// TODO (Arkan): Ganti blok // DUMMY (FR-LAP-01 s/d FR-LAP-05).
// - Default periode: tanggal 1 bulan berjalan s.d. hari ini. Validasi wajib (checkdate, dari <= sampai);
//   jika tidak valid: set notifikasi gagal, $periode_valid = false, laporan tidak dihitung.
// - Hanya transaksi Selesai berdasarkan waktu_selesai (BR-19). Query 6.3 docs/02.
// - Jika tidak ada transaksi, semua angka & persen = 0 (hindari pembagian nol).

// KONTRAK DATA untuk frontend:
//   $dari, $sampai   string 'YYYY-MM-DD' (untuk isi ulang form filter)
//   $periode_valid   bool
//   $teks_periode    string, mis. '01/12/2026 – 17/12/2026'
//   $ringkasan       array: total_pendapatan, jumlah_transaksi, total_menit, rata_rata (int)
//   $rekap_harian    array baris: tanggal (string 'dd/mm/YYYY'), jumlah_transaksi, total_menit, pendapatan
//   $total_harian    array: jumlah_transaksi, total_menit, pendapatan (baris total rekap harian)
//   $rekap_paket     array baris urut pendapatan terbesar: nama_paket, jumlah_transaksi,
//                    total_menit, pendapatan, persen (float, 0–100, persen dari total pendapatan)
//   $rekap_komputer  array baris urut total_menit terbesar: kode_komputer, jumlah_transaksi,
//                    total_menit, pendapatan
//   $rekap_metode    array 3 baris (Tunai, QRIS, Transfer; tetap tampil walau 0):
//                    metode_bayar, jumlah_transaksi, pendapatan

$dari          = '2026-12-01'; // DUMMY
$sampai        = '2026-12-17'; // DUMMY
$periode_valid = true;         // DUMMY
$teks_periode  = '01/12/2026 – 17/12/2026'; // DUMMY

$ringkasan = ['total_pendapatan' => 96000, 'jumlah_transaksi' => 7, 'total_menit' => 1012, 'rata_rata' => 13714]; // DUMMY

$rekap_harian = [ // DUMMY
    ['tanggal' => '12/12/2026', 'jumlah_transaksi' => 2, 'total_menit' => 312, 'pendapatan' => 27000],
    ['tanggal' => '15/12/2026', 'jumlah_transaksi' => 2, 'total_menit' => 286, 'pendapatan' => 28000],
    ['tanggal' => '17/12/2026', 'jumlah_transaksi' => 3, 'total_menit' => 414, 'pendapatan' => 41000],
];
$total_harian = ['jumlah_transaksi' => 7, 'total_menit' => 1012, 'pendapatan' => 96000]; // DUMMY

$rekap_paket = [ // DUMMY
    ['nama_paket' => 'Paket Reguler 3 Jam', 'jumlah_transaksi' => 3, 'total_menit' => 570, 'pendapatan' => 46500, 'persen' => 48.4],
    ['nama_paket' => 'Paket VIP 3 Jam',     'jumlah_transaksi' => 2, 'total_menit' => 350, 'pendapatan' => 38000, 'persen' => 39.6],
    ['nama_paket' => 'Reguler Per Jam',     'jumlah_transaksi' => 2, 'total_menit' => 92,  'pendapatan' => 11500, 'persen' => 12.0],
];
$rekap_komputer = [ // DUMMY
    ['kode_komputer' => 'PC-09', 'jumlah_transaksi' => 2, 'total_menit' => 350, 'pendapatan' => 38000],
    ['kode_komputer' => 'PC-03', 'jumlah_transaksi' => 2, 'total_menit' => 239, 'pendapatan' => 22500],
    ['kode_komputer' => 'PC-01', 'jumlah_transaksi' => 3, 'total_menit' => 423, 'pendapatan' => 35500],
];
$rekap_metode = [ // DUMMY
    ['metode_bayar' => 'Tunai',    'jumlah_transaksi' => 3, 'pendapatan' => 33500],
    ['metode_bayar' => 'QRIS',     'jumlah_transaksi' => 3, 'pendapatan' => 44500],
    ['metode_bayar' => 'Transfer', 'jumlah_transaksi' => 1, 'pendapatan' => 18000],
];

$judul = 'Laporan';
$menu  = 'laporan';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="kartu no-print">
    <!-- FR-LAP-01: filter periode (disembunyikan saat dicetak) -->
    <form method="get" action="<?= $base ?>laporan/index.php" class="bilah-alat">
        <label for="dari">Dari</label>
        <input class="input" type="date" id="dari" name="dari" value="<?= e($dari) ?>" required>
        <label for="sampai">Sampai</label>
        <input class="input" type="date" id="sampai" name="sampai" value="<?= e($sampai) ?>" required>
        <button type="submit" class="btn btn-utama">Tampilkan</button>
        <a href="<?= $base ?>laporan/index.php" class="btn">Bulan Ini</a>
        <!-- FR-LAP-06 -->
        <button type="button" class="btn" onclick="window.print()">Cetak</button>
    </form>
</div>

<?php if (!$periode_valid): ?>
    <div class="kosong">Laporan tidak ditampilkan. Perbaiki periode lalu tekan Tampilkan.</div>
<?php else: ?>

    <div class="halaman-kepala">
        <h2>Laporan <?= e($teks_periode) ?></h2>
    </div>

    <!-- FR-LAP-02: ringkasan -->
    <div class="grid-statistik">
        <div class="statistik sorot">
            <div class="label">Total Pendapatan</div>
            <div class="nilai sedang"><?= e(rupiah($ringkasan['total_pendapatan'])) ?></div>
        </div>
        <div class="statistik hijau">
            <div class="label">Jumlah Transaksi</div>
            <div class="nilai"><?= e($ringkasan['jumlah_transaksi']) ?></div>
        </div>
        <div class="statistik biru">
            <div class="label">Total Jam Pemakaian</div>
            <div class="nilai sedang"><?= e(durasi($ringkasan['total_menit'])) ?></div>
        </div>
        <div class="statistik aksen">
            <div class="label">Rata-rata per Transaksi</div>
            <div class="nilai sedang"><?= e(rupiah($ringkasan['rata_rata'])) ?></div>
        </div>
    </div>

    <!-- FR-LAP-03: rekap per hari -->
    <div class="kartu">
        <div class="kartu-kepala"><h2>Rekap per Hari</h2></div>
        <div class="kartu-isi tanpa-padding">
            <?php if (empty($rekap_harian)): ?>
                <div class="kosong">Belum ada data.</div>
            <?php else: ?>
                <div class="tabel-bungkus">
                    <table class="tabel">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Jumlah Transaksi</th>
                                <th>Total Durasi</th>
                                <th class="rata-kanan">Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; ?>
                            <?php foreach ($rekap_harian as $hari): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= e($hari['tanggal']) ?></td>
                                    <td><?= e($hari['jumlah_transaksi']) ?></td>
                                    <td><?= e(durasi($hari['total_menit'])) ?></td>
                                    <td class="rata-kanan angka"><?= e(rupiah($hari['pendapatan'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2">Total</td>
                                <td><?= e($total_harian['jumlah_transaksi']) ?></td>
                                <td><?= e(durasi($total_harian['total_menit'])) ?></td>
                                <td class="rata-kanan angka"><?= e(rupiah($total_harian['pendapatan'])) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- FR-LAP-04: rekap per paket & per komputer -->
    <div class="grid-dua">
        <div class="kartu">
            <div class="kartu-kepala"><h2>Rekap per Paket</h2></div>
            <div class="kartu-isi tanpa-padding">
                <?php if (empty($rekap_paket)): ?>
                    <div class="kosong">Belum ada data.</div>
                <?php else: ?>
                    <div class="tabel-bungkus">
                        <table class="tabel">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Paket</th>
                                    <th>Transaksi</th>
                                    <th>Durasi</th>
                                    <th class="rata-kanan">Pendapatan</th>
                                    <th>Persentase</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; ?>
                                <?php foreach ($rekap_paket as $pkt): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><?= e($pkt['nama_paket']) ?></td>
                                        <td><?= e($pkt['jumlah_transaksi']) ?></td>
                                        <td><?= e(durasi($pkt['total_menit'])) ?></td>
                                        <td class="rata-kanan angka"><?= e(rupiah($pkt['pendapatan'])) ?></td>
                                        <td>
                                            <div class="batang"><span style="width: <?= e($pkt['persen']) ?>%"></span></div>
                                            <?= e(number_format($pkt['persen'], 1, ',', '.')) ?>%
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="kartu">
            <div class="kartu-kepala"><h2>Rekap per Komputer</h2></div>
            <div class="kartu-isi tanpa-padding">
                <?php if (empty($rekap_komputer)): ?>
                    <div class="kosong">Belum ada data.</div>
                <?php else: ?>
                    <div class="tabel-bungkus">
                        <table class="tabel">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Komputer</th>
                                    <th>Transaksi</th>
                                    <th>Durasi</th>
                                    <th class="rata-kanan">Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; ?>
                                <?php foreach ($rekap_komputer as $kom): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><?= e($kom['kode_komputer']) ?></td>
                                        <td><?= e($kom['jumlah_transaksi']) ?></td>
                                        <td><?= e(durasi($kom['total_menit'])) ?></td>
                                        <td class="rata-kanan angka"><?= e(rupiah($kom['pendapatan'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- FR-LAP-05: rekap per metode bayar (ketiga metode selalu tampil) -->
    <div class="kartu jarak-atas">
        <div class="kartu-kepala"><h2>Rekap per Metode Bayar</h2></div>
        <div class="kartu-isi tanpa-padding">
            <div class="tabel-bungkus">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Metode Bayar</th>
                            <th>Jumlah Transaksi</th>
                            <th class="rata-kanan">Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; ?>
                        <?php foreach ($rekap_metode as $mtd): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= e($mtd['metode_bayar']) ?></td>
                                <td><?= e($mtd['jumlah_transaksi']) ?></td>
                                <td class="rata-kanan angka"><?= e(rupiah($mtd['pendapatan'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php endif; ?>

<?php require $base . 'layout/footer.php'; ?>
