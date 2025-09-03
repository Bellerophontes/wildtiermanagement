<?php
/**
 * API-Endpoint für Authentifizierung
 * Behandelt Login/Logout-Anfragen mit JSON-Response
 */

define('SECURE_ACCESS', true);
require_once '../config.php';
require_once '../auth.php';

// Setze JSON-Header
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// CORS-Header für AJAX-Anfragen
header('Access-Control-Allow-Origin: ' . ($_SERVER['HTTP_HOST'] ?? '*'));
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

// OPTIONS-Request für CORS-Preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

/**
 * API-Response-Handler
 */
class ApiResponse {
    public static function success($data = null, $message = null) {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => time()
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    public static function error($message, $code = 400, $fieldErrors = null) {
        http_response_code($code);
        echo json_encode([
            'success' => false,
            'message' => $message,
            'field_errors' => $fieldErrors,
            'timestamp' => time()
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    public static function unauthorized($message = 'Zugriff verweigert') {
        self::error($message, 401);
    }
    
    public static function forbidden($message = 'Nicht autorisiert') {
        self::error($message, 403);
    }
    
    public static function notFound($message = 'Ressource nicht gefunden') {
        self::error($message, 404);
    }
    
    public static function methodNotAllowed($message = 'HTTP-Methode nicht erlaubt') {
        self::error($message, 405);
    }
    
    public static function rateLimited($message = 'Zu viele Anfragen') {
        self::error($message, 429);
    }
}

/**
 * Request-Validator
 */
class RequestValidator {
    public static function validateJson() {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (strpos($contentType, 'application/json') === 0) {
            $input = json_decode(file_get_contents('php://input'), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                ApiResponse::error('Ungültiges JSON-Format');
            }
            return $input;
        }
        return null;
    }
    
    public static function validateCSRF($token) {
        if (!$token) {
            ApiResponse::error('CSRF-Token fehlt');
        }
        
        if (!validateCSRFToken($token)) {
            ApiResponse::error('Ungültiges CSRF-Token');
        }
    }
    
    public static function requirePost() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            ApiResponse::methodNotAllowed('Nur POST-Anfragen erlaubt');
        }
    }
    
    public static function requireAuth() {
        if (!Auth::check()) {
            ApiResponse::unauthorized();
        }
    }
}

/**
 * Rate Limiting
 */
class RateLimit {
    private static $redisEnabled = false;
    private static $limits = [
        'login' => ['max' => 5, 'window' => 900], // 5 Versuche in 15 Minuten
        'api' => ['max' => 100, 'window' => 3600], // 100 API-Calls pro Stunde
    ];
    
    public static function check($action = 'api') {
        if (!isset(self::$limits[$action])) {
            return true;
        }
        
        $limit = self::$limits[$action];
        $key = $action . '_' . self::getClientId();
        
        // Einfaches File-basiertes Rate Limiting (für Shared Hosting)
        $rateLimitFile = sys_get_temp_dir() . '/wildtier_rate_' . md5($key) . '.tmp';
        
        $now = time();
        $attempts = [];
        
        // Bestehende Versuche laden
        if (file_exists($rateLimitFile)) {
            $data = file_get_contents($rateLimitFile);
            $attempts = json_decode($data, true) ?: [];
        }
        
        // Alte Versuche entfernen
        $attempts = array_filter($attempts, function($timestamp) use ($now, $limit) {
            return ($now - $timestamp) < $limit['window'];
        });
        
        // Limit prüfen
        if (count($attempts) >= $limit['max']) {
            return false;
        }
        
        // Neuen Versuch hinzufügen
        $attempts[] = $now;
        file_put_contents($rateLimitFile, json_encode($attempts));
        
        return true;
    }
    
    private static function getClientId() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        return md5($ip . $userAgent);
    }
}

/**
 * Hauptlogik
 */
try {
    // Rate Limiting prüfen
    if (!RateLimit::check('api')) {
        ApiResponse::rateLimited('Zu viele Anfragen. Bitte warten Sie einige Minuten.');
    }
    
    $action = $_GET['action'] ?? $_POST['action'] ?? 'login';
    
    switch ($action) {
        case 'login':
            handleLogin();
            break;
            
        case 'logout':
            handleLogout();
            break;
            
        case 'check':
            handleAuthCheck();
            break;
            
        case 'refresh':
            handleSessionRefresh();
            break;
            
        default:
            ApiResponse::error('Unbekannte Aktion: ' . $action);
    }
    
} catch (AuthException $e) {
    ApiResponse::unauthorized($e->getMessage());
} catch (SecurityException $e) {
    ApiResponse::forbidden($e->getMessage());
} catch (ValidationException $e) {
    ApiResponse::error($e->getMessage(), 400);
} catch (Exception $e) {
    // Log unexpected errors
    error_log('API Auth Error: ' . $e->getMessage());
    ApiResponse::error('Ein unerwarteter Fehler ist aufgetreten', 500);
}

/**
 * Login-Handler
 */
function handleLogin() {
    RequestValidator::requirePost();
    
    // Input validieren
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $rememberMe = !empty($_POST['remember_me']);
    $csrfToken = $_POST['csrf_token'] ?? '';
    
    // CSRF prüfen
    RequestValidator::validateCSRF($csrfToken);
    
    // Rate Limiting für Login-Versuche
    if (!RateLimit::check('login')) {
        ApiResponse::rateLimited('Zu viele Login-Versuche. Bitte warten Sie 15 Minuten.');
    }
    
    // Validierung
    $fieldErrors = [];
    
    if (empty($username)) {
        $fieldErrors['username'] = 'Benutzername oder E-Mail ist erforderlich';
    }
    
    if (empty($password)) {
        $fieldErrors['password'] = 'Passwort ist erforderlich';
    }
    
    if (!empty($fieldErrors)) {
        ApiResponse::error('Eingabefehler', 400, $fieldErrors);
    }
    
    try {
        // Login-Versuch
        Auth::login($username, $password, $rememberMe);
        
        $user = Auth::user();
        
        // Erfolgreiche Anmeldung protokollieren
        logPerformance('auth_login', 'POST', microtime(true), memory_get_usage(true));
        
        ApiResponse::success([
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'role' => $user['role'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name']
            ],
            'redirect_url' => $_POST['redirect'] ?? 'index.php'
        ], 'Erfolgreich angemeldet');
        
    } catch (AuthException $e) {
        // Login-Fehler protokollieren
        Auth::log('failed_login_attempt', 'system', null, ['username' => $username, 'error' => $e->getMessage()]);
        
        ApiResponse::error($e->getMessage(), 401);
    }
}

/**
 * Logout-Handler
 */
function handleLogout() {
    if (Auth::check()) {
        $username = Auth::user()['username'];
        Auth::logout();
        
        ApiResponse::success(null, "Benutzer $username erfolgreich abgemeldet");
    } else {
        ApiResponse::success(null, 'Bereits abgemeldet');
    }
}

/**
 * Auth-Status prüfen
 */
function handleAuthCheck() {
    if (Auth::check()) {
        $user = Auth::user();
        
        ApiResponse::success([
            'authenticated' => true,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'role' => $user['role'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name']
            ],
            'session_expires' => $_SESSION['last_activity'] + 3600, // 1 Stunde Session-Timeout
            'is_admin' => Auth::isAdmin()
        ]);
    } else {
        ApiResponse::success([
            'authenticated' => false
        ]);
    }
}

/**
 * Session erneuern
 */
function handleSessionRefresh() {
    RequestValidator::requireAuth();
    
    try {
        // Session-ID erneuern für Sicherheit
        session_regenerate_id(true);
        
        // Aktivitätszeitpunkt aktualisieren
        $_SESSION['last_activity'] = time();
        
        // Session in DB aktualisieren
        SecureSession::saveToDatabase(Auth::user()['id']);
        
        ApiResponse::success(null, 'Session erfolgreich erneuert');
        
    } catch (Exception $e) {
        ApiResponse::error('Session-Erneuerung fehlgeschlagen');
    }
}

/**
 * Performance-Logging
 */
function logPerformance($endpoint, $method, $startTime, $startMemory) {
    try {
        $db = getDB();
        
        $responseTime = (microtime(true) - $startTime) * 1000; // in Millisekunden
        $memoryUsage = (memory_get_usage(true) - $startMemory) / 1024 / 1024; // in MB
        
        $db->execute(
            "INSERT INTO performance_logs (endpoint, method, response_time_ms, memory_usage_mb, status_code, user_id) VALUES (?, ?, ?, ?, ?, ?)",
            [
                $endpoint,
                $method,
                round($responseTime, 2),
                round($memoryUsage, 2),
                http_response_code(),
                Auth::user()['id'] ?? null
            ]
        );
    } catch (Exception $e) {
        // Silent fail - Performance-Logging soll Hauptfunktion nicht beeinträchtigen
        error_log('Performance logging failed: ' . $e->getMessage());
    }
}
?>