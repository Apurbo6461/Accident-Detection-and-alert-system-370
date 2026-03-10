<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(200);
  exit;
}

require_once __DIR__ . '/../config/db.php';

$database = new Database();
$db = $database->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
  if (isset($_GET['lat']) && isset($_GET['lng'])) {
    $lat = (float) $_GET['lat'];
    $lng = (float) $_GET['lng'];
    $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
      $stmt = $db->query("SELECT station_id, name, phone, address, lat, lng FROM police_stations");
      $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
      $latR = deg2rad($lat);
      $lngR = deg2rad($lng);
      foreach ($rows as &$r) {
        $rLat = deg2rad((float) $r['lat']);
        $rLng = deg2rad((float) $r['lng']);
        $r['distance_m'] = 6371000 * acos(cos($latR) * cos($rLat) * cos($rLng - $lngR) + sin($latR) * sin($rLat));
      }
      usort($rows, fn($a, $b) => $a['distance_m'] <=> $b['distance_m']);
      $rows = array_slice($rows, 0, 3);
    } else {
      $stmt = $db->prepare("SELECT station_id, name, phone, address, lat, lng, (6371000 * acos(cos(radians(?)) * cos(radians(lat)) * cos(radians(lng) - radians(?)) + sin(radians(?)) * sin(radians(lat)))) AS distance_m FROM police_stations ORDER BY distance_m ASC LIMIT 3");
      $stmt->execute([$lat, $lng, $lat]);
      $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    echo json_encode(['nearest' => $rows]);
  } else {
    $stmt = $db->query("SELECT station_id, name, phone, address, lat, lng FROM police_stations ORDER BY name");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
  }
}
