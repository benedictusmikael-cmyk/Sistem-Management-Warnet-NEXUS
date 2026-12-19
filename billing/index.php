<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';

// FR-BIL-01: daftar sesi Aktif, urut kode komputer.
// FR-BIL-02 / BR-11: detik berjalan dihitung MySQL (jam server), bukan jam browser.
$sql = "SELECT t.id_transaksi, k.kode_komputer, k.tipe AS tipe_komputer,
               COALESCE(pl.nama, 'Umum') AS nama_pelanggan,
               p.nama_paket, p.jenis AS jenis_paket,
               t.waktu_mulai, t.durasi_paket_menit,
               TIMESTAMPDIFF(SECOND, t.waktu_mulai, NOW()) AS detik_berjalan
        FROM transaksi t
        JOIN komputer k        ON k.id_komputer   = t.id_komputer
        JOIN paket p           ON p.id_paket      = t.id_paket
        LEFT JOIN pelanggan pl ON pl.id_pelanggan = t.id_pelanggan
        WHERE t.status = 'Aktif'
        ORDER BY k.kode_komputer";
$hasil = mysqli_query($koneksi, $sql);

$daftar_sesi = [];
if (!$hasil) {
    set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.'); // NFR-10
} else {
    while ($baris = mysqli_fetch_assoc($hasil)) {
        $detik = (int) $baris['detik_berjalan'];

        // Nilai awal timer ditulis PHP supaya tetap terbaca tanpa JavaScript (kontrak timer docs/03)
        $baris['detik_berjalan'] = $detik;
        $baris['teks_berjalan']  = sprintf('%02d:%02d:%02d', intdiv($detik, 3600), intdiv($detik % 3600, 60), $detik % 60);
        $baris['batas_detik']    = null;
        $baris['teks_sisa']      = '-';
        $baris['kelas_timer']    = '';

        // Sisa waktu hanya untuk jenis Paket. Sesi tidak berhenti otomatis (K-05).
        if ($baris['jenis_paket'] === 'Paket') {
            $batas = (int) $baris['durasi_paket_menit'] * 60;
            $sisa  = $batas - $detik;
            $baris['batas_detik'] = $batas;

            if ($sisa < 0) {
                $lebih = -$sisa;
                $baris['teks_sisa']   = 'Habis +' . sprintf('%02d:%02d', intdiv($lebih, 60), $lebih % 60);
                $baris['kelas_timer'] = 'timer-habis';
            } else {
                $baris['teks_sisa'] = sprintf('%02d:%02d:%02d', intdiv($sisa, 3600), intdiv($sisa % 3600, 60), $sisa % 60);
                if ($sisa <= 300) {
                    $baris['kelas_timer'] = 'timer-hampir'; // sisa ≤ 5 menit
                }
            }
        }
        $daftar_sesi[] = $baris;
    }
}

// KONTRAK DATA untuk frontend:
//   $daftar_sesi  array baris sesi aktif, masing-masing berisi:
//                 - id_transaksi   (int)
//                 - kode_komputer  (string, mis. 'PC-01')
//                 - tipe_komputer  (string, 'Reguler'|'VIP')
//                 - nama_pelanggan (string, nama member atau 'Umum')
//                 - nama_paket     (string)
//                 - jenis_paket    (string, 'Per Jam'|'Paket')
//                 - waktu_mulai    (string datetime 'YYYY-MM-DD HH:MM:SS')
//                 - detik_berjalan (int, dari server)
//                 - batas_detik    (int|null, durasi_paket_menit * 60 untuk Paket, null untuk Per Jam)
//                 - teks_berjalan  (string, format awal 'HH:MM:SS' agar terbaca tanpa JS)
//                 - teks_sisa      (string, format awal 'HH:MM:SS' / 'Habis +MM:SS' / '-' untuk Per Jam)
//                 - kelas_timer    (string, '' | 'timer-hampir' | 'timer-habis')

$judul = 'Billing — Sesi Aktif';
$menu  = 'billing';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-kepala">
    <div>
        <h2>Sesi yang sedang berjalan</h2>
        <p>Timer bertambah otomatis. Baris kuning: sisa paket ≤ 5 menit, baris merah: paket sudah habis.</p>
    </div>
    <a href="<?= $base ?>billing/mulai.php" class="btn btn-utama">Mulai Sesi</a>
</div>

<?php if (empty($daftar_sesi)): ?>
    <div class="kosong">
        <p>Tidak ada sesi aktif.</p>
        <a href="<?= $base ?>billing/mulai.php" class="btn btn-utama">Mulai Sesi</a>
    </div>
<?php else: ?>
    <div class="tabel-bungkus">
        <table class="tabel">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Komputer</th>
                    <th>Pelanggan</th>
                    <th>Paket</th>
                    <th>Waktu Mulai</th>
                    <th>Durasi Berjalan</th>
                    <th>Sisa Waktu</th>
                    <th class="aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; ?>
                <?php foreach ($daftar_sesi as $sesi): ?>
                    <!-- Kontrak timer (FR-BIL-02): data-detik dari server, data-batas hanya untuk jenis Paket -->
                    <tr class="sesi <?= e($sesi['kelas_timer']) ?>"
                        data-detik="<?= e($sesi['detik_berjalan']) ?>"
                        <?php if ($sesi['batas_detik'] !== null): ?>
                            data-batas="<?= e($sesi['batas_detik']) ?>"
                        <?php endif; ?>>
                        <td><?= $no++ ?></td>
                        <td>
                            <strong><?= e($sesi['kode_komputer']) ?></strong>
                            <span class="badge badge-<?= e(strtolower($sesi['tipe_komputer'])) ?>"><?= e($sesi['tipe_komputer']) ?></span>
                        </td>
                        <td><?= e($sesi['nama_pelanggan']) ?></td>
                        <td><?= e($sesi['nama_paket']) ?></td>
                        <td><?= e(tgl($sesi['waktu_mulai'])) ?></td>
                        <td class="timer timer-berjalan"><?= e($sesi['teks_berjalan']) ?></td>
                        <td class="timer timer-sisa"><?= e($sesi['teks_sisa']) ?></td>
                        <td class="aksi">
                            <a href="<?= $base ?>billing/stop.php?id=<?= e($sesi['id_transaksi']) ?>" class="btn btn-bahaya btn-kecil">Stop</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<script src="<?= $base ?>assets/timer.js"></script>

<?php require $base . 'layout/footer.php'; ?>
