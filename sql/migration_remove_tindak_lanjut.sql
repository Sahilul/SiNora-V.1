-- Migration: Remove tindak_lanjut feature
-- Date: 2025-11-05
-- Description: Menghapus tabel tindak_lanjut karena fitur tidak digunakan

-- Drop tindak_lanjut table
DROP TABLE IF EXISTS `tindak_lanjut`;

-- Note: Table sudah dihapus dari schema_full.sql
-- Fitur tindak lanjut telah dihapus dari semua file PHP (dashboard, detail rapat, dll)
