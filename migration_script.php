<?php
/**
 * Migration Script: TXT-Dateien zu MySQL Datenbank
 * Migriert bestehende Daten aus den TXT-Dateien in die neue Datenbankstruktur
 */

// Datenbankverbindung
$config = [
    'host' => 'localhost',
    'dbname' => 'wildtiermanagement',
    'username' => 'root',
    'password' => ''
];

try {
    $pdo = new PDO("mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8mb4", 
                   $config['username'], 
                   $config['password']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ Datenbankverbindung erfolgreich\n";
} catch (PDOException $e) {
    die("❌ Datenbankfehler: " . $e->getMessage() . "\n");
}

// Standard-Admin-User ID für Migration
$adminUserId = 1;

/**
 * Migriert Reviere aus reviere.txt
 */
function migrateReviere($pdo, $adminUserId) {
    echo "\n🔄 Migriere Reviere...\n";
    
    if (!file_exists('reviere.txt')) {
        echo "⚠️ reviere.txt nicht gefunden\n";
        return;
    }
    
    $lines = file('reviere.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $stmt = $pdo->prepare("INSERT INTO reviere (id, name, gemeinde, wildraum, karten_url, created_by) VALUES (?, ?, ?, ?, ?, ?)");
    
    $count = 0;
    foreach ($lines as $line) {
        $parts = explode(',', $line);
        if (count($parts) >= 4) {
            $id = trim($parts[0]);
            $name = trim($parts[1]);
            $gemeinde = trim($parts[2]);
            $wildraum = (int)trim($parts[3]);
            $kartenUrl = isset($parts[4]) ? trim($parts[4]) : '';
            
            try {
                $stmt->execute([$id, $name, $gemeinde, $wildraum, $kartenUrl, $adminUserId]);
                $count++;
                echo "  ✓ Revier migriert: $id - $name\n";
            } catch (PDOException $e) {
                echo "  ❌ Fehler bei Revier $id: " . $e->getMessage() . "\n";
            }
        }
    }
    echo "✅ $count Reviere erfolgreich migriert\n";
}

/**
 * Migriert Tiere aus tiere.txt
 */
function migrateTiere($pdo, $adminUserId) {
    echo "\n🔄 Migriere Tiere...\n";
    
    if (!file_exists('tiere.txt')) {
        echo "⚠️ tiere.txt nicht gefunden\n";
        return;
    }
    
    $lines = file('tiere.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $stmt = $pdo->prepare("INSERT INTO tiere (id, revier_id, art, geschlecht, alter, besonderheiten, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    $count = 0;
    foreach ($lines as $line) {
        $parts = explode(',', $line);
        if (count($parts) >= 6) {
            $id = trim($parts[0]);
            $revierId = trim($parts[1]);
            $art = trim($parts[2]);
            $geschlecht = trim($parts[3]);
            $alter = trim($parts[4]);
            $besonderheiten = trim($parts[5]);
            
            try {
                $stmt->execute([$id, $revierId, $art, $geschlecht, $alter, $besonderheiten, $adminUserId]);
                $count++;
                echo "  ✓ Tier migriert: $id - $art\n";
            } catch (PDOException $e) {
                echo "  ❌ Fehler bei Tier $id: " . $e->getMessage() . "\n";
            }
        }
    }
    echo "✅ $count Tiere erfolgreich migriert\n";
}

/**
 * Migriert Sichtungen aus sichtungen.txt
 */
function migrateSichtungen($pdo, $adminUserId) {
    echo "\n🔄 Migriere Sichtungen...\n";
    
    if (!file_exists('sichtungen.txt')) {
        echo "⚠️ sichtungen.txt nicht gefunden\n";
        return;
    }
    
    $lines = file('sichtungen.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $stmt = $pdo->prepare("INSERT INTO sichtungen (id, tier_id, datum, zeit, besonderheiten, created_by) VALUES (?, ?, ?, ?, ?, ?)");
    
    $count = 0;
    foreach ($lines as $line) {
        $parts = explode(',', $line);
        if (count($parts) >= 5) {
            $id = trim($parts[0]);
            $revierId = trim($parts[1]); // Wird nicht verwendet, da Tier-Referenz
            $tierId = trim($parts[2]);
            $datum = trim($parts[3]);
            $zeit = trim($parts[4]);
            
            // Besonderheiten können in verschiedenen Spalten stehen (Legacy-Kompatibilität)
            $besonderheiten = '';
            if (count($parts) > 6) {
                $besonderheiten = trim($parts[6]); // Foto-URL wird später separat behandelt
            } elseif (count($parts) > 5) {
                $testUrl = trim($parts[5]);
                if (!filter_var($testUrl, FILTER_VALIDATE_URL)) {
                    $besonderheiten = $testUrl;
                }
            }
            
            try {
                $stmt->execute([$id, $tierId, $datum, $zeit, $besonderheiten, $adminUserId]);
                $count++;
                echo "  ✓ Sichtung migriert: $id - $tierId am $datum\n";
            } catch (PDOException $e) {
                echo "  ❌ Fehler bei Sichtung $id: " . $e->getMessage() . "\n";
            }
        }
    }
    echo "✅ $count Sichtungen erfolgreich migriert\n";
}

/**
 * Migriert Abschüsse aus abschuesse.txt
 */
function migrateAbschuesse($pdo, $adminUserId) {
    echo "\n🔄 Migriere Abschüsse...\n";
    
    if (!file_exists('abschuesse.txt')) {
        echo "⚠️ abschuesse.txt nicht gefunden\n";
        return;
    }
    
    $lines = file('abschuesse.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $stmt = $pdo->prepare("INSERT INTO abschuesse (id, tier_id, datum, zeit, waffe, schussdistanz, treffpunktlage, fluchtstrecke, besonderheiten, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    // Mapping für alte Treffpunktlagen zu neuen
    $treffpunktMapping = [
        'Herz/Lunge' => 'Kammer',
        'Kopf' => 'Haupt',
        'Hals' => 'Träger',
        'Blatt' => 'Blatt',
        'Keule' => 'Weich',
        'Sonstiges' => 'sonstiges'
    ];
    
    $count = 0;
    foreach ($lines as $line) {
        $parts = explode(',', $line);
        if (count($parts) >= 5) {
            $id = trim($parts[0]);
            $revierId = trim($parts[1]); // Wird nicht verwendet
            $tierId = trim($parts[2]);
            $datum = trim($parts[3]);
            $zeit = trim($parts[4]);
            
            // Standard-Waffe für Migration (wird später manuell angepasst)
            $waffe = 'buechse';
            
            $schussdistanz = null;
            $treffpunktlage = null;
            $fluchtstrecke = null;
            $besonderheiten = '';
            
            // Parse weitere Felder falls vorhanden
            if (count($parts) > 6) {
                $schussdistanz = is_numeric(trim($parts[6])) ? (int)trim($parts[6]) : null;
            }
            if (count($parts) > 7) {
                $alteTraffpunktlage = trim($parts[7]);
                $treffpunktlage = $treffpunktMapping[$alteTraffpunktlage] ?? $alteTraffpunktlage;
            }
            if (count($parts) > 8) {
                $fluchtstrecke = is_numeric(trim($parts[8])) ? (int)trim($parts[8]) : null;
            }
            if (count($parts) > 9) {
                $besonderheiten = trim($parts[9]);
            }
            
            try {
                $stmt->execute([$id, $tierId, $datum, $zeit, $waffe, $schussdistanz, $treffpunktlage, $fluchtstrecke, $besonderheiten, $adminUserId]);
                $count++;
                echo "  ✓ Abschuss migriert: $id - $tierId am $datum\n";
            } catch (PDOException $e) {
                echo "  ❌ Fehler bei Abschuss $id: " . $e->getMessage() . "\n";
            }
        }
    }
    echo "✅ $count Abschüsse erfolgreich migriert\n";
}

/**
 * Aktualisiert Tier-Status basierend auf Abschüssen
 */
function updateTierStatus($pdo) {
    echo "\n🔄 Aktualisiere Tier-Status...\n";
    
    $stmt = $pdo->prepare("UPDATE tiere SET status = 'erlegt' WHERE id IN (SELECT DISTINCT tier_id FROM abschuesse)");
    $stmt->execute();
    $affected = $stmt->rowCount();
    
    echo "✅ Status von $affected Tieren auf 'erlegt' gesetzt\n";
}

/**
 * Erstellt Backup der alten TXT-Dateien
 */
function createBackup() {
    echo "\n💾 Erstelle Backup der TXT-Dateien...\n";
    
    $backupDir = 'migration_backup_' . date('Y-m-d_H-i-s');
    if (!mkdir($backupDir)) {
        echo "❌ Backup-Verzeichnis konnte nicht erstellt werden\n";
        return;
    }
    
    $files = ['reviere.txt', 'tiere.txt', 'sichtungen.txt', 'abschuesse.txt'];
    $backedUp = 0;
    
    foreach ($files as $file) {
        if (file_exists($file)) {
            if (copy($file, $backupDir . '/' . $file)) {
                $backedUp++;
            }
        }
    }
    
    echo "✅ $backedUp TXT-Dateien in $backupDir gesichert\n";
}

// Migration ausführen
echo "🚀 Starte Migration der TXT-Dateien zu MySQL-Datenbank\n";
echo "============================================================\n";

// 1. Backup erstellen
createBackup();

// 2. Daten migrieren
migrateReviere($pdo, $adminUserId);
migrateTiere($pdo, $adminUserId);
migrateSichtungen($pdo, $adminUserId);
migrateAbschuesse($pdo, $adminUserId);

// 3. Status aktualisieren
updateTierStatus($pdo);

echo "\n🎉 Migration abgeschlossen!\n";
echo "============================================================\n";
echo "📋 Nächste Schritte:\n";
echo "1. Überprüfen Sie die migrierten Daten in der Datenbank\n";
echo "2. Passen Sie Waffentypen in den Abschüssen manuell an\n";
echo "3. Testen Sie das neue System ausgiebig\n";
echo "4. Löschen Sie die TXT-Dateien nach erfolgreicher Verifikation\n\n";

// Migrations-Statistiken
try {
    $stats = [
        'users' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'reviere' => $pdo->query("SELECT COUNT(*) FROM reviere")->fetchColumn(),
        'tiere' => $pdo->query("SELECT COUNT(*) FROM tiere")->fetchColumn(),
        'sichtungen' => $pdo->query("SELECT COUNT(*) FROM sichtungen")->fetchColumn(),
        'abschuesse' => $pdo->query("SELECT COUNT(*) FROM abschuesse")->fetchColumn()
    ];
    
    echo "📊 Aktuelle Datenbankstatistiken:\n";
    foreach ($stats as $table => $count) {
        echo "  $table: $count Datensätze\n";
    }
} catch (Exception $e) {
    echo "⚠️ Statistiken konnten nicht abgerufen werden: " . $e->getMessage() . "\n";
}
?>