<?php
if (!defined('SECURE_ACCESS')) { die('Direct access not permitted'); }
session_start();
require_once 'client_auth.php';

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if ($input) {
    $_SESSION['preview_settings'] = $input;
    echo json_encode(['status' => 'ok']);
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid data']);
}