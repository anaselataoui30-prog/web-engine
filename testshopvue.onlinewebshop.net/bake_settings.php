<?php
// bake_settings.php
// Replaces $settings['xxx'] with hardcoded values in a PHP file
function bakeFile($sourcePath, $settings) {
    $content = file_get_contents($sourcePath);
    
    // Replace all $settings['xxx'] with hardcoded values
    foreach ($settings as $key => $value) {
        // Escape single quotes for the replacement
        $escaped = addcslashes($value, "'");
        $pattern = "/\\\$settings\s*\[\s*'{$key}'\s*\]/";
        $replacement = "'" . $escaped . "'";
        $content = preg_replace($pattern, $replacement, $content);
    }
    
    // Replace $settings['xxx'] ?? 'default' patterns
    foreach ($settings as $key => $value) {
        $escaped = addcslashes($value, "'");
        $pattern = "/\\\$settings\s*\[\s*'{$key}'\s*\]\s*\?\?\s*'[^']*'/";
        $replacement = "'" . $escaped . "'";
        $content = preg_replace($pattern, $replacement, $content);
    }
    
    return $content;
}