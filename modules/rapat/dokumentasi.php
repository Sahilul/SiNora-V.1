<?php
require_once __DIR__ . '/../../includes/functions.php';
require_login();
$user = current_user();

$rapat_id = (int)($_GET['id'] ?? 0);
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
    set_flash('danger', 'Anda tidak memiliki akses');
    redirect_to(url('rapat'));
}

$error = '';
$success = '';

// Handle delete
if (isset($_POST['delete_id'])) {
    $delete_id = (int)$_POST['delete_id'];
    $stmt = $conn->prepare("SELECT nama_file FROM dokumentasi WHERE dokumentasi_id = ? AND rapat_id = ?");
    $stmt->bind_param('ii', $delete_id, $rapat_id);
    $stmt->execute();
    $dok = $stmt->get_result()->fetch_assoc();
    
    if ($dok) {
        $file_path = __DIR__ . '/../../uploads/' . $dok['nama_file'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        
        $stmt = $conn->prepare("DELETE FROM dokumentasi WHERE dokumentasi_id = ?");
        $stmt->bind_param('i', $delete_id);
        $stmt->execute();
        
        $_SESSION['swal_success'] = 'Dokumentasi berhasil dihapus!';
    }
    redirect_to(url('rapat/dokumentasi/' . $rapat_id));
}

// Handle upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto'])) {
    $upload_dir = __DIR__ . '/../../uploads/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    $uploaded_count = 0;
    $total_files = count($_FILES['foto']['name']);
    
    for ($i = 0; $i < $total_files; $i++) {
        if ($_FILES['foto']['error'][$i] === UPLOAD_ERR_OK) {
            $file_type = $_FILES['foto']['type'][$i];
            $file_size = $_FILES['foto']['size'][$i];
            
            if (!in_array($file_type, $allowed_types)) {
                $error = 'File ' . $_FILES['foto']['name'][$i] . ' format tidak didukung';
                continue;
            }
            
            if ($file_size > $max_size) {
                $error = 'File ' . $_FILES['foto']['name'][$i] . ' terlalu besar (max 5MB)';
                continue;
            }
            
            $extension = pathinfo($_FILES['foto']['name'][$i], PATHINFO_EXTENSION);
            $filename = 'dok_' . $rapat_id . '_' . time() . '_' . $i . '.' . $extension;
            $target_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['foto']['tmp_name'][$i], $target_path)) {
                $caption = trim($_POST['caption'][$i] ?? '');
                $urutan = $i + 1;
                
                $stmt = $conn->prepare("INSERT INTO dokumentasi (rapat_id, nama_file, caption, urutan, uploaded_by) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param('issii', $rapat_id, $filename, $caption, $urutan, $user['user_id']);
                $stmt->execute();
                
                $uploaded_count++;
            }
        }
    }
    
    if ($uploaded_count > 0) {
        $_SESSION['swal_success'] = "$uploaded_count foto berhasil diupload!";
        redirect_to(url('rapat/detail/' . $rapat_id));
    } elseif ($error) {
        $_SESSION['swal_error'] = $error;
        redirect_to(url('rapat/dokumentasi/' . $rapat_id));
    }
}

// Get existing dokumentasi
$dok_stmt = $conn->prepare("
    SELECT d.*, u.nama_lengkap as uploader_nama
    FROM dokumentasi d
    LEFT JOIN users u ON d.uploaded_by = u.user_id
    WHERE d.rapat_id = ?
    ORDER BY d.urutan, d.created_at
");
$dok_stmt->bind_param('i', $rapat_id);
$dok_stmt->execute();
$dokumentasi_list = $dok_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3><i class="fas fa-camera me-2"></i>Upload Dokumentasi</h3>
    <a href="<?=url('modules/rapat/detail.php?id=' . $rapat_id)?>" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Kembali
    </a>
</div>

<div class="card mb-3">
    <div class="card-body">
        <h6>Rapat: <?=htmlspecialchars($rapat['judul'])?></h6>
        <p class="text-muted mb-0">
            <i class="fas fa-calendar"></i> <?=date('d F Y, H:i', strtotime($rapat['tanggal_mulai']))?>
        </p>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Upload Foto Baru</h5>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i> <?=htmlspecialchars($error)?>
                </div>
                <?php endif; ?>

                <form method="post" enctype="multipart/form-data" id="uploadForm">
                    <div class="mb-3">
                        <label class="form-label">Pilih Foto <span class="text-danger">*</span></label>
                        <input type="file" name="foto[]" id="fotoInput" class="form-control" 
                               accept="image/*" multiple required
                               onchange="previewImages(this)">
                        <small class="text-muted">Format: JPG, PNG, GIF. Maksimal 5MB per file. Bisa pilih multiple.</small>
                    </div>

                    <div id="imagePreview" class="mb-3"></div>

                    <!-- Upload Progress Bar -->
                    <div id="uploadProgress" class="mb-3" style="display: none;">
                        <div class="alert alert-info mb-2">
                            <i class="fas fa-cloud-upload-alt"></i> Sedang mengupload...
                        </div>
                        <div class="progress" style="height: 25px;">
                            <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" 
                                 role="progressbar" style="width: 0%">
                                <span id="progressText" class="fw-bold">0%</span>
                            </div>
                        </div>
                        <small id="uploadStatus" class="text-muted mt-2 d-block"></small>
                    </div>

                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> 
                        Caption dapat ditambahkan setelah memilih foto
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" id="btnUpload" class="btn btn-primary">
                            <i class="fas fa-upload"></i> Upload Foto
                        </button>
                        <button type="reset" class="btn btn-secondary" onclick="clearPreview()">
                            <i class="fas fa-undo"></i> Reset
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Dokumentasi yang Sudah Diupload (<?=count($dokumentasi_list)?>)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($dokumentasi_list)): ?>
                <p class="text-muted text-center py-3"><em>Belum ada dokumentasi</em></p>
                <?php else: ?>
                <div class="row g-2">
                    <?php foreach ($dokumentasi_list as $dok): ?>
                    <div class="col-6">
                        <div class="card">
                            <img src="<?=url('uploads/' . $dok['nama_file'])?>" 
                                 class="card-img-top" alt="Dokumentasi" 
                                 style="height: 150px; object-fit: cover; cursor: pointer;"
                                 onclick="viewImage('<?=url('uploads/' . $dok['nama_file'])?>')">
                            <div class="card-body p-2">
                                <small class="text-muted d-block mb-1"><?=htmlspecialchars($dok['caption'] ?: 'Tanpa caption')?></small>
                                <small class="text-muted d-block mb-2">Oleh: <?=htmlspecialchars($dok['uploader_nama'])?></small>
                                <button type="button" class="btn btn-danger btn-sm w-100 btn-delete-dok" 
                                        data-id="<?=$dok['dokumentasi_id']?>" 
                                        data-caption="<?=htmlspecialchars($dok['caption'] ?: 'foto')?>">
                                    <i class="fas fa-trash"></i> Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Image Modal -->
<div class="modal fade" id="imageModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body p-0">
                <img id="modalImage" src="" class="w-100" alt="Preview">
            </div>
        </div>
    </div>
</div>

<!-- Hidden Form for Delete -->
<form id="deleteForm" method="POST" style="display: none;">
    <input type="hidden" name="delete_id" id="deleteId">
</form>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Upload Form with Progress Bar using AJAX
document.getElementById('uploadForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const fileInput = document.getElementById('fotoInput');
    const totalFiles = fileInput.files.length;
    
    if (totalFiles === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan!',
            text: 'Pilih minimal 1 foto untuk diupload',
            confirmButtonText: 'OK'
        });
        return;
    }
    
    // Show progress bar
    const progressDiv = document.getElementById('uploadProgress');
    const progressBar = document.getElementById('progressBar');
    const progressText = document.getElementById('progressText');
    const uploadStatus = document.getElementById('uploadStatus');
    const btnUpload = document.getElementById('btnUpload');
    
    progressDiv.style.display = 'block';
    btnUpload.disabled = true;
    btnUpload.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengupload...';
    
    uploadStatus.textContent = `Mengupload ${totalFiles} foto...`;
    
    // Create XMLHttpRequest for upload with progress
    const xhr = new XMLHttpRequest();
    
    // Progress event
    xhr.upload.addEventListener('progress', function(e) {
        if (e.lengthComputable) {
            const percentComplete = Math.round((e.loaded / e.total) * 100);
            progressBar.style.width = percentComplete + '%';
            progressText.textContent = percentComplete + '%';
            uploadStatus.textContent = `Mengupload ${totalFiles} foto... (${formatBytes(e.loaded)} / ${formatBytes(e.total)})`;
        }
    });
    
    // Load event (upload complete)
    xhr.addEventListener('load', function() {
        if (xhr.status === 200) {
            progressBar.classList.remove('progress-bar-animated');
            progressBar.classList.add('bg-success');
            progressText.textContent = '100% - Selesai!';
            uploadStatus.textContent = 'Upload berhasil! Mengalihkan...';
            
            // Show success and redirect
            setTimeout(() => {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: `${totalFiles} foto berhasil diupload!`,
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    window.location.reload();
                });
            }, 500);
        } else {
            progressBar.classList.remove('bg-success');
            progressBar.classList.add('bg-danger');
            uploadStatus.textContent = 'Upload gagal!';
            btnUpload.disabled = false;
            btnUpload.innerHTML = '<i class="fas fa-upload"></i> Upload Foto';
            
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                text: 'Terjadi kesalahan saat mengupload foto',
                confirmButtonText: 'OK'
            });
        }
    });
    
    // Error event
    xhr.addEventListener('error', function() {
        progressBar.classList.remove('bg-success');
        progressBar.classList.add('bg-danger');
        progressText.textContent = 'Error!';
        uploadStatus.textContent = 'Upload gagal karena error jaringan';
        btnUpload.disabled = false;
        btnUpload.innerHTML = '<i class="fas fa-upload"></i> Upload Foto';
        
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: 'Koneksi terputus atau terjadi kesalahan',
            confirmButtonText: 'OK'
        });
    });
    
    // Send request
    xhr.open('POST', window.location.href);
    xhr.send(formData);
});

// Format bytes to readable size
function formatBytes(bytes, decimals = 2) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const dm = decimals < 0 ? 0 : decimals;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
}

function previewImages(input) {
    const preview = document.getElementById('imagePreview');
    preview.innerHTML = '';
    
    if (input.files) {
        const maxSize = 5 * 1024 * 1024; // 5MB
        let hasError = false;
        let errorFiles = [];
        
        Array.from(input.files).forEach((file, idx) => {
            // Check file size
            if (file.size > maxSize) {
                hasError = true;
                errorFiles.push(file.name);
                return;
            }
            
            // Check file type
            if (!file.type.match('image.*')) {
                hasError = true;
                errorFiles.push(file.name + ' (bukan gambar)');
                return;
            }
            
            const reader = new FileReader();
            reader.onload = function(e) {
                const div = document.createElement('div');
                div.className = 'mb-3 p-3 border rounded';
                div.innerHTML = `
                    <div class="d-flex gap-2 align-items-start">
                        <img src="${e.target.result}" class="img-thumbnail" style="max-height: 100px; max-width: 100px;">
                        <div class="flex-grow-1">
                            <small class="text-muted d-block mb-1">
                                <strong>${file.name}</strong> (${formatBytes(file.size)})
                            </small>
                            <input type="text" name="caption[]" class="form-control form-control-sm" 
                                   placeholder="Caption untuk foto ini (opsional)">
                        </div>
                    </div>
                `;
                preview.appendChild(div);
            };
            reader.readAsDataURL(file);
        });
        
        // Show error if any
        if (hasError) {
            Swal.fire({
                icon: 'warning',
                title: 'Beberapa File Tidak Valid',
                html: `
                    <div class="text-left">
                        <p>File berikut tidak dapat diupload:</p>
                        <ul class="text-danger">
                            ${errorFiles.map(f => `<li>${f}</li>`).join('')}
                        </ul>
                        <p class="text-muted small">Pastikan file adalah gambar (JPG/PNG/GIF) dan ukuran maksimal 5MB.</p>
                    </div>
                `,
                confirmButtonText: 'OK'
            });
        }
    }
}

function clearPreview() {
    document.getElementById('imagePreview').innerHTML = '';
}

function viewImage(url) {
    document.getElementById('modalImage').src = url;
    new bootstrap.Modal(document.getElementById('imageModal')).show();
}

// SweetAlert for Delete Confirmation
document.querySelectorAll('.btn-delete-dok').forEach(btn => {
    btn.addEventListener('click', function() {
        const dokId = this.getAttribute('data-id');
        const caption = this.getAttribute('data-caption');
        
        Swal.fire({
            title: 'Hapus Dokumentasi?',
            text: `Apakah Anda yakin ingin menghapus "${caption}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus!',
            cancelButtonText: '<i class="fas fa-times"></i> Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('deleteId').value = dokId;
                document.getElementById('deleteForm').submit();
            }
        });
    });
});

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
$title = "Upload Dokumentasi - SiNora";
require_once __DIR__ . '/../../includes/template.php';
?>
