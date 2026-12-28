<?php
// Fungsi bersama untuk semua halaman (docs/03 bagian 0.3).
// File ini di-require oleh koneksi.php, jadi tidak perlu di-require lagi di halaman.

// ===== Format tampilan =====

// Amankan teks sebelum dicetak ke HTML (NFR-02). NULL dicetak sebagai teks kosong.
function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// 15000 → "Rp 15.000"
function rupiah($angka)
{
    return 'Rp ' . number_format((int) $angka, 0, ',', '.');
}

// "2026-12-17 14:30:00" → "17/12/2026 14:30". NULL/kosong → "-"
function tgl($datetime)
{
    if (empty($datetime)) {
        return '-';
    }
    return date('d/m/Y H:i', strtotime($datetime));
}

// 125 → "2 jam 05 menit", 47 → "47 menit"
function durasi($menit)
{
    $menit = (int) $menit;
    $jam   = intdiv($menit, 60);
    $sisa  = $menit % 60;

    if ($jam === 0) {
        return $sisa . ' menit';
    }
    return $jam . ' jam ' . sprintf('%02d', $sisa) . ' menit';
}

// Detik → teks timer "JJ:MM:DD". 3725 → "01:02:05" (FR-BIL-02)
function teks_timer($detik)
{
    $jam   = intdiv($detik, 3600);        // 1 jam = 3600 detik
    $menit = intdiv($detik % 3600, 60);   // sisa detik dibagi 60
    $dtk   = $detik % 60;                 // sisa bagi 60

    return sprintf('%02d:%02d:%02d', $jam, $menit, $dtk); // %02d = 2 digit, contoh 5 → 05
}

// 12 → "TRX-000012"
function no_transaksi($id)
{
    return 'TRX-' . sprintf('%06d', $id);
}

// ===== Notifikasi dan pindah halaman (pola Post/Redirect/Get) =====

// Simpan notifikasi untuk halaman berikutnya. $tipe: 'sukses' atau 'gagal'.
function set_flash($tipe, $pesan)
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

// Cetak notifikasi (hijau/merah) lalu hapus dari session,
// sehingga hilang saat halaman di-refresh (FR-UMM-02). Hanya dipanggil di layout/header.php.
function tampil_flash()
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    echo '<div class="flash flash-' . e($flash['tipe']) . '">' . e($flash['pesan']) . '</div>';
}

// Pindah ke halaman lain lalu hentikan script
function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

// ===== Autentikasi =====

// Cek apakah operator sudah login
function sudah_login()
{
    return isset($_SESSION['id_pengguna']) && (int) $_SESSION['id_pengguna'] > 0;
}

// Wajibkan login sebelum menampilkan halaman terlindungi.
// Panggil di blok BACKEND sebelum require layout/header.php.
function wajib_login($base = '')
{
    if (!sudah_login()) {
        set_flash('gagal', 'Silakan login terlebih dahulu.');
        redirect($base . 'login.php');
    }
}

// ===== Data pengaturan =====

// Ambil satu-satunya baris tabel pengaturan (id_pengaturan = 1).
// Query tanpa input pengguna, jadi cukup mysqli_query.
function ambil_pengaturan($koneksi)
{
    $hasil = mysqli_query($koneksi, 'SELECT * FROM pengaturan WHERE id_pengaturan = 1');
    if (!$hasil || mysqli_num_rows($hasil) === 0) {
        die('Terjadi kesalahan pada database. Silakan coba lagi.'); // NFR-10
    }
    return mysqli_fetch_assoc($hasil);
}

// ===== Perhitungan biaya (BR-12 s/d BR-15) =====
// BR-18: rumus biaya HANYA boleh ada di bagian ini.

// Pembulatan ke atas $x ke kelipatan $k. Contoh: bulat_atas(47, 15) = 60
function bulat_atas($x, $k)
{
    return (int) (ceil($x / $k) * $k);
}

// BR-15: diskon member = FLOOR(subtotal × diskon_member / 100). Umum = 0.
// $member: true jika transaksi atas nama pelanggan member.
function hitung_diskon($subtotal, $member, $pengaturan)
{
    if (!$member) {
        return 0;
    }
    return intdiv((int) $subtotal * (int) $pengaturan['diskon_member'], 100);
}

// Hitung biaya satu sesi.
// $transaksi : baris transaksi berisi snapshot harga_paket, durasi_paket_menit, tarif_lebih,
//              dan jenis ('Per Jam'|'Paket', dari JOIN paket)
// $detik     : TIMESTAMPDIFF(SECOND, waktu_mulai, NOW()) dari MySQL (BR-11)
// $member    : true jika pelanggan member
// $pengaturan: hasil ambil_pengaturan()
function hitung_biaya($transaksi, $detik, $member, $pengaturan)
{
    $pembulatan = (int) $pengaturan['pembulatan_menit'];
    $minimal    = (int) $pengaturan['minimal_menit'];
    $harga      = (int) $transaksi['harga_paket'];

    // BR-12: durasi aktual dibulatkan ke atas per menit, minimal 1 menit
    $durasi_menit = max(1, (int) ceil($detik / 60));

    if ($transaksi['jenis'] === 'Per Jam') {
        // BR-13: minimal tagihan, lalu dibulatkan; biaya dibulatkan ke Rp 100
        $menit_tagih    = bulat_atas(max($durasi_menit, $minimal), $pembulatan);
        $biaya_tambahan = 0;
        $subtotal       = bulat_atas($menit_tagih * $harga / 60, 100);
    } else {
        // BR-14: jenis Paket, kelebihan waktu ditagih dengan tarif_lebih per jam
        $durasi_paket = (int) $transaksi['durasi_paket_menit'];

        if ($durasi_menit <= $durasi_paket) {
            $menit_tagih    = $durasi_paket;
            $biaya_tambahan = 0;
        } else {
            $menit_lebih    = bulat_atas($durasi_menit - $durasi_paket, $pembulatan);
            $menit_tagih    = $durasi_paket + $menit_lebih;
            $biaya_tambahan = bulat_atas($menit_lebih * (int) $transaksi['tarif_lebih'] / 60, 100);
        }
        $subtotal = $harga + $biaya_tambahan;
    }

    // BR-15
    $diskon = hitung_diskon($subtotal, $member, $pengaturan);

    return [
        'durasi_menit'   => $durasi_menit,
        'menit_tagih'    => $menit_tagih,
        'biaya_tambahan' => $biaya_tambahan,
        'subtotal'       => $subtotal,
        'diskon'         => $diskon,
        'total'          => $subtotal - $diskon,
    ];
}
