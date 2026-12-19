<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';

// TODO (Shamas): Ganti blok // DUMMY di bawah dengan query sesi Aktif (FR-BIL-01, FR-BIL-02).
// Urutkan berdasarkan kode_komputer A-Z.
// Hitung detik_berjalan lewat TIMESTAMPDIFF(SECOND, t.waktu_mulai, NOW()) di MySQL.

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

$daftar_sesi = [ // DUMMY
    [
        'id_transaksi'   => 31,
        'kode_komputer'  => 'PC-01',
        'tipe_komputer'  => 'Reguler',
        'nama_pelanggan' => 'Umum',
        'nama_paket'     => 'Reguler Per Jam',
        'jenis_paket'    => 'Per Jam',
        'waktu_mulai'    => '2026-12-17 13:50:00',
        'detik_berjalan' => 2400,
        'batas_detik'    => null,
        'teks_berjalan'  => '00:40:00',
        'teks_sisa'      => '-',
        'kelas_timer'    => '',
    ],
    [
        'id_transaksi'   => 32,
        'kode_komputer'  => 'PC-02',
        'tipe_komputer'  => 'Reguler',
        'nama_pelanggan' => 'Budi Santoso',
        'nama_paket'     => 'Paket Reguler 3 Jam',
        'jenis_paket'    => 'Paket',
        'waktu_mulai'    => '2026-12-17 11:35:00',
        'detik_berjalan' => 10500,
        'batas_detik'    => 10800,
        'teks_berjalan'  => '02:55:00',
        'teks_sisa'      => '00:05:00',
        'kelas_timer'    => 'timer-hampir',
    ],
    [
        'id_transaksi'   => 33,
        'kode_komputer'  => 'PC-09',
        'tipe_komputer'  => 'VIP',
        'nama_pelanggan' => 'Siti Aminah',
        'nama_paket'     => 'Paket VIP 3 Jam',
        'jenis_paket'    => 'Paket',
        'waktu_mulai'    => '2026-12-17 13:00:00',
        'detik_berjalan' => 5400,
        'batas_detik'    => 10800,
        'teks_berjalan'  => '01:30:00',
        'teks_sisa'      => '01:30:00',
        'kelas_timer'    => '',
    ],
];

$judul = 'Billing — Sesi Aktif';
$menu  = 'billing';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-header">
    <h1>Billing — Sesi Aktif</h1>
    <a href="<?= $base ?>billing/mulai.php" class="tombol tombol-utama">Mulai Sesi</a>
</div>

<?php if (empty($daftar_sesi)): ?>
    <div class="kotak-kosong">
        <p>Tidak ada sesi aktif.</p>
        <a href="<?= $base ?>billing/mulai.php" class="tombol tombol-utama">Mulai Sesi</a>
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
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; ?>
                <?php foreach ($daftar_sesi as $sesi): ?>
                    <?php
                    $kelas_baris = 'sesi';
                    if (!empty($sesi['kelas_timer'])) {
                        $kelas_baris .= ' ' . $sesi['kelas_timer'];
                    }
                    ?>
                    <tr class="<?= e($kelas_baris) ?>"
                        data-detik="<?= e((string) $sesi['detik_berjalan']) ?>"
                        <?php if ($sesi['jenis_paket'] === 'Paket' && $sesi['batas_detik'] !== null): ?>
                            data-batas="<?= e((string) $sesi['batas_detik']) ?>"
                        <?php endif; ?>>
                        <td><?= $no++ ?></td>
                        <td>
                            <strong><?= e($sesi['kode_komputer']) ?></strong>
                            <span class="badge badge-<?= e(strtolower($sesi['tipe_komputer'])) ?>">
                                <?= e($sesi['tipe_komputer']) ?>
                            </span>
                        </td>
                        <td><?= e($sesi['nama_pelanggan']) ?></td>
                        <td><?= e($sesi['nama_paket']) ?></td>
                        <td><?= e(tgl($sesi['waktu_mulai'])) ?></td>
                        <td class="timer-berjalan"><?= e($sesi['teks_berjalan']) ?></td>
                        <td class="timer-sisa"><?= e($sesi['teks_sisa']) ?></td>
                        <td class="kolom-aksi">
                            <a href="<?= $base ?>billing/stop.php?id=<?= e((string) $sesi['id_transaksi']) ?>"
                               class="tombol tombol-bahaya tombol-kecil">Stop</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<script src="<?= $base ?>assets/timer.js"></script>

<?php require $base . 'layout/footer.php'; ?>
