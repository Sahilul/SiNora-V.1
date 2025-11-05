<?php
require_once __DIR__ . '/../../includes/functions.php';
require_login();
$user = current_user();

// Admin-only access
if ($user['role'] !== 'admin') {
    set_flash('danger', 'Hanya admin yang dapat mengakses halaman ini.');
    redirect_to(url('dashboard'));
}

// Get current settings
$settings_result = $conn->query("SELECT * FROM setting_madrasah LIMIT 1");
$settings = $settings_result->fetch_assoc();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_madrasah = trim($_POST['nama_madrasah'] ?? '');
    $nsm = trim($_POST['nsm'] ?? '');
    $npsn = trim($_POST['npsn'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $kelurahan = trim($_POST['kelurahan'] ?? '');
    $kecamatan = trim($_POST['kecamatan'] ?? '');
    $kota = trim($_POST['kota'] ?? '');
    $provinsi = trim($_POST['provinsi'] ?? '');
    $kode_pos = trim($_POST['kode_pos'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $website = trim($_POST['website'] ?? '');
    $kepala_madrasah = trim($_POST['kepala_madrasah'] ?? '');
    $nip_kepala = trim($_POST['nip_kepala'] ?? '');
    $logo = $settings['logo'] ?? '';
    $kop_surat = $settings['kop_surat'] ?? '';
    
    // Handle logo upload
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../../uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_type = $_FILES['logo']['type'];
        $file_size = $_FILES['logo']['size'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (!in_array($file_type, $allowed_types)) {
            $error = 'Format file logo tidak didukung. Gunakan JPG, PNG, atau GIF.';
        } elseif ($file_size > $max_size) {
            $error = 'Ukuran file logo terlalu besar. Maksimal 2MB.';
        } else {
            $extension = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
            $filename = 'logo_madrasah_' . time() . '.' . $extension;
            $target_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $target_path)) {
                if ($logo && file_exists($upload_dir . $logo)) {
                    unlink($upload_dir . $logo);
                }
                $logo = $filename;
            } else {
                $error = 'Gagal mengupload logo.';
            }
        }
    }
    
    // Handle kop surat upload
    if (!$error && isset($_FILES['kop_surat']) && $_FILES['kop_surat']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../../uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_type = $_FILES['kop_surat']['type'];
        $file_size = $_FILES['kop_surat']['size'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (!in_array($file_type, $allowed_types)) {
            $error = 'Format file kop surat tidak didukung. Gunakan JPG, PNG, atau GIF.';
        } elseif ($file_size > $max_size) {
            $error = 'Ukuran file kop surat terlalu besar. Maksimal 2MB.';
        } else {
            $extension = pathinfo($_FILES['kop_surat']['name'], PATHINFO_EXTENSION);
            $filename = 'kop_surat_' . time() . '.' . $extension;
            $target_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['kop_surat']['tmp_name'], $target_path)) {
                if ($kop_surat && file_exists($upload_dir . $kop_surat)) {
                    unlink($upload_dir . $kop_surat);
                }
                $kop_surat = $filename;
            } else {
                $error = 'Gagal mengupload kop surat.';
            }
        }
    }
    
    if (!$error && ($nama_madrasah === '' || $alamat === '' || $kepala_madrasah === '')) {
        $error = 'Nama madrasah, alamat, dan kepala madrasah wajib diisi';
    }
    
    if (!$error) {
        if ($settings) {
            $stmt = $conn->prepare("UPDATE setting_madrasah SET nama_madrasah=?, nsm=?, npsn=?, alamat=?, kelurahan=?, kecamatan=?, kota=?, provinsi=?, kode_pos=?, telepon=?, email=?, website=?, kepala_madrasah=?, nip_kepala=?, logo=?, kop_surat=?, updated_by=? WHERE setting_id=?");
            $stmt->bind_param('ssssssssssssssssii', $nama_madrasah, $nsm, $npsn, $alamat, $kelurahan, $kecamatan, $kota, $provinsi, $kode_pos, $telepon, $email, $website, $kepala_madrasah, $nip_kepala, $logo, $kop_surat, $user['user_id'], $settings['setting_id']);
        } else {
            $stmt = $conn->prepare("INSERT INTO setting_madrasah (nama_madrasah, nsm, npsn, alamat, kelurahan, kecamatan, kota, provinsi, kode_pos, telepon, email, website, kepala_madrasah, nip_kepala, logo, kop_surat, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('ssssssssssssssssi', $nama_madrasah, $nsm, $npsn, $alamat, $kelurahan, $kecamatan, $kota, $provinsi, $kode_pos, $telepon, $email, $website, $kepala_madrasah, $nip_kepala, $logo, $kop_surat, $user['user_id']);
        }
        
        if ($stmt->execute()) {
            $_SESSION['swal_success'] = 'Pengaturan berhasil disimpan!';
            redirect_to(url('setting'));
        } else {
            $_SESSION['swal_error'] = 'Gagal menyimpan pengaturan: ' . $stmt->error;
        }
    }
}

ob_start();
?>

<!-- Content Header -->
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><i class="fas fa-cog"></i> Pengaturan</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?=url('dashboard')?>">Dashboard</a></li>
                    <li class="breadcrumb-item active">Pengaturan</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <?php $flash = get_flash(); if ($flash): ?>
        <div class="alert alert-<?=$flash['type']?> alert-dismissible fade show">
            <?=htmlspecialchars($flash['msg'])?>
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
        <?php endif; ?>

        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-school"></i> Profil Madrasah
                </h3>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="card-body">
                    
                    <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle"></i> <?=htmlspecialchars($error)?>
                        <button type="button" class="close" data-dismiss="alert">
                            <span>&times;</span>
                        </button>
                    </div>
                    <?php endif; ?>

                    <!-- Logo & Kop Surat -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group text-center">
                                <label class="d-block">
                                    <i class="fas fa-image"></i> Logo Madrasah
                                </label>
                                <?php if (!empty($settings['logo'])): ?>
                                <div class="mb-2">
                                    <img src="<?=url('uploads/' . $settings['logo'])?>" 
                                         alt="Logo" 
                                         class="img-thumbnail" 
                                         style="max-width: 200px; max-height: 200px;">
                                </div>
                                <?php endif; ?>
                                <input type="file" name="logo" class="form-control" accept="image/*">
                                <small class="form-text text-muted">
                                    Format: JPG, PNG, GIF. Maks 2MB
                                </small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group text-center">
                                <label class="d-block">
                                    <i class="fas fa-file-image"></i> Kop Surat (Header)
                                </label>
                                <?php if (!empty($settings['kop_surat'])): ?>
                                <div class="mb-2">
                                    <img src="<?=url('uploads/' . $settings['kop_surat'])?>" 
                                         alt="Kop Surat" 
                                         class="img-thumbnail" 
                                         style="max-width: 100%; max-height: 150px;">
                                </div>
                                <?php endif; ?>
                                <input type="file" name="kop_surat" class="form-control" accept="image/*">
                                <small class="form-text text-muted">
                                    Upload gambar kop surat lengkap. Format: JPG, PNG, GIF. Maks 2MB
                                </small>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <!-- Identitas Madrasah -->
                    <h5 class="text-primary mb-3">
                        <i class="fas fa-id-card"></i> Identitas Madrasah
                    </h5>

                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label>Nama Madrasah <span class="text-danger">*</span></label>
                                <input type="text" name="nama_madrasah" class="form-control" required
                                       value="<?=htmlspecialchars($_POST['nama_madrasah'] ?? $settings['nama_madrasah'] ?? '')?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>NSM</label>
                                <input type="text" name="nsm" class="form-control"
                                       value="<?=htmlspecialchars($_POST['nsm'] ?? $settings['nsm'] ?? '')?>">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>NPSN</label>
                                <input type="text" name="npsn" class="form-control"
                                       value="<?=htmlspecialchars($_POST['npsn'] ?? $settings['npsn'] ?? '')?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label><i class="fas fa-phone"></i> Telepon</label>
                                <input type="tel" name="telepon" class="form-control"
                                       value="<?=htmlspecialchars($_POST['telepon'] ?? $settings['telepon'] ?? '')?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label><i class="fas fa-envelope"></i> Email</label>
                                <input type="email" name="email" class="form-control"
                                       value="<?=htmlspecialchars($_POST['email'] ?? $settings['email'] ?? '')?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Alamat Lengkap <span class="text-danger">*</span></label>
                        <textarea name="alamat" class="form-control" rows="2" required><?=htmlspecialchars($_POST['alamat'] ?? $settings['alamat'] ?? '')?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Kelurahan</label>
                                <input type="text" name="kelurahan" class="form-control"
                                       value="<?=htmlspecialchars($_POST['kelurahan'] ?? $settings['kelurahan'] ?? '')?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Kecamatan</label>
                                <input type="text" name="kecamatan" class="form-control"
                                       value="<?=htmlspecialchars($_POST['kecamatan'] ?? $settings['kecamatan'] ?? '')?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Kota/Kabupaten</label>
                                <input type="text" name="kota" class="form-control"
                                       value="<?=htmlspecialchars($_POST['kota'] ?? $settings['kota'] ?? '')?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Provinsi</label>
                                <input type="text" name="provinsi" class="form-control"
                                       value="<?=htmlspecialchars($_POST['provinsi'] ?? $settings['provinsi'] ?? '')?>">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Kode Pos</label>
                                <input type="text" name="kode_pos" class="form-control"
                                       value="<?=htmlspecialchars($_POST['kode_pos'] ?? $settings['kode_pos'] ?? '')?>">
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label><i class="fas fa-globe"></i> Website</label>
                                <input type="url" name="website" class="form-control" placeholder="https://"
                                       value="<?=htmlspecialchars($_POST['website'] ?? $settings['website'] ?? '')?>">
                            </div>
                        </div>
                    </div>

                    <hr>

                    <!-- Kepala Madrasah -->
                    <h5 class="text-primary mb-3">
                        <i class="fas fa-user-tie"></i> Kepala Madrasah
                    </h5>

                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label>Nama Kepala Madrasah <span class="text-danger">*</span></label>
                                <input type="text" name="kepala_madrasah" class="form-control" required
                                       value="<?=htmlspecialchars($_POST['kepala_madrasah'] ?? $settings['kepala_madrasah'] ?? '')?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>NIP Kepala Madrasah</label>
                                <input type="text" name="nip_kepala" class="form-control"
                                       value="<?=htmlspecialchars($_POST['nip_kepala'] ?? $settings['nip_kepala'] ?? '')?>">
                            </div>
                        </div>
                    </div>

                </div>

                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Pengaturan
                    </button>
                    <button type="reset" class="btn btn-secondary">
                        <i class="fas fa-undo"></i> Reset
                    </button>
                </div>
            </form>
        </div>

    </div>
</section>

<script>
<?php if (isset($_SESSION['swal_success'])): ?>
    Swal.fire({
        icon: 'success',
        title: 'Berhasil!',
        text: '<?=$_SESSION['swal_success']?>',
        timer: 3000,
        showConfirmButton: false
    });
    <?php unset($_SESSION['swal_success']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['swal_error'])): ?>
    Swal.fire({
        icon: 'error',
        title: 'Gagal!',
        text: '<?=$_SESSION['swal_error']?>',
        confirmButtonText: 'OK'
    });
    <?php unset($_SESSION['swal_error']); ?>
<?php endif; ?>
</script>

<?php
$content = ob_get_clean();
$title = "Pengaturan - SiNora";
require_once __DIR__ . '/../../includes/template.php';
?>
