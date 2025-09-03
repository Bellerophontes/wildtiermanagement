<?php
/**
 * Authentifizierungs-System mit sicherer Session-Verwaltung
 * Unterstützt Admin- und Jäger-Rollen mit Datenbereichstrennung
 */

// Verhindere direkten Zugriff
if (!defined('SECURE_ACCESS')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Direkter Zugriff verboten');
}

require_once 'config.php';

/**
 * Session-Manager mit erhöhter Sicherheit
 */
class SecureSession {
    private static $sessionName = 'WILDTIER_SESSION';
    private static $cookieLifetime = 3600; // 1 Stunde
    
    /**
     * Startet sichere Session
     */
    public static function start() {
        // Session-Cookie-Parameter setzen
        $cookieParams = [
            'lifetime' => self::$cookieLifetime,
            'path' => '/',
            'domain' => $_SERVER['HTTP_HOST'] ?? '',
            'secure' => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Strict'
        ];
        
        session_set_cookie_params($cookieParams);
        session_name(self::$sessionName);
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Session-Sicherheit prüfen
        self::validateSession();
    }
    
    /**
     * Validiert aktuelle Session
     */
    private static function validateSession() {
        // Neue Session: Fingerprint erstellen
        if (!isset($_SESSION['fingerprint'])) {
            $_SESSION['fingerprint'] = self::generateFingerprint();
            $_SESSION['created_at'] = time();
            $_SESSION['last_activity'] = time();
            return;
        }
        
        // Fingerprint prüfen
        if ($_SESSION['fingerprint'] !== self::generateFingerprint()) {
            self::destroy();
            throw new SecurityException('Session-Fingerprint stimmt nicht überein');
        }
        
        // Session-Timeout prüfen
        if (time() - $_SESSION['last_activity'] > self::$cookieLifetime) {
            self::destroy();
            throw new SecurityException('Session ist abgelaufen');
        }
        
        // Session-ID regelmäßig erneuern (alle 15 Minuten)
        if (time() - $_SESSION['last_activity'] > 900) {
            session_regenerate_id(true);
        }
        
        $_SESSION['last_activity'] = time();
    }
    
    /**
     * Erstellt Browser-Fingerprint
     */
    private static function generateFingerprint() {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $acceptLanguage = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
        $acceptEncoding = $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '';
        
        return hash('sha256', $userAgent . $acceptLanguage . $acceptEncoding . $_SERVER['REMOTE_ADDR']);
    }
    
    /**
     * Zerstört Session komplett
     */
    public static function destroy() {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_unset();
            session_destroy();
        }
        
        // Session-Cookie löschen
        if (isset($_COOKIE[self::$sessionName])) {
            setcookie(self::$sessionName, '', time() - 3600, '/');
        }
    }
    
    /**
     * Speichert Session in Datenbank
     */
    public static function saveToDatabase($userId) {
        $db = getDB();
        
        // Alte Sessions des Users löschen
        $db->execute("DELETE FROM user_sessions WHERE user_id = ?", [$userId]);
        
        // Neue Session speichern
        $sessionId = session_id();
        $expiresAt = date('Y-m-d H:i:s', time() + self::$cookieLifetime);
        $ipAddress = $_SERVER['REMOTE_ADDR'];
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $db->execute(
            "INSERT INTO user_sessions (id, user_id, expires_at, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)",
            [$sessionId, $userId, $expiresAt, $ipAddress, $userAgent]
        );
    }
    
    /**
     * Lädt Session aus Datenbank
     */
    public static function loadFromDatabase() {
        if (!isset($_SESSION['user_id'])) return false;
        
        $db = getDB();
        $sessionId = session_id();
        
        $session = $db->fetch(
            "SELECT * FROM user_sessions WHERE id = ? AND expires_at > NOW()",
            [$sessionId]
        );
        
        if (!$session) {
            self::destroy();
            return false;
        }
        
        return true;
    }
}

/**
 * Benutzer-Authentifizierung
 */
class Auth {
    private static $user = null;
    private static $maxLoginAttempts = 5;
    private static $lockoutTime = 900; // 15 Minuten
    
    /**
     * Initialisiert Authentifizierung
     */
    public static function init() {
        SecureSession::start();
        
        if (isset($_SESSION['user_id'])) {
            self::$user = self::loadUser($_SESSION['user_id']);
            
            // Prüfe Session in Datenbank
            if (!SecureSession::loadFromDatabase()) {
                self::logout();
            }
        }
    }
    
    /**
     * Authentifiziert Benutzer
     */
    public static function login($username, $password, $rememberMe = false) {
        // Rate Limiting prüfen
        if (self::isLockedOut($username)) {
            throw new AuthException('Account ist temporär gesperrt. Versuchen Sie es später erneut.');
        }
        
        $db = getDB();
        
        // Benutzer laden
        $user = $db->fetch(
            "SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1",
            [$username, $username]
        );
        
        if (!$user) {
            self::recordFailedAttempt($username);
            throw new AuthException('Ungültige Anmeldedaten');
        }
        
        // Passwort prüfen
        if (!password_verify($password, $user['password_hash'])) {
            self::recordFailedAttempt($username);
            throw new AuthException('Ungültige Anmeldedaten');
        }
        
        // Passwort-Hash aktualisieren falls nötig
        if (password_needs_rehash($user['password_hash'], PASSWORD_ARGON2ID)) {
            $newHash = password_hash($password, PASSWORD_ARGON2ID);
            $db->execute("UPDATE users SET password_hash = ? WHERE id = ?", [$newHash, $user['id']]);
        }
        
        // Login erfolgreich
        self::clearFailedAttempts($username);
        self::createSession($user);
        self::updateLastLogin($user['id']);
        
        return true;
    }
    
    /**
     * Meldet Benutzer ab
     */
    public static function logout() {
        if (self::$user) {
            // Session aus DB löschen
            $db = getDB();
            $db->execute("DELETE FROM user_sessions WHERE user_id = ?", [self::$user['id']]);
            
            // Log erstellen
            self::log('logout', 'user', self::$user['id']);
        }
        
        self::$user = null;
        SecureSession::destroy();
    }
    
    /**
     * Erstellt neue Session für Benutzer
     */
    private static function createSession($user) {
        // Session-ID erneuern
        session_regenerate_id(true);
        
        // Session-Daten setzen
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['login_time'] = time();
        
        // Session in DB speichern
        SecureSession::saveToDatabase($user['id']);
        
        // User-Objekt cachen
        self::$user = $user;
        
        // Login protokollieren
        self::log('login', 'user', $user['id']);
    }
    
    /**
     * Lädt Benutzer aus Datenbank
     */
    private static function loadUser($userId) {
        $db = getDB();
        return $db->fetch("SELECT * FROM users WHERE id = ? AND is_active = 1", [$userId]);
    }
    
    /**
     * Aktualisiert letzten Login-Zeitpunkt
     */
    private static function updateLastLogin($userId) {
        $db = getDB();
        $db->execute("UPDATE users SET last_login = NOW() WHERE id = ?", [$userId]);
    }
    
    /**
     * Prüft ob Benutzer eingeloggt ist
     */
    public static function check() {
        return self::$user !== null;
    }
    
    /**
     * Gibt aktuellen Benutzer zurück
     */
    public static function user() {
        return self::$user;
    }
    
    /**
     * Prüft Benutzerrolle
     */
    public static function hasRole($role) {
        return self::$user && self::$user['role'] === $role;
    }
    
    /**
     * Prüft ob Benutzer Admin ist
     */
    public static function isAdmin() {
        return self::hasRole('admin');
    }
    
    /**
     * Prüft ob Benutzer Jäger ist
     */
    public static function isJaeger() {
        return self::hasRole('jaeger');
    }
    
    /**
     * Erzwingt Authentifizierung
     */
    public static function requireAuth() {
        if (!self::check()) {
            self::redirectToLogin();
        }
    }
    
    /**
     * Erzwingt Admin-Rolle
     */
    public static function requireAdmin() {
        self::requireAuth();
        
        if (!self::isAdmin()) {
            throw new AuthException('Zugriff verweigert. Admin-Rechte erforderlich.');
        }
    }
    
    /**
     * Leitet zur Login-Seite weiter
     */
    private static function redirectToLogin() {
        $currentUrl = $_SERVER['REQUEST_URI'];
        header("Location: login.php?redirect=" . urlencode($currentUrl));
        exit;
    }
    
    /**
     * Rate Limiting: Prüft ob Account gesperrt ist
     */
    private static function isLockedOut($username) {
        $attempts = self::getFailedAttempts($username);
        
        if ($attempts['count'] >= self::$maxLoginAttempts) {
            $timeDiff = time() - strtotime($attempts['last_attempt']);
            return $timeDiff < self::$lockoutTime;
        }
        
        return false;
    }
    
    /**
     * Erfasst fehlgeschlagenen Login-Versuch
     */
    private static function recordFailedAttempt($username) {
        $db = getDB();
        
        // Versuche in System-Log schreiben
        $db->execute(
            "INSERT INTO system_logs (action, entity_type, old_data, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, NOW())",
            [
                'failed_login',
                'system',
                json_encode(['username' => $username]),
                $_SERVER['REMOTE_ADDR'],
                $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]
        );
    }
    
    /**
     * Lädt fehlgeschlagene Login-Versuche
     */
    private static function getFailedAttempts($username) {
        $db = getDB();
        
        $result = $db->fetch(
            "SELECT COUNT(*) as count, MAX(created_at) as last_attempt 
             FROM system_logs 
             WHERE action = 'failed_login' 
             AND JSON_EXTRACT(old_data, '$.username') = ? 
             AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)",
            [$username, self::$lockoutTime]
        );
        
        return $result ?: ['count' => 0, 'last_attempt' => null];
    }
    
    /**
     * Löscht fehlgeschlagene Versuche nach erfolgreichem Login
     */
    private static function clearFailedAttempts($username) {
        $db = getDB();
        
        $db->execute(
            "DELETE FROM system_logs 
             WHERE action = 'failed_login' 
             AND JSON_EXTRACT(old_data, '$.username') = ?",
            [$username]
        );
    }
    
    /**
     * Protokolliert Benutzeraktionen
     */
    public static function log($action, $entityType, $entityId = null, $oldData = null, $newData = null) {
        $db = getDB();
        
        $db->execute(
            "INSERT INTO system_logs (user_id, action, entity_type, entity_id, old_data, new_data, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [
                self::$user['id'] ?? null,
                $action,
                $entityType,
                $entityId,
                $oldData ? json_encode($oldData) : null,
                $newData ? json_encode($newData) : null,
                $_SERVER['REMOTE_ADDR'],
                $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]
        );
    }
    
    /**
     * Erstellt neuen Benutzer
     */
    public static function createUser($userData) {
        self::requireAdmin();
        
        $db = getDB();
        
        // Validierung
        if (empty($userData['username']) || empty($userData['email']) || empty($userData['password'])) {
            throw new ValidationException('Benutzername, E-Mail und Passwort sind erforderlich');
        }
        
        // Prüfe Eindeutigkeit
        $existing = $db->fetch(
            "SELECT id FROM users WHERE username = ? OR email = ?",
            [$userData['username'], $userData['email']]
        );
        
        if ($existing) {
            throw new ValidationException('Benutzername oder E-Mail bereits vergeben');
        }
        
        // Passwort hashen
        $passwordHash = password_hash($userData['password'], PASSWORD_ARGON2ID);
        
        // Benutzer erstellen
        $userId = $db->insert(
            "INSERT INTO users (username, email, password_hash, role, first_name, last_name) VALUES (?, ?, ?, ?, ?, ?)",
            [
                $userData['username'],
                $userData['email'],
                $passwordHash,
                $userData['role'] ?? 'jaeger',
                $userData['first_name'],
                $userData['last_name']
            ]
        );
        
        // Log erstellen
        self::log('create_user', 'user', $userId, null, $userData);
        
        return $userId;
    }
}

/**
 * Custom Exception-Klassen
 */
class AuthException extends Exception {}
class SecurityException extends Exception {}
class ValidationException extends Exception {}

/**
 * Middleware für Zugriffskontrolle
 */
class AccessControl {
    /**
     * Prüft ob Benutzer Zugriff auf Ressource hat
     */
    public static function canAccess($entityType, $entityId = null, $action = 'read') {
        if (!Auth::check()) {
            return false;
        }
        
        // Admin hat Vollzugriff
        if (Auth::isAdmin()) {
            return true;
        }
        
        // Jäger hat nur Zugriff auf eigene Daten
        if (Auth::isJaeger()) {
            return self::isOwnedByUser($entityType, $entityId);
        }
        
        return false;
    }
    
    /**
     * Prüft ob Ressource dem aktuellen Benutzer gehört
     */
    private static function isOwnedByUser($entityType, $entityId) {
        if (!$entityId) return true; // Bei neuen Datensätzen
        
        $db = getDB();
        $userId = Auth::user()['id'];
        
        switch ($entityType) {
            case 'revier':
                $owner = $db->fetch("SELECT created_by FROM reviere WHERE id = ?", [$entityId]);
                break;
            case 'tier':
                $owner = $db->fetch("SELECT created_by FROM tiere WHERE id = ?", [$entityId]);
                break;
            case 'sichtung':
                $owner = $db->fetch("SELECT created_by FROM sichtungen WHERE id = ?", [$entityId]);
                break;
            case 'abschuss':
                $owner = $db->fetch("SELECT created_by FROM abschuesse WHERE id = ?", [$entityId]);
                break;
            default:
                return false;
        }
        
        return $owner && $owner['created_by'] == $userId;
    }
    
    /**
     * Erzwingt Zugriffskontrolle
     */
    public static function requireAccess($entityType, $entityId = null, $action = 'read') {
        if (!self::canAccess($entityType, $entityId, $action)) {
            throw new AuthException('Zugriff auf diese Ressource ist nicht erlaubt');
        }
    }
}

// Automatische Initialisierung
Auth::init();
?>