<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';

// TODO (Shamas): Proses POST (FR-BIL-04) & query dropdown (FR-BIL-03) sebelum header.php.
// - $daftar_komputer : hanya komputer berstatus 'Tersedia' (BR-04)
// - $daftar_pelanggan: hanya pelanggan yang tidak punya sesi Aktif (BR-02)
// - $daftar_paket    : hanya paket dengan aktif = 1 (BR-06)

// KONTRAK DATA untuk frontend:
//   $daftar_komputer  array baris: id_komputer, kode_komputer, tipe
//   $daftar_pelanggan array baris: id_pelanggan, nama, no_hp
//   $daftar_paket     array baris: id_paket, nama_paket, tipe_komputer, harga
//   $old              array isian lama: id_komputer, id_pelanggan, id_paket, catatan
//   $error            array pesan error per field: id_komputer, id_pelanggan, id_paket, catatan

$daftar_komputer = [ // DUMMY
    ['id_komputer' => 3, 'kode_komputer' => 'PC-03', 'tipe' => 'Reguler'],
    ['id_komputer' => 4, 'kode_komputer' => 'PC-04', 'tipe' => 'Reguler'],
    ['id_komputer' => 10, 'kode_komputer' => 'PC-10', 'tipe' => 'VIP'],
];

$daftar_pelanggan = [ // DUMMY
    ['id_pelanggan' => 1, 'nama' => 'Andi Pratama', 'no_hp' => '081234567890'],
    ['id_pelanggan' => 2, 'nama' => 'Dewi Lestari', 'no_hp' => '081298765432'],
];

$daftar_paket = [ // DUMMY
    ['id_paket' => 1, 'nama_paket' => 'Reguler Per Jam', 'tipe_komputer' => 'Reguler', 'harga' => 6000],
    ['id_paket' => 2, 'nama_paket' => 'VIP Per Jam', 'tipe_komputer' => 'VIP', 'harga' => 8000],
    ['id_paket' => 4, 'nama_paket' => 'Paket Reguler 3 Jam', 'tipe_komputer' => 'Reguler', 'harga' => 15000],
    ['id_paket' => 7, 'nama_paket' => 'Paket VIP 3 Jam', 'tipe_komputer' => 'VIP', 'harga' => 20000],
];

$old   = []; // DUMMY
$error = []; // DUMMY

$judul = 'Mulai Sesi Billing';
$menu  = 'billing';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-header">
    <h1>Mulai Sesi Billing</h1>
    <a href="<?= $base ?>billing/index.php" class="tombol tombol-sekunder">Kembali</a>
</div>

<?php if (empty($daftar_komputer)): ?>
    <div class="notifikasi notifikasi-info">
        Semua komputer sedang dipakai atau dalam perbaikan.
    </div>
    <a href="<?= $base ?>billing/index.php" class="tombol tombol-sekunder">Kembali ke Billing</a>
<?php else: ?>
    <div class="kartu">
        <?php if (!empty($error)): ?>
            <div class="notifikasi notifikasi-gagal">
                Periksa kembali isian yang ditandai.
            </div>
        <?php endif; ?>

        <form method="post" action="<?= $base ?>billing/mulai.php" class="form-standar">
            <div class="form-grup">
                <label for="id_komputer">Komputer <span class="wajib">*</span></label>
                <select id="id_komputer" name="id_komputer" required>
                    <option value="">-- Pilih Komputer --</option>
                    <?php foreach ($daftar_komputer as $kom): ?>
                        <?php $dipilih = (string) ($old['id_komputer'] ?? '') === (string) $kom['id_komputer']; ?>
                        <option value="<?= e((string) $kom['id_komputer']) ?>"<?= $dipilih ? ' selected' : '' ?>>
                            <?= e($kom['kode_komputer'] . ' (' . $kom['tipe'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($error['id_komputer'])): ?>
                    <div class="pesan-error"><?= e($error['id_komputer']) ?></div>
                <?php endif; ?>
            </div>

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
                <?php if (!empty($error['id_pelanggan'])): ?>
                    <div class="pesan-error"><?= e($error['id_pelanggan']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-grup">
                <label for="id_paket">Paket Tarif <span class="wajib">*</span></label>
                <select id="id_paket" name="id_paket" required>
                    <option value="">-- Pilih Paket --</option>
                    <?php foreach ($daftar_paket as $pkt): ?>
                        <?php $dipilih = (string) ($old['id_paket'] ?? '') === (string) $pkt['id_paket']; ?>
                        <option value="<?= e((string) $pkt['id_paket']) ?>"<?= $dipilih ? ' selected' : '' ?>>
                            <?= e('[' . $pkt['tipe_komputer'] . '] ' . $pkt['nama_paket'] . ' — ' . rupiah($pkt['harga'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="teks-bantuan">Pastikan tipe paket (Reguler/VIP) sesuai dengan tipe komputer yang dipilih.</div>
                <?php if (!empty($error['id_paket'])): ?>
                    <div class="pesan-error"><?= e($error['id_paket']) ?></div>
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
                <button type="submit" class="tombol tombol-utama">Mulai Sesi</button>
                <a href="<?= $base ?>billing/index.php" class="tombol tombol-sekunder">Batal</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<?php require $base . 'layout/footer.php'; ?>
