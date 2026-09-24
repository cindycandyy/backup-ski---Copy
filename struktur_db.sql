-- MySQL dump 10.13  Distrib 8.0.46, for Linux (x86_64)
--
-- Host: localhost    Database: db_pak
-- ------------------------------------------------------
-- Server version	8.0.46

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `atasan_karyawan`
--

DROP TABLE IF EXISTS `atasan_karyawan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `atasan_karyawan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `atasan_nik` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `karyawan_nik` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `periode` year NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_atasan_karyawan_karyawan_periode` (`karyawan_nik`,`periode`),
  KEY `atasan_karyawan_atasan_nik_index` (`atasan_nik`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `boundary_indicator`
--

DROP TABLE IF EXISTS `boundary_indicator`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `boundary_indicator` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reward_punishment` enum('Reward','Punishment','Reward & Punishment') COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `urutan` int unsigned NOT NULL DEFAULT '0',
  `is_aktif` enum('y','n') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'y' COMMENT 'ikut konvensi kolom aktif sistem lama (pegawai2.aktif)',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `boundary_indicator_karyawan`
--

DROP TABLE IF EXISTS `boundary_indicator_karyawan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `boundary_indicator_karyawan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `boundary_indicator_id` bigint unsigned NOT NULL,
  `karyawan_id` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'nik',
  `periode` year NOT NULL,
  `status` enum('Terpenuhi','Tidak Terpenuhi','Belum Dinilai') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Belum Dinilai',
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `updated_by` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bik` (`boundary_indicator_id`,`karyawan_id`,`periode`),
  CONSTRAINT `boundary_indicator_karyawan_boundary_indicator_id_foreign` FOREIGN KEY (`boundary_indicator_id`) REFERENCES `boundary_indicator` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `departemen`
--

DROP TABLE IF EXISTS `departemen`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `departemen` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `direktorat_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `departemen_direktorat_id_foreign` (`direktorat_id`),
  CONSTRAINT `departemen_direktorat_id_foreign` FOREIGN KEY (`direktorat_id`) REFERENCES `direktorat` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `direktorat`
--

DROP TABLE IF EXISTS `direktorat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `direktorat` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hasil_penilaian_ski`
--

DROP TABLE IF EXISTS `hasil_penilaian_ski`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hasil_penilaian_ski` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nik` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'nik pegawai yang dinilai',
  `periode` year NOT NULL,
  `quarter` enum('Q1','Q2','Q3','Q4') COLLATE utf8mb4_unicode_ci NOT NULL,
  `soal_ski_id` bigint unsigned NOT NULL,
  `nikpenilai` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'snapshot siapa penilainya saat agregat dibuat',
  `bobot` tinyint unsigned NOT NULL COMMENT 'snapshot nilai jawaban final, setelah koreksi SDM jika ada',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hasil_penilaian_ski_soal` (`nik`,`periode`,`quarter`,`soal_ski_id`),
  KEY `hasil_penilaian_ski_soal_ski_id_foreign` (`soal_ski_id`),
  CONSTRAINT `hasil_penilaian_ski_soal_ski_id_foreign` FOREIGN KEY (`soal_ski_id`) REFERENCES `soal_ski` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hasil_penilaian_soft_comp`
--

DROP TABLE IF EXISTS `hasil_penilaian_soft_comp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hasil_penilaian_soft_comp` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nik` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'nik pegawai yang dinilai',
  `periode` year NOT NULL,
  `soal_soft_comp_id` bigint unsigned NOT NULL,
  `rerata_soal` decimal(4,2) NOT NULL COMMENT 'rata-rata tanpa outlier dari semua penilai utk soal ini',
  `kkj_soal` decimal(4,2) NOT NULL COMMENT 'min(4, rerata_soal/std*4)',
  `std` tinyint unsigned NOT NULL COMMENT 'snapshot std jabatan saat agregasi',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hasil_penilaian_sc_soal` (`nik`,`periode`,`soal_soft_comp_id`),
  KEY `hasil_penilaian_soft_comp_soal_soft_comp_id_foreign` (`soal_soft_comp_id`),
  CONSTRAINT `hasil_penilaian_soft_comp_soal_soft_comp_id_foreign` FOREIGN KEY (`soal_soft_comp_id`) REFERENCES `soal_soft_comp` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `jabatan`
--

DROP TABLE IF EXISTS `jabatan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jabatan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `departemen_id` bigint unsigned NOT NULL,
  `kode` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `urutan` int unsigned NOT NULL COMMENT 'Jenjang senioritas dalam departemen: 1 = tertinggi',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `jabatan_departemen_id_kode_unique` (`departemen_id`,`kode`),
  CONSTRAINT `jabatan_departemen_id_foreign` FOREIGN KEY (`departemen_id`) REFERENCES `departemen` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `jawaban_hard_comp`
--

DROP TABLE IF EXISTS `jawaban_hard_comp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jawaban_hard_comp` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `soal_hard_comp_id` bigint unsigned NOT NULL,
  `jawaban` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `nilai` tinyint unsigned NOT NULL DEFAULT '0' COMMENT 'poin yang didapat kalau pilihan ini dipilih; 0 = salah',
  `nourut` tinyint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_jawaban_hard_comp_nourut` (`soal_hard_comp_id`,`nourut`),
  CONSTRAINT `jawaban_hard_comp_soal_hard_comp_id_foreign` FOREIGN KEY (`soal_hard_comp_id`) REFERENCES `soal_hard_comp` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `jawaban_sesi_hard`
--

DROP TABLE IF EXISTS `jawaban_sesi_hard`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jawaban_sesi_hard` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `sesi_ujian_hard_id` bigint unsigned NOT NULL,
  `soal_hard_comp_id` bigint unsigned NOT NULL,
  `jawaban_hard_comp_id` bigint unsigned NOT NULL,
  `nilai` tinyint unsigned NOT NULL COMMENT 'snapshot jawaban_hard_comp.nilai saat menjawab',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_jawaban_sesi_hard_soal` (`sesi_ujian_hard_id`,`soal_hard_comp_id`),
  KEY `jawaban_sesi_hard_soal_hard_comp_id_foreign` (`soal_hard_comp_id`),
  KEY `jawaban_sesi_hard_jawaban_hard_comp_id_foreign` (`jawaban_hard_comp_id`),
  CONSTRAINT `jawaban_sesi_hard_jawaban_hard_comp_id_foreign` FOREIGN KEY (`jawaban_hard_comp_id`) REFERENCES `jawaban_hard_comp` (`id`),
  CONSTRAINT `jawaban_sesi_hard_sesi_ujian_hard_id_foreign` FOREIGN KEY (`sesi_ujian_hard_id`) REFERENCES `sesi_ujian_hard` (`id`) ON DELETE CASCADE,
  CONSTRAINT `jawaban_sesi_hard_soal_hard_comp_id_foreign` FOREIGN KEY (`soal_hard_comp_id`) REFERENCES `soal_hard_comp` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `jawaban_ski`
--

DROP TABLE IF EXISTS `jawaban_ski`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jawaban_ski` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `soal_ski_id` bigint unsigned NOT NULL,
  `jawaban` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `bobot` tinyint unsigned NOT NULL COMMENT 'skala 1-4',
  `nourut` tinyint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `jawaban_ski_soal_ski_id_bobot_unique` (`soal_ski_id`,`bobot`),
  CONSTRAINT `jawaban_ski_soal_ski_id_foreign` FOREIGN KEY (`soal_ski_id`) REFERENCES `soal_ski` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `jawaban_soft_comp`
--

DROP TABLE IF EXISTS `jawaban_soft_comp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jawaban_soft_comp` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `soal_soft_comp_id` bigint unsigned NOT NULL,
  `jawaban` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `bobot` tinyint unsigned NOT NULL COMMENT 'skala 1-4, dipakai sebagai nilai mentah saat skoring',
  `nourut` tinyint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_jawaban_soft_comp_bobot` (`soal_soft_comp_id`,`bobot`),
  CONSTRAINT `jawaban_soft_comp_soal_soft_comp_id_foreign` FOREIGN KEY (`soal_soft_comp_id`) REFERENCES `soal_soft_comp` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `kenal_karyawan`
--

DROP TABLE IF EXISTS `kenal_karyawan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `kenal_karyawan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nik_a` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nik_b` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kenal_karyawan_nik_a_nik_b_unique` (`nik_a`,`nik_b`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `kpi_capaian_dokumen`
--

DROP TABLE IF EXISTS `kpi_capaian_dokumen`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `kpi_capaian_dokumen` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `kpi_capaian_kuartal_id` bigint unsigned NOT NULL,
  `nama_file` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `urutan` tinyint unsigned NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `kpi_capaian_dokumen_kpi_capaian_kuartal_id_foreign` (`kpi_capaian_kuartal_id`),
  CONSTRAINT `kpi_capaian_dokumen_kpi_capaian_kuartal_id_foreign` FOREIGN KEY (`kpi_capaian_kuartal_id`) REFERENCES `kpi_capaian_kuartal` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `kpi_capaian_kuartal`
--

DROP TABLE IF EXISTS `kpi_capaian_kuartal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `kpi_capaian_kuartal` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `kpi_individu_id` bigint unsigned NOT NULL,
  `kuartal` enum('Q1','Q2','Q3','Q4') COLLATE utf8mb4_unicode_ci NOT NULL,
  `bulan` tinyint unsigned DEFAULT NULL COMMENT '1-12, hanya diisi untuk KPI frekuensi=Monthly, NULL untuk kuartal/tahunan/semesteran',
  `tahun` year NOT NULL,
  `persentase_capaian` decimal(5,2) DEFAULT NULL COMMENT '0.00 - 100.00, NULL = belum diisi',
  `klaim_skor` tinyint unsigned DEFAULT NULL COMMENT '1-4, skor yang diklaim karyawan sendiri saat submit',
  `catatan_karyawan` text COLLATE utf8mb4_unicode_ci,
  `status_penilaian` enum('belum_dinilai','menunggu_atasan_1','dikembalikan','menunggu_atasan_2','menunggu_admin','disetujui') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'belum_dinilai',
  `skor_final` tinyint unsigned DEFAULT NULL COMMENT '1-4, ditetapkan atasan langsung (B) saat acc -- ini yang resmi dipakai',
  `dinilai_oleh` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'nik atasan langsung (B)',
  `disetujui_oleh` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'nik atasan dari atasan (C)',
  `catatan_atasan_2` text COLLATE utf8mb4_unicode_ci COMMENT 'catatan wajib atasan C saat approve capaian',
  `catatan_pengembalian` text COLLATE utf8mb4_unicode_ci,
  `dikembalikan_oleh` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dokumen_pendukung` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'nama file di storage fileKpiIndividu/, opsional',
  `tanggal_upload` datetime DEFAULT NULL,
  `diupload_oleh` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'nik pengupload, untuk audit trail',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kpi_kuartal_tahun_bulan` (`kpi_individu_id`,`kuartal`,`tahun`,`bulan`),
  KEY `kpi_capaian_kuartal_status_penilaian_index` (`status_penilaian`),
  CONSTRAINT `kpi_capaian_kuartal_kpi_individu_id_foreign` FOREIGN KEY (`kpi_individu_id`) REFERENCES `kpi_individu` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `kpi_individu`
--

DROP TABLE IF EXISTS `kpi_individu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `kpi_individu` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `karyawan_id` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'nik, FK logis ke pegawai.nik (no hard FK, ikut konvensi sistem lama)',
  `no_urut` int unsigned NOT NULL DEFAULT '0',
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sub` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'sub-kategori/label tambahan',
  `tipe_kpi` enum('Teknis Unit Kerja','Teknis Individu','Kepemimpinan') COLLATE utf8mb4_unicode_ci NOT NULL,
  `target` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'deskripsi target, bebas teks',
  `bobot` decimal(5,2) NOT NULL DEFAULT '0.00' COMMENT 'persen, 0-100',
  `polaritas` enum('Minimize','Maximize') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Maximize',
  `tipe_cascade` enum('Parent Cascading','Direct','Cascading') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Direct',
  `tipe_target_bulanan` enum('Take Last Known','Akumulasi','Rata-rata') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Take Last Known',
  `frekuensi` enum('Yearly','Monthly','Quarterly','Semesteran') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Quarterly',
  `definisi` text COLLATE utf8mb4_unicode_ci,
  `tujuan_kpi` text COLLATE utf8mb4_unicode_ci,
  `tipe_validitas` enum('ACTIVITY','DOKUMEN','SISTEM') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'DOKUMEN',
  `formula_penilaian` text COLLATE utf8mb4_unicode_ci,
  `kriteria_skor_4` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kriteria_skor_3` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kriteria_skor_2` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kriteria_skor_1` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `status_approval` enum('draft','menunggu_atasan','menunggu_atasan_2','menunggu_admin','aktif','ditolak') COLLATE utf8mb4_unicode_ci DEFAULT 'aktif',
  `skor_atasan` tinyint unsigned DEFAULT NULL COMMENT '1-4, penilaian kelayakan target oleh atasan saat approve/reject',
  `skor_atasan_2` tinyint unsigned DEFAULT NULL COMMENT '1-4, penilaian kelayakan target oleh atasan dari atasan (C) saat approve',
  `disetujui_atasan_2_oleh` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'nik atasan C yang approve, audit trail',
  `catatan_atasan_2` text COLLATE utf8mb4_unicode_ci COMMENT 'catatan wajib atasan C saat approve per-orang',
  `catatan_penolakan` text COLLATE utf8mb4_unicode_ci,
  `ditolak_oleh` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'nik penolak',
  `periode` year NOT NULL COMMENT 'tahun periode KPI',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `kpi_individu_karyawan_id_periode_index` (`karyawan_id`,`periode`),
  KEY `kpi_individu_status_index` (`status`),
  KEY `kpi_individu_status_approval_index` (`status_approval`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `kpi_punishment_reward`
--

DROP TABLE IF EXISTS `kpi_punishment_reward`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `kpi_punishment_reward` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `karyawan_id` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'nik; NULL = berlaku ke semua karyawan (no hard FK, ikut konvensi sistem lama)',
  `periode` year NOT NULL COMMENT 'tahun periode KPI',
  `tipe` enum('punishment','reward') COLLATE utf8mb4_unicode_ci NOT NULL,
  `persen` tinyint unsigned NOT NULL DEFAULT '10' COMMENT 'poin persen pencapaian KPI yang dikurangi/ditambah',
  `alasan` text COLLATE utf8mb4_unicode_ci,
  `diberikan_oleh` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'nik admin yang memberikan',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kpi_punishment_reward_karyawan_id_periode_unique` (`karyawan_id`,`periode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `kpi_riwayat_approval`
--

DROP TABLE IF EXISTS `kpi_riwayat_approval`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `kpi_riwayat_approval` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `kpi_individu_id` bigint unsigned DEFAULT NULL,
  `kpi_capaian_kuartal_id` bigint unsigned DEFAULT NULL,
  `fase` enum('target_kpi','capaian') COLLATE utf8mb4_unicode_ci NOT NULL,
  `aksi` enum('approve','reject','kembalikan') COLLATE utf8mb4_unicode_ci NOT NULL,
  `tingkat` enum('atasan_1','atasan_2','admin') COLLATE utf8mb4_unicode_ci NOT NULL,
  `oleh` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `kpi_riwayat_approval_kpi_individu_id_foreign` (`kpi_individu_id`),
  KEY `kpi_riwayat_approval_kpi_capaian_kuartal_id_foreign` (`kpi_capaian_kuartal_id`),
  CONSTRAINT `kpi_riwayat_approval_kpi_capaian_kuartal_id_foreign` FOREIGN KEY (`kpi_capaian_kuartal_id`) REFERENCES `kpi_capaian_kuartal` (`id`) ON DELETE CASCADE,
  CONSTRAINT `kpi_riwayat_approval_kpi_individu_id_foreign` FOREIGN KEY (`kpi_individu_id`) REFERENCES `kpi_individu` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `menilai_ski`
--

DROP TABLE IF EXISTS `menilai_ski`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `menilai_ski` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nikmenilai` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'nik pegawai yang DINILAI',
  `penilai` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'nik penilai ke-1',
  `approver` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'nik penilai ke-2 / atasan, opsional',
  `periode` year NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_menilai_ski_nik_periode` (`nikmenilai`,`periode`),
  KEY `menilai_ski_penilai_index` (`penilai`),
  KEY `menilai_ski_approver_index` (`approver`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `penilai_soft_comp`
--

DROP TABLE IF EXISTS `penilai_soft_comp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `penilai_soft_comp` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nik` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `periode` smallint unsigned NOT NULL,
  `penilai_1` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `penilai_2` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `penilai_3` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `penilai_4` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `penilai_5` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `penilai_6` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `penilai_7` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `penilai_8` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `penilai_soft_comp_nik_periode_unique` (`nik`,`periode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `penilaian_detail_ski`
--

DROP TABLE IF EXISTS `penilaian_detail_ski`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `penilaian_detail_ski` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `penilaian_ski_id` bigint unsigned NOT NULL,
  `soal_ski_id` bigint unsigned NOT NULL,
  `jawaban_ski_id` bigint unsigned NOT NULL,
  `bobot` tinyint unsigned NOT NULL COMMENT 'snapshot jawaban_ski.bobot saat submit, bukan live-join',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_penilaian_detail_sesi_soal` (`penilaian_ski_id`,`soal_ski_id`),
  KEY `penilaian_detail_ski_soal_ski_id_foreign` (`soal_ski_id`),
  KEY `penilaian_detail_ski_jawaban_ski_id_foreign` (`jawaban_ski_id`),
  CONSTRAINT `penilaian_detail_ski_jawaban_ski_id_foreign` FOREIGN KEY (`jawaban_ski_id`) REFERENCES `jawaban_ski` (`id`),
  CONSTRAINT `penilaian_detail_ski_penilaian_ski_id_foreign` FOREIGN KEY (`penilaian_ski_id`) REFERENCES `penilaian_ski` (`idpenilaian`) ON DELETE CASCADE,
  CONSTRAINT `penilaian_detail_ski_soal_ski_id_foreign` FOREIGN KEY (`soal_ski_id`) REFERENCES `soal_ski` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `penilaian_detail_soft_comp`
--

DROP TABLE IF EXISTS `penilaian_detail_soft_comp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `penilaian_detail_soft_comp` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `penilaian_soft_comp_id` bigint unsigned NOT NULL,
  `soal_soft_comp_id` bigint unsigned NOT NULL,
  `jawaban_soft_comp_id` bigint unsigned NOT NULL,
  `bobot` tinyint unsigned NOT NULL COMMENT 'snapshot jawaban_soft_comp.bobot saat submit, bukan live-join',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_penilaian_detail_sc_sesi_soal` (`penilaian_soft_comp_id`,`soal_soft_comp_id`),
  KEY `penilaian_detail_soft_comp_soal_soft_comp_id_foreign` (`soal_soft_comp_id`),
  KEY `penilaian_detail_soft_comp_jawaban_soft_comp_id_foreign` (`jawaban_soft_comp_id`),
  CONSTRAINT `penilaian_detail_soft_comp_jawaban_soft_comp_id_foreign` FOREIGN KEY (`jawaban_soft_comp_id`) REFERENCES `jawaban_soft_comp` (`id`),
  CONSTRAINT `penilaian_detail_soft_comp_penilaian_soft_comp_id_foreign` FOREIGN KEY (`penilaian_soft_comp_id`) REFERENCES `penilaian_soft_comp` (`idpenilaian`) ON DELETE CASCADE,
  CONSTRAINT `penilaian_detail_soft_comp_soal_soft_comp_id_foreign` FOREIGN KEY (`soal_soft_comp_id`) REFERENCES `soal_soft_comp` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `penilaian_ski`
--

DROP TABLE IF EXISTS `penilaian_ski`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `penilaian_ski` (
  `idpenilaian` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nikpenilai` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'nik yang login & melakukan penilaian',
  `nik` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'nik pegawai yang dinilai',
  `tgl` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` enum('proses','selesai') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'proses',
  `periode` year NOT NULL,
  `quarter` enum('Q1','Q2','Q3','Q4') COLLATE utf8mb4_unicode_ci NOT NULL,
  `tersimpan` enum('y','n') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'n' COMMENT 'y = submit final, tidak bisa diedit lagi lewat alur normal',
  `verifikasi` enum('y','n') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'n' COMMENT 'disiapkan utk Irisan 4b (Verifikasi SDM)',
  `verifikator` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tgl_verifikasi` datetime DEFAULT NULL,
  `catatan_pengembalian` text COLLATE utf8mb4_unicode_ci,
  `dikembalikan_oleh` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`idpenilaian`),
  UNIQUE KEY `uq_penilaian_ski_sesi` (`nikpenilai`,`nik`,`periode`,`quarter`),
  KEY `penilaian_ski_nik_periode_quarter_index` (`nik`,`periode`,`quarter`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `penilaian_soft_comp`
--

DROP TABLE IF EXISTS `penilaian_soft_comp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `penilaian_soft_comp` (
  `idpenilaian` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nikpenilai` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'nik yang login & melakukan penilaian',
  `nik` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'nik pegawai yang dinilai',
  `tgl` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` enum('proses','selesai') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'proses',
  `periode` year NOT NULL,
  `tersimpan` enum('y','n') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'n' COMMENT 'y = submit final, tidak bisa diedit lagi lewat alur normal',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`idpenilaian`),
  UNIQUE KEY `uq_penilaian_soft_comp_sesi` (`nikpenilai`,`nik`,`periode`),
  KEY `penilaian_soft_comp_nik_periode_index` (`nik`,`periode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `permintaan_waktu_hard`
--

DROP TABLE IF EXISTS `permintaan_waktu_hard`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permintaan_waktu_hard` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nik` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'nik pegawai yang mengajukan',
  `tanggal` date NOT NULL COMMENT 'tanggal tunggal yang diminta, bukan rentang',
  `jam_mulai` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jam_selesai` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alasan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('menunggu','disetujui','ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `catatan_admin` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'wajib diisi saat reject, opsional saat approve',
  `diproses_oleh` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'nik admin yang approve/reject',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_permintaan_waktu_hard_nik_tanggal` (`nik`,`tanggal`),
  KEY `permintaan_waktu_hard_status_tanggal_index` (`status`,`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sesi_ujian_hard`
--

DROP TABLE IF EXISTS `sesi_ujian_hard`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sesi_ujian_hard` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nik` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'nik pegawai yang mengerjakan',
  `tipe_hard_comp_id` bigint unsigned NOT NULL,
  `periode` year NOT NULL,
  `waktu_mulai` datetime NOT NULL,
  `waktu_akhir` datetime NOT NULL COMMENT 'batas waktu; waktu_mulai + durasi ujian',
  `status` enum('proses','disimpan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'proses' COMMENT 'disimpan = sudah submit final, nilainya ikut dihitung',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sesi_ujian_hard` (`nik`,`tipe_hard_comp_id`,`periode`),
  KEY `sesi_ujian_hard_tipe_hard_comp_id_foreign` (`tipe_hard_comp_id`),
  KEY `sesi_ujian_hard_periode_status_index` (`periode`,`status`),
  CONSTRAINT `sesi_ujian_hard_tipe_hard_comp_id_foreign` FOREIGN KEY (`tipe_hard_comp_id`) REFERENCES `tipe_hard_comp` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ski_evidence`
--

DROP TABLE IF EXISTS `ski_evidence`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ski_evidence` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `soal_ski_id` bigint unsigned NOT NULL,
  `nik` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'diisi utk Target Kinerja (evidence per-orang); NULL utk Target Wajib (shared per soal+periode, port dari jawab_ski_kewajiban lama yg tidak punya kolom nik)',
  `periode` year NOT NULL,
  `nama_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'nama evidence yg diinput user, port dari jawab_ski_pegawai.nama_file',
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'nama file fisik di storage (disk public)',
  `uploaded_by` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'nik yang melakukan upload, untuk audit trail',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ski_evidence_soal_ski_id_nik_periode_index` (`soal_ski_id`,`nik`,`periode`),
  CONSTRAINT `ski_evidence_soal_ski_id_foreign` FOREIGN KEY (`soal_ski_id`) REFERENCES `soal_ski` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `soal_hard_comp`
--

DROP TABLE IF EXISTS `soal_hard_comp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `soal_hard_comp` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tipe_hard_comp_id` bigint unsigned NOT NULL,
  `no_soal` smallint unsigned NOT NULL COMMENT 'nomor urut tampil dalam satu tipe',
  `soal` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT '1' COMMENT 'soal nonaktif tidak ikut diujikan, tapi riwayat nilainya tetap utuh',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `soal_hard_comp_tipe_hard_comp_id_index` (`tipe_hard_comp_id`),
  CONSTRAINT `soal_hard_comp_tipe_hard_comp_id_foreign` FOREIGN KEY (`tipe_hard_comp_id`) REFERENCES `tipe_hard_comp` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `soal_ski`
--

DROP TABLE IF EXISTS `soal_ski`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `soal_ski` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `periode` year NOT NULL,
  `soal` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipe_ski_id` bigint unsigned NOT NULL,
  `iddep` int unsigned DEFAULT NULL COMMENT 'FK logis ke departemen2.iddep di sistem lama, tabel departemen belum dimigrasi (ditunda ke Fase 5)',
  `nik` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'nik pegawai pemilik soal ini, kosong jika soal umum',
  `jabatan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `soal_ski_tipe_ski_id_foreign` (`tipe_ski_id`),
  KEY `soal_ski_periode_iddep_index` (`periode`,`iddep`),
  KEY `soal_ski_nik_index` (`nik`),
  CONSTRAINT `soal_ski_tipe_ski_id_foreign` FOREIGN KEY (`tipe_ski_id`) REFERENCES `tipe_ski` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `soal_soft_comp`
--

DROP TABLE IF EXISTS `soal_soft_comp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `soal_soft_comp` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tipe_soft_comp_id` bigint unsigned NOT NULL,
  `kompetensi` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'nama singkat kompetensi, tampil di tabel Standar KKJ',
  `deskripsi` text COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'teks pertanyaan lengkap yang dibaca penilai',
  `urutan` smallint unsigned NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `soal_soft_comp_tipe_soft_comp_id_index` (`tipe_soft_comp_id`),
  CONSTRAINT `soal_soft_comp_tipe_soft_comp_id_foreign` FOREIGN KEY (`tipe_soft_comp_id`) REFERENCES `tipe_soft_comp` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `standar_soft_comp`
--

DROP TABLE IF EXISTS `standar_soft_comp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `standar_soft_comp` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `soal_soft_comp_id` bigint unsigned NOT NULL,
  `jabatan_id` bigint unsigned NOT NULL,
  `std` tinyint unsigned NOT NULL DEFAULT '0' COMMENT 'nilai standar 1-5; 0 = tidak berlaku utk jabatan ini',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_standar_soft_comp` (`soal_soft_comp_id`,`jabatan_id`),
  KEY `standar_soft_comp_jabatan_id_index` (`jabatan_id`),
  CONSTRAINT `standar_soft_comp_jabatan_id_foreign` FOREIGN KEY (`jabatan_id`) REFERENCES `jabatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `standar_soft_comp_soal_soft_comp_id_foreign` FOREIGN KEY (`soal_soft_comp_id`) REFERENCES `soal_soft_comp` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `standarpeg_ski`
--

DROP TABLE IF EXISTS `standarpeg_ski`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `standarpeg_ski` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `soal_ski_id` bigint unsigned NOT NULL,
  `nik` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_jabatan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `periode` year NOT NULL,
  `iddep` int unsigned DEFAULT NULL,
  `app` enum('y','n') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'n' COMMENT 'status approval atasan',
  `penjelasan` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_standarpeg_ski` (`soal_ski_id`,`iddep`,`nik`),
  KEY `standarpeg_ski_nik_periode_index` (`nik`,`periode`),
  CONSTRAINT `standarpeg_ski_soal_ski_id_foreign` FOREIGN KEY (`soal_ski_id`) REFERENCES `soal_ski` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tipe_hard_comp`
--

DROP TABLE IF EXISTS `tipe_hard_comp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tipe_hard_comp` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `urutan` tinyint unsigned NOT NULL DEFAULT '1' COMMENT 'urutan tampil tab/kategori',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tipe_ski`
--

DROP TABLE IF EXISTS `tipe_ski`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tipe_ski` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tipe` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tipe_soft_comp`
--

DROP TABLE IF EXISTS `tipe_soft_comp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tipe_soft_comp` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `urutan` tinyint unsigned NOT NULL DEFAULT '1' COMMENT 'urutan tampil tab/kategori',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nik` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jabatan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'role generik: MANAGER/KABAG/KASI/KARU/PELAKSANA/DIREKTUR, dari jabatan2.jabat di sistem lama',
  `departemen` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `iddep` int unsigned DEFAULT NULL,
  `departemen_id` bigint unsigned DEFAULT NULL,
  `jabatan_id` bigint unsigned DEFAULT NULL,
  `akses` enum('admin','user','ver','atasan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_migrated` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'true setelah re-hash dari md5() lama ke Hash::make()',
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_nik_unique` (`nik`),
  KEY `users_departemen_id_foreign` (`departemen_id`),
  KEY `users_jabatan_id_foreign` (`jabatan_id`),
  CONSTRAINT `users_departemen_id_foreign` FOREIGN KEY (`departemen_id`) REFERENCES `departemen` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_jabatan_id_foreign` FOREIGN KEY (`jabatan_id`) REFERENCES `jabatan` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-09-24  3:17:49
