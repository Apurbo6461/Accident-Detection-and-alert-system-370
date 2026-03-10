<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$user = requireAuth();
$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];
$data = json_decode(file_get_contents('php://input') ?: '{}');

if ($method === 'POST') {
    $recordId = $data->record_id ?? 0;
    $amount = $data->amount ?? 0.0;
    $paymentMethod = $data->payment_method ?? 'card';

    if (!$recordId || !$amount) {
        http_response_code(400);
        echo json_encode(['error' => 'record_id and amount required']);
        exit;
    }

    // Simulate payment
    $transactionId = $data->transaction_id ?? '';

    if ($paymentMethod === 'bkash') {
        if (empty($transactionId)) {
            http_response_code(400);
            echo json_encode(['error' => 'bKash Transaction ID is required']);
            exit;
        }
        // Mock matching logic: must start with TRX and be at least 6 chars
        if (!preg_match('/^TRX[A-Z0-9]{3,}$/i', $transactionId)) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid bKash Transaction ID. It should look like TRX12345']);
            exit;
        }
    } else {
        // For cash or other, generate one if not provided
        if (empty($transactionId)) {
            $transactionId = 'TXN' . strtoupper(bin2hex(random_bytes(4)));
        }
    }

    $db->beginTransaction();
    try {
        $stmt = $db->prepare("INSERT INTO payments (record_id, amount, payment_method, transaction_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$recordId, $amount, $paymentMethod, $transactionId]);

        $stmt = $db->prepare("UPDATE medical_records SET payment_status = 'paid' WHERE record_id = ?");
        $stmt->execute([$recordId]);

        $db->commit();
        echo json_encode(['message' => 'Payment successful', 'transaction_id' => $transactionId]);
    } catch (Exception $e) {
        $db->rollBack();
        http_response_code(500);
        echo json_encode(['error' => 'Payment failed: ' . $e->getMessage()]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
?>