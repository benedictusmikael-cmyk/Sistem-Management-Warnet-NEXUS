<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// ----- 1. Periode laporan (FR-LAP-01) -----
// Default (belum pernah memilih): tanggal 1 bulan berjalan s.d. hari ini.
if (!isset($_GET['dari']) && !isset($_GET['sampai'])) {
    $dari   = date('Y-m-01');
    $sampai = date('Y-m-d');
} else {
    $dari   = trim($_GET['dari'] ?? '');
    $sampai = trim($_GET['sampai'] ?? '');
}

// Validasi sama dengan filter transaksi, tetapi WAJIB (tanggal kosong = tidak valid).
// Ubah teks ke tanggal lalu kembali ke teks; jika hasilnya sama, tanggal itu benar-benar ada.
$periode_valid = true;
if (date('Y-m-d', strtotime($dari)) !== $dari || date('Y-m-d', strtotime($sampai)) !== $sampai) {
    $periode_valid = false;
    set_flash('gagal', 'Tanggal tidak valid.');
} elseif ($dari > $sampai) {
    $periode_valid = false;
    set_flash('gagal', 'Tanggal awal tidak boleh setelah tanggal akhir.');
}

// Nilai awal: semua 0 / kosong. Dipakai juga jika periode tidak valid (laporan tidak dihitung).
$teks_periode   = '';
$ringkasan      = ['total_pendapatan' => 0, 'jumlah_transaksi' => 0, 'total_menit' => 0, 'rata_rata' => 0];
$rekap_harian   = [];
$total_harian   = ['jumlah_transaksi' => 0, 'total_menit' => 0, 'pendapatan' => 0];
$rekap_paket    = [];
$rekap_komputer = [];
$rekap_metode   = [];

if ($periode_valid) {
    $teks_periode = date('d/m/Y', strtotime($dari)) . ' – ' . date('d/m/Y', strtotime($sampai));

    // Semua query di bawah memakai syarat yang sama (BR-07, BR-19):
    //   status = 'Selesai' dan waktu_selesai di dalam periode.
    // "< sampai + 1 hari" supaya transaksi sampai jam 23:59 di tanggal akhir ikut terhitung.

    // ----- 2. Ringkasan (FR-LAP-02) -----
    $stmt = mysqli_prepare($koneksi,
        "SELECT COUNT(*) AS jumlah_transaksi,
                COALESCE(SUM(durasi_menit), 0) AS total_menit,
                COALESCE(SUM(total), 0)        AS total_pendapatan
         FROM transaksi
         WHERE status = 'Selesai'
           AND waktu_selesai >= ? AND waktu_selesai < ? + INTERVAL 1 DAY");
    mysqli_stmt_bind_param($stmt, 'ss', $dari, $sampai);
    mysqli_stmt_execute($stmt);
    $baris = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    $jumlah_transaksi = (int) $baris['jumlah_transaksi'];
    $total_menit      = (int) $baris['total_menit'];
    $total_pendapatan = (int) $baris['total_pendapatan'];

    // Rata-rata: cegah pembagian dengan nol jika tidak ada transaksi
    $rata_rata = $jumlah_transaksi > 0 ? (int) round($total_pendapatan / $jumlah_transaksi) : 0;

    $ringkasan = [
        'total_pendapatan' => $total_pendapatan,
        'jumlah_transaksi' => $jumlah_transaksi,
        'total_menit'      => $total_menit,
        'rata_rata'        => $rata_rata,
    ];

    // Baris total rekap harian = angka ringkasan (periode dan syaratnya sama)
    $total_harian = [
        'jumlah_transaksi' => $jumlah_transaksi,
        'total_menit'      => $total_menit,
        'pendapatan'       => $total_pendapatan,
    ];

    // ----- 3. Rekap per hari (FR-LAP-03, query 6.3 docs/02) -----
    $stmt = mysqli_prepare($koneksi,
        "SELECT DATE(waktu_selesai) AS tanggal,
                COUNT(*)            AS jumlah_transaksi,
                SUM(durasi_menit)   AS total_menit,
                SUM(total)          AS pendapatan
         FROM transaksi
         WHERE status = 'Selesai'
           AND waktu_selesai >= ? AND waktu_selesai < ? + INTERVAL 1 DAY
         GROUP BY DATE(waktu_selesai)
         ORDER BY tanggal");
    mysqli_stmt_bind_param($stmt, 'ss', $dari, $sampai);
    mysqli_stmt_execute($stmt);
    $rekap_harian = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

    // Tanggal '2026-12-17' ditampilkan '17/12/2026'
    foreach ($rekap_harian as $i => $hari) {
        $rekap_harian[$i]['tanggal'] = date('d/m/Y', strtotime($hari['tanggal']));
    }

    // ----- 4. Rekap per paket (FR-LAP-04), urut pendapatan terbesar -----
    $stmt = mysqli_prepare($koneksi,
        "SELECT p.nama_paket,
                COUNT(*)            AS jumlah_transaksi,
                SUM(t.durasi_menit) AS total_menit,
                SUM(t.total)        AS pendapatan
         FROM transaksi t
         JOIN paket p ON p.id_paket = t.id_paket
         WHERE t.status = 'Selesai'
           AND t.waktu_selesai >= ? AND t.waktu_selesai < ? + INTERVAL 1 DAY
         GROUP BY p.id_paket, p.nama_paket
         ORDER BY pendapatan DESC");
    mysqli_stmt_bind_param($stmt, 'ss', $dari, $sampai);
    mysqli_stmt_execute($stmt);
    $rekap_paket = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

    // Persentase dari total pendapatan, 1 angka di belakang koma; 0 jika total 0
    foreach ($rekap_paket as $i => $pkt) {
        $rekap_paket[$i]['persen'] = $total_pendapatan > 0
            ? round($pkt['pendapatan'] * 100 / $total_pendapatan, 1)
            : 0;
    }

    // ----- 5. Rekap per komputer (FR-LAP-04), urut total durasi terbesar -----
    $stmt = mysqli_prepare($koneksi,
        "SELECT k.kode_komputer,
                COUNT(*)            AS jumlah_transaksi,
                SUM(t.durasi_menit) AS total_menit,
                SUM(t.total)        AS pendapatan
         FROM transaksi t
         JOIN komputer k ON k.id_komputer = t.id_komputer
         WHERE t.status = 'Selesai'
           AND t.waktu_selesai >= ? AND t.waktu_selesai < ? + INTERVAL 1 DAY
         GROUP BY k.id_komputer, k.kode_komputer
         ORDER BY total_menit DESC");
    mysqli_stmt_bind_param($stmt, 'ss', $dari, $sampai);
    mysqli_stmt_execute($stmt);
    $rekap_komputer = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

    // ----- 6. Rekap per metode bayar (FR-LAP-05) -----
    $stmt = mysqli_prepare($koneksi,
        "SELECT metode_bayar, COUNT(*) AS jumlah_transaksi, SUM(total) AS pendapatan
         FROM transaksi
         WHERE status = 'Selesai'
           AND waktu_selesai >= ? AND waktu_selesai < ? + INTERVAL 1 DAY
         GROUP BY metode_bayar");
    mysqli_stmt_bind_param($stmt, 'ss', $dari, $sampai);
    mysqli_stmt_execute($stmt);
    $hasil_metode = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

    // Ketiga metode selalu tampil: mulai dari 0, lalu isi dengan hasil query
    foreach (['Tunai', 'QRIS', 'Transfer'] as $metode) {
        $rekap_metode[$metode] = ['metode_bayar' => $metode, 'jumlah_transaksi' => 0, 'pendapatan' => 0];
    }
    foreach ($hasil_metode as $baris) {
        $rekap_metode[$baris['metode_bayar']]['jumlah_transaksi'] = (int) $baris['jumlah_transaksi'];
        $rekap_metode[$baris['metode_bayar']]['pendapatan']       = (int) $baris['pendapatan'];
    }
    $rekap_metode = array_values($rekap_metode); // kunci 'Tunai'... diganti 0, 1, 2
}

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
