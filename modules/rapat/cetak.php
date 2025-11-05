<?php
require_once __DIR__ . '/../../includes/functions.php';
require_login();
$user = current_user();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    die('ID rapat tidak valid');
}

// Get madrasah setting
$setting_stmt = $conn->query("SELECT * FROM setting_madrasah LIMIT 1");
$setting = $setting_stmt->fetch_assoc();

// Get rapat data
$stmt = $conn->prepare("
    SELECT r.*, 
           u.nama_lengkap as notulis_nama,
           g.nama_lengkap as pimpinan_nama
    FROM rapat r
    LEFT JOIN users u ON r.notulis_id = u.user_id
    LEFT JOIN guru g ON r.pimpinan_rapat_id = g.guru_id
    WHERE r.rapat_id = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$rapat = $stmt->get_result()->fetch_assoc();

if (!$rapat) {
    die('Rapat tidak ditemukan');
}

// Check permission
if ($user['role'] !== 'admin' && $rapat['created_by'] != $user['user_id']) {
    die('Anda tidak memiliki akses');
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

// Count kehadiran by status
$hadir = count(array_filter($kehadiran_list, fn($k) => $k['status_kehadiran'] == 'hadir'));
$izin = count(array_filter($kehadiran_list, fn($k) => $k['status_kehadiran'] == 'izin'));
$sakit = count(array_filter($kehadiran_list, fn($k) => $k['status_kehadiran'] == 'sakit'));
$alpha = count(array_filter($kehadiran_list, fn($k) => $k['status_kehadiran'] == 'tanpa_keterangan'));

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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notulensi Rapat - Print</title>
    <style>
        @media print {
            .no-print { display: none; }
            @page { margin: 2cm; }
        }
        
        body {
            font-family: 'Times New Roman', Times, serif;
            line-height: 1.3;
            color: #000;
            max-width: 21cm;
            margin: 0 auto;
            padding: 1cm;
            font-size: 12pt;
        }
        
        .header {
            text-align: center;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        
        .header img {
            height: 120px;
        }
        
        .header h1 {
            font-size: 12pt;
            margin: 3px 0;
        }
        
        .header h2 {
            font-size: 12pt;
            margin: 3px 0;
            font-weight: normal;
        }
        
        .header p {
            margin: 1px 0;
            font-size: 12pt;
        }
        
        .title-section {
            text-align: center;
            margin: 20px 0;
        }
        
        .title-section h3 {
            font-size: 12pt;
            text-decoration: underline;
            margin: 3px 0;
        }
        
        .info-table {
            width: 100%;
            margin-bottom: 15px;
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
            margin-top: 40px;
            page-break-inside: avoid;
        }
        
        .signature-row {
            display: flex;
            justify-content: space-between;
        }
        
        .signature-box {
            width: 45%;
            text-align: center;
        }
        
        .signature-box p {
            margin: 3px 0;
            font-size: 12pt;
        }
        
        .signature-space {
            height: 80px;
        }
        
        .btn-print {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            margin: 10px 5px;
        }
        
        .btn-print:hover {
            background: #0056b3;
        }
        
        .btn-back {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            margin: 10px 5px;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-back:hover {
            background: #545b62;
        }
        
        .page-break {
            page-break-before: always;
        }
        
        .dokumentasi-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin: 20px 0;
        }
        
        .dokumentasi-item {
            text-align: center;
            page-break-inside: avoid;
        }
        
        .dokumentasi-item img {
            width: 100%;
            max-height: 300px;
            object-fit: contain;
            border: 1px solid #ddd;
        }
        
        .dokumentasi-item p {
            margin-top: 5px;
            font-size: 12pt;
            font-style: italic;
        }
    </style>
</head>
<body>

<div class="no-print" style="text-align: center; margin-bottom: 20px;">
    <button onclick="window.print()" class="btn-print">
        🖨️ Print Notulensi
    </button>
    <a href="<?=url('modules/rapat/detail.php?id=' . $id)?>" class="btn-back">
        ← Kembali
    </a>
</div>

<!-- KOP SURAT -->
<div class="header">
    <?php if ($setting && !empty($setting['kop_surat'])): ?>
        <!-- Jika ada kop surat lengkap, tampilkan gambar kop -->
        <img src="<?=url('uploads/' . $setting['kop_surat'])?>" alt="Kop Surat" 
             style="width: 100%; max-height: 200px; object-fit: contain; margin-bottom: 5px;">
    <?php else: ?>
        <!-- Jika tidak ada kop surat, tampilkan format default -->
        <?php if ($setting && $setting['logo']): ?>
        <img src="<?=url('uploads/' . $setting['logo'])?>" alt="Logo">
        <?php endif; ?>
        <h1><?=htmlspecialchars($setting['nama_madrasah'] ?? 'MADRASAH')?></h1>
        <p><?=htmlspecialchars($setting['alamat'] ?? '')?></p>
        <p>
            <?php if (!empty($setting['telepon'])): ?>Telp: <?=htmlspecialchars($setting['telepon'])?><?php endif; ?>
            <?php if (!empty($setting['email'])): ?> | Email: <?=htmlspecialchars($setting['email'])?><?php endif; ?>
        </p>
    <?php endif; ?>
</div>

<!-- TITLE -->
<div class="title-section">
    <h3>NOTULENSI RAPAT</h3>
    <p><?=strtoupper(htmlspecialchars($rapat['jenis_rapat'] ?? 'RAPAT'))?></p>
</div>

<!-- INFO RAPAT -->
<table class="info-table">
    <tr>
        <td><strong>Nomor</strong></td>
        <td>:</td>
        <td><?=htmlspecialchars($rapat['kode_rapat'])?></td>
    </tr>
    <tr>
        <td><strong>Judul Rapat</strong></td>
        <td>:</td>
        <td><?=htmlspecialchars($rapat['judul'])?></td>
    </tr>
    <tr>
        <td><strong>Hari/Tanggal</strong></td>
        <td>:</td>
        <td>
            <?php
            $hari = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
            $bulan = ['January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret', 'April' => 'April', 'May' => 'Mei', 'June' => 'Juni', 'July' => 'Juli', 'August' => 'Agustus', 'September' => 'September', 'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember'];
            $tanggal = date('l, d F Y', strtotime($rapat['tanggal_mulai']));
            foreach ($hari as $en => $id) {
                $tanggal = str_replace($en, $id, $tanggal);
            }
            foreach ($bulan as $en => $id) {
                $tanggal = str_replace($en, $id, $tanggal);
            }
            echo $tanggal;
            ?>
        </td>
    </tr>
    <tr>
        <td><strong>Waktu</strong></td>
        <td>:</td>
        <td>
            <?=date('H:i', strtotime($rapat['tanggal_mulai']))?> 
            <?php if ($rapat['tanggal_selesai']): ?>
            - <?=date('H:i', strtotime($rapat['tanggal_selesai']))?> WIB
            <?php else: ?>
            - Selesai
            <?php endif; ?>
        </td>
    </tr>
    <tr>
        <td><strong>Tempat</strong></td>
        <td>:</td>
        <td><?=htmlspecialchars($rapat['tempat'])?></td>
    </tr>
    <tr>
        <td><strong>Pimpinan Rapat</strong></td>
        <td>:</td>
        <td><?=htmlspecialchars($rapat['pimpinan_nama'])?></td>
    </tr>
    <tr>
        <td><strong>Notulis</strong></td>
        <td>:</td>
        <td><?=htmlspecialchars($rapat['notulis_nama'])?></td>
    </tr>
    <tr>
        <td><strong>Jumlah Peserta</strong></td>
        <td>:</td>
        <td><?=count($kehadiran_list)?> orang (Hadir: <?=$hadir?>, Izin: <?=$izin?>, Sakit: <?=$sakit?>, Alpha: <?=$alpha?>)</td>
    </tr>
</table>

<!-- DAFTAR HADIR -->
<?php if (!empty($kehadiran_list)): ?>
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
            <?php $no = 1; foreach ($kehadiran_list as $k): ?>
            <tr>
                <td align="center"><?=$no++?></td>
                <td><?=htmlspecialchars($k['nama_lengkap'])?></td>
                <td><?=htmlspecialchars($k['jabatan'] ?? '-')?></td>
                <td align="center"><?=ucfirst(str_replace('_', ' ', $k['status_kehadiran']))?></td>
                <td><?=htmlspecialchars($k['keterangan'] ?? '-')?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- PEMBUKAAN -->
<?php if ($rapat['pembukaan']): ?>
<div class="section">
    <h4>I. Pembukaan</h4>
    <div class="section-content">
        <?=nl2br(htmlspecialchars($rapat['pembukaan']))?>
    </div>
</div>
<?php endif; ?>

<!-- PEMBAHASAN -->
<?php if ($rapat['pembahasan']): ?>
<div class="section">
    <h4>II. Pembahasan</h4>
    <div class="section-content">
        <?=nl2br(htmlspecialchars($rapat['pembahasan']))?>
    </div>
</div>
<?php endif; ?>

<!-- HASIL KEPUTUSAN -->
<?php if ($rapat['hasil_keputusan']): ?>
<div class="section">
    <h4>III. Hasil Keputusan</h4>
    <div class="section-content">
        <?=nl2br(htmlspecialchars($rapat['hasil_keputusan']))?>
    </div>
</div>
<?php endif; ?>

<!-- TANDA TANGAN -->
<div class="signature-section">
    <div class="signature-row">
        <div class="signature-box">
            <p>Notulis,</p>
            <div class="signature-space"></div>
            <p><strong><?=htmlspecialchars($rapat['notulis_nama'])?></strong></p>
        </div>
        <div class="signature-box">
            <p>Pimpinan Rapat,</p>
            <div class="signature-space"></div>
            <p><strong><?=htmlspecialchars($rapat['pimpinan_nama'])?></strong></p>
        </div>
    </div>
    
    <div style="text-align: center; margin-top: 40px;">
        <p style="margin: 0; font-size: 12pt;">Mengetahui,</p>
        <p style="margin: 3px 0; font-size: 12pt;"><strong>Kepala Madrasah</strong></p>
        <div class="signature-space"></div>
        <p style="font-size: 12pt;"><strong><u><?=htmlspecialchars($setting['kepala_madrasah'] ?? '')?></u></strong></p>
        <?php if (!empty($setting['nip_kepala'])): ?>
        <p style="font-size: 12pt;">NIP. <?=htmlspecialchars($setting['nip_kepala'])?></p>
        <?php endif; ?>
    </div>
</div>

<!-- DOKUMENTASI KEGIATAN -->
<?php if (!empty($dokumentasi_list)): ?>
<div class="page-break"></div>

<div class="header">
    <?php if ($setting && !empty($setting['kop_surat'])): ?>
        <!-- Jika ada kop surat lengkap, tampilkan gambar kop -->
        <img src="<?=url('uploads/' . $setting['kop_surat'])?>" alt="Kop Surat" 
             style="width: 100%; max-height: 200px; object-fit: contain; margin-bottom: 5px;">
    <?php else: ?>
        <!-- Jika tidak ada kop surat, tampilkan format default -->
        <?php if ($setting && $setting['logo']): ?>
        <img src="<?=url('uploads/' . $setting['logo'])?>" alt="Logo">
        <?php endif; ?>
        <h1><?=htmlspecialchars($setting['nama_madrasah'] ?? 'MADRASAH')?></h1>
        <p><?=htmlspecialchars($setting['alamat'] ?? '')?></p>
        <p>
            <?php if (!empty($setting['telepon'])): ?>Telp: <?=htmlspecialchars($setting['telepon'])?><?php endif; ?>
            <?php if (!empty($setting['email'])): ?> | Email: <?=htmlspecialchars($setting['email'])?><?php endif; ?>
        </p>
    <?php endif; ?>
</div>

<div class="title-section">
    <h3>DOKUMENTASI KEGIATAN</h3>
    <p><?=strtoupper(htmlspecialchars($rapat['jenis_rapat'] ?? 'RAPAT'))?></p>
    <p style="font-size: 12pt; margin-top: 8px;"><?=htmlspecialchars($rapat['judul'])?></p>
</div>

<div class="dokumentasi-grid">
    <?php foreach ($dokumentasi_list as $idx => $dok): ?>
    <div class="dokumentasi-item">
        <img src="<?=url('uploads/' . $dok['nama_file'])?>" alt="Dokumentasi <?=$idx + 1?>">
        <p><?=htmlspecialchars($dok['caption'] ?: 'Foto ' . ($idx + 1))?></p>
    </div>
    <?php endforeach; ?>
</div>

<div style="margin-top: 30px; text-align: center;">
    <p style="margin: 0;">Mengetahui,</p>
    <p style="margin: 5px 0;"><strong>Kepala Madrasah</strong></p>
    <div class="signature-space"></div>
    <p><strong><u><?=htmlspecialchars($setting['kepala_madrasah'] ?? '')?></u></strong></p>
    <?php if (!empty($setting['nip_kepala'])): ?>
    <p>NIP. <?=htmlspecialchars($setting['nip_kepala'])?></p>
    <?php endif; ?>
</div>
<?php endif; ?>

<script>
// Set locale for Indonesian
<?php setlocale(LC_TIME, 'id_ID.UTF-8', 'Indonesian_Indonesia.1252', 'id_ID', 'IND'); ?>
</script>

</body>
</html>
