<?php
// ================= BACKEND =================
$base = '../';
require $base . 'koneksi.php';
wajib_login($base);

// KONTRAK DATA untuk frontend:
//   $daftar      array baris: id_komputer, kode_komputer, tipe, spesifikasi (bisa NULL),
//                status ('Tersedia'|'Dipakai'|'Perbaikan'), keterangan (bisa NULL)
//   $cari        string kata kunci (boleh '')
//   $tipe        string filter tipe: '' | 'Reguler' | 'VIP'
//   $status      string filter status: '' | 'Tersedia' | 'Dipakai' | 'Perbaikan'
//   $ada_filter  bool true jika cari/tipe/status diisi
//   $jumlah      int jumlah baris hasil search/filter

$cari   = trim((string) ($_GET['cari'] ?? ''));
$tipe   = trim((string) ($_GET['tipe'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));

if (!in_array($tipe, ['Reguler', 'VIP'], true)) {
    $tipe = '';
}
if (!in_array($status, ['Tersedia', 'Dipakai', 'Perbaikan'], true)) {
    $status = '';
}

$ada_filter = ($cari !== '' || $tipe !== '' || $status !== '');
$daftar = [];

$query = "SELECT * FROM (
    SELECT k.*,
           CASE
             WHEN k.kondisi = 'Perbaikan' THEN 'Perbaikan'
             WHEN t.id_transaksi IS NOT NULL THEN 'Dipakai'
             ELSE 'Tersedia'
           END AS status
    FROM komputer k
    LEFT JOIN transaksi t
           ON t.id_komputer = k.id_komputer AND t.status = 'Aktif'
) x
WHERE 1=1";

$tipe_param = '';
$param_nilai = [];

if ($cari !== '') {
    $query .= " AND (x.kode_komputer LIKE ? OR x.spesifikasi LIKE ?)";
    $cari_like = '%' . $cari . '%';
    $param_nilai[] = $cari_like;
    $param_nilai[] = $cari_like;
    $tipe_param .= 'ss';
}
if ($tipe !== '') {
    $query .= " AND x.tipe = ?";
    $param_nilai[] = $tipe;
    $tipe_param .= 's';
}
if ($status !== '') {
    $query .= " AND x.status = ?";
    $param_nilai[] = $status;
    $tipe_param .= 's';
}
$query .= " ORDER BY x.kode_komputer";

$stmt = mysqli_prepare($koneksi, $query);
if ($stmt) {
    if (!empty($param_nilai)) {
        mysqli_stmt_bind_param($stmt, $tipe_param, ...$param_nilai);
    }
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        if ($result) {
            while ($baris = mysqli_fetch_assoc($result)) {
                $daftar[] = $baris;
            }
        } else {
            set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.');
        }
    } else {
        set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.');
    }
    mysqli_stmt_close($stmt);
} else {
    set_flash('gagal', 'Terjadi kesalahan pada database. Silakan coba lagi.');
}

$jumlah = count($daftar);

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
