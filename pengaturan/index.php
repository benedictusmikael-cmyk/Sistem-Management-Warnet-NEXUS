<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// Baris pengaturan tersimpan (id_pengaturan = 1)
$pengaturan = ambil_pengaturan($koneksi);

// GET: form terisi nilai saat ini (FR-SET-01)
$old = [
    'nama_warnet'      => $pengaturan['nama_warnet'],
    'alamat'           => $pengaturan['alamat'],
    'no_telepon'       => $pengaturan['no_telepon'],
    'pesan_struk'      => $pengaturan['pesan_struk'] ?? '',
    'pembulatan_menit' => $pengaturan['pembulatan_menit'],
    'minimal_menit'    => $pengaturan['minimal_menit'],
    'diskon_member'    => $pengaturan['diskon_member'],
];
$error = [];

// ----- 1. Proses POST: simpan pengaturan (FR-SET-01) -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nama_warnet']      = trim($_POST['nama_warnet'] ?? '');
    $old['alamat']           = trim($_POST['alamat'] ?? '');
    $old['no_telepon']       = trim($_POST['no_telepon'] ?? '');
    $old['pesan_struk']      = trim($_POST['pesan_struk'] ?? '');
    $old['pembulatan_menit'] = trim($_POST['pembulatan_menit'] ?? '');
    $old['minimal_menit']    = trim($_POST['minimal_menit'] ?? '');
    $old['diskon_member']    = trim($_POST['diskon_member'] ?? '');

    // Validasi sesuai docs/03 bagian 9
    $panjang_nama = mb_strlen($old['nama_warnet']);
    if ($panjang_nama < 3 || $panjang_nama > 100) {
        $error['nama_warnet'] = 'Nama warnet wajib diisi (3–100 karakter).';
    }
    if ($old['alamat'] === '' || mb_strlen($old['alamat']) > 255) {
        $error['alamat'] = 'Alamat wajib diisi.';
    }
    // No. telepon: hanya angka, diawali 0, panjang 9–14 digit
    $telepon = $old['no_telepon'];
    if (!ctype_digit($telepon) || $telepon[0] !== '0' || strlen($telepon) < 9 || strlen($telepon) > 14) {
        $error['no_telepon'] = 'No. telepon harus diawali 0 dan berisi 9–14 digit.';
    }
    if (mb_strlen($old['pesan_struk']) > 255) {
        $error['pesan_struk'] = 'Pesan struk maksimal 255 karakter.';
    }
    if (!in_array($old['pembulatan_menit'], ['1', '5', '10', '15', '30', '60'], true)) {
        $error['pembulatan_menit'] = 'Pilihan pembulatan tidak valid.';
    }
    // ctype_digit: hanya angka bulat tanpa tanda minus/koma
    if (!ctype_digit($old['minimal_menit']) || (int) $old['minimal_menit'] > 120) {
        $error['minimal_menit'] = 'Minimal tagihan harus 0–120 menit.';
    }
    if (!ctype_digit($old['diskon_member']) || (int) $old['diskon_member'] > 50) {
        $error['diskon_member'] = 'Diskon member harus 0–50%.';
    }

    if (empty($error)) {
        $pesan_struk = $old['pesan_struk'] === '' ? null : $old['pesan_struk'];

        // Hanya UPDATE baris id 1; tidak ada tambah/hapus pengaturan
        $stmt = mysqli_prepare($koneksi,
            "UPDATE pengaturan
             SET nama_warnet = ?, alamat = ?, no_telepon = ?, pesan_struk = ?,
                 pembulatan_menit = ?, minimal_menit = ?, diskon_member = ?
             WHERE id_pengaturan = 1");
        mysqli_stmt_bind_param($stmt, 'ssssiii',
            $old['nama_warnet'], $old['alamat'], $old['no_telepon'], $pesan_struk,
            $old['pembulatan_menit'], $old['minimal_menit'], $old['diskon_member']);

        if (mysqli_stmt_execute($stmt)) {
            // Redirect: nama warnet baru langsung tampil di sidebar
            set_flash('sukses', 'Pengaturan berhasil disimpan.');
            redirect('index.php');
        }
        set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.'); // NFR-10
    }
    // Gagal validasi: tidak redirect, form tampil lagi dengan $old dan $error
}

// ----- 2. Contoh perhitungan 47 menit (FR-SET-03) -----
// Memakai nilai TERSIMPAN (bukan isian form) dan hitung_biaya() (BR-18). Tidak disimpan.
$hasil = mysqli_query($koneksi,
    "SELECT nama_paket, tipe_komputer, harga
     FROM paket
     WHERE jenis = 'Per Jam' AND aktif = 1
     ORDER BY tipe_komputer, nama_paket");

$daftar_contoh = [];
if ($hasil) {
    $detik_contoh = 47 * 60;
    while ($paket = mysqli_fetch_assoc($hasil)) {
        $sesi_contoh = [
            'jenis'              => 'Per Jam',
            'harga_paket'        => $paket['harga'],
            'durasi_paket_menit' => 60,
            'tarif_lebih'        => null,
        ];
        $umum   = hitung_biaya($sesi_contoh, $detik_contoh, false, $pengaturan);
        $member = hitung_biaya($sesi_contoh, $detik_contoh, true, $pengaturan);

        $daftar_contoh[] = [
            'nama_paket'    => $paket['nama_paket'],
            'tipe_komputer' => $paket['tipe_komputer'],
            'harga'         => $paket['harga'],
            'menit_tagih'   => $umum['menit_tagih'],
            'total_umum'    => $umum['total'],
            'total_member'  => $member['total'],
        ];
    }
}

// KONTRAK DATA untuk frontend:
//   $old            array isian form (dari DB saat GET, atau input lama saat gagal validasi POST):
//                   - nama_warnet      (string)
//                   - alamat           (string)
//                   - no_telepon       (string)
//                   - pesan_struk      (string)
//                   - pembulatan_menit (int: 1|5|10|15|30|60)
//                   - minimal_menit    (int: 0-120)
//                   - diskon_member    (int: 0-50)
//   $error          array pesan error per field (nama_warnet, alamat, no_telepon, pesan_struk,
//                   pembulatan_menit, minimal_menit, diskon_member)
//   $daftar_contoh  array contoh perhitungan 47 menit untuk tiap paket Per Jam aktif (nilai tersimpan):
//                   - nama_paket    (string)
//                   - tipe_komputer (string, 'Reguler'|'VIP')
//                   - harga         (int)
//                   - menit_tagih   (int)
//                   - total_umum    (int)
//                   - total_member  (int)

$judul = 'Pengaturan';
$menu  = 'pengaturan';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<?php if (!empty($error)): ?>
    <div class="flash flash-gagal">Periksa kembali isian yang ditandai.</div>
<?php endif; ?>

<form method="post" action="<?= $base ?>pengaturan/index.php">
    <div class="grid-dua">
        <div class="kartu">
            <div class="kartu-kepala"><h2>Profil Warnet</h2></div>
            <div class="kartu-isi">
                <div class="form-grid">
                    <div class="penuh">
                        <label class="label" for="nama_warnet">Nama Warnet <span class="wajib">*</span></label>
                        <input class="input<?= isset($error['nama_warnet']) ? ' salah' : '' ?>" type="text" id="nama_warnet" name="nama_warnet"
                               value="<?= e($old['nama_warnet'] ?? '') ?>" minlength="3" maxlength="100" required>
                        <?php if (isset($error['nama_warnet'])): ?>
                            <div class="pesan-salah"><?= e($error['nama_warnet']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="penuh">
                        <label class="label" for="alamat">Alamat <span class="wajib">*</span></label>
                        <input class="input<?= isset($error['alamat']) ? ' salah' : '' ?>" type="text" id="alamat" name="alamat"
                               value="<?= e($old['alamat'] ?? '') ?>" maxlength="255" required>
                        <?php if (isset($error['alamat'])): ?>
                            <div class="pesan-salah"><?= e($error['alamat']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="penuh">
                        <label class="label" for="no_telepon">No. Telepon <span class="wajib">*</span></label>
                        <input class="input<?= isset($error['no_telepon']) ? ' salah' : '' ?>" type="text" id="no_telepon" name="no_telepon"
                               value="<?= e($old['no_telepon'] ?? '') ?>" pattern="0[0-9]{8,13}" maxlength="14" required>
                        <div class="bantuan">Diawali 0, 9–14 digit. Contoh: 0215551234.</div>
                        <?php if (isset($error['no_telepon'])): ?>
                            <div class="pesan-salah"><?= e($error['no_telepon']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="penuh">
                        <label class="label" for="pesan_struk">Pesan Struk</label>
                        <input class="input<?= isset($error['pesan_struk']) ? ' salah' : '' ?>" type="text" id="pesan_struk" name="pesan_struk"
                               value="<?= e($old['pesan_struk'] ?? '') ?>" maxlength="255" placeholder="Opsional, tampil di bawah struk">
                        <?php if (isset($error['pesan_struk'])): ?>
                            <div class="pesan-salah"><?= e($error['pesan_struk']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="kartu">
            <div class="kartu-kepala"><h2>Aturan Billing</h2></div>
            <div class="kartu-isi">
                <div class="form-grid">
                    <div class="penuh">
                        <label class="label" for="pembulatan_menit">Pembulatan Menit <span class="wajib">*</span></label>
                        <select class="input<?= isset($error['pembulatan_menit']) ? ' salah' : '' ?>" id="pembulatan_menit" name="pembulatan_menit" required>
                            <?php foreach ([1, 5, 10, 15, 30, 60] as $nilai): ?>
                                <option value="<?= $nilai ?>" <?= (int) ($old['pembulatan_menit'] ?? 15) === $nilai ? 'selected' : '' ?>>
                                    <?= $nilai === 1 ? '1 menit (tanpa pembulatan)' : $nilai . ' menit' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($error['pembulatan_menit'])): ?>
                            <div class="pesan-salah"><?= e($error['pembulatan_menit']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label class="label" for="minimal_menit">Minimal Tagihan (menit) <span class="wajib">*</span></label>
                        <input class="input<?= isset($error['minimal_menit']) ? ' salah' : '' ?>" type="number" id="minimal_menit" name="minimal_menit"
                               value="<?= e($old['minimal_menit'] ?? '') ?>" min="0" max="120" required>
                        <?php if (isset($error['minimal_menit'])): ?>
                            <div class="pesan-salah"><?= e($error['minimal_menit']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label class="label" for="diskon_member">Diskon Member (%) <span class="wajib">*</span></label>
                        <input class="input<?= isset($error['diskon_member']) ? ' salah' : '' ?>" type="number" id="diskon_member" name="diskon_member"
                               value="<?= e($old['diskon_member'] ?? '') ?>" min="0" max="50" required>
                        <?php if (isset($error['diskon_member'])): ?>
                            <div class="pesan-salah"><?= e($error['diskon_member']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- FR-SET-02 (BR-17) -->
                    <div class="penuh info-kotak">
                        Perubahan berlaku untuk sesi yang dihentikan setelah disimpan. Transaksi lama tidak berubah. Harga per jam diatur di menu Paket.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="form-aksi">
        <button type="submit" class="btn btn-utama">Simpan Pengaturan</button>
    </div>
</form>

<div class="kartu jarak-atas">
    <div class="kartu-kepala">
        <h2>Contoh Perhitungan: Pemakaian 47 Menit</h2>
    </div>
    <div class="kartu-isi tanpa-padding">
        <p class="teks-redup">Untuk setiap paket Per Jam yang aktif, berdasarkan aturan yang sudah tersimpan (FR-SET-03).</p>
        <?php if (empty($daftar_contoh)): ?>
            <div class="kosong">Belum ada paket Per Jam yang aktif.</div>
        <?php else: ?>
            <div class="tabel-bungkus">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Paket</th>
                            <th>Tipe</th>
                            <th class="rata-kanan">Harga / Jam</th>
                            <th>Menit Ditagih</th>
                            <th class="rata-kanan">Total Umum</th>
                            <th class="rata-kanan">Total Member</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; ?>
                        <?php foreach ($daftar_contoh as $contoh): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= e($contoh['nama_paket']) ?></td>
                                <td><span class="badge badge-<?= e(strtolower($contoh['tipe_komputer'])) ?>"><?= e($contoh['tipe_komputer']) ?></span></td>
                                <td class="rata-kanan angka"><?= e(rupiah($contoh['harga'])) ?></td>
                                <td><?= e($contoh['menit_tagih']) ?> menit</td>
                                <td class="rata-kanan angka"><?= e(rupiah($contoh['total_umum'])) ?></td>
                                <td class="rata-kanan angka"><?= e(rupiah($contoh['total_member'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require $base . 'layout/footer.php'; ?>
