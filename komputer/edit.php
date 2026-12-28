<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// KONTRAK DATA untuk frontend:
//   $id_komputer     int id komputer yang diedit
//   $sedang_dipakai  bool true jika komputer punya sesi Aktif
//   $old             array isian: kode_komputer, tipe, spesifikasi, kondisi, keterangan
//                    (GET: dari database, POST gagal: isian pengguna)
//   $error           array pesan error per field

$id_komputer = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id_komputer || $id_komputer < 1) {
    set_flash('gagal', 'Data tidak ditemukan.');
    redirect($base . 'komputer/index.php');
}

$stmt = mysqli_prepare($koneksi, 'SELECT * FROM komputer WHERE id_komputer = ?');
if (!$stmt) {
    set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.');
    redirect($base . 'komputer/index.php');
}
mysqli_stmt_bind_param($stmt, 'i', $id_komputer);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.');
    redirect($base . 'komputer/index.php');
}
$result = mysqli_stmt_get_result($stmt);
$komputer = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if (!$komputer) {
    set_flash('gagal', 'Data tidak ditemukan.');
    redirect($base . 'komputer/index.php');
}

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT id_transaksi FROM transaksi WHERE id_komputer = ? AND status = 'Aktif' LIMIT 1"
);
if (!$stmt) {
    set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.');
    redirect($base . 'komputer/index.php');
}
mysqli_stmt_bind_param($stmt, 'i', $id_komputer);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.');
    redirect($base . 'komputer/index.php');
}
$result = mysqli_stmt_get_result($stmt);
$sedang_dipakai = $result ? mysqli_num_rows($result) > 0 : false;
mysqli_stmt_close($stmt);

$old = [
    'kode_komputer' => $komputer['kode_komputer'],
    'tipe'          => $komputer['tipe'],
    'spesifikasi'   => $komputer['spesifikasi'] ?? '',
    'kondisi'       => $komputer['kondisi'],
    'keterangan'    => $komputer['keterangan'] ?? '',
];
$error = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['kode_komputer'] = strtoupper(trim((string) ($_POST['kode_komputer'] ?? '')));
    $old['tipe']          = trim((string) ($_POST['tipe'] ?? ''));
    $old['spesifikasi']   = trim((string) ($_POST['spesifikasi'] ?? ''));
    $old['kondisi']       = $sedang_dipakai ? $komputer['kondisi'] : trim((string) ($_POST['kondisi'] ?? ''));
    $old['keterangan']    = trim((string) ($_POST['keterangan'] ?? ''));

    if ($old['kode_komputer'] === '') {
        $error['kode_komputer'] = 'Kode komputer wajib diisi.';
    } elseif (!preg_match('/^PC-\d{2,3}$/', $old['kode_komputer'])) {
        $error['kode_komputer'] = 'Format kode harus PC-01 s.d. PC-999.';
    }
    if (!in_array($old['tipe'], ['Reguler', 'VIP'], true)) {
        $error['tipe'] = 'Tipe komputer tidak valid.';
    }
    if ($old['spesifikasi'] !== '' && strlen($old['spesifikasi']) > 255) {
        $error['spesifikasi'] = 'Spesifikasi maksimal 255 karakter.';
    }
    if (!in_array($old['kondisi'], ['Baik', 'Perbaikan'], true)) {
        $error['kondisi'] = 'Kondisi tidak valid.';
    }
    if (
        $sedang_dipakai
        && (
            $komputer['kondisi'] === 'Perbaikan'
            || (isset($_POST['kondisi']) && trim((string) $_POST['kondisi']) === 'Perbaikan')
        )
    ) {
        $error['kondisi'] = 'Komputer sedang dipakai, hentikan sesinya dulu sebelum diubah ke Perbaikan.';
    }
    if ($old['keterangan'] !== '' && strlen($old['keterangan']) > 255) {
        $error['keterangan'] = 'Keterangan maksimal 255 karakter.';
    }

    if (!isset($error['kode_komputer']) && empty($error)) {
        $stmt = mysqli_prepare(
            $koneksi,
            'SELECT id_komputer FROM komputer WHERE kode_komputer = ? AND id_komputer != ?'
        );
        if (!$stmt) {
            $error['database'] = 'Terjadi kesalahan pada database. Silakan coba lagi.';
        } else {
            mysqli_stmt_bind_param($stmt, 'si', $old['kode_komputer'], $id_komputer);
            if (!mysqli_stmt_execute($stmt)) {
                $error['database'] = 'Terjadi kesalahan pada database. Silakan coba lagi.';
            } else {
                $result = mysqli_stmt_get_result($stmt);
                if ($result && mysqli_num_rows($result) > 0) {
                    $error['kode_komputer'] = 'Kode ' . $old['kode_komputer'] . ' sudah dipakai.';
                }
            }
            mysqli_stmt_close($stmt);
        }
    }

    if (empty($error)) {
        $spesifikasi = $old['spesifikasi'] === '' ? null : $old['spesifikasi'];
        $keterangan  = $old['keterangan'] === '' ? null : $old['keterangan'];

        $stmt = mysqli_prepare(
            $koneksi,
            'UPDATE komputer SET kode_komputer = ?, tipe = ?, spesifikasi = ?, kondisi = ?, keterangan = ? WHERE id_komputer = ?'
        );
        if (!$stmt) {
            set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.');
        } else {
            mysqli_stmt_bind_param(
                $stmt,
                'sssssi',
                $old['kode_komputer'],
                $old['tipe'],
                $spesifikasi,
                $old['kondisi'],
                $keterangan,
                $id_komputer
            );
            if (mysqli_stmt_execute($stmt)) {
                set_flash('sukses', 'Data komputer ' . $old['kode_komputer'] . ' berhasil diperbarui.');
                mysqli_stmt_close($stmt);
                redirect($base . 'komputer/index.php');
            } else {
                set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.');
            }
            mysqli_stmt_close($stmt);
        }
    }
}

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
