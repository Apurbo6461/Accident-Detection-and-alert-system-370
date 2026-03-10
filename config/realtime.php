<?php
require_once __DIR__ . '/load-env.php';

function sendRealtimeUpdate($type, $id, $lat, $lng, $status, $extra = [])
{
    $socketUrl = getenv('VITE_SOCKET_URL') ?: 'http://localhost:4000';
    $url = $socketUrl . '/update';

    $payload = array_merge([
        'type' => $type,
        'id' => $id,
        'lat' => (float) $lat,
        'lng' => (float) $lng,
        'status' => $status,
        'timestamp' => date('c')
    ], $extra);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 2); // Short timeout to avoid blocking PHP

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    // curl_close($ch); // Deprecated in PHP 8.1+, as instances are now objects and cleaned up by GC

    if ($httpCode >= 200 && $httpCode < 300) {
        return true;
    }
    return false;
}
?>