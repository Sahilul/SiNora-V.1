-- Sample data for SiNora (run after importing schema_full.sql)
-- Use the scripts/create_admin.php to create the admin account safely.

-- Example insert for guru (sample data)
INSERT INTO guru (nip, nama_lengkap, jabatan, status) VALUES
('197501152000031001', 'Drs. Ahmad Bahri', 'Kepala Madrasah', 'aktif'),
('198003102005012002', 'Siti Aminah, S.Pd', 'Wakil Kepala', 'aktif'),
('198505202009011003', 'Muhammad Yusuf, M.Pd', 'Guru', 'aktif');

-- Example setting_madrasah
INSERT INTO setting_madrasah (nama_madrasah, nsm, npsn, alamat, kota, provinsi, kepala_madrasah)
VALUES ('Madrasah Aliyah Negeri 1 Surabaya','131135740001','20500000','Jl. Wijaya Kusuma No. 48','Surabaya','Jawa Timur','Drs. H. Ahmad Fauzi, M.Pd.I');

-- To create admin user, run on server shell:
-- php scripts/create_admin.php admin admin123 "Administrator" admin@domain.com
