<?php
require_once __DIR__ . '/../../includes/functions.php';
require_login();

$rapat_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$rapat_id) {
    $_SESSION['swal_error'] = 'ID rapat tidak valid';
    redirect_to(url('rapat/arsip'));
}

// Check if DomPDF is installed - check both locations
$autoload_path = __DIR__ . '/../../vendor/autoload.php';
$dompdf_nested = __DIR__ . '/../../vendor/dompdf/dompdf/vendor/autoload.php';

if (file_exists($dompdf_nested)) {
    // Use nested vendor (manual install with dependencies)
    require_once $dompdf_nested;
} elseif (file_exists($autoload_path)) {
    // Use root vendor (composer install)
    require_once $autoload_path;
} else {
    $_SESSION['swal_error'] = 'DomPDF belum terinstall. Silakan install terlebih dahulu.';
    redirect_to(url('rapat/arsip'));
}

// Check if class exists
if (!class_exists('Dompdf\Dompdf')) {
    $_SESSION['swal_error'] = 'Class DomPDF tidak ditemukan. Pastikan instalasi sudah benar.';
    redirect_to(url('rapat/arsip'));
}

use Dompdf\Dompdf;
use Dompdf\Options;

// Get rapat data
$stmt = $conn->prepare("
    SELECT r.*, 
           u.nama_lengkap as notulis_nama,
           g.nama_lengkap as pimpinan_nama,
           sm.nama_madrasah, sm.alamat, sm.telepon, sm.email, sm.logo, sm.kop_surat, sm.kepala_madrasah, sm.nip_kepala
    FROM rapat r
    LEFT JOIN users u ON r.notulis_id = u.user_id
    LEFT JOIN guru g ON r.pimpinan_rapat_id = g.guru_id
    LEFT JOIN setting_madrasah sm ON sm.setting_id = 1
    WHERE r.rapat_id = ?
");
$stmt->bind_param('i', $rapat_id);
$stmt->execute();
$rapat = $stmt->get_result()->fetch_assoc();

if (!$rapat) {
    $_SESSION['swal_error'] = 'Data rapat tidak ditemukan';
    redirect_to(url('rapat/arsip'));
}

// Get peserta/kehadiran
$stmt = $conn->prepare("
    SELECT k.*, g.nama_lengkap, g.jabatan, g.guru_id
    FROM kehadiran k
    JOIN guru g ON k.guru_id = g.guru_id
    WHERE k.rapat_id = ?
    ORDER BY g.nama_lengkap
");
$stmt->bind_param('i', $rapat_id);
$stmt->execute();
$peserta = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Count kehadiran
$hadir = count(array_filter($peserta, fn($p) => $p['status_kehadiran'] === 'hadir'));
$izin = count(array_filter($peserta, fn($p) => $p['status_kehadiran'] === 'izin'));
$sakit = count(array_filter($peserta, fn($p) => $p['status_kehadiran'] === 'sakit'));
$alpha = count(array_filter($peserta, fn($p) => $p['status_kehadiran'] === 'tanpa_keterangan'));

// Get dokumentasi
$stmt = $conn->prepare("SELECT * FROM dokumentasi WHERE rapat_id = ? ORDER BY urutan, created_at");
$stmt->bind_param('i', $rapat_id);
$stmt->execute();
$dokumentasi = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Prepare logo/kop for PDF
$logo_path = '';
$kop_path = '';

// Prioritas: Kop Surat > Logo
if (!empty($rapat['kop_surat'])) {
    $kop_full_path = __DIR__ . '/../../uploads/' . $rapat['kop_surat'];
    if (file_exists($kop_full_path)) {
        $kop_data = file_get_contents($kop_full_path);
        $kop_type = pathinfo($kop_full_path, PATHINFO_EXTENSION);
        $kop_path = 'data:image/' . $kop_type . ';base64,' . base64_encode($kop_data);
    }
} elseif (!empty($rapat['logo'])) {
    $logo_full_path = __DIR__ . '/../../uploads/' . $rapat['logo'];
    if (file_exists($logo_full_path)) {
        $logo_data = file_get_contents($logo_full_path);
        $logo_type = pathinfo($logo_full_path, PATHINFO_EXTENSION);
        $logo_path = 'data:image/' . $logo_type . ';base64,' . base64_encode($logo_data);
    }
}

// Prepare dokumentasi images
$dokumentasi_images = [];
foreach ($dokumentasi as $dok) {
    $dok_path = __DIR__ . '/../../uploads/' . $dok['nama_file'];
    if (file_exists($dok_path)) {
        $dok_data = file_get_contents($dok_path);
        $dok_type = pathinfo($dok_path, PATHINFO_EXTENSION);
        $dokumentasi_images[] = [
            'data' => 'data:image/' . $dok_type . ';base64,' . base64_encode($dok_data),
            'caption' => $dok['caption'] ?: 'Foto ' . (count($dokumentasi_images) + 1)
        ];
    }
}

// Indonesian date helper
$hari = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
$bulan = ['January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret', 'April' => 'April', 'May' => 'Mei', 'June' => 'Juni', 'July' => 'Juli', 'August' => 'Agustus', 'September' => 'September', 'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember'];
$tanggal_indo = date('l, d F Y', strtotime($rapat['tanggal_mulai']));
foreach ($hari as $en => $id) {
    $tanggal_indo = str_replace($en, $id, $tanggal_indo);
}
foreach ($bulan as $en => $id) {
    $tanggal_indo = str_replace($en, $id, $tanggal_indo);
}

ob_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Notulensi Rapat - <?= htmlspecialchars($rapat['judul']) ?></title>
    <style>
        @page {
            margin: 1.5cm;
            size: A4 portrait;
        }
        
        body {
            font-family: 'Times New Roman', Times, serif;
            line-height: 1.3;
            color: #000;
            font-size: 12pt;
            margin: 0;
            padding: 0;
        }
        
        .header {
            text-align: center;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        
        .header img {
            height: 120px;
            margin-bottom: 5px;
        }
        
        .header h1 {
            font-size: 14pt;
            margin: 3px 0;
            font-weight: bold;
        }
        
        .header p {
            margin: 1px 0;
            font-size: 11pt;
        }
        
        .title-section {
            text-align: center;
            margin: 15px 0;
        }
        
        .title-section h3 {
            font-size: 13pt;
            text-decoration: underline;
            margin: 3px 0;
            font-weight: bold;
        }
        
        .title-section p {
            font-size: 12pt;
            margin: 2px 0;
        }
        
        .info-table {
            width: 100%;
            margin-bottom: 15px;
            border-collapse: collapse;
        }
        
        .info-table td {
            padding: 2px 5px;
            vertical-align: top;
            font-size: 12pt;
        }
        
        .info-table td:first-child {
            width: 150px;
        }
        
        .info-table td:nth-child(2) {
            width: 10px;
        }
        
        .section {
            margin: 15px 0;
        }
        
        .section h4 {
            font-size: 12pt;
            margin-bottom: 8px;
            text-transform: uppercase;
            font-weight: bold;
        }
        
        .section-content {
            text-align: justify;
            margin-left: 20px;
            font-size: 12pt;
        }
        
        .kehadiran-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
        }
        
        .kehadiran-table th,
        .kehadiran-table td {
            border: 1px solid #000;
            padding: 4px;
            font-size: 12pt;
        }
        
        .kehadiran-table th {
            background-color: #f0f0f0;
            font-weight: bold;
            text-align: left;
        }
        
        .signature-section {
            margin-top: 30px;
            page-break-inside: avoid;
        }
        
        .signature-row {
            width: 100%;
            display: table;
        }
        
        .signature-box {
            display: table-cell;
            width: 50%;
            text-align: center;
            vertical-align: top;
        }
        
        .signature-box p {
            margin: 3px 0;
            font-size: 12pt;
        }
        
        .signature-space {
            height: 60px;
        }
        
        .page-break {
            page-break-before: always;
        }
        
        .dokumentasi-grid {
            width: 100%;
            margin: 20px 0;
        }
        
        .dokumentasi-row {
            display: table;
            width: 100%;
            margin-bottom: 15px;
            page-break-inside: avoid;
        }
        
        .dokumentasi-item {
            display: table-cell;
            width: 50%;
            text-align: center;
            padding: 5px;
            vertical-align: top;
        }
        
        .dokumentasi-item img {
            max-width: 95%;
            max-height: 250px;
            border: 1px solid #ddd;
        }
        
        .dokumentasi-item p {
            margin-top: 5px;
            font-size: 11pt;
            font-style: italic;
        }
    </style>
</head>
<body>

<!-- KOP SURAT -->
<div class="header">
    <?php if (!empty($kop_path)): ?>
        <!-- Tampilkan Kop Surat -->
        <img src="<?= $kop_path ?>" alt="Kop Surat" style="width: 100%; height: auto; max-height: 180px; object-fit: contain;">
    <?php elseif (!empty($logo_path)): ?>
        <!-- Fallback ke Logo jika tidak ada kop -->
        <img src="<?= $logo_path ?>" alt="Logo">
        <h1><?= htmlspecialchars($rapat['nama_madrasah'] ?? 'MADRASAH') ?></h1>
        <p><?= htmlspecialchars($rapat['alamat'] ?? '') ?></p>
        <p>
            <?php if (!empty($rapat['telepon'])): ?>Telp: <?= htmlspecialchars($rapat['telepon']) ?><?php endif; ?>
            <?php if (!empty($rapat['email'])): ?> | Email: <?= htmlspecialchars($rapat['email']) ?><?php endif; ?>
        </p>
    <?php else: ?>
        <!-- Fallback tanpa gambar -->
        <h1><?= htmlspecialchars($rapat['nama_madrasah'] ?? 'MADRASAH') ?></h1>
        <p><?= htmlspecialchars($rapat['alamat'] ?? '') ?></p>
        <p>
            <?php if (!empty($rapat['telepon'])): ?>Telp: <?= htmlspecialchars($rapat['telepon']) ?><?php endif; ?>
            <?php if (!empty($rapat['email'])): ?> | Email: <?= htmlspecialchars($rapat['email']) ?><?php endif; ?>
        </p>
    <?php endif; ?>
</div>

<!-- TITLE -->
<div class="title-section">
    <h3>NOTULENSI RAPAT</h3>
    <p><?= strtoupper(htmlspecialchars($rapat['jenis_rapat'] ?? 'RAPAT')) ?></p>
</div>

<!-- INFO RAPAT -->
<table class="info-table">
    <tr>
        <td><strong>Nomor</strong></td>
        <td>:</td>
        <td><?= htmlspecialchars($rapat['kode_rapat']) ?></td>
    </tr>
    <tr>
        <td><strong>Judul Rapat</strong></td>
        <td>:</td>
        <td><?= htmlspecialchars($rapat['judul']) ?></td>
    </tr>
    <tr>
        <td><strong>Hari/Tanggal</strong></td>
        <td>:</td>
        <td><?= $tanggal_indo ?></td>
    </tr>
    <tr>
        <td><strong>Waktu</strong></td>
        <td>:</td>
        <td>
            <?= date('H:i', strtotime($rapat['tanggal_mulai'])) ?> 
            <?php if ($rapat['tanggal_selesai']): ?>
            - <?= date('H:i', strtotime($rapat['tanggal_selesai'])) ?> WIB
            <?php else: ?>
            - Selesai
            <?php endif; ?>
        </td>
    </tr>
    <tr>
        <td><strong>Tempat</strong></td>
        <td>:</td>
        <td><?= htmlspecialchars($rapat['tempat']) ?></td>
    </tr>
    <tr>
        <td><strong>Pimpinan Rapat</strong></td>
        <td>:</td>
        <td><?= htmlspecialchars($rapat['pimpinan_nama']) ?></td>
    </tr>
    <tr>
        <td><strong>Notulis</strong></td>
        <td>:</td>
        <td><?= htmlspecialchars($rapat['notulis_nama']) ?></td>
    </tr>
    <tr>
        <td><strong>Jumlah Peserta</strong></td>
        <td>:</td>
        <td><?= count($peserta) ?> orang (Hadir: <?= $hadir ?>, Izin: <?= $izin ?>, Sakit: <?= $sakit ?>, Alpha: <?= $alpha ?>)</td>
    </tr>
</table>

<!-- DAFTAR HADIR -->
<?php if (!empty($peserta)): ?>
<div class="section">
    <h4>Daftar Kehadiran Peserta</h4>
    <table class="kehadiran-table">
        <thead>
            <tr>
                <th width="30">No</th>
                <th>Nama Peserta</th>
                <th>Jabatan</th>
                <th width="100">Status</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($peserta as $p): ?>
            <tr>
                <td align="center"><?= $no++ ?></td>
                <td><?= htmlspecialchars($p['nama_lengkap']) ?></td>
                <td><?= htmlspecialchars($p['jabatan'] ?? '-') ?></td>
                <td align="center"><?= ucfirst(str_replace('_', ' ', $p['status_kehadiran'])) ?></td>
                <td><?= htmlspecialchars($p['keterangan'] ?? '-') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- PEMBUKAAN -->
<?php if (!empty($rapat['pembukaan'])): ?>
<div class="section">
    <h4>I. Pembukaan</h4>
    <div class="section-content">
        <?= nl2br(htmlspecialchars($rapat['pembukaan'])) ?>
    </div>
</div>
<?php endif; ?>

<!-- PEMBAHASAN -->
<?php if (!empty($rapat['pembahasan'])): ?>
<div class="section">
    <h4>II. Pembahasan</h4>
    <div class="section-content">
        <?= nl2br(htmlspecialchars($rapat['pembahasan'])) ?>
    </div>
</div>
<?php endif; ?>

<!-- HASIL KEPUTUSAN -->
<?php if (!empty($rapat['hasil_keputusan'])): ?>
<div class="section">
    <h4>III. Hasil Keputusan</h4>
    <div class="section-content">
        <?= nl2br(htmlspecialchars($rapat['hasil_keputusan'])) ?>
    </div>
</div>
<?php endif; ?>

<!-- TANDA TANGAN -->
<div class="signature-section">
    <div class="signature-row">
        <div class="signature-box">
            <p>Notulis,</p>
            <div class="signature-space"></div>
            <p><strong><?= htmlspecialchars($rapat['notulis_nama']) ?></strong></p>
        </div>
        <div class="signature-box">
            <p>Pimpinan Rapat,</p>
            <div class="signature-space"></div>
            <p><strong><?= htmlspecialchars($rapat['pimpinan_nama']) ?></strong></p>
        </div>
    </div>
    
    <div style="text-align: center; margin-top: 30px; page-break-inside: avoid;">
        <p style="margin: 0; font-size: 12pt;">Mengetahui,</p>
        <p style="margin: 3px 0; font-size: 12pt;"><strong>Kepala Madrasah</strong></p>
        <div class="signature-space"></div>
        <p style="font-size: 12pt; margin: 3px 0;"><strong><u><?= htmlspecialchars($rapat['kepala_madrasah'] ?? '') ?></u></strong></p>
        <?php if (!empty($rapat['nip_kepala'])): ?>
        <p style="font-size: 11pt; margin: 0;">NIP. <?= htmlspecialchars($rapat['nip_kepala']) ?></p>
        <?php endif; ?>
    </div>
</div>

<!-- DOKUMENTASI KEGIATAN -->
<?php if (!empty($dokumentasi_images)): ?>
<div class="page-break"></div>

<div class="header">
    <?php if (!empty($kop_path)): ?>
        <!-- Tampilkan Kop Surat -->
        <img src="<?= $kop_path ?>" alt="Kop Surat" style="width: 100%; height: auto; max-height: 180px; object-fit: contain;">
    <?php elseif (!empty($logo_path)): ?>
        <!-- Fallback ke Logo jika tidak ada kop -->
        <img src="<?= $logo_path ?>" alt="Logo">
        <h1><?= htmlspecialchars($rapat['nama_madrasah'] ?? 'MADRASAH') ?></h1>
        <p><?= htmlspecialchars($rapat['alamat'] ?? '') ?></p>
        <p>
            <?php if (!empty($rapat['telepon'])): ?>Telp: <?= htmlspecialchars($rapat['telepon']) ?><?php endif; ?>
            <?php if (!empty($rapat['email'])): ?> | Email: <?= htmlspecialchars($rapat['email']) ?><?php endif; ?>
        </p>
    <?php else: ?>
        <!-- Fallback tanpa gambar -->
        <h1><?= htmlspecialchars($rapat['nama_madrasah'] ?? 'MADRASAH') ?></h1>
        <p><?= htmlspecialchars($rapat['alamat'] ?? '') ?></p>
        <p>
            <?php if (!empty($rapat['telepon'])): ?>Telp: <?= htmlspecialchars($rapat['telepon']) ?><?php endif; ?>
            <?php if (!empty($rapat['email'])): ?> | Email: <?= htmlspecialchars($rapat['email']) ?><?php endif; ?>
        </p>
    <?php endif; ?>
</div>

<div class="title-section">
    <h3>DOKUMENTASI KEGIATAN</h3>
    <p><?= strtoupper(htmlspecialchars($rapat['jenis_rapat'] ?? 'RAPAT')) ?></p>
    <p style="font-size: 12pt; margin-top: 8px;"><?= htmlspecialchars($rapat['judul']) ?></p>
</div>

<div class="dokumentasi-grid">
    <?php
    $chunks = array_chunk($dokumentasi_images, 2);
    foreach ($chunks as $chunk):
    ?>
    <div class="dokumentasi-row">
        <?php foreach ($chunk as $img): ?>
        <div class="dokumentasi-item">
            <img src="<?= $img['data'] ?>" alt="Dokumentasi">
            <p><?= htmlspecialchars($img['caption']) ?></p>
        </div>
        <?php endforeach; ?>
        <?php if (count($chunk) == 1): ?>
        <div class="dokumentasi-item"></div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>

<div style="margin-top: 25px; text-align: center; page-break-inside: avoid;">
    <p style="margin: 0;">Mengetahui,</p>
    <p style="margin: 5px 0;"><strong>Kepala Madrasah</strong></p>
    <div class="signature-space"></div>
    <p style="margin: 3px 0;"><strong><u><?= htmlspecialchars($rapat['kepala_madrasah'] ?? '') ?></u></strong></p>
    <?php if (!empty($rapat['nip_kepala'])): ?>
    <p style="font-size: 11pt; margin: 0;">NIP. <?= htmlspecialchars($rapat['nip_kepala']) ?></p>
    <?php endif; ?>
</div>
<?php endif; ?>

</body>
</html>
<?php
$html = ob_get_clean();

// Configure DomPDF
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'Times New Roman');
$options->set('isFontSubsettingEnabled', true);
$options->set('isPhpEnabled', false);

// Initialize DomPDF
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);

// Setup paper - A4 portrait with minimal margins
$dompdf->setPaper('A4', 'portrait');

// Render PDF
$dompdf->render();

// Generate filename
$filename = 'Notulensi_' . preg_replace('/[^A-Za-z0-9\-]/', '_', $rapat['kode_rapat']) . '_' . date('Ymd') . '.pdf';

// Output PDF - force download
$dompdf->stream($filename, [
    'Attachment' => true,
    'compress' => true
]);
exit;
