# Sistem Billing Warnet — Instruksi untuk AI

Proyek akhir mata kuliah Teknologi Database: website PHP native + MySQL yang dijalankan di XAMPP dari folder `htdocs/warnet`. Dikerjakan tim 4 mahasiswa. Setiap anggota harus bisa menjelaskan kodenya saat presentasi, jadi kode harus **sederhana dan mudah dijelaskan**.

## Baca dulu sebelum menulis kode

Dokumen di `docs/` adalah **kontrak tim**. Nama tabel, kolom, aturan validasi, dan teks pesan diambil persis dari sana.

1. `docs/03-functional-requirements.md` bagian 0 (konvensi), lalu bagian modul yang sedang dikerjakan.
2. `docs/02-perancangan-database.md` bagian 4 (kamus data) untuk tabel yang disentuh.
3. `docs/01-analisis-kebutuhan.md` bagian 10 (aturan bisnis BR-xx) jika menyentuh billing, transaksi, atau biaya.

Jika permintaan pengguna bertentangan dengan dokumen, **berhenti dan tanyakan**. Jangan mengubah aturan diam-diam dan jangan mengedit `docs/` kecuali diminta.

## Aturan keras

- PHP native dengan `mysqli` gaya prosedural (`mysqli_prepare`, `mysqli_stmt_bind_param`, ...). Tanpa framework PHP, Composer, class, CDN, atau library dari internet.
- Pengecualian (disepakati tim, NFR-08): **Tailwind CSS v4** lewat npm, hanya untuk build. Sumber `src/input.css` (tanpa preflight), hasil `src/output.css` di-commit dan dimuat sebelum `assets/style.css`. Setelah menambah class Tailwind, jalankan `npm run build:css`. Dilarang memakai CDN Tailwind.
- Kompatibel **PHP 8.0** dan **MariaDB 10.4**. Jangan pakai fitur PHP 8.1+ (`enum`, `readonly`, `never`, `new` di parameter default, first-class callable `foo(...)`).
- JavaScript hanya di `assets/timer.js`, `onsubmit="return confirm(...)"`, dan `window.print()`.
- Semua query yang memakai input pengguna memakai prepared statement. Semua output ke HTML lewat `e()`.
- Aksi yang mengubah data hanya lewat `POST`, lalu `set_flash()` + `redirect()` (Post/Redirect/Get). Hapus memakai form `POST` + `confirm()`, bukan link GET.
- Proses `POST` dan `redirect()` dilakukan **sebelum** `require layout/header.php`.
- Path selalu relatif lewat `$base`. Dilarang menulis `http://localhost/...` atau `http://warnet.test/...`.
- Biaya hanya dihitung oleh `hitung_biaya()` / `hitung_diskon()` di `fungsi.php`. Jangan menulis rumus biaya di file lain.
- Status komputer (Tersedia/Dipakai/Perbaikan) adalah **turunan** (query 6.1 di docs/02). Jangan menambah kolom `status` di tabel `komputer`.
- Field `disabled` tidak terkirim saat submit: untuk field yang dikunci, server memakai nilai dari database, bukan `$_POST`.
- Validasi lengkap di PHP, walaupun HTML sudah punya `required`/`pattern`. Pesan error dan notifikasi memakai teks persis dari docs/03.
- Penamaan Bahasa Indonesia, `snake_case`.

## Tim, peran, dan kepemilikan

| Nama | Peran | Pasangan | Modul |
|------|-------|----------|-------|
| Shamas | Backend | B | `database.sql`, `docs/`, `koneksi.php`, `fungsi.php`, blok backend `billing/`, `transaksi/`, `pengaturan/` |
| Beni | Frontend | B | `assets/timer.js`, blok frontend `billing/`, `transaksi/` (termasuk struk), `pengaturan/` |
| Arkan | Backend | A | Blok backend `komputer/`, `pelanggan/`, `paket/`, `index.php`, `laporan/` |
| Dhandy | Frontend | A | `layout/`, `assets/style.css`, blok frontend `komputer/`, `pelanggan/`, `paket/`, `index.php`, `laporan/` |

Setiap file halaman punya dua blok, dipisah komentar `// ===== BACKEND =====` dan `// ===== FRONTEND =====` (docs/03 bagian 0.2):

- **Pengguna backend:** kerjakan hanya blok BACKEND. Tulis/perbarui komentar **KONTRAK DATA** (variabel untuk tampilan). Jangan menulis HTML atau CSS.
- **Pengguna frontend:** kerjakan hanya blok FRONTEND, `layout/`, `assets/`. Pakai **hanya** variabel di KONTRAK DATA. Jangan menulis query, membaca `$_POST`, memvalidasi, atau menghitung. Jika kontraknya belum ada, pakai data dummy bertanda `// DUMMY`. Jika butuh data yang tidak ada di kontrak, tulis permintaannya untuk backend.
- Jika pengguna tidak menyebut nama atau perannya, **tanyakan dulu** sebelum mengubah file halaman.

Hanya ubah file yang diminta. Jika butuh perubahan di file atau blok milik anggota lain, **tulis usulannya saja**, jangan langsung diedit. Perubahan `database.sql` dan `docs/` hanya oleh Shamas; perubahan `style.css` dan `layout/` hanya oleh Dhandy.

## Gaya kode

- Satu file = satu halaman, alur dari atas ke bawah: proses POST → ambil data → header → HTML → footer.
- Komentar singkat berbahasa Indonesia di bagian penting (validasi, query, aturan bisnis). Sebut ID-nya, contoh `// BR-04: komputer dipakai tidak boleh diubah ke Perbaikan`.
- Jangan membuat abstraksi baru (class, helper tambahan, router). Fungsi bersama hanya di `fungsi.php`.

## Setelah menulis kode

1. Jalankan `php -l` pada setiap file PHP yang diubah.
2. Sebutkan FR yang sudah dipenuhi dan yang belum.
3. Tuliskan langkah uji manual sesuai template test case di docs/03 bagian 11.
4. Jangan commit atau push kecuali diminta.
