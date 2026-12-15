<?php
require_once 'config.php';
if (!defined('SECURE_ACCESS')) { die('Direct access not permitted'); }

require_once 'client_auth.php';
require_once 'ai_config.php';

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Get the prompt
$prompt = trim($_POST['prompt'] ?? '');

if ($prompt === '') {
    echo json_encode(['error' => 'Please enter a description.']);
    exit;
}

// Call the AI engine
$result = generateWithAI($prompt);

if (isset($result['error'])) {
    echo json_encode(['error' => $result['error']]);
    exit;
}

// Return the generated settings
echo json_encode(['settings' => $result]);