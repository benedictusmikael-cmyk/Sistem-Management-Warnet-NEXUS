<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// GET: form kosong
$old   = ['nama' => '', 'no_hp' => '', 'email' => '', 'alamat' => ''];
$error = [];

// ----- Proses POST (FR-PLG-03) -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nama']   = trim($_POST['nama'] ?? '');
    $old['no_hp']  = trim($_POST['no_hp'] ?? '');
    $old['email']  = trim($_POST['email'] ?? '');
    $old['alamat'] = trim($_POST['alamat'] ?? '');

    // Validasi docs/03 bagian 4
    $panjang_nama = mb_strlen($old['nama']);
    if ($panjang_nama < 3 || $panjang_nama > 100) {
        $error['nama'] = 'Nama wajib diisi (3–100 huruf).';
    } elseif (!preg_match("/^[A-Za-z .']+$/", $old['nama'])) {
        $error['nama'] = 'Nama hanya boleh berisi huruf, spasi, titik, dan apostrof.';
    }

    if (!preg_match('/^08\d{8,13}$/', $old['no_hp'])) {
        $error['no_hp'] = 'No. HP harus diawali 08 dan berisi 10–15 digit.';
    } else {
        // No. HP harus unik: cari pemilik nomor ini
        $stmt = mysqli_prepare($koneksi, "SELECT nama FROM pelanggan WHERE no_hp = ?");
        mysqli_stmt_bind_param($stmt, 's', $old['no_hp']);
        mysqli_stmt_execute($stmt);
        $pemilik = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if ($pemilik) {
            $error['no_hp'] = 'No. HP sudah terdaftar atas nama ' . $pemilik['nama'] . '.';
        }
    }

    // Email opsional; jika diisi harus format email dan maksimal 100 karakter
    if ($old['email'] !== '' && (mb_strlen($old['email']) > 100 || !filter_var($old['email'], FILTER_VALIDATE_EMAIL))) {
        $error['email'] = 'Format email tidak valid.';
    }

    if (mb_strlen($old['alamat']) > 255) {
        $error['alamat'] = 'Alamat maksimal 255 karakter.';
    }

    if (empty($error)) {
        // Isian opsional yang kosong disimpan NULL (tampil '-')
        $email  = $old['email'] === '' ? null : $old['email'];
        $alamat = $old['alamat'] === '' ? null : $old['alamat'];

        // dibuat_pada (tanggal daftar) terisi otomatis oleh DEFAULT CURRENT_TIMESTAMP
        $stmt = mysqli_prepare($koneksi, "INSERT INTO pelanggan (nama, no_hp, email, alamat) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'ssss', $old['nama'], $old['no_hp'], $email, $alamat);

        if (mysqli_stmt_execute($stmt)) {
            set_flash('sukses', 'Pelanggan ' . $old['nama'] . ' berhasil ditambahkan.');
            redirect('index.php');
        }
        set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.'); // NFR-10
    }
    // Gagal validasi: tidak redirect, form tampil lagi dengan $old dan $error
}

// KONTRAK DATA untuk frontend:
//   $old    array isian lama: nama, no_hp, email, alamat
//   $error  array pesan error per field (kunci sama dengan $old)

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
