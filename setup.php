<?php
/**
 * InfinityFree Setup Script - Mit Ihren echten Daten
 * Für InfinityFree Account if0_39833229 auf 42web.io Subdomain
 */

echo "<h1>🚀 Wildtiermanagement v2.0 - InfinityFree Setup</h1>";

echo "<div style='background:#e3f2fd;padding:15px;border-radius:5px;margin:10px 0;'>";
echo "<h2>🌐 Ihre InfinityFree-Konfiguration</h2>";
echo "<p><strong>Account:</strong> if0_39833229</p>";
echo "<p><strong>Domain:</strong> " . $_SERVER['HTTP_HOST'] . "</p>";
echo "<p><strong>Provider:</strong> InfinityFree (via 42web.io)</p>";
echo "</div>";

// PHP-Version prüfen
if (version_compare(PHP_VERSION, '7.4.0') < 0) {
    die("❌ PHP 7.4 oder höher erforderlich. Aktuelle Version: " . PHP_VERSION);
}
echo "✅ PHP Version: " . PHP_VERSION . "<br>";

// Extensions prüfen
$requiredExtensions = ['pdo', 'pdo_mysql', 'json', 'mbstring'];
$missingExtensions = [];

foreach ($requiredExtensions as $ext) {
    if (!extension_loaded($ext)) {
        $missingExtensions[] = $ext;
    }
}

if (!empty($missingExtensions)) {
    die("❌ Fehlende PHP-Extensions: " . implode(', ', $missingExtensions));
}
echo "✅ Alle erforderlichen PHP-Extensions vorhanden<br>";

// ==========================================
// IHRE INFINITYFREE DATEN - HIER ANPASSEN!
// ==========================================

$INFINITYFREE_CONFIG = [
    'host' => 'sql311.infinityfree.com',              // ← Aus Ihrem Control Panel
    'dbname' => 'if0_39833229_wildtiere',              // ← NACH Datenbank-Erstellung!
    'username' => 'if0_39833229',                     // ← Aus Ihrem Control Panel
    'password' => 'Ha8xd6jU5RtsnAZ'           // ← Klicken Sie aufs Auge-Symbol im Control Panel!
];

echo "<h2>🗄️ InfinityFree Datenbankverbindung</h2>";

// Validiere Konfiguration
if ($INFINITYFREE_CONFIG['password'] === 'IHR_MYSQL_PASSWORT_HIER') {
    echo "<div style='background:#ffebee;color:#c62828;padding:15px;border-radius:5px;margin:20px 0;'>";
    echo "<h3>⚠️ MYSQL PASSWORT ERFORDERLICH!</h3>";
    echo "<p><strong>So bekommen Sie Ihr MySQL-Passwort:</strong></p>";
    echo "<ol>";
    echo "<li>Gehen Sie zurück zu: <strong>InfinityFree Control Panel → MySQL Databases</strong></li>";
    echo "<li>Bei <strong>MYSQL PASSWORD</strong> sehen Sie: <code>••••••••••••••</code></li>";
    echo "<li><strong>Klicken Sie auf das Auge-Symbol 👁️</strong> neben dem Passwort</li>";
    echo "<li><strong>Kopieren Sie das angezeigte Passwort</strong> (oft sehr lang!)</li>";
    echo "<li><strong>Setzen Sie es oben im Script ein</strong></li>";
    echo "</ol>";
    echo "<div style='background:#e3f2fd;padding:10px;border-radius:3px;margin:15px 0;'>";
    echo "<p><strong>💡 Tipp:</strong> Das Passwort ist oft 15-30 Zeichen lang und enthält Buchstaben, Zahlen und Sonderzeichen!</p>";
    echo "</div>";
    echo "</div>";
    exit;
}

// Prüfe ob Datenbank erstellt wurde
if (strpos($INFINITYFREE_CONFIG['dbname'], '_wildtier') === false && 
    $INFINITYFREE_CONFIG['dbname'] === 'if0_39833229_wildtier') {
    
    echo "<div style='background:#fff3cd;color:#856404;padding:15px;border-radius:5px;margin:20px 0;'>";
    echo "<h3>📊 DATENBANK ERSTELLEN ERFORDERLICH!</h3>";
    echo "<p>Laut Ihrem Screenshot haben Sie noch <strong>\"No databases found on this account\"</strong></p>";
    echo "<p><strong>Bitte erstellen Sie zuerst eine Datenbank:</strong></p>";
    echo "<ol>";
    echo "<li>Gehen Sie zurück zum <strong>InfinityFree Control Panel</strong></li>";
    echo "<li>Klicken Sie auf <strong>\"+ Create Database\"</strong> (violetter Button)</li>";
    echo "<li>Database Name eingeben: <code>wildtier</code></li>";
    echo "<li>Warten bis Datenbank erstellt ist</li>";
    echo "<li>Neue Database wird heißen: <code>if0_39833229_wildtier</code></li>";
    echo "<li>Dann dieses Script erneut ausführen</li>";
    echo "</ol>";
    echo "</div>";
    exit;
}

$config = $INFINITYFREE_CONFIG;

// Zeige Konfiguration
echo "<div style='background:#f0f0f0;padding:10px;border-radius:3px;font-family:monospace;margin:10px 0;'>";
echo "<strong>InfinityFree Verbindung:</strong><br>";
echo "Host: " . $config['host'] . "<br>";
echo "DB: " . $config['dbname'] . "<br>";
echo "User: " . $config['username'] . "<br>";
echo "Pass: " . str_repeat('*', strlen($config['password'])) . " (" . strlen($config['password']) . " Zeichen)<br>";
echo "</div>";

// Verbindungstest
try {
    echo "🔄 Versuche Verbindung zu InfinityFree MySQL...<br>";
    
    $dsn = "mysql:host={$config['host']};charset=utf8mb4";
    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 30
    ]);
    
    echo "✅ MySQL-Server-Verbindung erfolgreich!<br>";
    
    // Datenbank auswählen
    try {
        $pdo->exec("USE `{$config['dbname']}`");
        echo "✅ Datenbank '{$config['dbname']}' ausgewählt<br>";
        
        // Test ob Datenbank wirklich funktioniert
        $pdo->query("SELECT 1")->fetchColumn();
        echo "✅ Datenbankverbindung vollständig funktionsfähig<br>";
        
    } catch (PDOException $e) {
        echo "❌ Datenbankfehler: " . $e->getMessage() . "<br>";
        
        echo "<div style='background:#fff3cd;color:#856404;padding:15px;border-radius:5px;margin:15px 0;'>";
        echo "<h4>🔧 Datenbankproblem:</h4>";
        
        if (strpos($e->getMessage(), "doesn't exist") !== false || 
            strpos($e->getMessage(), "Unknown database") !== false) {
            echo "<p><strong>Die Datenbank '{$config['dbname']}' existiert noch nicht!</strong></p>";
            echo "<p>Gehen Sie zurück ins Control Panel und erstellen Sie sie mit <strong>\"+ Create Database\"</strong></p>";
        } else {
            echo "<p>Anderer Datenbankfehler: " . $e->getMessage() . "</p>";
        }
        echo "</div>";
        exit;
    }
    
} catch (PDOException $e) {
    echo "<div style='background:#ffebee;color:#c62828;padding:15px;border-radius:5px;margin:20px 0;'>";
    echo "<h3>❌ InfinityFree Verbindungsfehler</h3>";
    echo "<p><strong>Fehlercode:</strong> " . $e->getCode() . "</p>";
    echo "<p><strong>Fehlermeldung:</strong> " . $e->getMessage() . "</p>";
    
    $errorMsg = $e->getMessage();
    
    if (strpos($errorMsg, 'getaddrinfo') !== false || strpos($errorMsg, 'Name or service not known') !== false) {
        echo "<h4>🔧 Hostname-Problem:</h4>";
        echo "<p><strong>Der Hostname 'sql311.infinityfree.com' konnte nicht aufgelöst werden.</strong></p>";
        echo "<p>Mögliche Ursachen:</p>";
        echo "<ul>";
        echo "<li>Falscher Hostname aus Control Panel kopiert</li>";
        echo "<li>Temporärer DNS-Fehler</li>";
        echo "<li>InfinityFree Server-Problem</li>";
        echo "</ul>";
    }
    
    if (strpos($errorMsg, 'Access denied') !== false) {
        echo "<h4>🔧 Login-Problem:</h4>";
        echo "<ul>";
        echo "<li><strong>Username oder Passwort falsch</strong></li>";
        echo "<li><strong>Passwort nicht vollständig kopiert</strong> (oft sehr lang!)</li>";
        echo "</ul>";
    }
    
    echo "</div>";
    exit;
}

// Tabellen erstellen
echo "<h2>📋 Datenbank-Tabellen erstellen</h2>";

$tables = [
    'users' => "CREATE TABLE IF NOT EXISTS users (
        id INT PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('admin', 'jaeger') NOT NULL DEFAULT 'jaeger',
        first_name VARCHAR(50) NOT NULL,
        last_name VARCHAR(50) NOT NULL,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        last_login TIMESTAMP NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    'reviere' => "CREATE TABLE IF NOT EXISTS reviere (
        id VARCHAR(10) PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        gemeinde VARCHAR(100) NOT NULL,
        wildraum TINYINT NOT NULL,
        karten_url TEXT,
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    'tiere' => "CREATE TABLE IF NOT EXISTS tiere (
        id VARCHAR(10) PRIMARY KEY,
        revier_id VARCHAR(10) NOT NULL,
        art VARCHAR(50) NOT NULL,
        geschlecht ENUM('männlich','weiblich','unbekannt') NOT NULL,
        alter VARCHAR(50) NOT NULL,
        besonderheiten TEXT,
        status ENUM('gesichtet','erlegt') DEFAULT 'gesichtet',
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    'sichtungen' => "CREATE TABLE IF NOT EXISTS sichtungen (
        id VARCHAR(10) PRIMARY KEY,
        tier_id VARCHAR(10) NOT NULL,
        datum DATE NOT NULL,
        zeit TIME NOT NULL,
        besonderheiten TEXT,
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    'abschuesse' => "CREATE TABLE IF NOT EXISTS abschuesse (
        id VARCHAR(10) PRIMARY KEY,
        tier_id VARCHAR(10) NOT NULL,
        datum DATE NOT NULL,
        zeit TIME NOT NULL,
        waffe ENUM('buechse','flinte') NOT NULL,
        schussdistanz INT NULL,
        treffpunktlage ENUM('Kammer','Haupt','Träger','Blatt','Weich','sonstiges') NULL,
        fluchtstrecke INT NULL,
        marke VARCHAR(50) NULL,
        besonderheiten TEXT,
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];

$createdTables = 0;
foreach ($tables as $tableName => $sql) {
    try {
        $pdo->exec($sql);
        echo "✅ Tabelle '$tableName' erstellt<br>";
        $createdTables++;
    } catch (PDOException $e) {
        echo "⚠️ Tabelle '$tableName': " . $e->getMessage() . "<br>";
    }
}

echo "<p><strong>$createdTables von " . count($tables) . " Tabellen erfolgreich erstellt</strong></p>";

// Standard-Benutzer
echo "<h2>👤 Standard-Benutzer erstellen</h2>";

try {
    $existingUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    
    if ($existingUsers == 0) {
        $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $jaegerPassword = password_hash('jaeger123', PASSWORD_DEFAULT);
        
        $pdo->exec("INSERT INTO users (username, email, password_hash, role, first_name, last_name) VALUES 
            ('admin', 'admin@wildtiermanagement.local', '$adminPassword', 'admin', 'System', 'Administrator'),
            ('jaeger1', 'jaeger@wildtiermanagement.local', '$jaegerPassword', 'jaeger', 'Max', 'Musterjäger')");
        
        echo "✅ Standard-Benutzer erstellt:<br>";
        echo "&nbsp;&nbsp;🔑 Admin: <strong>admin</strong> / <strong>admin123</strong><br>";
        echo "&nbsp;&nbsp;🏹 Jäger: <strong>jaeger1</strong> / <strong>jaeger123</strong><br>";
        
        echo "<div style='background:#fff3cd;border:1px solid #ffeeba;padding:15px;border-radius:5px;margin:15px 0;'>";
        echo "⚠️ <strong>WICHTIG:</strong> Ändern Sie diese Passwörter sofort nach dem ersten Login!";
        echo "</div>";
    } else {
        echo "✅ Benutzer existieren bereits ($existingUsers gefunden)<br>";
    }
} catch (PDOException $e) {
    echo "⚠️ Benutzer-Erstellung: " . $e->getMessage() . "<br>";
}

// Erfolg!
echo "<div style='background:#4CAF50;color:white;padding:20px;border-radius:5px;margin:30px 0;text-align:center;'>";
echo "<h2>🎉 InfinityFree Setup erfolgreich!</h2>";
echo "<p><strong>Wildtiermanagement v2.0 ist bereit auf " . $_SERVER['HTTP_HOST'] . "!</strong></p>";
echo "</div>";

echo "<div style='background:#2196F3;color:white;padding:15px;border-radius:5px;margin:20px 0;'>";
echo "<h3>🚀 Nächste Schritte:</h3>";
echo "<ol style='margin-left:20px;'>";
echo "<li><strong>🗑️ DIESES SETUP-SCRIPT SOFORT LÖSCHEN!</strong></li>";
echo "<li><a href='login.php' style='color:#ffeb3b;font-weight:bold;'>Login-Seite aufrufen</a></li>";
echo "<li><strong>Einloggen:</strong> admin / admin123</li>";
echo "<li><strong>🔒 Passwort sofort ändern!</strong></li>";
echo "<li><strong>📍 Erste Reviere anlegen</strong></li>";
echo "<li><strong>System ausgiebig testen</strong></li>";
echo "</ol>";
echo "</div>";

echo "<div style='background:#f44336;color:white;padding:15px;border-radius:5px;margin:20px 0;'>";
echo "<h3>🚨 SICHERHEITS-WARNUNG!</h3>";
echo "<p><strong>Löschen Sie " . basename(__FILE__) . " NACH dem Setup!</strong></p>";
echo "</div>";

echo "<style>";
echo "body { font-family: Arial, sans-serif; max-width: 900px; margin: 0 auto; padding: 20px; line-height: 1.6; }";
echo "h1 { color: #2E8B57; border-bottom: 3px solid #2E8B57; }";
echo "h2 { color: #333; margin-top: 30px; border-left: 4px solid #2E8B57; padding-left: 15px; }";
echo "code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-family: monospace; }";
echo "ul, ol { margin: 10px 0 10px 20px; }";
echo "</style>";
?>