# SiNora - Sistem Notulensi Rapat

Sistem informasi manajemen notulensi rapat berbasis web untuk lembaga pendidikan dengan framework **AdminLTE 3** yang responsive dan mobile-friendly.

## 📱 Fitur Utama

### ✅ Responsive Design
- **Desktop**: Tampilan lengkap dengan sidebar dan navigation
- **Tablet**: Layout yang menyesuaikan dengan layar medium
- **Smartphone**: Hamburger menu, sidebar collapsible, touch-friendly

### 🔐 Manajemen User
- **2 Role**: Admin dan Notulis
- **Admin**: Full akses ke semua modul
- **Notulis**: Akses terbatas (kelola rapat sendiri, view guru)
- Bcrypt password hashing
- Brute-force protection
- CSRF token protection

### 📋 Modul Rapat
- CRUD rapat lengkap
- **Jenis Rapat**: Rutin, Insidental, Evaluasi, Koordinasi
- Kehadiran dengan status (Hadir, Izin, Sakit, Alpha)
- Upload dokumentasi foto multiple
- Print notulensi professional
- Arsip dengan filter

### 🖨️ Print/Export
- Format professional dengan kop surat custom
- Font 12pt, spacing minimal
- Halaman terpisah untuk dokumentasi

## 🛠️ Tech Stack

- **Backend**: PHP 8.x
- **Database**: MySQL/MariaDB
- **Frontend**: AdminLTE 3.2, Bootstrap 4.6, jQuery 3.6
- **Icons**: Font Awesome 6.4.2
- **Charts**: Chart.js 4.4.0
- **URL Routing**: Apache mod_rewrite

## 📦 Instalasi

### 1. Requirements
- PHP >= 8.0
- MySQL >= 5.7
- Apache dengan mod_rewrite enabled

### 2. Setup Database
```bash
mysql -u root -p < sql/schema_full.sql
mysql -u root -p < sql/sample_data.sql
```

### 3. Konfigurasi
Edit `config/database.php`:
```php
$host = 'localhost';
$db = 'sinora_db';
$user = 'root';
$pass = '';
```

### 4. Aktifkan mod_rewrite
Laragon: Menu → Apache → httpd.conf
Uncomment: `LoadModule rewrite_module modules/mod_rewrite.so`

### 5. Akses Aplikasi
```
URL: http://localhost/sinora/
Login: admin / admin123
```

## 🔑 Default Accounts

- **Admin**: admin / admin123
- **Notulis**: notulis1 / notulis123

## 🌐 Clean URLs

| Old | New |
|-----|-----|
| `modules/auth/login.php` | `login` |
| `modules/rapat/detail.php?id=5` | `rapat/detail/5` |

## 📂 Struktur Folder

```
sinora/
├── config/           # Database config
├── includes/         # Functions & template
├── modules/          # Application modules
│   ├── auth/        # Login/Logout
│   ├── dashboard/   # Dashboard
│   ├── rapat/       # Meeting management
│   ├── guru/        # Teacher data
│   ├── users/       # User management
│   └── setting/     # Settings
├── sql/             # Database scripts
├── uploads/         # File uploads
└── .htaccess        # URL rewrite
```

## 🐛 Troubleshooting

### URL Not Found
- Aktifkan mod_rewrite Apache
- Cek `.htaccess` di root folder

### Upload Gagal
- Cek permission folder `uploads/` (755)
- Cek `php.ini`: upload_max_filesize

---

**Version**: 1.0.0  
**Last Update**: November 2025
