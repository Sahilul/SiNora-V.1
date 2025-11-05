<?php
require_once __DIR__ . '/../../includes/functions.php';
require_login();
$user = current_user();

// Handle SweetAlert Session Messages
$swal_success = $_SESSION['swal_success'] ?? null;
$swal_error = $_SESSION['swal_error'] ?? null;
unset($_SESSION['swal_success'], $_SESSION['swal_error']);

// Pagination & Search
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;
$search = $_GET['search'] ?? '';
$filter_year = $_GET['year'] ?? '';
$filter_month = $_GET['month'] ?? '';
$filter_jenis = $_GET['jenis'] ?? '';
$sort = $_GET['sort'] ?? 'terbaru';

$where = ["r.status = 'selesai'"];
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

if ($filter_year) {
    $where[] = "YEAR(r.tanggal_mulai) = ?";
    $params[] = $filter_year;
    $types .= 'i';
}

if ($filter_month) {
    $where[] = "MONTH(r.tanggal_mulai) = ?";
    $params[] = $filter_month;
    $types .= 'i';
}

if ($filter_jenis) {
    $where[] = "r.jenis_rapat = ?";
    $params[] = $filter_jenis;
    $types .= 's';
}

$where_clause = 'WHERE ' . implode(' AND ', $where);

// Sorting
$order_by = match($sort) {
    'terlama' => 'r.tanggal_mulai ASC',
    'abjad' => 'r.judul ASC',
    default => 'r.tanggal_mulai DESC'
};

// Count total
$count_sql = "SELECT COUNT(*) as total FROM rapat r $where_clause";
$count_stmt = $conn->prepare($count_sql);
if ($types) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total / $per_page);

// Get data with kehadiran stats
$sql = "SELECT r.rapat_id, r.kode_rapat, r.judul, r.jenis_rapat, r.tanggal_mulai, r.tanggal_selesai, r.tempat,
               u.nama_lengkap as notulis_nama,
               g.nama_lengkap as pimpinan_nama,
               (SELECT COUNT(*) FROM kehadiran k WHERE k.rapat_id = r.rapat_id) as total_peserta,
               (SELECT COUNT(*) FROM kehadiran k WHERE k.rapat_id = r.rapat_id AND k.status_kehadiran='hadir') as total_hadir,
               (SELECT COUNT(*) FROM dokumentasi d WHERE d.rapat_id = r.rapat_id) as total_dokumentasi
        FROM rapat r
        LEFT JOIN users u ON r.notulis_id = u.user_id
        LEFT JOIN guru g ON r.pimpinan_rapat_id = g.guru_id
        $where_clause
        ORDER BY $order_by
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
if ($types) {
    $stmt->bind_param($types . 'ii', ...array_merge($params, [$per_page, $offset]));
} else {
    $stmt->bind_param('ii', $per_page, $offset);
}
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get available years for filter
$years_result = $conn->query("SELECT DISTINCT YEAR(tanggal_mulai) as tahun FROM rapat WHERE status='selesai' ORDER BY tahun DESC");
$available_years = [];
while ($y = $years_result->fetch_assoc()) {
    $available_years[] = $y['tahun'];
}

// Get statistics
$stats = $conn->query("
    SELECT 
        COUNT(*) as total_rapat,
        YEAR(CURDATE()) as tahun_ini,
        (SELECT COUNT(*) FROM rapat WHERE status='selesai' AND YEAR(tanggal_mulai) = YEAR(CURDATE())) as rapat_tahun_ini,
        (SELECT COUNT(*) FROM rapat WHERE status='selesai' AND YEAR(tanggal_mulai) = YEAR(CURDATE())-1) as rapat_tahun_lalu
    FROM rapat WHERE status='selesai'
")->fetch_assoc();

ob_start();
?>

<!-- Content Header -->
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Arsip Rapat</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?= url('/dashboard') ?>">Dashboard</a></li>
                    <li class="breadcrumb-item active">Arsip Rapat</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<!-- Main content -->
<section class="content">
    <div class="container-fluid">

<!-- Statistics Cards -->
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-gradient-primary">
            <div class="inner">
                <h3><?= number_format($stats['total_rapat']) ?></h3>
                <p>Total Arsip Rapat</p>
            </div>
            <div class="icon">
                <i class="fas fa-archive"></i>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-6">
        <div class="small-box bg-gradient-success">
            <div class="inner">
                <h3><?= number_format($stats['rapat_tahun_ini']) ?></h3>
                <p>Rapat Tahun <?= $stats['tahun_ini'] ?></p>
            </div>
            <div class="icon">
                <i class="fas fa-calendar-check"></i>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-6">
        <div class="small-box bg-gradient-info">
            <div class="inner">
                <h3><?= number_format($stats['rapat_tahun_lalu']) ?></h3>
                <p>Rapat Tahun Lalu</p>
            </div>
            <div class="icon">
                <i class="fas fa-history"></i>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-6">
        <div class="small-box bg-gradient-warning">
            <div class="inner">
                <h3><?= number_format($total) ?></h3>
                <p>Hasil Pencarian</p>
            </div>
            <div class="icon">
                <i class="fas fa-filter"></i>
            </div>
        </div>
    </div>
</div>

<!-- Advanced Filters -->
<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-search mr-2"></i>
            Pencarian & Filter Arsip
        </h3>
        <div class="card-tools">
            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                <i class="fas fa-minus"></i>
            </button>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" id="filterForm">
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label>
                            <i class="fas fa-search text-muted"></i>
                            Cari Rapat
                        </label>
                        <input type="text" name="search" class="form-control" 
                               placeholder="Judul, kode, atau tempat..." 
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>
                
                <div class="col-md-2">
                    <div class="form-group">
                        <label>
                            <i class="fas fa-calendar text-muted"></i>
                            Tahun
                        </label>
                        <select name="year" class="form-control">
                            <option value="">Semua Tahun</option>
                            <?php foreach ($available_years as $y): ?>
                                <option value="<?= $y ?>" <?= $filter_year == $y ? 'selected' : '' ?>>
                                    <?= $y ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-2">
                    <div class="form-group">
                        <label>
                            <i class="fas fa-calendar-day text-muted"></i>
                            Bulan
                        </label>
                        <select name="month" class="form-control">
                            <option value="">Semua Bulan</option>
                            <?php
                            $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                                     'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                            for ($m = 1; $m <= 12; $m++):
                            ?>
                                <option value="<?= $m ?>" <?= $filter_month == $m ? 'selected' : '' ?>>
                                    <?= $bulan[$m] ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-2">
                    <div class="form-group">
                        <label>
                            <i class="fas fa-tag text-muted"></i>
                            Jenis Rapat
                        </label>
                        <select name="jenis" class="form-control">
                            <option value="">Semua Jenis</option>
                            <option value="Rapat Dinas" <?= $filter_jenis == 'Rapat Dinas' ? 'selected' : '' ?>>Rapat Dinas</option>
                            <option value="Rapat Koordinasi" <?= $filter_jenis == 'Rapat Koordinasi' ? 'selected' : '' ?>>Rapat Koordinasi</option>
                            <option value="Rapat Evaluasi" <?= $filter_jenis == 'Rapat Evaluasi' ? 'selected' : '' ?>>Rapat Evaluasi</option>
                            <option value="Rapat Pleno" <?= $filter_jenis == 'Rapat Pleno' ? 'selected' : '' ?>>Rapat Pleno</option>
                            <option value="Rapat Umum" <?= $filter_jenis == 'Rapat Umum' ? 'selected' : '' ?>>Rapat Umum</option>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-2">
                    <div class="form-group">
                        <label>
                            <i class="fas fa-sort text-muted"></i>
                            Urutkan
                        </label>
                        <select name="sort" class="form-control">
                            <option value="terbaru" <?= $sort == 'terbaru' ? 'selected' : '' ?>>Terbaru</option>
                            <option value="terlama" <?= $sort == 'terlama' ? 'selected' : '' ?>>Terlama</option>
                            <option value="abjad" <?= $sort == 'abjad' ? 'selected' : '' ?>>A-Z (Judul)</option>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-1">
                    <div class="form-group">
                        <label class="d-block">&nbsp;</label>
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-filter"></i>
                        </button>
                    </div>
                </div>
            </div>
            
            <?php if ($search || $filter_year || $filter_month || $filter_jenis): ?>
            <div class="text-right">
                <a href="<?= url('rapat/arsip') ?>" class="btn btn-sm btn-secondary">
                    <i class="fas fa-times mr-1"></i>
                    Reset Filter
                </a>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Data Table -->
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-list mr-2"></i>
            Daftar Arsip Rapat
        </h3>
        <div class="card-tools">
            <span class="badge badge-primary"><?= number_format($total) ?> Rapat</span>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($rows)): ?>
        <div class="text-center py-5">
            <i class="fas fa-folder-open fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">Tidak ada arsip rapat ditemukan</h5>
            <p class="text-muted">
                <?php if ($search || $filter_year || $filter_month || $filter_jenis): ?>
                    Coba ubah filter pencarian Anda.
                <?php else: ?>
                    Rapat yang sudah selesai akan muncul di sini.
                <?php endif; ?>
            </p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover table-striped m-0">
                <thead class="bg-light">
                    <tr>
                        <th style="width: 50px;" class="text-center">No</th>
                        <th style="width: 120px;">Kode</th>
                        <th>Informasi Rapat</th>
                        <th style="width: 150px;">Waktu</th>
                        <th>Tempat</th>
                        <th style="width: 120px;" class="text-center">Kehadiran</th>
                        <th style="width: 90px;" class="text-center">Foto</th>
                        <th style="width: 150px;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($rows as $idx => $r): 
                        $jenis_badge = match($r['jenis_rapat']) {
                            'Rapat Dinas' => 'badge-primary',
                            'Rapat Koordinasi' => 'badge-info',
                            'Rapat Evaluasi' => 'badge-warning',
                            'Rapat Pleno' => 'badge-danger',
                            default => 'badge-secondary'
                        };
                        $attendance_percentage = $r['total_peserta'] > 0 
                            ? round(($r['total_hadir'] / $r['total_peserta']) * 100) 
                            : 0;
                    ?>
                    <tr>
                        <td class="text-center font-weight-bold"><?= $offset + $idx + 1 ?></td>
                        <td>
                            <code class="bg-light p-1"><?= htmlspecialchars($r['kode_rapat']) ?></code>
                        </td>
                        <td>
                            <div class="mb-1">
                                <strong><?= htmlspecialchars($r['judul']) ?></strong>
                            </div>
                            <div class="small">
                                <span class="badge <?= $jenis_badge ?> mr-1">
                                    <?= htmlspecialchars($r['jenis_rapat']) ?>
                                </span>
                            </div>
                            <div class="small text-muted mt-1">
                                <i class="fas fa-user-tie"></i>
                                Pimpinan: <?= htmlspecialchars($r['pimpinan_nama'] ?? '-') ?>
                            </div>
                            <div class="small text-muted">
                                <i class="fas fa-user-edit"></i>
                                Notulis: <?= htmlspecialchars($r['notulis_nama'] ?? '-') ?>
                            </div>
                        </td>
                        <td>
                            <div class="small">
                                <i class="fas fa-calendar text-primary"></i>
                                <?= date('d M Y', strtotime($r['tanggal_mulai'])) ?>
                            </div>
                            <div class="small text-muted">
                                <i class="fas fa-clock"></i>
                                <?= date('H:i', strtotime($r['tanggal_mulai'])) ?>
                                <?php if ($r['tanggal_selesai']): ?>
                                - <?= date('H:i', strtotime($r['tanggal_selesai'])) ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <i class="fas fa-map-marker-alt text-danger"></i>
                            <?= htmlspecialchars($r['tempat']) ?>
                        </td>
                        <td class="text-center">
                            <div class="small mb-1">
                                <strong><?= $r['total_hadir'] ?>/<?= $r['total_peserta'] ?></strong>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-success" style="width: <?= $attendance_percentage ?>%"></div>
                            </div>
                            <div class="small text-muted mt-1">
                                <?= $attendance_percentage ?>%
                            </div>
                        </td>
                        <td class="text-center">
                            <?php if ($r['total_dokumentasi'] > 0): ?>
                                <span class="badge badge-success">
                                    <i class="fas fa-images"></i>
                                    <?= $r['total_dokumentasi'] ?>
                                </span>
                            <?php else: ?>
                                <span class="badge badge-secondary">
                                    <i class="fas fa-minus"></i>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="<?= url('rapat/detail/' . $r['rapat_id']) ?>" 
                                   class="btn btn-info" title="Detail">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="<?= url('rapat/cetak/' . $r['rapat_id']) ?>" 
                                   class="btn btn-success" title="Cetak Notulen" target="_blank">
                                    <i class="fas fa-print"></i>
                                </a>
                                <a href="<?= url('rapat/download-pdf/' . $r['rapat_id']) ?>" 
                                   class="btn btn-warning btn-download-pdf" 
                                   title="Download PDF"
                                   data-judul="<?= htmlspecialchars($r['judul']) ?>"
                                   data-kode="<?= htmlspecialchars($r['kode_rapat']) ?>">
                                    <i class="fas fa-download"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
    
    <?php if (!empty($rows) && $total_pages > 1): ?>
    <div class="card-footer clearfix">
        <ul class="pagination pagination-sm m-0 float-left">
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="?page=<?= $page-1 ?><?= $search ? '&search='.urlencode($search) : '' ?><?= $filter_year ? '&year='.$filter_year : '' ?><?= $filter_month ? '&month='.$filter_month : '' ?><?= $filter_jenis ? '&jenis='.urlencode($filter_jenis) : '' ?><?= $sort != 'terbaru' ? '&sort='.$sort : '' ?>">
                    <i class="fas fa-chevron-left"></i>
                </a>
            </li>
            
            <?php
            // Smart pagination
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            
            if ($start_page > 1):
            ?>
                <li class="page-item">
                    <a class="page-link" href="?page=1<?= $search ? '&search='.urlencode($search) : '' ?><?= $filter_year ? '&year='.$filter_year : '' ?><?= $filter_month ? '&month='.$filter_month : '' ?><?= $filter_jenis ? '&jenis='.urlencode($filter_jenis) : '' ?><?= $sort != 'terbaru' ? '&sort='.$sort : '' ?>">1</a>
                </li>
                <?php if ($start_page > 2): ?>
                    <li class="page-item disabled"><span class="page-link">...</span></li>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?><?= $search ? '&search='.urlencode($search) : '' ?><?= $filter_year ? '&year='.$filter_year : '' ?><?= $filter_month ? '&month='.$filter_month : '' ?><?= $filter_jenis ? '&jenis='.urlencode($filter_jenis) : '' ?><?= $sort != 'terbaru' ? '&sort='.$sort : '' ?>">
                        <?= $i ?>
                    </a>
                </li>
            <?php endfor; ?>
            
            <?php if ($end_page < $total_pages): ?>
                <?php if ($end_page < $total_pages - 1): ?>
                    <li class="page-item disabled"><span class="page-link">...</span></li>
                <?php endif; ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?= $total_pages ?><?= $search ? '&search='.urlencode($search) : '' ?><?= $filter_year ? '&year='.$filter_year : '' ?><?= $filter_month ? '&month='.$filter_month : '' ?><?= $filter_jenis ? '&jenis='.urlencode($filter_jenis) : '' ?><?= $sort != 'terbaru' ? '&sort='.$sort : '' ?>"><?= $total_pages ?></a>
                </li>
            <?php endif; ?>
            
            <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                <a class="page-link" href="?page=<?= $page+1 ?><?= $search ? '&search='.urlencode($search) : '' ?><?= $filter_year ? '&year='.$filter_year : '' ?><?= $filter_month ? '&month='.$filter_month : '' ?><?= $filter_jenis ? '&jenis='.urlencode($filter_jenis) : '' ?><?= $sort != 'terbaru' ? '&sort='.$sort : '' ?>">
                    <i class="fas fa-chevron-right"></i>
                </a>
            </li>
        </ul>
        
        <div class="float-right text-muted small mt-2">
            Menampilkan <?= count($rows) ?> dari <?= number_format($total) ?> arsip rapat
            <span class="ml-2">
                (Halaman <?= $page ?> dari <?= $total_pages ?>)
            </span>
        </div>
    </div>
    <?php endif; ?>
</div>

    </div>
</section>

<script>
// SweetAlert for Session Messages
<?php if ($swal_success): ?>
Swal.fire({
    icon: 'success',
    title: 'Berhasil!',
    text: '<?= addslashes($swal_success) ?>',
    timer: 3000,
    showConfirmButton: false,
    toast: true,
    position: 'top-end'
});
<?php endif; ?>

<?php if ($swal_error): ?>
Swal.fire({
    icon: 'error',
    title: 'Gagal!',
    text: '<?= addslashes($swal_error) ?>',
    confirmButtonText: 'OK'
});
<?php endif; ?>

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
</script>

<?php
$content = ob_get_clean();
$title = "Arsip Rapat - SiNora";
require_once __DIR__ . '/../../includes/template.php';
?>
