<?php
/**
 * Erweiterte Funktionen für Wildtiermanagement v2.0
 * Datenbankbasierte Operationen mit Benutzerrechten
 */

// Verhindere direkten Zugriff auf die Datei
if (!defined('SECURE_ACCESS')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Direkter Zugriff verboten');
}

require_once 'config.php';

/**
 * Sicherheitsfunktionen (erweitert)
 */

/**
 * Ausgabe sicher filtern - erweiterte Version
 */
function h($data, $flags = ENT_QUOTES, $encoding = 'UTF-8') {
    if (is_array($data)) {
        return array_map(function($item) use ($flags, $encoding) {
            return h($item, $flags, $encoding);
        }, $data);
    }
    
    return htmlspecialchars($data ?? '', $flags, $encoding);
}

/**
 * JSON sicher ausgeben
 */
function jsonEncode($data, $options = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) {
    $json = json_encode($data, $options);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('JSON encoding failed: ' . json_last_error_msg());
    }
    return $json;
}

/**
 * Erweiterte CSRF-Token Funktionen
 */
function generateCSRFToken() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (empty($_SESSION['csrf_token']) || 
        (isset($_SESSION['csrf_token_time']) && (time() - $_SESSION['csrf_token_time']) > 3600)) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    
    // Token-Zeitprüfung (1 Stunde)
    if (isset($_SESSION['csrf_token_time']) && (time() - $_SESSION['csrf_token_time']) > 3600) {
        unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
        return false;
    }
    
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Datenbankbasierte CRUD-Operationen
 */

/**
 * Revier-Management
 */
class RevierManager {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Lade alle Reviere (mit Benutzerberechtigung)
     */
    public function getReviere($userId = null) {
        $query = table('reviere')
            ->leftJoin('users', 'reviere.created_by = users.id')
            ->select('reviere.*, CONCAT(users.first_name, " ", users.last_name) as created_by_name');
            
        // Jäger sehen nur eigene Reviere
        if (!Auth::isAdmin() && Auth::isJaeger()) {
            $query->where('reviere.created_by', '=', Auth::user()['id']);
        }
        
        return $query->orderBy('reviere.name')->get();
    }
    
    /**
     * Einzelnes Revier laden
     */
    public function getRevier($id) {
        AccessControl::requireAccess('revier', $id);
        
        return table('reviere')
            ->where('id', '=', $id)
            ->first();
    }
    
    /**
     * Neues Revier erstellen
     */
    public function createRevier($data) {
        Auth::requireAuth();
        
        // Validierung
        $this->validateRevierData($data);
        
        // Neue ID generieren
        $newId = $this->generateId('R-', 'reviere');
        
        try {
            $this->db->beginTransaction();
            
            $result = $this->db->insert(
                "INSERT INTO reviere (id, name, gemeinde, wildraum, karten_url, beschreibung, flaeche_ha, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $newId,
                    $data['name'],
                    $data['gemeinde'],
                    $data['wildraum'],
                    $data['karten_url'] ?? '',
                    $data['beschreibung'] ?? '',
                    $data['flaeche_ha'] ?? null,
                    Auth::user()['id']
                ]
            );
            
            $this->db->commit();
            
            // Log erstellen
            Auth::log('create', 'revier', $newId, null, $data);
            
            return $newId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Revier aktualisieren
     */
    public function updateRevier($id, $data) {
        AccessControl::requireAccess('revier', $id, 'update');
        
        // Alte Daten für Logging laden
        $oldData = $this->getRevier($id);
        if (!$oldData) {
            throw new Exception('Revier nicht gefunden');
        }
        
        // Validierung
        $this->validateRevierData($data);
        
        try {
            $this->db->beginTransaction();
            
            $this->db->execute(
                "UPDATE reviere SET name=?, gemeinde=?, wildraum=?, karten_url=?, beschreibung=?, flaeche_ha=?, updated_at=NOW() WHERE id=?",
                [
                    $data['name'],
                    $data['gemeinde'],
                    $data['wildraum'],
                    $data['karten_url'] ?? '',
                    $data['beschreibung'] ?? '',
                    $data['flaeche_ha'] ?? null,
                    $id
                ]
            );
            
            $this->db->commit();
            
            // Log erstellen
            Auth::log('update', 'revier', $id, $oldData, $data);
            
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Revier löschen
     */
    public function deleteRevier($id) {
        AccessControl::requireAccess('revier', $id, 'delete');
        
        // Prüfen ob Revier verwendet wird
        $usage = $this->db->fetch("SELECT COUNT(*) as count FROM tiere WHERE revier_id = ?", [$id]);
        if ($usage['count'] > 0) {
            throw new Exception('Revier kann nicht gelöscht werden - es enthält noch Tiere');
        }
        
        $oldData = $this->getRevier($id);
        
        try {
            $this->db->beginTransaction();
            
            $this->db->execute("DELETE FROM reviere WHERE id = ?", [$id]);
            
            $this->db->commit();
            
            // Log erstellen
            Auth::log('delete', 'revier', $id, $oldData);
            
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Revier-Daten validieren
     */
    private function validateRevierData($data) {
        if (empty($data['name'])) {
            throw new ValidationException('Revier-Name ist erforderlich');
        }
        
        if (empty($data['gemeinde'])) {
            throw new ValidationException('Gemeinde ist erforderlich');
        }
        
        if (!isset($data['wildraum']) || $data['wildraum'] < 1 || $data['wildraum'] > 17) {
            throw new ValidationException('Wildraum muss zwischen 1 und 17 liegen');
        }
        
        if (!empty($data['karten_url']) && !filter_var($data['karten_url'], FILTER_VALIDATE_URL)) {
            throw new ValidationException('Karten-URL ist ungültig');
        }
        
        if (!empty($data['flaeche_ha']) && (!is_numeric($data['flaeche_ha']) || $data['flaeche_ha'] <= 0)) {
            throw new ValidationException('Fläche muss eine positive Zahl sein');
        }
    }
    
    /**
     * Generiere neue ID für Entitätstyp
     */
    private function generateId($prefix, $table) {
        $lastId = $this->db->fetch(
            "SELECT id FROM $table WHERE id LIKE ? ORDER BY id DESC LIMIT 1",
            [$prefix . '%']
        );
        
        if ($lastId) {
            $number = intval(substr($lastId['id'], 2)) + 1;
        } else {
            $number = 1;
        }
        
        return $prefix . str_pad($number, 3, '0', STR_PAD_LEFT);
    }
}

/**
 * Tier-Management
 */
class TierManager {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Lade alle Tiere (mit Statistiken)
     */
    public function getTiere($revierId = null) {
        $query = "
            SELECT 
                t.*,
                r.name as revier_name,
                COUNT(s.id) as anzahl_sichtungen,
                MAX(CONCAT(s.datum, ' ', s.zeit)) as letzte_sichtung,
                a.id as abschuss_id,
                a.datum as abschuss_datum,
                a.waffe as abschuss_waffe,
                CONCAT(u.first_name, ' ', u.last_name) as created_by_name
            FROM tiere t
            LEFT JOIN reviere r ON t.revier_id = r.id
            LEFT JOIN sichtungen s ON t.id = s.tier_id
            LEFT JOIN abschuesse a ON t.id = a.tier_id
            LEFT JOIN users u ON t.created_by = u.id
        ";
        
        $params = [];
        
        // Jäger-Berechtigung: Nur eigene Tiere
        if (!Auth::isAdmin() && Auth::isJaeger()) {
            $query .= " WHERE t.created_by = ?";
            $params[] = Auth::user()['id'];
            
            if ($revierId) {
                $query .= " AND t.revier_id = ?";
                $params[] = $revierId;
            }
        } else if ($revierId) {
            $query .= " WHERE t.revier_id = ?";
            $params[] = $revierId;
        }
        
        $query .= " GROUP BY t.id ORDER BY t.created_at DESC";
        
        return $this->db->fetchAll($query, $params);
    }
    
    /**
     * Einzelnes Tier laden
     */
    public function getTier($id) {
        AccessControl::requireAccess('tier', $id);
        
        return $this->db->fetch("
            SELECT t.*, r.name as revier_name 
            FROM tiere t 
            LEFT JOIN reviere r ON t.revier_id = r.id 
            WHERE t.id = ?", [$id]);
    }
    
    /**
     * Neues Tier erstellen
     */
    public function createTier($data) {
        Auth::requireAuth();
        
        // Validierung
        $this->validateTierData($data);
        
        // Prüfen ob Benutzer Zugriff auf Revier hat
        AccessControl::requireAccess('revier', $data['revier_id']);
        
        // Neue ID generieren
        $newId = $this->generateId('T-', 'tiere');
        
        try {
            $this->db->beginTransaction();
            
            $result = $this->db->insert(
                "INSERT INTO tiere (id, revier_id, art, geschlecht, alter, besonderheiten, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)",
                [
                    $newId,
                    $data['revier_id'],
                    $data['art'],
                    $data['geschlecht'],
                    $data['alter'],
                    $data['besonderheiten'] ?? '',
                    Auth::user()['id']
                ]
            );
            
            $this->db->commit();
            
            // Log erstellen
            Auth::log('create', 'tier', $newId, null, $data);
            
            return $newId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Tier aktualisieren
     */
    public function updateTier($id, $data) {
        AccessControl::requireAccess('tier', $id, 'update');
        
        $oldData = $this->getTier($id);
        if (!$oldData) {
            throw new Exception('Tier nicht gefunden');
        }
        
        $this->validateTierData($data);
        
        try {
            $this->db->beginTransaction();
            
            $this->db->execute(
                "UPDATE tiere SET revier_id=?, art=?, geschlecht=?, alter=?, besonderheiten=?, updated_at=NOW() WHERE id=?",
                [
                    $data['revier_id'],
                    $data['art'],
                    $data['geschlecht'],
                    $data['alter'],
                    $data['besonderheiten'] ?? '',
                    $id
                ]
            );
            
            $this->db->commit();
            
            Auth::log('update', 'tier', $id, $oldData, $data);
            
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Tier löschen
     */
    public function deleteTier($id) {
        AccessControl::requireAccess('tier', $id, 'delete');
        
        // Prüfen ob Tier Sichtungen/Abschüsse hat
        $sichtungen = $this->db->fetch("SELECT COUNT(*) as count FROM sichtungen WHERE tier_id = ?", [$id]);
        $abschuesse = $this->db->fetch("SELECT COUNT(*) as count FROM abschuesse WHERE tier_id = ?", [$id]);
        
        if ($sichtungen['count'] > 0 || $abschuesse['count'] > 0) {
            throw new Exception('Tier kann nicht gelöscht werden - es hat Sichtungen oder wurde abgeschossen');
        }
        
        $oldData = $this->getTier($id);
        
        try {
            $this->db->beginTransaction();
            
            $this->db->execute("DELETE FROM tiere WHERE id = ?", [$id]);
            
            $this->db->commit();
            
            Auth::log('delete', 'tier', $id, $oldData);
            
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Tier-Daten validieren
     */
    private function validateTierData($data) {
        $validArten = ['Rehwild','Schwarzwild','Gämse','Rotwild','Rotfuchs','Dachs','Stockente','Tafelente','Reiherente','Blässhuhn','Kormoran','Entenbastard'];
        $validGeschlecht = ['männlich','weiblich','unbekannt'];
        $validAlter = ['Jungtier','1-2 jährig','> 2 Jahre','unbekannt'];
        
        if (empty($data['revier_id'])) {
            throw new ValidationException('Revier ist erforderlich');
        }
        
        if (empty($data['art']) || !in_array($data['art'], $validArten)) {
            throw new ValidationException('Ungültige Tierart');
        }
        
        if (empty($data['geschlecht']) || !in_array($data['geschlecht'], $validGeschlecht)) {
            throw new ValidationException('Ungültiges Geschlecht');
        }
        
        if (empty($data['alter']) || !in_array($data['alter'], $validAlter)) {
            throw new ValidationException('Ungültiges Alter');
        }
    }
    
    /**
     * Generiere ID
     */
    private function generateId($prefix, $table) {
        $lastId = $this->db->fetch(
            "SELECT id FROM $table WHERE id LIKE ? ORDER BY id DESC LIMIT 1",
            [$prefix . '%']
        );
        
        if ($lastId) {
            $number = intval(substr($lastId['id'], 2)) + 1;
        } else {
            $number = 1;
        }
        
        return $prefix . str_pad($number, 3, '0', STR_PAD_LEFT);
    }
    
    /**
     * Erhalte verfügbare Tierarten
     */
    public function getTierarten() {
        return ['Rehwild','Schwarzwild','Gämse','Rotwild','Rotfuchs','Dachs','Stockente','Tafelente','Reiherente','Blässhuhn','Kormoran','Entenbastard'];
    }
}

/**
 * Hilfsfunktionen
 */

/**
 * Prüfe ob die aktuelle Anfrage ein POST-Request ist
 */
function isPostRequest() {
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/**
 * Sichere Weiterleitung
 */
function redirect($url, $statusCode = 302) {
    // Verhindere Header-Injection
    $url = filter_var($url, FILTER_SANITIZE_URL);
    
    if (!headers_sent()) {
        header("Location: $url", true, $statusCode);
    } else {
        echo "<script>window.location.href='$url';</script>";
    }
    exit;
}

/**
 * Flash-Nachrichten für Session
 */
class FlashMessage {
    public static function set($type, $message) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION[$type . '_message'] = $message;
    }
    
    public static function get($type) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $key = $type . '_message';
        if (isset($_SESSION[$key])) {
            $message = $_SESSION[$key];
            unset($_SESSION[$key]);
            return $message;
        }
        return null;
    }
    
    public static function success($message) {
        self::set('success', $message);
    }
    
    public static function error($message) {
        self::set('error', $message);
    }
    
    public static function warning($message) {
        self::set('warning', $message);
    }
    
    public static function info($message) {
        self::set('info', $message);
    }
}

/**
 * Datei-Upload-Handler
 */
class FileUpload {
    private static $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'video/mp4' => 'mp4',
        'video/quicktime' => 'mov'
    ];
    
    private static $maxFileSize = 10 * 1024 * 1024; // 10MB
    private static $uploadDir = 'uploads/';
    
    /**
     * Datei hochladen
     */
    public static function upload($file, $category = 'general') {
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            throw new Exception('Keine gültige Upload-Datei');
        }
        
        // Dateigröße prüfen
        if ($file['size'] > self::$maxFileSize) {
            throw new Exception('Datei ist zu groß (max. ' . (self::$maxFileSize / 1024 / 1024) . 'MB)');
        }
        
        // MIME-Type prüfen
        $mimeType = mime_content_type($file['tmp_name']);
        if (!array_key_exists($mimeType, self::$allowedTypes)) {
            throw new Exception('Dateityp nicht erlaubt: ' . $mimeType);
        }
        
        // Upload-Verzeichnis erstellen
        $categoryDir = self::$uploadDir . $category . '/' . date('Y/m/');
        if (!is_dir($categoryDir)) {
            mkdir($categoryDir, 0755, true);
        }
        
        // Eindeutigen Dateinamen generieren
        $extension = self::$allowedTypes[$mimeType];
        $filename = uniqid() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
        $filepath = $categoryDir . $filename;
        
        // Datei verschieben
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            throw new Exception('Datei konnte nicht gespeichert werden');
        }
        
        // In Datenbank speichern
        $db = getDB();
        $mediaId = $db->insert(
            "INSERT INTO medien (filename, original_filename, file_path, file_size, mime_type, created_by) VALUES (?, ?, ?, ?, ?, ?)",
            [
                $filename,
                $file['name'],
                $filepath,
                $file['size'],
                $mimeType,
                Auth::user()['id']
            ]
        );
        
        return [
            'id' => $mediaId,
            'filename' => $filename,
            'path' => $filepath,
            'url' => '/' . $filepath,
            'size' => $file['size'],
            'mime_type' => $mimeType
        ];
    }
    
    /**
     * Datei löschen
     */
    public static function delete($mediaId) {
        $db = getDB();
        
        $media = $db->fetch("SELECT * FROM medien WHERE id = ?", [$mediaId]);
        if (!$media) {
            throw new Exception('Datei nicht gefunden');
        }
        
        // Berechtigung prüfen
        if (!Auth::isAdmin() && $media['created_by'] != Auth::user()['id']) {
            throw new Exception('Keine Berechtigung zum Löschen dieser Datei');
        }
        
        // Physische Datei löschen
        if (file_exists($media['file_path'])) {
            unlink($media['file_path']);
        }
        
        // Datenbankeintrag löschen
        $db->execute("DELETE FROM medien WHERE id = ?", [$mediaId]);
        
        return true;
    }
}

/**
 * Exception-Klassen
 */
class ValidationException extends Exception {}

/**
 * Globale Manager-Instanzen
 */
function getRevierManager() {
    static $instance = null;
    if ($instance === null) {
        $instance = new RevierManager();
    }
    return $instance;
}

function getTierManager() {
    static $instance = null;
    if ($instance === null) {
        $instance = new TierManager();
    }
    return $instance;
}