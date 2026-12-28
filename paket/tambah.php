<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// GET: form kosong, checkbox aktif tercentang (FR-PKT-03)
$old = [
    'nama_paket'    => '',
    'jenis'         => 'Per Jam',
    'tipe_komputer' => 'Reguler',
    'durasi_menit'  => '',
    'harga'         => '',
    'tarif_lebih'   => '',
    'aktif'         => 1,
    'keterangan'    => '',
];
$error = [];

// ----- Proses POST (FR-PKT-03) -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nama_paket']    = trim($_POST['nama_paket'] ?? '');
    $old['jenis']         = trim($_POST['jenis'] ?? '');
    $old['tipe_komputer'] = trim($_POST['tipe_komputer'] ?? '');
    $old['durasi_menit']  = trim($_POST['durasi_menit'] ?? '');
    $old['harga']         = trim($_POST['harga'] ?? '');
    $old['tarif_lebih']   = trim($_POST['tarif_lebih'] ?? '');
    $old['keterangan']    = trim($_POST['keterangan'] ?? '');
    // Checkbox yang tidak dicentang tidak terkirim sama sekali
    $old['aktif']         = isset($_POST['aktif']) ? 1 : 0;

    // ----- Validasi docs/03 bagian 5 -----
    $panjang_nama = mb_strlen($old['nama_paket']);
    if ($panjang_nama < 3 || $panjang_nama > 50) {
        $error['nama_paket'] = 'Nama paket wajib diisi (3–50 karakter).';
    } else {
        // Nama paket harus unik
        $stmt = mysqli_prepare($koneksi, "SELECT id_paket FROM paket WHERE nama_paket = ?");
        mysqli_stmt_bind_param($stmt, 's', $old['nama_paket']);
        mysqli_stmt_execute($stmt);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            $error['nama_paket'] = 'Nama paket sudah ada.';
        }
    }

    if (!in_array($old['jenis'], ['Per Jam', 'Paket'], true)) {
        $error['jenis'] = 'Jenis paket tidak valid.';
    }

    if (!in_array($old['tipe_komputer'], ['Reguler', 'VIP'], true)) {
        $error['tipe_komputer'] = 'Tipe komputer tidak valid.';
    }

    // ctype_digit: hanya angka 0-9 (menolak minus, koma, dan huruf), jadi pasti bilangan bulat
    $harga = (int) $old['harga'];
    if (!ctype_digit($old['harga']) || $harga < 1000 || $harga > 1000000 || $harga % 100 !== 0) {
        $error['harga'] = 'Harga harus Rp 1.000 – Rp 1.000.000, kelipatan Rp 100.';
    }

    if ($old['jenis'] === 'Per Jam') {
        // FR-PKT-03: Per Jam dipaksa 60 menit dan tanpa tarif lebih, apa pun isian pengguna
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

        $stmt = mysqli_prepare($koneksi,
            "INSERT INTO paket (nama_paket, jenis, tipe_komputer, durasi_menit, harga, tarif_lebih, aktif, keterangan)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'sssiiiis',
            $old['nama_paket'], $old['jenis'], $old['tipe_komputer'],
            $durasi_menit, $harga, $tarif_lebih, $old['aktif'], $keterangan);

        if (mysqli_stmt_execute($stmt)) {
            set_flash('sukses', $old['nama_paket'] . ' berhasil ditambahkan.');
            redirect('index.php');
        }
        set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.'); // NFR-10
    }
    // Gagal validasi: tidak redirect, form tampil lagi dengan $old dan $error
}

// KONTRAK DATA untuk frontend:
//   $old    array isian lama: nama_paket, jenis, tipe_komputer, durasi_menit,
//           harga, tarif_lebih, aktif (1|0), keterangan
//   $error  array pesan error per field (kunci sama dengan $old)

$judul = 'Tambah Paket';
$menu  = 'paket';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-kepala">
    <div>
        <h2>Form paket baru</h2>
        <p>Kolom bertanda * wajib diisi.</p>
    </div>
    <a href="<?= $base ?>paket/index.php" class="btn">Kembali</a>
</div>

<div class="kartu">
    <div class="kartu-isi">
        <?php if (!empty($error)): ?>
            <div class="flash flash-gagal">Periksa kembali isian yang ditandai.</div>
        <?php endif; ?>

        <form method="post" action="<?= $base ?>paket/tambah.php">
            <div class="form-grid">
                <div class="penuh">
                    <label class="label" for="nama_paket">Nama Paket <span class="wajib">*</span></label>
                    <input class="input<?= isset($error['nama_paket']) ? ' salah' : '' ?>" type="text" id="nama_paket" name="nama_paket"
                           value="<?= e($old['nama_paket'] ?? '') ?>" minlength="3" maxlength="50" placeholder="Contoh: Paket Reguler 3 Jam" required>
                    <?php if (isset($error['nama_paket'])): ?>
                        <div class="pesan-salah"><?= e($error['nama_paket']) ?></div>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="label" for="jenis">Jenis <span class="wajib">*</span></label>
                    <select class="input<?= isset($error['jenis']) ? ' salah' : '' ?>" id="jenis" name="jenis" required>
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
                    <select class="input<?= isset($error['tipe_komputer']) ? ' salah' : '' ?>" id="tipe_komputer" name="tipe_komputer" required>
                        <?php foreach (['Reguler', 'VIP'] as $opsi): ?>
                            <option value="<?= e($opsi) ?>" <?= ($old['tipe_komputer'] ?? '') === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($error['tipe_komputer'])): ?>
                        <div class="pesan-salah"><?= e($error['tipe_komputer']) ?></div>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="label" for="harga">Harga (Rp) <span class="wajib">*</span></label>
                    <input class="input<?= isset($error['harga']) ? ' salah' : '' ?>" type="number" id="harga" name="harga"
                           value="<?= e($old['harga'] ?? '') ?>" min="1000" max="1000000" step="100" required>
                    <div class="bantuan">Per Jam: harga per 60 menit. Paket: harga total paket.</div>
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
                           value="<?= e($old['keterangan'] ?? '') ?>" maxlength="255" placeholder="Opsional">
                    <?php if (isset($error['keterangan'])): ?>
                        <div class="pesan-salah"><?= e($error['keterangan']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-aksi">
                <button type="submit" class="btn btn-utama">Simpan</button>
                <a href="<?= $base ?>paket/index.php" class="btn">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require $base . 'layout/footer.php'; ?>
