# Panduan Memakai AI untuk Proyek Ini

AI mempercepat pekerjaan, tetapi tidak tahu aturan tim kita kecuali kita berikan. Panduan ini berisi apa yang harus disiapkan **sebelum** meminta AI, apa yang ditulis di prompt, dan apa yang **wajib dicek** sebelum hasilnya di-commit.

> Cek dulu kebijakan dosen soal penggunaan AI. Apa pun kebijakannya, ketentuan tugas bagian H.5–H.6 tetap berlaku: setiap anggota harus bisa menjelaskan kodenya sendiri.

---

## 1. Sebelum Membuka AI

- [ ] `git pull origin main`, supaya dokumen dan file bersama sudah versi terbaru.
- [ ] Import ulang `database.sql` jika file itu berubah sejak terakhir kali.
- [ ] Buka [03-functional-requirements.md](03-functional-requirements.md), lalu catat **ID FR** yang mau dikerjakan hari ini, contoh `FR-KOM-03, FR-KOM-04`.
- [ ] Pastikan file yang akan dikerjakan memang milikmu (lihat [README.md](README.md) bagian 1).

Kerjakan **sedikit FR per sesi** (1–3 FR). Meminta "buatkan semua modul komputer" sekaligus membuat hasil AI sulit dicek.

---

## 2. Template Prompt

### 2.1 Claude Code (VS Code / terminal)

`CLAUDE.md` di root project sudah otomatis dibaca, jadi prompt cukup berisi siapa kamu dan tugasnya. **Selalu sebut nama dan peran** di kalimat pertama, karena AI memakainya untuk menentukan blok mana yang boleh diubah.

**Backend (Shamas, Arkan):**

```text
Saya <Shamas/Arkan>, backend Pasangan <A/B>. Mengerjakan <FR-XXX-NN, FR-XXX-NN>
di blok BACKEND file <path/file.php>.

Baca dulu: docs/03 bagian 0 dan bagian <nomor modul>, docs/02 bagian <4.x dan 6.x>,
<docs/01 bagian 10 jika billing/transaksi>.

Kerjakan hanya blok BACKEND. Tulis KONTRAK DATA lengkap untuk frontend.
Jika ada data dummy bertanda // DUMMY dari frontend, ganti dengan query.
Jika butuh perubahan di file lain, tulis usulannya saja.

Setelah selesai:
1. daftar FR yang terpenuhi dan yang belum,
2. langkah uji manual (format test case docs/03 bagian 11),
3. penjelasan alur logika dan query yang bisa saya sampaikan saat presentasi.
```

**Frontend (Dhandy, Beni):**

```text
Saya <Dhandy/Beni>, frontend Pasangan <A/B>. Mengerjakan tampilan <FR-XXX-NN>
di blok FRONTEND file <path/file.php>.

Baca dulu: docs/03 bagian 0, 1, 10, dan bagian <nomor modul>; assets/style.css;
KONTRAK DATA di blok BACKEND file ini.

Kerjakan hanya blok FRONTEND. Pakai hanya variabel di KONTRAK DATA dan class
yang ada di style.css. Jika kontrak belum ada, buat data dummy bertanda // DUMMY.
Jika butuh class CSS baru atau data baru, tulis permintaannya saja.

Setelah selesai:
1. daftar kriteria tampilan FR yang terpenuhi dan yang belum,
2. hal yang harus saya cek di browser,
3. penjelasan struktur HTML yang bisa saya sampaikan saat presentasi.
```

Untuk file milik sendiri sepenuhnya (`database.sql`, `fungsi.php`, `style.css`, `timer.js`, `layout/`), ganti "blok BACKEND/FRONTEND file ..." dengan "file ...".

### 2.2 ChatGPT / Gemini / AI lain di browser

AI ini **tidak bisa membaca folder project**. Lampirkan file berikut (upload atau tempel isinya), lalu pakai prompt yang sama seperti 2.1:

1. Isi `CLAUDE.md`, sebagai aturan proyek.
2. File wajib untuk semua modul dan file khusus modul (tabel bagian 3).
3. Isi file yang sedang dikerjakan, jika sudah ada isinya.

Jika AI menjawab memakai nama kolom atau fungsi yang tidak ada di lampiran, artinya ia menebak. Tolak dan minta ia memakai kamus data yang dilampirkan.

### 2.3 Prompt untuk memahami kode (wajib sebelum commit)

```text
Jelaskan kode <file> baris per baris dengan bahasa sederhana.
Lalu buat 5 pertanyaan yang mungkin ditanyakan dosen tentang file ini
(query SQL, validasi, relasi tabel, keamanan) beserta jawabannya.
```

---

## 3. File yang Dilampirkan per Modul

**Wajib untuk semua modul:** `CLAUDE.md`, docs/03 bagian 0 dan 10, `koneksi.php`, `fungsi.php`, `layout/header.php`.

**Tambahan untuk frontend:** `assets/style.css` dan blok BACKEND file yang dikerjakan (supaya AI tahu kontrak datanya). Docs/02 tidak perlu, karena frontend tidak menyentuh database.

| Yang dikerjakan | Lampirkan juga |
|-----------------|----------------|
| `database.sql` | docs/02 seluruhnya, docs/01 bagian 10.3–10.4 |
| `koneksi.php`, `fungsi.php` | docs/03 bagian 0.3–0.4 dan 1 (FR-UMM-07), docs/01 bagian 10.3–10.4 dan 11 |
| `layout/`, `assets/style.css` | docs/03 bagian 0.2 dan 1, docs/01 bagian 11 (NFR-09, NFR-12, NFR-15) |
| Dashboard `index.php` | docs/03 bagian 2, docs/02 bagian 6.1 |
| `komputer/` | docs/03 bagian 3, docs/02 bagian 4.1, 6.1, 6.4 |
| `pelanggan/` | docs/03 bagian 4, docs/02 bagian 4.2, 4.4, 6.4 |
| `paket/` | docs/03 bagian 5, docs/02 bagian 4.3, 6.4 |
| `billing/`, `assets/timer.js` | docs/03 bagian 6, docs/01 bagian 10, docs/02 bagian 4.3–4.4 dan 6.1 |
| `transaksi/` | docs/03 bagian 7, docs/02 bagian 4.4 dan 6.2 |
| `laporan/` | docs/03 bagian 8, docs/02 bagian 6.3 |
| `pengaturan/` | docs/03 bagian 9, docs/02 bagian 4.5, docs/01 bagian 10.3 |

---

## 4. Checklist Hasil AI (sebelum commit)

Centang semuanya. Satu saja tidak lolos → perbaiki dulu.

### 4.1 Keamanan

- [ ] Setiap query yang memakai `$_GET` / `$_POST` memakai `mysqli_prepare` + `bind_param`, bukan string disambung.
- [ ] Setiap data yang ditampilkan ke HTML memakai `e()`.
- [ ] `hapus.php` dan proses simpan hanya jalan saat `$_SERVER['REQUEST_METHOD'] === 'POST'`.

### 4.2 Konvensi tim

- [ ] Nama tabel dan kolom **persis** sama dengan docs/02 bagian 4.
- [ ] Proses POST dan `redirect()` ada **sebelum** `require ... layout/header.php`.
- [ ] Semua link dan `require` memakai `$base`, tanpa `http://localhost` atau `http://warnet.test`.
- [ ] Tidak ada CDN, framework PHP, `class`, atau fungsi baru di luar `fungsi.php`. Tailwind CSS boleh (NFR-08), lewat `src/output.css` hasil build, bukan CDN.
- [ ] Tidak ada rumus biaya di luar `hitung_biaya()` / `hitung_diskon()`.
- [ ] Tidak mengubah file atau blok milik anggota lain.

**Khusus backend:**

- [ ] Blok BACKEND tidak berisi HTML.
- [ ] KONTRAK DATA ditulis dan sesuai dengan variabel yang benar-benar diisi.
- [ ] Tidak ada sisa data `// DUMMY`.

**Khusus frontend:**

- [ ] Blok FRONTEND tidak berisi query, `$_POST`, validasi, atau perhitungan.
- [ ] Hanya memakai variabel yang tertulis di KONTRAK DATA.
- [ ] Hanya memakai class yang ada di `style.css` atau class utility Tailwind; tidak ada `style="..."` inline atau `<style>` di file halaman.
- [ ] Jika menambah class Tailwind baru, sudah menjalankan `npm run build:css` dan ikut meng-commit `src/output.css`.
- [ ] Semua output memakai `e()`; uang `rupiah()`, waktu `tgl()`, durasi `durasi()`.

### 4.3 Fungsional

- [ ] Setiap baris di tabel validasi modul dicek di PHP, bukan hanya `required` di HTML.
- [ ] Form yang gagal validasi tetap menampilkan isian lama dan pesan error per field.
- [ ] Teks notifikasi dan pesan error sama persis dengan docs/03.
- [ ] Field `disabled` (kondisi komputer, jenis/tipe paket) diambil dari database, bukan `$_POST`.
- [ ] Semua kriteria penerimaan FR yang dikerjakan sudah dicoba manual di browser.
- [ ] Tidak ada warning/notice PHP di layar.
- [ ] Sudah dicoba di XAMPP (`htdocs/warnet`), bukan hanya Laragon.

### 4.4 Pemahaman

- [ ] Saya bisa menjelaskan setiap query di file ini tanpa melihat jawaban AI.
- [ ] Saya sudah menjalankan prompt 2.3 dan membaca jawabannya.

### 4.5 Cek cepat lewat terminal (Git Bash)

```bash
# Cek error sintaks (ganti path php sesuai XAMPP/Laragon jika php belum di PATH)
php -l komputer/tambah.php

# Query yang menyambung input langsung (harusnya kosong)
grep -rnE 'mysqli_query\(.*\$_(GET|POST)' --include=*.php .

# URL absolut atau CDN (harusnya kosong)
grep -rnE 'https?://' --include=*.php --include=*.css --exclude=output.css --exclude-dir=node_modules .

# Output tanpa e() (periksa satu per satu; angka hasil hitungan boleh)
grep -rnE '<\?= *\$' --include=*.php .
```

---

## 5. Kesalahan AI yang Paling Sering

| Kesalahan | Contoh | Cara mencegah |
|-----------|--------|---------------|
| Menebak nama kolom | `status` di tabel `komputer`, `harga_per_jam` di `pengaturan` | Lampirkan docs/02 bagian 4 |
| Validasi hanya di HTML | Hanya `required`, tidak ada cek di PHP | Sebut di prompt: *"validasi server sesuai tabel validasi docs/03"* |
| Hapus lewat link GET | `<a href="hapus.php?id=3">` | Sudah diatur di `CLAUDE.md`; tetap cek |
| Menghitung biaya sendiri | Rumus menit × tarif ditulis langsung di `stop.php` | Cek ulang aturan BR-18 |
| `header()` setelah HTML | Error *"headers already sent"* | Proses POST sebelum `require header.php` |
| Memakai fitur PHP 8.1+ | `enum`, `readonly`, `never` | Error di XAMPP dengan PHP 8.0. Fitur PHP 8.0 seperti `match` dan `??` boleh dipakai |
| Mengubah aturan "supaya lebih baik" | Menambah kolom, mengganti format kode, mengubah pesan | Tolak; usulan perubahan dibawa ke grup, Shamas yang mengubah docs |

---

## 6. Jika AI Menyarankan Perubahan Desain

AI kadang menyarankan menambah kolom, tabel, atau aturan baru. **Jangan langsung diterapkan.**

1. Tulis usulannya di grup tim beserta alasannya.
2. Jika disetujui, Shamas mengubah `docs/` dan `database.sql` lebih dulu (perubahan tampilan bersama: Dhandy mengubah `style.css` atau `layout/`).
3. Semua anggota `git pull` dan import ulang database.
4. Baru setelah itu kode disesuaikan.
