<?php
// ================= BACKEND =================
$base = '';
require $base . 'koneksi.php';
wajib_login($base);

// TODO (Arkan): Ganti blok // DUMMY dengan query (FR-DSB-01 s/d FR-DSB-04).
// - Status komputer pakai query 6.1 docs/02 (Tersedia + Dipakai + Perbaikan = Total).
// - Pendapatan & transaksi hari ini: transaksi Selesai dengan waktu_selesai hari ini (BR-19).

// KONTRAK DATA untuk frontend (usulan frontend, silakan Arkan sesuaikan):
//   $statistik_komputer array: total, tersedia, dipakai, perbaikan (int)
//   $jumlah_sesi_aktif  int
//   $pendapatan_hari_ini int (Rupiah)
//   $transaksi_hari_ini int jumlah transaksi Selesai hari ini
//   $sesi_aktif         array baris: kode_komputer, nama_pelanggan ('Umum' jika NULL),
//                       nama_paket, waktu_mulai (datetime)
//   $transaksi_terakhir array maks. 5 baris, urut waktu_selesai terbaru:
//                       id_transaksi, waktu_selesai, kode_komputer, nama_pelanggan, total

$statistik_komputer = ['total' => 10, 'tersedia' => 6, 'dipakai' => 3, 'perbaikan' => 1]; // DUMMY
$jumlah_sesi_aktif   = 3;     // DUMMY
$pendapatan_hari_ini = 52500; // DUMMY
$transaksi_hari_ini  = 4;     // DUMMY

$sesi_aktif = [ // DUMMY
    ['kode_komputer' => 'PC-01', 'nama_pelanggan' => 'Umum',         'nama_paket' => 'Reguler Per Jam',     'waktu_mulai' => '2026-12-17 13:50:00'],
    ['kode_komputer' => 'PC-02', 'nama_pelanggan' => 'Budi Santoso', 'nama_paket' => 'Paket Reguler 3 Jam', 'waktu_mulai' => '2026-12-17 11:35:00'],
    ['kode_komputer' => 'PC-09', 'nama_pelanggan' => 'Siti Aminah',  'nama_paket' => 'Paket VIP 3 Jam',     'waktu_mulai' => '2026-12-17 13:00:00'],
];

$transaksi_terakhir = [ // DUMMY
    ['id_transaksi' => 12, 'waktu_selesai' => '2026-12-17 14:30:00', 'kode_komputer' => 'PC-03', 'nama_pelanggan' => 'Umum',         'total' => 16500],
    ['id_transaksi' => 11, 'waktu_selesai' => '2026-12-17 12:15:00', 'kode_komputer' => 'PC-09', 'nama_pelanggan' => 'Budi Santoso', 'total' => 18000],
    ['id_transaksi' => 10, 'waktu_selesai' => '2026-12-17 10:47:00', 'kode_komputer' => 'PC-01', 'nama_pelanggan' => 'Umum',         'total' => 6000],
];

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
