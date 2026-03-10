<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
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
require_once __DIR__ . '/../config/realtime.php';

$user = requireAuth(true);
$database = new Database();
$db = $database->getConnection();

$data = json_decode(file_get_contents('php://input') ?: '{}');
$action = $_GET['action'] ?? $data->action ?? '';

if ($action === 'ambulances') {
  $stmt = $db->query("SELECT a.ambulance_id, a.hospital_id, a.plate, a.status, a.lat, a.lng, h.name as hospital_name FROM ambulances a JOIN hospitals h ON a.hospital_id = h.hospital_id ORDER BY a.ambulance_id");
  echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
  exit;
}

if ($action === 'dispatch') {
  $accidentId = $data->accident_id ?? 0;
  $ambulanceId = $data->ambulance_id ?? 0;
  $etaMinutes = $data->eta_minutes ?? 15;
  if (!$accidentId || !$ambulanceId) {
    http_response_code(400);
    echo json_encode(['error' => 'accident_id and ambulance_id required']);
    exit;
  }
  $acc = $db->prepare("SELECT accident_id, lat, lng FROM accidents WHERE accident_id = ?");
  $acc->execute([$accidentId]);
  $accident = $acc->fetch(PDO::FETCH_ASSOC);
  if (!$accident) {
    http_response_code(404);
    echo json_encode(['error' => 'Accident not found']);
    exit;
  }
  $db->prepare("INSERT INTO ambulance_assignments (accident_id, ambulance_id, eta_minutes, status) VALUES (?, ?, ?, 'assigned')")->execute([$accidentId, $ambulanceId, $etaMinutes]);
  $db->prepare("UPDATE ambulances SET status = 'on-duty', lat = ?, lng = ? WHERE ambulance_id = ?")->execute([$accident['lat'], $accident['lng'], $ambulanceId]);
  $db->prepare("UPDATE accidents SET status = 'ambulance_assigned' WHERE accident_id = ?")->execute([$accidentId]);
  $db->prepare("INSERT INTO notifications (recipient_type, recipient_id, accident_id, message, status) VALUES ('ambulance', ?, ?, ?, 'sent')")->execute([$ambulanceId, $accidentId, "Dispatch to accident #$accidentId. ETA: {$etaMinutes} min"]);

  // Realtime updates
  sendRealtimeUpdate('ambulance', $ambulanceId, $accident['lat'], $accident['lng'], 'on-duty', ['eta_minutes' => $etaMinutes, 'accident_id' => $accidentId]);
  sendRealtimeUpdate('accident', $accidentId, $accident['lat'], $accident['lng'], 'medium', ['status' => 'ambulance_assigned']);

  echo json_encode(['message' => 'Ambulance dispatched', 'assignment_id' => $db->lastInsertId()]);
  exit;
}

if ($action === 'alert_hospitals') {
  $accidentId = $data->accident_id ?? 0;
  if (!$accidentId) {
    http_response_code(400);
    echo json_encode(['error' => 'accident_id required']);
    exit;
  }
  $acc = $db->prepare("SELECT accident_id, lat, lng FROM accidents WHERE accident_id = ?");
  $acc->execute([$accidentId]);
  $accident = $acc->fetch(PDO::FETCH_ASSOC);
  if (!$accident) {
    http_response_code(404);
    echo json_encode(['error' => 'Accident not found']);
    exit;
  }
  $stmt = $db->query("SELECT hospital_id, name, phone, lat, lng FROM hospitals");
  $hospitals = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $lat = (float) $accident['lat'];
  $lng = (float) $accident['lng'];
  $latR = deg2rad($lat);
  $lngR = deg2rad($lng);
  $inserted = 0;
  foreach ($hospitals as $h) {
    $rLat = deg2rad((float) $h['lat']);
    $rLng = deg2rad((float) $h['lng']);
    $dist = 6371000 * acos(cos($latR) * cos($rLat) * cos($rLng - $lngR) + sin($latR) * sin($rLat));
    $db->prepare("INSERT INTO hospital_alerts (accident_id, hospital_id, distance_m, status) VALUES (?, ?, ?, 'sent')")->execute([$accidentId, $h['hospital_id'], $dist]);
    $inserted++;
  }
  $db->prepare("UPDATE accidents SET status = 'alerted' WHERE accident_id = ? AND status = 'reported'")->execute([$accidentId]);
  echo json_encode(['message' => "Alerts sent to $inserted hospitals"]);
  exit;
}

if ($action === 'alert_police') {
  $accidentId = $data->accident_id ?? 0;
  if (!$accidentId) {
    http_response_code(400);
    echo json_encode(['error' => 'accident_id required']);
    exit;
  }
  $acc = $db->prepare("SELECT accident_id, lat, lng FROM accidents WHERE accident_id = ?");
  $acc->execute([$accidentId]);
  $accident = $acc->fetch(PDO::FETCH_ASSOC);
  if (!$accident) {
    http_response_code(404);
    echo json_encode(['error' => 'Accident not found']);
    exit;
  }
  $stmt = $db->query("SELECT station_id, name, phone, lat, lng FROM police_stations");
  $stations = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $lat = (float) $accident['lat'];
  $lng = (float) $accident['lng'];
  $latR = deg2rad($lat);
  $lngR = deg2rad($lng);
  $inserted = 0;
  foreach ($stations as $s) {
    $rLat = deg2rad((float) $s['lat']);
    $rLng = deg2rad((float) $s['lng']);
    $dist = 6371000 * acos(cos($latR) * cos($rLat) * cos($rLng - $lngR) + sin($latR) * sin($rLat));
    $db->prepare("INSERT INTO police_alerts (accident_id, station_id, distance_m, status) VALUES (?, ?, ?, 'sent')")->execute([$accidentId, $s['station_id'], $dist]);
    $inserted++;
  }
  $db->prepare("INSERT INTO notifications (recipient_type, recipient_id, accident_id, message, status) VALUES ('user', 0, ?, ?, 'sent')")->execute([$accidentId, "Police notified for accident #$accidentId"]);

  // Realtime update for police alerts
  sendRealtimeUpdate('police', $accidentId, $accident['lat'], $accident['lng'], 'medium', ['status' => 'police_notified']);

  echo json_encode(['message' => "Alerts sent to $inserted police stations"]);
  exit;
}

if ($action === 'update_accident') {
  $accidentId = $data->accident_id ?? 0;
  $status = $data->status ?? null;
  if (!$accidentId) {
    http_response_code(400);
    echo json_encode(['error' => 'accident_id required']);
    exit;
  }
  if ($status) {
    $valid = ['reported', 'alerted', 'ambulance_assigned', 'resolved', 'closed'];
    if (!in_array($status, $valid)) {
      http_response_code(400);
      echo json_encode(['error' => 'Invalid status']);
      exit;
    }
    $db->prepare("UPDATE accidents SET status = ? WHERE accident_id = ?")->execute([$status, $accidentId]);

    // Fetch accident details for realtime update
    $acc = $db->prepare("SELECT lat, lng, severity FROM accidents WHERE accident_id = ?");
    $acc->execute([$accidentId]);
    $details = $acc->fetch(PDO::FETCH_ASSOC);
    if ($details) {
      sendRealtimeUpdate('accident', $accidentId, $details['lat'], $details['lng'], $details['severity'], ['status' => $status]);
    }
  }
  echo json_encode(['message' => 'Accident updated']);
  exit;
}

if ($action === 'assign_doctor') {
  $accidentId = $data->accident_id ?? 0;
  $doctorId = $data->doctor_id ?? 0;
  if (!$accidentId || !$doctorId) {
    http_response_code(400);
    echo json_encode(['error' => 'accident_id and doctor_id required']);
    exit;
  }
  $stmt = $db->prepare("INSERT INTO doctor_assignments (accident_id, doctor_id) VALUES (?, ?)");
  if ($stmt->execute([$accidentId, $doctorId])) {
    echo json_encode(['message' => 'Doctor assigned successfully']);
  } else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to assign doctor']);
  }
  exit;
}

http_response_code(400);
echo json_encode(['error' => 'Invalid action. Use: ambulances, dispatch, alert_hospitals, alert_police, update_accident, assign_doctor']);
