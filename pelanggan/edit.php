<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// TODO (Arkan): Validasi ?id= (tidak valid → 'Data tidak ditemukan.'), proses POST edit (FR-PLG-04).
// Cek duplikat no. HP mengabaikan dirinya sendiri.

// KONTRAK DATA untuk frontend:
//   $id_pelanggan  int id pelanggan yang diedit
//   $old           array isian: nama, no_hp, email, alamat (GET: dari database)
//   $error         array pesan error per field

$id_pelanggan = 1; // DUMMY
$old = [ // DUMMY
    'nama'   => 'Budi Santoso',
    'no_hp'  => '081234567890',
    'email'  => 'budi@contoh.com',
    'alamat' => 'Jl. Melati No. 5',
];
$error = []; // DUMMY

$judul = 'Edit Pelanggan';
$menu  = 'pelanggan';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-kepala">
    <div>
        <h2>Ubah data pelanggan</h2>
        <p>Kolom bertanda * wajib diisi.</p>
    </div>
    <a href="<?= $base ?>pelanggan/index.php" class="btn">Kembali</a>
</div>

<div class="kartu">
    <div class="kartu-isi">
        <?php if (!empty($error)): ?>
            <div class="flash flash-gagal">Periksa kembali isian yang ditandai.</div>
        <?php endif; ?>

        <form method="post" action="<?= $base ?>pelanggan/edit.php?id=<?= e($id_pelanggan) ?>">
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
                           value="<?= e($old['no_hp'] ?? '') ?>" pattern="08[0-9]{8,13}" maxlength="15" required>
                    <div class="bantuan">Diawali 08, 10–15 digit.</div>
                    <?php if (isset($error['no_hp'])): ?>
                        <div class="pesan-salah"><?= e($error['no_hp']) ?></div>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="label" for="email">Email</label>
                    <input class="input<?= isset($error['email']) ? ' salah' : '' ?>" type="email" id="email" name="email"
                           value="<?= e($old['email'] ?? '') ?>" maxlength="100">
                    <?php if (isset($error['email'])): ?>
                        <div class="pesan-salah"><?= e($error['email']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="penuh">
                    <label class="label" for="alamat">Alamat</label>
                    <textarea class="input<?= isset($error['alamat']) ? ' salah' : '' ?>" id="alamat" name="alamat"
                              maxlength="255"><?= e($old['alamat'] ?? '') ?></textarea>
                    <?php if (isset($error['alamat'])): ?>
                        <div class="pesan-salah"><?= e($error['alamat']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-aksi">
                <button type="submit" class="btn btn-utama">Simpan Perubahan</button>
                <a href="<?= $base ?>pelanggan/index.php" class="btn">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require $base . 'layout/footer.php'; ?>
