<?php
require_once __DIR__ . '/../../includes/functions.php';
require_login();
$user = current_user();
if ($user['role'] !== 'admin') { 
    set_flash('danger','Hanya admin yang dapat menambah user.'); 
    redirect_to(url('modules/dashboard/index.php')); 
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $role = $_POST['role'] ?? 'notulis';
    $status = $_POST['status'] ?? 'aktif';
    
    if ($username === '' || $password === '' || $nama === '') { 
        $error = 'Username, password, dan nama lengkap wajib diisi'; 
    } else {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $conn->prepare('INSERT INTO users (username, password, nama_lengkap, email, no_hp, role, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sssssssi', $username, $hash, $nama, $email, $no_hp, $role, $status, $user['user_id']);
        
        if ($stmt->execute()) { 
            $_SESSION['swal_success'] = 'User berhasil ditambahkan!';
            redirect_to(url('users')); 
        } else { 
            if ($conn->errno === 1062) {
                $_SESSION['swal_error'] = 'Username sudah digunakan!';
            } else {
                $_SESSION['swal_error'] = 'Gagal menyimpan data: '.$stmt->error; 
            }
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
                <h1 class="m-0">Tambah User Baru</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?=url('/dashboard')?>">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?=url('users')?>">User</a></li>
                    <li class="breadcrumb-item active">Tambah</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<!-- Main content -->
<section class="content">
    <div class="container-fluid">

<div class="row justify-content-center">
    <div class="col-md-8">
        <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="icon fas fa-ban"></i>
            <?=htmlspecialchars($error)?>
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
        <?php endif; ?>
        
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-user-plus mr-2"></i>
                    Form Tambah User
                </h3>
            </div>
            <form method="post">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>
                                    Username 
                                    <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">
                                            <i class="fas fa-user"></i>
                                        </span>
                                    </div>
                                    <input type="text" name="username" class="form-control" 
                                           placeholder="Username untuk login"
                                           required
                                           value="<?=htmlspecialchars($_POST['username'] ?? '')?>">
                                </div>
                                <small class="text-muted">Untuk login ke sistem</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>
                                    Password 
                                    <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">
                                            <i class="fas fa-lock"></i>
                                        </span>
                                    </div>
                                    <input type="password" name="password" class="form-control" 
                                           placeholder="Minimal 6 karakter"
                                           required minlength="6">
                                </div>
                                <small class="text-muted">Minimal 6 karakter</small>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>
                            Nama Lengkap 
                            <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text">
                                    <i class="fas fa-id-card"></i>
                                </span>
                            </div>
                            <input type="text" name="nama_lengkap" class="form-control" 
                                   placeholder="Nama lengkap user"
                                   required
                                   value="<?=htmlspecialchars($_POST['nama_lengkap'] ?? '')?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">
                                            <i class="fas fa-envelope"></i>
                                        </span>
                                    </div>
                                    <input type="email" name="email" class="form-control" 
                                           placeholder="email@example.com"
                                           value="<?=htmlspecialchars($_POST['email'] ?? '')?>">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>No. HP</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">
                                            <i class="fas fa-phone"></i>
                                        </span>
                                    </div>
                                    <input type="tel" name="no_hp" class="form-control" 
                                           placeholder="08xxxxxxxxxx"
                                           value="<?=htmlspecialchars($_POST['no_hp'] ?? '')?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Role</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">
                                            <i class="fas fa-user-tag"></i>
                                        </span>
                                    </div>
                                    <select name="role" class="form-control">
                                        <option value="notulis" <?=($_POST['role'] ?? 'notulis') === 'notulis' ? 'selected' : ''?>>Notulis</option>
                                        <option value="admin" <?=($_POST['role'] ?? '') === 'admin' ? 'selected' : ''?>>Admin</option>
                                    </select>
                                </div>
                                <small class="text-muted">Admin memiliki akses penuh</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Status</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">
                                            <i class="fas fa-toggle-on"></i>
                                        </span>
                                    </div>
                                    <select name="status" class="form-control">
                                        <option value="aktif" <?=($_POST['status'] ?? 'aktif') === 'aktif' ? 'selected' : ''?>>Aktif</option>
                                        <option value="nonaktif" <?=($_POST['status'] ?? '') === 'nonaktif' ? 'selected' : ''?>>Non-Aktif</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i>
                        Simpan User
                    </button>
                    <a href="<?=url('users')?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left mr-1"></i>
                        Kembali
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
$title = "Tambah User - SiNora";
require_once __DIR__ . '/../../includes/template.php';
?>
