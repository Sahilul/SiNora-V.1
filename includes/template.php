<?php
if (!function_exists('base_url')) {
    require_once __DIR__ . '/functions.php';
}

function get_menu_items() {
    $user = current_user();
    $items = [
        ['url' => 'dashboard', 'icon' => 'fas fa-tachometer-alt', 'text' => 'Dashboard'],
        ['url' => 'rapat', 'icon' => 'fas fa-clipboard-list', 'text' => 'Data Rapat'],
        ['url' => 'guru', 'icon' => 'fas fa-chalkboard-teacher', 'text' => 'Data Guru'],
        ['url' => 'rapat/arsip', 'icon' => 'fas fa-archive', 'text' => 'Arsip Rapat'],
    ];
    if ($user['role'] === 'admin') {
        $items = array_merge($items, [
            ['url' => 'users', 'icon' => 'fas fa-users-cog', 'text' => 'Data User'],
            ['url' => 'setting', 'icon' => 'fas fa-cog', 'text' => 'Setting'],
        ]);
    }
    return $items;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title ?? 'SiNora' ?></title>
    
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- AdminLTE -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?=url('assets/css/custom.css')?>">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <!-- Left navbar links -->
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
            </li>
        </ul>

        <!-- Right navbar links -->
        <ul class="navbar-nav ml-auto">
            <?php $user = current_user(); ?>
            <li class="nav-item dropdown">
                <a class="nav-link" data-toggle="dropdown" href="#">
                    <i class="far fa-user"></i> 
                    <span class="d-none d-md-inline"><?=htmlspecialchars($user['nama_lengkap'])?></span>
                </a>
                <div class="dropdown-menu dropdown-menu-right">
                    <span class="dropdown-item-text">
                        <strong><?=htmlspecialchars($user['nama_lengkap'])?></strong>
                        <p class="text-sm text-muted mb-0"><?=ucfirst($user['role'])?></p>
                    </span>
                    <div class="dropdown-divider"></div>
                    <a href="<?=htmlspecialchars(url('logout'))?>" class="dropdown-item">
                        <i class="fas fa-sign-out-alt mr-2"></i> Logout
                    </a>
                </div>
            </li>
        </ul>
    </nav>

    <!-- Main Sidebar Container -->
    <aside class="main-sidebar sidebar-dark-primary elevation-4">
        <!-- Brand Logo -->
        <a href="<?=url('dashboard')?>" class="brand-link text-center">
            <span class="brand-text font-weight-bold">
                <i class="fas fa-book-reader"></i> SiNora
            </span>
        </a>

        <!-- Sidebar -->
        <div class="sidebar">
            <!-- Sidebar Menu -->
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                    <?php 
                    $current_page = $_SERVER['REQUEST_URI'] ?? '';
                    foreach(get_menu_items() as $item): 
                        $is_active = strpos($current_page, $item['url']) !== false;
                    ?>
                    <li class="nav-item">
                        <a href="<?=htmlspecialchars(url($item['url']))?>" 
                           class="nav-link <?=$is_active ? 'active' : ''?>">
                            <i class="nav-icon <?=$item['icon']?>"></i>
                            <p><?=$item['text']?></p>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        </div>
    </aside>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <?php if (isset($content)) echo $content; ?>
    </div>

    <!-- Footer -->
    <footer class="main-footer">
        <strong>Copyright &copy; <?=date('Y')?> <a href="#">SiNora</a>.</strong> All rights reserved.
        <div class="float-right d-none d-sm-inline-block">
            <b>Version</b> 1.0.0
        </div>
    </footer>
</div>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Bootstrap 4 -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<!-- Custom JS -->
<script src="<?=url('assets/js/custom.js')?>"></script>

</body>
</html>
