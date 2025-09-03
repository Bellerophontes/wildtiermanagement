<?php
/**
 * Datenbankverbindung und Konfiguration
 * Sichere PDO-Verbindung mit Fehlerbehandlung
 */

// Verhindere direkten Zugriff
if (!defined('SECURE_ACCESS')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Direkter Zugriff verboten');
}

/**
 * Datenbankeinstellungen
 */
class DatabaseConfig {
    // InfinityFree/Produktionsserver Einstellungen
    const PROD_HOST = 'sql311.infinityfree.com'; // Wird von InfinityFree bereitgestellt
    const PROD_DB = 'if0_39833229_XXX'; // Wird von InfinityFree bereitgestellt
    const PROD_USER = 'if0_39833229'; // Wird von InfinityFree bereitgestellt
    const PROD_PASS = 'Ha8xd6jU5RtsnAZ';
    
    // Lokale Entwicklungseinstellungen
    const DEV_HOST = 'localhost';
    const DEV_DB = 'wildtiermanagement';
    const DEV_USER = 'root';
    const DEV_PASS = '';
    
    // Verbindungsoptionen
    const OPTIONS = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
    ];
    
    /**
     * Ermittelt ob Produktions- oder Entwicklungsumgebung
     */
    public static function isProduction() {
        return !in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1', 'localhost:8080']);
    }
    
    /**
     * Gibt Datenbankverbindungsparameter zurück
     */
    public static function getConnectionParams() {
        if (self::isProduction()) {
            return [
                'host' => self::PROD_HOST,
                'dbname' => self::PROD_DB,
                'username' => self::PROD_USER,
                'password' => self::PROD_PASS
            ];
        } else {
            return [
                'host' => self::DEV_HOST,
                'dbname' => self::DEV_DB,
                'username' => self::DEV_USER,
                'password' => self::DEV_PASS
            ];
        }
    }
}

/**
 * Datenbankverbindungs-Manager
 */
class Database {
    private static $instance = null;
    private static $pdo = null;
    
    /**
     * Singleton Pattern - nur eine DB-Verbindung pro Request
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Erstellt PDO-Verbindung
     */
    private function __construct() {
        $this->connect();
    }
    
    /**
     * Stellt Datenbankverbindung her
     */
    private function connect() {
        try {
            $params = DatabaseConfig::getConnectionParams();
            $dsn = "mysql:host={$params['host']};dbname={$params['dbname']};charset=utf8mb4";
            
            self::$pdo = new PDO($dsn, $params['username'], $params['password'], DatabaseConfig::OPTIONS);
            
            // Timezone setzen
            self::$pdo->exec("SET time_zone = '+00:00'");
            
            // Performance-Optimierungen
            self::$pdo->exec("SET SESSION query_cache_type = ON");
            
        } catch (PDOException $e) {
            // Produktionsumgebung: Generische Fehlermeldung
            if (DatabaseConfig::isProduction()) {
                error_log("Database connection error: " . $e->getMessage());
                throw new Exception("Datenbankverbindung fehlgeschlagen. Bitte versuchen Sie es später erneut.");
            } else {
                // Entwicklungsumgebung: Detaillierte Fehlermeldung
                throw new Exception("Datenbankfehler: " . $e->getMessage());
            }
        }
    }
    
    /**
     * Gibt PDO-Instanz zurück
     */
    public function getConnection() {
        return self::$pdo;
    }
    
    /**
     * Führt prepared Statement aus
     */
    public function execute($sql, $params = []) {
        try {
            $stmt = self::$pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            $this->logError($sql, $params, $e);
            throw $e;
        }
    }
    
    /**
     * Führt SELECT-Query aus und gibt alle Ergebnisse zurück
     */
    public function fetchAll($sql, $params = []) {
        $stmt = $this->execute($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Führt SELECT-Query aus und gibt erstes Ergebnis zurück
     */
    public function fetch($sql, $params = []) {
        $stmt = $this->execute($sql, $params);
        return $stmt->fetch();
    }
    
    /**
     * Führt INSERT aus und gibt neue ID zurück
     */
    public function insert($sql, $params = []) {
        $this->execute($sql, $params);
        return self::$pdo->lastInsertId();
    }
    
    /**
     * Startet Transaktion
     */
    public function beginTransaction() {
        return self::$pdo->beginTransaction();
    }
    
    /**
     * Bestätigt Transaktion
     */
    public function commit() {
        return self::$pdo->commit();
    }
    
    /**
     * Macht Transaktion rückgängig
     */
    public function rollback() {
        return self::$pdo->rollback();
    }
    
    /**
     * Protokolliert Datenbankfehler
     */
    private function logError($sql, $params, $exception) {
        $logMessage = sprintf(
            "DB Error: %s | SQL: %s | Params: %s",
            $exception->getMessage(),
            $sql,
            json_encode($params)
        );
        
        error_log($logMessage);
    }
    
    /**
     * Verhindert Klonen des Singletons
     */
    private function __clone() {}
    
    /**
     * Verhindert Unserialisierung des Singletons
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

/**
 * Globale Hilfsfunktion für Datenbankzugriff
 */
function getDB() {
    return Database::getInstance();
}

/**
 * Query-Builder für häufige Operationen
 */
class QueryBuilder {
    private $db;
    private $table;
    private $select = '*';
    private $where = [];
    private $params = [];
    private $orderBy = [];
    private $limit = null;
    private $joins = [];
    
    public function __construct($table) {
        $this->db = getDB();
        $this->table = $table;
    }
    
    /**
     * SELECT-Felder festlegen
     */
    public function select($fields) {
        $this->select = is_array($fields) ? implode(', ', $fields) : $fields;
        return $this;
    }
    
    /**
     * WHERE-Bedingung hinzufügen
     */
    public function where($column, $operator, $value) {
        $placeholder = ':' . str_replace('.', '_', $column) . count($this->params);
        $this->where[] = "$column $operator $placeholder";
        $this->params[$placeholder] = $value;
        return $this;
    }
    
    /**
     * WHERE IN-Bedingung
     */
    public function whereIn($column, $values) {
        if (empty($values)) return $this;
        
        $placeholders = [];
        foreach ($values as $i => $value) {
            $placeholder = ':' . str_replace('.', '_', $column) . '_in_' . $i;
            $placeholders[] = $placeholder;
            $this->params[$placeholder] = $value;
        }
        
        $this->where[] = "$column IN (" . implode(', ', $placeholders) . ")";
        return $this;
    }
    
    /**
     * JOIN hinzufügen
     */
    public function join($table, $condition, $type = 'INNER') {
        $this->joins[] = "$type JOIN $table ON $condition";
        return $this;
    }
    
    /**
     * LEFT JOIN hinzufügen
     */
    public function leftJoin($table, $condition) {
        return $this->join($table, $condition, 'LEFT');
    }
    
    /**
     * ORDER BY hinzufügen
     */
    public function orderBy($column, $direction = 'ASC') {
        $this->orderBy[] = "$column $direction";
        return $this;
    }
    
    /**
     * LIMIT setzen
     */
    public function limit($count, $offset = 0) {
        $this->limit = $offset > 0 ? "LIMIT $offset, $count" : "LIMIT $count";
        return $this;
    }
    
    /**
     * Query erstellen und ausführen
     */
    public function get() {
        $sql = "SELECT {$this->select} FROM {$this->table}";
        
        if (!empty($this->joins)) {
            $sql .= ' ' . implode(' ', $this->joins);
        }
        
        if (!empty($this->where)) {
            $sql .= ' WHERE ' . implode(' AND ', $this->where);
        }
        
        if (!empty($this->orderBy)) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orderBy);
        }
        
        if ($this->limit) {
            $sql .= ' ' . $this->limit;
        }
        
        return $this->db->fetchAll($sql, $this->params);
    }
    
    /**
     * Erstes Ergebnis holen
     */
    public function first() {
        $this->limit(1);
        $results = $this->get();
        return !empty($results) ? $results[0] : null;
    }
    
    /**
     * Anzahl Datensätze zählen
     */
    public function count() {
        $originalSelect = $this->select;
        $this->select = 'COUNT(*) as count';
        
        $result = $this->first();
        $this->select = $originalSelect;
        
        return $result ? (int)$result['count'] : 0;
    }
}

/**
 * Hilfsfunktion für QueryBuilder
 */
function table($tableName) {
    return new QueryBuilder($tableName);
}

/**
 * Datenbankinitialisierung prüfen
 */
function checkDatabaseSetup() {
    try {
        $db = getDB();
        
        // Prüfe ob wichtige Tabellen existieren
        $tables = ['users', 'reviere', 'tiere', 'sichtungen', 'abschuesse'];
        $existingTables = [];
        
        foreach ($tables as $table) {
            $result = $db->fetch("SHOW TABLES LIKE ?", [$table]);
            if ($result) {
                $existingTables[] = $table;
            }
        }
        
        if (count($existingTables) !== count($tables)) {
            $missingTables = array_diff($tables, $existingTables);
            throw new Exception("Fehlende Datenbanktabellen: " . implode(', ', $missingTables));
        }
        
        return true;
        
    } catch (Exception $e) {
        error_log("Database setup check failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Performance-Monitoring für Queries
 */
class QueryMonitor {
    private static $queries = [];
    private static $enabled = false;
    
    public static function enable() {
        self::$enabled = true;
    }
    
    public static function startQuery($sql) {
        if (!self::$enabled) return null;
        
        $queryId = uniqid();
        self::$queries[$queryId] = [
            'sql' => $sql,
            'start_time' => microtime(true),
            'start_memory' => memory_get_usage(true)
        ];
        
        return $queryId;
    }
    
    public static function endQuery($queryId) {
        if (!self::$enabled || !isset(self::$queries[$queryId])) return;
        
        self::$queries[$queryId]['end_time'] = microtime(true);
        self::$queries[$queryId]['end_memory'] = memory_get_usage(true);
        self::$queries[$queryId]['duration'] = self::$queries[$queryId]['end_time'] - self::$queries[$queryId]['start_time'];
        self::$queries[$queryId]['memory_diff'] = self::$queries[$queryId]['end_memory'] - self::$queries[$queryId]['start_memory'];
    }
    
    public static function getStats() {
        if (!self::$enabled) return [];
        
        $totalTime = 0;
        $totalMemory = 0;
        $queryCount = count(self::$queries);
        
        foreach (self::$queries as $query) {
            if (isset($query['duration'])) {
                $totalTime += $query['duration'];
                $totalMemory += $query['memory_diff'];
            }
        }
        
        return [
            'query_count' => $queryCount,
            'total_time' => $totalTime,
            'total_memory' => $totalMemory,
            'queries' => self::$queries
        ];
    }
}

// Aktiviere Query-Monitoring in Entwicklungsumgebung
if (!DatabaseConfig::isProduction()) {
    QueryMonitor::enable();
}
?>