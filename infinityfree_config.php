<?php
/**
 * InfinityFree-optimierte Konfiguration
 * Diese Datei ist speziell für InfinityFree Hosting angepasst
 */

// Verhindere direkten Zugriff
if (!defined('SECURE_ACCESS')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Direkter Zugriff verboten');
}

/**
 * InfinityFree-spezifische Einstellungen
 */

// Error-Reporting für Produktion ausschalten
if (isset($_SERVER['HTTP_HOST']) && strpos($_SERVER['HTTP_HOST'], 'epizy.com') !== false) {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
} else {
    // Entwicklungsumgebung
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
}

// Timezone setzen
date_default_timezone_set('Europe/Berlin');

/**
 * InfinityFree-optimierte Datenbankeinstellungen
 */
class InfinityFreeConfig {
    
    // ⚠️ WICHTIG: Diese Werte durch IHRE InfinityFree-Daten ersetzen!
    const PROD_HOST = 'sqlXXX.epizy.com';           // Ihr MySQL Hostname
    const PROD_DB = 'epiz_XXXXXXX_wildtier';        // Ihr Datenbankname
    const PROD_USER = 'epiz_XXXXXXX_wildtier';      // Ihr MySQL Benutzername
    const PROD_PASS = 'IHR_MYSQL_PASSWORT';         // Ihr MySQL Passwort
    
    // Lokale Entwicklungseinstellungen
    const DEV_HOST = 'localhost';
    const DEV_DB = 'wildtiermanagement';
    const DEV_USER = 'root';
    const DEV_PASS = '';
    
    // InfinityFree-optimierte PDO-Optionen
    const PDO_OPTIONS = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        // InfinityFree-spezifische Optimierungen
        PDO::ATTR_PERSISTENT => false,  // Keine persistenten Verbindungen
        PDO::ATTR_TIMEOUT => 30,        // Connection Timeout
        PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true
    ];
    
    /**
     * Erkennt automatisch die Umgebung
     */
    public static function isProduction() {
        $productionIndicators = [
            'epizy.com',
            'infinityfree',
            '.net'
        ];
        
        $host = $_SERVER['HTTP_HOST'] ?? '';
        
        foreach ($productionIndicators as $indicator) {
            if (strpos($host, $indicator) !== false) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Gibt optimierte Verbindungsparameter zurück
     */
    public static function getConnectionParams() {
        if (self::isProduction()) {
            return [
                'host' => self::PROD_HOST,
                'dbname' => self::PROD_DB,
                'username' => self::PROD_USER,
                'password' => self::PROD_PASS,
                'options' => self::PDO_OPTIONS
            ];
        }
        
        return [
            'host' => self::DEV_HOST,
            'dbname' => self::DEV_DB,
            'username' => self::DEV_USER,
            'password' => self::DEV_PASS,
            'options' => self::PDO_OPTIONS
        ];
    }
    
    /**
     * InfinityFree-spezifische Pfade
     */
    public static function getUploadPath() {
        return self::isProduction() ? '/htdocs/uploads/' : __DIR__ . '/uploads/';
    }
    
    public static function getBackupPath() {
        return self::isProduction() ? '/htdocs/backups/' : __DIR__ . '/backups/';
    }
    
    public static function getLogPath() {
        return self::isProduction() ? '/htdocs/logs/' : __DIR__ . '/logs/';
    }
}

/**
 * InfinityFree-optimierte Datenbankklasse
 */
class InfinityFreeDatabase {
    private static $instance = null;
    private static $pdo = null;
    private static $connectionAttempts = 0;
    private static $maxRetries = 3;
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->connect();
    }
    
    /**
     * Verbindung mit Retry-Logik für InfinityFree
     */
    private function connect() {
        $params = InfinityFreeConfig::getConnectionParams();
        
        while (self::$connectionAttempts < self::$maxRetries) {
            try {
                $dsn = "mysql:host={$params['host']};dbname={$params['dbname']};charset=utf8mb4";
                
                self::$pdo = new PDO($dsn, $params['username'], $params['password'], $params['options']);
                
                // InfinityFree-spezifische MySQL-Einstellungen
                self::$pdo->exec("SET SESSION sql_mode = 'TRADITIONAL'");
                self::$pdo->exec("SET SESSION time_zone = '+00:00'");
                
                // Verbindung erfolgreich
                break;
                
            } catch (PDOException $e) {
                self::$connectionAttempts++;
                
                if (self::$connectionAttempts >= self::$maxRetries) {
                    // Log error (falls möglich)
                    self::logError("Database connection failed after " . self::$maxRetries . " attempts: " . $e->getMessage());
                    
                    if (InfinityFreeConfig::isProduction()) {
                        throw new Exception("Datenbankverbindung nicht verfügbar. Bitte versuchen Sie es später erneut.");
                    } else {
                        throw new Exception("Datenbankfehler: " . $e->getMessage());
                    }
                }
                
                // Kurz warten vor nächstem Versuch
                sleep(1);
            }
        }
    }
    
    public function getConnection() {
        // Prüfe Verbindung und stelle bei Bedarf wieder her
        try {
            self::$pdo->query("SELECT 1");
        } catch (PDOException $e) {
            self::$connectionAttempts = 0;
            $this->connect();
        }
        
        return self::$pdo;
    }
    
    /**
     * Optimierte Query-Ausführung
     */
    public function execute($sql, $params = []) {
        $maxAttempts = 2;
        $attempt = 0;
        
        while ($attempt < $maxAttempts) {
            try {
                $stmt = $this->getConnection()->prepare($sql);
                $stmt->execute($params);
                return $stmt;
                
            } catch (PDOException $e) {
                $attempt++;
                
                // Bei Verbindungsfehlern: Erneut versuchen
                if (strpos($e->getMessage(), 'gone away') !== false && $attempt < $maxAttempts) {
                    self::$connectionAttempts = 0;
                    $this->connect();
                    continue;
                }
                
                $this->logError("SQL Error: " . $e->getMessage() . " | Query: " . $sql);
                throw $e;
            }
        }
    }
    
    public function fetchAll($sql, $params = []) {
        $stmt = $this->execute($sql, $params);
        return $stmt->fetchAll();
    }
    
    public function fetch($sql, $params = []) {
        $stmt = $this->execute($sql, $params);
        return $stmt->fetch();
    }
    
    public function insert($sql, $params = []) {
        $this->execute($sql, $params);
        return $this->getConnection()->lastInsertId();
    }
    
    /**
     * Fehler-Logging (InfinityFree-kompatibel)
     */
    private static function logError($message) {
        $logFile = InfinityFreeConfig::getLogPath() . 'database_errors.log';
        $logDir = dirname($logFile);
        
        // Erstelle Log-Verzeichnis falls nötig
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[$timestamp] $message\n";
        
        // Fallback: Standard error_log wenn File-Write fehlschlägt
        if (@file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX) === false) {
            error_log($logEntry);
        }
    }
}

/**
 * Globale Helper-Funktionen
 */
function getDB() {
    return InfinityFreeDatabase::getInstance();
}

/**
 * InfinityFree-optimierte Session-Konfiguration
 */
function configureSession() {
    // Session-Konfiguration für InfinityFree
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
    ini_set('session.gc_maxlifetime', 3600); // 1 Stunde
    
    // InfinityFree-spezifische Session-Pfade
    if (InfinityFreeConfig::isProduction()) {
        $sessionPath = '/tmp';  // InfinityFree Standard
        if (is_dir($sessionPath) && is_writable($sessionPath)) {
            session_save_path($sessionPath);
        }
    }
}

/**
 * InfinityFree-optimierte Upload-Konfiguration
 */
function configureUploads() {
    $uploadDir = InfinityFreeConfig::getUploadPath();
    
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }
    
    // .htaccess für Upload-Sicherheit
    $htaccessFile = $uploadDir . '.htaccess';
    if (!file_exists($htaccessFile)) {
        $htaccessContent = "# InfinityFree Upload Protection\n";
        $htaccessContent .= "Options -Indexes\n";
        $htaccessContent .= "Options -ExecCGI\n";
        $htaccessContent .= "<FilesMatch \"\\.(php|phtml|php3|php4|php5|pl|py|jsp|asp|sh|cgi)$\">\n";
        $htaccessContent .= "    Order deny,allow\n";
        $htaccessContent .= "    Deny from all\n";
        $htaccessContent .= "</FilesMatch>\n";
        
        @file_put_contents($htaccessFile, $htaccessContent);
    }
}

/**
 * InfinityFree-Limits und Optimierungen
 */
class InfinityFreeLimits {
    const MAX_EXECUTION_TIME = 60;      // Sekunden
    const MAX_MEMORY_USAGE = '256M';    // MB
    const MAX_FILE_UPLOAD = '10M';      // MB
    const MAX_POST_SIZE = '10M';        // MB
    
    public static function setOptimalLimits() {
        @set_time_limit(self::MAX_EXECUTION_TIME - 10); // 10s Puffer
        @ini_set('memory_limit', self::MAX_MEMORY_USAGE);
        @ini_set('upload_max_filesize', self::MAX_FILE_UPLOAD);
        @ini_set('post_max_size', self::MAX_POST_SIZE);
        @ini_set('max_input_vars', 3000);
    }
    
    public static function checkLimits() {
        return [
            'max_execution_time' => ini_get('max_execution_time'),
            'memory_limit' => ini_get('memory_limit'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'max_input_vars' => ini_get('max_input_vars')
        ];
    }
}

/**
 * Automatische Initialisierung
 */
configureSession();
configureUploads();
InfinityFreeLimits::setOptimalLimits();

/**
 * InfinityFree-spezifische Konstanten
 */
define('UPLOAD_PATH', InfinityFreeConfig::getUploadPath());
define('BACKUP_PATH', InfinityFreeConfig::getBackupPath());
define('LOG_PATH', InfinityFreeConfig::getLogPath());
define('IS_PRODUCTION', InfinityFreeConfig::isProduction());

/**
 * Debugging-Hilfsfunktion (nur in Development)
 */
function debugInfo($data, $label = 'DEBUG') {
    if (!IS_PRODUCTION) {
        echo "<div style='background:#f0f0f0;border:1px solid #ccc;padding:10px;margin:10px 0;font-family:monospace;'>";
        echo "<strong>$label:</strong><br>";
        echo "<pre>" . print_r($data, true) . "</pre>";
        echo "</div>";
    }
}

/**
 * InfinityFree Health Check
 */
function infinityFreeHealthCheck() {
    $checks = [
        'PHP Version' => version_compare(PHP_VERSION, '7.4.0') >= 0,
        'Database Connection' => true,
        'Upload Directory' => is_dir(UPLOAD_PATH) && is_writable(UPLOAD_PATH),
        'Backup Directory' => is_dir(BACKUP_PATH) && is_writable(BACKUP_PATH),
        'Log Directory' => is_dir(LOG_PATH) && is_writable(LOG_PATH),
        'Session Configured' => session_status() !== PHP_SESSION_DISABLED,
    ];
    
    try {
        $db = getDB();
        $db->getConnection();
    } catch (Exception $e) {
        $checks['Database Connection'] = false;
    }
    
    return $checks;
}

// Komprimierung für bessere Performance auf InfinityFree
if (!IS_PRODUCTION && extension_loaded('zlib')) {
    ob_start('ob_gzhandler');
}
?>