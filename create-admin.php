<?php
// Run once to create admin user for MySQL: php create-admin.php
require_once __DIR__ . '/config/db.php';
$db = (new Database())->getConnection();
$email = 'admin@admin.com';
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $db->prepare("INSERT INTO auth_users (email, password_hash, role, name) VALUES (?, ?, 'admin', 'Admin User') ON DUPLICATE KEY UPDATE password_hash = ?");
$stmt->execute([$email, $hash, $hash]);
echo "Admin created: $email / $password\n";
