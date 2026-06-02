<?php
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['curl_text'])) {
    echo json_encode([
        'status' => false,
        'message' => 'Session Expired'
    ]);
    exit;
}

echo json_encode([
    'status' => true,
    'employee' => $_SESSION['employee'] ?? [],
    'user' => $_SESSION['user'] ?? []
]);