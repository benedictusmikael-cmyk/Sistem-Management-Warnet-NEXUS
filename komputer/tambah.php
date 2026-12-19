<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';

// TODO (Arkan): Proses POST tambah komputer (FR-KOM-03) + validasi tabel docs/03 bagian 3.
// Kode diubah ke huruf besar sebelum disimpan. Sukses → set_flash + redirect('index.php').

// KONTRAK DATA untuk frontend:
//   $old    array isian lama: kode_komputer, tipe, spesifikasi, kondisi, keterangan
//   $error  array pesan error per field (kunci sama dengan $old)

$old   = ['kode_komputer' => '', 'tipe' => 'Reguler', 'spesifikasi' => '', 'kondisi' => 'Baik', 'keterangan' => '']; // DUMMY
$error = []; // DUMMY

$judul = 'Tambah Komputer';
$menu  = 'komputer';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-kepala">
    <div>
        <h2>Form komputer baru</h2>
        <p>Kolom bertanda * wajib diisi.</p>
    </div>
    <a href="<?= $base ?>komputer/index.php" class="btn">Kembali</a>
</div>

<div class="kartu">
    <div class="kartu-isi">
        <?php if (!empty($error)): ?>
            <div class="flash flash-gagal">Periksa kembali isian yang ditandai.</div>
        <?php endif; ?>

        <form method="post" action="<?= $base ?>komputer/tambah.php">
            <div class="form-grid">
                <div>
                    <label class="label" for="kode_komputer">Kode Komputer <span class="wajib">*</span></label>
                    <input class="input<?= isset($error['kode_komputer']) ? ' salah' : '' ?>" type="text" id="kode_komputer" name="kode_komputer"
                           value="<?= e($old['kode_komputer'] ?? '') ?>" pattern="[Pp][Cc]-[0-9]{2,3}" maxlength="6" placeholder="PC-11" required>
                    <div class="bantuan">Format PC-01 s.d. PC-999.</div>
                    <?php if (isset($error['kode_komputer'])): ?>
                        <div class="pesan-salah"><?= e($error['kode_komputer']) ?></div>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="label" for="tipe">Tipe <span class="wajib">*</span></label>
                    <select class="input<?= isset($error['tipe']) ? ' salah' : '' ?>" id="tipe" name="tipe" required>
                        <?php foreach (['Reguler', 'VIP'] as $opsi): ?>
                            <option value="<?= e($opsi) ?>" <?= ($old['tipe'] ?? '') === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($error['tipe'])): ?>
                        <div class="pesan-salah"><?= e($error['tipe']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="penuh">
                    <label class="label" for="spesifikasi">Spesifikasi</label>
                    <input class="input<?= isset($error['spesifikasi']) ? ' salah' : '' ?>" type="text" id="spesifikasi" name="spesifikasi"
                           value="<?= e($old['spesifikasi'] ?? '') ?>" maxlength="255" placeholder="Contoh: Core i5-12400F, RTX 3060, 16GB">
                    <?php if (isset($error['spesifikasi'])): ?>
                        <div class="pesan-salah"><?= e($error['spesifikasi']) ?></div>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="label" for="kondisi">Kondisi <span class="wajib">*</span></label>
                    <select class="input<?= isset($error['kondisi']) ? ' salah' : '' ?>" id="kondisi" name="kondisi" required>
                        <?php foreach (['Baik', 'Perbaikan'] as $opsi): ?>
                            <option value="<?= e($opsi) ?>" <?= ($old['kondisi'] ?? '') === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($error['kondisi'])): ?>
                        <div class="pesan-salah"><?= e($error['kondisi']) ?></div>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="label" for="keterangan">Keterangan</label>
                    <input class="input<?= isset($error['keterangan']) ? ' salah' : '' ?>" type="text" id="keterangan" name="keterangan"
                           value="<?= e($old['keterangan'] ?? '') ?>" maxlength="255" placeholder="Opsional">
                    <?php if (isset($error['keterangan'])): ?>
                        <div class="pesan-salah"><?= e($error['keterangan']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-aksi">
                <button type="submit" class="btn btn-utama">Simpan</button>
                <a href="<?= $base ?>komputer/index.php" class="btn">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require $base . 'layout/footer.php'; ?>
