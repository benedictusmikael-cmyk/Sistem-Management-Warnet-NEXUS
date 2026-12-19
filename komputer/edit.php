<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';

// TODO (Arkan): Validasi ?id= (tidak valid → 'Data tidak ditemukan.'), proses POST edit (FR-KOM-04).
// Cek duplikat kode mengabaikan dirinya sendiri. Jika $sedang_dipakai, field kondisi disabled
// sehingga TIDAK terkirim: pakai kondisi dari database, bukan $_POST (BR-04).

// KONTRAK DATA untuk frontend:
//   $id_komputer     int id komputer yang diedit
//   $sedang_dipakai  bool true jika komputer punya sesi Aktif
//   $old             array isian: kode_komputer, tipe, spesifikasi, kondisi, keterangan
//                    (GET: dari database, POST gagal: isian pengguna)
//   $error           array pesan error per field

$id_komputer    = 1;    // DUMMY
$sedang_dipakai = true; // DUMMY
$old = [ // DUMMY
    'kode_komputer' => 'PC-01',
    'tipe'          => 'Reguler',
    'spesifikasi'   => 'Core i5-12400F, RTX 3060, 16GB',
    'kondisi'       => 'Baik',
    'keterangan'    => '',
];
$error = []; // DUMMY

$judul = 'Edit Komputer';
$menu  = 'komputer';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-kepala">
    <div>
        <h2>Ubah data <?= e($old['kode_komputer']) ?></h2>
        <p>Kode boleh diubah selama tidak sama dengan komputer lain.</p>
    </div>
    <a href="<?= $base ?>komputer/index.php" class="btn">Kembali</a>
</div>

<div class="kartu">
    <div class="kartu-isi">
        <?php if (!empty($error)): ?>
            <div class="flash flash-gagal">Periksa kembali isian yang ditandai.</div>
        <?php endif; ?>

        <form method="post" action="<?= $base ?>komputer/edit.php?id=<?= e($id_komputer) ?>">
            <div class="form-grid">
                <div>
                    <label class="label" for="kode_komputer">Kode Komputer <span class="wajib">*</span></label>
                    <input class="input<?= isset($error['kode_komputer']) ? ' salah' : '' ?>" type="text" id="kode_komputer" name="kode_komputer"
                           value="<?= e($old['kode_komputer'] ?? '') ?>" pattern="[Pp][Cc]-[0-9]{2,3}" maxlength="6" required>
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
                           value="<?= e($old['spesifikasi'] ?? '') ?>" maxlength="255">
                    <?php if (isset($error['spesifikasi'])): ?>
                        <div class="pesan-salah"><?= e($error['spesifikasi']) ?></div>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="label" for="kondisi">Kondisi <span class="wajib">*</span></label>
                    <!-- BR-04: komputer yang sedang dipakai tidak boleh diubah ke Perbaikan -->
                    <select class="input<?= isset($error['kondisi']) ? ' salah' : '' ?>" id="kondisi" name="kondisi" required
                        <?= $sedang_dipakai ? 'disabled' : '' ?>>
                        <?php foreach (['Baik', 'Perbaikan'] as $opsi): ?>
                            <option value="<?= e($opsi) ?>" <?= ($old['kondisi'] ?? '') === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($sedang_dipakai): ?>
                        <div class="bantuan">Komputer sedang dipakai, hentikan sesinya dulu sebelum diubah ke Perbaikan.</div>
                    <?php endif; ?>
                    <?php if (isset($error['kondisi'])): ?>
                        <div class="pesan-salah"><?= e($error['kondisi']) ?></div>
                    <?php endif; ?>
                </div>

                <div>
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
                <a href="<?= $base ?>komputer/index.php" class="btn">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require $base . 'layout/footer.php'; ?>
