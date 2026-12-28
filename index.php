<?php
// ================= BACKEND =================
$base = '';
require $base . 'koneksi.php';
wajib_login($base);

// Semua query di halaman ini tanpa input pengguna, jadi cukup mysqli_query.

// ----- FR-DSB-01: jumlah komputer per status -----
// Status turunan memakai query 6.1 docs/02 sebagai subquery (BR-03).
// SUM(x.status = 'Tersedia') menghitung baris yang kondisinya benar (benar = 1, salah = 0).
$hasil = mysqli_query($koneksi,
    "SELECT COUNT(*) AS total,
            SUM(x.status = 'Tersedia')  AS tersedia,
            SUM(x.status = 'Dipakai')   AS dipakai,
            SUM(x.status = 'Perbaikan') AS perbaikan
     FROM (
         SELECT CASE
                  WHEN k.kondisi = 'Perbaikan'    THEN 'Perbaikan'
                  WHEN t.id_transaksi IS NOT NULL THEN 'Dipakai'
                  ELSE 'Tersedia'
                END AS status
         FROM komputer k
         LEFT JOIN transaksi t ON t.id_komputer = k.id_komputer AND t.status = 'Aktif'
     ) x");
$baris = $hasil ? mysqli_fetch_assoc($hasil) : null;

// (int) mengubah NULL (tabel komputer kosong) menjadi 0
$statistik_komputer = [
    'total'     => (int) ($baris['total'] ?? 0),
    'tersedia'  => (int) ($baris['tersedia'] ?? 0),
    'dipakai'   => (int) ($baris['dipakai'] ?? 0),
    'perbaikan' => (int) ($baris['perbaikan'] ?? 0),
];

// ----- FR-DSB-03: daftar sesi aktif -----
$hasil = mysqli_query($koneksi,
    "SELECT k.kode_komputer, COALESCE(pl.nama, 'Umum') AS nama_pelanggan, p.nama_paket, t.waktu_mulai
     FROM transaksi t
     JOIN komputer k        ON k.id_komputer   = t.id_komputer
     JOIN paket p           ON p.id_paket      = t.id_paket
     LEFT JOIN pelanggan pl ON pl.id_pelanggan = t.id_pelanggan
     WHERE t.status = 'Aktif'
     ORDER BY t.waktu_mulai");
$sesi_aktif = $hasil ? mysqli_fetch_all($hasil, MYSQLI_ASSOC) : [];

// FR-DSB-02: jumlah sesi aktif = banyaknya baris di atas
$jumlah_sesi_aktif = count($sesi_aktif);

// ----- FR-DSB-02: pendapatan dan jumlah transaksi hari ini -----
// BR-19: hanya transaksi Selesai, dihitung dari waktu_selesai hari ini.
// COALESCE: SUM bernilai NULL jika belum ada transaksi, diganti 0.
$hasil = mysqli_query($koneksi,
    "SELECT COUNT(*) AS jumlah, COALESCE(SUM(total), 0) AS pendapatan
     FROM transaksi
     WHERE status = 'Selesai'
       AND waktu_selesai >= CURDATE()
       AND waktu_selesai <  CURDATE() + INTERVAL 1 DAY");
$baris = $hasil ? mysqli_fetch_assoc($hasil) : null;

$transaksi_hari_ini  = (int) ($baris['jumlah'] ?? 0);
$pendapatan_hari_ini = (int) ($baris['pendapatan'] ?? 0);

// ----- FR-DSB-04: 5 transaksi Selesai terakhir -----
$hasil = mysqli_query($koneksi,
    "SELECT t.id_transaksi, t.waktu_selesai, k.kode_komputer,
            COALESCE(pl.nama, 'Umum') AS nama_pelanggan, t.total
     FROM transaksi t
     JOIN komputer k        ON k.id_komputer   = t.id_komputer
     LEFT JOIN pelanggan pl ON pl.id_pelanggan = t.id_pelanggan
     WHERE t.status = 'Selesai'
     ORDER BY t.waktu_selesai DESC
     LIMIT 5");
$transaksi_terakhir = $hasil ? mysqli_fetch_all($hasil, MYSQLI_ASSOC) : [];

// KONTRAK DATA untuk frontend:
//   $statistik_komputer  array: total, tersedia, dipakai, perbaikan (int)
//   $jumlah_sesi_aktif   int
//   $pendapatan_hari_ini int (Rupiah)
//   $transaksi_hari_ini  int jumlah transaksi Selesai hari ini
//   $sesi_aktif          array baris: kode_komputer, nama_pelanggan ('Umum' jika NULL),
//                        nama_paket, waktu_mulai (datetime), urut jam mulai
//   $transaksi_terakhir  array maks. 5 baris, urut waktu_selesai terbaru:
//                        id_transaksi, waktu_selesai, kode_komputer, nama_pelanggan, total

$judul = 'Dashboard';
$menu  = 'dashboard';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<!-- FR-DSB-01: kartu status komputer -->
<div class="grid-statistik">
    <div class="statistik sorot">
        <div class="label">Total Komputer</div>
        <div class="nilai"><?= e($statistik_komputer['total']) ?></div>
        <div class="catatan">unit terdaftar</div>
    </div>
    <div class="statistik hijau">
        <div class="label">Tersedia</div>
        <div class="nilai"><?= e($statistik_komputer['tersedia']) ?></div>
        <div class="catatan">siap dipakai</div>
    </div>
    <div class="statistik biru">
        <div class="label">Dipakai</div>
        <div class="nilai"><?= e($statistik_komputer['dipakai']) ?></div>
        <div class="catatan">sesi berjalan</div>
    </div>
    <div class="statistik abu">
        <div class="label">Perbaikan</div>
        <div class="nilai"><?= e($statistik_komputer['perbaikan']) ?></div>
        <div class="catatan">tidak bisa dipakai</div>
    </div>
</div>

<!-- FR-DSB-02: kartu billing + FR-DSB-05: pintasan -->
<div class="kartu">
    <div class="kartu-kepala">
        <h2>Billing Hari Ini</h2>
        <a href="<?= $base ?>billing/mulai.php" class="btn btn-utama">Mulai Sesi</a>
    </div>
    <div class="kartu-isi">
        <dl class="ringkasan">
            <div>
                <dt>Sesi aktif</dt>
                <dd><?= e($jumlah_sesi_aktif) ?></dd>
            </div>
            <div>
                <dt>Pendapatan hari ini</dt>
                <dd><?= e(rupiah($pendapatan_hari_ini)) ?></dd>
            </div>
            <div>
                <dt>Transaksi selesai hari ini</dt>
                <dd><?= e($transaksi_hari_ini) ?></dd>
            </div>
        </dl>
    </div>
</div>

<div class="grid-dua">
    <!-- FR-DSB-03: sesi aktif -->
    <div class="kartu">
        <div class="kartu-kepala">
            <h2>Sesi Aktif</h2>
            <a href="<?= $base ?>billing/index.php" class="btn btn-kecil">Lihat Billing</a>
        </div>
        <div class="kartu-isi tanpa-padding">
            <?php if (empty($sesi_aktif)): ?>
                <div class="kosong">Tidak ada sesi aktif.</div>
            <?php else: ?>
                <div class="tabel-bungkus">
                    <table class="tabel">
                        <thead>
                            <tr>
                                <th>Komputer</th>
                                <th>Pelanggan</th>
                                <th>Paket</th>
                                <th>Jam Mulai</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sesi_aktif as $sesi): ?>
                                <tr>
                                    <td><strong><?= e($sesi['kode_komputer']) ?></strong></td>
                                    <td><?= e($sesi['nama_pelanggan']) ?></td>
                                    <td><?= e($sesi['nama_paket']) ?></td>
                                    <td><?= e(tgl($sesi['waktu_mulai'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- FR-DSB-04: 5 transaksi terakhir -->
    <div class="kartu">
        <div class="kartu-kepala">
            <h2>Transaksi Terakhir</h2>
            <a href="<?= $base ?>transaksi/index.php" class="btn btn-kecil">Lihat Semua</a>
        </div>
        <div class="kartu-isi tanpa-padding">
            <?php if (empty($transaksi_terakhir)): ?>
                <div class="kosong">Belum ada data.</div>
            <?php else: ?>
                <div class="tabel-bungkus">
                    <table class="tabel">
                        <thead>
                            <tr>
                                <th>No. Transaksi</th>
                                <th>Waktu Selesai</th>
                                <th>Komputer</th>
                                <th>Pelanggan</th>
                                <th class="rata-kanan">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transaksi_terakhir as $trx): ?>
                                <tr>
                                    <td><?= e(no_transaksi($trx['id_transaksi'])) ?></td>
                                    <td><?= e(tgl($trx['waktu_selesai'])) ?></td>
                                    <td><?= e($trx['kode_komputer']) ?></td>
                                    <td><?= e($trx['nama_pelanggan']) ?></td>
                                    <td class="rata-kanan angka"><?= e(rupiah($trx['total'])) ?></td>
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
