-- Skema baru untuk fitur "SKI Karyawan" (KPI Individu).
-- Terpisah total dari skema SKI lama (soal_ski2, standarpeg_ski2, dst) -- tidak ada FK ke tabel lama.
-- Jalankan sekali secara manual di DB dev/staging/produksi (project ini tidak punya migration tool).

CREATE TABLE kpi_individu (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  karyawan_id VARCHAR(20) NOT NULL COMMENT 'nik, FK logis ke pegawai2.nik (no hard FK, ikut konvensi existing)',
  no_urut INT NOT NULL DEFAULT 0,
  nama VARCHAR(255) NOT NULL,
  sub VARCHAR(255) NULL COMMENT 'sub-kategori/label tambahan',
  tipe_kpi ENUM('Teknis Unit Kerja','Teknis Individu','Kepemimpinan') NOT NULL,
  target VARCHAR(255) NULL COMMENT 'deskripsi target, bebas teks',
  bobot DECIMAL(5,2) NOT NULL DEFAULT 0 COMMENT 'persen, 0-100',
  polaritas ENUM('Minimize','Maximize') NOT NULL DEFAULT 'Maximize',
  tipe_cascade ENUM('Parent Cascading','Direct','Cascading') NOT NULL DEFAULT 'Direct',
  tipe_target_bulanan ENUM('Take Last Known','Akumulasi','Rata-rata') NOT NULL DEFAULT 'Take Last Known',
  frekuensi ENUM('Yearly','Monthly','Quarterly','Semesteran') NOT NULL DEFAULT 'Quarterly',
  definisi TEXT NULL,
  tujuan_kpi TEXT NULL,
  tipe_validitas ENUM('ACTIVITY','DOKUMEN','SISTEM') NOT NULL DEFAULT 'DOKUMEN',
  formula_penilaian TEXT NULL,
  status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  periode YEAR NOT NULL COMMENT 'tahun periode KPI',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_karyawan_periode (karyawan_id, periode),
  KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kpi_capaian_kuartal (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kpi_individu_id INT UNSIGNED NOT NULL,
  kuartal ENUM('Q1','Q2','Q3','Q4') NOT NULL,
  tahun YEAR NOT NULL,
  persentase_capaian DECIMAL(5,2) NULL COMMENT '0.00 - 100.00, NULL = belum diisi',
  dokumen_pendukung VARCHAR(255) NULL COMMENT 'nama file di folder fileKpiIndividu/, opsional',
  tanggal_upload DATETIME NULL,
  diupload_oleh VARCHAR(20) NULL COMMENT 'nik pengupload, untuk audit trail',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kpi_kuartal_tahun (kpi_individu_id, kuartal, tahun),
  CONSTRAINT fk_kck_kpi FOREIGN KEY (kpi_individu_id) REFERENCES kpi_individu(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE boundary_indicator (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama VARCHAR(255) NOT NULL,
  reward_punishment ENUM('Reward','Punishment','Reward & Punishment') NOT NULL,
  keterangan TEXT NULL,
  urutan INT NOT NULL DEFAULT 0,
  is_aktif ENUM('y','n') NOT NULL DEFAULT 'y' COMMENT 'ikut konvensi kolom aktif existing (pegawai2.aktif)',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- status/pencapaian indikator per karyawan per periode (master indikator tetap global)
CREATE TABLE boundary_indicator_karyawan (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  boundary_indicator_id INT UNSIGNED NOT NULL,
  karyawan_id VARCHAR(20) NOT NULL COMMENT 'nik',
  periode YEAR NOT NULL,
  status ENUM('Terpenuhi','Tidak Terpenuhi','Belum Dinilai') NOT NULL DEFAULT 'Belum Dinilai',
  catatan TEXT NULL,
  updated_by VARCHAR(20) NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_bik (boundary_indicator_id, karyawan_id, periode),
  CONSTRAINT fk_bik_indicator FOREIGN KEY (boundary_indicator_id) REFERENCES boundary_indicator(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
