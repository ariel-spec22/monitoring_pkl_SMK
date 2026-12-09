-- Database: monitoring_pkl  (SIM-PKL SMK)  -  file lengkap
-- Isi: pembuatan database, 7 tabel, 10 relasi (foreign key), dan data.
-- Cara pakai: phpMyAdmin > tab "Import" (tanpa memilih database) > pilih file ini > Import.
-- PERHATIAN: tabel bernama sama di database monitoring_pkl akan dihapus lalu dibuat ulang.
-- Catatan data: alumni (Rizky, Dewi) punya riwayat pengajuan berstatus "selesai" dan nilai,
-- dipakai untuk fitur "nilai terbuka setelah alumni memberi rating".

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `monitoring_pkl` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `monitoring_pkl`;

DROP TABLE IF EXISTS `notifikasi`, `pengalaman_ulasan`, `penilaian`, `monitoring`, `pengajuan`, `tempat_pkl`, `pengguna`;

CREATE TABLE `pengguna` (
  `id_pengguna` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `kata_sandi` varchar(255) NOT NULL,
  `peran` varchar(20) NOT NULL,
  PRIMARY KEY (`id_pengguna`),
  UNIQUE KEY `uq_pengguna_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tempat_pkl` (
  `id_tempat` int(11) NOT NULL AUTO_INCREMENT,
  `id_pengguna` int(11) NOT NULL,
  `nama_perusahaan` varchar(150) NOT NULL,
  `lokasi` varchar(200) NOT NULL,
  `bidang_kegiatan` varchar(100) NOT NULL,
  `persyaratan` text DEFAULT NULL,
  `kuota` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_tempat`),
  KEY `idx_tempat_pengguna` (`id_pengguna`),
  CONSTRAINT `fk_tempat_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pengajuan` (
  `id_pengajuan` int(11) NOT NULL AUTO_INCREMENT,
  `id_pengguna` int(11) NOT NULL,
  `id_tempat` int(11) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'menunggu',
  `tanggal_ajukan` date NOT NULL,
  PRIMARY KEY (`id_pengajuan`),
  KEY `idx_pengajuan_pengguna` (`id_pengguna`),
  KEY `idx_pengajuan_tempat` (`id_tempat`),
  CONSTRAINT `fk_pengajuan_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_pengajuan_tempat` FOREIGN KEY (`id_tempat`) REFERENCES `tempat_pkl` (`id_tempat`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `monitoring` (
  `id_monitoring` int(11) NOT NULL AUTO_INCREMENT,
  `id_pengajuan` int(11) NOT NULL,
  `tanggal_monitoring` date NOT NULL,
  `aktivitas` varchar(150) NOT NULL,
  `deskripsi_kegiatan` text DEFAULT NULL,
  `progres` varchar(50) NOT NULL,
  PRIMARY KEY (`id_monitoring`),
  KEY `idx_monitoring_pengajuan` (`id_pengajuan`),
  CONSTRAINT `fk_monitoring_pengajuan` FOREIGN KEY (`id_pengajuan`) REFERENCES `pengajuan` (`id_pengajuan`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `penilaian` (
  `id_penilaian` int(11) NOT NULL AUTO_INCREMENT,
  `id_pengajuan` int(11) NOT NULL,
  `id_pengguna` int(11) NOT NULL,
  `nilai` decimal(5,2) NOT NULL,
  `catatan` text DEFAULT NULL,
  `tanggal_penilaian` date NOT NULL,
  PRIMARY KEY (`id_penilaian`),
  UNIQUE KEY `uq_penilaian_pengajuan` (`id_pengajuan`),
  KEY `idx_penilaian_pengguna` (`id_pengguna`),
  CONSTRAINT `fk_penilaian_pengajuan` FOREIGN KEY (`id_pengajuan`) REFERENCES `pengajuan` (`id_pengajuan`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_penilaian_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pengalaman_ulasan` (
  `id_pengalaman_ulasan` int(11) NOT NULL AUTO_INCREMENT,
  `id_pengguna` int(11) NOT NULL,
  `id_tempat` int(11) NOT NULL,
  `judul` varchar(150) NOT NULL,
  `isi_pengalaman` text NOT NULL,
  `rating` int(11) DEFAULT NULL,
  `komentar` text DEFAULT NULL,
  `tanggal_dibuat` date NOT NULL,
  PRIMARY KEY (`id_pengalaman_ulasan`),
  KEY `idx_pu_pengguna` (`id_pengguna`),
  KEY `idx_pu_tempat` (`id_tempat`),
  CONSTRAINT `fk_ulasan_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ulasan_tempat` FOREIGN KEY (`id_tempat`) REFERENCES `tempat_pkl` (`id_tempat`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notifikasi` (
  `id_notifikasi` int(11) NOT NULL AUTO_INCREMENT,
  `id_pengguna` int(11) NOT NULL,
  `id_pengajuan` int(11) DEFAULT NULL,
  `judul` varchar(150) NOT NULL,
  `pesan` text NOT NULL,
  `tanggal_notifikasi` date NOT NULL,
  `status_baca` varchar(10) NOT NULL DEFAULT 'belum',
  PRIMARY KEY (`id_notifikasi`),
  KEY `idx_notifikasi_pengguna` (`id_pengguna`),
  KEY `idx_notifikasi_pengajuan` (`id_pengajuan`),
  CONSTRAINT `fk_notifikasi_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_notifikasi_pengajuan` FOREIGN KEY (`id_pengajuan`) REFERENCES `pengajuan` (`id_pengajuan`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------- Data -----------------------------
/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

INSERT INTO `pengguna` (`id_pengguna`, `nama`, `email`, `kata_sandi`, `peran`) VALUES (1,'Andi Pratama','andi@siswa.smk.sch.id','ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f','siswa'),
(2,'Siti Nurhaliza','siti@siswa.smk.sch.id','ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f','siswa'),
(3,'Budi Santoso','budi@siswa.smk.sch.id','ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f','siswa'),
(4,'Drs. Hendra Wijaya','hendra@smk.sch.id','ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f','guru_admin'),
(5,'Ratna Dewi, S.Kom','ratna@smk.sch.id','ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f','guru_admin'),
(6,'Rizky Ramadhan','rizky@alumni.smk.sch.id','ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f','alumni'),
(7,'Dewi Lestari','dewi@alumni.smk.sch.id','ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f','alumni');

INSERT INTO `tempat_pkl` (`id_tempat`, `id_pengguna`, `nama_perusahaan`, `lokasi`, `bidang_kegiatan`, `persyaratan`, `kuota`) VALUES (1,4,'PT Teknologi Nusantara','Bandar Lampung','Rekayasa Perangkat Lunak','Nilai produktif minimal 75, membawa laptop sendiri',3),
(2,4,'CV Jaringan Mandiri','Metro, Lampung','Teknik Komputer dan Jaringan','Memahami dasar jaringan, berpakaian rapi',2),
(3,5,'Dinas Kominfo Kota','Bandar Lampung','Administrasi dan Multimedia','Surat pengantar sekolah, mampu mengoperasikan Office',4),
(4,5,'Studio Kreatif Pixel','Bandar Lampung','Desain Grafis','Portofolio desain minimal 3 karya',2),
(5,4,'Bank Daerah Cabang Utama','Bandar Lampung','Perbankan dan Akuntansi','Berpenampilan rapi, nilai akuntansi minimal 80',1);

INSERT INTO `pengajuan` (`id_pengajuan`, `id_pengguna`, `id_tempat`, `status`, `tanggal_ajukan`) VALUES (1,1,1,'selesai','2026-01-05'),
(2,2,2,'selesai','2026-01-06'),
(3,3,3,'selesai','2026-01-07'),
(4,1,4,'ditolak','2026-01-03'),
(5,2,5,'menunggu','2026-11-02'),
(6,6,1,'selesai','2025-01-06'),
(7,6,3,'selesai','2025-01-07'),
(8,6,4,'selesai','2025-01-08'),
(9,7,2,'selesai','2025-01-06'),
(10,7,3,'selesai','2025-01-07');

INSERT INTO `monitoring` (`id_monitoring`, `id_pengajuan`, `tanggal_monitoring`, `aktivitas`, `deskripsi_kegiatan`, `progres`) VALUES (1,1,'2026-02-10','Pembuatan modul login','Membuat halaman login dan validasi dengan PHP dan MySQL.','50%'),
(2,1,'2026-03-10','Pengujian aplikasi','Melakukan pengujian fungsional dan memperbaiki bug.','100%'),
(3,2,'2026-02-12','Instalasi jaringan LAN','Memasang kabel UTP dan mengonfigurasi switch kantor.','60%'),
(4,2,'2026-03-12','Konfigurasi router','Konfigurasi VLAN dan hak akses internet.','100%'),
(5,3,'2026-02-15','Pembuatan konten','Membuat poster digital dan mengarsipkan dokumen.','80%');

INSERT INTO `penilaian` (`id_penilaian`, `id_pengajuan`, `id_pengguna`, `nilai`, `catatan`, `tanggal_penilaian`) VALUES (1,1,4,88.50,'Disiplin dan hasil kerja sangat baik.','2026-03-20'),
(2,2,4,85.00,'Cepat belajar, perlu meningkatkan dokumentasi.','2026-03-21'),
(3,3,5,90.25,'Komunikasi baik dan kreatif.','2026-03-22'),
(4,6,4,92.00,'Kerja tim sangat baik dan inisiatif tinggi.','2025-03-20'),
(5,7,4,84.50,'Cukup baik, manajemen waktu perlu ditingkatkan.','2025-03-20'),
(6,8,5,88.00,'Kreatif dan rapi dalam dokumentasi.','2025-03-21'),
(7,9,5,86.75,'Teliti dan cepat belajar.','2025-03-21'),
(8,10,5,90.00,'Komunikatif dan bertanggung jawab.','2025-03-22');

INSERT INTO `pengalaman_ulasan` (`id_pengalaman_ulasan`, `id_pengguna`, `id_tempat`, `judul`, `isi_pengalaman`, `rating`, `komentar`, `tanggal_dibuat`) VALUES (1,6,1,'Belajar Kerja Tim di Perusahaan Software','Selama PKL saya belajar Git, code review, dan bekerja dalam tim.',5,'Pembimbing ramah dan banyak ilmu baru.','2025-08-15'),
(2,7,2,'Tips Lolos Seleksi PKL','Siapkan portofolio, surat lamaran, dan latihan wawancara sebelum mendaftar.',4,'Fasilitas baik, jam kerja cukup padat.','2025-09-05'),
(3,6,3,'Mengelola Waktu Saat PKL','Buat jadwal harian dan laporkan progres secara rutin kepada pembimbing.',3,'Tugas kurang bervariasi, tetapi suasana nyaman.','2025-10-10'),
(4,7,3,'Pengalaman Magang di Kominfo','Saya dilatih membuat konten digital dan mengelola arsip dokumen kantor.',NULL,NULL,'2025-11-01');

INSERT INTO `notifikasi` (`id_notifikasi`, `id_pengguna`, `id_pengajuan`, `judul`, `pesan`, `tanggal_notifikasi`, `status_baca`) VALUES (1,1,1,'Pengajuan Diterima','Pengajuan PKL Anda di PT Teknologi Nusantara diterima.','2026-01-08','sudah'),
(2,1,4,'Pengajuan Ditolak','Pengajuan PKL Anda di Studio Kreatif Pixel ditolak.','2026-01-05','sudah'),
(3,2,5,'Pengajuan Menunggu','Pengajuan Anda di Bank Daerah sedang diproses.','2026-11-02','belum'),
(4,4,5,'Pengajuan Baru','Ada pengajuan PKL baru yang perlu diverifikasi.','2026-11-02','belum'),
(5,3,NULL,'Pengumuman Umum','Jadwal pembekalan PKL akan diumumkan minggu depan.','2026-11-05','belum');
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


SET FOREIGN_KEY_CHECKS = 1;
