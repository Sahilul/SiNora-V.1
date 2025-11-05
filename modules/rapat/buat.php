<?php
require_once __DIR__ . '/../../includes/functions.php';
require_login();
$user = current_user();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis_rapat = trim($_POST['jenis_rapat'] ?? '');
    $judul = trim($_POST['judul'] ?? '');
    $tanggal_mulai = trim($_POST['tanggal_mulai'] ?? '');
    $tanggal_selesai = trim($_POST['tanggal_selesai'] ?? '');
    $tempat = trim($_POST['tempat'] ?? '');
    $pimpinan_rapat_id = intval($_POST['pimpinan_rapat_id'] ?? 0);
    $pembukaan = trim($_POST['pembukaan'] ?? '');
    $pembahasan = trim($_POST['pembahasan'] ?? '');
    $hasil_keputusan = trim($_POST['hasil_keputusan'] ?? '');
    $notulis_id = $user['user_id'];
    
    if ($judul === '' || $tanggal_mulai === '' || $tempat === '' || $pimpinan_rapat_id === 0) {
        $error = 'Judul, Tanggal Mulai, Tempat, dan Pimpinan Rapat wajib diisi';
    } else {
        // Generate kode rapat RAP/YYYY/NNN
        $y = date('Y');
        $last = $conn->query("SELECT COUNT(*)+1 FROM rapat WHERE YEAR(created_at)=$y")->fetch_row()[0] ?? 1;
        $kode = sprintf('RAP/%s/%03d', $y, $last);
        
        $stmt = $conn->prepare('INSERT INTO rapat (kode_rapat, jenis_rapat, judul, tanggal_mulai, tanggal_selesai, tempat, pimpinan_rapat_id, notulis_id, pembukaan, pembahasan, hasil_keputusan, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $status = 'draft';
        $stmt->bind_param('ssssssiissssi', $kode, $jenis_rapat, $judul, $tanggal_mulai, $tanggal_selesai, $tempat, $pimpinan_rapat_id, $notulis_id, $pembukaan, $pembahasan, $hasil_keputusan, $status, $user['user_id']);
        
        if ($stmt->execute()) {
            $_SESSION['swal_success'] = 'Rapat berhasil dibuat sebagai draft!';
            redirect_to(url('rapat'));
        } else {
            $_SESSION['swal_error'] = 'Gagal menyimpan: ' . $stmt->error;
        }
    }
}

// Load pimpinan options (guru aktif)
$gurus = $conn->query("SELECT guru_id, nama_lengkap, jabatan FROM guru WHERE status='aktif' ORDER BY nama_lengkap")->fetch_all(MYSQLI_ASSOC);

ob_start();
?>

<!-- Content Header -->
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><i class="fas fa-plus-circle"></i> Buat Rapat Baru</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?=url('dashboard')?>">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?=url('rapat')?>">Rapat</a></li>
                    <li class="breadcrumb-item active">Buat Baru</li>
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
                
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-calendar-plus"></i> Form Rapat Baru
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

                            <!-- Informasi Dasar -->
                            <h5 class="text-primary mb-3">
                                <i class="fas fa-info-circle"></i> Informasi Dasar
                            </h5>

                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label>Judul Rapat <span class="text-danger">*</span></label>
                                        <input type="text" name="judul" class="form-control" 
                                               required
                                               placeholder="Contoh: Rapat Evaluasi Semester Ganjil 2023/2024"
                                               value="<?=htmlspecialchars($_POST['judul'] ?? '')?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Jenis Rapat</label>
                                        <select name="jenis_rapat" class="form-control">
                                            <option value="">-- Pilih Jenis --</option>
                                            <option value="Koordinasi" <?=($_POST['jenis_rapat'] ?? '') === 'Koordinasi' ? 'selected' : ''?>>Koordinasi</option>
                                            <option value="Evaluasi" <?=($_POST['jenis_rapat'] ?? '') === 'Evaluasi' ? 'selected' : ''?>>Evaluasi</option>
                                            <option value="Perencanaan" <?=($_POST['jenis_rapat'] ?? '') === 'Perencanaan' ? 'selected' : ''?>>Perencanaan</option>
                                            <option value="Sosialisasi" <?=($_POST['jenis_rapat'] ?? '') === 'Sosialisasi' ? 'selected' : ''?>>Sosialisasi</option>
                                            <option value="Lainnya" <?=($_POST['jenis_rapat'] ?? '') === 'Lainnya' ? 'selected' : ''?>>Lainnya</option>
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
                                               value="<?=htmlspecialchars($_POST['tanggal_mulai'] ?? '')?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>
                                            <i class="fas fa-calendar-check"></i> Tanggal Selesai
                                        </label>
                                        <input type="datetime-local" name="tanggal_selesai" class="form-control"
                                               value="<?=htmlspecialchars($_POST['tanggal_selesai'] ?? '')?>">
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
                                               placeholder="Contoh: Aula Utama"
                                               value="<?=htmlspecialchars($_POST['tempat'] ?? '')?>">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>
                                    <i class="fas fa-user-tie"></i> Pimpinan Rapat <span class="text-danger">*</span>
                                </label>
                                <select name="pimpinan_rapat_id" class="form-control" required>
                                    <option value="">-- Pilih Pimpinan --</option>
                                    <?php foreach($gurus as $g): ?>
                                    <option value="<?=$g['guru_id']?>" <?=(($_POST['pimpinan_rapat_id'] ?? 0) == $g['guru_id']) ? 'selected' : ''?>>
                                        <?=htmlspecialchars($g['nama_lengkap'])?> 
                                        <?php if ($g['jabatan']): ?>
                                            - <small class="text-muted"><?=htmlspecialchars($g['jabatan'])?></small>
                                        <?php endif; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <hr class="my-4">

                            <!-- Notulensi Rapat -->
                            <h5 class="text-primary mb-3">
                                <i class="fas fa-file-alt"></i> Notulensi Rapat
                            </h5>

                            <div class="alert alert-info">
                                <i class="fas fa-lightbulb"></i> 
                                <strong>Tip:</strong> Bagian notulensi dapat diisi nanti setelah rapat berlangsung. Simpan sebagai draft terlebih dahulu.
                            </div>

                            <div class="form-group">
                                <label>Pembukaan</label>
                                <textarea name="pembukaan" class="form-control" rows="3"
                                          placeholder="Tulis pembukaan rapat seperti kata sambutan, agenda, dll..."><?=htmlspecialchars($_POST['pembukaan'] ?? '')?></textarea>
                            </div>

                            <div class="form-group">
                                <label>Pembahasan</label>
                                <textarea name="pembahasan" class="form-control" rows="5"
                                          placeholder="Tulis pembahasan atau isi rapat secara detail..."><?=htmlspecialchars($_POST['pembahasan'] ?? '')?></textarea>
                            </div>

                            <div class="form-group">
                                <label>Hasil Keputusan</label>
                                <textarea name="hasil_keputusan" class="form-control" rows="4"
                                          placeholder="Tulis hasil keputusan atau kesimpulan rapat..."><?=htmlspecialchars($_POST['hasil_keputusan'] ?? '')?></textarea>
                            </div>

                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Simpan sebagai Draft
                            </button>
                            <a href="<?=url('rapat')?>" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Batal
                            </a>
                            <div class="float-right">
                                <small class="text-muted">
                                    <i class="fas fa-user"></i> Notulis: <strong><?=htmlspecialchars($user['nama_lengkap'])?></strong>
                                </small>
                            </div>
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
$title = "Buat Rapat Baru - SiNora";
require_once __DIR__ . '/../../includes/template.php';
?>
