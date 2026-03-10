<?php
require_once __DIR__ . '/db.php';

function getAuthToken() {
  $headers = getallheaders();
  $auth = $headers['Authorization'] ?? $headers['authorization'] ?? '';
  if (preg_match('/Bearer\s+(.+)/', $auth, $m)) return trim($m[1]);
  return $_GET['token'] ?? $_POST['token'] ?? null;
}

function requireAuth($requireAdmin = false) {
  $token = getAuthToken();
  if (!$token) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized - login required']);
    exit;
  }
  $db = (new Database())->getConnection();
  $stmt = $db->prepare("SELECT u.id, u.email, u.role, u.name FROM auth_users u JOIN auth_sessions s ON u.id = s.user_id WHERE s.token = ? AND s.expires_at > datetime('now')");
  $stmt->execute([$token]);
  $user = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$user) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid or expired token']);
    exit;
  }
  if ($requireAdmin && $user['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Admin access required']);
    exit;
  }
  return $user;
}

function optionalAuth() {
  $token = getAuthToken();
  if (!$token) return null;
  $db = (new Database())->getConnection();
  $stmt = $db->prepare("SELECT u.id, u.email, u.role, u.name FROM auth_users u JOIN auth_sessions s ON u.id = s.user_id WHERE s.token = ? AND s.expires_at > datetime('now')");
  $stmt->execute([$token]);
  return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}
