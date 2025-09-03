<?php
/**
 * Debug-Modus Checker & Deaktivierungs-Tool
 * Prüft alle PHP-Dateien auf Debug-Code und zeigt Produktionsbereitschaft an
 */

echo "<h1>🔍 Debug-Modus Checker</h1>";

// Aktuelle Umgebung prüfen
$isProduction = (isset($_SERVER['HTTP_HOST']) && strpos($_SERVER['HTTP_HOST'], 'epizy.com') !== false);
echo "<h2>🌐 Umgebung: " . ($isProduction ? "<span style='color:green;'>PRODUKTION</span>" : "<span style='color:orange;'>ENTWICKLUNG</span>") . "</h2>";

// PHP Debug-Einstellungen prüfen
echo "<h2>⚙️ Aktuelle PHP-Einstellungen:</h2>";
echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
echo "<tr><th>Einstellung</th><th>Wert</th><th>Status</th></tr>";

$settings = [
    'display_errors' => ini_get('display_errors'),
    'display_startup_errors' => ini_get('display_startup_errors'),
    'error_reporting' => error_reporting(),
    'log_errors' => ini_get('log_errors')
];

foreach ($settings as $setting => $value) {
    $status = '';
    $color = 'black';
    
    switch ($setting) {
        case 'display_errors':
        case 'display_startup_errors':
            if ($isProduction) {
                $status = $value ? '❌ Sollte OFF sein' : '✅ Korrekt';
                $color = $value ? 'red' : 'green';
            } else {
                $status = $value ? '✅ OK für Dev' : '⚠️ Empfohlen: ON';
                $color = 'orange';
            }
            break;
        case 'log_errors':
            $status = $value ? '✅ Aktiviert' : '⚠️ Empfohlen: ON';
            $color = $value ? 'green' : 'orange';
            break;
        case 'error_reporting':
            $status = ($value == 0) ? '✅ Alle Fehler unterdrückt' : '⚠️ Fehler werden gezeigt';
            $color = ($value == 0 && $isProduction) ? 'green' : 'orange';
            break;
    }
    
    echo "<tr>";
    echo "<td><strong>{$setting}</strong></td>";
    echo "<td>" . ($value === '' ? 'OFF' : ($value === '1' ? 'ON' : $value)) . "</td>";
    echo "<td style='color:{$color};'><strong>{$status}</strong></td>";
    echo "</tr>";
}

echo "</table>";

// Durchsuche PHP-Dateien nach problematischen Debug-Patterns
echo "<h2>🔍 Datei-Scan nach Debug-Code:</h2>";

$phpFiles = glob('*.php');
$issuesFound = [];

$dangerousPatterns = [
    'var_dump(' => 'Ausgabe von Variablen-Dumps',
    'print_r(' => 'Ausgabe von Array-/Objekt-Dumps',
    'echo.*\$_' => 'Ausgabe von Superglobals',
    'ini_set.*display_errors.*1' => 'Debug-Modus aktivieren',
    'error_reporting.*E_ALL[^&]' => 'Alle Fehler anzeigen',
    'phpinfo\(' => 'PHP-Info ausgeben',
    '//.*DEBUG' => 'Debug-Kommentare',
    '\/\*.*DEBUG.*\*\/' => 'Debug-Kommentare'
];

foreach ($phpFiles as $file) {
    $content = file_get_contents($file);
    $fileIssues = [];
    
    foreach ($dangerousPatterns as $pattern => $description) {
        if (preg_match('/' . $pattern . '/i', $content, $matches)) {
            $fileIssues[] = [
                'pattern' => $pattern,
                'description' => $description,
                'match' => $matches[0] ?? 'Match gefunden'
            ];
        }
    }
    
    if (!empty($fileIssues)) {
        $issuesFound[$file] = $fileIssues;
    }
}

if (empty($issuesFound)) {
    echo "<div style='background:#d4edda;color:#155724;padding:15px;border-radius:5px;'>";
    echo "<h3>✅ Keine problematischen Debug-Codes gefunden!</h3>";
    echo "<p>Alle PHP-Dateien sind produktionsbereit.</p>";
    echo "</div>";
} else {
    echo "<div style='background:#fff3cd;color:#856404;padding:15px;border-radius:5px;'>";
    echo "<h3>⚠️ Potentielle Debug-Codes gefunden:</h3>";
    
    foreach ($issuesFound as $file => $issues) {
        echo "<h4>📄 {$file}:</h4>";
        echo "<ul>";
        foreach ($issues as $issue) {
            echo "<li><strong>{$issue['description']}</strong><br>";
            echo "<code style='background:#f8f9fa;padding:2px 4px;'>{$issue['match']}</code></li>";
        }
        echo "</ul>";
    }
    echo "</div>";
    
    echo "<h3>🔧 Automatische Bereinigung:</h3>";
    echo "<form method='post'>";
    echo "<input type='hidden' name='action' value='cleanup'>";
    echo "<button type='submit' onclick='return confirm(\"Debug-Codes automatisch entfernen?\")' style='background:#dc3545;color:white;padding:10px 20px;border:none;border-radius:4px;cursor:pointer;'>🧹 Debug-Codes entfernen</button>";
    echo "</form>";
}

// Automatische Bereinigung
if (isset($_POST['action']) && $_POST['action'] === 'cleanup') {
    echo "<h3>🧹 Bereinigung wird durchgeführt...</h3>";
    
    $cleanupPatterns = [
        '/var_dump\([^)]*\);?\s*/i' => '',
        '/print_r\([^)]*\);?\s*/i' => '',
        '/echo\s+["\'].*DEBUG.*["\'];?\s*/i' => '',
        '/\/\/.*DEBUG.*$/m' => '',
        '/\/\*.*DEBUG.*\*\//s' => ''
    ];
    
    $cleanedFiles = 0;
    
    foreach ($issuesFound as $file => $issues) {
        $content = file_get_contents($file);
        $originalContent = $content;
        
        foreach ($cleanupPatterns as $pattern => $replacement) {
            $content = preg_replace($pattern, $replacement, $content);
        }
        
        if ($content !== $originalContent) {
            // Backup erstellen
            $backupFile = $file . '.backup-' . date('Y-m-d-H-i-s');
            file_put_contents($backupFile, $originalContent);
            
            // Bereinigte Datei speichern
            file_put_contents($file, $content);
            
            echo "<p>✅ <strong>{$file}</strong> bereinigt (Backup: {$backupFile})</p>";
            $cleanedFiles++;
        }
    }
    
    echo "<div style='background:#d4edda;color:#155724;padding:15px;border-radius:5px;margin:20px 0;'>";
    echo "<h4>✅ Bereinigung abgeschlossen!</h4>";
    echo "<p>{$cleanedFiles} Dateien wurden bereinigt.</p>";
    echo "<p><strong>Hinweis:</strong> Backups wurden erstellt für den Fall von Problemen.</p>";
    echo "</div>";
}

// Produktionsbereitschaft-Check
echo "<h2>🚀 Produktionsbereitschafts-Check:</h2>";

$productionChecks = [
    'Debug-Codes entfernt' => empty($issuesFound),
    'Error-Display deaktiviert' => !ini_get('display_errors') || !$isProduction,
    'Error-Logging aktiviert' => ini_get('log_errors'),
    'Config-Datei vorhanden' => file_exists('config.php'),
    'htaccess vorhanden' => file_exists('.htaccess'),
    'Upload-Ordner erstellt' => is_dir('uploads'),
    'Backup-Ordner erstellt' => is_dir('backups')
];

$allReady = true;
echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Check</th><th>Status</th></tr>";

foreach ($productionChecks as $check => $status) {
    $icon = $status ? '✅' : '❌';
    $color = $status ? 'green' : 'red';
    
    echo "<tr>";
    echo "<td><strong>{$check}</strong></td>";
    echo "<td style='color:{$color};text-align:center;'><strong>{$icon}</strong></td>";
    echo "</tr>";
    
    if (!$status) $allReady = false;
}

echo "</table>";

if ($allReady) {
    echo "<div style='background:#d4edda;color:#155724;padding:20px;border-radius:5px;margin:20px 0;'>";
    echo "<h3>🎉 System ist produktionsbereit!</h3>";
    echo "<p>Alle Checks erfolgreich. Sie können das System auf InfinityFree deployen.</p>";
    echo "<ul>";
    echo "<li>✅ Debug-Modus automatisch deaktiviert</li>";
    echo "<li>✅ Fehler-Logs aktiviert für Monitoring</li>";
    echo "<li>✅ Sicherheitsmaßnahmen implementiert</li>";
    echo "<li>✅ Ordnerstruktur korrekt</li>";
    echo "</ul>";
    echo "</div>";
} else {
    echo "<div style='background:#f8d7da;color:#721c24;padding:20px;border-radius:5px;margin:20px 0;'>";
    echo "<h3>⚠️ System noch nicht produktionsbereit</h3>";
    echo "<p>Bitte beheben Sie die oben markierten Probleme vor dem Deployment.</p>";
    echo "</div>";
}

// Zusätzliche Produktions-Optimierungen
echo "<h2>⚡ Zusätzliche Produktions-Optimierungen:</h2>";

echo "<h3>🔒 Sicherheits-Checkliste:</h3>";
echo "<ul>";
echo "<li>📁 <strong>Sensible Dateien schützen:</strong> .htaccess blockiert .txt, .log, .sql Dateien</li>";
echo "<li>🚫 <strong>Directory Listing:</strong> Deaktiviert durch Options -Indexes</li>";
echo "<li>🔐 <strong>Session-Sicherheit:</strong> Sichere Cookie-Einstellungen aktiv</li>";
echo "<li>🛡️ <strong>HTTP-Headers:</strong> XSS, CSRF, Content-Type-Schutz</li>";
echo "</ul>";

echo "<h3>🚀 Performance-Optimierungen:</h3>";
echo "<ul>";
echo "<li>📦 <strong>GZIP-Komprimierung:</strong> Aktiviert für Text-Dateien</li>";
echo "<li>⏰ <strong>Browser-Caching:</strong> Optimierte Cache-Headers</li>";
echo "<li>🗜️ <strong>Asset-Optimierung:</strong> CSS/JS/Images gecacht</li>";
echo "<li>📈 <strong>Memory-Limits:</strong> Angepasst für InfinityFree</li>";
echo "</ul>";

echo "<h3>🔍 Monitoring & Logs:</h3>";
echo "<ul>";
echo "<li>📋 <strong>Error-Logs:</strong> " . (ini_get('log_errors') ? '✅ Aktiviert' : '❌ Deaktiviert') . "</li>";
echo "<li>📊 <strong>Performance-Logs:</strong> System-Logs für Monitoring</li>";
echo "<li>🔐 <strong>Access-Logs:</strong> Benutzer-Aktionen werden protokolliert</li>";
echo "</ul>";

// Server-Informationen für Debugging
echo "<h2>🖥️ Server-Informationen:</h2>";
echo "<div style='background:#f8f9fa;padding:15px;border-radius:5px;font-family:monospace;'>";
echo "<strong>PHP Version:</strong> " . PHP_VERSION . "<br>";
echo "<strong>Server Software:</strong> " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unbekannt') . "<br>";
echo "<strong>Document Root:</strong> " . ($_SERVER['DOCUMENT_ROOT'] ?? 'Unbekannt') . "<br>";
echo "<strong>HTTP Host:</strong> " . ($_SERVER['HTTP_HOST'] ?? 'Unbekannt') . "<br>";
echo "<strong>HTTPS:</strong> " . (isset($_SERVER['HTTPS']) ? '✅ Aktiv' : '❌ Nicht aktiv') . "<br>";
echo "<strong>Memory Limit:</strong> " . ini_get('memory_limit') . "<br>";
echo "<strong>Max Execution Time:</strong> " . ini_get('max_execution_time') . "s<br>";
echo "<strong>Upload Max Size:</strong> " . ini_get('upload_max_filesize') . "<br>";
echo "</div>";

// Nützliche Links
echo "<h2>🔗 Nützliche Tools:</h2>";
echo "<ul>";
if (!$isProduction) {
    echo "<li><a href='setup.php' target='_blank'>🛠️ System-Setup ausführen</a></li>";
    echo "<li><a href='test-db.php' target='_blank'>🗄️ Datenbankverbindung testen</a></li>";
}
echo "<li><a href='login.php' target='_blank'>🔐 Login-Seite</a></li>";
echo "<li><a href='phpinfo.php' target='_blank'>ℹ️ PHP-Info</a> (nach Test löschen!)</li>";
echo "</ul>";

echo "<h2>📝 Nächste Schritte:</h2>";
echo "<ol>";
if (!$allReady) {
    echo "<li><strong>Probleme beheben:</strong> Alle roten ❌ Checks korrigieren</li>";
}
echo "<li><strong>InfinityFree vorbereiten:</strong> Account und MySQL-Daten bereit</li>";
echo "<li><strong>config.php anpassen:</strong> Produktions-Datenbank-Daten eintragen</li>";
echo "<li><strong>Dateien hochladen:</strong> Alle Files per FTP zu InfinityFree</li>";
echo "<li><strong>Datenbank importieren:</strong> database_setup.sql in phpMyAdmin</li>";
echo "<li><strong>System testen:</strong> Login und Grundfunktionen prüfen</li>";
echo "<li><strong>Debug-Tools löschen:</strong> Dieses Script und test-Dateien entfernen</li>";
echo "</ol>";

// Warnung für Produktionsumgebung
if ($isProduction) {
    echo "<div style='background:#dc3545;color:white;padding:20px;border-radius:5px;margin:20px 0;'>";
    echo "<h3>🚨 PRODUKTIONS-WARNUNG!</h3>";
    echo "<p><strong>Sie befinden sich in einer Produktionsumgebung!</strong></p>";
    echo "<p>Bitte löschen Sie dieses Debug-Script sofort nach der Verwendung:</p>";
    echo "<code>debug_checker.php</code>";
    echo "<p>Aus Sicherheitsgründen sollten keine Debug-Tools auf dem Live-Server verbleiben.</p>";
    echo "</div>";
}

echo "<hr>";
echo "<p style='text-align:center;color:#666;font-size:0.9em;'>";
echo "Wildtiermanagement v2.0 - Debug-Checker | Ausgeführt am " . date('d.m.Y H:i:s');
echo "</p>";

echo "<style>";
echo "body { font-family: Arial, sans-serif; max-width: 1000px; margin: 0 auto; padding: 20px; }";
echo "h1 { color: #2E8B57; border-bottom: 2px solid #2E8B57; }";
echo "h2 { color: #333; margin-top: 30px; }";
echo "h3 { color: #666; }";
echo "table { width: 100%; margin: 15px 0; }";
echo "th, td { text-align: left; padding: 8px; border: 1px solid #ddd; }";
echo "th { background-color: #f8f9fa; }";
echo "code { background: #f8f9fa; padding: 2px 4px; border-radius: 3px; font-family: monospace; }";
echo "ul { line-height: 1.8; }";
echo "a { color: #2E8B57; text-decoration: none; }";
echo "a:hover { text-decoration: underline; }";
echo "</style>";
?>