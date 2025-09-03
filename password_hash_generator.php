<?php
/**
 * Passwort-Hash Generator für database_setup.sql
 * Erstellt sichere Argon2ID-Hashes für Ihre Passwörter
 */

echo "<h1>🔐 Passwort-Hash Generator</h1>";
echo "<p>Generiert sichere Hashes für database_setup.sql</p>";

// Ihre gewünschten Passwörter hier eingeben:
$passwords = [
    'admin' => 'IHR_ADMIN_PASSWORT_HIER',      // ← Ändern Sie dies!
    'jaeger1' => 'IHR_JAEGER_PASSWORT_HIER'   // ← Ändern Sie dies!
];

echo "<h2>📋 Generierte Hashes:</h2>";
echo "<div style='background:#f0f0f0;padding:15px;border-radius:5px;font-family:monospace;'>";

foreach ($passwords as $username => $password) {
    if ($password === 'IHR_ADMIN_PASSWORT_HIER' || $password === 'IHR_JAEGER_PASSWORT_HIER') {
        echo "<p style='color:red;'><strong>⚠️ WARNUNG:</strong> Bitte ändern Sie die Standard-Passwörter oben!</p>";
        continue;
    }
    
    $hash = password_hash($password, PASSWORD_ARGON2ID);
    
    echo "<h3>User: {$username}</h3>";
    echo "<strong>Passwort:</strong> {$password}<br>";
    echo "<strong>Hash:</strong> <span style='color:green;'>{$hash}</span><br>";
    echo "<hr>";
}

echo "</div>";

// SQL-Update-Statements generieren
echo "<h2>🔄 SQL-Update für database_setup.sql:</h2>";
echo "<div style='background:#e8f4f8;padding:15px;border-radius:5px;'>";
echo "<p>Ersetzen Sie die INSERT-Statements in database_setup.sql mit:</p>";
echo "<code style='display:block;background:white;padding:10px;border-radius:3px;'>";

foreach ($passwords as $username => $password) {
    if ($password === 'IHR_ADMIN_PASSWORT_HIER' || $password === 'IHR_JAEGER_PASSWORT_HIER') {
        continue;
    }
    
    $hash = password_hash($password, PASSWORD_ARGON2ID);
    $role = ($username === 'admin') ? 'admin' : 'jaeger';
    $firstName = ($username === 'admin') ? 'System' : 'Max';
    $lastName = ($username === 'admin') ? 'Administrator' : 'Musterjäger';
    
    echo "INSERT INTO users (username, email, password_hash, role, first_name, last_name) VALUES<br>";
    echo "('$username', '$username@wildtiermanagement.local', '$hash', '$role', '$firstName', '$lastName');<br><br>";
}

echo "</code></div>";

// Anweisungen
echo "<h2>📝 Anweisungen:</h2>";
echo "<ol>";
echo "<li><strong>Passwörter oben ändern:</strong> Setzen Sie sichere Passwörter ein</li>";
echo "<li><strong>Script erneut ausführen:</strong> Neue Hashes werden generiert</li>";
echo "<li><strong>database_setup.sql anpassen:</strong> INSERT-Statements ersetzen</li>";
echo "<li><strong>Dieses Script löschen:</strong> Nach Verwendung aus Sicherheitsgründen entfernen</li>";
echo "</ol>";

echo "<div style='background:#fff3cd;border:1px solid #ffeaa7;padding:15px;border-radius:5px;margin:20px 0;'>";
echo "<h3>🔒 Sicherheitshinweise:</h3>";
echo "<ul>";
echo "<li><strong>Starke Passwörter:</strong> Min. 12 Zeichen, Groß-/Kleinbuchstaben, Zahlen, Sonderzeichen</li>";
echo "<li><strong>Eindeutige Passwörter:</strong> Nicht anderswo verwendete Passwörter</li>";
echo "<li><strong>Sichere Aufbewahrung:</strong> Passwörter in Passwort-Manager speichern</li>";
echo "<li><strong>Script löschen:</strong> Nach Verwendung diese Datei komplett entfernen!</li>";
echo "</ul>";
echo "</div>";

// Beispiel für starke Passwörter
echo "<h3>💡 Beispiele für starke Passwörter:</h3>";
echo "<ul>";
echo "<li><code>Jagd2025!Admin#Sicher</code></li>";
echo "<li><code>WildTier$Management2025</code></li>";
echo "<li><code>Revier@GPS&Karte!2025</code></li>";
echo "</ul>";
?>

<style>
body { 
    font-family: Arial, sans-serif; 
    max-width: 1000px; 
    margin: 0 auto; 
    padding: 20px; 
    line-height: 1.6;
}
h1 { color: #2E8B57; border-bottom: 2px solid #2E8B57; }
h2 { color: #333; margin-top: 30px; }
h3 { color: #666; }
code { 
    background: #f4f4f4; 
    padding: 2px 4px; 
    border-radius: 3px; 
    font-family: 'Courier New', monospace;
}
hr { border: 1px solid #ddd; margin: 10px 0; }
</style>