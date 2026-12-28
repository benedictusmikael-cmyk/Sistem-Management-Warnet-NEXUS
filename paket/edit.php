<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// TODO (Arkan): Validasi ?id= (tidak valid → 'Data tidak ditemukan.'), proses POST edit (FR-PKT-04).
// Jika $sudah_dipakai, field jenis & tipe_komputer disabled sehingga TIDAK terkirim:
// pakai nilai dari database, bukan $_POST (BR-10).

// KONTRAK DATA untuk frontend:
//   $id_paket       int id paket yang diedit
//   $sudah_dipakai  bool true jika paket pernah dipakai di transaksi
//   $old            array isian: nama_paket, jenis, tipe_komputer, durasi_menit,
//                   harga, tarif_lebih, aktif (1|0), keterangan (GET: dari database)
//   $error          array pesan error per field

$id_paket      = 4;    // DUMMY
$sudah_dipakai = true; // DUMMY
$old = [ // DUMMY
    'nama_paket'    => 'Paket Reguler 3 Jam',
    'jenis'         => 'Paket',
    'tipe_komputer' => 'Reguler',
    'durasi_menit'  => 180,
    'harga'         => 15000,
    'tarif_lebih'   => 6000,
    'aktif'         => 1,
    'keterangan'    => 'Paling laris',
];
$error = []; // DUMMY

$judul = 'Edit Paket';
$menu  = 'paket';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-kepala">
    <div>
        <h2>Ubah paket <?= e($old['nama_paket']) ?></h2>
        <p>Kolom bertanda * wajib diisi.</p>
    </div>
    <a href="<?= $base ?>paket/index.php" class="btn">Kembali</a>
</div>

<!-- BR-17 -->
<div class="info-kotak">Perubahan harga hanya berlaku untuk sesi yang dimulai setelah disimpan.</div>

<div class="kartu">
    <div class="kartu-isi">
        <?php if (!empty($error)): ?>
            <div class="flash flash-gagal">Periksa kembali isian yang ditandai.</div>
        <?php endif; ?>

        <form method="post" action="<?= $base ?>paket/edit.php?id=<?= e($id_paket) ?>">
            <div class="form-grid">
                <div class="penuh">
                    <label class="label" for="nama_paket">Nama Paket <span class="wajib">*</span></label>
                    <input class="input<?= isset($error['nama_paket']) ? ' salah' : '' ?>" type="text" id="nama_paket" name="nama_paket"
                           value="<?= e($old['nama_paket'] ?? '') ?>" minlength="3" maxlength="50" required>
                    <?php if (isset($error['nama_paket'])): ?>
                        <div class="pesan-salah"><?= e($error['nama_paket']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- BR-10: jenis & tipe paket yang sudah dipakai dikunci -->
                <div>
                    <label class="label" for="jenis">Jenis <span class="wajib">*</span></label>
                    <select class="input<?= isset($error['jenis']) ? ' salah' : '' ?>" id="jenis" name="jenis" required
                        <?= $sudah_dipakai ? 'disabled' : '' ?>>
                        <?php foreach (['Per Jam', 'Paket'] as $opsi): ?>
                            <option value="<?= e($opsi) ?>" <?= ($old['jenis'] ?? '') === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($error['jenis'])): ?>
                        <div class="pesan-salah"><?= e($error['jenis']) ?></div>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="label" for="tipe_komputer">Tipe Komputer <span class="wajib">*</span></label>
                    <select class="input<?= isset($error['tipe_komputer']) ? ' salah' : '' ?>" id="tipe_komputer" name="tipe_komputer" required
                        <?= $sudah_dipakai ? 'disabled' : '' ?>>
                        <?php foreach (['Reguler', 'VIP'] as $opsi): ?>
                            <option value="<?= e($opsi) ?>" <?= ($old['tipe_komputer'] ?? '') === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($error['tipe_komputer'])): ?>
                        <div class="pesan-salah"><?= e($error['tipe_komputer']) ?></div>
                    <?php endif; ?>
                </div>

                <?php if ($sudah_dipakai): ?>
                    <div class="penuh bantuan">Jenis dan tipe komputer tidak bisa diubah karena paket sudah dipakai di transaksi.</div>
                <?php endif; ?>

                <div>
                    <label class="label" for="harga">Harga (Rp) <span class="wajib">*</span></label>
                    <input class="input<?= isset($error['harga']) ? ' salah' : '' ?>" type="number" id="harga" name="harga"
                           value="<?= e($old['harga'] ?? '') ?>" min="1000" max="1000000" step="100" required>
                    <?php if (isset($error['harga'])): ?>
                        <div class="pesan-salah"><?= e($error['harga']) ?></div>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="label" for="durasi_menit">Durasi (menit)</label>
                    <input class="input<?= isset($error['durasi_menit']) ? ' salah' : '' ?>" type="number" id="durasi_menit" name="durasi_menit"
                           value="<?= e($old['durasi_menit'] ?? '') ?>" min="15" max="1440" step="15">
                    <div class="bantuan">Wajib untuk jenis Paket (15–1440, kelipatan 15). Per Jam otomatis 60.</div>
                    <?php if (isset($error['durasi_menit'])): ?>
                        <div class="pesan-salah"><?= e($error['durasi_menit']) ?></div>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="label" for="tarif_lebih">Tarif Lebih (Rp/jam)</label>
                    <input class="input<?= isset($error['tarif_lebih']) ? ' salah' : '' ?>" type="number" id="tarif_lebih" name="tarif_lebih"
                           value="<?= e($old['tarif_lebih'] ?? '') ?>" min="1000" max="100000" step="100">
                    <div class="bantuan">Wajib untuk jenis Paket. Per Jam dikosongkan otomatis.</div>
                    <?php if (isset($error['tarif_lebih'])): ?>
                        <div class="pesan-salah"><?= e($error['tarif_lebih']) ?></div>
                    <?php endif; ?>
                </div>

                <div>
                    <span class="label">Status</span>
                    <label>
                        <input type="checkbox" name="aktif" value="1" <?= (int) ($old['aktif'] ?? 1) === 1 ? 'checked' : '' ?>>
                        Aktif (tampil di form Mulai Sesi)
                    </label>
                </div>

                <div class="penuh">
                    <label class="label" for="keterangan">Keterangan</label>
                    <input class="input<?= isset($error['keterangan']) ? ' salah' : '' ?>" type="text" id="keterangan" name="keterangan"
                           value="<?= e($old['keterangan'] ?? '') ?>" maxlength="255">
                    <?php if (isset($error['keterangan'])): ?>
                        <div class="pesan-salah"><?= e($error['keterangan']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-aksi">
                <button type="submit" class="btn btn-utama">Simpan Perubahan</button>
                <a href="<?= $base ?>paket/index.php" class="btn">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require $base . 'layout/footer.php'; ?>
