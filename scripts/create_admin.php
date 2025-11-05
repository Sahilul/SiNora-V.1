<?php
// Usage: php scripts/create_admin.php username password "Nama Lengkap" [email]
// This script inserts an admin user into the users table using password_hash.

require_once __DIR__ . '/../config/database.php';

$argv_username = $argv[1] ?? null;
$argv_password = $argv[2] ?? null;
$argv_name = $argv[3] ?? 'Administrator';
$argv_email = $argv[4] ?? null;

if (!$argv_username || !$argv_password) {
    echo "Usage: php scripts/create_admin.php username password \"Nama Lengkap\" [email]\n";
    exit(1);
}

$hash = password_hash($argv_password, PASSWORD_BCRYPT);

$stmt = $conn->prepare('INSERT INTO users (username, password, nama_lengkap, email, role, status, created_at) VALUES (?,?,?,?,?,NOW(),NOW())');
$role = 'admin';
$status = 'aktif';
$stmt->bind_param('sssss', $argv_username, $hash, $argv_name, $argv_email, $role);
if ($stmt->execute()) {
    echo "Admin user created with id: " . $stmt->insert_id . "\n";
} else {
    echo "Error creating admin: " . $stmt->error . "\n";
}
