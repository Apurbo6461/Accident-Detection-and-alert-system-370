<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(200);
  exit;
}

// Ensure clean output
ini_set('display_errors', 0);
error_reporting(E_ALL & ~E_DEPRECATED);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/Accident.php';
require_once __DIR__ . '/../config/realtime.php';

$database = new Database();
$db = $database->getConnection();

$accident = new Accident($db);

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
  case 'GET':
    $stmt = $accident->readAll();
    $accidents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($accidents);
    break;

  case 'POST':
    $user = optionalAuth();
    $data = json_decode(file_get_contents("php://input"));
    $accident->vehicle_id = $data->vehicle_id ?? null;
    $accident->reported_by = $user['id'] ?? $data->reported_by ?? null;
    $accident->occ_time = $data->occ_time;
    $accident->lat = $data->lat;
    $accident->lng = $data->lng;
    $accident->severity = $data->severity ?? 'medium';

    if ($accident->create()) {
      sendRealtimeUpdate('accident', $accident->accident_id, $accident->lat, $accident->lng, $accident->severity, ['status' => 'reported']);
      echo json_encode(["message" => "Accident logged successfully", "id" => $accident->accident_id]);
    } else {
      echo json_encode(["error" => "Unable to log accident"]);
    }
    break;

  case 'PUT':
    requireAuth(true);
    $data = json_decode(file_get_contents("php://input"));
    $accident->accident_id = $data->accident_id;
    $accident->status = $data->status;
    if ($accident->updateStatus()) {
      // Fetch accident details to get lat/lng for realtime update
      $stmt = $db->prepare("SELECT lat, lng, severity FROM accidents WHERE accident_id = ?");
      $stmt->execute([$accident->accident_id]);
      $details = $stmt->fetch(PDO::FETCH_ASSOC);
      if ($details) {
        sendRealtimeUpdate('accident', $accident->accident_id, $details['lat'], $details['lng'], $details['severity'], ['status' => $accident->status]);
      }
      echo json_encode(["message" => "Status updated"]);
    } else {
      echo json_encode(["error" => "Update failed"]);
    }
    break;

  default:
    echo json_encode(["error" => "Unsupported request method"]);
}
?>