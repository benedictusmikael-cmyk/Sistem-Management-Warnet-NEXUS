<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';

// TODO (Shamas): Validasi id sesi Aktif, proses POST stop sesi (FR-BIL-06),
// dan hitung rincian biaya via hitung_biaya() untuk tampilan konfirmasi GET (FR-BIL-05).

// KONTRAK DATA untuk frontend:
//   $sesi           array data sesi aktif:
//                   - id_transaksi       (int)
//                   - kode_komputer      (string)
//                   - tipe_komputer      (string, 'Reguler'|'VIP')
//                   - nama_pelanggan     (string, nama member atau 'Umum')
//                   - adalah_member      (bool)
//                   - nama_paket         (string)
//                   - jenis_paket        (string, 'Per Jam'|'Paket')
//                   - harga_paket        (int, snapshot)
//                   - durasi_paket_menit (int, snapshot)
//                   - tarif_lebih        (int|null, snapshot)
//                   - waktu_mulai        (string datetime)
//                   - waktu_sekarang     (string datetime dari server NOW())
//                   - catatan            (string|null)
//   $rincian        array hasil hitung_biaya():
//                   - durasi_menit       (int)
//                   - menit_tagih        (int)
//                   - biaya_tambahan     (int)
//                   - subtotal           (int)
//                   - diskon             (int)
//                   - total              (int)
//   $diskon_persen  int persen diskon member dari tabel pengaturan (untuk label tampilan)
//   $old            array isian lama: metode_bayar ('Tunai'|'QRIS'|'Transfer')
//   $error          array pesan error per field: metode_bayar

$sesi = [ // DUMMY
    'id_transaksi'       => 32,
    'kode_komputer'      => 'PC-02',
    'tipe_komputer'      => 'Reguler',
    'nama_pelanggan'     => 'Budi Santoso',
    'adalah_member'      => true,
    'nama_paket'         => 'Paket Reguler 3 Jam',
    'jenis_paket'        => 'Paket',
    'harga_paket'        => 15000,
    'durasi_paket_menit' => 180,
    'tarif_lebih'        => 6000,
    'waktu_mulai'        => '2026-12-17 11:35:00',
    'waktu_sekarang'     => '2026-12-17 14:47:00',
    'catatan'            => null,
];

$rincian = [ // DUMMY
    'durasi_menit'   => 192,
    'menit_tagih'    => 195,
    'biaya_tambahan' => 1500,
    'subtotal'       => 16500,
    'diskon'         => 1650,
    'total'          => 14850,
];

$diskon_persen = 10; // DUMMY
$old           = ['metode_bayar' => 'Tunai']; // DUMMY
$error         = []; // DUMMY

$judul = 'Konfirmasi Stop Sesi';
$menu  = 'billing';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-header">
    <h1>Konfirmasi Stop Sesi</h1>
    <a href="<?= $base ?>billing/index.php" class="tombol tombol-sekunder">Batal</a>
</div>

<div class="kartu">
    <?php if (!empty($error)): ?>
        <div class="notifikasi notifikasi-gagal">
            Periksa kembali isian yang ditandai.
        </div>
    <?php endif; ?>

    <h2>Ringkasan Sesi</h2>
    <table class="tabel-detail">
        <tbody>
            <tr>
                <th>No. Transaksi</th>
                <td><?= e(no_transaksi($sesi['id_transaksi'])) ?></td>
            </tr>
            <tr>
                <th>Komputer</th>
                <td><?= e($sesi['kode_komputer'] . ' (' . $sesi['tipe_komputer'] . ')') ?></td>
            </tr>
            <tr>
                <th>Pelanggan</th>
                <td>
                    <?= e($sesi['nama_pelanggan']) ?>
                    <?php if ($sesi['adalah_member']): ?>
                        <span class="badge badge-member">Member</span>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <th>Paket</th>
                <td><?= e($sesi['nama_paket']) ?></td>
            </tr>
            <tr>
                <th>Waktu Mulai</th>
                <td><?= e(tgl($sesi['waktu_mulai'])) ?></td>
            </tr>
            <tr>
                <th>Waktu Sekarang</th>
                <td><?= e(tgl($sesi['waktu_sekarang'])) ?></td>
            </tr>
            <tr>
                <th>Durasi Pemakaian</th>
                <td><?= e(durasi($rincian['durasi_menit'])) ?></td>
            </tr>
            <?php if (!empty($sesi['catatan'])): ?>
                <tr>
                    <th>Catatan</th>
                    <td><?= e($sesi['catatan']) ?></td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <h2>Rincian Biaya</h2>
    <table class="tabel-detail tabel-rincian">
        <tbody>
            <?php if ($sesi['jenis_paket'] === 'Per Jam'): ?>
                <tr>
                    <th>Pemakaian Ditagih</th>
                    <td>
                        <?= e((string) $rincian['menit_tagih']) ?> menit &times; <?= e(rupiah($sesi['harga_paket'])) ?> / jam
                    </td>
                </tr>
            <?php else: ?>
                <tr>
                    <th>Harga Paket (<?= e(durasi($sesi['durasi_paket_menit'])) ?>)</th>
                    <td><?= e(rupiah($sesi['harga_paket'])) ?></td>
                </tr>
                <tr>
                    <th>Biaya Tambahan Kelebihan Waktu</th>
                    <td>
                        <?= e(rupiah($rincian['biaya_tambahan'])) ?>
                        <?php if ($rincian['biaya_tambahan'] > 0 && $sesi['tarif_lebih'] !== null): ?>
                            <span class="teks-bantuan">(tarif lebih <?= e(rupiah($sesi['tarif_lebih'])) ?> / jam)</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <th>Subtotal</th>
                <td><?= e(rupiah($rincian['subtotal'])) ?></td>
            </tr>
            <tr>
                <th>
                    Diskon Member
                    <?php if ($sesi['adalah_member']): ?>
                        (<?= e((string) $diskon_persen) ?>%)
                    <?php endif; ?>
                </th>
                <td>
                    <?= $rincian['diskon'] > 0 ? '- ' . e(rupiah($rincian['diskon'])) : e(rupiah(0)) ?>
                </td>
            </tr>
            <tr class="baris-total">
                <th>Total Bayar</th>
                <td><strong><?= e(rupiah($rincian['total'])) ?></strong></td>
            </tr>
        </tbody>
    </table>

    <form method="post" action="<?= $base ?>billing/stop.php?id=<?= e((string) $sesi['id_transaksi']) ?>" class="form-standar">
        <input type="hidden" name="id_transaksi" value="<?= e((string) $sesi['id_transaksi']) ?>">

        <div class="form-grup">
            <label>Metode Bayar <span class="wajib">*</span></label>
            <div class="pilihan-radio">
                <?php
                $daftar_metode = ['Tunai', 'QRIS', 'Transfer'];
                $metode_aktif  = $old['metode_bayar'] ?? 'Tunai';
                ?>
                <?php foreach ($daftar_metode as $metode): ?>
                    <label class="label-radio">
                        <input type="radio"
                               name="metode_bayar"
                               value="<?= e($metode) ?>"
                               <?= $metode_aktif === $metode ? 'checked' : '' ?>
                               required>
                        <?= e($metode) ?>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (!empty($error['metode_bayar'])): ?>
                <div class="pesan-error"><?= e($error['metode_bayar']) ?></div>
            <?php endif; ?>
        </div>

        <p class="teks-bantuan">
            Biaya akhir akan dihitung ulang berdasarkan waktu server saat tombol Selesaikan ditekan.
        </p>

        <div class="form-aksi">
            <button type="submit" class="tombol tombol-utama">Selesaikan</button>
            <a href="<?= $base ?>billing/index.php" class="tombol tombol-sekunder">Batal</a>
        </div>
    </form>
</div>

<?php require $base . 'layout/footer.php'; ?>
