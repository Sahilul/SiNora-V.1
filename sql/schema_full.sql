
-- Full schema adapted from rancangan SiNora

-- 1) guru
CREATE TABLE IF NOT EXISTS `guru` (
  `guru_id` INT PRIMARY KEY AUTO_INCREMENT,
  `nip` VARCHAR(30) UNIQUE,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `gelar_depan` VARCHAR(20),
  `gelar_belakang` VARCHAR(50),
  `jabatan` VARCHAR(100),
  `mata_pelajaran` VARCHAR(100),
  `no_hp` VARCHAR(20),
  `email` VARCHAR(100),
  `foto` VARCHAR(255),
  `jenis_kelamin` ENUM('L','P'),
  `status` ENUM('aktif','nonaktif','pensiun') DEFAULT 'aktif',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2) users
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` INT PRIMARY KEY AUTO_INCREMENT,
  `username` VARCHAR(50) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100),
  `no_hp` VARCHAR(20),
  `foto_profil` VARCHAR(255),
  `role` ENUM('admin','notulis') DEFAULT 'notulis',
  `guru_id` INT,
  `status` ENUM('aktif','nonaktif') DEFAULT 'aktif',
  `last_login` DATETIME,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_users_guru` FOREIGN KEY (`guru_id`) REFERENCES `guru`(`guru_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3) setting_madrasah
CREATE TABLE IF NOT EXISTS `setting_madrasah` (
  `setting_id` INT PRIMARY KEY AUTO_INCREMENT,
  `nama_madrasah` VARCHAR(200) NOT NULL,
  `nsm` VARCHAR(50),
  `npsn` VARCHAR(50),
  `alamat` TEXT NOT NULL,
  `kelurahan` VARCHAR(100),
  `kecamatan` VARCHAR(100),
  `kota` VARCHAR(100),
  `provinsi` VARCHAR(100),
  `kode_pos` VARCHAR(10),
  `telepon` VARCHAR(20),
  `email` VARCHAR(100),
  `website` VARCHAR(100),
  `kepala_madrasah` VARCHAR(100) NOT NULL,
  `nip_kepala` VARCHAR(30),
  `logo` VARCHAR(255),
  `kop_surat` VARCHAR(255),
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT,
  CONSTRAINT `fk_setting_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users`(`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4) rapat
CREATE TABLE IF NOT EXISTS `rapat` (
  `rapat_id` INT PRIMARY KEY AUTO_INCREMENT,
  `kode_rapat` VARCHAR(50) UNIQUE,
  `judul` VARCHAR(200) NOT NULL,
  `jenis_rapat` VARCHAR(50),
  `tanggal_mulai` DATETIME NOT NULL,
  `tanggal_selesai` DATETIME,
  `tempat` VARCHAR(100) NOT NULL,
  `pimpinan_rapat_id` INT,
  `notulis_id` INT NOT NULL,
  `pembukaan` TEXT,
  `pembahasan` TEXT,
  `hasil_keputusan` TEXT,
  `status` ENUM('draft','selesai') DEFAULT 'draft',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_rapat_pimpinan` FOREIGN KEY (`pimpinan_rapat_id`) REFERENCES `guru`(`guru_id`),
  CONSTRAINT `fk_rapat_notulis` FOREIGN KEY (`notulis_id`) REFERENCES `users`(`user_id`),
  CONSTRAINT `fk_rapat_created_by` FOREIGN KEY (`created_by`) REFERENCES `users`(`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5) kehadiran
CREATE TABLE IF NOT EXISTS `kehadiran` (
  `kehadiran_id` INT PRIMARY KEY AUTO_INCREMENT,
  `rapat_id` INT NOT NULL,
  `guru_id` INT NOT NULL,
  `status_kehadiran` ENUM('hadir','izin','sakit','tanpa_keterangan') DEFAULT 'hadir',
  `keterangan` VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_kehadiran_rapat` FOREIGN KEY (`rapat_id`) REFERENCES `rapat`(`rapat_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_kehadiran_guru` FOREIGN KEY (`guru_id`) REFERENCES `guru`(`guru_id`),
  UNIQUE KEY `unique_kehadiran` (`rapat_id`,`guru_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6) dokumentasi
CREATE TABLE IF NOT EXISTS `dokumentasi` (
  `dokumentasi_id` INT PRIMARY KEY AUTO_INCREMENT,
  `rapat_id` INT NOT NULL,
  `nama_file` VARCHAR(255) NOT NULL,
  `caption` VARCHAR(255),
  `urutan` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `uploaded_by` INT,
  CONSTRAINT `fk_dok_rapat` FOREIGN KEY (`rapat_id`) REFERENCES `rapat`(`rapat_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dok_uploaded_by` FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample data placeholders (replace hashes with real bcrypt hashes)
-- INSERT INTO users (username,password,nama_lengkap,email,role,status) VALUES ('admin','$2y$10$...','Administrator','admin@sinora.com','admin','aktif');
