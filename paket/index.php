<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// TODO (Arkan): Ganti blok // DUMMY dengan query daftar paket urut tipe, jenis, durasi (FR-PKT-01).
// Search ?cari= pada nama_paket & keterangan, filter ?jenis= dan ?tipe= (FR-PKT-02).

// KONTRAK DATA untuk frontend:
//   $daftar      array baris: id_paket, nama_paket, jenis ('Per Jam'|'Paket'),
//                tipe_komputer ('Reguler'|'VIP'), durasi_menit (int), harga (int),
//                tarif_lebih (int|null), aktif (1|0), keterangan (bisa NULL)
//   $cari        string kata kunci (boleh '')
//   $jenis       string filter jenis: '' | 'Per Jam' | 'Paket'
//   $tipe        string filter tipe komputer: '' | 'Reguler' | 'VIP'
//   $ada_filter  bool true jika cari/jenis/tipe diisi
//   $jumlah      int jumlah baris hasil search/filter

$daftar = [ // DUMMY
    ['id_paket' => 1, 'nama_paket' => 'Reguler Per Jam',     'jenis' => 'Per Jam', 'tipe_komputer' => 'Reguler', 'durasi_menit' => 60,  'harga' => 6000,  'tarif_lebih' => null, 'aktif' => 1, 'keterangan' => null],
    ['id_paket' => 4, 'nama_paket' => 'Paket Reguler 3 Jam', 'jenis' => 'Paket',   'tipe_komputer' => 'Reguler', 'durasi_menit' => 180, 'harga' => 15000, 'tarif_lebih' => 6000, 'aktif' => 1, 'keterangan' => 'Paling laris'],
    ['id_paket' => 6, 'nama_paket' => 'Paket Malam 8 Jam',   'jenis' => 'Paket',   'tipe_komputer' => 'Reguler', 'durasi_menit' => 480, 'harga' => 35000, 'tarif_lebih' => 6000, 'aktif' => 0, 'keterangan' => null],
    ['id_paket' => 2, 'nama_paket' => 'VIP Per Jam',         'jenis' => 'Per Jam', 'tipe_komputer' => 'VIP',     'durasi_menit' => 60,  'harga' => 8000,  'tarif_lebih' => null, 'aktif' => 1, 'keterangan' => null],
];
$cari       = '';    // DUMMY
$jenis      = '';    // DUMMY
$tipe       = '';    // DUMMY
$ada_filter = false; // DUMMY
$jumlah     = 4;     // DUMMY

$judul = 'Data Paket';
$menu  = 'paket';
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>

<div class="halaman-kepala">
    <div>
        <h2>Daftar paket tarif</h2>
        <p>Paket nonaktif tidak muncul di form Mulai Sesi.</p>
    </div>
    <a href="<?= $base ?>paket/tambah.php" class="btn btn-utama">Tambah Paket</a>
</div>

<div class="kartu">
    <!-- FR-PKT-02: search + filter jenis & tipe komputer -->
    <form method="get" action="<?= $base ?>paket/index.php" class="bilah-alat">
        <input class="input cari" type="text" name="cari" value="<?= e($cari) ?>" placeholder="Cari nama paket atau keterangan">
        <select class="input" name="jenis">
            <option value="">Semua jenis</option>
            <?php foreach (['Per Jam', 'Paket'] as $opsi): ?>
                <option value="<?= e($opsi) ?>" <?= $jenis === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="input" name="tipe">
            <option value="">Semua tipe</option>
            <?php foreach (['Reguler', 'VIP'] as $opsi): ?>
                <option value="<?= e($opsi) ?>" <?= $tipe === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-utama">Cari</button>
        <a href="<?= $base ?>paket/index.php" class="btn">Reset</a>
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
                            <th>Nama Paket</th>
                            <th>Jenis</th>
                            <th>Tipe Komputer</th>
                            <th>Durasi</th>
                            <th class="rata-kanan">Harga</th>
                            <th class="rata-kanan">Tarif Lebih</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th class="aksi">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; ?>
                        <?php foreach ($daftar as $pkt): ?>
                            <?php $pesan_hapus = 'Hapus paket ' . $pkt['nama_paket'] . '? Data yang dihapus tidak bisa dikembalikan.'; ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><strong><?= e($pkt['nama_paket']) ?></strong></td>
                                <td><?= e($pkt['jenis']) ?></td>
                                <td><span class="badge badge-<?= e(strtolower($pkt['tipe_komputer'])) ?>"><?= e($pkt['tipe_komputer']) ?></span></td>
                                <!-- Per Jam ditulis "per jam", Paket dalam format jam-menit (FR-PKT-01) -->
                                <td><?= $pkt['jenis'] === 'Per Jam' ? 'per jam' : e(durasi($pkt['durasi_menit'])) ?></td>
                                <td class="rata-kanan angka"><?= e(rupiah($pkt['harga'])) ?></td>
                                <td class="rata-kanan angka"><?= $pkt['tarif_lebih'] === null ? '-' : e(rupiah($pkt['tarif_lebih'])) ?></td>
                                <td>
                                    <?php if ($pkt['aktif'] == 1): ?>
                                        <span class="badge-status badge-aktif">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge-status badge-nonaktif">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($pkt['keterangan'] ?? '-') ?></td>
                                <td class="aksi">
                                    <a href="<?= $base ?>paket/edit.php?id=<?= e($pkt['id_paket']) ?>" class="btn btn-kecil">Edit</a>
                                    <form method="post" action="<?= $base ?>paket/hapus.php"
                                          onsubmit="return confirm(<?= e(json_encode($pesan_hapus)) ?>)">
                                        <input type="hidden" name="id" value="<?= e($pkt['id_paket']) ?>">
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
