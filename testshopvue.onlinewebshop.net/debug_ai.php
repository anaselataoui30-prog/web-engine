<?php
require_once 'config.php';
if (!defined('SECURE_ACCESS')) { die('Direct access not permitted'); }
require_once 'client_auth.php';
require_once 'ai_config.php';

function httpPostJson($url, $headers, $body) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 20,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    return [$httpCode, $curlError, $response];
}

function testProvider($name, $key, $model) {
    echo "<h3>Testing $name</h3>";
    $prompt = "Return JSON: {\"primary_color\":\"#ff0000\"}";
    
    if ($name === 'gemini') {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($key);
        $body = json_encode(['contents' => [['parts' => [['text' => $prompt]]]]]);
        $headers = ['Content-Type: application/json'];
    } elseif ($name === 'groq') {
        $url = "https://api.groq.com/openai/v1/chat/completions";
        $body = json_encode(['model' => $model, 'messages' => [['role' => 'user', 'content' => $prompt]]]);
        $headers = ['Authorization: Bearer ' . $key, 'Content-Type: application/json'];
    } elseif ($name === 'mistral') {
        $url = "https://api.mistral.ai/v1/chat/completions";
        $body = json_encode(['model' => $model, 'messages' => [['role' => 'user', 'content' => $prompt]]]);
        $headers = ['Authorization: Bearer ' . $key, 'Content-Type: application/json'];
    } else {
        return;
    }
    
    [$code, $err, $resp] = httpPostJson($url, $headers, $body);
    echo "HTTP Code: $code<br>";
    if ($err) echo "cURL Error: " . htmlspecialchars($err) . "<br>";
    echo "Response snippet: " . htmlspecialchars(substr($resp, 0, 300)) . "<br><hr>";
}

$providers = getProviders();
foreach ($providers as $p) {
    $key = $p['keys'][0]; // first key only
    testProvider($p['name'], $key, $p['model']);
}
echo "Done.";