# Dokumentasi Proyek — Sistem Billing Warnet

Proyek Akhir Semester, Mata Kuliah Teknologi Database.

Baca dokumen ini berurutan sebelum mulai menulis kode:

| No | Dokumen | Isi | Dipakai untuk |
|----|---------|-----|---------------|
| 1 | [01-analisis-kebutuhan.md](01-analisis-kebutuhan.md) | Latar belakang, aktor, ruang lingkup, keputusan desain, use case, alur billing, siklus status komputer, aturan bisnis, rumus biaya, kebutuhan non-fungsional | Laporan BAB I dan BAB II 2.1–2.2 |
| 2 | [02-perancangan-database.md](02-perancangan-database.md) | ERD, relasi, kamus data, normalisasi, query penting, rencana sample data | `database.sql`, laporan BAB II 2.3–2.6 |
| 3 | [03-functional-requirements.md](03-functional-requirements.md) | Konvensi kode, requirement per modul (FR), validasi, pesan notifikasi, template test case | Acuan saat membuat fitur dan menulis test case |
| 4 | [PANDUAN-AI.md](PANDUAN-AI.md) | Template prompt, file yang dilampirkan per modul, checklist hasil AI | Setiap kali memakai AI untuk mengerjakan fitur |

Aturan proyek untuk AI ada di [`CLAUDE.md`](../CLAUDE.md) di root (otomatis dibaca Claude Code; untuk AI lain, lampirkan isinya).

Dokumen ini (README) berisi pembagian tugas, urutan kerja, aturan Git, Definition of Done, matriks keterlacakan, dan riwayat dokumen.

---

## 1. Tim dan Pembagian Tugas

| Nama | Peran |
|------|-------|
| **Shamas** | Backend |
| **Arkan** | Backend |
| **Dhandy** | Frontend |
| **Beni** | Frontend |

### 1.1 Pasangan kerja

Tim dibagi menjadi dua pasangan. Setiap pasangan terdiri dari satu backend dan satu frontend, dan memegang modulnya dari awal sampai akhir.

| Pasangan | Backend | Frontend | Modul |
|----------|---------|----------|-------|
| **A** | Arkan | Dhandy | Komputer, Pelanggan (+ detail), Paket, Dashboard, Laporan |
| **B** | Shamas | Beni | Billing (+ timer), Transaksi, Struk, Pengaturan |

Pasangan A memegang lebih banyak file, tetapi semuanya CRUD dengan pola yang sama. Pasangan B memegang lebih sedikit file, tetapi berisi logika tersulit: perhitungan biaya, timer, dan alur mulai/stop sesi.

### 1.2 Cara backend dan frontend berbagi satu file

Di PHP native, logika dan tampilan ada di file yang sama. Setiap file halaman dibagi menjadi dua blok (kerangka lengkap ada di [03 bagian 0.2](03-functional-requirements.md#02-kerangka-setiap-halaman)):

| Blok | Pemilik | Isi | Tidak boleh berisi |
|------|---------|-----|--------------------|
| **BACKEND** (atas file) | Backend pasangan | `require`, proses POST, validasi, query, `set_flash`, `redirect`, dan **kontrak data**: komentar daftar variabel yang disiapkan untuk tampilan | HTML, CSS |
| **FRONTEND** (bawah file) | Frontend pasangan | HTML, `foreach`/`if` untuk tampilan, `e()`, `rupiah()`, `tgl()`, `durasi()`, class dari `style.css` atau utility Tailwind | Query, `$_POST`, validasi, perhitungan |

Urutan kerja per halaman:

1. **Backend** menulis kontrak data lebih dulu (komentar berisi variabel apa saja beserta isinya), lalu push.
2. **Frontend** langsung mulai membuat tampilan dengan data dummy yang sesuai kontrak (`$daftar = [ ... ]; // DUMMY`), sambil backend mengerjakan query.
3. **Backend** mengganti data dummy dengan query sungguhan.
4. Keduanya mencoba bersama di browser, lalu menjalankan Definition of Done.

Satu file dikerjakan **bergantian, bukan bersamaan**: pull sebelum mulai, push setelah selesai, lalu kabari pasangan.

### 1.3 Rincian per orang

| Nama | Kode | Laporan dan presentasi |
|------|------|------------------------|
| **Shamas** (BE) | `database.sql`, `koneksi.php`, `fungsi.php` (termasuk `hitung_biaya()`, `hitung_diskon()`), blok backend `billing/`, `transaksi/` (index, edit, hapus, struk), `pengaturan/`. Pemegang `docs/` | BAB II 2.3–2.6, BAB III 3.3–3.4 |
| **Arkan** (BE) | Blok backend `komputer/`, `pelanggan/`, `paket/`, `index.php` (dashboard), `laporan/` | BAB III 3.5–3.6, BAB IV 4.3–4.4 (pengujian dan evaluasi) |
| **Dhandy** (FE) | `layout/header.php`, `layout/footer.php`, `assets/style.css` (komponen tombol, tabel, form, badge, kartu, notifikasi), blok frontend `komputer/`, `pelanggan/`, `paket/`, `index.php`, `laporan/` (+ cetak) | BAB I, BAB III 3.1, 3.2, 3.7 |
| **Beni** (FE) | `assets/timer.js`, blok frontend `billing/`, `transaksi/`, `transaksi/struk.php` (+ `@media print`), `pengaturan/`. Gambar ERD di draw.io | BAB II 2.1–2.2 + gambar ERD, BAB IV 4.1–4.2 (screenshot), BAB V, Lampiran, penggabungan laporan, desain PPT |

### 1.4 Uji silang

Test case ditulis oleh pasangan pemilik modul, tetapi **dijalankan oleh pasangan lain**: Pasangan A menguji modul Pasangan B, dan sebaliknya. Dengan begitu bug lebih mudah ketemu, dan setiap orang mengenal seluruh sistem, bukan hanya bagiannya sendiri. Ketentuan H.6 mewajibkan setiap anggota memahami gambaran umum sistem.

### 1.5 Kepemilikan file bersama

File berikut dipakai semua orang. **Hanya pemiliknya yang mengubah**; anggota lain minta perubahan lewat grup.

| File | Pemilik | Alasan |
|------|---------|--------|
| `database.sql`, `docs/` | Shamas | Struktur tabel dan aturan harus satu versi |
| `koneksi.php`, `fungsi.php` | Shamas | Fungsi bersama, perubahan berdampak ke semua modul |
| `layout/header.php`, `layout/footer.php`, `assets/style.css` | Dhandy | Tampilan harus seragam |
| `assets/timer.js` | Beni | Terikat kontrak timer dengan `billing/index.php` |

Butuh class CSS baru? Beni minta ke Dhandy, jangan menulis CSS sendiri di file halaman. Butuh fungsi bantu baru? Arkan minta ke Shamas.

---

## 2. Urutan Kerja

```text
Fase 1  Fondasi (blocker, harus selesai dulu)
        ├─ Shamas : database.sql → koneksi.php → fungsi.php
        ├─ Arkan  : review database.sql bersama Shamas,
        │           tulis kontrak data semua halaman Pasangan A
        ├─ Dhandy : layout/header.php, footer.php, style.css (semua komponen dasar)
        └─ Beni   : gambar ERD, mockup statis halaman Billing dan Struk

Fase 2  Modul (paralel, setelah Fase 1 di-merge)
        ├─ Pasangan A (Arkan + Dhandy) : Komputer → Pelanggan → Paket
        └─ Pasangan B (Shamas + Beni)  : Billing + timer.js → Transaksi + Struk → Pengaturan

Fase 3  Integrasi
        ├─ Pasangan A : Dashboard, Laporan
        ├─ Pasangan B : uji 5 contoh perhitungan biaya, rapikan Billing
        ├─ Uji silang : A menguji modul B, B menguji modul A
        └─ Semua      : perbaiki bug, uji di XAMPP (htdocs/warnet)

Fase 4  Dokumen
        ├─ Laporan .docx (10–15 halaman), digabung oleh Beni
        ├─ Presentasi .pptx (maks. 15 slide): setiap orang menjelaskan bagiannya,
        │   live demo oleh pemilik modul masing-masing
        └─ ZIP source code + database.sql
```

Billing dan Transaksi bergantung pada Komputer, Paket, dan Pelanggan. Selama modul Pasangan A belum selesai, Pasangan B memakai sample data dari `database.sql`.

---

## 3. Aturan Git

- Satu branch per modul, dipakai bersama oleh pasangannya: `fitur/komputer`, `fitur/billing`, `fitur/layout`, dst.
- Sebelum mulai kerja: `git pull`. Setelah selesai: commit, push, kabari pasangan.
- Format pesan commit: `<modul>: <apa yang dikerjakan>`, contoh `komputer: tambah validasi kode unik`.
- Merge ke `main` hanya jika modul lolos Definition of Done.
- `koneksi.php` **tetap di-commit** (user `root`, tanpa password, sama seperti XAMPP bawaan) agar ZIP yang dikumpulkan langsung bisa jalan.
- Setelah `database.sql` berubah, semua anggota import ulang database-nya.
- Tailwind CSS: setelah clone, jalankan `npm install` sekali. Saat mengubah tampilan, jalankan `npm run watch:css` (atau `npm run build:css` sebelum commit), lalu commit `src/output.css` juga. `node_modules/` tidak di-commit (sudah di `.gitignore`).

---

## 4. Definition of Done (per modul)

Modul dianggap selesai jika semua poin ini tercentang:

- [ ] Semua FR modul di [03-functional-requirements.md](03-functional-requirements.md) terpenuhi, termasuk kriteria penerimaannya.
- [ ] Semua aturan validasi di tabel validasi modul dicek di sisi server (PHP), bukan hanya HTML.
- [ ] Notifikasi sukses **dan** gagal muncul sesuai teks di dokumen FR.
- [ ] Semua query yang memakai input pengguna memakai prepared statement.
- [ ] Semua data yang ditampilkan ke HTML melewati `e()`.
- [ ] Tidak ada warning/notice PHP di layar.
- [ ] Sudah dicoba di XAMPP dengan folder `htdocs/warnet`, bukan hanya Laragon.
- [ ] Test case modul sudah ditulis dan semuanya lulus.
- [ ] Screenshot halaman sudah diambil untuk laporan.

---

## 5. Matriks Keterlacakan

### 5.1 Ketentuan dosen → Requirement

| Ketentuan dosen (Bagian C) | Dipenuhi oleh |
|----------------------------|---------------|
| Create | FR-KOM-03, FR-PLG-03, FR-PKT-03, FR-BIL-03/04 |
| Read (tabel) | FR-KOM-01, FR-PLG-01, FR-PLG-06, FR-PKT-01, FR-BIL-01, FR-TRX-01, FR-LAP-03/04/05, FR-DSB-01 s/d 04, FR-UMM-04 |
| Update | FR-KOM-04, FR-PLG-04, FR-PKT-04, FR-TRX-03, FR-SET-01, FR-BIL-06 |
| Delete + konfirmasi | FR-KOM-05, FR-PLG-05, FR-PKT-05, FR-TRX-04, FR-UMM-03 |
| Search | FR-UMM-05, FR-KOM-02, FR-PLG-02, FR-PKT-02, FR-TRX-02 |
| Validasi | FR-UMM-06 dan tabel validasi tiap modul |
| Notifikasi | FR-UMM-02, bagian 10 dokumen FR |
| Navigasi | FR-UMM-01 |
| Database Connection | FR-UMM-07, `koneksi.php`, NFR-04, NFR-06 |
| `database.sql`: DDL, relasi, sample data | [02-perancangan-database.md](02-perancangan-database.md) bagian 3, 4, 7 |

### 5.2 Dokumen → Struktur Laporan (.docx)

| Bagian dokumen | Bab laporan |
|----------------|-------------|
| 01 §1–2 | BAB I: 1.1 Latar Belakang, 1.2 Rumusan Masalah, 1.3 Tujuan, 1.4 Manfaat |
| 01 §3–5, §9 | BAB II: 2.1 Deskripsi Sistem dan Domain |
| 01 §6–8, §10–11, dokumen 03 | BAB II: 2.2 Analisis Kebutuhan Sistem |
| 02 §1, §5, 01 §10.3 | BAB II: 2.3 Perancangan Database |
| 02 §2 | BAB II: 2.4 ERD |
| 02 §4 | BAB II: 2.5 Struktur Tabel dan Penjelasan Atribut |
| 02 §3 | BAB II: 2.6 Relasi Antar Tabel |
| 03 §0 | BAB III: 3.2 Struktur Folder, 3.4 Koneksi PHP |
| 02 §6 | BAB III: 3.5–3.6 Implementasi CRUD dan Search (contoh query) |
| Kriteria penerimaan dan tabel validasi di 03, template §11 | BAB IV: 4.3 Pengujian Fitur CRUD dan Search |

---

## 6. Riwayat Dokumen

Dokumen ini gabungan dua rancangan. Rancangan awal disimpan utuh di [arsip/analisis-kebutuhan-awal.md](arsip/analisis-kebutuhan-awal.md) sebagai referensi saja; **acuan resmi adalah dokumen 01–03**. Perubahan utama dari rancangan awal:

| Rancangan awal | Sekarang | Sifat perubahan |
|----------------|----------|-----------------|
| Metode bayar hanya tunai | Tunai, **QRIS**, **Transfer** | Ditambah |
| Tanpa diskon member | Diskon member (persen di Pengaturan) | Ditambah |
| Komputer tanpa tipe | Tipe **Reguler** dan **VIP**, paket mengikuti tipe | Ditambah |
| Satu `tarif_per_jam` di Pengaturan, sesi tanpa paket = Reguler | Paket jenis **Per Jam** per tipe komputer; setiap transaksi pasti punya paket | Dipindah ke tabel `paket` |
| Kelebihan waktu paket ditagih tarif Reguler | Ditagih `tarif_lebih` milik paket (diisi sama dengan tarif Per Jam) | Dipertahankan, disimpan per paket |
| Kolom `status` komputer (tersedia/dipakai/perbaikan) diubah oleh Billing | Kolom `kondisi` (Baik/Perbaikan), status Dipakai diturunkan dari transaksi Aktif | Diganti agar tidak bisa tidak sinkron |
| Snapshot harga saat mulai | Snapshot harga saat mulai **dan** hasil hitungan saat stop | Ditambah |
| Laporan per hari, per komputer, per paket | Ditambah rekap per metode bayar | Ditambah |
| Nama database `db_warnet` | Nama database `warnet` (sama dengan database yang dibuat di phpMyAdmin) | Diganti nama |
| Tanpa framework CSS (NFR-08) | Tailwind CSS v4 lewat npm untuk build; hasil `src/output.css` di-commit, tetap jalan offline | Ditambah (disepakati tim) |
