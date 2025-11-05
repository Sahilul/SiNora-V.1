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

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $selected_ids = $_POST['selected_guru'] ?? [];
    $action = $_POST['bulk_action'];
    
    if (!empty($selected_ids)) {
        if ($action === 'set_hadir') {
            $stmt = $conn->prepare("INSERT INTO kehadiran (rapat_id, guru_id, status_kehadiran) VALUES (?, ?, 'hadir') ON DUPLICATE KEY UPDATE status_kehadiran='hadir'");
            foreach ($selected_ids as $gid) {
                $stmt->bind_param('ii', $rapat_id, $gid);
                $stmt->execute();
            }
            $_SESSION['swal_success'] = count($selected_ids) . ' peserta ditandai hadir!';
        } elseif ($action === 'set_izin') {
            $stmt = $conn->prepare("INSERT INTO kehadiran (rapat_id, guru_id, status_kehadiran) VALUES (?, ?, 'izin') ON DUPLICATE KEY UPDATE status_kehadiran='izin'");
            foreach ($selected_ids as $gid) {
                $stmt->bind_param('ii', $rapat_id, $gid);
                $stmt->execute();
            }
            $_SESSION['swal_success'] = count($selected_ids) . ' peserta ditandai izin!';
        } elseif ($action === 'remove') {
            $placeholders = str_repeat('?,', count($selected_ids) - 1) . '?';
            $stmt = $conn->prepare("DELETE FROM kehadiran WHERE rapat_id = ? AND guru_id IN ($placeholders)");
            $types = 'i' . str_repeat('i', count($selected_ids));
            $params = array_merge([$rapat_id], $selected_ids);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $_SESSION['swal_success'] = count($selected_ids) . ' peserta dihapus dari daftar!';
        }
        redirect_to(url('rapat/kehadiran/' . $rapat_id));
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_kehadiran'])) {
    $guru_ids = $_POST['guru_id'] ?? [];
    $statuses = $_POST['status'] ?? [];
    $keterangans = $_POST['keterangan'] ?? [];
    
    // Delete existing kehadiran
    $conn->query("DELETE FROM kehadiran WHERE rapat_id = $rapat_id");
    
    // Insert new kehadiran
    $stmt = $conn->prepare("INSERT INTO kehadiran (rapat_id, guru_id, status_kehadiran, keterangan) VALUES (?, ?, ?, ?)");
    
    foreach ($guru_ids as $guru_id) {
        $status = $statuses[$guru_id] ?? 'hadir';
        $keterangan = trim($keterangans[$guru_id] ?? '');
        $stmt->bind_param('iiss', $rapat_id, $guru_id, $status, $keterangan);
        $stmt->execute();
    }
    
    $_SESSION['swal_success'] = 'Data kehadiran berhasil disimpan!';
    redirect_to(url('rapat/detail/' . $rapat_id));
}

// Get all active guru
$guru_result = $conn->query("SELECT guru_id, nama_lengkap, jabatan, no_hp FROM guru WHERE status='aktif' ORDER BY nama_lengkap");
$all_guru = $guru_result->fetch_all(MYSQLI_ASSOC);

// Get existing kehadiran
$kehadiran_stmt = $conn->prepare("SELECT guru_id, status_kehadiran, keterangan FROM kehadiran WHERE rapat_id = ?");
$kehadiran_stmt->bind_param('i', $rapat_id);
$kehadiran_stmt->execute();
$kehadiran_data = [];
foreach ($kehadiran_stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $k) {
    $kehadiran_data[$k['guru_id']] = $k;
}

// Calculate statistics
$total_guru = count($all_guru);
$total_hadir = count(array_filter($kehadiran_data, fn($k) => $k['status_kehadiran'] === 'hadir'));
$total_izin = count(array_filter($kehadiran_data, fn($k) => $k['status_kehadiran'] === 'izin'));
$total_sakit = count(array_filter($kehadiran_data, fn($k) => $k['status_kehadiran'] === 'sakit'));
$total_alpha = count(array_filter($kehadiran_data, fn($k) => $k['status_kehadiran'] === 'tanpa_keterangan'));
$total_terdaftar = count($kehadiran_data);
$persentase_hadir = $total_terdaftar > 0 ? round(($total_hadir / $total_terdaftar) * 100, 1) : 0;

ob_start();
?>

<!-- Header -->
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><i class="fas fa-user-check"></i> Kelola Kehadiran Rapat</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?=url('dashboard')?>">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?=url('rapat')?>">Rapat</a></li>
                    <li class="breadcrumb-item"><a href="<?=url('rapat/detail/' . $rapat_id)?>">Detail</a></li>
                    <li class="breadcrumb-item active">Kehadiran</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<!-- Main content -->
<div class="content">
    <div class="container-fluid">

        <!-- Info Rapat -->
        <div class="card card-primary card-outline">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h5 class="mb-2"><i class="fas fa-clipboard-list"></i> <?=htmlspecialchars($rapat['judul'])?></h5>
                        <p class="mb-0 text-muted">
                            <i class="fas fa-calendar mr-2"></i><?=date('d F Y, H:i', strtotime($rapat['tanggal_mulai']))?>
                            <span class="mx-2">|</span>
                            <i class="fas fa-map-marker-alt mr-2"></i><?=htmlspecialchars($rapat['tempat'])?>
                        </p>
                    </div>
                    <div class="col-md-4 text-right">
                        <a href="<?=url('rapat/detail/' . $rapat_id)?>" class="btn btn-default">
                            <i class="fas fa-arrow-left"></i> Kembali ke Detail
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3><?=$total_hadir?></h3>
                        <p>Hadir</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3><?=$total_izin?></h3>
                        <p>Izin</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3><?=$total_sakit?></h3>
                        <p>Sakit</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-hospital"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-danger">
                    <div class="inner">
                        <h3><?=$total_alpha?></h3>
                        <p>Alpha</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-times-circle"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Table -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-list"></i> Daftar Peserta
                    <span class="badge badge-info ml-2"><?=$total_terdaftar?> / <?=$total_guru?> Guru</span>
                    <?php if ($total_terdaftar > 0): ?>
                    <span class="badge badge-success ml-1"><?=$persentase_hadir?>% Kehadiran</span>
                    <?php endif; ?>
                </h3>
                <div class="card-tools">
                    <div class="input-group input-group-sm" style="width: 250px;">
                        <input type="text" id="searchInput" class="form-control" placeholder="Cari nama...">
                        <div class="input-group-append">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                
                <!-- Bulk Actions Toolbar -->
                <div class="p-3 bg-light border-bottom" id="bulkToolbar" style="display:none;">
                    <form method="post" id="bulkForm" onsubmit="return confirmBulkAction()">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <span id="selectedCount">0</span> peserta terpilih
                            </div>
                            <div class="col-md-6 text-right">
                                <div class="btn-group">
                                    <button type="submit" name="bulk_action" value="set_hadir" class="btn btn-success btn-sm">
                                        <i class="fas fa-check"></i> Tandai Hadir
                                    </button>
                                    <button type="submit" name="bulk_action" value="set_izin" class="btn btn-warning btn-sm">
                                        <i class="fas fa-envelope"></i> Tandai Izin
                                    </button>
                                    <button type="submit" name="bulk_action" value="remove" class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash"></i> Hapus dari Daftar
                                    </button>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="selected_guru" id="selectedGuruInput">
                    </form>
                </div>

                <form method="post" id="mainForm">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0" id="kehadiranTable">
                            <thead class="bg-gradient-primary">
                                <tr>
                                    <th width="40">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" id="selectAll">
                                            <label class="custom-control-label" for="selectAll"></label>
                                        </div>
                                    </th>
                                    <th width="50">No</th>
                                    <th width="100">ID Guru</th>
                                    <th>Nama Lengkap</th>
                                    <th>Jabatan</th>
                                    <th width="180">Status Kehadiran</th>
                                    <th>Keterangan</th>
                                    <th width="80">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_guru as $idx => $g): 
                                    $is_checked = isset($kehadiran_data[$g['guru_id']]);
                                    $current_status = $kehadiran_data[$g['guru_id']]['status_kehadiran'] ?? 'hadir';
                                    $current_ket = $kehadiran_data[$g['guru_id']]['keterangan'] ?? '';
                                    
                                    // Badge color
                                    $badge_class = [
                                        'hadir' => 'success',
                                        'izin' => 'warning',
                                        'sakit' => 'info',
                                        'tanpa_keterangan' => 'danger'
                                    ][$current_status] ?? 'secondary';
                                ?>
                                <tr class="guru-row" data-name="<?=strtolower($g['nama_lengkap'])?>">
                                    <td>
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" 
                                                   name="guru_id[]" 
                                                   value="<?=$g['guru_id']?>" 
                                                   class="custom-control-input guru-checkbox" 
                                                   id="check<?=$g['guru_id']?>"
                                                   data-guru-id="<?=$g['guru_id']?>"
                                                   <?=$is_checked ? 'checked' : ''?>>
                                            <label class="custom-control-label" for="check<?=$g['guru_id']?>"></label>
                                        </div>
                                    </td>
                                    <td><?=$idx + 1?></td>
                                    <td><span class="badge badge-info">G-<?=str_pad($g['guru_id'], 4, '0', STR_PAD_LEFT)?></span></td>
                                    <td>
                                        <strong><?=htmlspecialchars($g['nama_lengkap'])?></strong>
                                        <?php if (!empty($g['no_hp'])): ?>
                                        <br><small class="text-muted"><i class="fas fa-phone"></i> <?=$g['no_hp']?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?=htmlspecialchars($g['jabatan'] ?? '-')?></td>
                                    <td>
                                        <select name="status[<?=$g['guru_id']?>]" class="form-control form-control-sm status-select">
                                            <option value="hadir" <?=$current_status === 'hadir' ? 'selected' : ''?>>✓ Hadir</option>
                                            <option value="izin" <?=$current_status === 'izin' ? 'selected' : ''?>>📧 Izin</option>
                                            <option value="sakit" <?=$current_status === 'sakit' ? 'selected' : ''?>>🏥 Sakit</option>
                                            <option value="tanpa_keterangan" <?=$current_status === 'tanpa_keterangan' ? 'selected' : ''?>>✗ Alpha</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" 
                                               name="keterangan[<?=$g['guru_id']?>]" 
                                               class="form-control form-control-sm" 
                                               placeholder="Opsional..."
                                               value="<?=htmlspecialchars($current_ket)?>">
                                    </td>
                                    <td>
                                        <?php if ($is_checked): ?>
                                        <span class="badge badge-<?=$badge_class?>">Terdaftar</span>
                                        <?php else: ?>
                                        <span class="badge badge-light">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="card-footer">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label class="d-inline-flex align-items-center mb-0">
                                        <input type="checkbox" id="selectAllFooter" class="mr-2">
                                        Pilih Semua (<?=$total_guru?> guru)
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6 text-right">
                                <button type="submit" name="save_kehadiran" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Simpan Data Kehadiran
                                </button>
                                <a href="<?=url('rapat/detail/' . $rapat_id)?>" class="btn btn-default">
                                    <i class="fas fa-times"></i> Batal
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Help Card -->
        <div class="card card-info collapsed-card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-question-circle"></i> Panduan Penggunaan</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <ul class="mb-0">
                    <li><strong>Centang</strong> nama peserta untuk memasukkan ke daftar kehadiran</li>
                    <li><strong>Pilih status</strong> kehadiran untuk setiap peserta (Hadir/Izin/Sakit/Alpha)</li>
                    <li><strong>Tambahkan keterangan</strong> jika diperlukan (opsional)</li>
                    <li><strong>Gunakan bulk action</strong> untuk menandai beberapa peserta sekaligus</li>
                    <li><strong>Search</strong> untuk mencari peserta berdasarkan nama</li>
                    <li><strong>Klik Simpan</strong> untuk menyimpan semua perubahan</li>
                </ul>
            </div>
        </div>

    </div>
</div>

<script>
// Search functionality
document.getElementById('searchInput').addEventListener('keyup', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('.guru-row');
    
    rows.forEach(row => {
        const name = row.dataset.name;
        if (name.includes(searchTerm)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

// Select all functionality
document.getElementById('selectAll').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.guru-checkbox');
    checkboxes.forEach(cb => cb.checked = this.checked);
    updateBulkToolbar();
});

document.getElementById('selectAllFooter').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.guru-checkbox');
    checkboxes.forEach(cb => cb.checked = this.checked);
    document.getElementById('selectAll').checked = this.checked;
    updateBulkToolbar();
});

// Update bulk toolbar
document.querySelectorAll('.guru-checkbox').forEach(cb => {
    cb.addEventListener('change', updateBulkToolbar);
});

function updateBulkToolbar() {
    const selected = document.querySelectorAll('.guru-checkbox:checked');
    const toolbar = document.getElementById('bulkToolbar');
    const count = document.getElementById('selectedCount');
    
    if (selected.length > 0) {
        toolbar.style.display = 'block';
        count.textContent = selected.length;
        
        // Update hidden input with selected IDs
        const ids = Array.from(selected).map(cb => cb.dataset.guruId);
        const hiddenInputs = ids.map(id => `<input type="hidden" name="selected_guru[]" value="${id}">`).join('');
        document.getElementById('selectedGuruInput').outerHTML = hiddenInputs + '<input type="hidden" name="selected_guru" id="selectedGuruInput">';
    } else {
        toolbar.style.display = 'none';
    }
}

function confirmBulkAction() {
    const action = event.submitter.value;
    const count = document.querySelectorAll('.guru-checkbox:checked').length;
    
    let message = '';
    if (action === 'set_hadir') {
        message = `Tandai ${count} peserta sebagai HADIR?`;
    } else if (action === 'set_izin') {
        message = `Tandai ${count} peserta sebagai IZIN?`;
    } else if (action === 'remove') {
        message = `Hapus ${count} peserta dari daftar kehadiran?`;
    }
    
    return confirm(message);
}

// Form submission confirmation
document.getElementById('mainForm').addEventListener('submit', function(e) {
    const checked = document.querySelectorAll('.guru-checkbox:checked').length;
    if (checked === 0) {
        e.preventDefault();
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'Tidak ada peserta yang dipilih. Minimal pilih 1 peserta.',
            confirmButtonColor: '#4f46e5'
        });
        return false;
    }
    
    // Show loading
    Swal.fire({
        title: 'Menyimpan data...',
        html: 'Mohon tunggu sebentar',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
});

// Auto-check on status change
document.querySelectorAll('.status-select').forEach(select => {
    select.addEventListener('change', function() {
        const row = this.closest('tr');
        const checkbox = row.querySelector('.guru-checkbox');
        if (!checkbox.checked) {
            checkbox.checked = true;
            updateBulkToolbar();
        }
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
$title = "Kelola Kehadiran - SiNora";
require_once __DIR__ . '/../../includes/template.php';
?>
