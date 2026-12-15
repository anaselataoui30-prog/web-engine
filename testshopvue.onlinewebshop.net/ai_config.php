<?php
// ai_config.php – AI Provider Manager with key rotation and failover

require_once 'config.php';   // assume this loads your key constants

// ---------- PROVIDER DEFINITIONS ----------
function getProviders() {
    $providers = [];

    // Gemini
    if (defined('GEMINI_KEYS') && !empty(GEMINI_KEYS)) {
        $providers[] = [
            'name' => 'gemini',
            'keys' => GEMINI_KEYS,
            'model' => 'gemini-flash-latest',   // exact as requested
            'endpoint' => 'https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent',
        ];
    }

    // Groq
    if (defined('GROQ_KEYS') && !empty(GROQ_KEYS)) {
        $providers[] = [
            'name' => 'groq',
            'keys' => GROQ_KEYS,
            'model' => 'groq/compound',           // exact as requested
            'endpoint' => 'https://api.groq.com/openai/v1/chat/completions',
        ];
    }

    // Mistral
    if (defined('MISTRAL_KEYS') && !empty(MISTRAL_KEYS)) {
        $providers[] = [
            'name' => 'mistral',
            'keys' => MISTRAL_KEYS,
            'model' => 'mistral-small-2603',      // best choice for our use case
            'endpoint' => 'https://api.mistral.ai/v1/chat/completions',
        ];
    }

    return $providers;
}

// ---------- COOLDOWN CACHE ----------
function getCooldownFile() {
    $dir = sys_get_temp_dir() . '/ai_cooldowns/';
    if (!is_dir($dir)) mkdir($dir, 0700, true);
    return $dir . 'cooldowns.json';
}

function loadCooldowns() {
    $file = getCooldownFile();
    if (!file_exists($file)) return [];
    $data = json_decode(file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

function saveCooldowns($cooldowns) {
    file_put_contents(getCooldownFile(), json_encode($cooldowns, JSON_PRETTY_PRINT));
}

function isKeyCooldown($providerName, $keyIndex, $cooldowns) {
    $key = $providerName . '_' . $keyIndex;
    if (!isset($cooldowns[$key])) return false;
    return $cooldowns[$key] > time();
}

function setKeyCooldown($providerName, $keyIndex, $cooldowns, $minutes = 5) {
    $key = $providerName . '_' . $keyIndex;
    $cooldowns[$key] = time() + ($minutes * 60);
    saveCooldowns($cooldowns);
}

// ---------- PROVIDER CALLS ----------
function callGemini($key, $model, $prompt) {
    $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($key);
    $body = json_encode([
        'contents' => [
            ['parts' => [['text' => $prompt]]]
        ]
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT => 30,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) return false;

    $json = json_decode($response, true);
    $text = $json['candidates'][0]['content']['parts'][0]['text'] ?? '';
    return $text !== '' ? $text : false;
}

function callGroq($key, $model, $prompt) {
    $url = "https://api.groq.com/openai/v1/chat/completions";
    $body = json_encode([
        'model' => $model,
        'messages' => [['role' => 'user', 'content' => $prompt]],
        'temperature' => 0.7,
        'max_tokens' => 2000,
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $key,
            'Content-Type: application/json',
        ],
        CURLOPT_TIMEOUT => 30,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) return false;

    $json = json_decode($response, true);
    $text = $json['choices'][0]['message']['content'] ?? '';
    return $text !== '' ? $text : false;
}

function callMistral($key, $model, $prompt) {
    $url = "https://api.mistral.ai/v1/chat/completions";
    $body = json_encode([
        'model' => $model,
        'messages' => [['role' => 'user', 'content' => $prompt]],
        'temperature' => 0.7,
        'max_tokens' => 2000,
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $key,
            'Content-Type: application/json',
        ],
        CURLOPT_TIMEOUT => 30,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) return false;

    $json = json_decode($response, true);
    $text = $json['choices'][0]['message']['content'] ?? '';
    return $text !== '' ? $text : false;
}

// ---------- MAIN AI ENGINE ----------
function generateWithAI($prompt) {
    $providers = getProviders();
    if (empty($providers)) {
        return ['error' => 'No AI providers configured.'];
    }

    $cooldowns = loadCooldowns();

    // Build the full system prompt with settings schema
    $systemPrompt = "You are an AI store customizer. Based on the user's idea, return ONLY a valid JSON object containing the following keys (all optional; use sensible defaults):\n";
    $systemPrompt .= "primary_color, hero_bg_color, hero_text_color, body_bg_color, body_text_color, header_bg_color, header_text_color, pillars_bg, pillars_text, trust_bg, trust_text, currency_symbol, site_name, hero_badge, hero_title, hero_subtitle, hero_btn_primary, hero_btn_outline, show_deals (0/1), whatsapp_number, facebook_url, instagram_url, pillar1_icon, pillar1_title, pillar1_subtitle, pillar2_icon, pillar2_title, pillar2_subtitle, pillar3_icon, pillar3_title, pillar3_subtitle, pillar4_icon, pillar4_title, pillar4_subtitle, trust1_icon, trust1_text, trust2_icon, trust2_text, trust3_icon, trust3_text, trust4_icon, trust4_text.\n";
    $systemPrompt .= "Use hex colors. Keep values short and appropriate.\n\nUser idea: " . $prompt . "\n\nReturn ONLY the JSON object, no markdown.";

    foreach ($providers as $provider) {
        $providerName = $provider['name'];
        $keys = $provider['keys'];
        $model = $provider['model'];

        // Try each key in rotation, respecting cooldowns
        foreach ($keys as $index => $key) {
            if (isKeyCooldown($providerName, $index, $cooldowns)) {
                continue;
            }

            $responseText = false;
            switch ($providerName) {
                case 'gemini':
                    $responseText = callGemini($key, $model, $systemPrompt);
                    break;
                case 'groq':
                    $responseText = callGroq($key, $model, $systemPrompt);
                    break;
                case 'mistral':
                    $responseText = callMistral($key, $model, $systemPrompt);
                    break;
            }

            if ($responseText !== false) {
                // Try to parse JSON
                $cleanText = trim($responseText);
                // Remove markdown code fences if present
                $cleanText = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $cleanText);
                $settings = json_decode($cleanText, true);
                if (is_array($settings) && !empty($settings)) {
                    return $settings;
                }
                // If JSON invalid, mark key cooldown and continue
                setKeyCooldown($providerName, $index, $cooldowns, 2);
            } else {
                // API call failed, mark cooldown
                setKeyCooldown($providerName, $index, $cooldowns, 5);
            }
        }
    }

    return ['error' => 'All AI providers failed. Please try again later.'];
}