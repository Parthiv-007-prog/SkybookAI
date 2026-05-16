<?php
require_once __DIR__ . '/functions.php';
header('Content-Type: application/json');

$data      = json_decode(file_get_contents('php://input'), true);
$flight_id = (int)($data['flight_id'] ?? 0);
$class     = sanitize($data['class'] ?? 'economy');
$prefs     = ['window' => (bool)($data['window'] ?? false), 'aisle' => (bool)($data['aisle'] ?? false)];

if (!$flight_id) {
    echo json_encode(['recommendations' => []]);
    exit;
}

$recs = getAISeatRecommendation($flight_id, $class, $prefs);
echo json_encode(['recommendations' => $recs ?? []]);
