<?php
require_once __DIR__ . '/../../includes/functions.php';
require_login();
$user = current_user();

// Handle delete (admin only)
if (isset($_POST['delete_id']) && $user['role'] === 'admin') {
    $delete_id = (int)$_POST['delete_id'];
    $stmt = $conn->prepare("DELETE FROM guru WHERE guru_id = ?");
    $stmt->bind_param('i', $delete_id);
    if ($stmt->execute()) {
        $_SESSION['swal_success'] = 'Data guru berhasil dihapus!';
    } else {
        $_SESSION['swal_error'] = 'Gagal menghapus data guru!';
    }
    redirect_to(url('guru'));
}

// Pagination & Search
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 15;
$offset = ($page - 1) * $per_page;
$search = $_GET['search'] ?? '';
$filter_status = $_GET['status'] ?? '';

$where = [];
$params = [];
$types = '';

if ($search) {
    $where[] = "(nama_lengkap LIKE ? OR nip LIKE ? OR jabatan LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss';
}

if ($filter_status) {
    $where[] = "status = ?";
    $params[] = $filter_status;
    $types .= 's';
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Count total
$count_sql = "SELECT COUNT(*) as total FROM guru $where_clause";
$count_stmt = $conn->prepare($count_sql);
if ($types) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total / $per_page);

// Get data
$sql = "SELECT * FROM guru 
        $where_clause
        ORDER BY nama_lengkap ASC 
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
                <h1 class="m-0"><i class="fas fa-chalkboard-teacher"></i> Data Guru</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?=url('dashboard')?>">Dashboard</a></li>
                    <li class="breadcrumb-item active">Data Guru</li>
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

        <div class="card card-success card-outline">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-users"></i> Daftar Guru
                </h3>
                <?php if ($user['role'] === 'admin'): ?>
                <div class="card-tools">
                    <a href="<?=url('guru/tambah')?>" class="btn btn-success btn-sm">
                        <i class="fas fa-plus"></i> Tambah Guru
                    </a>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Filter & Search -->
            <div class="card-body">
                <form method="GET" class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Cari nama, jabatan..." 
                                   value="<?=htmlspecialchars($search)?>">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select name="status" class="form-control">
                            <option value="">-- Semua Status --</option>
                            <option value="aktif" <?=$filter_status=='aktif'?'selected':''?>>Aktif</option>
                            <option value="nonaktif" <?=$filter_status=='nonaktif'?'selected':''?>>Non-Aktif</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <a href="<?=url('guru')?>" class="btn btn-secondary btn-block">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </div>
                </form>

                <!-- Table -->
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th width="80">ID Guru</th>
                                <th>Nama Lengkap</th>
                                <th>Jabatan</th>
                                <th>No. HP</th>
                                <th>Status</th>
                                <?php if ($user['role'] === 'admin'): ?>
                                <th width="120">Aksi</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="<?=$user['role']==='admin'?6:5?>" class="text-center text-muted py-4">
                                    <i class="fas fa-user-friends fa-3x mb-3 d-block"></i>
                                    <strong>Tidak ada data guru</strong><br>
                                    <small>Tambahkan data guru untuk memulai</small>
                                </td>
                            </tr>
                            <?php else: foreach($rows as $row): ?>
                            <tr>
                                <td><span class="badge badge-secondary">G-<?=str_pad($row['guru_id'], 4, '0', STR_PAD_LEFT)?></span></td>
                                <td>
                                    <strong><?=htmlspecialchars($row['nama_lengkap'])?></strong>
                                </td>
                                <td><?=htmlspecialchars($row['jabatan'] ?? '-')?></td>
                                <td>
                                    <?php if (!empty($row['no_hp'])): ?>
                                        <i class="fas fa-phone"></i> <?=htmlspecialchars($row['no_hp'])?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['status'] == 'aktif'): ?>
                                        <span class="badge badge-success">
                                            <i class="fas fa-check-circle"></i> Aktif
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">
                                            <i class="fas fa-times-circle"></i> Non-Aktif
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($user['role'] === 'admin'): ?>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?=url('guru/edit/' . $row['guru_id'])?>" 
                                           class="btn btn-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="btn btn-danger btn-delete-guru" 
                                                data-id="<?=$row['guru_id']?>" 
                                                data-nama="<?=htmlspecialchars($row['nama_lengkap'])?>"
                                                title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                                <?php endif; ?>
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
                        <a class="page-link" href="?page=<?=$page-1?>&search=<?=urlencode($search)?>&status=<?=urlencode($filter_status)?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <li class="page-item <?=$i == $page ? 'active' : ''?>">
                        <a class="page-link" href="?page=<?=$i?>&search=<?=urlencode($search)?>&status=<?=urlencode($filter_status)?>">
                            <?=$i?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?=$page+1?>&search=<?=urlencode($search)?>&status=<?=urlencode($filter_status)?>">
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
document.querySelectorAll('.btn-delete-guru').forEach(btn => {
    btn.addEventListener('click', function() {
        const guruId = this.getAttribute('data-id');
        const guruNama = this.getAttribute('data-nama');
        
        Swal.fire({
            title: 'Hapus Data Guru?',
            text: `Apakah Anda yakin ingin menghapus guru "${guruNama}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus!',
            cancelButtonText: '<i class="fas fa-times"></i> Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('deleteId').value = guruId;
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
$title = "Data Guru - SiNora";
require_once __DIR__ . '/../../includes/template.php';
?>
