# 01 — Analisis Kebutuhan Sistem

Sistem Billing Warnet (selanjutnya disebut **sistem**).

---

## 1. Latar Belakang dan Masalah

Warnet skala kecil umumnya masih mencatat pemakaian komputer secara manual, di buku atau mengandalkan ingatan operator. Jam mulai ditulis tangan, biaya dihitung saat pelanggan selesai, dan rekap pendapatan dibuat di akhir hari. Cara ini menimbulkan masalah:

| No | Masalah | Dampak |
|----|---------|--------|
| M1 | Waktu mulai dan selesai dicatat manual | Durasi sering salah catat, biaya yang ditagih tidak tepat |
| M2 | Biaya dihitung manual dengan aturan pembulatan yang berbeda-beda | Tarif tidak konsisten antar operator |
| M3 | Operator sulit melihat komputer mana yang kosong, dipakai, atau rusak | Pelanggan menunggu, komputer menganggur |
| M4 | Data dan riwayat kunjungan pelanggan tetap tidak terdokumentasi | Tidak bisa memberi diskon member atau melihat riwayat |
| M5 | Rekap pendapatan harian dan bulanan dihitung ulang dari catatan kertas | Lambat dan sulit dicek ulang |

## 2. Tujuan Sistem

| No | Tujuan | Menjawab masalah |
|----|--------|------------------|
| T1 | Mencatat sesi pemakaian komputer (mulai–selesai) dengan waktu dari server dan timer otomatis | M1 |
| T2 | Menghitung biaya otomatis dan konsisten dengan satu rumus | M2 |
| T3 | Menampilkan status setiap komputer (Tersedia / Dipakai / Perbaikan) | M3 |
| T4 | Mengelola data pelanggan member beserta riwayat bermainnya | M4 |
| T5 | Menyimpan riwayat transaksi, mencetak struk, dan menyajikan laporan pendapatan per periode | M5 |

## 3. Aktor

| Aktor | Peran |
|-------|-------|
| **Operator** | Satu-satunya pengguna aplikasi. Mengelola semua data, menjalankan billing, mencetak struk, melihat laporan, dan mengubah pengaturan. |
| Pelanggan | Bukan pengguna aplikasi. Datanya dicatat oleh operator. |

## 4. Ruang Lingkup

### 4.1 Termasuk (in scope)

1. Manajemen data komputer (CRUD + pencarian), termasuk tipe Reguler/VIP.
2. Manajemen data pelanggan member (CRUD + pencarian + riwayat main).
3. Manajemen paket tarif (CRUD + pencarian), jenis Per Jam dan Paket durasi tetap.
4. Billing: memulai sesi, timer sesi aktif, menghentikan sesi dan menghitung biaya.
5. Diskon member (persentase diatur di Pengaturan).
6. Pencatatan metode bayar: **Tunai, QRIS, Transfer**.
7. Riwayat transaksi (lihat, cari, filter tanggal, ubah, hapus, cetak struk).
8. Laporan pendapatan per periode, per hari, per paket, dan per komputer.
9. Pengaturan profil warnet dan aturan billing.
10. Dashboard ringkasan.

### 4.2 Tidak termasuk (out of scope)

| Fitur | Alasan |
|-------|--------|
| Login dan manajemen user | Tidak diwajibkan spesifikasi; satu operator di satu komputer kasir. Fokus ke CRUD dan database. |
| Mengunci / membuka komputer klien secara otomatis | Butuh aplikasi di sisi klien, di luar PHP + MySQL |
| Integrasi payment gateway | QRIS dan Transfer hanya **dicatat** sebagai metode bayar, tidak diproses oleh sistem |
| Saldo / deposit member | Menambah tabel dan alur baru di luar kebutuhan tugas |
| Penjualan makanan/minuman | Di luar domain billing komputer |
| Pagination tabel | Jumlah data tugas kecil; bisa jadi saran pengembangan (BAB V) |
| Cetak ke printer thermal | Struk dicetak lewat fitur cetak browser |

## 5. Keputusan Desain

| ID | Keputusan | Alasan |
|----|-----------|--------|
| K-01 | Tidak ada login; aplikasi dipakai satu operator di satu komputer kasir. | Tidak diwajibkan spesifikasi tugas. |
| K-02 | Pelanggan **opsional** saat mulai sesi (bisa *Umum*). | Warnet sering melayani pelanggan tanpa data. |
| K-03 | Dua jenis paket: **Per Jam** (bayar sesuai waktu pakai) dan **Paket** (durasi dan harga tetap). Keduanya disimpan di tabel `paket`. | Pola tarif umum di warnet. Tarif Reguler dan VIP bisa berbeda karena tiap paket punya tipe komputer. |
| K-04 | Harga paket **disalin (snapshot)** ke transaksi saat sesi **dimulai**, dan hasil hitungan biaya disimpan saat sesi **dihentikan**. | Perubahan harga di kemudian hari tidak boleh mengubah sesi yang sedang berjalan maupun transaksi lama. |
| K-05 | Sesi tidak berhenti otomatis saat paket habis; operator yang menekan Stop. Kelebihan waktu paket ditagih dengan **tarif lebih per jam** milik paket tersebut. | Sesuai praktik di lapangan; tidak perlu proses latar belakang. |
| K-06 | Satu tabel `transaksi` untuk sesi aktif **dan** riwayat, dibedakan kolom `status`. | Satu sumber data, tanpa pemindahan baris antartabel. |
| K-07 | Waktu selalu diambil dari **server** (`NOW()`), bukan dari browser. | Mencegah selisih jam antara komputer klien dan server. |
| K-08 | Status *Dipakai* pada komputer **tidak disimpan**, tetapi diturunkan dari ada/tidaknya transaksi Aktif. Tabel `komputer` hanya menyimpan kondisi fisik (Baik/Perbaikan). | Mencegah data tidak sinkron (sesi sudah stop tetapi komputer masih tercatat dipakai). |
| K-09 | Metode bayar Tunai, QRIS, Transfer dicatat di transaksi. | Warnet kini umum menerima pembayaran non-tunai; laporan bisa dipisah per metode. |

## 6. Use Case

```mermaid
flowchart LR
    OP([Operator])
    OP --> UC1[Melihat dashboard]
    OP --> UC2[Mengelola data komputer]
    OP --> UC3[Mengelola data pelanggan]
    OP --> UC4[Mengelola paket tarif]
    OP --> UC5[Memulai sesi billing]
    OP --> UC6[Menghentikan sesi dan menghitung biaya]
    OP --> UC7[Mengelola riwayat transaksi]
    OP --> UC8[Mencetak struk]
    OP --> UC9[Melihat laporan pendapatan]
    OP --> UC10[Mengubah pengaturan]
    UC6 -. include .-> UC8
```

## 7. Alur Proses Billing

```mermaid
flowchart TD
    A[Pelanggan datang] --> B{Ada komputer<br/>berstatus Tersedia?}
    B -- Tidak --> X[Pelanggan menunggu]
    B -- Ya --> C[Operator: Billing → Mulai Sesi]
    C --> D{Member?}
    D -- Ya --> E[Pilih nama pelanggan]
    D -- Tidak --> F[Pilih Umum]
    E --> G[Pilih komputer dan paket<br/>yang sesuai tipe komputer]
    F --> G
    G --> H[Simpan: transaksi status Aktif,<br/>harga paket disalin ke transaksi]
    H --> I[Timer berjalan di halaman Billing]
    I --> J[Operator klik Stop]
    J --> K[Halaman konfirmasi:<br/>durasi, rincian biaya, diskon]
    K --> L[Pilih metode bayar:<br/>Tunai / QRIS / Transfer]
    L --> M[Selesaikan: transaksi status Selesai]
    M --> N[Tampil struk, bisa dicetak]
    N --> O[Masuk Riwayat Transaksi dan Laporan]
```

## 8. Siklus Status Komputer

Status yang tampil di layar adalah **turunan** (K-08): kolom `kondisi` + ada/tidaknya transaksi Aktif.

```mermaid
stateDiagram-v2
    [*] --> Tersedia : tambah komputer
    Tersedia --> Dipakai : mulai sesi (Billing)
    Dipakai --> Tersedia : stop sesi (Billing)
    Tersedia --> Perbaikan : edit kondisi (Operator)
    Perbaikan --> Tersedia : edit kondisi (Operator)
    Tersedia --> [*] : hapus (jika tanpa riwayat)
    Perbaikan --> [*] : hapus (jika tanpa riwayat)
```

Perpindahan *Tersedia ↔ Dipakai* **hanya** terjadi lewat modul Billing. Form edit komputer hanya mengubah kondisi Baik/Perbaikan, dan tidak bisa mengubah komputer yang sedang Dipakai menjadi Perbaikan.

## 9. Kebutuhan Fungsional (ringkas)

Rincian lengkap, kriteria penerimaan, dan aturan validasi ada di [03-functional-requirements.md](03-functional-requirements.md).

| Kode modul | Modul | Halaman | Ringkasan |
|------------|-------|---------|-----------|
| UMM | Umum | semua | Navigasi, notifikasi, konfirmasi hapus, tabel, search, validasi, koneksi |
| DSB | Dashboard | `index.php` | Ringkasan status komputer, sesi aktif, pendapatan hari ini, transaksi terakhir |
| KOM | Komputer | `komputer/` | CRUD + search data komputer |
| PLG | Pelanggan | `pelanggan/` | CRUD + search + detail riwayat main |
| PKT | Paket | `paket/` | CRUD + search paket tarif |
| BIL | Billing | `billing/` | Mulai sesi, timer, stop sesi dan hitung biaya |
| TRX | Transaksi | `transaksi/` | Riwayat, search + filter tanggal, edit, hapus, struk |
| LAP | Laporan | `laporan/` | Rekap pendapatan per periode, per hari, per paket, per komputer, per metode bayar |
| SET | Pengaturan | `pengaturan/` | Profil warnet dan aturan billing |

## 10. Aturan Bisnis

Aturan ini **mengikat semua modul**. Jika kode bertentangan dengan aturan di bawah, kodenya yang salah.

### 10.1 Status dan ketersediaan

| ID | Aturan |
|----|--------|
| BR-01 | Satu komputer hanya boleh punya **satu** transaksi berstatus Aktif. |
| BR-02 | Satu pelanggan member hanya boleh punya **satu** transaksi berstatus Aktif. Pelanggan Umum tidak dibatasi. |
| BR-03 | Status komputer = `Perbaikan` jika kondisi Perbaikan; `Dipakai` jika ada transaksi Aktif; selain itu `Tersedia` (K-08). |
| BR-04 | Komputer berkondisi Perbaikan atau berstatus Dipakai tidak bisa dipilih untuk sesi baru. Komputer yang sedang Dipakai tidak boleh diubah ke Perbaikan dan tidak boleh dihapus. |
| BR-05 | Paket hanya bisa dipakai di komputer dengan tipe yang sama (paket Reguler untuk komputer Reguler, paket VIP untuk komputer VIP). |
| BR-06 | Paket `aktif = 0` tidak muncul di form Mulai Sesi, tetapi namanya tetap tampil di transaksi lama. |
| BR-07 | Transaksi Aktif tidak tampil di Riwayat Transaksi maupun Laporan, dan tidak bisa diedit/dihapus dari modul Transaksi; hanya bisa dihentikan lewat Billing. |

### 10.2 Penghapusan dan perubahan data

| ID | Aturan |
|----|--------|
| BR-08 | Komputer dan paket yang **sudah pernah** dipakai di transaksi tidak bisa dihapus. Operator diarahkan untuk mengubah kondisi komputer ke Perbaikan atau menonaktifkan paket. |
| BR-09 | Pelanggan boleh dihapus selama tidak sedang punya sesi Aktif. Riwayat transaksinya tetap ada dan tampil sebagai **Umum**, sehingga laporan pendapatan tidak berubah. |
| BR-10 | Jenis dan tipe komputer sebuah paket yang sudah pernah dipakai tidak bisa diubah. Nama, harga, durasi, tarif lebih, status aktif, dan keterangan tetap bisa diubah. |

### 10.3 Perhitungan biaya

Parameter dari tabel `pengaturan` (nilai awal):

| Parameter | Nilai awal | Arti |
|-----------|-----------|------|
| `pembulatan_menit` | 15 | Durasi ditagih per kelipatan menit ini, dibulatkan ke atas. 1 = tanpa pembulatan |
| `minimal_menit` | 30 | Tagihan minimum untuk paket Per Jam |
| `diskon_member` | 10 | Persen diskon jika sesi atas nama pelanggan member |

Nilai dari paket yang **disalin ke transaksi saat mulai** (K-04): `harga_paket`, `durasi_paket_menit`, `tarif_lebih`.

Fungsi bantu: `bulat_atas(x, k)` = pembulatan ke atas `x` ke kelipatan `k`.

| ID | Aturan |
|----|--------|
| BR-11 | Waktu yang dipakai adalah **jam server** (zona `Asia/Jakarta`), bukan jam browser. Timer di browser hanya untuk tampilan; biaya dihitung **di server** saat stop. |
| BR-12 | `durasi_menit` (aktual) = `CEIL(detik_pemakaian / 60)`, minimal 1. `detik_pemakaian` = `TIMESTAMPDIFF(SECOND, waktu_mulai, NOW())`. |
| BR-13 | **Paket jenis Per Jam:** `menit_tagih = bulat_atas(MAX(durasi_menit, minimal_menit), pembulatan_menit)`; `biaya_tambahan = 0`; `subtotal = bulat_atas(menit_tagih × harga_paket / 60, 100)`. |
| BR-14 | **Paket jenis Paket:** jika `durasi_menit ≤ durasi_paket_menit` maka `menit_tagih = durasi_paket_menit` dan `biaya_tambahan = 0`. Jika lebih: `menit_lebih = bulat_atas(durasi_menit − durasi_paket_menit, pembulatan_menit)`, `menit_tagih = durasi_paket_menit + menit_lebih`, `biaya_tambahan = bulat_atas(menit_lebih × tarif_lebih / 60, 100)`. Lalu `subtotal = harga_paket + biaya_tambahan`. |
| BR-15 | Jika sesi atas nama pelanggan member: `diskon = FLOOR(subtotal × diskon_member / 100)`. Jika Umum: `diskon = 0`. `total = subtotal − diskon`. |
| BR-16 | `durasi_menit`, `menit_tagih`, `biaya_tambahan`, `subtotal`, `diskon`, dan `total` **disimpan** saat sesi dihentikan. Perubahan harga paket atau pengaturan setelahnya tidak mengubah transaksi lama. |
| BR-17 | Perubahan harga paket berlaku untuk sesi yang **dimulai** setelahnya. Perubahan aturan pembulatan, minimum, dan diskon berlaku untuk sesi yang **dihentikan** setelahnya. |
| BR-18 | Perhitungan biaya hanya dilakukan oleh `hitung_biaya()` dan diskon oleh `hitung_diskon()`, keduanya di `fungsi.php`. Modul lain dilarang menghitung sendiri. |
| BR-19 | Pendapatan dihitung berdasarkan tanggal `waktu_selesai`. |

### 10.4 Contoh perhitungan (wajib dipakai sebagai test case)

Pengaturan: pembulatan 15 menit, minimal 30 menit, diskon member 10%.

| No | Paket | Harga | Durasi paket | Tarif lebih | Main | Pelanggan | Menit tagih | Biaya tambahan | Subtotal | Diskon | Total |
|----|-------|-------|-------------|-------------|------|-----------|-------------|----------------|----------|--------|-------|
| 1 | Reguler Per Jam | 6.000 | 60 | — | 46 mnt 10 dtk → 47 | Umum | 60 | 0 | 6.000 | 0 | **6.000** |
| 2 | Reguler Per Jam | 6.000 | 60 | — | 10 | Member | 30 | 0 | 3.000 | 300 | **2.700** |
| 3 | VIP Per Jam | 8.000 | 60 | — | 95 | Umum | 105 | 0 | 14.000 | 0 | **14.000** |
| 4 | Paket Reguler 3 Jam | 15.000 | 180 | 6.000 | 170 | Member | 180 | 0 | 15.000 | 1.500 | **13.500** |
| 5 | Paket Reguler 3 Jam | 15.000 | 180 | 6.000 | 192 | Umum | 195 | 1.500 | 16.500 | 0 | **16.500** |

Penjelasan baris 5: lebih 12 menit → dibulatkan ke 15 menit → `15 × 6.000 / 60 = 1.500` → subtotal `15.000 + 1.500 = 16.500`.

## 11. Kebutuhan Non-Fungsional

| ID | Kategori | Kebutuhan |
|----|----------|-----------|
| NFR-01 | Keamanan query | Semua query yang memakai input pengguna wajib memakai **prepared statement** (`mysqli_prepare`). Dilarang menyambung string input ke SQL. |
| NFR-02 | Keamanan output | Semua data yang ditampilkan ke HTML wajib melewati `htmlspecialchars()` (fungsi `e()`). |
| NFR-03 | Keamanan aksi | Aksi yang mengubah data (simpan, ubah, hapus, stop) hanya menerima `POST`. Halaman tampilan memakai `GET`. |
| NFR-04 | Portabilitas | Jalan di XAMPP bawaan (Apache, MariaDB/MySQL, user `root` tanpa password) dari folder `htdocs/warnet` tanpa mengubah kode, dan juga di Laragon. Semua `include`/`require` dan link memakai path **relatif**. Dilarang menulis `http://localhost/...` atau `http://warnet.test/...` di kode. |
| NFR-05 | Versi | Kompatibel PHP 8.0+ dan MariaDB 10.4+ / MySQL 8.0+. |
| NFR-06 | Zona waktu | `koneksi.php` mengatur `date_default_timezone_set('Asia/Jakarta')` dan `SET time_zone = '+07:00'` pada koneksi. |
| NFR-07 | Karakter | Database, tabel, dan koneksi memakai `utf8mb4`. |
| NFR-08 | Tanpa dependensi luar | Tidak memakai framework PHP, Composer, CDN, atau library eksternal saat aplikasi berjalan, sehingga aplikasi bisa jalan offline saat demo. Pengecualian yang disepakati tim: **Tailwind CSS** dipasang lewat npm hanya untuk *build*; hasil build `src/output.css` ikut di-commit, sehingga aplikasi tetap jalan tanpa Node.js dan tanpa internet. |
| NFR-09 | JavaScript minimal | Frontend HTML + CSS. JavaScript hanya untuk timer (`assets/timer.js`), konfirmasi hapus (`confirm()`), dan tombol cetak (`window.print()`). |
| NFR-10 | Error database | Pesan error mentah MySQL tidak boleh tampil ke pengguna. Tangkap error, lalu tampilkan notifikasi umum *"Terjadi kesalahan pada database. Silakan coba lagi."* |
| NFR-11 | Kegunaan | Setiap aksi CRUD memberi notifikasi berhasil/gagal. Form yang gagal validasi menampilkan kembali isian pengguna beserta pesan kesalahannya. |
| NFR-12 | Tampilan | Nyaman di layar desktop ≥ 1280 px; tabel lebar boleh di-scroll horizontal. Halaman struk dan laporan rapi saat dicetak (`@media print`). |
| NFR-13 | Kinerja | Setiap halaman memuat kurang dari 1 detik dengan sample data di localhost. |
| NFR-14 | Penamaan | Nama tabel, kolom, variabel, dan file memakai Bahasa Indonesia, `snake_case`. |
| NFR-15 | Bahasa dan format | Seluruh teks antarmuka dalam bahasa Indonesia. Uang `Rp 15.000`, tanggal-waktu `17/12/2026 14:30`, durasi `2 jam 05 menit`. |

## 12. Kebutuhan Data

Entitas yang dibutuhkan beserta perannya. Rincian kolom ada di [02-perancangan-database.md](02-perancangan-database.md).

| Entitas | Menyimpan | Dipakai oleh |
|---------|-----------|--------------|
| `komputer` | Unit komputer, tipe, dan kondisinya | KOM, BIL, DSB, LAP |
| `pelanggan` | Data pelanggan member | PLG, BIL, TRX |
| `paket` | Jenis tarif, tipe komputer, durasi, harga, tarif lebih | PKT, BIL, LAP |
| `transaksi` | Setiap sesi, dari mulai hingga dibayar, termasuk snapshot harga | BIL, TRX, LAP, DSB, PLG (detail) |
| `pengaturan` | Profil warnet dan parameter billing (satu baris) | SET, BIL, TRX (struk), UMM (sidebar) |
