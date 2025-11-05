<?php
require_once __DIR__ . '/../../includes/functions.php';
require_login();

// Stats queries
$ym = date('Y-m');
$year = date('Y');

function scalar($conn, $sql, $types='', $params=[]) {
    $stmt = $conn->prepare($sql);
    if ($types) { $stmt->bind_param($types, ...$params); }
    $stmt->execute();
    $res = $stmt->get_result()->fetch_row();
    return $res ? (int)$res[0] : 0;
}

// Statistik Dashboard
$total_rapat_bulan = scalar($conn, "SELECT COUNT(*) FROM rapat WHERE DATE_FORMAT(tanggal_mulai,'%Y-%m') = ?", 's', [$ym]);
$total_guru_aktif = scalar($conn, "SELECT COUNT(*) FROM guru WHERE status='aktif'");
$total_rapat_tahun = scalar($conn, "SELECT COUNT(*) FROM rapat WHERE YEAR(tanggal_mulai) = ?", 'i', [$year]);
$total_dokumentasi = scalar($conn, "SELECT COUNT(*) FROM dokumentasi WHERE YEAR(created_at) = ?", 'i', [$year]);

// Rata-rata kehadiran
$kehadiranStmt = $conn->prepare("
    SELECT 
        ROUND(IFNULL(AVG(CASE WHEN status_kehadiran='hadir' THEN 1 ELSE 0 END) * 100, 0)) as hadir_pct,
        ROUND(IFNULL(AVG(CASE WHEN status_kehadiran='izin' THEN 1 ELSE 0 END) * 100, 0)) as izin_pct,
        ROUND(IFNULL(AVG(CASE WHEN status_kehadiran IN ('sakit','tanpa_keterangan') THEN 1 ELSE 0 END) * 100, 0)) as absen_pct
    FROM kehadiran 
    WHERE YEAR(created_at) = ?
");
$kehadiranStmt->bind_param('i', $year);
$kehadiranStmt->execute();
$kehadiran = $kehadiranStmt->get_result()->fetch_assoc();

// Rapat per bulan stats
$rapatBulanStmt = $conn->prepare("
    SELECT 
        DATE_FORMAT(tanggal_mulai, '%b') as bulan,
        COUNT(*) as total
    FROM rapat 
    WHERE YEAR(tanggal_mulai) = ?
    GROUP BY DATE_FORMAT(tanggal_mulai, '%b'), MONTH(tanggal_mulai)
    ORDER BY MONTH(tanggal_mulai)
");
$rapatBulanStmt->bind_param('i', $year);
$rapatBulanStmt->execute();
$rapatPerBulan = $rapatBulanStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Format data untuk grafik
$bulan_labels = [];
$rapat_data = [];
foreach($rapatPerBulan as $rb) {
    $bulan_labels[] = $rb['bulan'];
    $rapat_data[] = $rb['total'];
}

// Upcoming meetings
$upStmt = $conn->prepare("
    SELECT r.rapat_id, r.judul, r.tanggal_mulai, r.tempat, r.status,
           COUNT(k.kehadiran_id) as konfirmasi_hadir
    FROM rapat r
    LEFT JOIN kehadiran k ON r.rapat_id = k.rapat_id AND k.status_kehadiran = 'hadir'
    WHERE r.tanggal_mulai > NOW()
    GROUP BY r.rapat_id, r.judul, r.tanggal_mulai, r.tempat, r.status
    ORDER BY r.tanggal_mulai ASC 
    LIMIT 5
");
$upStmt->execute();
$upcoming = $upStmt->get_result()->fetch_all(MYSQLI_ASSOC);

ob_start();
?>
<!-- Content Header -->
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item active">Dashboard</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        <!-- Info boxes -->
        <div class="row">
            <div class="col-12 col-sm-6 col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-gradient-info elevation-2"><i class="fas fa-calendar-check"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Rapat Bulan Ini</span>
                        <span class="info-box-number"><?=$total_rapat_bulan?></span>
                    </div>
                </div>
            </div>
            
            <div class="col-12 col-sm-6 col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-gradient-success elevation-2"><i class="fas fa-users"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Guru Aktif</span>
                        <span class="info-box-number"><?=$total_guru_aktif?></span>
                    </div>
                </div>
            </div>
            
            <div class="col-12 col-sm-6 col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-gradient-warning elevation-2"><i class="fas fa-images"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Dokumentasi</span>
                        <span class="info-box-number"><?=$total_dokumentasi?></span>
                    </div>
                </div>
            </div>
            
            <div class="col-12 col-sm-6 col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-gradient-primary elevation-2"><i class="fas fa-clipboard-list"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Rapat <?=$year?></span>
                        <span class="info-box-number"><?=$total_rapat_tahun?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts row -->
        <div class="row">
            <div class="col-lg-8 col-md-12">
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-chart-line mr-1"></i>
                            Statistik Rapat per Bulan (<?=$year?>)
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="chart">
                            <canvas id="rapatChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-12">
                <div class="card card-success card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-chart-pie mr-1"></i>
                            Persentase Kehadiran
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="chart">
                            <canvas id="kehadiranChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tables row -->
        <div class="row">
            <div class="col-lg-6 col-md-12">
                <div class="card card-info card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-calendar-alt mr-1"></i>
                            Rapat Mendatang
                        </h3>
                        <div class="card-tools">
                            <a href="<?=url('rapat/buat')?>" class="btn btn-tool btn-sm">
                                <i class="fas fa-plus"></i>
                            </a>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover m-0">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Judul</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($upcoming)): ?>
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">
                                            <i class="fas fa-inbox fa-2x mb-2"></i><br>
                                            Tidak ada rapat terjadwal
                                        </td>
                                    </tr>
                                    <?php else: foreach($upcoming as $r): ?>
                                    <tr style="cursor: pointer;" onclick="window.location='<?=url('rapat/detail/' . $r['rapat_id'])?>'">
                                        <td>
                                            <small class="text-muted d-block"><?=date('d M Y', strtotime($r['tanggal_mulai']))?></small>
                                            <small class="text-primary"><?=date('H:i', strtotime($r['tanggal_mulai']))?></small>
                                        </td>
                                        <td>
                                            <strong><?=htmlspecialchars($r['judul'])?></strong><br>
                                            <small class="text-muted"><i class="fas fa-map-marker-alt"></i> <?=htmlspecialchars($r['tempat'])?></small>
                                        </td>
                                        <td>
                                            <?php if($r['status'] == 'pending'): ?>
                                                <span class="badge badge-warning">Pending</span>
                                            <?php else: ?>
                                                <span class="badge badge-info">Terjadwal</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php if (!empty($upcoming)): ?>
                    <div class="card-footer text-center">
                        <a href="<?=url('rapat')?>" class="text-uppercase small">Lihat Semua Rapat</a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-6 col-md-12">
                <div class="card card-warning card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-user-check mr-1"></i>
                            Guru Aktif
                        </h3>
                    </div>
                    <div class="card-body p-0">
                        <?php
                        $guruStmt = $conn->prepare("SELECT * FROM guru WHERE status='aktif' ORDER BY nama_lengkap LIMIT 10");
                        $guruStmt->execute();
                        $guru_list = $guruStmt->get_result()->fetch_all(MYSQLI_ASSOC);
                        ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover m-0">
                                <thead>
                                    <tr>
                                        <th width="80">ID</th>
                                        <th>Nama</th>
                                        <th>Jabatan</th>
                                        <th>No. HP</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($guru_list)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">
                                            <i class="fas fa-users fa-2x mb-2"></i><br>
                                            Belum ada data guru
                                        </td>
                                    </tr>
                                    <?php else: foreach($guru_list as $g): ?>
                                    <tr style="cursor: pointer;" onclick="window.location='<?=url('guru')?>'">
                                        <td><span class="badge badge-secondary">G-<?=str_pad($g['guru_id'], 4, '0', STR_PAD_LEFT)?></span></td>
                                        <td>
                                            <strong><?=htmlspecialchars($g['nama_lengkap'])?></strong>
                                        </td>
                                        <td><small><?=htmlspecialchars($g['jabatan'] ?? '-')?></small></td>
                                        <td><small><?=htmlspecialchars($g['no_hp'] ?? '-')?></small></td>
                                    </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php if (!empty($guru_list)): ?>
                    <div class="card-footer text-center">
                        <a href="<?=url('guru')?>" class="text-uppercase small">Lihat Semua Guru</a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
// Data Rapat Chart dengan gradient dan animasi smooth
const rapatCtx = document.getElementById('rapatChart').getContext('2d');
const gradient = rapatCtx.createLinearGradient(0, 0, 0, 250);
gradient.addColorStop(0, 'rgba(60, 141, 188, 0.9)');
gradient.addColorStop(0.5, 'rgba(60, 141, 188, 0.5)');
gradient.addColorStop(1, 'rgba(60, 141, 188, 0.1)');

new Chart(rapatCtx, {
    type: 'line',
    data: {
        labels: <?=json_encode($bulan_labels)?>,
        datasets: [{
            label: 'Jumlah Rapat',
            data: <?=json_encode($rapat_data)?>,
            borderColor: '#3c8dbc',
            backgroundColor: gradient,
            borderWidth: 3,
            tension: 0.4,
            fill: true,
            pointRadius: 5,
            pointBackgroundColor: '#3c8dbc',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointHoverRadius: 7
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                mode: 'index',
                intersect: false,
                backgroundColor: 'rgba(0,0,0,0.8)',
                titleColor: '#fff',
                bodyColor: '#fff',
                borderColor: '#3c8dbc',
                borderWidth: 1
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1,
                    font: {
                        size: 12
                    }
                },
                grid: {
                    color: 'rgba(0,0,0,0.05)'
                }
            },
            x: {
                grid: {
                    display: false
                },
                ticks: {
                    font: {
                        size: 12
                    }
                }
            }
        }
    }
});

// Kehadiran Chart dengan warna menarik
const kehadiranCtx = document.getElementById('kehadiranChart').getContext('2d');
new Chart(kehadiranCtx, {
    type: 'doughnut',
    data: {
        labels: ['Hadir', 'Izin', 'Tidak Hadir'],
        datasets: [{
            data: [
                <?=$kehadiran['hadir_pct'] ?? 0?>, 
                <?=$kehadiran['izin_pct'] ?? 0?>, 
                <?=$kehadiran['absen_pct'] ?? 0?>
            ],
            backgroundColor: [
                '#00a65a',
                '#f39c12',
                '#dd4b39'
            ],
            borderWidth: 3,
            borderColor: '#fff',
            hoverOffset: 10
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    padding: 15,
                    font: {
                        size: 13
                    },
                    generateLabels: function(chart) {
                        const data = chart.data;
                        if (data.labels.length && data.datasets.length) {
                            return data.labels.map((label, i) => {
                                const value = data.datasets[0].data[i];
                                return {
                                    text: `${label}: ${value}%`,
                                    fillStyle: data.datasets[0].backgroundColor[i],
                                    hidden: false,
                                    index: i
                                };
                            });
                        }
                        return [];
                    }
                }
            },
            tooltip: {
                backgroundColor: 'rgba(0,0,0,0.8)',
                titleColor: '#fff',
                bodyColor: '#fff',
                callbacks: {
                    label: function(context) {
                        return context.label + ': ' + context.parsed + '%';
                    }
                }
            }
        },
        cutout: '60%'
    }
});

// Show success popup after login
<?php if (isset($_SESSION['login_success']) && $_SESSION['login_success']): ?>
Swal.fire({
    icon: 'success',
    title: 'Login Berhasil!',
    text: 'Selamat datang, <?php echo htmlspecialchars($_SESSION['nama'] ?? 'User'); ?>',
    timer: 2000,
    showConfirmButton: false,
    position: 'top-end',
    toast: true,
    timerProgressBar: true
});
<?php 
unset($_SESSION['login_success']); 
endif; 
?>
</script>

<?php
$content = ob_get_clean();
$title = "Dashboard - SiNora";
require_once __DIR__ . '/../../includes/template.php';
?>
