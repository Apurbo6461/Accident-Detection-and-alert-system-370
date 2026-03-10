<?php
// Run to create a standard test user: php create-test-user.php
require_once __DIR__ . '/config/db.php';
$db = (new Database())->getConnection();

$email = 'user@test.com';
$password = 'user123';
$name = 'user';
$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $db->prepare("INSERT INTO auth_users (email, password_hash, role, name) VALUES (?, ?, 'user', ?) ON DUPLICATE KEY UPDATE name = ?, password_hash = ?");
$stmt->execute([$email, $hash, $name, $name, $hash]);

echo "Test User created:\n";
echo "Email: $email\n";
echo "Password: $password\n";
echo "Name: $name\n";
