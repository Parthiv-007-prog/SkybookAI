<?php
require_once __DIR__ . '/functions.php';
header('Content-Type: application/json');

$data   = json_decode(file_get_contents('php://input'), true);
$code   = sanitize($data['code'] ?? '');
$amount = (float)($data['amount'] ?? 0);

if (!$code || $amount <= 0) {
    echo json_encode(['valid' => false, 'message' => 'Invalid request.']);
    exit;
}

$result = validateCoupon($code, $amount);
echo json_encode($result);
