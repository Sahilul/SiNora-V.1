<?php
require_once __DIR__ . '/../../includes/functions.php';
require_login();
$user = current_user();

// Get ID from URL
$rapat_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($rapat_id <= 0) {
    set_flash('danger', 'ID rapat tidak valid');
    redirect_to(url('rapat'));
}

// Get rapat data
$stmt = $conn->prepare("SELECT * FROM rapat WHERE rapat_id = ?");
$stmt->bind_param('i', $rapat_id);
$stmt->execute();
$rapat = $stmt->get_result()->fetch_assoc();

if (!$rapat) {
    set_flash('danger', 'Rapat tidak ditemukan');
    redirect_to(url('rapat'));
}

// Check permission
if ($user['role'] !== 'admin' && $rapat['created_by'] != $user['user_id']) {
    set_flash('danger', 'Anda tidak memiliki akses untuk mengedit rapat ini');
    redirect_to(url('rapat'));
}

$error = '';

// Get guru for pimpinan rapat
$gurus = $conn->query("SELECT guru_id, nama_lengkap, jabatan FROM guru WHERE status='aktif' ORDER BY nama_lengkap")->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis_rapat = trim($_POST['jenis_rapat'] ?? '');
    $judul = trim($_POST['judul'] ?? '');
    $tanggal_mulai = trim($_POST['tanggal_mulai'] ?? '');
    $tanggal_selesai = trim($_POST['tanggal_selesai'] ?? '');
    $tempat = trim($_POST['tempat'] ?? '');
    $pimpinan_rapat_id = (int)($_POST['pimpinan_rapat_id'] ?? 0);
    $status = trim($_POST['status'] ?? 'draft');
    $pembukaan = trim($_POST['pembukaan'] ?? '');
    $pembahasan = trim($_POST['pembahasan'] ?? '');
    $hasil_keputusan = trim($_POST['hasil_keputusan'] ?? '');
    
    if ($judul === '' || $tanggal_mulai === '' || $tempat === '' || $pimpinan_rapat_id <= 0) {
        $error = 'Judul, Tanggal Mulai, Tempat, dan Pimpinan Rapat wajib diisi';
    } else {
        $stmt = $conn->prepare("
            UPDATE rapat SET
                jenis_rapat = ?,
                judul = ?,
                tanggal_mulai = ?,
                tanggal_selesai = ?,
                tempat = ?,
                pimpinan_rapat_id = ?,
                status = ?,
                pembukaan = ?,
                pembahasan = ?,
                hasil_keputusan = ?
            WHERE rapat_id = ?
        ");
        
        $stmt->bind_param(
            'sssssissssi',
            $jenis_rapat,
            $judul,
            $tanggal_mulai,
            $tanggal_selesai,
            $tempat,
            $pimpinan_rapat_id,
            $status,
            $pembukaan,
            $pembahasan,
            $hasil_keputusan,
            $rapat_id
        );
        
        if ($stmt->execute()) {
            $_SESSION['swal_success'] = 'Data rapat berhasil diperbarui!';
            redirect_to(url('rapat/detail/' . $rapat_id));
        } else {
            $_SESSION['swal_error'] = 'Gagal memperbarui data: ' . $conn->error;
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
                <h1 class="m-0"><i class="fas fa-edit"></i> Edit Rapat</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?=url('dashboard')?>">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?=url('rapat')?>">Rapat</a></li>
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
            <div class="col-lg-10">
                
                <div class="card card-warning">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-edit"></i> Form Edit Rapat
                        </h3>
                        <div class="card-tools">
                            <span class="badge badge-light">
                                <i class="fas fa-barcode"></i> <?=htmlspecialchars($rapat['kode_rapat'])?>
                            </span>
                        </div>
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

                            <!-- Informasi Dasar -->
                            <h5 class="text-warning mb-3">
                                <i class="fas fa-info-circle"></i> Informasi Dasar
                            </h5>

                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label>Judul Rapat <span class="text-danger">*</span></label>
                                        <input type="text" name="judul" class="form-control" 
                                               required
                                               value="<?=htmlspecialchars($rapat['judul'])?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Jenis Rapat</label>
                                        <select name="jenis_rapat" class="form-control">
                                            <option value="">-- Pilih Jenis --</option>
                                            <option value="Koordinasi" <?=($rapat['jenis_rapat'] ?? '') === 'Koordinasi' ? 'selected' : ''?>>Koordinasi</option>
                                            <option value="Evaluasi" <?=($rapat['jenis_rapat'] ?? '') === 'Evaluasi' ? 'selected' : ''?>>Evaluasi</option>
                                            <option value="Perencanaan" <?=($rapat['jenis_rapat'] ?? '') === 'Perencanaan' ? 'selected' : ''?>>Perencanaan</option>
                                            <option value="Sosialisasi" <?=($rapat['jenis_rapat'] ?? '') === 'Sosialisasi' ? 'selected' : ''?>>Sosialisasi</option>
                                            <option value="Lainnya" <?=($rapat['jenis_rapat'] ?? '') === 'Lainnya' ? 'selected' : ''?>>Lainnya</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>
                                            <i class="fas fa-calendar-alt"></i> Tanggal Mulai <span class="text-danger">*</span>
                                        </label>
                                        <input type="datetime-local" name="tanggal_mulai" class="form-control" 
                                               required
                                               value="<?=date('Y-m-d\TH:i', strtotime($rapat['tanggal_mulai']))?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>
                                            <i class="fas fa-calendar-check"></i> Tanggal Selesai
                                        </label>
                                        <input type="datetime-local" name="tanggal_selesai" class="form-control"
                                               value="<?=$rapat['tanggal_selesai'] ? date('Y-m-d\TH:i', strtotime($rapat['tanggal_selesai'])) : ''?>">
                                        <small class="form-text text-muted">Opsional</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>
                                            <i class="fas fa-map-marker-alt"></i> Tempat <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" name="tempat" class="form-control" 
                                               required
                                               value="<?=htmlspecialchars($rapat['tempat'])?>">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label>
                                            <i class="fas fa-user-tie"></i> Pimpinan Rapat <span class="text-danger">*</span>
                                        </label>
                                        <select name="pimpinan_rapat_id" class="form-control" required>
                                            <option value="">-- Pilih Pimpinan --</option>
                                            <?php foreach($gurus as $g): ?>
                                            <option value="<?=$g['guru_id']?>" <?=$rapat['pimpinan_rapat_id'] == $g['guru_id'] ? 'selected' : ''?>>
                                                <?=htmlspecialchars($g['nama_lengkap'])?> 
                                                <?php if ($g['jabatan']): ?>
                                                    - <small class="text-muted"><?=htmlspecialchars($g['jabatan'])?></small>
                                                <?php endif; ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>
                                            <i class="fas fa-flag"></i> Status Rapat <span class="text-danger">*</span>
                                        </label>
                                        <select name="status" class="form-control" required>
                                            <option value="draft" <?=$rapat['status'] === 'draft' ? 'selected' : ''?>>
                                                Draft
                                            </option>
                                            <option value="selesai" <?=$rapat['status'] === 'selesai' ? 'selected' : ''?>>
                                                Selesai
                                            </option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4">

                            <!-- Notulensi Rapat -->
                            <h5 class="text-warning mb-3">
                                <i class="fas fa-file-alt"></i> Notulensi Rapat
                            </h5>

                            <div class="form-group">
                                <label>Pembukaan</label>
                                <textarea name="pembukaan" class="form-control" rows="3"
                                          placeholder="Tulis pembukaan rapat..."><?=htmlspecialchars($rapat['pembukaan'])?></textarea>
                            </div>

                            <div class="form-group">
                                <label>Pembahasan</label>
                                <textarea name="pembahasan" class="form-control" rows="5"
                                          placeholder="Tulis pembahasan rapat..."><?=htmlspecialchars($rapat['pembahasan'])?></textarea>
                            </div>

                            <div class="form-group">
                                <label>Hasil Keputusan</label>
                                <textarea name="hasil_keputusan" class="form-control" rows="4"
                                          placeholder="Tulis hasil keputusan rapat..."><?=htmlspecialchars($rapat['hasil_keputusan'])?></textarea>
                            </div>

                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-save"></i> Simpan Perubahan
                            </button>
                            <a href="<?=url('rapat/detail/' . $rapat_id)?>" class="btn btn-secondary">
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
$title = "Edit Rapat - SiNora";
require_once __DIR__ . '/../../includes/template.php';
?>
