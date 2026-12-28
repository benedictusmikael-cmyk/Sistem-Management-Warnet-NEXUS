<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// ----- 1. Ambil sesi Aktif (dipakai GET dan POST) -----
// POST membaca id dari form, GET dari ?id=
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = trim($_POST['id'] ?? '');
} else {
    $id = trim($_GET['id'] ?? '');
}

$sesi = null;
if (ctype_digit($id)) {
    // Detik pemakaian & waktu sekarang dari jam server (BR-11).
    // Biaya selalu dihitung dari query ini, jadi saat POST otomatis memakai NOW() terbaru (FR-BIL-06).
    $stmt = mysqli_prepare($koneksi,
        "SELECT t.id_transaksi, t.id_pelanggan, k.kode_komputer, k.tipe AS tipe_komputer,
                COALESCE(pl.nama, 'Umum') AS nama_pelanggan,
                p.nama_paket, p.jenis, t.harga_paket, t.durasi_paket_menit, t.tarif_lebih,
                t.waktu_mulai, NOW() AS waktu_sekarang,
                TIMESTAMPDIFF(SECOND, t.waktu_mulai, NOW()) AS detik, t.catatan
         FROM transaksi t
         JOIN komputer k        ON k.id_komputer   = t.id_komputer
         JOIN paket p           ON p.id_paket      = t.id_paket
         LEFT JOIN pelanggan pl ON pl.id_pelanggan = t.id_pelanggan
         WHERE t.id_transaksi = ? AND t.status = 'Aktif'");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $sesi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

// id kosong / bukan angka / tidak ada / sudah Selesai
if (!$sesi) {
    set_flash('gagal', 'Sesi tidak ditemukan atau sudah dihentikan.');
    redirect('index.php');
}

$sesi['adalah_member'] = $sesi['id_pelanggan'] !== null; // NULL = Umum
$sesi['jenis_paket']   = $sesi['jenis'];

// FR-BIL-07: biaya hanya dihitung oleh hitung_biaya() (BR-18)
$pengaturan    = ambil_pengaturan($koneksi);
$rincian       = hitung_biaya($sesi, (int) $sesi['detik'], $sesi['adalah_member'], $pengaturan);
$diskon_persen = (int) $pengaturan['diskon_member'];

$old   = ['metode_bayar' => 'Tunai']; // default Tunai (FR-BIL-05)
$error = [];

// ----- 2. Proses POST: selesaikan sesi (FR-BIL-06) -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['metode_bayar'] = trim($_POST['metode_bayar'] ?? '');

    if (!in_array($old['metode_bayar'], ['Tunai', 'QRIS', 'Transfer'], true)) {
        $error['metode_bayar'] = 'Pilih metode bayar.';
    }

    if (empty($error)) {
        // waktu_selesai = NOW() yang sama dengan dasar hitungan di atas, supaya durasi tersimpan konsisten.
        // "AND status = 'Aktif'" mencegah stop dua kali tercatat ganda.
        $stmt = mysqli_prepare($koneksi,
            "UPDATE transaksi
             SET waktu_selesai = ?, durasi_menit = ?, menit_tagih = ?, biaya_tambahan = ?,
                 subtotal = ?, diskon = ?, total = ?, metode_bayar = ?, status = 'Selesai'
             WHERE id_transaksi = ? AND status = 'Aktif'");
        mysqli_stmt_bind_param($stmt, 'siiiiiisi',
            $sesi['waktu_sekarang'], $rincian['durasi_menit'], $rincian['menit_tagih'],
            $rincian['biaya_tambahan'], $rincian['subtotal'], $rincian['diskon'], $rincian['total'],
            $old['metode_bayar'], $sesi['id_transaksi']);

        if (!mysqli_stmt_execute($stmt)) {
            set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.'); // NFR-10
            redirect('index.php');
        }
        if (mysqli_stmt_affected_rows($stmt) !== 1) {
            // Sesi sudah dihentikan dari tab/komputer lain
            set_flash('gagal', 'Sesi tidak ditemukan atau sudah dihentikan.');
            redirect('index.php');
        }

        set_flash('sukses', 'Sesi di ' . $sesi['kode_komputer'] . ' selesai. Total ' . rupiah($rincian['total']) . ' (' . $old['metode_bayar'] . ').');
        redirect($base . 'transaksi/struk.php?id=' . $sesi['id_transaksi']);
    }
    // Gagal validasi: form konfirmasi tampil lagi dengan pesan error
}

// KONTRAK DATA untuk frontend:
//   $sesi           array data sesi aktif:
//                   - id_transaksi       (int)
//                   - kode_komputer      (string)
//                   - tipe_komputer      (string, 'Reguler'|'VIP')
//                   - nama_pelanggan     (string, nama member atau 'Umum')
//                   - adalah_member      (bool)
//                   - nama_paket         (string)
//                   - jenis_paket        (string, 'Per Jam'|'Paket')
//                   - harga_paket        (int, snapshot)
//                   - durasi_paket_menit (int, snapshot)
//                   - tarif_lebih        (int|null, snapshot)
//                   - waktu_mulai        (string datetime)
//                   - waktu_sekarang     (string datetime dari server NOW())
//                   - catatan            (string|null)
//   $rincian        array hasil hitung_biaya():
//                   - durasi_menit       (int)
//                   - menit_tagih        (int)
//                   - biaya_tambahan     (int)
//                   - subtotal           (int)
//                   - diskon             (int)
//                   - total              (int)
//   $diskon_persen  int persen diskon member dari tabel pengaturan (untuk label tampilan)
//   $old            array isian lama: metode_bayar ('Tunai'|'QRIS'|'Transfer')
//   $error          array pesan error per field: metode_bayar

$judul = 'Konfirmasi Stop Sesi';
$menu  = 'billing';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-kepala">
    <div>
        <h2>Sesi <?= e(no_transaksi($sesi['id_transaksi'])) ?> di <?= e($sesi['kode_komputer']) ?></h2>
        <p>Periksa rincian, pilih metode bayar, lalu tekan Selesaikan.</p>
    </div>
    <a href="<?= $base ?>billing/index.php" class="btn">Batal</a>
</div>

<?php if (!empty($error)): ?>
    <div class="flash flash-gagal">Periksa kembali isian yang ditandai.</div>
<?php endif; ?>

<div class="grid-dua">
    <div class="kartu">
        <div class="kartu-kepala"><h2>Ringkasan Sesi</h2></div>
        <div class="kartu-isi">
            <table class="tabel-detail">
                <tr>
                    <th>Komputer</th>
                    <td><?= e($sesi['kode_komputer']) ?> <span class="badge badge-<?= e(strtolower($sesi['tipe_komputer'])) ?>"><?= e($sesi['tipe_komputer']) ?></span></td>
                </tr>
                <tr>
                    <th>Pelanggan</th>
                    <td>
                        <?= e($sesi['nama_pelanggan']) ?>
                        <?php if ($sesi['adalah_member']): ?>
                            <span class="badge badge-member">Member</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr><th>Paket</th><td><?= e($sesi['nama_paket']) ?></td></tr>
                <tr><th>Waktu Mulai</th><td><?= e(tgl($sesi['waktu_mulai'])) ?></td></tr>
                <tr><th>Waktu Sekarang</th><td><?= e(tgl($sesi['waktu_sekarang'])) ?></td></tr>
                <tr><th>Durasi</th><td><?= e(durasi($rincian['durasi_menit'])) ?></td></tr>
                <?php if (!empty($sesi['catatan'])): ?>
                    <tr><th>Catatan</th><td><?= e($sesi['catatan']) ?></td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <div class="kartu">
        <div class="kartu-kepala"><h2>Rincian Biaya</h2></div>
        <div class="kartu-isi">
            <table class="tabel-detail">
                <?php if ($sesi['jenis_paket'] === 'Per Jam'): ?>
                    <!-- Per Jam: menit tagih × tarif -->
                    <tr>
                        <th>Pemakaian</th>
                        <td><?= e($rincian['menit_tagih']) ?> menit × <?= e(rupiah($sesi['harga_paket'])) ?>/jam</td>
                    </tr>
                <?php else: ?>
                    <!-- Paket: harga paket + biaya kelebihan waktu -->
                    <tr>
                        <th>Harga Paket (<?= e(durasi($sesi['durasi_paket_menit'])) ?>)</th>
                        <td><?= e(rupiah($sesi['harga_paket'])) ?></td>
                    </tr>
                    <tr>
                        <th>Biaya Tambahan</th>
                        <td>
                            <?= e(rupiah($rincian['biaya_tambahan'])) ?>
                            <?php if ($rincian['biaya_tambahan'] > 0): ?>
                                <span class="teks-redup">(tarif lebih <?= e(rupiah($sesi['tarif_lebih'])) ?>/jam)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr><th>Subtotal</th><td><?= e(rupiah($rincian['subtotal'])) ?></td></tr>
                <tr>
                    <th>Diskon Member<?= $sesi['adalah_member'] ? ' (' . e($diskon_persen) . '%)' : '' ?></th>
                    <td><?= $rincian['diskon'] > 0 ? '- ' . e(rupiah($rincian['diskon'])) : e(rupiah(0)) ?></td>
                </tr>
                <tr class="total"><th>Total</th><td><?= e(rupiah($rincian['total'])) ?></td></tr>
            </table>

            <form method="post" action="<?= $base ?>billing/stop.php?id=<?= e($sesi['id_transaksi']) ?>">
                <input type="hidden" name="id" value="<?= e($sesi['id_transaksi']) ?>">

                <span class="label">Metode Bayar <span class="wajib">*</span></span>
                <div class="pilihan-radio">
                    <?php foreach (['Tunai', 'QRIS', 'Transfer'] as $metode): ?>
                        <label>
                            <input type="radio" name="metode_bayar" value="<?= e($metode) ?>" required
                                <?= ($old['metode_bayar'] ?? 'Tunai') === $metode ? 'checked' : '' ?>>
                            <?= e($metode) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if (isset($error['metode_bayar'])): ?>
                    <div class="pesan-salah"><?= e($error['metode_bayar']) ?></div>
                <?php endif; ?>
                <div class="bantuan">Total akhir dihitung ulang dengan jam server saat tombol Selesaikan ditekan.</div>

                <div class="form-aksi">
                    <button type="submit" class="btn btn-utama">Selesaikan</button>
                    <a href="<?= $base ?>billing/index.php" class="btn">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require $base . 'layout/footer.php'; ?>
