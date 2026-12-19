<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';

// TODO (Shamas): Ambil baris pengaturan id_pengaturan = 1 via ambil_pengaturan($koneksi),
// proses POST validasi & UPDATE (FR-SET-01), dan siapkan $daftar_contoh dengan memanggil
// hitung_biaya() untuk 47 menit (2820 detik) pada tiap paket Per Jam yang aktif (FR-SET-03).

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

$old = [ // DUMMY
    'nama_warnet'      => 'NEXUS Net Gaming',
    'alamat'           => 'Jl. Merdeka No. 12, Jakarta',
    'no_telepon'       => '0215551234',
    'pesan_struk'      => 'Terima kasih, selamat bermain lagi!',
    'pembulatan_menit' => 15,
    'minimal_menit'    => 30,
    'diskon_member'    => 10,
];

$error = []; // DUMMY

$daftar_contoh = [ // DUMMY
    [
        'nama_paket'    => 'Reguler Per Jam',
        'tipe_komputer' => 'Reguler',
        'harga'         => 6000,
        'menit_tagih'   => 60,
        'total_umum'    => 6000,
        'total_member'  => 5400,
    ],
    [
        'nama_paket'    => 'VIP Per Jam',
        'tipe_komputer' => 'VIP',
        'harga'         => 8000,
        'menit_tagih'   => 60,
        'total_umum'    => 8000,
        'total_member'  => 7200,
    ],
];

$judul = 'Pengaturan';
$menu  = 'pengaturan';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-header">
    <h1>Pengaturan</h1>
</div>

<div class="kartu">
    <?php if (!empty($error)): ?>
        <div class="notifikasi notifikasi-gagal">
            Periksa kembali isian yang ditandai.
        </div>
    <?php endif; ?>

    <form method="post" action="<?= $base ?>pengaturan/index.php" class="form-standar">
        <fieldset class="form-kelompok">
            <legend>Profil Warnet</legend>

            <div class="form-grup">
                <label for="nama_warnet">Nama Warnet <span class="wajib">*</span></label>
                <input type="text"
                       id="nama_warnet"
                       name="nama_warnet"
                       value="<?= e($old['nama_warnet'] ?? '') ?>"
                       minlength="3"
                       maxlength="100"
                       required>
                <?php if (!empty($error['nama_warnet'])): ?>
                    <div class="pesan-error"><?= e($error['nama_warnet']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-grup">
                <label for="alamat">Alamat <span class="wajib">*</span></label>
                <input type="text"
                       id="alamat"
                       name="alamat"
                       value="<?= e($old['alamat'] ?? '') ?>"
                       maxlength="255"
                       required>
                <?php if (!empty($error['alamat'])): ?>
                    <div class="pesan-error"><?= e($error['alamat']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-grup">
                <label for="no_telepon">No. Telepon <span class="wajib">*</span></label>
                <input type="text"
                       id="no_telepon"
                       name="no_telepon"
                       value="<?= e($old['no_telepon'] ?? '') ?>"
                       pattern="0[0-9]{8,13}"
                       maxlength="14"
                       placeholder="Contoh: 0215551234 atau 081234567890"
                       required>
                <?php if (!empty($error['no_telepon'])): ?>
                    <div class="pesan-error"><?= e($error['no_telepon']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-grup">
                <label for="pesan_struk">Pesan Struk</label>
                <input type="text"
                       id="pesan_struk"
                       name="pesan_struk"
                       value="<?= e($old['pesan_struk'] ?? '') ?>"
                       maxlength="255"
                       placeholder="Opsional, tampil di bagian bawah struk">
                <?php if (!empty($error['pesan_struk'])): ?>
                    <div class="pesan-error"><?= e($error['pesan_struk']) ?></div>
                <?php endif; ?>
            </div>
        </fieldset>

        <fieldset class="form-kelompok">
            <legend>Aturan Billing</legend>

            <div class="form-grup">
                <label for="pembulatan_menit">Pembulatan Menit <span class="wajib">*</span></label>
                <?php
                $opsi_pembulatan = [
                    1  => '1 menit (tanpa pembulatan)',
                    5  => '5 menit',
                    10 => '10 menit',
                    15 => '15 menit',
                    30 => '30 menit',
                    60 => '60 menit',
                ];
                $nilai_pembulatan = (int) ($old['pembulatan_menit'] ?? 15);
                ?>
                <select id="pembulatan_menit" name="pembulatan_menit" required>
                    <?php foreach ($opsi_pembulatan as $nilai => $label): ?>
                        <option value="<?= e((string) $nilai) ?>"<?= $nilai_pembulatan === $nilai ? ' selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($error['pembulatan_menit'])): ?>
                    <div class="pesan-error"><?= e($error['pembulatan_menit']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-grup">
                <label for="minimal_menit">Minimal Tagihan Per Jam (menit) <span class="wajib">*</span></label>
                <input type="number"
                       id="minimal_menit"
                       name="minimal_menit"
                       value="<?= e((string) ($old['minimal_menit'] ?? 30)) ?>"
                       min="0"
                       max="120"
                       required>
                <?php if (!empty($error['minimal_menit'])): ?>
                    <div class="pesan-error"><?= e($error['minimal_menit']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-grup">
                <label for="diskon_member">Diskon Member (%) <span class="wajib">*</span></label>
                <input type="number"
                       id="diskon_member"
                       name="diskon_member"
                       value="<?= e((string) ($old['diskon_member'] ?? 10)) ?>"
                       min="0"
                       max="50"
                       required>
                <?php if (!empty($error['diskon_member'])): ?>
                    <div class="pesan-error"><?= e($error['diskon_member']) ?></div>
                <?php endif; ?>
            </div>

            <div class="notifikasi notifikasi-info">
                Perubahan berlaku untuk sesi yang dihentikan setelah disimpan. Transaksi lama tidak berubah. Harga per jam diatur di menu Paket.
            </div>
        </fieldset>

        <div class="form-aksi">
            <button type="submit" class="tombol tombol-utama">Simpan Pengaturan</button>
        </div>
    </form>
</div>

<div class="kartu">
    <h2>Contoh Perhitungan (Pemakaian 47 Menit)</h2>
    <p class="teks-bantuan">
        Simulasi biaya pemakaian 47 menit untuk setiap paket Per Jam yang aktif berdasarkan aturan billing yang tersimpan saat ini.
    </p>

    <?php if (empty($daftar_contoh)): ?>
        <p>Belum ada paket Per Jam yang aktif.</p>
    <?php else: ?>
        <div class="tabel-bungkus">
            <table class="tabel">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Paket</th>
                        <th>Tipe Komputer</th>
                        <th>Harga / Jam</th>
                        <th>Menit Ditagih</th>
                        <th>Total (Umum)</th>
                        <th>Total (Member)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; ?>
                    <?php foreach ($daftar_contoh as $contoh): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= e($contoh['nama_paket']) ?></td>
                            <td>
                                <span class="badge badge-<?= e(strtolower($contoh['tipe_komputer'])) ?>">
                                    <?= e($contoh['tipe_komputer']) ?>
                                </span>
                            </td>
                            <td class="teks-kanan"><?= e(rupiah($contoh['harga'])) ?></td>
                            <td><?= e((string) $contoh['menit_tagih']) ?> menit</td>
                            <td class="teks-kanan"><?= e(rupiah($contoh['total_umum'])) ?></td>
                            <td class="teks-kanan"><?= e(rupiah($contoh['total_member'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require $base . 'layout/footer.php'; ?>
