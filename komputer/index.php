<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';

// TODO (Arkan): Ganti blok // DUMMY dengan query 6.1 docs/02 (status turunan, BR-03),
// search ?cari= pada kode_komputer & spesifikasi, filter ?tipe= dan ?status= (FR-KOM-01, FR-KOM-02).

// KONTRAK DATA untuk frontend:
//   $daftar      array baris: id_komputer, kode_komputer, tipe, spesifikasi (bisa NULL),
//                status ('Tersedia'|'Dipakai'|'Perbaikan'), keterangan (bisa NULL)
//   $cari        string kata kunci (boleh '')
//   $tipe        string filter tipe: '' | 'Reguler' | 'VIP'
//   $status      string filter status: '' | 'Tersedia' | 'Dipakai' | 'Perbaikan'
//   $ada_filter  bool true jika cari/tipe/status diisi
//   $jumlah      int jumlah baris hasil search/filter

$daftar = [ // DUMMY
    ['id_komputer' => 1, 'kode_komputer' => 'PC-01', 'tipe' => 'Reguler', 'spesifikasi' => 'Core i5-12400F, RTX 3060, 16GB', 'status' => 'Dipakai',   'keterangan' => null],
    ['id_komputer' => 3, 'kode_komputer' => 'PC-03', 'tipe' => 'Reguler', 'spesifikasi' => 'Core i5-12400F, RTX 3060, 16GB', 'status' => 'Tersedia',  'keterangan' => 'Mouse diganti 12/12'],
    ['id_komputer' => 8, 'kode_komputer' => 'PC-08', 'tipe' => 'Reguler', 'spesifikasi' => null,                             'status' => 'Perbaikan', 'keterangan' => 'VGA rusak'],
    ['id_komputer' => 9, 'kode_komputer' => 'PC-09', 'tipe' => 'VIP',     'spesifikasi' => 'Core i7-13700F, RTX 4070, 32GB', 'status' => 'Dipakai',   'keterangan' => null],
];
$cari       = '';    // DUMMY
$tipe       = '';    // DUMMY
$status     = '';    // DUMMY
$ada_filter = false; // DUMMY
$jumlah     = 4;     // DUMMY

$judul = 'Data Komputer';
$menu  = 'komputer';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-kepala">
    <div>
        <h2>Daftar komputer</h2>
        <p>Status Dipakai dan Tersedia mengikuti sesi billing secara otomatis.</p>
    </div>
    <a href="<?= $base ?>komputer/tambah.php" class="btn btn-utama">Tambah Komputer</a>
</div>

<div class="kartu">
    <!-- FR-KOM-02: search + filter tipe & status (bisa digabung) -->
    <form method="get" action="<?= $base ?>komputer/index.php" class="bilah-alat">
        <input class="input cari" type="text" name="cari" value="<?= e($cari) ?>" placeholder="Cari kode atau spesifikasi">
        <select class="input" name="tipe">
            <option value="">Semua tipe</option>
            <?php foreach (['Reguler', 'VIP'] as $opsi): ?>
                <option value="<?= e($opsi) ?>" <?= $tipe === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="input" name="status">
            <option value="">Semua status</option>
            <?php foreach (['Tersedia', 'Dipakai', 'Perbaikan'] as $opsi): ?>
                <option value="<?= e($opsi) ?>" <?= $status === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-utama">Cari</button>
        <a href="<?= $base ?>komputer/index.php" class="btn">Reset</a>
    </form>

    <div class="kartu-isi tanpa-padding">
        <?php if ($ada_filter): ?>
            <p class="teks-redup">Ditemukan <?= e($jumlah) ?> data.</p>
        <?php endif; ?>

        <?php if (empty($daftar)): ?>
            <div class="kosong">
                <?php if ($cari !== ''): ?>
                    Data dengan kata kunci "<?= e($cari) ?>" tidak ditemukan.
                <?php elseif ($ada_filter): ?>
                    Data tidak ditemukan.
                <?php else: ?>
                    Belum ada data.
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="tabel-bungkus">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Tipe</th>
                            <th>Spesifikasi</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th class="aksi">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; ?>
                        <?php foreach ($daftar as $kom): ?>
                            <?php $pesan_hapus = 'Hapus komputer ' . $kom['kode_komputer'] . '? Data yang dihapus tidak bisa dikembalikan.'; ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><strong><?= e($kom['kode_komputer']) ?></strong></td>
                                <td><span class="badge badge-<?= e(strtolower($kom['tipe'])) ?>"><?= e($kom['tipe']) ?></span></td>
                                <td><?= e($kom['spesifikasi'] ?? '-') ?></td>
                                <!-- Badge: hijau Tersedia, biru Dipakai, abu Perbaikan (FR-KOM-01) -->
                                <td><span class="badge-status badge-<?= e(strtolower($kom['status'])) ?>"><?= e($kom['status']) ?></span></td>
                                <td><?= e($kom['keterangan'] ?? '-') ?></td>
                                <td class="aksi">
                                    <a href="<?= $base ?>komputer/edit.php?id=<?= e($kom['id_komputer']) ?>" class="btn btn-kecil">Edit</a>
                                    <form method="post" action="<?= $base ?>komputer/hapus.php"
                                          onsubmit="return confirm(<?= e(json_encode($pesan_hapus)) ?>)">
                                        <input type="hidden" name="id" value="<?= e($kom['id_komputer']) ?>">
                                        <button type="submit" class="btn btn-bahaya btn-kecil">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require $base . 'layout/footer.php'; ?>
