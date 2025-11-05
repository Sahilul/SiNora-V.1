<?php
require_once __DIR__ . '/../../includes/functions.php';
require_login();
$user = current_user();

// Handle delete
if (isset($_POST['delete_id']) && $user['role'] === 'admin') {
    $delete_id = (int)$_POST['delete_id'];
    $stmt = $conn->prepare("DELETE FROM rapat WHERE rapat_id = ?");
    $stmt->bind_param('i', $delete_id);
    if ($stmt->execute()) {
        $_SESSION['swal_success'] = 'Data rapat berhasil dihapus!';
    } else {
        $_SESSION['swal_error'] = 'Gagal menghapus data rapat!';
    }
    redirect_to(url('rapat'));
}

// Pagination & Search
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 15;
$offset = ($page - 1) * $per_page;
$search = $_GET['search'] ?? '';
$filter_status = $_GET['status'] ?? '';
$filter_jenis = $_GET['jenis'] ?? '';

$where = [];
$params = [];
$types = '';

if ($user['role'] !== 'admin') {
    $where[] = "r.created_by = ?";
    $params[] = $user['user_id'];
    $types .= 'i';
}

if ($search) {
    $where[] = "(r.judul LIKE ? OR r.kode_rapat LIKE ? OR r.tempat LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss';
}

if ($filter_status) {
    $where[] = "r.status = ?";
    $params[] = $filter_status;
    $types .= 's';
}

if ($filter_jenis) {
    $where[] = "r.jenis_rapat = ?";
    $params[] = $filter_jenis;
    $types .= 's';
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Count total
$count_sql = "SELECT COUNT(*) as total FROM rapat r $where_clause";
$count_stmt = $conn->prepare($count_sql);
if ($types) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total / $per_page);

// Get data with JOIN
$sql = "SELECT r.rapat_id, r.kode_rapat, r.judul, r.jenis_rapat, r.tanggal_mulai, r.tanggal_selesai, r.tempat, r.status,
               u.nama_lengkap as notulis_nama,
               g.nama_lengkap as pimpinan_nama,
               (SELECT COUNT(*) FROM kehadiran k WHERE k.rapat_id = r.rapat_id) as total_peserta
        FROM rapat r
        LEFT JOIN users u ON r.notulis_id = u.user_id
        LEFT JOIN guru g ON r.pimpinan_rapat_id = g.guru_id
        $where_clause
        ORDER BY r.tanggal_mulai DESC 
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
if ($types) {
    $stmt->bind_param($types . 'ii', ...array_merge($params, [$per_page, $offset]));
} else {
    $stmt->bind_param('ii', $per_page, $offset);
}
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

ob_start();
?>

<!-- Content Header -->
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><i class="fas fa-clipboard-list"></i> Data Rapat</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?=url('dashboard')?>">Dashboard</a></li>
                    <li class="breadcrumb-item active">Data Rapat</li>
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
                    <i class="fas fa-list"></i> Daftar Rapat
                </h3>
                <div class="card-tools">
                    <a href="<?=url('rapat/buat')?>" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Buat Rapat Baru
                    </a>
                </div>
            </div>
            
            <!-- Filter & Search -->
            <div class="card-body">
                <form method="GET" class="row g-3 mb-3">
                    <div class="col-md-4">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Cari judul, kode, tempat..." 
                                   value="<?=htmlspecialchars($search)?>">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select name="jenis" class="form-control">
                            <option value="">-- Semua Jenis --</option>
                            <option value="Rutin" <?=$filter_jenis=='Rutin'?'selected':''?>>Rutin</option>
                            <option value="Insidental" <?=$filter_jenis=='Insidental'?'selected':''?>>Insidental</option>
                            <option value="Evaluasi" <?=$filter_jenis=='Evaluasi'?'selected':''?>>Evaluasi</option>
                            <option value="Koordinasi" <?=$filter_jenis=='Koordinasi'?'selected':''?>>Koordinasi</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-control">
                            <option value="">-- Semua Status --</option>
                            <option value="pending" <?=$filter_status=='pending'?'selected':''?>>Pending</option>
                            <option value="selesai" <?=$filter_status=='selesai'?'selected':''?>>Selesai</option>
                            <option value="dibatalkan" <?=$filter_status=='dibatalkan'?'selected':''?>>Dibatalkan</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <a href="<?=url('rapat')?>" class="btn btn-secondary btn-block">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </div>
                </form>

                <!-- Table -->
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th width="100">Kode</th>
                                <th>Judul Rapat</th>
                                <th>Jenis</th>
                                <th>Tanggal</th>
                                <th>Tempat</th>
                                <th>Peserta</th>
                                <th>Status</th>
                                <th width="150">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                    <strong>Tidak ada data rapat</strong><br>
                                    <small>Buat rapat baru untuk memulai</small>
                                </td>
                            </tr>
                            <?php else: foreach($rows as $row): ?>
                            <tr>
                                <td><code><?=htmlspecialchars($row['kode_rapat'])?></code></td>
                                <td>
                                    <strong><?=htmlspecialchars($row['judul'])?></strong><br>
                                    <small class="text-muted">
                                        <i class="fas fa-user"></i> <?=htmlspecialchars($row['pimpinan_nama'] ?? '-')?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge badge-info">
                                        <?=htmlspecialchars($row['jenis_rapat'] ?? 'Umum')?>
                                    </span>
                                </td>
                                <td>
                                    <small>
                                        <i class="far fa-calendar"></i> <?=date('d/m/Y', strtotime($row['tanggal_mulai']))?><br>
                                        <i class="far fa-clock"></i> <?=date('H:i', strtotime($row['tanggal_mulai']))?> - <?=date('H:i', strtotime($row['tanggal_selesai']))?>
                                    </small>
                                </td>
                                <td>
                                    <small><i class="fas fa-map-marker-alt"></i> <?=htmlspecialchars($row['tempat'])?></small>
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-secondary"><?=$row['total_peserta']?> orang</span>
                                </td>
                                <td>
                                    <?php 
                                    $badge_class = 'secondary';
                                    if ($row['status'] == 'selesai') $badge_class = 'success';
                                    elseif ($row['status'] == 'pending') $badge_class = 'warning';
                                    elseif ($row['status'] == 'dibatalkan') $badge_class = 'danger';
                                    ?>
                                    <span class="badge badge-<?=$badge_class?>">
                                        <?=ucfirst($row['status'])?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?=url('rapat/detail/' . $row['rapat_id'])?>" 
                                           class="btn btn-info" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if ($user['role'] === 'admin' || $row['created_by'] == $user['user_id']): ?>
                                        <a href="<?=url('rapat/edit/' . $row['rapat_id'])?>" 
                                           class="btn btn-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php endif; ?>
                                        <a href="<?=url('rapat/cetak/' . $row['rapat_id'])?>" 
                                           class="btn btn-secondary" title="Cetak" target="_blank">
                                            <i class="fas fa-print"></i>
                                        </a>
                                        <a href="<?=url('rapat/download-pdf/' . $row['rapat_id'])?>" 
                                           class="btn btn-success btn-download-pdf" 
                                           title="Download PDF"
                                           data-judul="<?=htmlspecialchars($row['judul'])?>"
                                           data-kode="<?=htmlspecialchars($row['kode_rapat'])?>">
                                            <i class="fas fa-download"></i>
                                        </a>
                                        <?php if ($user['role'] === 'admin'): ?>
                                        <button type="button" class="btn btn-danger btn-delete-rapat" 
                                                data-id="<?=$row['rapat_id']?>" 
                                                data-judul="<?=htmlspecialchars($row['judul'])?>"
                                                title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="card-footer clearfix">
                <ul class="pagination pagination-sm m-0 float-right">
                    <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?=$page-1?>&search=<?=urlencode($search)?>&status=<?=urlencode($filter_status)?>&jenis=<?=urlencode($filter_jenis)?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <li class="page-item <?=$i == $page ? 'active' : ''?>">
                        <a class="page-link" href="?page=<?=$i?>&search=<?=urlencode($search)?>&status=<?=urlencode($filter_status)?>&jenis=<?=urlencode($filter_jenis)?>">
                            <?=$i?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?=$page+1?>&search=<?=urlencode($search)?>&status=<?=urlencode($filter_status)?>&jenis=<?=urlencode($filter_jenis)?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
                <div class="float-left">
                    <small class="text-muted">
                        Menampilkan <?=min($offset + 1, $total)?> - <?=min($offset + $per_page, $total)?> dari <?=$total?> data
                    </small>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Hidden Form for Delete -->
<form id="deleteForm" method="POST" style="display: none;">
    <input type="hidden" name="delete_id" id="deleteId">
</form>

<script>
// SweetAlert for Delete Confirmation
document.querySelectorAll('.btn-delete-rapat').forEach(btn => {
    btn.addEventListener('click', function() {
        const rapatId = this.getAttribute('data-id');
        const rapatJudul = this.getAttribute('data-judul');
        
        Swal.fire({
            title: 'Hapus Rapat?',
            text: `Apakah Anda yakin ingin menghapus rapat "${rapatJudul}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus!',
            cancelButtonText: '<i class="fas fa-times"></i> Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('deleteId').value = rapatId;
                document.getElementById('deleteForm').submit();
            }
        });
    });
});

// SweetAlert for Download PDF Confirmation
document.querySelectorAll('.btn-download-pdf').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        const url = this.href;
        const judul = this.dataset.judul;
        const kode = this.dataset.kode;
        
        Swal.fire({
            icon: 'question',
            title: 'Download PDF?',
            html: `
                <div class="text-left">
                    <p><strong>Kode:</strong> ${kode}</p>
                    <p><strong>Judul:</strong> ${judul}</p>
                    <p class="text-muted small mt-2">File PDF akan diunduh ke komputer Anda.</p>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-download mr-1"></i> Download',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading
                Swal.fire({
                    title: 'Memproses...',
                    html: 'Sedang membuat file PDF...',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                // Download file
                window.location.href = url;
                
                // Show success after delay
                setTimeout(() => {
                    Swal.fire({
                        icon: 'success',
                        title: 'Download Dimulai!',
                        text: 'File PDF sedang diunduh...',
                        timer: 2000,
                        showConfirmButton: false,
                        toast: true,
                        position: 'top-end'
                    });
                }, 1500);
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
$title = "Data Rapat - SiNora";
require_once __DIR__ . '/../../includes/template.php';
?>
