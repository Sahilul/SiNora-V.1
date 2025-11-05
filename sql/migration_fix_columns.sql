-- Migration: Fix missing columns in database
-- Run this SQL if you already have the database created

-- Add jenis_rapat column to rapat table
ALTER TABLE `rapat` ADD COLUMN `jenis_rapat` VARCHAR(50) AFTER `judul`;

-- Add kop_surat column to setting_madrasah table
ALTER TABLE `setting_madrasah` ADD COLUMN `kop_surat` VARCHAR(255) AFTER `logo`;

-- Optional: If you need to update existing column names (if they exist with old names)
-- Uncomment these if your database has pimpinan_rapat instead of pimpinan_rapat_id:
-- ALTER TABLE `rapat` CHANGE `pimpinan_rapat` `pimpinan_rapat_id` INT;
-- ALTER TABLE `rapat` CHANGE `notulis` `notulis_id` INT NOT NULL;
