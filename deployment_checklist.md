# ✅ Deployment-Checkliste für InfinityFree

## 📋 **Vor dem Upload**

### **1. InfinityFree-Account vorbereiten**
- [ ] InfinityFree-Account erstellt
- [ ] Subdomain/Domain gewählt
- [ ] MySQL-Datenbank-Details notiert:
  - [ ] Hostname: `sqlXXX.epizy.com`
  - [ ] Database: `epiz_XXXXXXX_wildtier`
  - [ ] Username: `epiz_XXXXXXX_wildtier` 
  - [ ] Password: `[Generiertes Passwort]`
- [ ] FTP-Zugangsdaten notiert:
  - [ ] Server: `ftpupload.net`
  - [ ] Username: `epiz_XXXXXXX`
  - [ ] Password: `[Ihr gewähltes Passwort]`

### **2. Dateien vorbereiten**
- [ ] `config.php` mit InfinityFree-Daten aktualisiert
- [ ] Standard-Passwörter in `database_setup.sql` geändert
- [ ] `.htaccess` auf InfinityFree optimiert
- [ ] Debug-Modus in allen PHP-Dateien deaktiviert
- [ ] `setup.php` und `migration.php` sicherheitshalber entfernt

---

## 🌐 **Upload-Prozess**

### **3. FTP-Upload**
- [ ] FileZilla oder anderer FTP-Client installiert
- [ ] Verbindung zu `ftpupload.net` hergestellt
- [ ] Alle Dateien in `/htdocs/` hochgeladen
- [ ] Ordnerstruktur korrekt übertragen:
  ```
  /htdocs/
  ├── api/
  ├── css/
  ├── js/
  ├── uploads/ (leer)
  ├── backups/ (leer)
  ├── logs/ (leer)
  ├── config.php
  ├── auth.php
  ├── functions.php
  ├── login.php
  ├── index.php
  └── [alle anderen Dateien]
  ```

### **4. Ordner-Berechtigungen**
- [ ] `uploads/` auf 755 oder 777 gesetzt
- [ ] `backups/` auf 755 oder 777 gesetzt
- [ ] `logs/` auf 755 oder 777 gesetzt
- [ ] `.htaccess` in Upload-Ordnern erstellt

---

## 🗄️ **Datenbank-Setup**

### **5. MySQL-Datenbank einrichten**
- [ ] InfinityFree Control Panel → MySQL Databases geöffnet
- [ ] phpMyAdmin für Ihre Datenbank geöffnet
- [ ] `database_setup.sql` importiert (evtl. in Teilen wegen 50KB-Limit)
- [ ] Tabellen erfolgreich erstellt (users, reviere, tiere, etc.)
- [ ] Standard-Benutzer vorhanden:
  - [ ] Admin-Account: username `admin`
  - [ ] Test-Jäger: username `jaeger1`

### **6. Import-Optionen bei großen SQL-Dateien**
Wenn SQL-File > 50KB:
- [ ] **Option A:** File in mehrere Teile aufteilen
- [ ] **Option B:** phpMyAdmin "Partial Import" aktivieren
- [ ] **Option C:** SQL-Commands einzeln per Copy-Paste ausführen

---

## ⚙️ **Konfiguration testen**

### **7. Grundfunktionen testen**
- [ ] Website-URL aufrufen: `https://ihre-domain.epizy.com`
- [ ] Login-Seite lädt: `https://ihre-domain.epizy.com/login.php`
- [ ] Login mit admin/admin123 funktioniert
- [ ] Dashboard wird angezeigt
- [ ] Navigation funktioniert

### **8. Datenbankverbindung prüfen**
- [ ] Testscript `test-db.php` hochladen:
```php
<?php
define('SECURE_ACCESS', true);
require_once 'config.php';
try {
    $db = getDB();
    echo "✅ Datenbankverbindung erfolgreich!<br>";
    $result = $db->fetch("SELECT COUNT(*) as count FROM users");
    echo "👥 Benutzer: " . $result['count'];
} catch (Exception $e) {
    echo "❌ Fehler: " . $e->getMessage();
}
?>
```
- [ ] `https://ihre-domain.epizy.com/test-db.php` aufrufen
- [ ] Erfolgsmeldung sichtbar
- [ ] `test-db.php` nach Test wieder löschen

---

## 🔒 **Sicherheit & Optimierung**

### **9. Sicherheitsmaßnahmen**
- [ ] Standard-Passwörter geändert:
  - [ ] Admin-Passwort von `admin123` geändert
  - [ ] Jäger-Passwort von `jaeger123` geändert
- [ ] `setup.php` gelöscht (falls verwendet)
- [ ] `migration.php` gelöscht (nach erfolgreicher Migration)
- [ ] `database_setup.sql` gelöscht (sensitive Daten)
- [ ] Error-Reporting in Produktion deaktiviert

### **10. .htaccess Sicherheit**
- [ ] Hauptverzeichnis `.htaccess` aktiv:
```apache
# Sicherheits-Headers
Header set X-Content-Type-Options "nosniff"
Header set X-Frame-Options "DENY"
Header set X-XSS-Protection "1; mode=block"

# Sensitive Dateien schützen
<FilesMatch "\.(txt|log|sql|md)$">
    Order deny,allow
    Deny from all
</FilesMatch>
```

- [ ] Upload-Verzeichnis `.htaccess`:
```apache
Options -Indexes
Options -ExecCGI
<FilesMatch "\.(php|phtml|php3|php4|php5)$">
    Order deny,allow
    Deny from all
</FilesMatch>
```

---

## 🧪 **Funktionstest**

### **11. Core-Features testen**
- [ ] **Benutzerverwaltung:**
  - [ ] Login/Logout funktioniert
  - [ ] Admin/Jäger-Rollen korrekt
  - [ ] Session-Management aktiv

- [ ] **Reviere:**
  - [ ] Neues Revier anlegen
  - [ ] Revier bearbeiten
  - [ ] Revier anzeigen

- [ ] **Tiere:**
  - [ ] Neues Tier erfassen
  - [ ] Tier einem Revier zuordnen
  - [ ] Tierarten-Dropdown funktioniert

- [ ] **Sichtungen:**
  - [ ] Sichtung erfassen
  - [ ] Datum/Zeit-Validierung
  - [ ] Tier-Auswahl funktioniert

- [ ] **Abschüsse:**
  - [ ] Abschuss erfassen
  - [ ] Waffen-Auswahl (Büchse/Flinte)
  - [ ] Marke-Feld verfügbar
  - [ ] Treffpunktlage (neue Begriffe)

### **12. Export/Backup testen**
- [ ] Export-Funktion verfügbar
- [ ] CSV-Export funktioniert
- [ ] JSON-Export funktioniert
- [ ] Backup-Erstellung möglich

---

## 📊 **Performance & Monitoring**

### **13. InfinityFree-Limits prüfen**
- [ ] Upload-Dateigröße max. 10MB
- [ ] Script-Ausführungszeit unter 60s
- [ ] Memory Usage im Rahmen (256MB)
- [ ] Keine PHP-Timeout-Fehler

### **14. Logs einrichten**
- [ ] Error-Logs in `/logs/` Verzeichnis
- [ ] Performance-Logs aktiv (falls implementiert)
- [ ] System-Logs für Aktionen
- [ ] Log-Rotation konfiguriert

---

## 🎯 **Go-Live Checkliste**

### **15. Finaler Check**
- [ ] **Funktionalität:** Alle Features arbeiten korrekt
- [ ] **Sicherheit:** Alle Sicherheitsmaßnahmen aktiv
- [ ] **Performance:** Seiten laden schnell (<3 Sekunden)
- [ ] **Mobile:** Responsive Design funktioniert
- [ ] **Browser:** Chrome, Firefox, Safari, Edge getestet

### **16. Benutzer informieren**
- [ ] Jäger-Accounts erstellt
- [ ] Login-Daten übermittelt
- [ ] Kurze Einführung/Anleitung bereitgestellt
- [ ] Support-Kontakt definiert

### **17. Backup-Strategie**
- [ ] Erste manuelle Sicherung erstellt
- [ ] Regelmäßige Backup-Routine geplant
- [ ] Recovery-Plan dokumentiert

---

## 🚨 **Troubleshooting-Kontakte**

### **Bei Problemen:**

**InfinityFree-Support:**
- Forum: https://forum.infinityfree.net
- Ticket-System im Control Panel
- Knowledge Base durchsuchen

**Häufige Fehlerquellen:**
- [ ] MySQL-Hostname falsch (`sqlXXX.epizy.com`, nicht `localhost`)
- [ ] Datenbankname/User falsch geschrieben
- [ ] File-Permissions nicht korrekt (755/777 für Ordner)
- [ ] .htaccess-Konflikte
- [ ] PHP-Syntax-Fehler in config.php

**Debug-Aktivierung (temporär):**
```php
// In config.php ganz oben hinzufügen:
ini_set('display_errors', 1);
error_reporting(E_ALL);
```
**⚠️ WICHTIG:** Debug-Modus nach Fehlersuche wieder deaktivieren!

---

## 🎉 **Erfolgreiches Deployment!**

Wenn alle Checkboxen ✅ sind:

**Herzlichen Glückwunsch!** 🎊  
Ihr Wildtiermanagement v2.0 ist erfolgreich auf InfinityFree deployed!

**Nächste Schritte:**
1. Benutzer schulen
2. Erste Daten erfassen
3. Phase 2 Features planen (GPS, Karten, Statistiken)
4. Regelmäßige Backups einrichten

---

*Diese Checkliste wurde speziell für InfinityFree erstellt. Bei anderen Hosting-Providern können Anpassungen erforderlich sein.*