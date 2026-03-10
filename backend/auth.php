<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$database = new Database();
$db = $database->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
  $user = optionalAuth();
  if (!$user) {
    echo json_encode(['logged_in' => false]);
    exit;
  }
  echo json_encode(['logged_in' => true, 'user' => ['id' => (int)$user['id'], 'email' => $user['email'], 'role' => $user['role'], 'name' => $user['name']]]);
  exit;
}

if ($method === 'POST') {
  $data = json_decode(file_get_contents('php://input'));
  $action = $data->action ?? 'login';

  if ($action === 'login') {
    $email = $data->email ?? '';
    $password = $data->password ?? '';
    if (!$email || !$password) {
      http_response_code(400);
      echo json_encode(['error' => 'Email and password required']);
      exit;
    }
    $stmt = $db->prepare("SELECT id, email, password_hash, role, name FROM auth_users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user || !password_verify($password, $user['password_hash'])) {
      http_response_code(401);
      echo json_encode(['error' => 'Invalid email or password']);
      exit;
    }
    $token = bin2hex(random_bytes(32));
    $stmt = $db->prepare("INSERT INTO auth_sessions (token, user_id, expires_at) VALUES (?, ?, datetime('now', '+7 days'))");
    $stmt->execute([$token, $user['id']]);
    echo json_encode([
      'token' => $token,
      'user' => ['id' => (int)$user['id'], 'email' => $user['email'], 'role' => $user['role'], 'name' => $user['name']]
    ]);
  } elseif ($action === 'register') {
    $email = $data->email ?? '';
    $password = $data->password ?? '';
    $name = $data->name ?? '';
    if (!$email || !$password || !$name) {
      http_response_code(400);
      echo json_encode(['error' => 'Email, password and name required']);
      exit;
    }
    $existing = $db->prepare("SELECT id FROM auth_users WHERE email = ?");
    $existing->execute([$email]);
    if ($existing->fetch()) {
      http_response_code(400);
      echo json_encode(['error' => 'Email already registered']);
      exit;
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO auth_users (email, password_hash, role, name) VALUES (?, ?, 'user', ?)");
    $stmt->execute([$email, $hash, $name]);
    $userId = $db->lastInsertId();
    $token = bin2hex(random_bytes(32));
    $db->prepare("INSERT INTO auth_sessions (token, user_id, expires_at) VALUES (?, ?, datetime('now', '+7 days'))")->execute([$token, $userId]);
    echo json_encode([
      'token' => $token,
      'user' => ['id' => (int)$userId, 'email' => $email, 'role' => 'user', 'name' => $name]
    ]);
  } elseif ($action === 'logout') {
    $token = getAuthToken();
    if ($token) {
      $db->prepare("DELETE FROM auth_sessions WHERE token = ?")->execute([$token]);
    }
    echo json_encode(['message' => 'Logged out']);
  } else {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid action']);
  }
}
