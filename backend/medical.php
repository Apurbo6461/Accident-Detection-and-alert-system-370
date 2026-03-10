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
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/realtime.php';

$user = requireAuth();
$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];
$data = json_decode(file_get_contents('php://input') ?: '{}');

if ($method === 'GET') {
    $action = $_GET['action'] ?? '';

    if ($action === 'doctor_assignments') {
        if ($user['role'] !== 'doctor') {
            http_response_code(403);
            echo json_encode(['error' => 'Doctor access required']);
            exit;
        }
        $stmt = $db->prepare("SELECT da.assignment_id, da.accident_id, da.status, a.lat, a.lng, a.occ_time, a.severity 
                             FROM doctor_assignments da 
                             JOIN doctors d ON da.doctor_id = d.doctor_id 
                             JOIN accidents a ON da.accident_id = a.accident_id 
                             WHERE d.user_id = ?");
        $stmt->execute([$user['id']]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    if ($action === 'patient_records') {
        // If doctor, only show records they created. If patient, only show records for their accidents.
        if ($user['role'] === 'doctor') {
            $stmt = $db->prepare("SELECT mr.*, u.name as doctor_name, d.specialization 
                                 FROM medical_records mr 
                                 JOIN doctors d ON mr.doctor_id = d.doctor_id 
                                 JOIN auth_users u ON d.user_id = u.id 
                                 WHERE d.user_id = ?");
            $stmt->execute([$user['id']]);
        } else {
            $stmt = $db->prepare("SELECT mr.*, u.name as doctor_name, d.specialization 
                                 FROM medical_records mr 
                                 JOIN accidents a ON mr.accident_id = a.accident_id 
                                 JOIN doctors d ON mr.doctor_id = d.doctor_id 
                                 JOIN auth_users u ON d.user_id = u.id 
                                 WHERE a.reported_by = ?");
            $stmt->execute([$user['id']]);
        }
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }
}

if ($method === 'POST') {
    if ($user['role'] !== 'doctor') {
        http_response_code(403);
        echo json_encode(['error' => 'Doctor access required']);
        exit;
    }

    $accidentId = $data->accident_id ?? 0;
    $reportText = $data->report_text ?? '';
    $prescription = $data->prescription ?? '';
    $fee = $data->fee ?? 0.0;

    if (!$accidentId || !$reportText) {
        http_response_code(400);
        echo json_encode(['error' => 'accident_id and report_text required']);
        exit;
    }

    // Get doctor_id
    $stmt = $db->prepare("SELECT doctor_id FROM doctors WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    $doctor = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$doctor) {
        http_response_code(404);
        echo json_encode(['error' => 'Doctor profile not found']);
        exit;
    }

    $stmt = $db->prepare("INSERT INTO medical_records (accident_id, doctor_id, report_text, prescription, fee) VALUES (?, ?, ?, ?, ?)");
    if ($stmt->execute([$accidentId, $doctor['doctor_id'], $reportText, $prescription, $fee])) {
        $db->prepare("UPDATE doctor_assignments SET status = 'completed' WHERE accident_id = ? AND doctor_id = ?")->execute([$accidentId, $doctor['doctor_id']]);

        // Fetch accident details for realtime update
        $stmt = $db->prepare("SELECT lat, lng, severity FROM accidents WHERE accident_id = ?");
        $stmt->execute([$accidentId]);
        $details = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($details) {
            sendRealtimeUpdate('medical', $accidentId, $details['lat'], $details['lng'], $details['severity'], [
                'status' => 'medical_updated',
                'doctor_name' => $user['name']
            ]);
        }

        echo json_encode(['message' => 'Medical record submitted successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to submit medical record']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
?>