-- Database E-Commerce: db_ecommerceaini
-- Gaya Desain: Editorial Minimalis

CREATE DATABASE IF NOT EXISTS `db_ecommerceaini`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_ecommerceaini`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `detail_pesanan`;
DROP TABLE IF EXISTS `pesanan`;
DROP TABLE IF EXISTS `produk`;
SET FOREIGN_KEY_CHECKS = 1;

-- Tabel Produk
CREATE TABLE `produk` (
  `id_produk` INT(11) NOT NULL AUTO_INCREMENT,
  `nama_produk` VARCHAR(150) NOT NULL,
  `kategori` VARCHAR(60) NOT NULL DEFAULT 'Koleksi',
  `harga` INT(11) NOT NULL,
  `stok` INT(11) NOT NULL DEFAULT 0,
  `deskripsi` TEXT DEFAULT NULL,
  `gambar` VARCHAR(255) DEFAULT NULL,
  `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_produk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Pesanan
CREATE TABLE `pesanan` (
  `id_pesanan` INT(11) NOT NULL AUTO_INCREMENT,
  `nama_pembeli` VARCHAR(100) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `alamat` TEXT NOT NULL,
  `metode_pembayaran` VARCHAR(50) NOT NULL,
  `total_bayar` INT(11) NOT NULL,
  `tanggal_pesan` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pesanan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Detail Pesanan
CREATE TABLE `detail_pesanan` (
  `id_detail` INT(11) NOT NULL AUTO_INCREMENT,
  `id_pesanan` INT(11) NOT NULL,
  `id_produk` INT(11) NOT NULL,
  `jumlah` INT(11) NOT NULL,
  `subtotal` INT(11) NOT NULL,
  PRIMARY KEY (`id_detail`),
  KEY `idx_detail_pesanan` (`id_pesanan`),
  KEY `idx_detail_produk` (`id_produk`),
  CONSTRAINT `fk_detail_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data Awal Produk (Kurasi Editorial)
INSERT INTO `produk` (`id_produk`, `nama_produk`, `kategori`, `harga`, `stok`, `deskripsi`, `gambar`) VALUES
(1, 'Vas Keramik Terracotta Kasar', 'Keramik & Dekor', 285000, 14, 'Vas keramik buatan tangan dengan tekstur stoneware alami dan glasir matte hangat. Cocok untuk rangkaian bunga kering maupun cabang zaitun.', 'assets/img/vas-keramik.jpg'),
(2, 'Lampu Meja Kuningan Arsitektural', 'Pencahayaan', 640000, 8, 'Lampu meja minimalis dengan lengan ramping berlapis kuningan brushed dan kap bundar yang menyebarkan cahaya hangat temaram.', 'assets/img/lampu-meja.jpg'),
(3, 'Set Seduh Kopi Pour-Over Stoneware', 'Meja & Dapur', 420000, 12, 'Dripper dan server kopi dari tanah liat bakar suhu tinggi berwarna krem gading. Menjaga stabilitas suhu seduhan setiap pagi.', 'assets/img/pour-over.jpg'),
(4, 'Tas Kanvas Linen Organik', 'Keseharian', 245000, 19, 'Tas jinjing dari tenunan linen-kapas 14oz dengan jahitan ganda, saku dalam untuk buku catatan, dan pegangan bahu yang nyaman.', 'assets/img/tote-linen.jpg'),
(5, 'Jurnal Kulit Nabati Jahit Tangan', 'Alat Tulis', 195000, 22, 'Buku catatan sampul kulit samak nabati warna cokelat sienna dengan 160 halaman kertas bebas asam 100gsm bernuansa gading.', 'assets/img/jurnal-kulit.jpg'),
(6, 'Cangkir Espresso Glasir Pasir (Isi 2)', 'Meja & Dapur', 175000, 16, 'Sepasang cangkir espresso tanpa gagang dengan bibir tipis dan sentuhan glasir bintik pasir alami yang nyaman digenggam.', 'assets/img/cangkir-pasir.jpg'),
(7, 'Jam Meja Analog Minimalis Kayu Jati', 'Objek Ruang', 490000, 5, 'Penunjuk waktu sunyi tanpa detak berisik, dibingkai kayu jati solid pilihan dengan dial gading bersih dan jarum tipis arang.', 'assets/img/jam-jati.svg'),
(8, 'Selimut Tenun Katun Waffle Hangat', 'Tekstil', 360000, 10, 'Selimut sofa bertekstur waffle dari 100% katun sisir berpori, memberi kehangatan ringan dengan palet oat dan terracotta lembut.', 'assets/img/selimut-waffle.jpg');
