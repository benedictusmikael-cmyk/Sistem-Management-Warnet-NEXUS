<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// ----- 1. Ambil transaksi yang diedit (?id=) -----
$id = trim($_GET['id'] ?? '');

$transaksi = null;
if (ctype_digit($id)) {
    $stmt = mysqli_prepare($koneksi,
        "SELECT t.id_transaksi, t.id_pelanggan, t.status, t.waktu_mulai, t.waktu_selesai,
                t.durasi_menit, t.menit_tagih, t.biaya_tambahan, t.subtotal, t.diskon, t.total,
                t.metode_bayar, t.catatan, k.kode_komputer, k.tipe AS tipe_komputer, p.nama_paket
         FROM transaksi t
         JOIN komputer k ON k.id_komputer = t.id_komputer
         JOIN paket p    ON p.id_paket    = t.id_paket
         WHERE t.id_transaksi = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $transaksi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

if (!$transaksi) {
    set_flash('gagal', 'Data tidak ditemukan.');
    redirect('index.php');
}
// BR-07: transaksi Aktif hanya bisa dihentikan lewat Billing
if ($transaksi['status'] === 'Aktif') {
    set_flash('gagal', 'Gagal: sesi masih berjalan. Hentikan dulu melalui menu Billing.');
    redirect('index.php');
}

// GET: form terisi data lama
$old = [
    'id_pelanggan' => $transaksi['id_pelanggan'] === null ? '' : $transaksi['id_pelanggan'],
    'metode_bayar' => $transaksi['metode_bayar'],
    'catatan'      => $transaksi['catatan'] ?? '',
];
$error = [];

// ----- 2. Proses POST (FR-TRX-03) -----
// Hanya pelanggan, metode bayar, dan catatan yang boleh diubah.
// Waktu, durasi, paket, komputer, subtotal, menit_tagih TIDAK dibaca dari $_POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['id_pelanggan'] = trim($_POST['id_pelanggan'] ?? '');
    $old['metode_bayar'] = trim($_POST['metode_bayar'] ?? '');
    $old['catatan']      = trim($_POST['catatan'] ?? '');

    // Pelanggan: opsional (kosong = Umum). Jika diisi harus ada di database.
    if ($old['id_pelanggan'] !== '') {
        $ada = false;
        if (ctype_digit($old['id_pelanggan'])) {
            $stmt = mysqli_prepare($koneksi, "SELECT id_pelanggan FROM pelanggan WHERE id_pelanggan = ?");
            mysqli_stmt_bind_param($stmt, 'i', $old['id_pelanggan']);
            mysqli_stmt_execute($stmt);
            $ada = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) !== null;
        }
        if (!$ada) {
            $error['id_pelanggan'] = 'Pelanggan tidak ditemukan.';
        }
    }

    if (!in_array($old['metode_bayar'], ['Tunai', 'QRIS', 'Transfer'], true)) {
        $error['metode_bayar'] = 'Pilih metode bayar.';
    }

    if (mb_strlen($old['catatan']) > 255) {
        $error['catatan'] = 'Catatan maksimal 255 karakter.';
    }

    if (empty($error)) {
        $id_pelanggan = $old['id_pelanggan'] === '' ? null : (int) $old['id_pelanggan']; // NULL = Umum
        $catatan      = $old['catatan'] === '' ? null : $old['catatan'];

        // Diskon & total tetap, kecuali status member berubah (Umum <-> member):
        // diskon dihitung ulang dari subtotal TERSIMPAN lewat hitung_diskon() (BR-18).
        $diskon = (int) $transaksi['diskon'];
        $total  = (int) $transaksi['total'];
        $member_lama = $transaksi['id_pelanggan'] !== null;
        $member_baru = $id_pelanggan !== null;
        if ($member_lama !== $member_baru) {
            $diskon = hitung_diskon($transaksi['subtotal'], $member_baru, ambil_pengaturan($koneksi));
            $total  = (int) $transaksi['subtotal'] - $diskon;
        }

        $stmt = mysqli_prepare($koneksi,
            "UPDATE transaksi
             SET id_pelanggan = ?, metode_bayar = ?, catatan = ?, diskon = ?, total = ?
             WHERE id_transaksi = ? AND status = 'Selesai'");
        mysqli_stmt_bind_param($stmt, 'issiii',
            $id_pelanggan, $old['metode_bayar'], $catatan, $diskon, $total, $transaksi['id_transaksi']);

        if (mysqli_stmt_execute($stmt)) {
            set_flash('sukses', 'Transaksi ' . no_transaksi($transaksi['id_transaksi']) . ' berhasil diperbarui.');
            redirect('index.php');
        }
        set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.'); // NFR-10
    }
    // Gagal validasi: tidak redirect, form tampil lagi dengan $old dan $error
}

// ----- 3. Data dropdown pelanggan -----
$hasil = mysqli_query($koneksi, "SELECT id_pelanggan, nama, no_hp FROM pelanggan ORDER BY nama");
$daftar_pelanggan = $hasil ? mysqli_fetch_all($hasil, MYSQLI_ASSOC) : [];

// KONTRAK DATA untuk frontend:
//   $transaksi        array data transaksi Selesai (read-only + nilai awal):
//                     - id_transaksi   (int)
//                     - kode_komputer  (string)
//                     - tipe_komputer  (string)
//                     - nama_paket     (string)
//                     - waktu_mulai    (string datetime)
//                     - waktu_selesai  (string datetime)
//                     - durasi_menit   (int)
//                     - menit_tagih    (int)
//                     - biaya_tambahan (int)
//                     - subtotal       (int)
//                     - diskon         (int)
//                     - total          (int)
//   $daftar_pelanggan array baris: id_pelanggan, nama, no_hp
//   $old              array isian form: id_pelanggan ('' atau int), metode_bayar, catatan
//   $error            array pesan error per field: id_pelanggan, metode_bayar, catatan

$judul = 'Edit Transaksi ' . no_transaksi($transaksi['id_transaksi']);
$menu  = 'transaksi';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-kepala">
    <div>
        <h2>Transaksi <?= e(no_transaksi($transaksi['id_transaksi'])) ?></h2>
        <p>Hanya pelanggan, metode bayar, dan catatan yang bisa diubah.</p>
    </div>
    <a href="<?= $base ?>transaksi/index.php" class="btn">Kembali</a>
</div>

<?php if (!empty($error)): ?>
    <div class="flash flash-gagal">Periksa kembali isian yang ditandai.</div>
<?php endif; ?>

<div class="grid-dua">
    <div class="kartu">
        <div class="kartu-kepala"><h2>Data Transaksi (tidak bisa diubah)</h2></div>
        <div class="kartu-isi">
            <table class="tabel-detail">
                <tr>
                    <th>Komputer</th>
                    <td><?= e($transaksi['kode_komputer']) ?> <span class="badge badge-<?= e(strtolower($transaksi['tipe_komputer'])) ?>"><?= e($transaksi['tipe_komputer']) ?></span></td>
                </tr>
                <tr><th>Paket</th><td><?= e($transaksi['nama_paket']) ?></td></tr>
                <tr><th>Waktu Mulai</th><td><?= e(tgl($transaksi['waktu_mulai'])) ?></td></tr>
                <tr><th>Waktu Selesai</th><td><?= e(tgl($transaksi['waktu_selesai'])) ?></td></tr>
                <tr><th>Durasi</th><td><?= e(durasi($transaksi['durasi_menit'])) ?> (ditagih <?= e($transaksi['menit_tagih']) ?> menit)</td></tr>
                <tr><th>Biaya Tambahan</th><td><?= e(rupiah($transaksi['biaya_tambahan'])) ?></td></tr>
                <tr><th>Subtotal</th><td><?= e(rupiah($transaksi['subtotal'])) ?></td></tr>
                <tr><th>Diskon Member</th><td><?= $transaksi['diskon'] > 0 ? '- ' . e(rupiah($transaksi['diskon'])) : e(rupiah(0)) ?></td></tr>
                <tr class="total"><th>Total</th><td><?= e(rupiah($transaksi['total'])) ?></td></tr>
            </table>
        </div>
    </div>

    <div class="kartu">
        <div class="kartu-kepala"><h2>Ubah Data</h2></div>
        <div class="kartu-isi">
            <form method="post" action="<?= $base ?>transaksi/edit.php?id=<?= e($transaksi['id_transaksi']) ?>">
                <div class="form-grid">
                    <div class="penuh">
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
                        <div class="bantuan">Jika berubah dari Umum ke member (atau sebaliknya), diskon dan total dihitung ulang dari subtotal.</div>
                        <?php if (isset($error['id_pelanggan'])): ?>
                            <div class="pesan-salah"><?= e($error['id_pelanggan']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="penuh">
                        <label class="label" for="metode_bayar">Metode Bayar <span class="wajib">*</span></label>
                        <select class="input<?= isset($error['metode_bayar']) ? ' salah' : '' ?>" id="metode_bayar" name="metode_bayar" required>
                            <option value="">-- Pilih Metode Bayar --</option>
                            <?php foreach (['Tunai', 'QRIS', 'Transfer'] as $opsi_metode): ?>
                                <option value="<?= e($opsi_metode) ?>" <?= ($old['metode_bayar'] ?? '') === $opsi_metode ? 'selected' : '' ?>><?= e($opsi_metode) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($error['metode_bayar'])): ?>
                            <div class="pesan-salah"><?= e($error['metode_bayar']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="penuh">
                        <label class="label" for="catatan">Catatan</label>
                        <input class="input<?= isset($error['catatan']) ? ' salah' : '' ?>" type="text" id="catatan" name="catatan"
                               maxlength="255" value="<?= e($old['catatan'] ?? '') ?>" placeholder="Opsional">
                        <?php if (isset($error['catatan'])): ?>
                            <div class="pesan-salah"><?= e($error['catatan']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-aksi">
                    <button type="submit" class="btn btn-utama">Simpan</button>
                    <a href="<?= $base ?>transaksi/index.php" class="btn">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require $base . 'layout/footer.php'; ?>
