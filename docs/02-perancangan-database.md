# 02 — Perancangan Database

Nama database: **`warnet`**
Engine: **InnoDB** (wajib, agar foreign key dan transaction berlaku) · Charset: **utf8mb4** · Collation: **utf8mb4_general_ci**

Semua nominal uang memakai **`INT UNSIGNED` dalam Rupiah** (tanpa desimal). `FLOAT`/`DOUBLE` dilarang untuk uang karena bisa menghasilkan pembulatan yang tidak tepat.

---

## 1. Daftar Tabel

| No | Tabel | Jenis | Keterangan |
|----|-------|-------|------------|
| 1 | `komputer` | Master | Unit PC yang disewakan |
| 2 | `pelanggan` | Master | Data pelanggan member |
| 3 | `paket` | Master | Paket tarif, jenis Per Jam atau Paket durasi tetap |
| 4 | `transaksi` | Transaksi | Satu baris = satu sesi pemakaian (Aktif atau Selesai) |
| 5 | `pengaturan` | Konfigurasi | Profil warnet dan aturan billing. Selalu tepat **1 baris** |

## 2. Entity Relationship Diagram

```mermaid
erDiagram
    komputer  ||--o{ transaksi : "dipakai dalam"
    paket     ||--o{ transaksi : "dipilih pada"
    pelanggan |o--o{ transaksi : "melakukan"

    komputer {
        int       id_komputer PK
        varchar   kode_komputer UK
        enum      tipe
        varchar   spesifikasi
        enum      kondisi
        varchar   keterangan
        timestamp dibuat_pada
    }
    pelanggan {
        int       id_pelanggan PK
        varchar   nama
        varchar   no_hp UK
        varchar   email
        varchar   alamat
        timestamp dibuat_pada
    }
    paket {
        int       id_paket PK
        varchar   nama_paket UK
        enum      jenis
        enum      tipe_komputer
        smallint  durasi_menit
        int       harga
        int       tarif_lebih
        tinyint   aktif
        varchar   keterangan
        timestamp dibuat_pada
    }
    transaksi {
        int       id_transaksi PK
        int       id_komputer FK
        int       id_pelanggan FK "NULL = Umum"
        int       id_paket FK
        datetime  waktu_mulai
        datetime  waktu_selesai "NULL saat Aktif"
        int       durasi_menit
        int       harga_paket "snapshot saat mulai"
        smallint  durasi_paket_menit "snapshot saat mulai"
        int       tarif_lebih "snapshot saat mulai"
        int       menit_tagih
        int       biaya_tambahan
        int       subtotal
        int       diskon
        int       total
        enum      metode_bayar
        enum      status
        varchar   catatan
        timestamp dibuat_pada
    }
    pengaturan {
        tinyint   id_pengaturan PK
        varchar   nama_warnet
        varchar   alamat
        varchar   no_telepon
        tinyint   pembulatan_menit
        tinyint   minimal_menit
        tinyint   diskon_member
        varchar   pesan_struk
        timestamp diperbarui_pada
    }
```

> Untuk laporan (BAB II 2.4): tempel blok `mermaid` di atas ke mermaid.live lalu ekspor sebagai PNG, atau gambar ulang di draw.io dengan notasi Crow's Foot.

## 3. Relasi Antar Tabel

| Relasi | Kardinalitas | Foreign key | ON DELETE | ON UPDATE | Penjelasan |
|--------|--------------|-------------|-----------|-----------|------------|
| `komputer` → `transaksi` | 1 : N (wajib) | `transaksi.id_komputer` NOT NULL | **RESTRICT** | CASCADE | Satu komputer punya banyak transaksi; setiap transaksi pasti memakai satu komputer. Komputer yang punya riwayat tidak boleh hilang dari catatan keuangan; jika rusak permanen, ubah kondisinya ke Perbaikan (BR-08). |
| `paket` → `transaksi` | 1 : N (wajib) | `transaksi.id_paket` NOT NULL | **RESTRICT** | CASCADE | Satu paket dipakai banyak transaksi; setiap transaksi pasti memakai satu paket (Per Jam atau Paket). Paket lama cukup dinonaktifkan (BR-08). |
| `pelanggan` → `transaksi` | 0..1 : N (opsional) | `transaksi.id_pelanggan` NULL | **SET NULL** | CASCADE | Satu pelanggan punya banyak transaksi; transaksi boleh tanpa pelanggan (Umum). Data pribadi pelanggan boleh dihapus; transaksinya tetap tercatat sebagai Umum agar laporan pendapatan tidak berubah (BR-09). |
| `pengaturan` | — | — | — | — | Tabel konfigurasi tunggal, tidak berelasi. Nilai yang dipakai sudah tersimpan di transaksi (BR-16). |

`ON UPDATE CASCADE` dipakai sebagai default yang aman, walaupun aplikasi tidak pernah mengubah primary key.

Penolakan hapus (RESTRICT) **juga dicek di PHP terlebih dahulu**, supaya operator mendapat pesan yang jelas, bukan error MySQL.

## 4. Kamus Data

### 4.1 `komputer`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|-------|------|------|---------|------------|------------|
| `id_komputer` | INT UNSIGNED | Tidak | AUTO_INCREMENT | PK | |
| `kode_komputer` | VARCHAR(10) | Tidak | | UNIQUE | Format `PC-01`, selalu huruf besar |
| `tipe` | ENUM('Reguler','VIP') | Tidak | 'Reguler' | | Menentukan paket yang bisa dipakai (BR-05) |
| `spesifikasi` | VARCHAR(255) | Ya | NULL | | Contoh: `Core i5-12400F, RTX 3060, 16GB` |
| `kondisi` | ENUM('Baik','Perbaikan') | Tidak | 'Baik' | | Kondisi fisik. **Bukan** status dipakai (K-08) |
| `keterangan` | VARCHAR(255) | Ya | NULL | | Catatan bebas, contoh: `Mouse diganti 12/12` |
| `dibuat_pada` | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | | |

### 4.2 `pelanggan`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|-------|------|------|---------|------------|------------|
| `id_pelanggan` | INT UNSIGNED | Tidak | AUTO_INCREMENT | PK | |
| `nama` | VARCHAR(100) | Tidak | | | |
| `no_hp` | VARCHAR(15) | Tidak | | UNIQUE | Format `08xxxxxxxxxx`, 10–15 digit |
| `email` | VARCHAR(100) | Ya | NULL | | |
| `alamat` | VARCHAR(255) | Ya | NULL | | |
| `dibuat_pada` | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | | Tanggal daftar |

### 4.3 `paket`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|-------|------|------|---------|------------|------------|
| `id_paket` | INT UNSIGNED | Tidak | AUTO_INCREMENT | PK | |
| `nama_paket` | VARCHAR(50) | Tidak | | UNIQUE | Contoh: `Paket Reguler 3 Jam` |
| `jenis` | ENUM('Per Jam','Paket') | Tidak | 'Per Jam' | | Per Jam = bayar sesuai waktu pakai; Paket = durasi dan harga tetap |
| `tipe_komputer` | ENUM('Reguler','VIP') | Tidak | 'Reguler' | | Harus sama dengan `komputer.tipe` saat dipakai (BR-05) |
| `durasi_menit` | SMALLINT UNSIGNED | Tidak | 60 | CHECK (durasi_menit > 0) | Per Jam: selalu 60. Paket: 15–1440 |
| `harga` | INT UNSIGNED | Tidak | | CHECK (harga > 0) | Per Jam: harga per 60 menit. Paket: harga total paket |
| `tarif_lebih` | INT UNSIGNED | Ya | NULL | | Hanya jenis Paket: tarif per jam untuk kelebihan waktu (K-05). Biasanya sama dengan harga Per Jam tipe yang sama |
| `aktif` | TINYINT(1) | Tidak | 1 | | 1 = tampil di form Mulai Sesi |
| `keterangan` | VARCHAR(255) | Ya | NULL | | |
| `dibuat_pada` | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | | |

### 4.4 `transaksi`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|-------|------|------|---------|------------|------------|
| `id_transaksi` | INT UNSIGNED | Tidak | AUTO_INCREMENT | PK | Ditampilkan sebagai `TRX-000001` |
| `id_komputer` | INT UNSIGNED | Tidak | | FK → komputer, ON DELETE RESTRICT | |
| `id_pelanggan` | INT UNSIGNED | Ya | NULL | FK → pelanggan, ON DELETE SET NULL | NULL = pelanggan Umum |
| `id_paket` | INT UNSIGNED | Tidak | | FK → paket, ON DELETE RESTRICT | |
| `waktu_mulai` | DATETIME | Tidak | | | Diisi `NOW()` saat mulai |
| `waktu_selesai` | DATETIME | Ya | NULL | CHECK (waktu_selesai IS NULL OR waktu_selesai >= waktu_mulai) | Diisi `NOW()` saat stop |
| `durasi_menit` | INT UNSIGNED | Ya | NULL | | Durasi aktual, dibulatkan ke atas per menit (BR-12) |
| `harga_paket` | INT UNSIGNED | Tidak | | | Snapshot `paket.harga` saat mulai |
| `durasi_paket_menit` | SMALLINT UNSIGNED | Tidak | | | Snapshot `paket.durasi_menit` saat mulai |
| `tarif_lebih` | INT UNSIGNED | Ya | NULL | | Snapshot `paket.tarif_lebih` saat mulai (NULL untuk Per Jam) |
| `menit_tagih` | INT UNSIGNED | Ya | NULL | | Hasil `hitung_biaya()` saat stop |
| `biaya_tambahan` | INT UNSIGNED | Tidak | 0 | | Biaya kelebihan waktu paket |
| `subtotal` | INT UNSIGNED | Ya | NULL | | Sebelum diskon |
| `diskon` | INT UNSIGNED | Tidak | 0 | | Diskon member |
| `total` | INT UNSIGNED | Ya | NULL | | `subtotal − diskon` |
| `metode_bayar` | ENUM('Tunai','QRIS','Transfer') | Ya | NULL | | Diisi saat stop |
| `status` | ENUM('Aktif','Selesai') | Tidak | 'Aktif' | | |
| `catatan` | VARCHAR(255) | Ya | NULL | | |
| `dibuat_pada` | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | | |

Index tambahan: `idx_status (status)`, `idx_waktu_selesai (waktu_selesai)` untuk mempercepat billing, riwayat, dan laporan. Kolom FK otomatis ter-index oleh InnoDB.

Kolom yang wajib terisi saat `status = 'Selesai'`: `waktu_selesai`, `durasi_menit`, `menit_tagih`, `subtotal`, `total`, `metode_bayar`.

### 4.5 `pengaturan`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|-------|------|------|---------|------------|------------|
| `id_pengaturan` | TINYINT UNSIGNED | Tidak | 1 | PK, CHECK (id_pengaturan = 1) | Menjamin hanya 1 baris |
| `nama_warnet` | VARCHAR(100) | Tidak | | | Tampil di sidebar dan struk |
| `alamat` | VARCHAR(255) | Tidak | | | Tampil di struk |
| `no_telepon` | VARCHAR(15) | Tidak | | | Tampil di struk |
| `pembulatan_menit` | TINYINT UNSIGNED | Tidak | 15 | | Salah satu dari 1, 5, 10, 15, 30, 60. 1 = tanpa pembulatan |
| `minimal_menit` | TINYINT UNSIGNED | Tidak | 30 | | Minimal menit yang ditagih (Per Jam), 0–120 |
| `diskon_member` | TINYINT UNSIGNED | Tidak | 10 | | Persen, 0–50 |
| `pesan_struk` | VARCHAR(255) | Ya | NULL | | Contoh: `Terima kasih, selamat bermain lagi!` |
| `diperbarui_pada` | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | ON UPDATE CURRENT_TIMESTAMP | |

> Catatan: rancangan awal menyimpan satu `tarif_per_jam` di `pengaturan`. Tarif itu kini dipindah ke paket berjenis **Per Jam** (satu untuk Reguler, satu untuk VIP), supaya tarif tiap tipe komputer bisa berbeda.

## 5. Normalisasi dan Keputusan Desain (siap untuk tanya jawab dosen)

Semua tabel memenuhi **3NF**: setiap atribut non-kunci hanya bergantung pada primary key tabelnya.

| Pertanyaan | Jawaban |
|------------|---------|
| Kenapa status "Dipakai" tidak disimpan di tabel `komputer`? | Status itu bisa diturunkan dari ada/tidaknya transaksi Aktif. Menyimpannya dua kali berisiko data tidak sinkron. Tabel `komputer` hanya menyimpan kondisi fisik (K-08). |
| Kenapa sesi aktif dan riwayat ada di satu tabel `transaksi`? | Keduanya data yang sama pada tahap berbeda. Dengan kolom `status`, stop sesi cukup `UPDATE`, tanpa memindahkan baris antar tabel (K-06). |
| Kolom `harga_paket`, `durasi_paket_menit`, `tarif_lebih` di `transaksi` itu redundan? | Bukan. Kolom itu menyimpan harga yang berlaku *pada saat sesi dimulai*, yang maknanya berbeda dari harga saat ini di tabel `paket`. Jika harga paket naik saat pelanggan sedang main, pelanggan tetap membayar harga lama (K-04). |
| Kenapa `subtotal`, `total`, `menit_tagih` disimpan, padahal bisa dihitung? | Aturan pembulatan, minimum, dan diskon di `pengaturan` bisa berubah. Nilai yang dibayar pelanggan harus tetap sama seperti saat transaksi terjadi (BR-16). |
| Kenapa harga bertipe INT, bukan DECIMAL atau FLOAT? | Rupiah tidak memakai sen. INT lebih sederhana dan tidak ada masalah pembulatan desimal. |
| Kenapa `id_pelanggan` boleh NULL? | Pelanggan Umum (bukan member) tetap bisa main tanpa didaftarkan (K-02). |
| Kenapa pelanggan pakai SET NULL, tapi komputer/paket pakai RESTRICT? | Pelanggan boleh minta datanya dihapus, sedangkan riwayat pendapatan tetap harus utuh. Komputer dan paket cukup dinonaktifkan atau diubah kondisinya, jadi tidak perlu dihapus. |
| Kenapa `pengaturan` dibatasi CHECK `id_pengaturan = 1`? | Menjamin tabel hanya berisi satu baris konfigurasi; `INSERT` baris kedua akan ditolak database. |

## 6. Query Penting

Pola query yang dipakai di beberapa modul. Placeholder `?` diisi lewat prepared statement.

### 6.1 Daftar komputer dengan status turunan (KOM, DSB, BIL)

```sql
SELECT k.*,
       CASE
         WHEN k.kondisi = 'Perbaikan'     THEN 'Perbaikan'
         WHEN t.id_transaksi IS NOT NULL  THEN 'Dipakai'
         ELSE 'Tersedia'
       END AS status
FROM komputer k
LEFT JOIN transaksi t
       ON t.id_komputer = k.id_komputer AND t.status = 'Aktif'
ORDER BY k.kode_komputer;
```

Filter status di halaman Komputer dapat memakai query ini sebagai subquery: `SELECT * FROM ( ... ) x WHERE x.status = ?`.

### 6.2 Search riwayat transaksi dengan filter tanggal (TRX)

```sql
SELECT t.*, k.kode_komputer, p.nama_paket,
       COALESCE(pl.nama, 'Umum') AS nama_pelanggan
FROM transaksi t
JOIN komputer k        ON k.id_komputer   = t.id_komputer
JOIN paket p           ON p.id_paket      = t.id_paket
LEFT JOIN pelanggan pl ON pl.id_pelanggan = t.id_pelanggan
WHERE t.status = 'Selesai'
  AND (? = '' OR t.id_transaksi = ?       -- id dari 'TRX-000012' atau '12'
       OR k.kode_komputer LIKE ? OR p.nama_paket LIKE ? OR pl.nama LIKE ?)
  AND (? = '' OR t.waktu_selesai >= ?)    -- 'YYYY-MM-DD'
  AND (? = '' OR t.waktu_selesai <  ? + INTERVAL 1 DAY)
  AND (? = '' OR t.metode_bayar = ?)
ORDER BY t.waktu_selesai DESC;
```

Setiap filter ditulis `(? = '' OR kondisi)`: jika filter tidak diisi, nilai yang dikirim `''` sehingga bagian kiri bernilai benar dan filter itu tidak menyaring apa pun. Dengan pola ini query-nya satu teks utuh dan jumlah parameternya selalu sama. Filter tanggal memakai `>=` dan `<` (sampai akhir hari tanggal akhir), bukan `DATE(kolom) BETWEEN`.

### 6.3 Rekap pendapatan per hari (LAP)

```sql
SELECT DATE(waktu_selesai)   AS tanggal,
       COUNT(*)              AS jumlah_transaksi,
       SUM(durasi_menit)     AS total_menit,
       SUM(total)            AS pendapatan
FROM transaksi
WHERE status = 'Selesai'
  AND waktu_selesai >= ? AND waktu_selesai < ? + INTERVAL 1 DAY
GROUP BY DATE(waktu_selesai)
ORDER BY tanggal;
```

Rekap per paket, per komputer, dan per metode bayar memakai pola yang sama dengan `JOIN` lalu `GROUP BY p.id_paket` / `GROUP BY k.id_komputer` / `GROUP BY t.metode_bayar`.

### 6.4 Cek sebelum hapus (KOM, PKT, PLG)

```sql
SELECT COUNT(*) FROM transaksi WHERE id_komputer = ?;                     -- > 0 → tolak hapus komputer
SELECT COUNT(*) FROM transaksi WHERE id_paket = ?;                        -- > 0 → tolak hapus paket
SELECT COUNT(*) FROM transaksi WHERE id_pelanggan = ? AND status='Aktif'; -- > 0 → tolak hapus pelanggan
```

## 7. Rencana Sample Data (`database.sql`)

Sample data **wajib** ada agar semua halaman langsung terisi saat demo.

| Tabel | Jumlah | Isi |
|-------|--------|-----|
| `pengaturan` | 1 | Nama warnet, alamat, no. telepon, pembulatan 15, minimal 30, diskon 10, pesan struk |
| `komputer` | 10 | `PC-01`–`PC-08` Reguler, `PC-09`–`PC-10` VIP. `PC-08` berkondisi Perbaikan. Dengan 3 sesi aktif: 6 Tersedia, 3 Dipakai, 1 Perbaikan |
| `paket` | 7 | Lihat tabel di bawah |
| `pelanggan` | 8 | Nama dan no. HP fiktif, 2 di antaranya tanpa email, 3 tanpa alamat |
| `transaksi` Selesai | ± 30 | Tersebar di 30 hari terakhir; campuran Per Jam/Paket, Reguler/VIP, Umum/member, dan **ketiga** metode bayar. Minimal 3 transaksi hari ini |
| `transaksi` Aktif | 3 | Satu Per Jam (mulai 40 menit lalu), satu Paket hampir habis (mulai 175 menit lalu, paket 180 menit), satu Paket VIP |

| Paket | Jenis | Tipe | Durasi | Harga | Tarif lebih | Aktif |
|-------|-------|------|--------|-------|-------------|-------|
| Reguler Per Jam | Per Jam | Reguler | 60 | 6.000 | — | Ya |
| VIP Per Jam | Per Jam | VIP | 60 | 8.000 | — | Ya |
| Paket Reguler 2 Jam | Paket | Reguler | 120 | 11.000 | 6.000 | Ya |
| Paket Reguler 3 Jam | Paket | Reguler | 180 | 15.000 | 6.000 | Ya |
| Paket Reguler 5 Jam | Paket | Reguler | 300 | 24.000 | 6.000 | Ya |
| Paket Malam 8 Jam | Paket | Reguler | 480 | 35.000 | 6.000 | **Tidak** |
| Paket VIP 3 Jam | Paket | VIP | 180 | 20.000 | 8.000 | Ya |

Ketentuan:

1. Tanggal sample data memakai **waktu relatif** terhadap waktu impor, contoh `NOW() - INTERVAL 3 DAY - INTERVAL 2 HOUR`, bukan tanggal tetap. Dengan begitu dashboard, laporan, dan sesi aktif selalu punya data kapan pun database diimpor.
2. Kolom snapshot (`harga_paket`, `durasi_paket_menit`, `tarif_lebih`) harus sama dengan data paketnya, dan nilai `durasi_menit`, `menit_tagih`, `biaya_tambahan`, `subtotal`, `diskon`, `total` harus sesuai rumus BR-12 s/d BR-15. Cek ulang dengan `hitung_biaya()` setelah `fungsi.php` selesai.
3. Data untuk test case harus ada:
   - **Hapus ditolak:** komputer yang punya riwayat transaksi, paket yang sudah dipakai, pelanggan yang sedang punya sesi Aktif.
   - **Hapus berhasil:** minimal 1 komputer (misalnya `PC-07`), 1 pelanggan, dan 1 paket (misalnya Paket Malam 8 Jam) yang **sama sekali tidak punya** transaksi.
4. Urutan di file: `DROP DATABASE IF EXISTS warnet` → `CREATE DATABASE warnet` → `USE warnet` → `CREATE TABLE` (master dulu, `transaksi` terakhir) → `INSERT`. Dengan `DROP` di awal, import ulang lewat phpMyAdmin selalu menghasilkan database yang bersih.
5. Sesi Aktif di sample data dihitung dari waktu impor. Jika database diimpor jauh sebelum presentasi, sesi "hampir habis" sudah lewat berjam-jam dan tagihannya membengkak. **Impor ulang `database.sql` sesaat sebelum demo.**
