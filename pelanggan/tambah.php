<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// TODO (Arkan): Proses POST tambah pelanggan (FR-PLG-03) + validasi tabel docs/03 bagian 4.
// dibuat_pada terisi otomatis oleh database. Sukses → set_flash + redirect('index.php').

// KONTRAK DATA untuk frontend:
//   $old    array isian lama: nama, no_hp, email, alamat
//   $error  array pesan error per field (kunci sama dengan $old)

$old   = ['nama' => '', 'no_hp' => '', 'email' => '', 'alamat' => '']; // DUMMY
$error = []; // DUMMY

$judul = 'Tambah Pelanggan';
$menu  = 'pelanggan';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-kepala">
    <div>
        <h2>Form pelanggan baru</h2>
        <p>Kolom bertanda * wajib diisi.</p>
    </div>
    <a href="<?= $base ?>pelanggan/index.php" class="btn">Kembali</a>
</div>

<div class="kartu">
    <div class="kartu-isi">
        <?php if (!empty($error)): ?>
            <div class="flash flash-gagal">Periksa kembali isian yang ditandai.</div>
        <?php endif; ?>

        <form method="post" action="<?= $base ?>pelanggan/tambah.php">
            <div class="form-grid">
                <div>
                    <label class="label" for="nama">Nama <span class="wajib">*</span></label>
                    <input class="input<?= isset($error['nama']) ? ' salah' : '' ?>" type="text" id="nama" name="nama"
                           value="<?= e($old['nama'] ?? '') ?>" minlength="3" maxlength="100" pattern="[A-Za-z .']+" required>
                    <div class="bantuan">Huruf, spasi, titik, dan apostrof. 3–100 karakter.</div>
                    <?php if (isset($error['nama'])): ?>
                        <div class="pesan-salah"><?= e($error['nama']) ?></div>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="label" for="no_hp">No. HP <span class="wajib">*</span></label>
                    <input class="input<?= isset($error['no_hp']) ? ' salah' : '' ?>" type="text" id="no_hp" name="no_hp"
                           value="<?= e($old['no_hp'] ?? '') ?>" pattern="08[0-9]{8,13}" maxlength="15" placeholder="08xxxxxxxxxx" required>
                    <div class="bantuan">Diawali 08, 10–15 digit.</div>
                    <?php if (isset($error['no_hp'])): ?>
                        <div class="pesan-salah"><?= e($error['no_hp']) ?></div>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="label" for="email">Email</label>
                    <input class="input<?= isset($error['email']) ? ' salah' : '' ?>" type="email" id="email" name="email"
                           value="<?= e($old['email'] ?? '') ?>" maxlength="100" placeholder="Opsional">
                    <?php if (isset($error['email'])): ?>
                        <div class="pesan-salah"><?= e($error['email']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="penuh">
                    <label class="label" for="alamat">Alamat</label>
                    <textarea class="input<?= isset($error['alamat']) ? ' salah' : '' ?>" id="alamat" name="alamat"
                              maxlength="255" placeholder="Opsional"><?= e($old['alamat'] ?? '') ?></textarea>
                    <?php if (isset($error['alamat'])): ?>
                        <div class="pesan-salah"><?= e($error['alamat']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-aksi">
                <button type="submit" class="btn btn-utama">Simpan</button>
                <a href="<?= $base ?>pelanggan/index.php" class="btn">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require $base . 'layout/footer.php'; ?>
