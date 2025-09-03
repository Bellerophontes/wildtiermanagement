# 🚀 Wildtiermanagement v2.0 - Installationsanleitung

## 📋 **Inhaltsverzeichnis**
1. [InfinityFree Account Setup](#infinityfree-setup)
2. [Lokale Entwicklungsumgebung](#lokale-entwicklung)
3. [Datenbankeinrichtung](#datenbank-einrichtung)
4. [Dateien hochladen](#dateien-hochladen)
5. [Konfiguration anpassen](#konfiguration)
6. [Migration ausführen](#migration)
7. [Erste Schritte](#erste-schritte)
8. [Troubleshooting](#troubleshooting)

---

## 🌐 **1. InfinityFree Account Setup** {#infinityfree-setup}

### **Schritt 1: Registrierung**
1. Besuchen Sie [infinityfree.net](https://infinityfree.net)
2. Klicken Sie auf **"Create Account"**
3. Registrieren Sie sich mit einer gültigen E-Mail-Adresse
4. Bestätigen Sie Ihre E-Mail-Adresse

### **Schritt 2: Website erstellen**
1. Loggen Sie sich in Ihr InfinityFree Control Panel ein
2. Klicken Sie auf **"Create Account"** 
3. Wählen Sie eine **Subdomain** (z.B. `mein-jagdrevier.epizy.com`) oder nutzen Sie eine eigene Domain
4. Wählen Sie ein **Passwort** für Ihr Hosting-Account
5. Klicken Sie auf **"Create Account"**

### **Schritt 3: Wichtige Daten notieren**
Nach der Erstellung erhalten Sie:
```
Website URL: https://mein-jagdrevier.epizy.com
FTP Hostname: ftpupload.net
FTP Username: epiz_XXXXXXX
FTP Password: [Ihr gewähltes Passwort]
MySQL Hostname: sqlXXX.epizy.com
MySQL Database: epiz_XXXXXXX_wildtier
MySQL Username: epiz_XXXXXXX_wildtier
MySQL Password: [Automatisch generiert]
```

**⚠️ WICHTIG:** Notieren Sie sich alle Zugangsdaten sicher!

---

## 💻 **2. Lokale Entwicklungsumgebung** {#lokale-entwicklung}

### **Option A: XAMPP (Empfohlen für Windows)**

1. **Download & Installation:**
   - Laden Sie [XAMPP](https://www.apachefriends.org/de/index.html) herunter
   - Installieren Sie XAMPP mit Apache, MySQL und PHP

2. **XAMPP starten:**
   - Öffnen Sie das XAMPP Control Panel
   - Starten Sie **Apache** und **MySQL**
   - Öffnen Sie `http://localhost` im Browser

3. **Projekt einrichten:**
   - Erstellen Sie einen Ordner `wildtiermanagement` in `C:\xampp\htdocs\`
   - Kopieren Sie alle Projektdateien dorthin

### **Option B: MAMP (für macOS)**

1. **Download & Installation:**
   - Laden Sie [MAMP](https://www.mamp.info/de/) herunter
   - Installieren Sie MAMP

2. **Konfiguration:**
   - Starten Sie MAMP
   - Klicken Sie auf "Start Servers"
   - Standard-URL: `http://localhost:8888`

### **Option C: Docker (für Entwickler)**

```yaml
# docker-compose.yml
version: '3.8'
services:
  web:
    image: php:8.1-apache
    ports:
      - "80:80"
    volumes:
      - ./:/var/www/html
    depends_on:
      - mysql
    
  mysql:
    image: mysql:8.0
    environment:
      MYSQL_ROOT_PASSWORD: root
      MYSQL_DATABASE: wildtiermanagement
    ports:
      - "3306:3306"
    
  phpmyadmin:
    image: phpmyadmin/phpmyadmin
    ports:
      - "8080:80"
    environment:
      PMA_HOST: mysql
```

---

## 🗄️ **3. Datenbankeinrichtung** {#datenbank-einrichtung}

### **Lokal (XAMPP/MAMP):**

1. **phpMyAdmin öffnen:**
   - XAMPP: `http://localhost/phpmyadmin`
   - MAMP: `http://localhost:8888/phpMyAdmin`

2. **Datenbank erstellen:**
   - Klicken Sie auf **"Neu"**
   - Datenbankname: `wildtiermanagement`
   - Kollation: `utf8mb4_unicode_ci`
   - Klicken Sie **"Anlegen"**

3. **SQL-Script importieren:**
   - Wählen Sie die neue Datenbank aus
   - Klicken Sie auf **"Importieren"**
   - Wählen Sie die Datei `database_setup.sql` aus
   - Klicken Sie **"OK"**

### **InfinityFree (Remote):**

1. **MySQL Databases öffnen:**
   - Loggen Sie sich ins InfinityFree Control Panel ein
   - Klicken Sie auf **"MySQL Databases"**
   - Ihre Datenbank sollte bereits existieren

2. **phpMyAdmin öffnen:**
   - Klicken Sie auf **"Manage"** neben Ihrer Datenbank
   - Dies öffnet phpMyAdmin für InfinityFree

3. **SQL-Script importieren:**
   - Wählen Sie Ihre Datenbank aus
   - Gehen Sie zu **"Import"**
   - Laden Sie `database_setup.sql` hoch
   - **Wichtig:** Setzen Sie **"Partial import"** auf 50KB wegen InfinityFree-Limits
   - Bei großen Scripten: Aufteilen oder manuell per Copy-Paste

---

## 📁 **4. Dateien hochladen** {#dateien-hochladen}

### **FTP-Upload zu InfinityFree:**

#### **Option A: FileZilla (Empfohlen)**

1. **FileZilla installieren:**
   - Download von [filezilla-project.org](https://filezilla-project.org/)

2. **Verbindung einrichten:**
   ```
   Server: ftpupload.net
   Benutzername: epiz_XXXXXXX
   Passwort: [Ihr FTP-Passwort]
   Port: 21 (Standard)
   ```

3. **Dateien hochladen:**
   - Navigieren Sie zu `/htdocs/` auf der Server-Seite
   - Laden Sie ALLE Projektdateien hoch
   - **Wichtig:** Behalten Sie die Ordnerstruktur bei!

#### **Option B: InfinityFree Online File Manager**

1. Im Control Panel auf **"Online File Manager"** klicken
2. Zu `/htdocs/` navigieren
3. Dateien einzeln hochladen (langwieriger, aber funktioniert)

### **Ordnerstruktur auf Server:**
```
/htdocs/
├── api/
│   ├── auth.php
│   └── csrf-token.php
├── admin/
│   └── (später in Phase 2)
├── uploads/
│   └── (automatisch erstellt)
├── backups/
│   └── (automatisch erstellt)
├── config.php
├── auth.php
├── functions.php
├── login.php
├── dashboard.php
├── reviere.php
├── styles.css
├── script.js
├── .htaccess
└── [alle anderen Dateien]
```

---

## ⚙️ **5. Konfiguration anpassen** {#konfiguration}

### **config.php bearbeiten:**

```php
<?php
// config.php - ANPASSEN FÜR INFINITYFREE

class DatabaseConfig {
    // InfinityFree Produktionseinstellungen
    const PROD_HOST = 'sqlXXX.epizy.com';        // ← Ihre MySQL Hostname
    const PROD_DB = 'epiz_XXXXXXX_wildtier';     // ← Ihre Datenbank
    const PROD_USER = 'epiz_XXXXXXX_wildtier';   // ← Ihr MySQL Username
    const PROD_PASS = 'IHR_MYSQL_PASSWORT';      // ← Ihr MySQL Passwort
    
    // Lokale Entwicklungseinstellungen (unverändert lassen)
    const DEV_HOST = 'localhost';
    const DEV_DB = 'wildtiermanagement';
    const DEV_USER = 'root';
    const DEV_PASS = '';
    
    // ... rest bleibt gleich
}
```

### **Wichtige Anpassungen:**

1. **MySQL-Zugangsdaten ersetzen:**
   - Kopieren Sie die Daten aus dem InfinityFree Control Panel
   - Achten Sie auf korrekte Schreibweise!

2. **Upload-Ordner-Berechtigung:**
   - Erstellen Sie `uploads/` Ordner auf Server
   - Setzen Sie Berechtigung auf 755 oder 777

3. **Error-Reporting (Produktion):**
   ```php
   // In config.php hinzufügen:
   if (DatabaseConfig::isProduction()) {
       ini_set('display_errors', 0);
       ini_set('log_errors', 1);
       error_reporting(E_ALL);
   }
   ```

---

## 🔄 **6. Migration ausführen** {#migration}

### **Schritt 1: Migration-Script anpassen**
```php
// migration.php - Datenbankverbindung für InfinityFree
$config = [
    'host' => 'sqlXXX.epizy.com',                    // Ihr Host
    'dbname' => 'epiz_XXXXXXX_wildtier',             // Ihre DB
    'username' => 'epiz_XXXXXXX_wildtier',           // Ihr Username
    'password' => 'IHR_MYSQL_PASSWORT'               // Ihr Passwort
];
```

### **Schritt 2: TXT-Dateien hochladen**
- Falls vorhanden, laden Sie Ihre bestehenden `.txt`-Dateien hoch:
  - `reviere.txt`
  - `tiere.txt`
  - `sichtungen.txt`
  - `abschuesse.txt`

### **Schritt 3: Migration ausführen**
1. **Lokal testen:** `http://localhost/wildtiermanagement/migration.php`
2. **Auf Server:** `https://ihre-domain.epizy.com/migration.php`
3. **Ausgabe prüfen:** Migration sollte erfolgreich verlaufen

### **Schritt 4: Migration-Script löschen**
⚠️ **WICHTIG:** Löschen Sie `migration.php` nach erfolgreicher Migration aus Sicherheitsgründen!

---

## 🎯 **7. Erste Schritte** {#erste-schritte}

### **Standard-Zugangsdaten:**

```
Admin-Account:
Benutzername: admin
Passwort: admin123
E-Mail: admin@wildtiermanagement.local

Jäger-Account:
Benutzername: jaeger1
Passwort: jaeger123
E-Mail: jaeger@wildtiermanagement.local
```

### **Nach erstem Login:**

1. **Passwörter ändern:**
   - Sofort alle Standard-Passwörter ändern!
   - Starke Passwörter verwenden (min. 12 Zeichen)

2. **Erste Reviere anlegen:**
   - Gehen Sie zu "Reviere verwalten"
   - Legen Sie Ihre Jagdreviere an

3. **Benutzer anlegen:**
   - Als Admin: Weitere Jäger-Accounts erstellen
   - Jedem Jäger eigene Login-Daten geben

4. **System testen:**
   - Sichtung erfassen
   - Abschuss dokumentieren
   - Export/Backup testen

---

## 🔧 **8. Troubleshooting** {#troubleshooting}

### **Häufige Probleme:**

#### **Problem: Datenbankverbindung fehlgeschlagen**
```
Lösung:
1. MySQL-Zugangsdaten in config.php prüfen
2. InfinityFree Control Panel → MySQL Databases → Details kopieren
3. Hostname oft: sqlXXX.epizy.com (nicht localhost!)
```

#### **Problem: 500 Internal Server Error**
```
Lösung:
1. .htaccess temporär umbenennen zu .htaccess-backup
2. PHP-Syntax-Fehler prüfen (Error-Logs)
3. File-Permissions prüfen (755 für Ordner, 644 für Dateien)
```

#### **Problem: Sessions funktionieren nicht**
```
Lösung:
1. session_start() wird korrekt aufgerufen?
2. Temporäre Verzeichnisse beschreibbar?
3. Cookie-Settings für HTTPS anpassen
```

#### **Problem: File-Upload funktioniert nicht**
```
Lösung:
1. uploads/ Ordner existiert?
2. Berechtigung 777 für uploads/ setzen
3. PHP upload_max_filesize prüfen (InfinityFree: 10MB)
```

#### **Problem: MySQL Import schlägt fehl**
```
Lösung:
1. SQL-File in kleinere Teile aufteilen
2. phpMyAdmin "Partial Import" aktivieren
3. SQL-Commands einzeln per Copy-Paste ausführen
```

### **InfinityFree-spezifische Limits:**

| Limit | Wert | Auswirkung |
|-------|------|------------|
| Speicherplatz | Unlimitiert | ✅ Kein Problem |
| Bandbreite | Unlimitiert | ✅ Kein Problem |
| MySQL-Datenbanken | 400 | ✅ Mehr als genug |
| File-Upload | 10MB | ⚠️ Große Videos problematisch |
| Script-Ausführungszeit | 60 Sekunden | ⚠️ Große Imports aufteilen |
| PHP Memory Limit | 256MB | ✅ Ausreichend |

### **Debug-Hilfen:**

#### **Error-Logs einsehen:**
```php
// Am Anfang von config.php hinzufügen:
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
```

#### **Datenbankverbindung testen:**
```php
// test-db.php erstellen:
<?php
require_once 'config.php';
try {
    $db = getDB();
    echo "✅ Datenbankverbindung erfolgreich!";
    
    $result = $db->fetch("SELECT COUNT(*) as count FROM users");
    echo "<br>👥 Benutzer in DB: " . $result['count'];
} catch (Exception $e) {
    echo "❌ Fehler: " . $e->getMessage();
}
?>
```

---

## 📞 **Support & Hilfe**

### **InfinityFree Support:**
- **Forum:** [forum.infinityfree.net](https://forum.infinityfree.net)
- **Knowledge Base:** [infinityfree.net/support](https://infinityfree.net/support)
- **Discord:** Offizielle InfinityFree Community

### **Projekt-Support:**
- Alle Code-Dateien sind gut dokumentiert
- Bei Problemen: Fehlermeldungen und Kontext mitteilen
- Log-Dateien in `logs/` Verzeichnis prüfen

---

## 🎉 **Installation erfolgreich?**

**Nach erfolgreicher Installation sollten Sie können:**

✅ Login-Seite aufrufen: `https://ihre-domain.epizy.com/login.php`  
✅ Mit admin/admin123 einloggen  
✅ Dashboard sehen  
✅ Reviere anlegen  
✅ Tiere erfassen  
✅ Sichtungen dokumentieren  

**Bereit für Phase 2:** GPS-Integration, Medien-Upload, interaktive Karten! 🚀

---

*Diese Anleitung wurde für InfinityFree optimiert. Bei anderen Hosting-Anbietern können Anpassungen nötig sein.*