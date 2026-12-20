# 03 — Functional Requirements

Dokumen ini adalah **kontrak** antar anggota tim. Setiap fitur dibuat sesuai FR di sini, dan setiap test case merujuk ke ID FR. Jika kode dan dokumen ini berbeda, salah satunya harus diperbaiki saat itu juga.

- Format ID: `FR-<MODUL>-<NN>`, contoh `FR-KOM-03`.
- Keputusan desain `K-xx` dan aturan bisnis `BR-xx` ada di [01-analisis-kebutuhan.md](01-analisis-kebutuhan.md).
- Struktur tabel ada di [02-perancangan-database.md](02-perancangan-database.md).
- Semua FR berprioritas **Wajib**, kecuali yang ditandai *(Opsional)*.

---

## 0. Konvensi Implementasi (berlaku untuk semua modul)

### 0.1 Struktur file

Struktur folder mengikuti yang sudah disepakati, dengan **satu tambahan**: `fungsi.php` di root untuk fungsi bersama.

```text
koneksi.php   → koneksi mysqli, timezone, utf8mb4, session_start(), require fungsi.php
fungsi.php    → fungsi bersama (lihat 0.3)
```

### 0.2 Kerangka setiap halaman

Setiap file halaman dibagi dua blok: **BACKEND** (atas) dan **FRONTEND** (bawah). Pembagian pemiliknya ada di [README bagian 1.2](README.md#12-cara-backend-dan-frontend-berbagi-satu-file).

```php
<?php
// ================= BACKEND =================
$base = '../';                       // '' untuk index.php di root
require $base . 'koneksi.php';

// 1. Proses POST (validasi, query, set_flash, redirect) DI SINI,
//    sebelum ada output HTML apa pun.

// 2. Ambil data untuk ditampilkan.

// KONTRAK DATA untuk frontend:
//   $daftar  array baris: id_komputer, kode_komputer, tipe, spesifikasi,
//            status ('Tersedia'|'Dipakai'|'Perbaikan'), keterangan
//   $cari    string kata kunci (boleh '')
//   $tipe    string filter tipe (boleh '')
//   $jumlah  int jumlah baris hasil search/filter

$judul = 'Data Komputer';            // tampil di <title> dan judul halaman
$menu  = 'komputer';                 // menandai menu aktif di sidebar
require $base . 'layout/header.php';
// ================= FRONTEND =================
?>
<!-- HTML halaman: hanya memakai variabel di KONTRAK DATA -->
<?php require $base . 'layout/footer.php'; ?>
```

Aturan blok:

- Blok **BACKEND** tidak berisi HTML. Blok **FRONTEND** tidak berisi query, `$_POST`, validasi, atau perhitungan.
- Kontrak data ditulis backend **lebih dulu**. Frontend boleh memakai data dummy sementara, ditandai `// DUMMY`, dan backend wajib menghapusnya.
- Halaman form juga punya `$error` (array pesan per field) dan `$old` (array isian lama) di kontraknya.
- Semua link dan path memakai `$base`, contoh `<a href="<?= $base ?>komputer/index.php">`.

### 0.3 Fungsi bersama di `fungsi.php`

| Fungsi | Hasil | Dipakai di |
|--------|-------|-----------|
| `e($teks)` | `htmlspecialchars($teks, ENT_QUOTES, 'UTF-8')` | Semua output ke HTML |
| `rupiah($angka)` | `Rp 15.000` | Semua tampilan uang |
| `tgl($datetime)` | `17/12/2026 14:30` | Semua tampilan waktu |
| `durasi($menit)` | `2 jam 05 menit` | Billing, transaksi, struk, laporan |
| `no_transaksi($id)` | `TRX-000012` | Transaksi, struk, notifikasi |
| `teks_timer($detik)` | `01:02:05` (format `HH:MM:SS`) | Nilai awal timer di `billing/index.php` |
| `set_flash($tipe, $pesan)` | `$_SESSION['flash'] = ['tipe' => 'sukses'/'gagal', 'pesan' => ...]` | Setelah setiap aksi |
| `tampil_flash()` | Cetak notifikasi lalu hapus dari session | Hanya di `layout/header.php` |
| `redirect($url)` | `header('Location: ...')` lalu `exit` | Setelah setiap POST |
| `ambil_pengaturan($koneksi)` | Array baris `pengaturan` id 1 | Billing, struk, header, pengaturan |
| `bulat_atas($x, $k)` | Pembulatan ke atas `$x` ke kelipatan `$k` | `hitung_biaya()` |
| `hitung_biaya($transaksi, $detik, $member, $pengaturan)` | Array `durasi_menit`, `menit_tagih`, `biaya_tambahan`, `subtotal`, `diskon`, `total`. `$transaksi` berisi snapshot `harga_paket`, `durasi_paket_menit`, `tarif_lebih`, dan `jenis` (diambil lewat `JOIN paket`; aman karena jenis paket yang sudah dipakai tidak bisa diubah, BR-10) | `billing/stop.php` (rincian GET dan simpan POST) dan `pengaturan/index.php` (contoh FR-SET-03, tidak disimpan). Tidak boleh ada rumus biaya di file lain (BR-18) |
| `hitung_diskon($subtotal, $member, $pengaturan)` | Nilai diskon (BR-15). Dipanggil oleh `hitung_biaya()` | `hitung_biaya()` dan `transaksi/edit.php` |

### 0.4 Pola wajib

| Aspek | Aturan |
|-------|--------|
| **Form tambah/edit** | Satu file menangani dua hal: `GET` = tampilkan form, `POST` = proses. |
| **Setelah sukses** | `set_flash('sukses', ...)` lalu `redirect('index.php')` (pola *Post/Redirect/Get*). |
| **Gagal validasi** | **Tidak** redirect. Form ditampilkan lagi dengan nilai input lama (`value="<?= e($old['nama'] ?? '') ?>"`), pesan error di bawah tiap field yang salah, dan ringkasan *"Periksa kembali isian yang ditandai."* di atas form. |
| **Validasi dua lapis** | Semua input di-`trim()` dulu. Atribut HTML (`required`, `pattern`, `min`, `max`, `maxlength`) dipasang sama dengan aturan server, tetapi **server tetap penentu akhir**. Aturan PHP harus lengkap walaupun atribut HTML-nya dihapus. |
| **Field nonaktif** | Field `<select disabled>` / `<input disabled>` **tidak dikirim** browser saat submit. Untuk field yang dikunci (kondisi komputer yang sedang Dipakai, jenis/tipe paket yang sudah dipakai), server **tidak membaca** nilainya dari `$_POST`, tetapi memakai nilai yang tersimpan di database. Tanpa aturan ini, validasi akan gagal dengan *"tidak valid"*. |
| **Hapus** | Tombol hapus berupa `<form method="post" action="hapus.php" onsubmit="return confirm('...')">` dengan `<input type="hidden" name="id">`. Hapus **tidak** lewat link GET. `hapus.php` menolak request selain `POST` (redirect ke `index.php`). |
| **Parameter URL** | ID data: `?id=`. Kata kunci search: `?cari=`. Filter tanggal: `?dari=YYYY-MM-DD&sampai=YYYY-MM-DD`. Filter lain: `?status=`, `?tipe=`, `?jenis=`, `?metode=`. |
| **ID tidak valid** | Jika `id` kosong, bukan angka, atau tidak ditemukan di edit/detail/hapus/stop/struk: `set_flash('gagal', 'Data tidak ditemukan.')` lalu redirect ke `index.php` modul tersebut. |
| **Error database** | Query yang gagal tidak menampilkan error MySQL mentah. Tampilkan *"Terjadi kesalahan pada database. Silakan coba lagi."* (NFR-10). |
| **Proses multi-tabel** | Proses yang mengubah lebih dari satu tabel wajib memakai transaksi database (`begin_transaction` / `commit` / `rollback`). Dengan status komputer turunan (K-08), mulai dan stop sesi cukup mengubah tabel `transaksi` saja. |
| **Query** | `mysqli` prepared statement untuk semua query yang memakai input pengguna. Query tanpa input boleh `mysqli_query`. |
| **Format tampilan** | Uang `Rp 15.000`, tanggal-waktu `17/12/2026 14:30`, durasi `2 jam 05 menit`, no. transaksi `TRX-` + id 6 digit. |

---

## 1. Umum (UMM)

| ID | Requirement | Kriteria penerimaan |
|----|-------------|---------------------|
| FR-UMM-01 | **Navigasi sidebar.** | Semua halaman (kecuali struk) memakai `layout/header.php` dan `layout/footer.php`. Sidebar berisi 8 menu: Dashboard, Billing, Komputer, Pelanggan, Paket, Transaksi, Laporan, Pengaturan, dan nama warnet dari tabel `pengaturan`. Menu modul yang sedang dibuka tampil aktif (class `aktif`, warna berbeda). `<title>` berisi `$judul – Nama Warnet`. |
| FR-UMM-02 | **Notifikasi hasil proses.** | Setiap tambah, edit, hapus, mulai sesi, stop sesi, dan simpan pengaturan menampilkan notifikasi **hijau** (sukses) atau **merah** (gagal) di atas konten halaman tujuan. Notifikasi hilang saat halaman di-refresh. Teks mengikuti bagian 10. |
| FR-UMM-03 | **Konfirmasi hapus.** | Setiap tombol hapus memunculkan dialog `confirm()` yang menyebut data yang akan dihapus, contoh *"Hapus komputer PC-05? Data yang dihapus tidak bisa dikembalikan."* Memilih *Batal* tidak mengirim request apa pun. |
| FR-UMM-04 | **Tabel data.** | Setiap tabel punya kolom **No** (nomor urut tampilan 1, 2, 3, bukan ID) dan kolom **Aksi** di akhir. Jika data kosong tampil *"Belum ada data."* Jika search tidak menemukan hasil tampil *"Data dengan kata kunci "cari" tidak ditemukan."* Nilai kosong/NULL ditampilkan `-`. |
| FR-UMM-05 | **Search standar.** | Kotak search memakai `GET ?cari=`. Nilai yang diketik tetap terisi setelah mencari. Ada tombol **Reset** ke daftar penuh. Pencocokan memakai `LIKE '%cari%'` (tidak peka huruf besar/kecil) pada kolom yang ditentukan per modul. Di atas tabel tampil *"Ditemukan N data."* saat search/filter aktif. |
| FR-UMM-06 | **Validasi input.** | Semua aturan di tabel validasi modul dicek di PHP. Data tidak tersimpan jika satu saja gagal. |
| FR-UMM-07 | **Koneksi database.** | `koneksi.php` terhubung ke `warnet` di `localhost` dengan user `root` tanpa password, charset `utf8mb4`, timezone WIB (NFR-06). Jika koneksi gagal, halaman menampilkan *"Koneksi database gagal. Pastikan MySQL di XAMPP sudah berjalan dan database warnet sudah diimpor."* lalu berhenti, bukan layar putih. |

---

## 2. Dashboard (DSB) — `index.php`

| ID | Requirement | Kriteria penerimaan |
|----|-------------|---------------------|
| FR-DSB-01 | **Kartu status komputer:** Total, Tersedia, Dipakai, Perbaikan. | Angka sesuai query 6.1 dokumen database. Tersedia + Dipakai + Perbaikan = Total. |
| FR-DSB-02 | **Kartu billing:** jumlah sesi aktif, pendapatan hari ini, jumlah transaksi selesai hari ini. | Pendapatan = jumlah `total` transaksi Selesai dengan `waktu_selesai` hari ini (BR-19). Format rupiah. |
| FR-DSB-03 | **Daftar singkat sesi aktif:** komputer, pelanggan, paket, jam mulai. | Tautan **Lihat Billing** ke `billing/index.php`. Jika kosong: *"Tidak ada sesi aktif."* |
| FR-DSB-04 | **5 transaksi terakhir:** No. transaksi, waktu selesai, komputer, pelanggan, total. | Hanya Selesai, urut `waktu_selesai` terbaru. Tautan **Lihat Semua** ke `transaksi/index.php`. |
| FR-DSB-05 | **Pintasan.** | Tombol **Mulai Sesi** menuju `billing/mulai.php`. |

---

## 3. Komputer (KOM) — `komputer/`

| ID | Requirement | Kriteria penerimaan |
|----|-------------|---------------------|
| FR-KOM-01 | **Daftar komputer** (`index.php`). Kolom: No, Kode, Tipe, Spesifikasi, Status, Keterangan, Aksi (Edit, Hapus). | Urut kode A–Z. Status adalah status turunan (BR-03) dengan badge warna: hijau Tersedia, biru Dipakai, abu-abu Perbaikan. |
| FR-KOM-02 | **Search dan filter.** Search pada `kode_komputer` dan `spesifikasi`. Dropdown filter **Tipe** (Semua/Reguler/VIP) dan **Status** (Semua/Tersedia/Dipakai/Perbaikan). | Search dan kedua filter bisa digabung. Mengikuti FR-UMM-05. |
| FR-KOM-03 | **Tambah komputer** (`tambah.php`). Field: kode, tipe, spesifikasi, kondisi (Baik/Perbaikan), keterangan. | Kode disimpan dalam huruf besar. Lolos validasi → tersimpan, redirect ke daftar dengan notifikasi sukses. |
| FR-KOM-04 | **Edit komputer** (`edit.php?id=`). | Form terisi data lama. Kode boleh diubah selama tetap unik (abaikan dirinya sendiri saat cek duplikat). Jika komputer sedang Dipakai, field kondisi dinonaktifkan dan server tetap menolak perubahan ke Perbaikan (BR-04). |
| FR-KOM-05 | **Hapus komputer** (`hapus.php`). | Ditolak dengan notifikasi gagal jika sedang Dipakai **atau** punya riwayat transaksi (BR-04, BR-08). Pesan menyarankan mengubah kondisi ke Perbaikan. |

**Validasi**

| Field | Aturan | Pesan error |
|-------|--------|-------------|
| `kode_komputer` | Wajib. Diubah ke huruf besar. Pola `^PC-\d{2,3}$`. Unik. | *Kode komputer wajib diisi.* / *Format kode harus PC-01 s.d. PC-999.* / *Kode PC-05 sudah dipakai.* |
| `tipe` | Wajib. `Reguler` atau `VIP`. | *Tipe komputer tidak valid.* |
| `spesifikasi` | Opsional. Maks. 255 karakter. | *Spesifikasi maksimal 255 karakter.* |
| `kondisi` | Wajib. `Baik` atau `Perbaikan`. Saat edit: tidak boleh `Perbaikan` jika sedang Dipakai. | *Kondisi tidak valid.* / *Komputer sedang dipakai, hentikan sesinya dulu sebelum diubah ke Perbaikan.* |
| `keterangan` | Opsional. Maks. 255 karakter. | *Keterangan maksimal 255 karakter.* |

---

## 4. Pelanggan (PLG) — `pelanggan/`

| ID | Requirement | Kriteria penerimaan |
|----|-------------|---------------------|
| FR-PLG-01 | **Daftar pelanggan** (`index.php`). Kolom: No, Nama, No. HP, Email, Jumlah Kunjungan, Tanggal Daftar, Aksi (Detail, Edit, Hapus). | Urut nama A–Z. Jumlah kunjungan = jumlah transaksi Selesai (via `LEFT JOIN ... GROUP BY`). |
| FR-PLG-02 | **Search** pada `nama`, `no_hp`, `email`. | Mengikuti FR-UMM-05. |
| FR-PLG-03 | **Tambah pelanggan** (`tambah.php`). Field: nama, no. HP, email, alamat. | `dibuat_pada` (tanggal daftar) terisi otomatis. |
| FR-PLG-04 | **Edit pelanggan** (`edit.php?id=`). | Form terisi data lama; cek duplikat no. HP mengabaikan dirinya sendiri. |
| FR-PLG-05 | **Hapus pelanggan** (`hapus.php`). | Ditolak jika pelanggan sedang punya sesi Aktif. Jika berhasil, transaksi lamanya tetap ada dan tampil sebagai *Umum* (SET NULL, BR-09). Teks konfirmasi menyebutkan hal ini. |
| FR-PLG-06 | **Detail dan riwayat main** (`detail.php?id=`). | Menampilkan data pelanggan, total kunjungan, total jam main, total pembayaran, dan tabel riwayat transaksi Selesai (No. transaksi, tanggal, komputer, paket, durasi, total, Aksi Struk) urut terbaru. Jika sedang main, tampil *"Sedang bermain di PC-xx sejak 14:30"*. Ada tombol **Edit** dan **Kembali**. |

**Validasi**

| Field | Aturan | Pesan error |
|-------|--------|-------------|
| `nama` | Wajib. 3–100 karakter. Hanya huruf, spasi, titik, apostrof (`^[A-Za-z .']+$`). | *Nama wajib diisi (3–100 huruf).* / *Nama hanya boleh berisi huruf, spasi, titik, dan apostrof.* |
| `no_hp` | Wajib. Pola `^08\d{8,13}$` (10–15 digit). Unik. | *No. HP harus diawali 08 dan berisi 10–15 digit.* / *No. HP sudah terdaftar atas nama X.* |
| `email` | Opsional. `filter_var(..., FILTER_VALIDATE_EMAIL)`. Maks. 100. | *Format email tidak valid.* |
| `alamat` | Opsional. Maks. 255. | *Alamat maksimal 255 karakter.* |

---

## 5. Paket (PKT) — `paket/`

| ID | Requirement | Kriteria penerimaan |
|----|-------------|---------------------|
| FR-PKT-01 | **Daftar paket** (`index.php`). Kolom: No, Nama Paket, Jenis, Tipe Komputer, Durasi, Harga, Tarif Lebih, Status (Aktif/Nonaktif), Keterangan, Aksi. | Urut tipe, lalu jenis, lalu durasi terpendek. Durasi Per Jam ditampilkan *"per jam"*; durasi Paket dalam format jam-menit. Tarif Lebih Per Jam ditampilkan `-`. |
| FR-PKT-02 | **Search** pada `nama_paket` dan `keterangan`, ditambah filter **Jenis** dan **Tipe Komputer**. | Mengikuti FR-UMM-05. |
| FR-PKT-03 | **Tambah paket** (`tambah.php`). Field: nama, jenis, tipe komputer, durasi (menit), harga, tarif lebih, aktif (checkbox, default tercentang), keterangan. | Jika jenis Per Jam, server **memaksa** `durasi_menit = 60` dan `tarif_lebih = NULL` apa pun isinya. Nama duplikat ditolak. |
| FR-PKT-04 | **Edit paket** (`edit.php?id=`). | Form terisi data lama. Di atas form tampil keterangan *"Perubahan harga hanya berlaku untuk sesi yang dimulai setelah disimpan."* (BR-17). Jika paket sudah pernah dipakai, field jenis dan tipe komputer dinonaktifkan dan server menolak perubahannya (BR-10). |
| FR-PKT-05 | **Hapus paket** (`hapus.php`). | Ditolak jika paket pernah dipakai transaksi (RESTRICT, BR-08). Pesan menyarankan menonaktifkan paket. |

**Validasi**

| Field | Aturan | Pesan error |
|-------|--------|-------------|
| `nama_paket` | Wajib. 3–50 karakter. Unik. | *Nama paket wajib diisi (3–50 karakter).* / *Nama paket sudah ada.* |
| `jenis` | Wajib. `Per Jam` atau `Paket`. Tidak boleh berubah jika paket sudah dipakai. | *Jenis paket tidak valid.* / *Jenis paket tidak bisa diubah karena sudah dipakai di transaksi.* |
| `tipe_komputer` | Wajib. `Reguler` atau `VIP`. Tidak boleh berubah jika paket sudah dipakai. | *Tipe komputer tidak valid.* / *Tipe komputer tidak bisa diubah karena paket sudah dipakai di transaksi.* |
| `durasi_menit` | Jenis Paket: wajib, bilangan bulat 15–1440, kelipatan 15. Jenis Per Jam: diabaikan, disimpan 60. | *Durasi wajib diisi untuk jenis Paket.* / *Durasi harus 15–1440 menit dan kelipatan 15.* |
| `harga` | Wajib. Bilangan bulat 1.000–1.000.000, kelipatan 100. | *Harga harus Rp 1.000 – Rp 1.000.000, kelipatan Rp 100.* |
| `tarif_lebih` | Jenis Paket: wajib, bilangan bulat 1.000–100.000, kelipatan 100. Jenis Per Jam: diabaikan, disimpan NULL. | *Tarif lebih wajib diisi untuk jenis Paket.* / *Tarif lebih harus Rp 1.000 – Rp 100.000 per jam.* |
| `aktif` | Checkbox: dicentang = 1, tidak dicentang = 0. | — |
| `keterangan` | Opsional. Maks. 255. | *Keterangan maksimal 255 karakter.* |

---

## 6. Billing (BIL) — `billing/`

| ID | Requirement | Kriteria penerimaan |
|----|-------------|---------------------|
| FR-BIL-01 | **Daftar sesi aktif** (`index.php`). Kolom: No, Komputer (kode + tipe), Pelanggan (nama atau *Umum*), Paket, Waktu Mulai, Durasi Berjalan, Sisa Waktu (jenis Paket saja), Aksi (Stop). Tombol **Mulai Sesi** di atas tabel. | Hanya transaksi Aktif. Urut kode komputer. Jika kosong tampil *"Tidak ada sesi aktif."* beserta tombol Mulai Sesi. |
| FR-BIL-02 | **Timer berjalan** (`assets/timer.js`). | Mengikuti kontrak timer di bawah. Detik berasal dari server, bukan jam browser (BR-11). Durasi Berjalan dan Sisa Waktu tampil `HH:MM:SS` dan bertambah/berkurang tiap detik tanpa reload. Sisa ≤ 5 menit: baris kuning. Sisa habis: baris merah dan Sisa Waktu menjadi **Habis +MM:SS** (waktu lebih terus bertambah, karena ditagih). Sesi **tidak** berhenti otomatis (K-05). |
| FR-BIL-03 | **Form mulai sesi** (`mulai.php`). Field: komputer, pelanggan (opsional), paket, catatan (opsional). | Dropdown komputer hanya berisi status Tersedia, label `PC-03 (Reguler)`. Dropdown pelanggan diawali *"Umum (tanpa data)"* lalu pelanggan yang **tidak** sedang punya sesi aktif (BR-02). Dropdown paket hanya paket `aktif = 1` (BR-06), label `[Reguler] Paket 3 Jam — Rp 15.000`. Jika tidak ada komputer tersedia, form diganti pesan *"Semua komputer sedang dipakai atau dalam perbaikan."* |
| FR-BIL-04 | **Simpan mulai sesi** (POST `mulai.php`). | Server **mengecek ulang** ketersediaan komputer dan pelanggan saat submit. `INSERT` transaksi berstatus Aktif dengan `waktu_mulai = NOW()` dan snapshot `harga_paket`, `durasi_paket_menit`, `tarif_lebih` dari tabel `paket` saat itu (K-04). Sukses → redirect ke `billing/index.php`. |
| FR-BIL-05 | **Konfirmasi stop** (`stop.php?id=`, GET). | Hanya untuk transaksi Aktif. Menampilkan: komputer, pelanggan, paket, waktu mulai, waktu sekarang, durasi, rincian biaya (Per Jam: menit tagih × tarif; Paket: harga paket + biaya tambahan), diskon, **total**, pilihan metode bayar (**Tunai**, **QRIS**, **Transfer**; default Tunai), tombol **Selesaikan** (POST) dan **Batal**. |
| FR-BIL-06 | **Proses stop** (POST `stop.php`). | Biaya **dihitung ulang** dengan `NOW()` saat tombol ditekan, bukan mengambil angka dari halaman konfirmasi. `UPDATE` kolom `waktu_selesai`, `durasi_menit`, `menit_tagih`, `biaya_tambahan`, `subtotal`, `diskon`, `total`, `metode_bayar`, `status = 'Selesai'` dengan kondisi `WHERE id_transaksi = ? AND status = 'Aktif'`, sehingga stop dua kali tidak tercatat ganda. Sukses → redirect ke `transaksi/struk.php?id=`. |
| FR-BIL-07 | **Perhitungan biaya** sesuai BR-12 s/d BR-16 lewat `hitung_biaya()`. | Kelima contoh di bagian 10.4 dokumen analisis menghasilkan angka yang persis sama. |

**Kontrak timer** (antara `billing/index.php` dan `assets/timer.js`)

```html
<tr class="sesi"
    data-detik="2820"          ← detik berjalan saat halaman dibuat, dari server:
                                 TIMESTAMPDIFF(SECOND, waktu_mulai, NOW())
    data-batas="10800">        ← hanya jenis Paket: durasi_paket_menit × 60.
                                 Untuk Per Jam atribut ini tidak ada.
  ...
  <td class="timer-berjalan">00:47:00</td>   ← nilai awal dari PHP
  <td class="timer-sisa">02:13:00</td>       ← Per Jam: isi "-"
  ...
</tr>
```

`timer.js` menambah `data-detik` setiap detik, lalu memperbarui kedua sel. Sisa = `batas − detik`; jika negatif, tampil `Habis +MM:SS`. Class yang ditambahkan ke `<tr>`: `timer-hampir` (sisa ≤ 300 detik) dan `timer-habis` (sisa < 0). Nilai awal ditulis PHP supaya halaman tetap terbaca tanpa JavaScript.

**Validasi**

| Halaman | Field | Aturan | Pesan error |
|---------|-------|--------|-------------|
| Mulai | `id_komputer` | Wajib. Ada di DB, kondisi Baik, dan tidak punya sesi Aktif. | *Pilih komputer.* / *Komputer PC-03 sudah tidak tersedia, pilih komputer lain.* |
| Mulai | `id_pelanggan` | Opsional (kosong = Umum). Jika diisi: ada di DB dan tanpa sesi Aktif. | *Pelanggan tidak ditemukan.* / *Pelanggan ini masih punya sesi aktif di PC-xx.* |
| Mulai | `id_paket` | Wajib. Ada di DB dan `aktif = 1`. Tipe paket = tipe komputer (BR-05). | *Pilih paket.* / *Paket tidak tersedia.* / *Paket X hanya untuk komputer VIP.* |
| Mulai | `catatan` | Opsional. Maks. 255. | *Catatan maksimal 255 karakter.* |
| Stop | `id` | Transaksi ada dan berstatus Aktif. | (redirect) *Sesi tidak ditemukan atau sudah dihentikan.* |
| Stop | `metode_bayar` | Wajib. `Tunai`, `QRIS`, atau `Transfer`. | *Pilih metode bayar.* |

---

## 7. Transaksi (TRX) — `transaksi/`

Transaksi **tidak punya** `tambah.php`. Transaksi dibuat oleh Billing (FR-BIL-04) dan diselesaikan oleh FR-BIL-06. Hal ini dijelaskan di laporan BAB III 3.5.

| ID | Requirement | Kriteria penerimaan |
|----|-------------|---------------------|
| FR-TRX-01 | **Daftar transaksi** (`index.php`). Kolom: No, No. Transaksi, Waktu Selesai, Komputer, Pelanggan, Paket, Durasi, Total, Metode Bayar, Aksi (Struk, Edit, Hapus). | Hanya status Selesai (BR-07). Urut terbaru. Baris bawah menampilkan **total pendapatan** dari data yang sedang tampil. |
| FR-TRX-02 | **Search dan filter.** Search pada No. transaksi (`TRX-000012` atau `12`), nama pelanggan, kode komputer, nama paket. Filter `dari`–`sampai` berdasarkan tanggal `waktu_selesai`, dan dropdown **Metode Bayar** (Semua/Tunai/QRIS/Transfer). | Semua bisa digabung. Tanpa filter tanggal, tampil semua data. Query 6.2 dokumen database. |
| FR-TRX-03 | **Edit transaksi** (`edit.php?id=`). Field yang bisa diubah: **pelanggan**, **metode bayar**, **catatan**. | Waktu, durasi, paket, komputer, dan rincian biaya tampil sebagai teks (read-only) agar data keuangan tetap konsisten. Jika status member berubah (Umum ↔ member), `diskon` dihitung ulang dengan `hitung_diskon()` dari `subtotal` tersimpan, lalu `total = subtotal − diskon`; `subtotal` dan `menit_tagih` **tidak** berubah. Transaksi Aktif tidak bisa diedit (BR-07). |
| FR-TRX-04 | **Hapus transaksi** (`hapus.php`). | Hanya transaksi Selesai. Dialog konfirmasi menyebut No. transaksi dan totalnya. |
| FR-TRX-05 | **Cetak struk** (`struk.php?id=`). Halaman tanpa sidebar, lebar ±80 mm. | Isi: nama, alamat, telepon warnet; No. transaksi; komputer; pelanggan; paket; waktu mulai dan selesai; durasi; rincian (Per Jam: menit ditagih × tarif; Paket: harga paket + kelebihan waktu); subtotal; diskon member (jika ada); **total**; metode bayar; pesan struk. Tombol **Cetak** (`window.print()`) dan **Kembali** tidak ikut tercetak (`@media print`). |

**Validasi**

| Halaman | Field | Aturan | Pesan error |
|---------|-------|--------|-------------|
| Index | `dari`, `sampai` | Opsional. Format `YYYY-MM-DD` yang valid (`checkdate`); `dari` ≤ `sampai`. Jika hanya `dari` yang diisi: tampil sejak tanggal itu. Jika hanya `sampai`: tampil sampai tanggal itu. Jika tidak valid, filter tanggal diabaikan dan tampil notifikasi gagal. | *Tanggal tidak valid.* / *Tanggal awal tidak boleh setelah tanggal akhir.* |
| Index | `metode` | Opsional. Nilai di luar Tunai/QRIS/Transfer diabaikan. | — |
| Edit | `id_pelanggan` | Opsional (kosong = Umum). Jika diisi: ada di DB. | *Pelanggan tidak ditemukan.* |
| Edit | `metode_bayar` | Wajib. `Tunai`, `QRIS`, atau `Transfer`. | *Pilih metode bayar.* |
| Edit | `catatan` | Opsional. Maks. 255. | *Catatan maksimal 255 karakter.* |

---

## 8. Laporan (LAP) — `laporan/index.php`

| ID | Requirement | Kriteria penerimaan |
|----|-------------|---------------------|
| FR-LAP-01 | **Filter periode** `dari` dan `sampai`. | Default: tanggal 1 bulan berjalan s.d. hari ini. Validasi sama dengan filter transaksi, tetapi wajib; jika tidak valid, tampil notifikasi gagal dan laporan **tidak** dihitung. Periode tertulis di judul, contoh *"Laporan 01/12/2026 – 17/12/2026"*. |
| FR-LAP-02 | **Ringkasan:** total pendapatan, jumlah transaksi, total jam pemakaian, rata-rata pendapatan per transaksi. | Hanya transaksi Selesai pada periode (BR-19). Jika tidak ada transaksi, semua angka dan persentase (termasuk di FR-LAP-04) bernilai 0, bukan error pembagian nol. |
| FR-LAP-03 | **Rekap per hari:** Tanggal, Jumlah Transaksi, Total Durasi, Pendapatan. | Query 6.3, urut tanggal, plus baris total. |
| FR-LAP-04 | **Rekap per paket** dan **per komputer:** dua tabel berisi jumlah transaksi, total durasi, dan pendapatan. | Rekap per paket diurutkan pendapatan terbesar dan menampilkan persentase dari total. Rekap per komputer diurutkan total durasi terbesar. |
| FR-LAP-05 | **Rekap per metode bayar:** Tunai, QRIS, Transfer dengan jumlah transaksi dan pendapatan. | Ketiga metode selalu tampil walaupun nilainya 0. |
| FR-LAP-06 | **Cetak laporan.** | Tombol Cetak; saat dicetak sidebar dan form filter disembunyikan, periode tertulis di judul. |

---

## 9. Pengaturan (SET) — `pengaturan/index.php`

| ID | Requirement | Kriteria penerimaan |
|----|-------------|---------------------|
| FR-SET-01 | **Edit pengaturan.** Satu form dengan dua kelompok: *Profil Warnet* (nama, alamat, telepon, pesan struk) dan *Aturan Billing* (pembulatan menit sebagai dropdown, minimal menit, diskon member). | Form terisi nilai saat ini dari baris `id_pengaturan = 1`. Simpan memakai `UPDATE`, tidak ada tambah/hapus. Nama warnet baru langsung tampil di sidebar setelah disimpan. |
| FR-SET-02 | **Info dampak perubahan.** | Di bawah kelompok Aturan Billing tampil: *"Perubahan berlaku untuk sesi yang dihentikan setelah disimpan. Transaksi lama tidak berubah. Harga per jam diatur di menu Paket."* (BR-17) |
| FR-SET-03 | **Contoh perhitungan.** | Halaman menampilkan contoh biaya pemakaian 47 menit untuk setiap paket Per Jam yang aktif, berdasarkan nilai yang tersimpan, agar operator bisa mengecek efek aturan pembulatan. |

**Validasi**

| Field | Aturan | Pesan error |
|-------|--------|-------------|
| `nama_warnet` | Wajib. 3–100 karakter. | *Nama warnet wajib diisi (3–100 karakter).* |
| `alamat` | Wajib. Maks. 255. | *Alamat wajib diisi.* |
| `no_telepon` | Wajib. Pola `^0\d{8,13}$`. | *No. telepon harus diawali 0 dan berisi 9–14 digit.* |
| `pesan_struk` | Opsional. Maks. 255. | *Pesan struk maksimal 255 karakter.* |
| `pembulatan_menit` | Wajib. Salah satu dari 1, 5, 10, 15, 30, 60. | *Pilihan pembulatan tidak valid.* |
| `minimal_menit` | Wajib. Bilangan bulat 0–120. | *Minimal tagihan harus 0–120 menit.* |
| `diskon_member` | Wajib. Bilangan bulat 0–50. | *Diskon member harus 0–50%.* |

---

## 10. Pesan Notifikasi Standar

Pola kalimat: **[Objek] [identitas] berhasil [aksi].** / **Gagal [aksi]: [alasan].**

| Kejadian | Tipe | Pesan |
|----------|------|-------|
| Tambah | sukses | *Komputer PC-05 berhasil ditambahkan.* / *Pelanggan Budi Santoso berhasil ditambahkan.* / *Paket Reguler 3 Jam berhasil ditambahkan.* |
| Edit | sukses | *Data komputer PC-05 berhasil diperbarui.* (pola sama untuk modul lain) / *Transaksi TRX-000012 berhasil diperbarui.* |
| Hapus | sukses | *Komputer PC-05 berhasil dihapus.* / *Transaksi TRX-000012 berhasil dihapus.* |
| Hapus ditolak (riwayat) | gagal | *Gagal menghapus: PC-05 memiliki riwayat transaksi. Ubah kondisinya menjadi Perbaikan.* / *Gagal menghapus: Paket Reguler 3 Jam sudah pernah dipakai. Nonaktifkan paket ini.* |
| Hapus ditolak (sesi aktif) | gagal | *Gagal menghapus: PC-05 sedang dipakai.* / *Gagal menghapus: Budi Santoso sedang bermain di PC-03.* |
| Edit/hapus transaksi Aktif | gagal | *Gagal: sesi masih berjalan. Hentikan dulu melalui menu Billing.* |
| Mulai sesi | sukses | *Sesi di PC-03 dimulai (Paket Reguler 3 Jam).* |
| Mulai sesi gagal | gagal | *Gagal memulai sesi: PC-03 sudah tidak tersedia.* |
| Stop sesi | sukses | *Sesi di PC-03 selesai. Total Rp 16.500 (QRIS).* |
| Stop sesi gagal | gagal | *Sesi tidak ditemukan atau sudah dihentikan.* |
| Simpan pengaturan | sukses | *Pengaturan berhasil disimpan.* |
| ID tidak ditemukan | gagal | *Data tidak ditemukan.* |
| Error database | gagal | *Terjadi kesalahan pada database. Silakan coba lagi.* |

Teks `confirm()` hapus:

| Modul | Teks |
|-------|------|
| Komputer | *Hapus komputer PC-05? Data yang dihapus tidak bisa dikembalikan.* |
| Pelanggan | *Hapus pelanggan Budi Santoso? Riwayat transaksinya akan tetap ada sebagai pelanggan Umum.* |
| Paket | *Hapus paket Reguler 3 Jam? Data yang dihapus tidak bisa dikembalikan.* |
| Transaksi | *Hapus transaksi TRX-000012 (Rp 16.500)? Pendapatan di laporan akan berkurang.* |

---

## 11. Template Test Case

Ditulis oleh pasangan pemilik modul, **dijalankan oleh pasangan lain** (uji silang, README bagian 1.4), lalu dikumpulkan oleh Arkan untuk laporan BAB IV 4.3. Setiap kriteria penerimaan dan setiap baris tabel validasi = minimal 1 skenario uji.

| ID | FR | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil aktual | Status |
|----|----|----------|---------|----------|----------------------|--------------|--------|
| TC-KOM-01 | FR-KOM-03 | Tambah komputer valid | Buka Tambah, isi form, Simpan | `pc-11`, Reguler, Baik | Kembali ke daftar, notifikasi *"Komputer PC-11 berhasil ditambahkan."*, kode tersimpan huruf besar | | |
| TC-KOM-02 | FR-KOM-03 | Kode duplikat | Sama seperti di atas | `PC-01` | Tetap di form, error *"Kode PC-01 sudah dipakai."*, isian lain tetap terisi | | |
| TC-KOM-03 | FR-KOM-05 | Hapus komputer yang punya riwayat | Klik Hapus pada PC-01, OK | — | Notifikasi gagal, data tetap ada | | |
| TC-BIL-01 | FR-BIL-07 | Contoh biaya no. 5 | Mulai sesi Umum di Paket Reguler 3 Jam, ubah `waktu_mulai` jadi 192 menit lalu lewat phpMyAdmin, Stop, pilih QRIS | — | Menit tagih 195, biaya tambahan Rp 1.500, total Rp 16.500, metode QRIS | | |

Jumlah minimum test case per modul CRUD:

- Tambah: 1 berhasil + 1 gagal untuk **setiap** aturan validasi.
- Edit: 1 berhasil + 1 gagal.
- Hapus: 1 berhasil + 1 dibatalkan di `confirm()` + 1 ditolak (jika ada aturan penolakan).
- Search: 1 ditemukan + 1 tidak ditemukan + 1 gabungan kata kunci dan filter.
- Billing: kelima contoh perhitungan di dokumen analisis bagian 10.4, plus stop dengan tiap metode bayar.
