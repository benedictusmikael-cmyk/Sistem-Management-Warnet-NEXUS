<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// ----- 1. Ambil paket yang diedit (?id=) -----
$id = trim($_GET['id'] ?? '');

$paket = null;
if (ctype_digit($id)) {
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM paket WHERE id_paket = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $paket = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

if (!$paket) {
    set_flash('gagal', 'Data tidak ditemukan.');
    redirect('index.php');
}

$id_paket = (int) $paket['id_paket'];

// BR-10: paket yang sudah pernah dipakai di transaksi dikunci jenis & tipe komputernya
$stmt = mysqli_prepare($koneksi, "SELECT COUNT(*) AS jumlah FROM transaksi WHERE id_paket = ?");
mysqli_stmt_bind_param($stmt, 'i', $id_paket);
mysqli_stmt_execute($stmt);
$sudah_dipakai = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['jumlah'] > 0;

// GET: form terisi data lama (tarif_lebih NULL ditampilkan kosong)
$old = [
    'nama_paket'    => $paket['nama_paket'],
    'jenis'         => $paket['jenis'],
    'tipe_komputer' => $paket['tipe_komputer'],
    'durasi_menit'  => $paket['durasi_menit'],
    'harga'         => $paket['harga'],
    'tarif_lebih'   => $paket['tarif_lebih'] ?? '',
    'aktif'         => (int) $paket['aktif'],
    'keterangan'    => $paket['keterangan'] ?? '',
];
$error = [];

// ----- 2. Proses POST (FR-PKT-04) -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nama_paket']    = trim($_POST['nama_paket'] ?? '');
    $old['durasi_menit']  = trim($_POST['durasi_menit'] ?? '');
    $old['harga']         = trim($_POST['harga'] ?? '');
    $old['tarif_lebih']   = trim($_POST['tarif_lebih'] ?? '');
    $old['keterangan']    = trim($_POST['keterangan'] ?? '');
    $old['aktif']         = isset($_POST['aktif']) ? 1 : 0;

    // ----- Validasi docs/03 bagian 5 -----
    if ($sudah_dipakai) {
        // Field jenis & tipe di form berstatus disabled, jadi TIDAK terkirim.
        // Nilai diambil dari database. Jika ada yang tetap mengirim nilai berbeda, tolak (BR-10).
        if (isset($_POST['jenis']) && $_POST['jenis'] !== $paket['jenis']) {
            $error['jenis'] = 'Jenis paket tidak bisa diubah karena sudah dipakai di transaksi.';
        }
        if (isset($_POST['tipe_komputer']) && $_POST['tipe_komputer'] !== $paket['tipe_komputer']) {
            $error['tipe_komputer'] = 'Tipe komputer tidak bisa diubah karena paket sudah dipakai di transaksi.';
        }
        $old['jenis']         = $paket['jenis'];
        $old['tipe_komputer'] = $paket['tipe_komputer'];
    } else {
        $old['jenis']         = trim($_POST['jenis'] ?? '');
        $old['tipe_komputer'] = trim($_POST['tipe_komputer'] ?? '');

        if (!in_array($old['jenis'], ['Per Jam', 'Paket'], true)) {
            $error['jenis'] = 'Jenis paket tidak valid.';
        }
        if (!in_array($old['tipe_komputer'], ['Reguler', 'VIP'], true)) {
            $error['tipe_komputer'] = 'Tipe komputer tidak valid.';
        }
    }

    $panjang_nama = mb_strlen($old['nama_paket']);
    if ($panjang_nama < 3 || $panjang_nama > 50) {
        $error['nama_paket'] = 'Nama paket wajib diisi (3–50 karakter).';
    } else {
        // Nama paket harus unik, mengabaikan paket ini sendiri
        $stmt = mysqli_prepare($koneksi, "SELECT id_paket FROM paket WHERE nama_paket = ? AND id_paket <> ?");
        mysqli_stmt_bind_param($stmt, 'si', $old['nama_paket'], $id_paket);
        mysqli_stmt_execute($stmt);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            $error['nama_paket'] = 'Nama paket sudah ada.';
        }
    }

    $harga = (int) $old['harga'];
    if (!ctype_digit($old['harga']) || $harga < 1000 || $harga > 1000000 || $harga % 100 !== 0) {
        $error['harga'] = 'Harga harus Rp 1.000 – Rp 1.000.000, kelipatan Rp 100.';
    }

    if ($old['jenis'] === 'Per Jam') {
        // Per Jam dipaksa 60 menit dan tanpa tarif lebih
        $old['durasi_menit'] = 60;
        $old['tarif_lebih']  = '';
        $durasi_menit = 60;
        $tarif_lebih  = null;
    } else {
        $durasi_menit = (int) $old['durasi_menit'];
        if ($old['durasi_menit'] === '') {
            $error['durasi_menit'] = 'Durasi wajib diisi untuk jenis Paket.';
        } elseif (!ctype_digit($old['durasi_menit']) || $durasi_menit < 15 || $durasi_menit > 1440 || $durasi_menit % 15 !== 0) {
            $error['durasi_menit'] = 'Durasi harus 15–1440 menit dan kelipatan 15.';
        }

        $tarif_lebih = (int) $old['tarif_lebih'];
        if ($old['tarif_lebih'] === '') {
            $error['tarif_lebih'] = 'Tarif lebih wajib diisi untuk jenis Paket.';
        } elseif (!ctype_digit($old['tarif_lebih']) || $tarif_lebih < 1000 || $tarif_lebih > 100000 || $tarif_lebih % 100 !== 0) {
            $error['tarif_lebih'] = 'Tarif lebih harus Rp 1.000 – Rp 100.000 per jam.';
        }
    }

    if (mb_strlen($old['keterangan']) > 255) {
        $error['keterangan'] = 'Keterangan maksimal 255 karakter.';
    }

    if (empty($error)) {
        $keterangan = $old['keterangan'] === '' ? null : $old['keterangan'];

        // BR-17: harga baru hanya berlaku untuk sesi berikutnya, karena sesi yang
        // sedang berjalan sudah menyimpan snapshot harga di tabel transaksi.
        $stmt = mysqli_prepare($koneksi,
            "UPDATE paket
             SET nama_paket = ?, jenis = ?, tipe_komputer = ?, durasi_menit = ?,
                 harga = ?, tarif_lebih = ?, aktif = ?, keterangan = ?
             WHERE id_paket = ?");
        mysqli_stmt_bind_param($stmt, 'sssiiiisi',
            $old['nama_paket'], $old['jenis'], $old['tipe_komputer'], $durasi_menit,
            $harga, $tarif_lebih, $old['aktif'], $keterangan, $id_paket);

        if (mysqli_stmt_execute($stmt)) {
            set_flash('sukses', 'Data ' . $old['nama_paket'] . ' berhasil diperbarui.');
            redirect('index.php');
        }
        set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.'); // NFR-10
    }
    // Gagal validasi: tidak redirect, form tampil lagi dengan $old dan $error
}

// KONTRAK DATA untuk frontend:
//   $id_paket       int id paket yang diedit
//   $sudah_dipakai  bool true jika paket pernah dipakai di transaksi
//   $old            array isian: nama_paket, jenis, tipe_komputer, durasi_menit,
//                   harga, tarif_lebih, aktif (1|0), keterangan
//                   (GET: dari database, POST gagal: isian pengguna)
//   $error          array pesan error per field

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
