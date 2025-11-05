# 📝 SiNora - Sistem Informasi Notulen Rapat

> **Aplikasi Web Modern untuk Manajemen Notulen Rapat Madrasah**

SiNora adalah sistem informasi berbasis web yang dirancang khusus untuk memudahkan pengelolaan notulen rapat di lingkungan madrasah. Aplikasi ini menyediakan fitur lengkap mulai dari penjadwalan rapat, pencatatan kehadiran, upload dokumentasi, hingga cetak notulen dalam format PDF yang profesional.

[![PHP Version](https://img.shields.io/badge/PHP-7.4+-blue.svg)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-5.7+-orange.svg)](https://mysql.com)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)
[![Status](https://img.shields.io/badge/Status-Production%20Ready-success.svg)](https://github.com)

---

## 🎯 Tujuan Aplikasi

**SiNora** hadir untuk:
- ✅ **Digitalisasi** proses pencatatan notulen rapat
- ✅ **Efisiensi** waktu dalam pembuatan laporan rapat
- ✅ **Arsip Digital** yang terorganisir dan mudah diakses
- ✅ **Transparansi** data kehadiran dan dokumentasi rapat
- ✅ **Profesionalisme** output notulen dengan format resmi

---

## 🌟 Keunggulan SiNora

### 💡 User-Friendly
- Interface modern dan intuitif dengan AdminLTE 3
- SweetAlert2 untuk notifikasi yang menarik
- Responsive design, bisa diakses dari HP/Tablet
- Progress bar untuk upload file
- Loading indicator untuk feedback visual

### 🔒 Aman & Terpercaya
- Enkripsi password dengan PHP `password_hash()`
- CSRF Token protection
- Session management yang ketat
- Role-based access control (Admin & User)
- Login attempts limiter & auto-lock
- SQL Injection prevention dengan prepared statements

### 🚀 Performa Tinggi
- Query database yang dioptimalkan
- Caching untuk data statis
- Lazy loading untuk gambar
- AJAX upload dengan progress tracking

### 📱 Responsive & Modern
- Bootstrap 4 framework
- Mobile-friendly design
- Print-friendly layout untuk notulen
- Dark mode support (optional)

---

## ✨ Fitur Lengkap

### 1️⃣ **Dashboard Informatif**
```
📊 Statistik Real-time
├─ Total rapat bulan ini
├─ Total guru aktif
├─ Rapat tahun ini
├─ Total dokumentasi
├─ Persentase kehadiran rata-rata
└─ Grafik trend rapat
```

**Fitur:**
- Card statistik dengan animasi
- Rapat mendatang & rapat terbaru
- Quick action buttons
- Filter berdasarkan periode

---

### 2️⃣ **Manajemen Rapat**

#### 📋 Daftar Rapat
- **Filter & Pencarian**
  - Cari berdasarkan judul, kode, atau tempat
  - Filter status: Pending, Selesai, Dibatalkan
  - Filter jenis rapat: Dinas, Koordinasi, Evaluasi, Pleno, Umum
  - Pagination untuk navigasi mudah

- **Informasi Rapat**
  - Kode rapat otomatis (RAPAT-YYYYMMDD-XXX)
  - Judul & jenis rapat
  - Tanggal & waktu (mulai - selesai)
  - Tempat pelaksanaan
  - Pimpinan rapat & notulis
  - Status & badge warna

- **Aksi Rapat**
  - 👁️ Detail lengkap
  - ✏️ Edit data rapat
  - 🖨️ Cetak notulen (browser print)
  - 📥 Download PDF notulen
  - 🗑️ Hapus rapat (admin only)

#### ➕ Buat Rapat Baru
- Form lengkap dengan validasi
- Date & time picker
- Select pimpinan rapat dari data guru
- Select notulis dari data user
- Textarea rich editor untuk agenda
- Auto-generate kode rapat

#### ✏️ Edit Rapat
- Update semua informasi rapat
- Ubah status rapat
- Simpan dengan konfirmasi SweetAlert

#### 📄 Detail Rapat
- Info lengkap rapat
- Tab navigasi:
  - **Informasi**: Data rapat, agenda, hasil
  - **Kehadiran**: Daftar peserta & status
  - **Dokumentasi**: Galeri foto
  - **Notulen**: Preview format cetak

---

### 3️⃣ **Manajemen Kehadiran**

#### 👥 Daftar Peserta
- Pilih peserta dari data guru
- Auto-complete search
- Tambah multiple peserta sekaligus
- Drag & drop untuk reorder (optional)

#### ✅ Absensi Kehadiran
- **Status Kehadiran:**
  - ✅ Hadir (badge hijau)
  - 📝 Izin (badge kuning)
  - 🏥 Sakit (badge biru)
  - ❌ Tanpa Keterangan (badge merah)

- **Bulk Action:**
  - Set semua hadir
  - Set semua izin
  - Hapus multiple peserta
  - Konfirmasi dengan SweetAlert

- **Statistik Kehadiran:**
  - Progress bar persentase hadir
  - Jumlah per status
  - Grafik pie chart (optional)

#### 📊 Rekap Kehadiran
- Export ke Excel/PDF
- Filter berdasarkan periode
- Grafik kehadiran per guru

---

### 4️⃣ **Dokumentasi Rapat**

#### 📸 Upload Foto
- **Multiple Upload:**
  - Pilih banyak foto sekaligus
  - Drag & drop support
  - Preview sebelum upload
  - Caption untuk setiap foto

- **Progress Upload:**
  - Progress bar real-time (0% - 100%)
  - Tampilkan ukuran file (KB/MB)
  - Status upload detail
  - Loading animation

- **Validasi:**
  - Cek ukuran maksimal 5MB per file
  - Cek tipe file (JPG, PNG, GIF)
  - Alert error untuk file invalid
  - Client-side & server-side validation

#### 🖼️ Galeri Dokumentasi
- Grid layout responsive
- Lightbox untuk view full image
- Info uploader & timestamp
- Caption untuk setiap foto
- Delete dengan konfirmasi SweetAlert

#### 📥 Download Dokumentasi
- Download single foto
- Download all as ZIP (optional)
- Kompresi otomatis

---

### 5️⃣ **Cetak & Download Notulen**

#### 🖨️ Cetak Notulen (Browser Print)
- Format professional dengan kop surat
- Header madrasah otomatis
- Info rapat lengkap
- Tabel kehadiran terformat
- Agenda & hasil rapat
- Galeri dokumentasi (thumbnail)
- Footer dengan TTD digital

#### 📥 Download PDF (DomPDF)
- **Konfirmasi Download:**
  - Dialog SweetAlert sebelum download
  - Info kode & judul rapat
  - Progress loading saat generate PDF

- **Format PDF:**
  - Kop surat madrasah
  - Layout professional
  - Tabel kehadiran rapi
  - Gambar dokumentasi (optional)
  - Watermark (optional)
  - Nomor halaman

- **Generate PDF:**
  - DomPDF library
  - Custom CSS untuk styling
  - Optimasi ukuran file
  - Auto-naming file

---

### 6️⃣ **Arsip Rapat**

#### 🗄️ Manajemen Arsip
- **Filter Lanjutan:**
  - Pencarian global (judul, kode, tempat)
  - Filter tahun (dropdown tahun tersedia)
  - Filter bulan (Januari - Desember)
  - Filter jenis rapat
  - Sort: Terbaru, Terlama, A-Z

- **Statistik Arsip:**
  - Total arsip rapat
  - Rapat tahun ini
  - Rapat tahun lalu
  - Hasil pencarian

- **Info Arsip:**
  - Badge jenis rapat berwarna
  - Progress bar kehadiran
  - Jumlah dokumentasi
  - Info pimpinan & notulis
  - Tanggal & tempat

- **Aksi Arsip:**
  - View detail
  - Cetak notulen
  - Download PDF dengan konfirmasi
  - Export data (optional)

---

### 7️⃣ **Manajemen Data Guru**

#### 👨‍🏫 Data Guru (Peserta Rapat)
- **Daftar Guru:**
  - Tabel dengan pagination
  - Search nama/NIP/jabatan
  - Filter status: Aktif, Nonaktif
  - Badge jabatan

- **Form Guru:**
  - Nama lengkap
  - NIP (Nomor Induk Pegawai)
  - Jabatan
  - Email & telepon
  - Status aktif/nonaktif
  - Foto profil (optional)

- **Aksi:**
  - Tambah guru baru
  - Edit data guru
  - Hapus dengan konfirmasi SweetAlert
  - Set status aktif/nonaktif

---

### 8️⃣ **Manajemen User**

#### 👤 Data User (Pengguna Sistem)
- **Role & Permission:**
  - **Admin**: Full access semua fitur
  - **User**: Akses terbatas (tidak bisa hapus)

- **Daftar User:**
  - Tabel user dengan role badge
  - Status aktif/nonaktif
  - Last login timestamp
  - Login attempts counter

- **Form User:**
  - Username (unique)
  - Nama lengkap
  - Email
  - Password (enkripsi otomatis)
  - Role: Admin atau User
  - Status: Aktif atau Nonaktif

- **Keamanan:**
  - Tidak bisa hapus akun sendiri
  - Password di-hash dengan bcrypt
  - Validasi email format
  - Username unique check

---

### 9️⃣ **Setting Madrasah**

#### ⚙️ Konfigurasi Aplikasi
- **Informasi Madrasah:**
  - Nama madrasah
  - Alamat lengkap
  - Telepon & email
  - Website (optional)

- **Logo & Kop Surat:**
  - Upload logo madrasah (PNG/JPG)
  - Upload kop surat lengkap
  - Preview real-time
  - Auto-resize & compress

- **Data Kepala Madrasah:**
  - Nama kepala madrasah
  - NIP kepala madrasah
  - TTD digital (optional)

- **Pengaturaan Lain:**
  - Zona waktu
  - Format tanggal
  - Bahasa aplikasi
  - Theme color (optional)

---

### 🔟 **Autentikasi & Keamanan**

#### 🔐 Login System
- **Form Login Modern:**
  - Gradient background animasi
  - Glass morphism card
  - Icon lucide
  - Toggle show/hide password
  - Caps Lock warning
  - Remember me checkbox

- **Keamanan Login:**
  - CSRF Token protection
  - Login attempts limiter (max 5x)
  - Auto-lock account (5 menit)
  - Session timeout
  - Password hashing (bcrypt)

- **User Experience:**
  - Loading animation saat login
  - SweetAlert untuk error/success
  - Redirect ke dashboard
  - Session regenerate untuk keamanan

#### 🚪 Logout
- Konfirmasi logout
- Clear session
- Redirect ke login
- Notifikasi berhasil

---

## 🎨 User Interface Features

### SweetAlert2 Notifications
```javascript
✅ Success Alert: Auto-close 3 detik, toast position
❌ Error Alert: Dengan tombol OK
⚠️ Warning: Konfirmasi untuk aksi penting
❓ Question: Dialog dengan opsi Yes/No
📊 Progress: Loading dengan spinner
```

### Komponen Modern
- **Cards**: Shadow, hover effect, responsive
- **Badges**: Warna dinamis berdasarkan status
- **Buttons**: Gradient, icon, loading state
- **Tables**: Striped, hover, sorting, pagination
- **Forms**: Validation, floating label, date picker
- **Modals**: Bootstrap modal, SweetAlert dialog
- **Progress Bar**: Animated, striped, percentage
- **Toast**: Notification pojok kanan

---

## 📊 Database Schema

### Tabel Utama
```sql
├─ users           # Data pengguna sistem
├─ guru            # Data guru/peserta
├─ rapat           # Data rapat
├─ kehadiran       # Data kehadiran peserta
├─ dokumentasi     # Data foto dokumentasi
└─ setting_madrasah # Konfigurasi aplikasi
```

### Relasi
```
rapat (1) ──── (N) kehadiran
rapat (1) ──── (N) dokumentasi
guru  (1) ──── (N) kehadiran
users (1) ──── (N) rapat (created_by)
```

---

## 🛠️ Technology Stack

### Backend
- **PHP** 7.4+ (Native, No Framework)
- **MySQL** 5.7+ (Database)
- **Composer** (Dependency Manager)

### Frontend
- **AdminLTE 3** (Bootstrap 4 Template)
- **SweetAlert2** (Beautiful Alerts)
- **Font Awesome** (Icons)
- **Lucide Icons** (Modern Icons)
- **jQuery** (DOM Manipulation)
- **Chart.js** (Grafik - optional)

### Libraries
- **DomPDF** (PDF Generator)
- **PHPMailer** (Email - optional)

---

## 📈 Statistik & Reporting

### Dashboard Analytics
- Total rapat per bulan/tahun
- Persentase kehadiran rata-rata
- Guru paling aktif
- Jenis rapat terbanyak
- Trend rapat (grafik line)

### Export Features
- Export PDF notulen
- Export Excel data rapat
- Export kehadiran per periode
- Backup database

---

## 🎯 Use Cases

### Skenario 1: Buat Rapat Baru
```
1. Admin login → Dashboard
2. Menu Rapat → Buat Rapat Baru
3. Isi form (judul, tanggal, tempat, dll)
4. Pilih pimpinan & notulis
5. Simpan → Notifikasi sukses
6. Tambah peserta kehadiran
7. Upload dokumentasi (optional)
8. Cetak/Download notulen
```

### Skenario 2: Absensi Kehadiran
```
1. Notulis login → Pilih rapat
2. Menu Kehadiran → Tambah peserta
3. Set status kehadiran satu per satu
4. Atau gunakan bulk action
5. Simpan → Auto-update statistik
6. Lihat rekap kehadiran
```

### Skenario 3: Arsip & Laporan
```
1. Admin login → Menu Arsip
2. Filter tahun/bulan/jenis rapat
3. Lihat daftar rapat selesai
4. Download PDF notulen
5. Export data untuk laporan
```

---

## 🔜 Roadmap (Future Features)

- [ ] **Email Notification**: Kirim notifikasi rapat otomatis
- [ ] **Calendar Integration**: Google Calendar sync
- [ ] **QR Code**: Absensi dengan QR Code scan
- [ ] **Mobile App**: PWA atau React Native
- [ ] **API REST**: Untuk integrasi sistem lain
- [ ] **Multi-tenant**: Support banyak madrasah
- [ ] **Chat/Diskusi**: Forum diskusi per rapat
- [ ] **E-Signature**: Tanda tangan digital
- [ ] **OCR**: Scan dokumen fisik ke digital
- [ ] **AI Summary**: Ringkasan notulen otomatis

---

## 💻 Requirement Sistem

### Server
- **PHP**: 7.4 atau lebih tinggi
- **MySQL**: 5.7 atau lebih tinggi
- **Web Server**: Apache 2.4+ atau Nginx
- **Memory**: Minimal 128MB (512MB recommended)
- **Storage**: Minimal 100MB untuk aplikasi

### PHP Extensions
```
✓ mysqli     (Database)
✓ gd         (Image processing)
✓ mbstring   (String handling)
✓ json       (JSON parsing)
✓ session    (Session management)
✓ fileinfo   (File type detection)
```

### Browser Support
- ✅ Chrome 90+
- ✅ Firefox 88+
- ✅ Safari 14+
- ✅ Edge 90+
- ⚠️ IE 11 (Limited support)

---

## 📦 Instalasi

Lihat file [UPLOAD_GITHUB.md](UPLOAD_GITHUB.md) untuk panduan lengkap.

**Quick Start:**
```bash
# 1. Clone repository
git clone https://github.com/username/sinora.git

# 2. Import database
mysql -u root -p sinora < database/sinora.sql

# 3. Setup config
cp config/database.example.php config/database.php

# 4. Install dependencies (optional)
composer install

# 5. Buka di browser
http://localhost/sinora
```

**Login Default:**
- Username: `admin`
- Password: `admin123`

---

## 📸 Screenshots

### Dashboard
![Dashboard](screenshots/dashboard.png)
*Dashboard dengan statistik real-time dan quick actions*

### Data Rapat
![Rapat](screenshots/rapat.png)
*Tabel rapat dengan filter, search, dan pagination*

### Upload Dokumentasi
![Upload](screenshots/upload.png)
*Upload multiple foto dengan progress bar*

### Cetak Notulen
![Cetak](screenshots/cetak.png)
*Format notulen professional siap cetak*

### Login Modern
![Login](screenshots/login.png)
*Halaman login dengan glass morphism design*

---

## 🤝 Kontribusi

Kontribusi sangat terbuka! Cara berkontribusi:

1. Fork repository ini
2. Buat branch fitur (`git checkout -b fitur-baru`)
3. Commit perubahan (`git commit -m 'Tambah fitur X'`)
4. Push ke branch (`git push origin fitur-baru`)
5. Buat Pull Request

### Guidelines
- Ikuti coding standard PSR-12
- Tambahkan unit test jika memungkinkan
- Update dokumentasi jika diperlukan
- Gunakan commit message yang jelas

---

## 📄 License

Project ini menggunakan lisensi **MIT License**.

Bebas digunakan untuk keperluan pribadi, komersial, atau modifikasi.

---

## 👨‍💻 Developer

**Dikembangkan dengan ❤️ untuk digitalisasi administrasi madrasah**

- Nama: Tim Developer SiNora
- Madrasah: MTs Sabilillah
- Email: support@sinora.id (contoh)
- Website: https://sinora.id (contoh)

---

## 🙏 Credits & Acknowledgments

Terima kasih kepada:
- **AdminLTE** - Template admin yang luar biasa
- **SweetAlert2** - Beautiful alert boxes
- **DomPDF** - PDF generation
- **Bootstrap** - CSS framework
- **Font Awesome** - Icon library
- **Komunitas Open Source** - Inspirasi dan support

---

## 📞 Support & Dokumentasi

### Dokumentasi
- [Panduan Instalasi](UPLOAD_GITHUB.md)
- [User Manual](docs/user-manual.pdf)
- [API Documentation](docs/api-docs.md) (jika ada)

### Bantuan
- 📧 Email: support@sinora.id
- 💬 Telegram: @SiNoraSupport
- 🐛 Issues: [GitHub Issues](https://github.com/username/sinora/issues)
- 📖 Wiki: [GitHub Wiki](https://github.com/username/sinora/wiki)

---

## 🌟 Star History

Jika project ini bermanfaat, berikan ⭐ untuk mendukung pengembangan!

[![Star History](https://api.star-history.com/svg?repos=username/sinora&type=Date)](https://star-history.com/#username/sinora&Date)

---

**© 2025 SiNora - Sistem Informasi Notulen Rapat**

*Digitalisasi Administrasi untuk Madrasah Modern*

---

## 🔖 Keywords

`php` `mysql` `adminlte` `sweetalert2` `notulen` `rapat` `madrasah` `dokumentasi` `absensi` `kehadiran` `pdf` `dompdf` `bootstrap` `responsive` `web-app`
