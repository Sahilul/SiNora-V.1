
<?php
// Professional landing: redirect to login if not logged in, dashboard if logged in
session_start();
$base = dirname($_SERVER['SCRIPT_NAME']);
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $base . '/modules/auth/login.php');
    exit;
}
header('Location: ' . $base . '/modules/dashboard/index.php');
exit;
