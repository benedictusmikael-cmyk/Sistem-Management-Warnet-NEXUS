> **ARSIP — bukan acuan.** Isi dokumen ini sudah digabung ke `docs/01`–`03`. Lihat `docs/README.md` bagian 6 untuk daftar perubahannya.

# Analisis Kebutuhan, Perancangan Database & Functional Requirements

**Sistem Billing Warnet**: Proyek Akhir Semester, Mata Kuliah Teknologi Database

Dokumen ini adalah acuan bersama seluruh anggota. Setiap fitur dibuat sesuai ID kebutuhan (`FR-...`) dan aturan validasi di sini. Jika kode dan dokumen ini berbeda, salah satunya harus diperbaiki saat itu juga.

---

## Daftar Isi

1. [Gambaran Sistem](#1-gambaran-sistem)
2. [Analisis Kebutuhan](#2-analisis-kebutuhan)
3. [Perancangan Database](#3-perancangan-database)
4. [Functional Requirements](#4-functional-requirements)
5. [Aturan Validasi Input](#5-aturan-validasi-input)
6. [Pesan Notifikasi Standar](#6-pesan-notifikasi-standar)
7. [Matriks Keterlacakan](#7-matriks-keterlacakan)

---

## 1. Gambaran Sistem

### 1.1 Latar Belakang Masalah

Banyak warnet skala kecil masih mencatat pemakaian komputer secara manual (buku atau ingatan operator). Akibatnya:

- Waktu mulai dan selesai pemakaian sering salah catat, sehingga biaya yang ditagih tidak tepat.
- Operator sulit melihat komputer mana yang kosong, dipakai, atau rusak.
- Rekap pendapatan harian dan bulanan harus dihitung ulang dari catatan kertas.
- Riwayat kunjungan pelanggan tidak terdokumentasi.

### 1.2 Tujuan Sistem

Membangun aplikasi web yang membantu operator warnet untuk:

1. Mengelola data komputer, pelanggan, dan paket tarif.
2. Mencatat sesi pemakaian komputer (mulai–selesai) dengan timer otomatis.
3. Menghitung biaya secara otomatis dan konsisten saat sesi selesai.
4. Menyimpan riwayat transaksi, mencetak struk, dan menampilkan laporan pendapatan.

### 1.3 Ruang Lingkup

| Termasuk | Tidak termasuk |
|---|---|
| CRUD komputer, pelanggan, paket tarif | Login & manajemen user (lihat 1.4) |
| Billing: mulai sesi, timer, stop sesi, hitung biaya | Mengunci/membuka komputer klien secara otomatis |
| Riwayat transaksi, edit, hapus, cetak struk | Penjualan makanan/minuman |
| Laporan pendapatan per periode | Pembayaran non-tunai / integrasi payment gateway |
| Pengaturan profil warnet & aturan tarif | Saldo/deposit member, diskon member |

### 1.4 Batasan & Keputusan Desain

| # | Keputusan | Alasan |
|---|---|---|
| K-01 | Tidak ada login; aplikasi dipakai oleh satu operator di satu komputer kasir. | Tidak diwajibkan spesifikasi tugas; fokus ke CRUD & database. |
| K-02 | Pelanggan **opsional** saat mulai sesi (bisa "Umum"). | Warnet sering melayani pelanggan tanpa data. |
| K-03 | Dua jenis billing: **Reguler** (bayar per waktu pakai) dan **Paket** (durasi & harga tetap). | Pola tarif yang umum di warnet. |
| K-04 | Tarif & harga paket **disalin (snapshot)** ke transaksi saat sesi dimulai. | Perubahan harga di kemudian hari tidak boleh mengubah transaksi lama. |
| K-05 | Sesi tidak berhenti otomatis saat paket habis; operator yang menekan Stop. Kelebihan waktu ditagih dengan tarif reguler. | Sesuai praktik di lapangan; tidak perlu proses latar belakang. |
| K-06 | Satu tabel `transaksi` untuk sesi aktif **dan** riwayat, dibedakan kolom `status`. | Satu sumber data, tanpa pemindahan baris antartabel. |
| K-07 | Waktu selalu diambil dari **server MySQL** (`NOW()`), bukan dari browser. | Mencegah selisih jam antara komputer klien dan server. |

### 1.5 Aktor

| Aktor | Peran |
|---|---|
| **Operator** | Satu-satunya pengguna aplikasi. Mengelola semua data, menjalankan billing, mencetak struk, melihat laporan, dan mengubah pengaturan. |
| Pelanggan | Bukan pengguna aplikasi. Datanya dicatat oleh operator. |

---

## 2. Analisis Kebutuhan

### 2.1 Kebutuhan Fungsional (Ringkas)

| Modul | Folder | Fungsi utama |
|---|---|---|
| 1. Dashboard | `/index.php` | Ringkasan status komputer, sesi aktif, pendapatan hari ini |
| 2. Komputer | `/komputer` | CRUD + search data komputer |
| 3. Pelanggan | `/pelanggan` | CRUD + search + riwayat main per pelanggan |
| 4. Paket Tarif | `/paket` | CRUD + search paket |
| 5. Billing | `/billing` | Mulai sesi, daftar sesi aktif + timer, stop & hitung biaya |
| 6. Transaksi | `/transaksi` | Riwayat + search + filter tanggal, edit, hapus, cetak struk |
| 7. Laporan | `/laporan` | Rekap pendapatan per periode, per hari, per komputer, per paket |
| 8. Pengaturan | `/pengaturan` | Profil warnet & aturan billing |

Rincian setiap kebutuhan ada di [Bagian 4](#4-functional-requirements).

### 2.2 Kebutuhan Non-Fungsional

| ID | Kebutuhan |
|---|---|
| NFR-01 | **Keamanan query:** semua query yang memakai input pengguna wajib memakai *prepared statement* (`mysqli_prepare`). Dilarang menyambung string input ke SQL. |
| NFR-02 | **Keamanan output:** semua data yang ditampilkan ke HTML wajib melewati `htmlspecialchars()`. |
| NFR-03 | **Portabilitas:** aplikasi jalan di XAMPP bawaan (Apache, MariaDB/MySQL, user `root` tanpa password) dari folder `htdocs/warnet` tanpa mengubah kode. Semua `include` dan link memakai path relatif. |
| NFR-04 | **Versi:** kompatibel PHP 8.0+ dan MariaDB 10.4+ / MySQL 8.0+. |
| NFR-05 | **Zona waktu:** `Asia/Jakarta`. `koneksi.php` mengatur `date_default_timezone_set('Asia/Jakarta')` dan `SET time_zone = '+07:00'` pada koneksi. |
| NFR-06 | **Karakter:** database, tabel, dan koneksi memakai `utf8mb4`. |
| NFR-07 | **Tanpa dependensi luar:** tidak memakai framework, CDN, atau library eksternal, sehingga aplikasi bisa jalan offline saat demo. |
| NFR-08 | **JavaScript minimal:** hanya untuk timer (`assets/timer.js`), konfirmasi hapus (`confirm()`), dan tombol cetak (`window.print()`). |
| NFR-09 | **Error database:** pesan error mentah MySQL tidak boleh tampil ke pengguna. Tangkap error, lalu tampilkan notifikasi umum (lihat Bagian 6). |
| NFR-10 | **Tampilan:** nyaman di layar desktop ≥ 1280 px; halaman struk dan laporan rapi saat dicetak (`@media print`). |
| NFR-11 | **Konsistensi penamaan:** nama tabel, kolom, variabel, dan file memakai Bahasa Indonesia, `snake_case`. |

### 2.3 Use Case

```mermaid
flowchart LR
    OP([Operator])
    OP --> UC1[Melihat dashboard]
    OP --> UC2[Mengelola data komputer]
    OP --> UC3[Mengelola data pelanggan]
    OP --> UC4[Mengelola paket tarif]
    OP --> UC5[Memulai sesi billing]
    OP --> UC6[Menghentikan sesi & menghitung biaya]
    OP --> UC7[Mengelola riwayat transaksi]
    OP --> UC8[Mencetak struk]
    OP --> UC9[Melihat laporan pendapatan]
    OP --> UC10[Mengubah pengaturan]
    UC6 -. include .-> UC8
```

### 2.4 Alur Proses Billing

```mermaid
flowchart TD
    A[Pelanggan datang] --> B{Ada komputer<br/>berstatus tersedia?}
    B -- Tidak --> X[Pelanggan menunggu]
    B -- Ya --> C[Operator: Billing → Mulai Sesi]
    C --> D[Pilih komputer, pelanggan opsional,<br/>Reguler atau Paket]
    D --> E[Simpan: transaksi status 'aktif'<br/>komputer → 'dipakai']
    E --> F[Timer berjalan di halaman Billing]
    F --> G[Operator klik Stop]
    G --> H[Halaman konfirmasi:<br/>durasi & rincian biaya]
    H --> I[Selesaikan: transaksi → 'selesai'<br/>komputer → 'tersedia']
    I --> J[Tampil struk, bisa dicetak]
```

### 2.5 Siklus Status Komputer

```mermaid
stateDiagram-v2
    [*] --> tersedia : tambah komputer
    tersedia --> dipakai : mulai sesi (Billing)
    dipakai --> tersedia : stop sesi (Billing)
    tersedia --> perbaikan : edit (Operator)
    perbaikan --> tersedia : edit (Operator)
    tersedia --> [*] : hapus (jika tanpa riwayat)
    perbaikan --> [*] : hapus (jika tanpa riwayat)
```

Perpindahan `tersedia ↔ dipakai` **hanya** boleh dilakukan modul Billing. Form edit komputer tidak boleh mengubah status ke/dari `dipakai`.

---

## 3. Perancangan Database

Nama database: **`db_warnet`**. Engine **InnoDB** (wajib, agar foreign key & transaction berlaku). Charset **utf8mb4**.

### 3.1 Daftar Entitas

| Tabel | Jenis | Deskripsi |
|---|---|---|
| `komputer` | Master | Unit PC yang disewakan |
| `pelanggan` | Master | Data pelanggan terdaftar |
| `paket` | Master | Paket tarif berdurasi tetap |
| `transaksi` | Transaksi | Satu baris = satu sesi pemakaian (aktif atau selesai) |
| `pengaturan` | Konfigurasi | Profil warnet & aturan tarif. Selalu tepat **1 baris**. |

### 3.2 Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    KOMPUTER  ||--o{ TRANSAKSI : "dipakai dalam"
    PELANGGAN |o--o{ TRANSAKSI : "melakukan"
    PAKET     |o--o{ TRANSAKSI : "dipilih pada"

    KOMPUTER {
        int       id_komputer PK
        varchar   kode_komputer UK
        varchar   spesifikasi
        enum      status
        varchar   keterangan
        timestamp dibuat_pada
    }
    PELANGGAN {
        int       id_pelanggan PK
        varchar   nama
        varchar   no_hp UK
        varchar   email
        varchar   alamat
        timestamp dibuat_pada
    }
    PAKET {
        int       id_paket PK
        varchar   nama_paket UK
        smallint  durasi_menit
        int       harga
        tinyint   aktif
        varchar   keterangan
        timestamp dibuat_pada
    }
    TRANSAKSI {
        int       id_transaksi PK
        int       id_komputer FK
        int       id_pelanggan FK "NULL = Umum"
        int       id_paket FK "NULL = Reguler"
        datetime  waktu_mulai
        datetime  waktu_selesai
        int       durasi_menit
        int       tarif_per_jam "snapshot"
        int       harga_paket "snapshot"
        smallint  durasi_paket_menit "snapshot"
        int       biaya_tambahan
        int       biaya_total
        enum      status
        varchar   catatan
        timestamp dibuat_pada
    }
    PENGATURAN {
        tinyint   id_pengaturan PK
        varchar   nama_warnet
        varchar   alamat
        varchar   no_telepon
        int       tarif_per_jam
        smallint  durasi_minimum_menit
        tinyint   kelipatan_menit
        varchar   pesan_struk
        timestamp diperbarui_pada
    }
```

> Untuk laporan (BAB 2.4): tempel blok `mermaid` di atas ke mermaid.live lalu ekspor sebagai PNG, atau gambar ulang di draw.io dengan notasi Crow's Foot.

**Kardinalitas:**

| Relasi | Kardinalitas | Penjelasan |
|---|---|---|
| komputer → transaksi | 1 : N (wajib) | Satu komputer punya banyak transaksi; setiap transaksi pasti memakai satu komputer. |
| pelanggan → transaksi | 0..1 : N | Satu pelanggan punya banyak transaksi; transaksi boleh tanpa pelanggan (Umum). |
| paket → transaksi | 0..1 : N | Satu paket dipakai banyak transaksi; transaksi tanpa paket = Reguler. |
| pengaturan | — | Tabel konfigurasi tunggal, tidak berelasi. Nilainya disalin ke transaksi saat sesi dimulai. |

### 3.3 Struktur Tabel

Semua nominal uang memakai **`INT UNSIGNED` dalam Rupiah** (tanpa desimal). `FLOAT`/`DOUBLE` dilarang untuk uang karena bisa menghasilkan pembulatan yang tidak tepat.

#### `komputer`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| id_komputer | INT UNSIGNED | Tidak | AUTO_INCREMENT | PK | |
| kode_komputer | VARCHAR(10) | Tidak | | UNIQUE | Format `PC-01` |
| spesifikasi | VARCHAR(150) | Tidak | | | Contoh: `Core i5-12400F, RTX 3060, 16GB` |
| status | ENUM('tersedia','dipakai','perbaikan') | Tidak | 'tersedia' | | Lihat 2.5 |
| keterangan | VARCHAR(255) | Ya | NULL | | |
| dibuat_pada | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | | |

#### `pelanggan`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| id_pelanggan | INT UNSIGNED | Tidak | AUTO_INCREMENT | PK | |
| nama | VARCHAR(100) | Tidak | | | |
| no_hp | VARCHAR(15) | Tidak | | UNIQUE | Format `08xxxxxxxxxx` |
| email | VARCHAR(100) | Ya | NULL | | |
| alamat | VARCHAR(255) | Ya | NULL | | |
| dibuat_pada | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | | Tanggal daftar |

#### `paket`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| id_paket | INT UNSIGNED | Tidak | AUTO_INCREMENT | PK | |
| nama_paket | VARCHAR(50) | Tidak | | UNIQUE | Contoh: `Paket 3 Jam` |
| durasi_menit | SMALLINT UNSIGNED | Tidak | | CHECK (durasi_menit > 0) | |
| harga | INT UNSIGNED | Tidak | | CHECK (harga > 0) | Harga total paket |
| aktif | TINYINT(1) | Tidak | 1 | | 1 = tampil di form Mulai Sesi |
| keterangan | VARCHAR(255) | Ya | NULL | | |
| dibuat_pada | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | | |

#### `transaksi`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| id_transaksi | INT UNSIGNED | Tidak | AUTO_INCREMENT | PK | Ditampilkan sebagai `TRX-000001` |
| id_komputer | INT UNSIGNED | Tidak | | FK → komputer, ON DELETE RESTRICT | |
| id_pelanggan | INT UNSIGNED | Ya | NULL | FK → pelanggan, ON DELETE SET NULL | NULL = pelanggan Umum |
| id_paket | INT UNSIGNED | Ya | NULL | FK → paket, ON DELETE RESTRICT | NULL = Reguler |
| waktu_mulai | DATETIME | Tidak | | | Diisi `NOW()` saat mulai |
| waktu_selesai | DATETIME | Ya | NULL | | Diisi `NOW()` saat stop |
| durasi_menit | INT UNSIGNED | Ya | NULL | | Durasi aktual (dibulatkan ke atas per menit) |
| tarif_per_jam | INT UNSIGNED | Tidak | | | Snapshot `pengaturan.tarif_per_jam` saat mulai |
| harga_paket | INT UNSIGNED | Ya | NULL | | Snapshot `paket.harga` saat mulai |
| durasi_paket_menit | SMALLINT UNSIGNED | Ya | NULL | | Snapshot `paket.durasi_menit` saat mulai |
| biaya_tambahan | INT UNSIGNED | Tidak | 0 | | Biaya kelebihan waktu paket |
| biaya_total | INT UNSIGNED | Ya | NULL | | Diisi saat stop |
| status | ENUM('aktif','selesai') | Tidak | 'aktif' | | |
| catatan | VARCHAR(255) | Ya | NULL | | |
| dibuat_pada | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | | |

Index tambahan: `INDEX (status)`, `INDEX (waktu_selesai)` untuk mempercepat billing, riwayat, dan laporan. Kolom FK otomatis ter-index oleh InnoDB.

#### `pengaturan`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| id_pengaturan | TINYINT UNSIGNED | Tidak | 1 | PK, CHECK (id_pengaturan = 1) | Menjamin hanya 1 baris |
| nama_warnet | VARCHAR(100) | Tidak | | | Tampil di sidebar & struk |
| alamat | VARCHAR(255) | Tidak | | | Tampil di struk |
| no_telepon | VARCHAR(15) | Tidak | | | Tampil di struk |
| tarif_per_jam | INT UNSIGNED | Tidak | | CHECK (tarif_per_jam > 0) | Tarif Reguler & kelebihan waktu paket |
| durasi_minimum_menit | SMALLINT UNSIGNED | Tidak | 0 | | Minimal menit yang ditagih (Reguler) |
| kelipatan_menit | TINYINT UNSIGNED | Tidak | 1 | | Pembulatan ke atas. 1 = tanpa pembulatan |
| pesan_struk | VARCHAR(255) | Ya | NULL | | Contoh: "Terima kasih, selamat bermain lagi!" |
| diperbarui_pada | TIMESTAMP | Tidak | CURRENT_TIMESTAMP ON UPDATE | | |

### 3.4 Relasi & Aturan Integritas

| FK | ON DELETE | Alasan |
|---|---|---|
| `transaksi.id_komputer` | **RESTRICT** | Komputer yang punya riwayat tidak boleh hilang dari catatan keuangan. Jika rusak permanen, ubah status ke `perbaikan`. |
| `transaksi.id_pelanggan` | **SET NULL** | Data pribadi pelanggan boleh dihapus; transaksinya tetap tercatat sebagai "Umum" agar laporan pendapatan tidak berubah. |
| `transaksi.id_paket` | **RESTRICT** | Jika paket terhapus, transaksi akan terbaca sebagai Reguler (salah). Paket lama cukup dinonaktifkan. |

Semua `ON UPDATE` memakai **CASCADE** (PK tidak pernah diubah aplikasi, tetapi ini aman sebagai default).

**Normalisasi:** semua tabel memenuhi 3NF. Kolom snapshot (`tarif_per_jam`, `harga_paket`, `durasi_paket_menit`) di `transaksi` **bukan** redundansi. Kolom itu menyimpan harga yang berlaku *pada saat transaksi terjadi*, yang secara makna berbeda dari harga saat ini di tabel master.

### 3.5 Aturan Bisnis & Perhitungan Biaya

**Aturan bisnis:**

| ID | Aturan |
|---|---|
| BR-01 | Satu komputer maksimal punya **satu** transaksi `aktif`. |
| BR-02 | Satu pelanggan maksimal punya **satu** transaksi `aktif`. Pelanggan Umum tidak dibatasi. |
| BR-03 | Komputer berstatus `perbaikan` atau `dipakai` tidak bisa dipilih untuk sesi baru. |
| BR-04 | Paket `aktif = 0` tidak muncul di form Mulai Sesi, tetapi namanya tetap tampil di transaksi lama. |
| BR-05 | Status komputer `tersedia ↔ dipakai` hanya diubah oleh modul Billing. |
| BR-06 | Transaksi `aktif` tidak tampil di Riwayat Transaksi maupun Laporan, dan tidak bisa diedit/dihapus dari modul Transaksi. |
| BR-07 | Biaya dihitung **di server** saat stop. Timer di browser hanya untuk tampilan. |
| BR-08 | Pendapatan dihitung berdasarkan tanggal `waktu_selesai`. |
| BR-09 | Perubahan tarif di Pengaturan berlaku untuk sesi yang **dimulai** setelahnya. Aturan minimum & kelipatan berlaku saat sesi **di-stop**. |

**Rumus** (fungsi `bulat_atas(x, k)` = pembulatan ke atas `x` ke kelipatan `k`):

```
menit_aktual = CEIL(detik_pemakaian / 60), minimal 1

REGULER (id_paket NULL):
    menit_tagih    = bulat_atas( MAX(menit_aktual, durasi_minimum_menit), kelipatan_menit )
    biaya_tambahan = 0
    biaya_total    = bulat_atas( menit_tagih × tarif_per_jam / 60, 100 )

PAKET:
    jika menit_aktual ≤ durasi_paket_menit:
        biaya_tambahan = 0
    selain itu:
        menit_lebih    = bulat_atas( menit_aktual − durasi_paket_menit, kelipatan_menit )
        biaya_tambahan = bulat_atas( menit_lebih × tarif_per_jam / 60, 100 )
    biaya_total = harga_paket + biaya_tambahan
```

`durasi_menit` yang disimpan = `menit_aktual`. `detik_pemakaian` dihitung MySQL: `TIMESTAMPDIFF(SECOND, waktu_mulai, NOW())`.

**Contoh** (tarif Rp 6.000/jam, minimum 30 menit, kelipatan 15 menit):

| # | Jenis | Pemakaian | Perhitungan | Total |
|---|---|---|---|---|
| 1 | Reguler | 46 mnt 10 dtk → 47 mnt | max(47, 30) = 47 → 60 mnt × 100 | **Rp 6.000** |
| 2 | Reguler | 10 mnt | max(10, 30) = 30 → 30 mnt × 100 | **Rp 3.000** |
| 3 | Paket 3 Jam (180 mnt, Rp 15.000) | 170 mnt | tidak lebih | **Rp 15.000** |
| 4 | Paket 3 Jam (180 mnt, Rp 15.000) | 192 mnt | lebih 12 → 15 mnt × 100 = 1.500 | **Rp 16.500** |

### 3.6 Sample Data Minimum (`database.sql`)

| Tabel | Isi |
|---|---|
| pengaturan | 1 baris: tarif Rp 6.000/jam, minimum 30 menit, kelipatan 15 menit |
| komputer | 10 unit: 7 `tersedia`, 2 `dipakai`, 1 `perbaikan` |
| pelanggan | 8 orang |
| paket | 4 paket (2 Jam Rp 11.000, 3 Jam Rp 15.000, 5 Jam Rp 24.000, Malam 8 Jam Rp 35.000 `aktif = 0`) |
| transaksi | ± 20 `selesai` tersebar di 14 hari terakhir (campuran Reguler/Paket, Umum/terdaftar) + 2 `aktif` sesuai 2 komputer `dipakai` |

Ketentuan:

- Waktu sample transaksi ditulis relatif terhadap waktu impor (`NOW() - INTERVAL n DAY`), sehingga dashboard dan laporan selalu punya data kapan pun database diimpor.
- `biaya_total` sample **harus** sesuai rumus 3.5.
- Status komputer sample harus konsisten dengan transaksi aktif (BR-01).
- File diawali `CREATE DATABASE IF NOT EXISTS db_warnet` dan `USE db_warnet`, sehingga bisa langsung diimpor lewat phpMyAdmin.

---

## 4. Functional Requirements

### 4.0 Konvensi Implementasi

Konvensi ini berlaku untuk **semua** modul.

| Aspek | Aturan |
|---|---|
| Form tambah/edit | Satu file menangani dua hal: `GET` = tampilkan form, `POST` = proses. |
| Setelah sukses | Set flash message, lalu `header('Location: index.php')` dan `exit` (pola *Post/Redirect/Get*). |
| Gagal validasi | **Tidak** redirect. Form ditampilkan lagi dengan nilai input lama dan pesan error di bawah tiap field. |
| Flash message | `$_SESSION['flash'] = ['tipe' => 'sukses'|'gagal', 'pesan' => '...']`, ditampilkan lalu dihapus oleh `layout/header.php`. `session_start()` dipanggil di `koneksi.php`. |
| Hapus | Tombol hapus berupa `<form method="post" action="hapus.php" onsubmit="return confirm('...')">` dengan `<input type="hidden" name="id">`. Hapus **tidak** lewat link GET. |
| Parameter URL | ID data: `?id=`. Kata kunci search: `?q=`. Filter tanggal: `?dari=YYYY-MM-DD&sampai=YYYY-MM-DD`. Filter status: `?status=`. |
| ID tidak valid | Jika `id` kosong, bukan angka, atau tidak ditemukan di edit/detail/hapus/stop/struk: flash gagal "Data tidak ditemukan.", lalu redirect ke `index.php` modul tersebut. |
| Proses multi-tabel | Mulai & stop sesi wajib memakai transaksi database (`begin_transaction` / `commit` / `rollback`). |
| Format tampilan | Uang: `Rp 15.000`. Tanggal-waktu: `17/12/2026 14:30`. Durasi: `2 jam 05 menit`. No. transaksi: `TRX-` + id 6 digit. |

### 4.1 Umum (Layout, Navigasi, Notifikasi, Tabel)

| ID | Kebutuhan | Kriteria penerimaan |
|---|---|---|
| FR-UM-01 | Navigasi sidebar | Semua halaman memakai `layout/header.php` & `layout/footer.php`. Sidebar berisi 8 menu sesuai Bagian 2.1 dan nama warnet dari tabel `pengaturan`. Menu modul yang sedang dibuka tampil aktif (warna berbeda). |
| FR-UM-02 | Notifikasi hasil proses | Setiap tambah, edit, hapus, mulai sesi, stop sesi, dan simpan pengaturan menampilkan notifikasi **hijau** (sukses) atau **merah** (gagal) di halaman tujuan. Notifikasi hilang saat halaman di-refresh. |
| FR-UM-03 | Konfirmasi hapus | Setiap tombol hapus memunculkan dialog konfirmasi yang menyebut data yang akan dihapus (mis. "Hapus komputer PC-05?"). Memilih *Batal* tidak mengubah apa pun. |
| FR-UM-04 | Tabel data | Setiap tabel punya kolom **No** (nomor urut tampilan, bukan ID). Jika data kosong tampil "Belum ada data." Jika search tidak menemukan hasil tampil "Data dengan kata kunci "*q*" tidak ditemukan." |
| FR-UM-05 | Search standar | Kotak search memakai `GET ?q=`. Nilai yang diketik tetap terisi setelah mencari. Ada tombol **Reset** yang kembali ke daftar penuh. Pencocokan memakai `LIKE '%q%'` (tidak peka huruf besar/kecil) pada kolom yang ditentukan per modul. |
| FR-UM-06 | Validasi form | Validasi dilakukan di server sesuai Bagian 5. Atribut HTML (`required`, `pattern`, `min`, `max`, `maxlength`) dipasang sama dengan aturan server, tetapi server tetap penentu akhir. |

### 4.2 Dashboard (`/index.php`)

| ID | Kebutuhan | Kriteria penerimaan |
|---|---|---|
| FR-DSB-01 | Kartu ringkasan | Menampilkan: jumlah komputer `tersedia`, `dipakai`, `perbaikan`; jumlah sesi aktif; pendapatan hari ini; jumlah transaksi selesai hari ini (BR-08). Angka sesuai isi database. |
| FR-DSB-02 | Transaksi terakhir | Tabel 5 transaksi `selesai` terbaru: No. transaksi, waktu selesai, komputer, pelanggan, total. |
| FR-DSB-03 | Pintasan | Tombol **Mulai Sesi** menuju `billing/mulai.php`. |

### 4.3 Manajemen Komputer (`/komputer`)

| ID | Kebutuhan | Kriteria penerimaan |
|---|---|---|
| FR-KOM-01 | Daftar komputer | Kolom: No, Kode, Spesifikasi, Status (badge warna: hijau tersedia, biru dipakai, abu perbaikan), Keterangan, Aksi (Edit, Hapus). Urut kode A–Z. |
| FR-KOM-02 | Search & filter | Search pada `kode_komputer` & `spesifikasi`. Dropdown filter status (Semua/Tersedia/Dipakai/Perbaikan). Search dan filter bisa digabung. |
| FR-KOM-03 | Tambah komputer | Field: kode, spesifikasi, status (hanya `tersedia`/`perbaikan`), keterangan. Kode disimpan dalam huruf besar. Kode duplikat ditolak. |
| FR-KOM-04 | Edit komputer | Form terisi data lama. Jika status saat ini `dipakai`, field status dinonaktifkan dan tidak bisa diubah (BR-05). Kode boleh diubah selama tetap unik (abaikan dirinya sendiri saat cek duplikat). |
| FR-KOM-05 | Hapus komputer | Ditolak dengan notifikasi gagal jika status `dipakai` **atau** komputer punya riwayat transaksi (RESTRICT). Pesan menyarankan mengubah status ke Perbaikan. |

### 4.4 Data Pelanggan (`/pelanggan`)

| ID | Kebutuhan | Kriteria penerimaan |
|---|---|---|
| FR-PLG-01 | Daftar pelanggan | Kolom: No, Nama, No. HP, Email, Jumlah Kunjungan (jumlah transaksi selesai, via `LEFT JOIN ... GROUP BY`), Tanggal Daftar, Aksi (Detail, Edit, Hapus). Urut nama A–Z. |
| FR-PLG-02 | Search | Search pada `nama`, `no_hp`, `email`. |
| FR-PLG-03 | Tambah pelanggan | Field: nama, no. HP, email, alamat. No. HP duplikat ditolak. |
| FR-PLG-04 | Edit pelanggan | Form terisi data lama; cek duplikat no. HP mengabaikan dirinya sendiri. |
| FR-PLG-05 | Hapus pelanggan | Ditolak jika pelanggan sedang punya sesi aktif. Jika berhasil, transaksi lamanya tetap ada dan tampil sebagai "Umum" (SET NULL). Teks konfirmasi menyebutkan hal ini. |
| FR-PLG-06 | Detail & riwayat main | Menampilkan data pelanggan, total kunjungan, total jam main, total pembayaran, dan tabel riwayat transaksi selesai (No. transaksi, tanggal, komputer, paket/Reguler, durasi, total) urut terbaru. Ada tombol Edit dan Kembali. |

### 4.5 Paket Tarif (`/paket`)

| ID | Kebutuhan | Kriteria penerimaan |
|---|---|---|
| FR-PKT-01 | Daftar paket | Kolom: No, Nama Paket, Durasi (format jam-menit), Harga, Status (Aktif/Nonaktif), Keterangan, Aksi. Urut durasi terpendek. Di atas tabel tampil info tarif Reguler saat ini dari Pengaturan. |
| FR-PKT-02 | Search | Search pada `nama_paket` & `keterangan`. |
| FR-PKT-03 | Tambah paket | Field: nama, durasi (menit), harga, aktif (checkbox, default tercentang), keterangan. Nama duplikat ditolak. |
| FR-PKT-04 | Edit paket | Form terisi data lama. Perubahan harga/durasi **tidak** mengubah transaksi yang sudah ada (snapshot, K-04). |
| FR-PKT-05 | Hapus paket | Ditolak jika paket pernah dipakai transaksi (RESTRICT). Pesan menyarankan menonaktifkan paket. |

### 4.6 Billing / Sesi Aktif (`/billing`)

| ID | Kebutuhan | Kriteria penerimaan |
|---|---|---|
| FR-BIL-01 | Daftar sesi aktif | Kolom: Komputer, Pelanggan (atau "Umum"), Jenis (nama paket atau "Reguler"), Waktu Mulai, Durasi Berjalan, Sisa Waktu (paket saja), Aksi (Stop). Urut kode komputer. Jika tidak ada sesi aktif tampil pesan beserta tombol Mulai Sesi. |
| FR-BIL-02 | Timer berjalan | Server mengirim detik yang sudah berjalan (`TIMESTAMPDIFF(SECOND, waktu_mulai, NOW())`) lewat atribut `data-detik`; untuk paket juga `data-durasi-paket` (detik). `timer.js` menambah 1 tiap detik dan menampilkan `HH:MM:SS` tanpa reload. Jika paket terlewati, baris berwarna merah dan sisa waktu menjadi "Habis +MM:SS". |
| FR-BIL-03 | Form mulai sesi | Dropdown komputer hanya berisi status `tersedia` (BR-03). Dropdown pelanggan berisi opsi pertama "Umum (tanpa data)" lalu pelanggan yang **tidak** sedang punya sesi aktif (BR-02). Pilihan jenis: "Reguler — Rp X/jam" + paket `aktif = 1` (BR-04). Field catatan opsional. Jika tidak ada komputer tersedia, form diganti pesan "Semua komputer sedang dipakai atau dalam perbaikan." |
| FR-BIL-04 | Simpan mulai sesi | Dalam satu transaksi DB: (1) `UPDATE komputer SET status='dipakai' WHERE id_komputer=? AND status='tersedia'`; jika `affected_rows = 0` → rollback & gagal; (2) `INSERT` transaksi `aktif` dengan `waktu_mulai = NOW()` dan snapshot tarif/paket dari tabel saat itu. Sukses → redirect ke `billing/index.php`. |
| FR-BIL-05 | Konfirmasi stop | `stop.php?id=` (GET) menampilkan ringkasan: komputer, pelanggan, waktu mulai, waktu sekarang, durasi, dan rincian biaya sesuai 3.5, ditambah tombol **Selesaikan** (POST) dan **Batal**. Hanya untuk transaksi `aktif`. |
| FR-BIL-06 | Proses stop | Dalam satu transaksi DB: hitung ulang biaya dengan `NOW()` saat tombol ditekan (bukan nilai di halaman konfirmasi), update transaksi (`waktu_selesai`, `durasi_menit`, `biaya_tambahan`, `biaya_total`, `status='selesai'`), lalu set komputer `tersedia`. Sukses → redirect ke `transaksi/struk.php?id=`. |

### 4.7 Riwayat Transaksi (`/transaksi`)

| ID | Kebutuhan | Kriteria penerimaan |
|---|---|---|
| FR-TRX-01 | Daftar transaksi | Hanya status `selesai` (BR-06). Kolom: No, No. Transaksi, Waktu Selesai, Komputer, Pelanggan, Jenis, Durasi, Total, Aksi (Struk, Edit, Hapus). Urut terbaru. Baris bawah menampilkan **total pendapatan** dari data yang sedang tampil. |
| FR-TRX-02 | Search & filter tanggal | Search pada No. transaksi (mis. `TRX-000012` atau `12`), nama pelanggan, kode komputer. Filter `dari`–`sampai` berdasarkan tanggal `waktu_selesai`. Search dan filter bisa digabung. |
| FR-TRX-03 | Edit transaksi | Field yang bisa diubah: **pelanggan** dan **catatan** saja. Waktu, durasi, dan biaya tampil sebagai teks (read-only) agar data keuangan tetap konsisten. |
| FR-TRX-04 | Hapus transaksi | Hanya transaksi `selesai`. Dialog konfirmasi menyebut No. transaksi & totalnya. |
| FR-TRX-05 | Cetak struk | Halaman struk berisi nama, alamat, dan telepon warnet; No. transaksi; komputer; pelanggan; waktu mulai & selesai; durasi; rincian (Reguler: menit ditagih × tarif; Paket: harga paket + kelebihan waktu); total; dan pesan struk. Tombol **Cetak** (`window.print()`) dan **Kembali** tidak ikut tercetak. Lebar struk ±80 mm. |

### 4.8 Laporan Pendapatan (`/laporan`)

| ID | Kebutuhan | Kriteria penerimaan |
|---|---|---|
| FR-LAP-01 | Filter periode | Input `dari` & `sampai`. Default: tanggal 1 bulan berjalan s.d. hari ini. Jika `dari` > `sampai` tampil pesan gagal dan laporan tidak dihitung. |
| FR-LAP-02 | Ringkasan | Total pendapatan, jumlah transaksi, total jam pemakaian, rata-rata pendapatan per transaksi pada periode tersebut. |
| FR-LAP-03 | Rekap per hari | Tabel: Tanggal, Jumlah Transaksi, Total Durasi, Pendapatan (`GROUP BY DATE(waktu_selesai)`), urut tanggal, plus baris total. |
| FR-LAP-04 | Rekap per komputer & per paket | Dua tabel: pendapatan per komputer, dan pendapatan per jenis (tiap paket + "Reguler"). Masing-masing berisi jumlah transaksi & pendapatan. |
| FR-LAP-05 | Cetak laporan | Tombol Cetak; saat dicetak sidebar & form filter disembunyikan, periode tertulis di judul. |

### 4.9 Pengaturan (`/pengaturan`)

| ID | Kebutuhan | Kriteria penerimaan |
|---|---|---|
| FR-PGT-01 | Edit pengaturan | Satu form berisi nilai saat ini dari baris `id_pengaturan = 1`: nama warnet, alamat, telepon, tarif per jam, durasi minimum, kelipatan pembulatan (dropdown), pesan struk. Simpan memakai `UPDATE`, tidak ada tambah/hapus. |
| FR-PGT-02 | Info dampak | Di bawah field tarif tampil keterangan: "Tarif baru berlaku untuk sesi yang dimulai setelah disimpan." (BR-09) |
| FR-PGT-03 | Contoh perhitungan | Halaman menampilkan contoh biaya 47 menit Reguler berdasarkan nilai yang tersimpan, agar operator bisa mengecek efek aturan pembulatan. |

---

## 5. Aturan Validasi Input

Semua input di-`trim()` sebelum divalidasi. Pesan error ditampilkan di bawah field yang bersangkutan.

### Komputer

| Field | Aturan | Pesan error |
|---|---|---|
| kode_komputer | Wajib; regex `^PC-\d{2,3}$` (setelah diubah ke huruf besar); unik | "Kode wajib diisi." / "Format kode harus PC-01 s.d. PC-999." / "Kode PC-05 sudah dipakai." |
| spesifikasi | Wajib; 3–150 karakter | "Spesifikasi wajib diisi (3–150 karakter)." |
| status | Wajib; `tersedia` atau `perbaikan` | "Status tidak valid." |
| keterangan | Opsional; maks. 255 karakter | "Keterangan maksimal 255 karakter." |

### Pelanggan

| Field | Aturan | Pesan error |
|---|---|---|
| nama | Wajib; 3–100 karakter; hanya huruf, spasi, titik, apostrof (`^[A-Za-z .']+$`) | "Nama wajib diisi (3–100 huruf)." / "Nama hanya boleh berisi huruf, spasi, titik, dan apostrof." |
| no_hp | Wajib; regex `^08\d{8,11}$` (10–13 digit); unik | "No. HP harus diawali 08 dan berisi 10–13 digit." / "No. HP sudah terdaftar atas nama *X*." |
| email | Opsional; `filter_var(..., FILTER_VALIDATE_EMAIL)`; maks. 100 | "Format email tidak valid." |
| alamat | Opsional; maks. 255 | "Alamat maksimal 255 karakter." |

### Paket

| Field | Aturan | Pesan error |
|---|---|---|
| nama_paket | Wajib; 3–50 karakter; unik | "Nama paket wajib diisi (3–50 karakter)." / "Nama paket sudah ada." |
| durasi_menit | Wajib; bilangan bulat 15–1440 | "Durasi harus 15–1440 menit." |
| harga | Wajib; bilangan bulat 1.000–1.000.000 | "Harga harus Rp 1.000 – Rp 1.000.000." |
| aktif | `0` atau `1` (checkbox tidak dicentang = 0) | — |
| keterangan | Opsional; maks. 255 | "Keterangan maksimal 255 karakter." |

### Mulai Sesi

| Field | Aturan | Pesan error |
|---|---|---|
| id_komputer | Wajib; ada di DB & status `tersedia` | "Pilih komputer." / "Komputer tidak tersedia." |
| id_pelanggan | Opsional (kosong = Umum); jika diisi: ada di DB & tanpa sesi aktif | "Pelanggan tidak ditemukan." / "Pelanggan ini masih punya sesi aktif di PC-xx." |
| id_paket | Opsional (kosong = Reguler); jika diisi: ada di DB & `aktif = 1` | "Paket tidak tersedia." |
| catatan | Opsional; maks. 255 | "Catatan maksimal 255 karakter." |

### Edit Transaksi

| Field | Aturan | Pesan error |
|---|---|---|
| id_pelanggan | Opsional (kosong = Umum); jika diisi: ada di DB | "Pelanggan tidak ditemukan." |
| catatan | Opsional; maks. 255 | "Catatan maksimal 255 karakter." |

### Filter Tanggal (Transaksi & Laporan)

| Field | Aturan | Pesan error |
|---|---|---|
| dari, sampai | Opsional di Transaksi, wajib di Laporan; format `YYYY-MM-DD` yang valid (`checkdate`); `dari` ≤ `sampai` | "Tanggal tidak valid." / "Tanggal awal tidak boleh setelah tanggal akhir." |

### Pengaturan

| Field | Aturan | Pesan error |
|---|---|---|
| nama_warnet | Wajib; 3–100 | "Nama warnet wajib diisi (3–100 karakter)." |
| alamat | Wajib; maks. 255 | "Alamat wajib diisi." |
| no_telepon | Wajib; regex `^0\d{8,13}$` | "No. telepon harus diawali 0 dan berisi 9–14 digit." |
| tarif_per_jam | Wajib; bilangan bulat 1.000–100.000 | "Tarif harus Rp 1.000 – Rp 100.000 per jam." |
| durasi_minimum_menit | Wajib; bilangan bulat 0–120 | "Durasi minimum harus 0–120 menit." |
| kelipatan_menit | Wajib; salah satu dari 1, 5, 10, 15, 30, 60 | "Pilihan kelipatan tidak valid." |
| pesan_struk | Opsional; maks. 255 | "Pesan struk maksimal 255 karakter." |

---

## 6. Pesan Notifikasi Standar

Pola kalimat: **[Objek] [identitas] berhasil [aksi].** / **Gagal [aksi]: [alasan].**

| Kejadian | Tipe | Pesan |
|---|---|---|
| Tambah | sukses | "Komputer PC-05 berhasil ditambahkan." / "Pelanggan Budi Santoso berhasil ditambahkan." / "Paket 3 Jam berhasil ditambahkan." |
| Edit | sukses | "Data komputer PC-05 berhasil diperbarui." (pola sama untuk modul lain) |
| Hapus | sukses | "Komputer PC-05 berhasil dihapus." / "Transaksi TRX-000012 berhasil dihapus." |
| Hapus ditolak (riwayat) | gagal | "Gagal menghapus: PC-05 memiliki riwayat transaksi. Ubah statusnya menjadi Perbaikan." / "Gagal menghapus: Paket 3 Jam sudah pernah dipakai. Nonaktifkan paket ini." |
| Hapus ditolak (sesi aktif) | gagal | "Gagal menghapus: PC-05 sedang dipakai." / "Gagal menghapus: Budi Santoso sedang bermain di PC-03." |
| Mulai sesi | sukses | "Sesi di PC-03 dimulai (Paket 3 Jam)." |
| Mulai sesi gagal | gagal | "Gagal memulai sesi: PC-03 sudah tidak tersedia." |
| Stop sesi | sukses | "Sesi di PC-03 selesai. Total Rp 16.500." |
| Simpan pengaturan | sukses | "Pengaturan berhasil disimpan." |
| ID tidak ditemukan | gagal | "Data tidak ditemukan." |
| Error database | gagal | "Terjadi kesalahan pada database. Silakan coba lagi." |

---

## 7. Matriks Keterlacakan

### 7.1 Spesifikasi Tugas → Kebutuhan

| Spesifikasi tugas (Bagian C) | Dipenuhi oleh |
|---|---|
| Create | FR-KOM-03, FR-PLG-03, FR-PKT-03, FR-BIL-03/04 |
| Read (tabel) | FR-KOM-01, FR-PLG-01, FR-PLG-06, FR-PKT-01, FR-BIL-01, FR-TRX-01, FR-LAP-03/04, FR-UM-04 |
| Update | FR-KOM-04, FR-PLG-04, FR-PKT-04, FR-TRX-03, FR-PGT-01 |
| Delete + konfirmasi | FR-KOM-05, FR-PLG-05, FR-PKT-05, FR-TRX-04, FR-UM-03 |
| Search | FR-UM-05, FR-KOM-02, FR-PLG-02, FR-PKT-02, FR-TRX-02 |
| Validasi | FR-UM-06, Bagian 5 |
| Notifikasi | FR-UM-02, Bagian 6 |
| Navigasi | FR-UM-01 |
| Database Connection | `koneksi.php`, NFR-03, NFR-05 |
| `database.sql`: DDL, relasi, sample data | Bagian 3.3, 3.4, 3.6 |

### 7.2 Dokumen Ini → Struktur Laporan

| Bagian dokumen | Bab laporan |
|---|---|
| 1.1–1.2 | BAB I: 1.1 Latar Belakang, 1.2 Rumusan Masalah, 1.3 Tujuan |
| 1.3–1.5, 2.1 | BAB II: 2.1 Deskripsi Sistem dan Domain |
| 2.1–2.5, Bagian 4 | BAB II: 2.2 Analisis Kebutuhan Sistem |
| 3.1, 3.5 | BAB II: 2.3 Perancangan Database |
| 3.2 | BAB II: 2.4 ERD |
| 3.3 | BAB II: 2.5 Struktur Tabel dan Penjelasan Atribut |
| 3.4 | BAB II: 2.6 Relasi Antar Tabel |
| Kriteria penerimaan Bagian 4 & 5 | BAB IV: 4.3 Pengujian Fitur CRUD dan Search (tiap kriteria = 1 skenario uji) |
