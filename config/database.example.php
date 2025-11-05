<?php
/**
 * Database Configuration Example
 * 
 * Copy file ini menjadi 'database.php' dan sesuaikan dengan konfigurasi database Anda
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');  // Kosongkan untuk development local
define('DB_NAME', 'sinora');

// Koneksi database
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, 'utf8mb4');
