<?php
require_once __DIR__ . '/../../includes/functions.php';
require_login();
$user = current_user();

// Admin-only access
if ($user['role'] !== 'admin') {
    set_flash('danger', 'Hanya admin yang dapat mengedit data guru.');
    redirect_to(url('dashboard'));
}

// Get ID from URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    set_flash('danger', 'ID guru tidak valid');
    redirect_to(url('guru'));
}

// Get guru data
$stmt = $conn->prepare("SELECT * FROM guru WHERE guru_id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$guru = $stmt->get_result()->fetch_assoc();

if (!$guru) {
    set_flash('danger', 'Data guru tidak ditemukan');
    redirect_to(url('guru'));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $jabatan = trim($_POST['jabatan'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $jenis_kelamin = $_POST['jenis_kelamin'] ?? '';
    $status = $_POST['status'] ?? 'aktif';
    
    if ($nama === '') {
        $error = 'Nama lengkap wajib diisi';
    } else {
        $stmt = $conn->prepare('UPDATE guru SET nama_lengkap=?, jabatan=?, no_hp=?, email=?, jenis_kelamin=?, status=? WHERE guru_id=?');
        $stmt->bind_param('ssssssi', $nama, $jabatan, $no_hp, $email, $jenis_kelamin, $status, $id);
        
        if ($stmt->execute()) {
            $_SESSION['swal_success'] = 'Data guru berhasil diperbarui!';
            redirect_to(url('guru'));
        } else {
            $_SESSION['swal_error'] = 'Gagal memperbarui data: ' . $stmt->error;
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
                <h1 class="m-0"><i class="fas fa-user-edit"></i> Edit Guru</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?=url('dashboard')?>">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?=url('guru')?>">Data Guru</a></li>
                    <li class="breadcrumb-item active">Edit</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                
                <div class="card card-warning">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-user-edit"></i> Form Edit Data Guru
                        </h3>
                    </div>
                    
                    <form method="POST">
                        <div class="card-body">
                            
                            <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="fas fa-exclamation-triangle"></i> <?=htmlspecialchars($error)?>
                                <button type="button" class="close" data-dismiss="alert">
                                    <span>&times;</span>
                                </button>
                            </div>
                            <?php endif; ?>

                            <!-- Basic Info -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>ID Guru</label>
                                        <input type="text" class="form-control" 
                                               value="<?=$guru['guru_id']?>" 
                                               disabled>
                                        <small class="form-text text-muted">
                                            <i class="fas fa-info-circle"></i> ID otomatis dari sistem
                                        </small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Jenis Kelamin</label>
                                        <select name="jenis_kelamin" class="form-control">
                                            <option value="">-- Pilih --</option>
                                            <option value="L" <?=(($_POST['jenis_kelamin'] ?? $guru['jenis_kelamin']) === 'L') ? 'selected' : ''?>>
                                                Laki-laki
                                            </option>
                                            <option value="P" <?=(($_POST['jenis_kelamin'] ?? $guru['jenis_kelamin']) === 'P') ? 'selected' : ''?>>
                                                Perempuan
                                            </option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="nama_lengkap" class="form-control" 
                                       required
                                       placeholder="Masukkan nama lengkap"
                                       value="<?=htmlspecialchars($_POST['nama_lengkap'] ?? $guru['nama_lengkap'])?>">
                            </div>

                            <div class="form-group">
                                <label>Jabatan</label>
                                <input type="text" name="jabatan" class="form-control" 
                                       placeholder="Kepala Sekolah, Wakasek, Guru Mapel, dll"
                                       value="<?=htmlspecialchars($_POST['jabatan'] ?? $guru['jabatan'] ?? '')?>">
                            </div>

                            <!-- Contact Info -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>
                                            <i class="fas fa-phone"></i> No. HP / Telepon
                                        </label>
                                        <input type="tel" name="no_hp" class="form-control" 
                                               placeholder="08xxxxxxxxxx"
                                               value="<?=htmlspecialchars($_POST['no_hp'] ?? $guru['no_hp'] ?? '')?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>
                                            <i class="fas fa-envelope"></i> Email
                                        </label>
                                        <input type="email" name="email" class="form-control" 
                                               placeholder="email@example.com"
                                               value="<?=htmlspecialchars($_POST['email'] ?? $guru['email'] ?? '')?>">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <option value="aktif" <?=(($_POST['status'] ?? $guru['status']) === 'aktif') ? 'selected' : ''?>>
                                        Aktif
                                    </option>
                                    <option value="nonaktif" <?=(($_POST['status'] ?? $guru['status']) === 'nonaktif') ? 'selected' : ''?>>
                                        Non-Aktif
                                    </option>
                                    <option value="pensiun" <?=(($_POST['status'] ?? $guru['status']) === 'pensiun') ? 'selected' : ''?>>
                                        Pensiun
                                    </option>
                                </select>
                            </div>

                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-save"></i> Simpan Perubahan
                            </button>
                            <a href="<?=url('guru')?>" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>
</section>

<script>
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
$title = "Edit Guru - SiNora";
require_once __DIR__ . '/../../includes/template.php';
?>
