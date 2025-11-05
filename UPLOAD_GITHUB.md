# 📤 Panduan Upload Project ke GitHub

## Metode 1: Menggunakan Git Command Line (Recommended)

### Langkah 1: Install Git
1. Download Git dari https://git-scm.com/download/win
2. Install dengan default settings
3. Buka PowerShell atau Command Prompt
4. Cek instalasi: `git --version`

### Langkah 2: Konfigurasi Git (Sekali Saja)
```bash
git config --global user.name "Nama Anda"
git config --global user.email "email@example.com"
```

### Langkah 3: Buat Repository di GitHub
1. Login ke https://github.com
2. Klik tombol "+" pojok kanan atas → "New repository"
3. Isi nama repository: `sinora` (atau nama lain)
4. Deskripsi: "Sistem Informasi Notulen Rapat"
5. Pilih **Public** atau **Private**
6. **JANGAN** centang "Add README" (sudah ada)
7. Klik "Create repository"
8. **Copy URL** yang muncul (contoh: https://github.com/username/sinora.git)

### Langkah 4: Upload dari Komputer
Buka PowerShell di folder project (c:\laragon\www\sinora):

```bash
# 1. Masuk ke folder project
cd c:\laragon\www\sinora

# 2. Inisialisasi Git (jika belum)
git init

# 3. Tambahkan semua file ke staging
git add .

# 4. Commit pertama
git commit -m "Initial commit - SiNora v1.0"

# 5. Tambahkan remote repository (ganti URL dengan URL Anda)
git remote add origin https://github.com/username/sinora.git

# 6. Push ke GitHub
git push -u origin master
```

**Jika diminta login:**
- Username: username GitHub Anda
- Password: **Personal Access Token** (bukan password biasa)

### Langkah 5: Buat Personal Access Token (PAT)
1. GitHub → Settings → Developer settings
2. Personal access tokens → Tokens (classic)
3. Generate new token → Classic
4. Nama: "SiNora Upload"
5. Centang: `repo` (full control)
6. Generate token
7. **COPY TOKEN** (hanya muncul 1 kali!)
8. Gunakan token sebagai password saat git push

---

## Metode 2: Menggunakan GitHub Desktop (Lebih Mudah)

### Langkah 1: Install GitHub Desktop
1. Download dari https://desktop.github.com
2. Install dan login dengan akun GitHub

### Langkah 2: Add Repository
1. Buka GitHub Desktop
2. File → Add Local Repository
3. Pilih folder: `c:\laragon\www\sinora`
4. Klik "Add Repository"

### Langkah 3: Commit & Push
1. Pilih semua file yang muncul
2. Tulis commit message: "Initial commit - SiNora v1.0"
3. Klik "Commit to main"
4. Klik "Publish repository" atau "Push origin"
5. Pilih Public/Private
6. Klik "Publish"

**SELESAI!** Project sudah di GitHub.

---

## Metode 3: Upload Langsung via Web (Tidak Recommended)

### Hanya untuk File Kecil
1. Buat repository di GitHub
2. Klik "uploading an existing file"
3. Drag & drop semua file/folder
4. Commit changes

**⚠️ CATATAN:** Metode ini lambat untuk project besar dan tidak bisa upload folder vendor/.

---

## 🔧 Tips Penting

### 1. File yang Tidak Perlu Diupload
File `.gitignore` sudah mengatur agar file berikut tidak diupload:
- `/vendor/` (dependencies, bisa di-install ulang)
- `/uploads/*` (file user, rahasia)
- `/config/database.php` (kredensial database)
- `.env` (environment variables)

### 2. Keamanan Database
**JANGAN** upload file dengan password database asli!

Buat file `config/database.example.php`:
```php
<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Kosongkan atau ganti
define('DB_NAME', 'sinora');
```

### 3. Update .gitignore
Pastikan file sensitif ada di `.gitignore`:
```
/config/database.php
/uploads/*
.env
```

### 4. Buat File README.md
Sudah ada di project, pastikan update dengan info project Anda.

---

## 📝 Workflow Setelah Upload

### Update Code di Masa Depan
```bash
# 1. Buat perubahan di project
# 2. Cek status
git status

# 3. Add file yang berubah
git add .

# 4. Commit dengan pesan
git commit -m "Tambah fitur download PDF"

# 5. Push ke GitHub
git push
```

### Download/Clone di Komputer Lain
```bash
git clone https://github.com/username/sinora.git
cd sinora
composer install  # Install dependencies
# Setup database.php
# Import database
```

---

## ❓ Troubleshooting

### Error: "remote origin already exists"
```bash
git remote remove origin
git remote add origin https://github.com/username/sinora.git
```

### Error: "Authentication failed"
- Gunakan Personal Access Token, bukan password
- Buat token di GitHub Settings → Developer settings

### Error: "refusing to merge unrelated histories"
```bash
git pull origin master --allow-unrelated-histories
git push -u origin master
```

### File Terlalu Besar
- Hapus file besar dari history
- Atau gunakan Git LFS untuk file >100MB

### Push Lama/Stuck
- Cek koneksi internet
- File vendor/ terlalu besar (sebaiknya di-ignore)
- Batal dan coba lagi: Ctrl+C → git push

---

## 🎯 Checklist Sebelum Upload

- [ ] Install Git atau GitHub Desktop
- [ ] Buat akun GitHub
- [ ] Buat repository baru
- [ ] Copy URL repository
- [ ] Pastikan .gitignore benar
- [ ] Hapus kredensial database dari config
- [ ] Buat README.md
- [ ] Commit all files
- [ ] Push ke GitHub
- [ ] Cek di browser apakah berhasil

---

## 🔗 Link Penting

- **Git Download**: https://git-scm.com/downloads
- **GitHub Desktop**: https://desktop.github.com
- **GitHub**: https://github.com
- **Git Tutorial**: https://www.youtube.com/results?search_query=git+github+tutorial+bahasa+indonesia

---

**Selamat! Project Anda sekarang sudah di GitHub** 🎉

Jika ada masalah, tanyakan saja!
