-- =============================================================================
-- Sistem Billing Warnet NEXUS - struktur dan sample data
-- Sumber: docs/02-perancangan-database.md (bagian 4 kamus data, bagian 7 sample data)
-- Kompatibel MariaDB 10.4+ (XAMPP) dan MySQL 8.0+ (Laragon).
--
-- Cara impor: phpMyAdmin > tab Import > pilih file ini > Go.
-- Impor ulang sesaat sebelum demo: semua waktu sample data relatif terhadap NOW(),
-- jadi sesi aktif dan transaksi "hari ini" selalu segar (docs/02 bagian 7 poin 5).
-- =============================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';  -- NOW() memakai WIB, sama dengan koneksi.php (NFR-06)

DROP DATABASE IF EXISTS warnet;
CREATE DATABASE warnet CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE warnet;

-- -----------------------------------------------------------------------------
-- 1. Tabel master
-- -----------------------------------------------------------------------------

-- 4.1 komputer. Status Tersedia/Dipakai TIDAK disimpan; diturunkan dari transaksi Aktif (K-08)
CREATE TABLE komputer (
    id_komputer   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode_komputer VARCHAR(10)  NOT NULL,
    tipe          ENUM('Reguler','VIP')     NOT NULL DEFAULT 'Reguler',
    spesifikasi   VARCHAR(255) NULL DEFAULT NULL,
    kondisi       ENUM('Baik','Perbaikan')  NOT NULL DEFAULT 'Baik',
    keterangan    VARCHAR(255) NULL DEFAULT NULL,
    dibuat_pada   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_komputer),
    UNIQUE KEY uk_kode_komputer (kode_komputer)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4.2 pelanggan (member)
CREATE TABLE pelanggan (
    id_pelanggan INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama         VARCHAR(100) NOT NULL,
    no_hp        VARCHAR(15)  NOT NULL,
    email        VARCHAR(100) NULL DEFAULT NULL,
    alamat       VARCHAR(255) NULL DEFAULT NULL,
    dibuat_pada  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_pelanggan),
    UNIQUE KEY uk_no_hp (no_hp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4.3 paket. Per Jam: durasi 60 & tarif_lebih NULL. Paket: durasi tetap + tarif lebih (K-03, K-05)
CREATE TABLE paket (
    id_paket      INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    nama_paket    VARCHAR(50)       NOT NULL,
    jenis         ENUM('Per Jam','Paket')  NOT NULL DEFAULT 'Per Jam',
    tipe_komputer ENUM('Reguler','VIP')    NOT NULL DEFAULT 'Reguler',
    durasi_menit  SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    harga         INT UNSIGNED      NOT NULL,
    tarif_lebih   INT UNSIGNED      NULL DEFAULT NULL,
    aktif         TINYINT(1)        NOT NULL DEFAULT 1,
    keterangan    VARCHAR(255)      NULL DEFAULT NULL,
    dibuat_pada   TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_paket),
    UNIQUE KEY uk_nama_paket (nama_paket),
    CONSTRAINT ck_paket_durasi CHECK (durasi_menit > 0),
    CONSTRAINT ck_paket_harga  CHECK (harga > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4.5 pengaturan. Selalu tepat 1 baris (CHECK id_pengaturan = 1)
CREATE TABLE pengaturan (
    id_pengaturan    TINYINT UNSIGNED NOT NULL DEFAULT 1,
    nama_warnet      VARCHAR(100)     NOT NULL,
    alamat           VARCHAR(255)     NOT NULL,
    no_telepon       VARCHAR(15)      NOT NULL,
    pembulatan_menit TINYINT UNSIGNED NOT NULL DEFAULT 15,
    minimal_menit    TINYINT UNSIGNED NOT NULL DEFAULT 30,
    diskon_member    TINYINT UNSIGNED NOT NULL DEFAULT 10,
    pesan_struk      VARCHAR(255)     NULL DEFAULT NULL,
    diperbarui_pada  TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_pengaturan),
    CONSTRAINT ck_pengaturan_satu_baris CHECK (id_pengaturan = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4.6 pengguna (akun operator untuk login)
CREATE TABLE pengguna (
    id_pengguna  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username     VARCHAR(50)  NOT NULL,
    password     VARCHAR(255) NOT NULL,   -- hasil password_hash() PHP
    nama_lengkap VARCHAR(100) NOT NULL,
    dibuat_pada  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_pengguna),
    UNIQUE KEY uk_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------------------------
-- 2. Tabel transaksi (dibuat terakhir karena punya foreign key)
-- -----------------------------------------------------------------------------

-- 4.4 transaksi: satu baris = satu sesi, Aktif atau Selesai (K-06).
-- harga_paket, durasi_paket_menit, tarif_lebih = snapshot saat mulai (K-04).
-- Kolom hasil hitung disimpan saat stop (BR-16).
CREATE TABLE transaksi (
    id_transaksi       INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    id_komputer        INT UNSIGNED      NOT NULL,
    id_pelanggan       INT UNSIGNED      NULL DEFAULT NULL,   -- NULL = pelanggan Umum
    id_paket           INT UNSIGNED      NOT NULL,
    waktu_mulai        DATETIME          NOT NULL,
    waktu_selesai      DATETIME          NULL DEFAULT NULL,
    durasi_menit       INT UNSIGNED      NULL DEFAULT NULL,
    harga_paket        INT UNSIGNED      NOT NULL,
    durasi_paket_menit SMALLINT UNSIGNED NOT NULL,
    tarif_lebih        INT UNSIGNED      NULL DEFAULT NULL,
    menit_tagih        INT UNSIGNED      NULL DEFAULT NULL,
    biaya_tambahan     INT UNSIGNED      NOT NULL DEFAULT 0,
    subtotal           INT UNSIGNED      NULL DEFAULT NULL,
    diskon             INT UNSIGNED      NOT NULL DEFAULT 0,
    total              INT UNSIGNED      NULL DEFAULT NULL,
    metode_bayar       ENUM('Tunai','QRIS','Transfer') NULL DEFAULT NULL,
    status             ENUM('Aktif','Selesai')         NOT NULL DEFAULT 'Aktif',
    catatan            VARCHAR(255)      NULL DEFAULT NULL,
    dibuat_pada        TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_transaksi),
    KEY idx_status (status),
    KEY idx_waktu_selesai (waktu_selesai),
    CONSTRAINT ck_transaksi_waktu CHECK (waktu_selesai IS NULL OR waktu_selesai >= waktu_mulai),
    -- Komputer & paket yang punya riwayat tidak bisa dihapus (BR-08)
    CONSTRAINT fk_transaksi_komputer FOREIGN KEY (id_komputer)
        REFERENCES komputer (id_komputer) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_transaksi_paket FOREIGN KEY (id_paket)
        REFERENCES paket (id_paket) ON DELETE RESTRICT ON UPDATE CASCADE,
    -- Pelanggan dihapus: transaksinya tetap ada sebagai Umum (BR-09)
    CONSTRAINT fk_transaksi_pelanggan FOREIGN KEY (id_pelanggan)
        REFERENCES pelanggan (id_pelanggan) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =============================================================================
-- 3. Sample data (docs/02 bagian 7)
-- =============================================================================

INSERT INTO pengaturan (id_pengaturan, nama_warnet, alamat, no_telepon, pembulatan_menit, minimal_menit, diskon_member, pesan_struk) VALUES
(1, 'NEXUS Net Gaming', 'Jl. Merdeka No. 12, Jakarta Pusat', '0215551234', 15, 30, 10, 'Terima kasih, selamat bermain lagi!');

-- Akun awal operator (username: admin, password: admin123).
-- Password disimpan sebagai hash bcrypt dari password_hash('admin123', PASSWORD_DEFAULT).
INSERT INTO pengguna (id_pengguna, username, password, nama_lengkap) VALUES
(1, 'admin', '$2y$10$YyRPXUPlBaSHm158/AsUTe5LijvkLIZLCViGDNPxV50NPHuj.k7Ha', 'Operator Utama');

-- 10 komputer: PC-01..08 Reguler, PC-09..10 VIP. PC-08 Perbaikan.
-- PC-07 sengaja TIDAK punya transaksi (uji hapus berhasil).
INSERT INTO komputer (id_komputer, kode_komputer, tipe, spesifikasi, kondisi, keterangan) VALUES
(1,  'PC-01', 'Reguler', 'Core i5-12400F, RTX 3060, 16GB',  'Baik',      NULL),
(2,  'PC-02', 'Reguler', 'Core i5-12400F, RTX 3060, 16GB',  'Baik',      NULL),
(3,  'PC-03', 'Reguler', 'Core i5-12400F, RTX 3060, 16GB',  'Baik',      'Mouse diganti 12/12'),
(4,  'PC-04', 'Reguler', 'Core i5-12400F, RTX 3060, 16GB',  'Baik',      NULL),
(5,  'PC-05', 'Reguler', 'Ryzen 5 5600, RTX 3060, 16GB',    'Baik',      NULL),
(6,  'PC-06', 'Reguler', 'Ryzen 5 5600, RTX 3060, 16GB',    'Baik',      NULL),
(7,  'PC-07', 'Reguler', 'Ryzen 5 5600, GTX 1660 Super, 16GB', 'Baik',   'Unit baru, belum dipakai'),
(8,  'PC-08', 'Reguler', 'Ryzen 5 5600, GTX 1660 Super, 16GB', 'Perbaikan', 'VGA rusak, menunggu servis'),
(9,  'PC-09', 'VIP',     'Core i7-13700F, RTX 4070, 32GB',  'Baik',      'Kursi gaming + headset'),
(10, 'PC-10', 'VIP',     'Core i7-13700F, RTX 4070, 32GB',  'Baik',      'Kursi gaming + headset');

-- 7 paket (tabel di docs/02 bagian 7). Paket Malam 8 Jam nonaktif dan tidak pernah dipakai (uji hapus berhasil).
INSERT INTO paket (id_paket, nama_paket, jenis, tipe_komputer, durasi_menit, harga, tarif_lebih, aktif, keterangan) VALUES
(1, 'Reguler Per Jam',     'Per Jam', 'Reguler', 60,  6000,  NULL, 1, 'Bayar sesuai waktu pakai'),
(2, 'VIP Per Jam',         'Per Jam', 'VIP',     60,  8000,  NULL, 1, 'Bayar sesuai waktu pakai'),
(3, 'Paket Reguler 2 Jam', 'Paket',   'Reguler', 120, 11000, 6000, 1, NULL),
(4, 'Paket Reguler 3 Jam', 'Paket',   'Reguler', 180, 15000, 6000, 1, 'Paling laris'),
(5, 'Paket Reguler 5 Jam', 'Paket',   'Reguler', 300, 24000, 6000, 1, NULL),
(6, 'Paket Malam 8 Jam',   'Paket',   'Reguler', 480, 35000, 6000, 0, 'Sementara tidak dijual'),
(7, 'Paket VIP 3 Jam',     'Paket',   'VIP',     180, 20000, 8000, 1, NULL);

-- 8 pelanggan: id 3 & 7 tanpa email, id 4, 6, 8 tanpa alamat.
-- Rina Marlina (id 8) sengaja TIDAK punya transaksi (uji hapus berhasil).
-- Budi (id 1) dan Siti (id 2) sedang punya sesi Aktif (uji hapus ditolak).
INSERT INTO pelanggan (id_pelanggan, nama, no_hp, email, alamat, dibuat_pada) VALUES
(1, 'Budi Santoso',   '081234567890', 'budi.santoso@contoh.com', 'Jl. Melati No. 5, Jakarta',  NOW() - INTERVAL 60 DAY),
(2, 'Siti Aminah',    '081298765432', 'siti.aminah@contoh.com',  'Jl. Kenanga No. 8, Jakarta', NOW() - INTERVAL 55 DAY),
(3, 'Andi Pratama',   '085711112222', NULL,                      'Jl. Mawar No. 21, Jakarta',  NOW() - INTERVAL 50 DAY),
(4, 'Dewi Lestari',   '087833334444', 'dewi.lestari@contoh.com', NULL,                         NOW() - INTERVAL 45 DAY),
(5, 'Rizky Ramadhan', '081355556666', 'rizky.r@contoh.com',      'Jl. Anggrek No. 3, Jakarta', NOW() - INTERVAL 40 DAY),
(6, 'Putri Ayu',      '089677778888', 'putri.ayu@contoh.com',    NULL,                         NOW() - INTERVAL 35 DAY),
(7, 'Agus Salim',     '082199990000', NULL,                      'Jl. Dahlia No. 17, Jakarta', NOW() - INTERVAL 30 DAY),
(8, 'Rina Marlina',   '081212123434', 'rina.m@contoh.com',       NULL,                         NOW() - INTERVAL 3 DAY);

-- 31 transaksi Selesai, tersebar 30 hari terakhir, 3 di antaranya selesai hari ini.
-- Angka biaya sesuai BR-12 s/d BR-15 (pembulatan 15, minimal 30, diskon 10%).
-- 5 baris pertama = contoh wajib docs/01 bagian 10.4.
INSERT INTO transaksi (id_komputer, id_pelanggan, id_paket, waktu_mulai, waktu_selesai, durasi_menit,
                       harga_paket, durasi_paket_menit, tarif_lebih, menit_tagih, biaya_tambahan,
                       subtotal, diskon, total, metode_bayar, status, catatan) VALUES
(3, NULL, 1, NOW() - INTERVAL 29 DAY - INTERVAL 5 HOUR, NOW() - INTERVAL 29 DAY - INTERVAL 5 HOUR + INTERVAL 47 MINUTE, 47, 6000, 60, NULL, 60, 0, 6000, 0, 6000, 'Tunai', 'Selesai', 'Contoh 10.4 no. 1'),
(4, 3, 1, NOW() - INTERVAL 28 DAY - INTERVAL 6 HOUR, NOW() - INTERVAL 28 DAY - INTERVAL 6 HOUR + INTERVAL 10 MINUTE, 10, 6000, 60, NULL, 30, 0, 3000, 300, 2700, 'Tunai', 'Selesai', 'Contoh 10.4 no. 2'),
(10, NULL, 2, NOW() - INTERVAL 27 DAY - INTERVAL 4 HOUR, NOW() - INTERVAL 27 DAY - INTERVAL 4 HOUR + INTERVAL 95 MINUTE, 95, 8000, 60, NULL, 105, 0, 14000, 0, 14000, 'QRIS', 'Selesai', 'Contoh 10.4 no. 3'),
(5, 1, 4, NOW() - INTERVAL 26 DAY - INTERVAL 7 HOUR, NOW() - INTERVAL 26 DAY - INTERVAL 7 HOUR + INTERVAL 170 MINUTE, 170, 15000, 180, 6000, 180, 0, 15000, 1500, 13500, 'Transfer', 'Selesai', 'Contoh 10.4 no. 4'),
(6, NULL, 4, NOW() - INTERVAL 25 DAY - INTERVAL 8 HOUR, NOW() - INTERVAL 25 DAY - INTERVAL 8 HOUR + INTERVAL 192 MINUTE, 192, 15000, 180, 6000, 195, 1500, 16500, 0, 16500, 'QRIS', 'Selesai', 'Contoh 10.4 no. 5'),
(8, 2, 3, NOW() - INTERVAL 24 DAY - INTERVAL 6 HOUR, NOW() - INTERVAL 24 DAY - INTERVAL 6 HOUR + INTERVAL 120 MINUTE, 120, 11000, 120, 6000, 120, 0, 11000, 1100, 9900, 'Tunai', 'Selesai', NULL),
(1, 4, 1, NOW() - INTERVAL 23 DAY - INTERVAL 5 HOUR, NOW() - INTERVAL 23 DAY - INTERVAL 5 HOUR + INTERVAL 75 MINUTE, 75, 6000, 60, NULL, 75, 0, 7500, 750, 6750, 'QRIS', 'Selesai', NULL),
(2, 5, 5, NOW() - INTERVAL 22 DAY - INTERVAL 9 HOUR, NOW() - INTERVAL 22 DAY - INTERVAL 9 HOUR + INTERVAL 300 MINUTE, 300, 24000, 300, 6000, 300, 0, 24000, 2400, 21600, 'Tunai', 'Selesai', NULL),
(9, 2, 7, NOW() - INTERVAL 21 DAY - INTERVAL 7 HOUR, NOW() - INTERVAL 21 DAY - INTERVAL 7 HOUR + INTERVAL 210 MINUTE, 210, 20000, 180, 8000, 210, 4000, 24000, 2400, 21600, 'Transfer', 'Selesai', NULL),
(3, NULL, 1, NOW() - INTERVAL 20 DAY - INTERVAL 4 HOUR, NOW() - INTERVAL 20 DAY - INTERVAL 4 HOUR + INTERVAL 63 MINUTE, 63, 6000, 60, NULL, 75, 0, 7500, 0, 7500, 'Tunai', 'Selesai', NULL),
(4, 6, 3, NOW() - INTERVAL 19 DAY - INTERVAL 6 HOUR, NOW() - INTERVAL 19 DAY - INTERVAL 6 HOUR + INTERVAL 128 MINUTE, 128, 11000, 120, 6000, 135, 1500, 12500, 1250, 11250, 'QRIS', 'Selesai', NULL),
(10, 7, 2, NOW() - INTERVAL 18 DAY - INTERVAL 3 HOUR, NOW() - INTERVAL 18 DAY - INTERVAL 3 HOUR + INTERVAL 55 MINUTE, 55, 8000, 60, NULL, 60, 0, 8000, 800, 7200, 'Tunai', 'Selesai', NULL),
(5, NULL, 4, NOW() - INTERVAL 17 DAY - INTERVAL 8 HOUR, NOW() - INTERVAL 17 DAY - INTERVAL 8 HOUR + INTERVAL 180 MINUTE, 180, 15000, 180, 6000, 180, 0, 15000, 0, 15000, 'Tunai', 'Selesai', NULL),
(6, NULL, 1, NOW() - INTERVAL 16 DAY - INTERVAL 4 HOUR, NOW() - INTERVAL 16 DAY - INTERVAL 4 HOUR + INTERVAL 22 MINUTE, 22, 6000, 60, NULL, 30, 0, 3000, 0, 3000, 'QRIS', 'Selesai', 'Main sebentar, kena minimal 30 menit'),
(8, 3, 5, NOW() - INTERVAL 15 DAY - INTERVAL 9 HOUR, NOW() - INTERVAL 15 DAY - INTERVAL 9 HOUR + INTERVAL 315 MINUTE, 315, 24000, 300, 6000, 315, 1500, 25500, 2550, 22950, 'Transfer', 'Selesai', NULL),
(9, NULL, 7, NOW() - INTERVAL 14 DAY - INTERVAL 6 HOUR, NOW() - INTERVAL 14 DAY - INTERVAL 6 HOUR + INTERVAL 170 MINUTE, 170, 20000, 180, 8000, 180, 0, 20000, 0, 20000, 'QRIS', 'Selesai', NULL),
(1, 1, 1, NOW() - INTERVAL 12 DAY - INTERVAL 5 HOUR, NOW() - INTERVAL 12 DAY - INTERVAL 5 HOUR + INTERVAL 140 MINUTE, 140, 6000, 60, NULL, 150, 0, 15000, 1500, 13500, 'Tunai', 'Selesai', NULL),
(2, 4, 3, NOW() - INTERVAL 11 DAY - INTERVAL 6 HOUR, NOW() - INTERVAL 11 DAY - INTERVAL 6 HOUR + INTERVAL 118 MINUTE, 118, 11000, 120, 6000, 120, 0, 11000, 1100, 9900, 'Tunai', 'Selesai', NULL),
(3, 5, 1, NOW() - INTERVAL 10 DAY - INTERVAL 4 HOUR, NOW() - INTERVAL 10 DAY - INTERVAL 4 HOUR + INTERVAL 88 MINUTE, 88, 6000, 60, NULL, 90, 0, 9000, 900, 8100, 'QRIS', 'Selesai', NULL),
(4, NULL, 4, NOW() - INTERVAL 9 DAY - INTERVAL 7 HOUR, NOW() - INTERVAL 9 DAY - INTERVAL 7 HOUR + INTERVAL 185 MINUTE, 185, 15000, 180, 6000, 195, 1500, 16500, 0, 16500, 'Tunai', 'Selesai', NULL),
(10, 6, 2, NOW() - INTERVAL 8 DAY - INTERVAL 8 HOUR, NOW() - INTERVAL 8 DAY - INTERVAL 8 HOUR + INTERVAL 240 MINUTE, 240, 8000, 60, NULL, 240, 0, 32000, 3200, 28800, 'Transfer', 'Selesai', NULL),
(5, NULL, 1, NOW() - INTERVAL 7 DAY - INTERVAL 3 HOUR, NOW() - INTERVAL 7 DAY - INTERVAL 3 HOUR + INTERVAL 33 MINUTE, 33, 6000, 60, NULL, 45, 0, 4500, 0, 4500, 'Tunai', 'Selesai', NULL),
(6, 7, 5, NOW() - INTERVAL 6 DAY - INTERVAL 9 HOUR, NOW() - INTERVAL 6 DAY - INTERVAL 9 HOUR + INTERVAL 290 MINUTE, 290, 24000, 300, 6000, 300, 0, 24000, 2400, 21600, 'QRIS', 'Selesai', NULL),
(9, 1, 7, NOW() - INTERVAL 5 DAY - INTERVAL 6 HOUR, NOW() - INTERVAL 5 DAY - INTERVAL 6 HOUR + INTERVAL 177 MINUTE, 177, 20000, 180, 8000, 180, 0, 20000, 2000, 18000, 'QRIS', 'Selesai', NULL),
(1, 2, 1, NOW() - INTERVAL 4 DAY - INTERVAL 4 HOUR, NOW() - INTERVAL 4 DAY - INTERVAL 4 HOUR + INTERVAL 61 MINUTE, 61, 6000, 60, NULL, 75, 0, 7500, 750, 6750, 'Tunai', 'Selesai', NULL),
(2, NULL, 4, NOW() - INTERVAL 3 DAY - INTERVAL 7 HOUR, NOW() - INTERVAL 3 DAY - INTERVAL 7 HOUR + INTERVAL 200 MINUTE, 200, 15000, 180, 6000, 210, 3000, 18000, 0, 18000, 'Transfer', 'Selesai', NULL),
(3, 3, 3, NOW() - INTERVAL 2 DAY - INTERVAL 5 HOUR, NOW() - INTERVAL 2 DAY - INTERVAL 5 HOUR + INTERVAL 125 MINUTE, 125, 11000, 120, 6000, 135, 1500, 12500, 1250, 11250, 'QRIS', 'Selesai', NULL),
(4, NULL, 1, NOW() - INTERVAL 1 DAY - INTERVAL 3 HOUR, NOW() - INTERVAL 1 DAY - INTERVAL 3 HOUR + INTERVAL 45 MINUTE, 45, 6000, 60, NULL, 45, 0, 4500, 0, 4500, 'Tunai', 'Selesai', NULL),
(5, NULL, 1, NOW() - INTERVAL 52 MINUTE, NOW() - INTERVAL 5 MINUTE, 47, 6000, 60, NULL, 60, 0, 6000, 0, 6000, 'Tunai', 'Selesai', NULL),
(6, 5, 4, NOW() - INTERVAL 207 MINUTE, NOW() - INTERVAL 15 MINUTE, 192, 15000, 180, 6000, 195, 1500, 16500, 1650, 14850, 'QRIS', 'Selesai', NULL),
(10, 4, 2, NOW() - INTERVAL 120 MINUTE, NOW() - INTERVAL 25 MINUTE, 95, 8000, 60, NULL, 105, 0, 14000, 1400, 12600, 'Transfer', 'Selesai', NULL);

-- 3 sesi Aktif: kolom hasil hitung masih NULL, diisi saat Stop (FR-BIL-06).
-- Hasil: 6 Tersedia, 3 Dipakai, 1 Perbaikan.
INSERT INTO transaksi (id_komputer, id_pelanggan, id_paket, waktu_mulai, harga_paket, durasi_paket_menit, tarif_lebih, status, catatan) VALUES
(1, NULL, 1, NOW() - INTERVAL 40 MINUTE,  6000,  60,  NULL, 'Aktif', NULL),             -- Per Jam, mulai 40 menit lalu
(2, 1,    4, NOW() - INTERVAL 175 MINUTE, 15000, 180, 6000, 'Aktif', NULL),             -- Paket hampir habis (sisa 5 menit)
(9, 2,    7, NOW() - INTERVAL 90 MINUTE,  20000, 180, 8000, 'Aktif', 'Minta headset cadangan'); -- Paket VIP
