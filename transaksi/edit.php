<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';

// TODO (Shamas): Validasi id transaksi Selesai (tolak transaksi Aktif sesuai BR-07),
// proses POST edit pelanggan, metode_bayar, catatan (FR-TRX-03).
// Jika status member berubah (Umum <-> member), hitung ulang diskon lewat hitung_diskon()
// dari subtotal tersimpan, lalu total = subtotal - diskon.

// KONTRAK DATA untuk frontend:
//   $transaksi        array data transaksi Selesai (read-only + nilai awal):
//                     - id_transaksi   (int)
//                     - kode_komputer  (string)
//                     - tipe_komputer  (string)
//                     - nama_paket     (string)
//                     - waktu_mulai    (string datetime)
//                     - waktu_selesai  (string datetime)
//                     - durasi_menit   (int)
//                     - menit_tagih    (int)
//                     - biaya_tambahan (int)
//                     - subtotal       (int)
//                     - diskon         (int)
//                     - total          (int)
//   $daftar_pelanggan array baris: id_pelanggan, nama, no_hp
//   $old              array isian form: id_pelanggan ('' atau int), metode_bayar, catatan
//   $error            array pesan error per field: id_pelanggan, metode_bayar, catatan

$transaksi = [ // DUMMY
    'id_transaksi'   => 12,
    'kode_komputer'  => 'PC-03',
    'tipe_komputer'  => 'Reguler',
    'nama_paket'     => 'Paket Reguler 3 Jam',
    'waktu_mulai'    => '2026-12-17 11:18:00',
    'waktu_selesai'  => '2026-12-17 14:30:00',
    'durasi_menit'   => 192,
    'menit_tagih'    => 195,
    'biaya_tambahan' => 1500,
    'subtotal'       => 16500,
    'diskon'         => 0,
    'total'          => 16500,
];

$daftar_pelanggan = [ // DUMMY
    ['id_pelanggan' => 1, 'nama' => 'Budi Santoso', 'no_hp' => '081234567890'],
    ['id_pelanggan' => 2, 'nama' => 'Siti Aminah', 'no_hp' => '081298765432'],
];

$old = [ // DUMMY
    'id_pelanggan' => '',
    'metode_bayar' => 'QRIS',
    'catatan'      => '',
];

$error = []; // DUMMY

$judul = 'Edit Transaksi ' . no_transaksi($transaksi['id_transaksi']);
$menu  = 'transaksi';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-header">
    <h1>Edit Transaksi <?= e(no_transaksi($transaksi['id_transaksi'])) ?></h1>
    <a href="<?= $base ?>transaksi/index.php" class="tombol tombol-sekunder">Kembali</a>
</div>

<div class="kartu">
    <?php if (!empty($error)): ?>
        <div class="notifikasi notifikasi-gagal">
            Periksa kembali isian yang ditandai.
        </div>
    <?php endif; ?>

    <h2>Informasi Transaksi (Tidak Dapat Diubah)</h2>
    <table class="tabel-detail">
        <tbody>
            <tr>
                <th>No. Transaksi</th>
                <td><?= e(no_transaksi($transaksi['id_transaksi'])) ?></td>
            </tr>
            <tr>
                <th>Komputer</th>
                <td><?= e($transaksi['kode_komputer'] . ' (' . $transaksi['tipe_komputer'] . ')') ?></td>
            </tr>
            <tr>
                <th>Paket</th>
                <td><?= e($transaksi['nama_paket']) ?></td>
            </tr>
            <tr>
                <th>Waktu Mulai</th>
                <td><?= e(tgl($transaksi['waktu_mulai'])) ?></td>
            </tr>
            <tr>
                <th>Waktu Selesai</th>
                <td><?= e(tgl($transaksi['waktu_selesai'])) ?></td>
            </tr>
            <tr>
                <th>Durasi Pemakaian</th>
                <td><?= e(durasi($transaksi['durasi_menit'])) ?> (ditagih <?= e((string) $transaksi['menit_tagih']) ?> menit)</td>
            </tr>
            <tr>
                <th>Biaya Tambahan</th>
                <td><?= e(rupiah($transaksi['biaya_tambahan'])) ?></td>
            </tr>
            <tr>
                <th>Subtotal</th>
                <td><?= e(rupiah($transaksi['subtotal'])) ?></td>
            </tr>
            <tr>
                <th>Diskon Member</th>
                <td><?= $transaksi['diskon'] > 0 ? '- ' . e(rupiah($transaksi['diskon'])) : e(rupiah(0)) ?></td>
            </tr>
            <tr class="baris-total">
                <th>Total</th>
                <td><strong><?= e(rupiah($transaksi['total'])) ?></strong></td>
            </tr>
        </tbody>
    </table>

    <h2>Ubah Data Transaksi</h2>
    <form method="post" action="<?= $base ?>transaksi/edit.php?id=<?= e((string) $transaksi['id_transaksi']) ?>" class="form-standar">
        <div class="form-grup">
            <label for="id_pelanggan">Pelanggan</label>
            <select id="id_pelanggan" name="id_pelanggan">
                <option value="">Umum (tanpa data)</option>
                <?php foreach ($daftar_pelanggan as $plg): ?>
                    <?php $dipilih = (string) ($old['id_pelanggan'] ?? '') === (string) $plg['id_pelanggan']; ?>
                    <option value="<?= e((string) $plg['id_pelanggan']) ?>"<?= $dipilih ? ' selected' : '' ?>>
                        <?= e($plg['nama'] . ' — ' . $plg['no_hp']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="teks-bantuan">
                Jika status pelanggan berubah (Umum &harr; Member), diskon dan total akan dihitung ulang otomatis dari subtotal tersimpan.
            </div>
            <?php if (!empty($error['id_pelanggan'])): ?>
                <div class="pesan-error"><?= e($error['id_pelanggan']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-grup">
            <label for="metode_bayar">Metode Bayar <span class="wajib">*</span></label>
            <select id="metode_bayar" name="metode_bayar" required>
                <option value="">-- Pilih Metode Bayar --</option>
                <?php foreach (['Tunai', 'QRIS', 'Transfer'] as $opsi_metode): ?>
                    <?php $dipilih = ($old['metode_bayar'] ?? '') === $opsi_metode; ?>
                    <option value="<?= e($opsi_metode) ?>"<?= $dipilih ? ' selected' : '' ?>>
                        <?= e($opsi_metode) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($error['metode_bayar'])): ?>
                <div class="pesan-error"><?= e($error['metode_bayar']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-grup">
            <label for="catatan">Catatan</label>
            <input type="text"
                   id="catatan"
                   name="catatan"
                   maxlength="255"
                   value="<?= e($old['catatan'] ?? '') ?>"
                   placeholder="Opsional, maksimal 255 karakter">
            <?php if (!empty($error['catatan'])): ?>
                <div class="pesan-error"><?= e($error['catatan']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-aksi">
            <button type="submit" class="tombol tombol-utama">Simpan Perubahan</button>
            <a href="<?= $base ?>transaksi/index.php" class="tombol tombol-sekunder">Batal</a>
        </div>
    </form>
</div>

<?php require $base . 'layout/footer.php'; ?>
