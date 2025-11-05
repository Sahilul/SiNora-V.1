<?php
// Start session hanya jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// common helper functions
// require connection
require_once __DIR__ . '/../config/database.php';
$conn = $conn ?? $GLOBALS['conn'] ?? null;
if (!$conn) {
    $conn = include __DIR__ . '/../config/database.php';
}

// App base URL helper (from config or fallback)
$__app_cfg = $GLOBALS['app_cfg'] ?? [];
function base_url() {
    $cfg = $GLOBALS['app_cfg'] ?? [];
    if (!empty($cfg['base_url'])) return rtrim($cfg['base_url'], '/');
    // Fallback: derive from current script path (subfolder safe)
    $scriptDir = rtrim(str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return $scriptDir === '' ? '/' : $scriptDir;
}

function url($path) {
    // Clean URL routing
    $cleanPaths = [
        'modules/auth/login.php' => 'login',
        'modules/auth/logout.php' => 'logout',
        'modules/dashboard/index.php' => 'dashboard',
        'modules/rapat/index.php' => 'rapat',
        'modules/rapat/buat.php' => 'rapat/buat',
        'modules/rapat/arsip.php' => 'rapat/arsip',
        'modules/guru/index.php' => 'guru',
        'modules/guru/tambah.php' => 'guru/tambah',
        'modules/users/index.php' => 'users',
        'modules/users/tambah.php' => 'users/tambah',
        'modules/setting/index.php' => 'setting',
    ];
    
    // Handle detail pages with ID
    if (preg_match('#modules/rapat/(detail|edit|kehadiran|dokumentasi|cetak)\.php\?id=(\d+)#', $path, $m)) {
        $path = 'rapat/' . $m[1] . '/' . $m[2];
    } elseif (preg_match('#modules/guru/edit\.php\?id=(\d+)#', $path, $m)) {
        $path = 'guru/edit/' . $m[1];
    } elseif (preg_match('#modules/users/edit\.php\?id=(\d+)#', $path, $m)) {
        $path = 'users/edit/' . $m[1];
    } elseif (isset($cleanPaths[$path])) {
        $path = $cleanPaths[$path];
    }
    
    $path = '/' . ltrim($path, '/');
    return base_url() . $path;
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: ' . url('login'));
        exit;
    }
}

function redirect_to($url) {
    header('Location: ' . $url);
    exit;
}

function redirect($path) {
    header('Location: ' . url($path));
    exit;
}

function set_flash($type, $msg) {
    $_SESSION['_flash'] = ['type'=>$type,'msg'=>$msg];
}

function get_flash() {
    if (isset($_SESSION['_flash'])) {
        $f = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $f;
    }
    return null;
}

function current_user() {
    if (!is_logged_in()) return null;
    return [
        'user_id'=>$_SESSION['user_id'],
        'username'=>$_SESSION['username'],
        'role'=>$_SESSION['role'] ?? 'notulis',
        'nama_lengkap'=>$_SESSION['nama_lengkap'] ?? ''
    ];
}
