<?php
/**
 * CSRF-Token API-Endpoint
 * Generiert sichere CSRF-Tokens für AJAX-Requests
 */

define('SECURE_ACCESS', true);
require_once '../functions.php';

// Setze JSON-Header
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Starte Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    // Generiere oder lade CSRF-Token
    $token = generateCSRFToken();
    
    // Token-Informationen
    $tokenInfo = [
        'token' => $token,
        'expires_in' => 3600, // 1 Stunde
        'generated_at' => time(),
        'fingerprint' => substr(md5($token . $_SERVER['REMOTE_ADDR']), 0, 8)
    ];
    
    echo json_encode([
        'success' => true,
        'data' => $tokenInfo,
        'timestamp' => time()
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'CSRF-Token konnte nicht generiert werden',
        'timestamp' => time()
    ], JSON_UNESCAPED_UNICODE);
}
?>