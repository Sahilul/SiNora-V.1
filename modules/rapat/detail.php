<?php
require_once __DIR__ . '/../../includes/functions.php';
require_login();
$user = current_user();

// Get ID from URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    set_flash('danger', 'ID rapat tidak valid');
    redirect_to(url('rapat'));
}

// Get rapat data
$stmt = $conn->prepare("
    SELECT r.*, 
           u.nama_lengkap as notulis_nama,
           g.nama_lengkap as pimpinan_nama,
           g.jabatan as pimpinan_jabatan
    FROM rapat r
    LEFT JOIN users u ON r.notulis_id = u.user_id
    LEFT JOIN guru g ON r.pimpinan_rapat_id = g.guru_id
    WHERE r.rapat_id = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$rapat = $stmt->get_result()->fetch_assoc();

if (!$rapat) {
    set_flash('danger', 'Rapat tidak ditemukan');
    redirect_to(url('rapat'));
}

// Get kehadiran
$kehadiran_stmt = $conn->prepare("
    SELECT k.*, g.nama_lengkap, g.jabatan
    FROM kehadiran k
    JOIN guru g ON k.guru_id = g.guru_id
    WHERE k.rapat_id = ?
    ORDER BY g.nama_lengkap
");
$kehadiran_stmt->bind_param('i', $id);
$kehadiran_stmt->execute();
$kehadiran_list = $kehadiran_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Count kehadiran stats
$hadir = count(array_filter($kehadiran_list, fn($k) => $k['status_kehadiran'] === 'hadir'));
$total = count($kehadiran_list);

// Get dokumentasi
$dok_stmt = $conn->prepare("
    SELECT d.*, u.nama_lengkap as uploader_nama
    FROM dokumentasi d
    LEFT JOIN users u ON d.uploaded_by = u.user_id
    WHERE d.rapat_id = ?
    ORDER BY d.urutan, d.created_at
");
$dok_stmt->bind_param('i', $id);
$dok_stmt->execute();
$dokumentasi_list = $dok_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

ob_start();
?>

<!-- Content Header -->
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">
                    <i class="fas fa-clipboard-list"></i> Detail Rapat
                </h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?=url('dashboard')?>">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?=url('rapat')?>">Rapat</a></li>
                    <li class="breadcrumb-item active">Detail</li>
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

        <!-- Action Buttons -->
        <div class="mb-3">
            <a href="<?=url('rapat/cetak/' . $id)?>" class="btn btn-success" target="_blank">
                <i class="fas fa-print"></i> Cetak Notulensi
            </a>
            <a href="<?=url('rapat/download-pdf/' . $id)?>" 
               class="btn btn-info btn-download-pdf"
               data-judul="<?=htmlspecialchars($rapat['judul'])?>"
               data-kode="<?=htmlspecialchars($rapat['kode_rapat'])?>">
                <i class="fas fa-download"></i> Download PDF
            </a>
            <a href="<?=url('rapat/edit/' . $id)?>" class="btn btn-warning">
                <i class="fas fa-edit"></i> Edit Rapat
            </a>
            <a href="<?=url('rapat')?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>

        <!-- Info Card -->
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-info-circle"></i> Informasi Rapat
                </h3>
                <div class="card-tools">
                    <span class="badge badge-light">
                        <i class="fas fa-barcode"></i> <?=htmlspecialchars($rapat['kode_rapat'])?>
                    </span>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <dl class="row">
                            <dt class="col-sm-4">Judul Rapat</dt>
                            <dd class="col-sm-8">
                                <strong><?=htmlspecialchars($rapat['judul'])?></strong>
                            </dd>
                            
                            <dt class="col-sm-4">Jenis Rapat</dt>
                            <dd class="col-sm-8">
                                <?php if (!empty($rapat['jenis_rapat'])): ?>
                                    <span class="badge badge-info">
                                        <?=htmlspecialchars($rapat['jenis_rapat'])?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </dd>
                            
                            <dt class="col-sm-4">Tanggal Mulai</dt>
                            <dd class="col-sm-8">
                                <i class="fas fa-calendar-alt"></i> 
                                <?=date('d F Y, H:i', strtotime($rapat['tanggal_mulai']))?>
                            </dd>
                            
                            <dt class="col-sm-4">Tanggal Selesai</dt>
                            <dd class="col-sm-8">
                                <?php if ($rapat['tanggal_selesai']): ?>
                                    <i class="fas fa-calendar-check"></i> 
                                    <?=date('d F Y, H:i', strtotime($rapat['tanggal_selesai']))?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <dl class="row">
                            <dt class="col-sm-4">Tempat</dt>
                            <dd class="col-sm-8">
                                <i class="fas fa-map-marker-alt"></i> 
                                <?=htmlspecialchars($rapat['tempat'])?>
                            </dd>
                            
                            <dt class="col-sm-4">Pimpinan Rapat</dt>
                            <dd class="col-sm-8">
                                <i class="fas fa-user-tie"></i> 
                                <?=htmlspecialchars($rapat['pimpinan_nama'])?>
                                <?php if ($rapat['pimpinan_jabatan']): ?>
                                    <br><small class="text-muted"><?=htmlspecialchars($rapat['pimpinan_jabatan'])?></small>
                                <?php endif; ?>
                            </dd>
                            
                            <dt class="col-sm-4">Notulis</dt>
                            <dd class="col-sm-8">
                                <i class="fas fa-user-edit"></i> 
                                <?=htmlspecialchars($rapat['notulis_nama'])?>
                            </dd>
                            
                            <dt class="col-sm-4">Status</dt>
                            <dd class="col-sm-8">
                                <?php if ($rapat['status'] === 'selesai'): ?>
                                    <span class="badge badge-success">
                                        <i class="fas fa-check-circle"></i> Selesai
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">
                                        <i class="fas fa-hourglass-half"></i> Draft
                                    </span>
                                <?php endif; ?>
                            </dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="card card-primary card-outline card-outline-tabs">
            <div class="card-header p-0 border-bottom-0">
                <ul class="nav nav-tabs" id="rapatTab" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="notulen-tab" data-toggle="pill" href="#notulen" role="tab">
                            <i class="fas fa-file-alt"></i> Notulensi
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="kehadiran-tab" data-toggle="pill" href="#kehadiran" role="tab">
                            <i class="fas fa-users"></i> Kehadiran 
                            <span class="badge badge-info"><?=$total?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="dokumentasi-tab" data-toggle="pill" href="#dokumentasi" role="tab">
                            <i class="fas fa-camera"></i> Dokumentasi 
                            <span class="badge badge-info"><?=count($dokumentasi_list)?></span>
                        </a>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content" id="rapatTabContent">
                    
                    <!-- Notulensi Tab -->
                    <div class="tab-pane fade show active" id="notulen" role="tabpanel">
                        
                        <div class="mb-4">
                            <h5 class="text-primary"><i class="fas fa-door-open"></i> Pembukaan</h5>
                            <div class="callout callout-info">
                                <?php if ($rapat['pembukaan']): ?>
                                    <?=nl2br(htmlspecialchars($rapat['pembukaan']))?>
                                <?php else: ?>
                                    <em class="text-muted">Belum diisi</em>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-4">
                            <h5 class="text-primary"><i class="fas fa-comment-dots"></i> Pembahasan</h5>
                            <div class="callout callout-warning">
                                <?php if ($rapat['pembahasan']): ?>
                                    <?=nl2br(htmlspecialchars($rapat['pembahasan']))?>
                                <?php else: ?>
                                    <em class="text-muted">Belum diisi</em>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-4">
                            <h5 class="text-primary"><i class="fas fa-check-double"></i> Hasil Keputusan</h5>
                            <div class="callout callout-success">
                                <?php if ($rapat['hasil_keputusan']): ?>
                                    <?=nl2br(htmlspecialchars($rapat['hasil_keputusan']))?>
                                <?php else: ?>
                                    <em class="text-muted">Belum diisi</em>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>

                    <!-- Kehadiran Tab -->
                    <div class="tab-pane fade" id="kehadiran" role="tabpanel">
                        
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h5 class="mb-0">Daftar Kehadiran Peserta</h5>
                                <?php if ($total > 0): ?>
                                <small class="text-muted">
                                    Hadir: <?=$hadir?> dari <?=$total?> peserta 
                                    (<?=round(($hadir/$total)*100)?>%)
                                </small>
                                <?php endif; ?>
                            </div>
                            <a href="<?=url('rapat/kehadiran/' . $id)?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-user-check"></i> Kelola Kehadiran
                            </a>
                        </div>

                        <?php if (empty($kehadiran_list)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-users-slash fa-4x text-muted mb-3"></i>
                            <h5 class="text-muted">Belum ada data kehadiran</h5>
                            <p class="text-muted">Tambahkan peserta rapat untuk memulai</p>
                            <a href="<?=url('rapat/kehadiran/' . $id)?>" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Tambah Kehadiran
                            </a>
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th width="50">No</th>
                                        <th>Nama</th>
                                        <th>Jabatan</th>
                                        <th width="120">Status</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($kehadiran_list as $idx => $k): ?>
                                    <tr>
                                        <td><?=$idx + 1?></td>
                                        <td><?=htmlspecialchars($k['nama_lengkap'])?></td>
                                        <td><?=htmlspecialchars($k['jabatan'] ?? '-')?></td>
                                        <td>
                                            <?php if ($k['status_kehadiran'] === 'hadir'): ?>
                                                <span class="badge badge-success">
                                                    <i class="fas fa-check"></i> Hadir
                                                </span>
                                            <?php elseif ($k['status_kehadiran'] === 'izin'): ?>
                                                <span class="badge badge-warning">
                                                    <i class="fas fa-envelope"></i> Izin
                                                </span>
                                            <?php elseif ($k['status_kehadiran'] === 'sakit'): ?>
                                                <span class="badge badge-info">
                                                    <i class="fas fa-notes-medical"></i> Sakit
                                                </span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">
                                                    <i class="fas fa-times"></i> Tanpa Keterangan
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?=htmlspecialchars($k['keterangan'] ?? '-')?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>

                    </div>

                    <!-- Dokumentasi Tab -->
                    <div class="tab-pane fade" id="dokumentasi" role="tabpanel">
                        
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0">Dokumentasi Kegiatan</h5>
                            <a href="<?=url('rapat/dokumentasi/' . $id)?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-upload"></i> Upload Dokumentasi
                            </a>
                        </div>

                        <?php if (empty($dokumentasi_list)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-images fa-4x text-muted mb-3"></i>
                            <h5 class="text-muted">Belum ada dokumentasi</h5>
                            <p class="text-muted">Upload foto dokumentasi kegiatan rapat</p>
                            <a href="<?=url('rapat/dokumentasi/' . $id)?>" class="btn btn-primary">
                                <i class="fas fa-upload"></i> Upload Foto
                            </a>
                        </div>
                        <?php else: ?>
                        <div class="row">
                            <?php foreach($dokumentasi_list as $dok): ?>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="card">
                                    <img src="<?=url('uploads/' . $dok['nama_file'])?>" 
                                         class="card-img-top" 
                                         alt="Dokumentasi" 
                                         style="height: 200px; object-fit: cover; cursor: pointer;"
                                         onclick="window.open(this.src, '_blank')">
                                    <div class="card-body p-2">
                                        <?php if ($dok['caption']): ?>
                                        <p class="small mb-1"><?=htmlspecialchars($dok['caption'])?></p>
                                        <?php endif; ?>
                                        <small class="text-muted">
                                            <i class="fas fa-user"></i> <?=htmlspecialchars($dok['uploader_nama'])?>
                                        </small>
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

    </div>
</section>

<script>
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
$title = "Detail Rapat - SiNora";
require_once __DIR__ . '/../../includes/template.php';
?>
