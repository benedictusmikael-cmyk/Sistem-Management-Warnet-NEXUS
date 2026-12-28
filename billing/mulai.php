<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

$old   = ['id_komputer' => '', 'id_pelanggan' => '', 'id_paket' => '', 'catatan' => ''];
$error = [];

// ----- 1. Proses POST: simpan mulai sesi (FR-BIL-04) -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['id_komputer']  = trim($_POST['id_komputer'] ?? '');
    $old['id_pelanggan'] = trim($_POST['id_pelanggan'] ?? '');
    $old['id_paket']     = trim($_POST['id_paket'] ?? '');
    $old['catatan']      = trim($_POST['catatan'] ?? '');

    $komputer  = null;
    $pelanggan = null;
    $paket     = null;

    // Komputer: wajib, ada, kondisi Baik, dan tidak punya sesi Aktif (BR-01, BR-04).
    // Dicek ulang di server karena bisa saja sudah dipakai sejak form dibuka.
    if (!ctype_digit($old['id_komputer'])) {
        $error['id_komputer'] = 'Pilih komputer.';
    } else {
        // a. Ambil data komputer
        $stmt = mysqli_prepare($koneksi,
            "SELECT id_komputer, kode_komputer, tipe, kondisi FROM komputer WHERE id_komputer = ?");
        mysqli_stmt_bind_param($stmt, 'i', $old['id_komputer']);
        mysqli_stmt_execute($stmt);
        $komputer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        // b. Hitung sesi Aktif di komputer itu (pola query 6.4 docs/02). Lebih dari 0 = sedang dipakai.
        $jumlah_aktif = 0;
        if ($komputer) {
            $stmt = mysqli_prepare($koneksi,
                "SELECT COUNT(*) AS jumlah FROM transaksi WHERE id_komputer = ? AND status = 'Aktif'");
            mysqli_stmt_bind_param($stmt, 'i', $komputer['id_komputer']);
            mysqli_stmt_execute($stmt);
            $jumlah_aktif = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['jumlah'];
        }

        if (!$komputer) {
            $error['id_komputer'] = 'Pilih komputer.';
        } elseif ($komputer['kondisi'] !== 'Baik' || $jumlah_aktif > 0) {
            $error['id_komputer'] = 'Komputer ' . $komputer['kode_komputer'] . ' sudah tidak tersedia, pilih komputer lain.';
            set_flash('gagal', 'Gagal memulai sesi: ' . $komputer['kode_komputer'] . ' sudah tidak tersedia.');
            $komputer = null;
        }
    }

    // Pelanggan: opsional (kosong = Umum). Jika diisi: ada dan tidak punya sesi Aktif (BR-02).
    if ($old['id_pelanggan'] !== '') {
        $pelanggan = null;
        $sesi_lain = null;
        if (ctype_digit($old['id_pelanggan'])) {
            // a. Ambil data pelanggan
            $stmt = mysqli_prepare($koneksi, "SELECT id_pelanggan, nama FROM pelanggan WHERE id_pelanggan = ?");
            mysqli_stmt_bind_param($stmt, 'i', $old['id_pelanggan']);
            mysqli_stmt_execute($stmt);
            $pelanggan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            // b. Cari sesi Aktif milik pelanggan ini; kode komputernya dipakai di pesan error
            $stmt = mysqli_prepare($koneksi,
                "SELECT k.kode_komputer
                 FROM transaksi t
                 JOIN komputer k ON k.id_komputer = t.id_komputer
                 WHERE t.id_pelanggan = ? AND t.status = 'Aktif'");
            mysqli_stmt_bind_param($stmt, 'i', $old['id_pelanggan']);
            mysqli_stmt_execute($stmt);
            $sesi_lain = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        }

        if (!$pelanggan) {
            $error['id_pelanggan'] = 'Pelanggan tidak ditemukan.';
        } elseif ($sesi_lain) {
            $error['id_pelanggan'] = 'Pelanggan ini masih punya sesi aktif di ' . $sesi_lain['kode_komputer'] . '.';
        }
    }

    // Paket: wajib, ada, aktif = 1 (BR-06), dan tipenya sama dengan tipe komputer (BR-05).
    if (!ctype_digit($old['id_paket'])) {
        $error['id_paket'] = 'Pilih paket.';
    } else {
        $stmt = mysqli_prepare($koneksi,
            "SELECT id_paket, nama_paket, tipe_komputer, durasi_menit, harga, tarif_lebih, aktif
             FROM paket WHERE id_paket = ?");
        mysqli_stmt_bind_param($stmt, 'i', $old['id_paket']);
        mysqli_stmt_execute($stmt);
        $paket = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$paket || (int) $paket['aktif'] !== 1) {
            $error['id_paket'] = 'Paket tidak tersedia.';
        } elseif ($komputer && $paket['tipe_komputer'] !== $komputer['tipe']) {
            $error['id_paket'] = 'Paket ' . $paket['nama_paket'] . ' hanya untuk komputer ' . $paket['tipe_komputer'] . '.';
        }
    }

    // Catatan: opsional, maks. 255 karakter
    if (mb_strlen($old['catatan']) > 255) {
        $error['catatan'] = 'Catatan maksimal 255 karakter.';
    }

    // Semua lolos: simpan transaksi Aktif dengan snapshot harga paket saat ini (K-04).
    // Status komputer Dipakai otomatis karena diturunkan dari transaksi Aktif (K-08).
    if (empty($error)) {
        $id_pelanggan = $old['id_pelanggan'] === '' ? null : (int) $old['id_pelanggan']; // NULL = Umum
        $catatan      = $old['catatan'] === '' ? null : $old['catatan'];

        $stmt = mysqli_prepare($koneksi,
            "INSERT INTO transaksi (id_komputer, id_pelanggan, id_paket, waktu_mulai,
                                    harga_paket, durasi_paket_menit, tarif_lebih, status, catatan)
             VALUES (?, ?, ?, NOW(), ?, ?, ?, 'Aktif', ?)");
        mysqli_stmt_bind_param($stmt, 'iiiiiis',
            $komputer['id_komputer'], $id_pelanggan, $paket['id_paket'],
            $paket['harga'], $paket['durasi_menit'], $paket['tarif_lebih'], $catatan);

        if (mysqli_stmt_execute($stmt)) {
            set_flash('sukses', 'Sesi di ' . $komputer['kode_komputer'] . ' dimulai (' . $paket['nama_paket'] . ').');
            redirect('index.php');
        }
        set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.'); // NFR-10
    }
    // Gagal validasi: tidak redirect, form tampil lagi dengan $old dan $error (docs/03 0.4).
}

// ----- 2. Data dropdown (FR-BIL-03) -----

// Komputer berstatus Tersedia (BR-04): kondisi Baik
// dan id-nya TIDAK ADA di daftar komputer yang sedang punya sesi Aktif.
$hasil_komputer = mysqli_query($koneksi,
    "SELECT id_komputer, kode_komputer, tipe
     FROM komputer
     WHERE kondisi = 'Baik'
       AND id_komputer NOT IN (SELECT id_komputer FROM transaksi WHERE status = 'Aktif')
     ORDER BY kode_komputer");

// Pelanggan yang tidak sedang punya sesi Aktif (BR-02).
// "id_pelanggan IS NOT NULL" wajib: sesi Umum menyimpan NULL, dan NOT IN yang
// daftarnya berisi NULL selalu menghasilkan kosong (aturan NULL di SQL).
$hasil_pelanggan = mysqli_query($koneksi,
    "SELECT id_pelanggan, nama, no_hp
     FROM pelanggan
     WHERE id_pelanggan NOT IN (SELECT id_pelanggan FROM transaksi
                                WHERE status = 'Aktif' AND id_pelanggan IS NOT NULL)
     ORDER BY nama");

// Paket aktif saja (BR-06)
$hasil_paket = mysqli_query($koneksi,
    "SELECT id_paket, nama_paket, tipe_komputer, harga
     FROM paket
     WHERE aktif = 1
     ORDER BY tipe_komputer, jenis, durasi_menit");

if (!$hasil_komputer || !$hasil_pelanggan || !$hasil_paket) {
    set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.'); // NFR-10
    $daftar_komputer = $daftar_pelanggan = $daftar_paket = [];
} else {
    $daftar_komputer  = mysqli_fetch_all($hasil_komputer, MYSQLI_ASSOC);
    $daftar_pelanggan = mysqli_fetch_all($hasil_pelanggan, MYSQLI_ASSOC);
    $daftar_paket     = mysqli_fetch_all($hasil_paket, MYSQLI_ASSOC);
}

// KONTRAK DATA untuk frontend:
//   $daftar_komputer  array baris: id_komputer, kode_komputer, tipe
//   $daftar_pelanggan array baris: id_pelanggan, nama, no_hp
//   $daftar_paket     array baris: id_paket, nama_paket, tipe_komputer, harga
//   $old              array isian lama: id_komputer, id_pelanggan, id_paket, catatan
//   $error            array pesan error per field: id_komputer, id_pelanggan, id_paket, catatan

$judul = 'Mulai Sesi Billing';
$menu  = 'billing';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-kepala">
    <div>
        <h2>Form mulai sesi</h2>
        <p>Pilih komputer yang tersedia dan paket yang sesuai tipenya.</p>
    </div>
    <a href="<?= $base ?>billing/index.php" class="btn">Kembali</a>
</div>

<?php if (empty($daftar_komputer)): ?>
    <div class="kosong">
        <p>Semua komputer sedang dipakai atau dalam perbaikan.</p>
        <a href="<?= $base ?>billing/index.php" class="btn">Kembali ke Billing</a>
    </div>
<?php else: ?>
    <div class="kartu">
        <div class="kartu-isi">
            <?php if (!empty($error)): ?>
                <div class="flash flash-gagal">Periksa kembali isian yang ditandai.</div>
            <?php endif; ?>

            <form method="post" action="<?= $base ?>billing/mulai.php">
                <div class="form-grid">
                    <div>
                        <label class="label" for="id_komputer">Komputer <span class="wajib">*</span></label>
                        <select class="input<?= isset($error['id_komputer']) ? ' salah' : '' ?>" id="id_komputer" name="id_komputer" required>
                            <option value="">-- Pilih Komputer --</option>
                            <?php foreach ($daftar_komputer as $kom): ?>
                                <option value="<?= e($kom['id_komputer']) ?>"
                                    <?= (string) ($old['id_komputer'] ?? '') === (string) $kom['id_komputer'] ? 'selected' : '' ?>>
                                    <?= e($kom['kode_komputer'] . ' (' . $kom['tipe'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($error['id_komputer'])): ?>
                            <div class="pesan-salah"><?= e($error['id_komputer']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label class="label" for="id_pelanggan">Pelanggan</label>
                        <select class="input<?= isset($error['id_pelanggan']) ? ' salah' : '' ?>" id="id_pelanggan" name="id_pelanggan">
                            <option value="">Umum (tanpa data)</option>
                            <?php foreach ($daftar_pelanggan as $plg): ?>
                                <option value="<?= e($plg['id_pelanggan']) ?>"
                                    <?= (string) ($old['id_pelanggan'] ?? '') === (string) $plg['id_pelanggan'] ? 'selected' : '' ?>>
                                    <?= e($plg['nama'] . ' — ' . $plg['no_hp']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($error['id_pelanggan'])): ?>
                            <div class="pesan-salah"><?= e($error['id_pelanggan']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label class="label" for="id_paket">Paket <span class="wajib">*</span></label>
                        <select class="input<?= isset($error['id_paket']) ? ' salah' : '' ?>" id="id_paket" name="id_paket" required>
                            <option value="">-- Pilih Paket --</option>
                            <?php foreach ($daftar_paket as $pkt): ?>
                                <option value="<?= e($pkt['id_paket']) ?>"
                                    <?= (string) ($old['id_paket'] ?? '') === (string) $pkt['id_paket'] ? 'selected' : '' ?>>
                                    <?= e('[' . $pkt['tipe_komputer'] . '] ' . $pkt['nama_paket'] . ' — ' . rupiah($pkt['harga'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="bantuan">Tipe paket (Reguler/VIP) harus sama dengan tipe komputer.</div>
                        <?php if (isset($error['id_paket'])): ?>
                            <div class="pesan-salah"><?= e($error['id_paket']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label class="label" for="catatan">Catatan</label>
                        <input class="input<?= isset($error['catatan']) ? ' salah' : '' ?>" type="text" id="catatan" name="catatan"
                               maxlength="255" value="<?= e($old['catatan'] ?? '') ?>" placeholder="Opsional">
                        <?php if (isset($error['catatan'])): ?>
                            <div class="pesan-salah"><?= e($error['catatan']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-aksi">
                    <button type="submit" class="btn btn-utama">Mulai Sesi</button>
                    <a href="<?= $base ?>billing/index.php" class="btn">Batal</a>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php require $base . 'layout/footer.php'; ?>
