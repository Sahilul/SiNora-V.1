<?php
require_once __DIR__ . '/../../includes/functions.php';
require_login();
$user = current_user();

// Admin-only access
if ($user['role'] !== 'admin') {
    set_flash('danger', 'Hanya admin yang dapat mengakses halaman ini.');
    redirect_to(url('dashboard'));
}

// Handle delete
if (isset($_POST['delete_id'])) {
    $delete_id = (int)$_POST['delete_id'];
    if ($delete_id !== $user['user_id']) { // Prevent self-delete
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->bind_param('i', $delete_id);
        if ($stmt->execute()) {
            $_SESSION['swal_success'] = 'User berhasil dihapus!';
        } else {
            $_SESSION['swal_error'] = 'Gagal menghapus user!';
        }
    } else {
        $_SESSION['swal_error'] = 'Tidak dapat menghapus akun sendiri!';
    }
    redirect_to(url('users'));
}

// Pagination & Search
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 15;
$offset = ($page - 1) * $per_page;
$search = $_GET['search'] ?? '';
$filter_role = $_GET['role'] ?? '';
$filter_status = $_GET['status'] ?? '';

$where = [];
$params = [];
$types = '';

if ($search) {
    $where[] = "(username LIKE ? OR nama_lengkap LIKE ? OR email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss';
}

if ($filter_role) {
    $where[] = "role = ?";
    $params[] = $filter_role;
    $types .= 's';
}

if ($filter_status) {
    $where[] = "status = ?";
    $params[] = $filter_status;
    $types .= 's';
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Count total
$count_sql = "SELECT COUNT(*) as total FROM users $where_clause";
$count_stmt = $conn->prepare($count_sql);
if ($types) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total / $per_page);

// Get data
$sql = "SELECT user_id, username, nama_lengkap, email, role, status, last_login, created_at 
        FROM users 
        $where_clause
        ORDER BY created_at DESC 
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
                <h1 class="m-0"><i class="fas fa-users-cog"></i> Manajemen User</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?=url('dashboard')?>">Dashboard</a></li>
                    <li class="breadcrumb-item active">User</li>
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

        <div class="card card-danger card-outline">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-user-shield"></i> Daftar User System
                </h3>
                <div class="card-tools">
                    <a href="<?=url('users/tambah')?>" class="btn btn-danger btn-sm">
                        <i class="fas fa-user-plus"></i> Tambah User
                    </a>
                </div>
            </div>
            
            <!-- Filter & Search -->
            <div class="card-body">
                <form method="GET" class="row g-3 mb-3">
                    <div class="col-md-5">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Cari username, nama, email..." 
                                   value="<?=htmlspecialchars($search)?>">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select name="role" class="form-control">
                            <option value="">-- Semua Role --</option>
                            <option value="admin" <?=$filter_role=='admin'?'selected':''?>>Admin</option>
                            <option value="notulis" <?=$filter_role=='notulis'?'selected':''?>>Notulis</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="status" class="form-control">
                            <option value="">-- Semua Status --</option>
                            <option value="aktif" <?=$filter_status=='aktif'?'selected':''?>>Aktif</option>
                            <option value="nonaktif" <?=$filter_status=='nonaktif'?'selected':''?>>Non-Aktif</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <a href="<?=url('users')?>" class="btn btn-secondary btn-block">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </div>
                </form>

                <!-- Table -->
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th width="60">ID</th>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Last Login</th>
                                <th width="100">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="fas fa-user-slash fa-3x mb-3 d-block"></i>
                                    <strong>Tidak ada data user</strong><br>
                                    <small>Tambahkan user untuk memulai</small>
                                </td>
                            </tr>
                            <?php else: foreach($rows as $row): ?>
                            <tr>
                                <td><code>#<?=$row['user_id']?></code></td>
                                <td>
                                    <strong><?=htmlspecialchars($row['username'])?></strong>
                                    <?php if ($row['user_id'] === $user['user_id']): ?>
                                        <span class="badge badge-info ml-1">
                                            <i class="fas fa-user"></i> You
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?=htmlspecialchars($row['nama_lengkap'])?></td>
                                <td>
                                    <?php if (!empty($row['email'])): ?>
                                        <i class="fas fa-envelope"></i> <?=htmlspecialchars($row['email'])?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['role'] === 'admin'): ?>
                                        <span class="badge badge-danger">
                                            <i class="fas fa-user-shield"></i> Admin
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">
                                            <i class="fas fa-user-edit"></i> Notulis
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['status'] === 'aktif'): ?>
                                        <span class="badge badge-success">
                                            <i class="fas fa-check-circle"></i> Aktif
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">
                                            <i class="fas fa-ban"></i> Non-Aktif
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['last_login']): ?>
                                        <small class="text-muted">
                                            <?=date('d M Y', strtotime($row['last_login']))?><br>
                                            <?=date('H:i', strtotime($row['last_login']))?>
                                        </small>
                                    <?php else: ?>
                                        <small class="text-muted">Belum login</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?=url('users/edit/' . $row['user_id'])?>" 
                                           class="btn btn-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($row['user_id'] !== $user['user_id']): ?>
                                        <button type="button" class="btn btn-danger btn-delete-user" 
                                                data-id="<?=$row['user_id']?>" 
                                                data-nama="<?=htmlspecialchars($row['username'])?>"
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
                        <a class="page-link" href="?page=<?=$page-1?>&search=<?=urlencode($search)?>&role=<?=urlencode($filter_role)?>&status=<?=urlencode($filter_status)?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <li class="page-item <?=$i == $page ? 'active' : ''?>">
                        <a class="page-link" href="?page=<?=$i?>&search=<?=urlencode($search)?>&role=<?=urlencode($filter_role)?>&status=<?=urlencode($filter_status)?>">
                            <?=$i?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?=$page+1?>&search=<?=urlencode($search)?>&role=<?=urlencode($filter_role)?>&status=<?=urlencode($filter_status)?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
                <div class="float-left">
                    <small class="text-muted">
                        Menampilkan <?=min($offset + 1, $total)?> - <?=min($offset + $per_page, $total)?> dari <?=$total?> user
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
document.querySelectorAll('.btn-delete-user').forEach(btn => {
    btn.addEventListener('click', function() {
        const userId = this.getAttribute('data-id');
        const userName = this.getAttribute('data-nama');
        
        Swal.fire({
            title: 'Hapus User?',
            text: `Apakah Anda yakin ingin menghapus user "${userName}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus!',
            cancelButtonText: '<i class="fas fa-times"></i> Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('deleteId').value = userId;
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
$title = "Manajemen User - SiNora";
require_once __DIR__ . '/../../includes/template.php';
?>
