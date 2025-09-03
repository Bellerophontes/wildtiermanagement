-- Vollständige Datenbankstruktur für Wildtiermanagement v2.0
-- Mit Marke-Feld für Abschüsse ergänzt

-- Benutzer-Tabelle
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'jaeger') NOT NULL DEFAULT 'jaeger',
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
);

-- Sessions-Tabelle
CREATE TABLE user_sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id INT NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Reviere (erweitert)
CREATE TABLE reviere (
    id VARCHAR(10) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    gemeinde VARCHAR(100) NOT NULL,
    wildraum TINYINT NOT NULL CHECK (wildraum BETWEEN 1 AND 17),
    karten_url TEXT,
    beschreibung TEXT,
    flaeche_ha DECIMAL(10,2),
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Tiere (erweitert)
CREATE TABLE tiere (
    id VARCHAR(10) PRIMARY KEY,
    revier_id VARCHAR(10) NOT NULL,
    art ENUM('Rehwild','Schwarzwild','Gämse','Rotwild','Rotfuchs','Dachs','Stockente','Tafelente','Reiherente','Blässhuhn','Kormoran','Entenbastard') NOT NULL,
    geschlecht ENUM('männlich','weiblich','unbekannt') NOT NULL,
    alter ENUM('Jungtier','1-2 jährig','> 2 Jahre','unbekannt') NOT NULL,
    besonderheiten TEXT,
    status ENUM('gesichtet','erlegt') DEFAULT 'gesichtet',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (revier_id) REFERENCES reviere(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Medien-Tabelle für Foto/Video-Uploads
CREATE TABLE medien (
    id INT PRIMARY KEY AUTO_INCREMENT,
    filename VARCHAR(255) NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    width INT NULL,
    height INT NULL,
    duration INT NULL, -- für Videos in Sekunden
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Sichtungen (erweitert mit GPS)
CREATE TABLE sichtungen (
    id VARCHAR(10) PRIMARY KEY,
    tier_id VARCHAR(10) NOT NULL,
    datum DATE NOT NULL,
    zeit TIME NOT NULL,
    latitude DECIMAL(10, 8) NULL, -- GPS-Koordinaten
    longitude DECIMAL(11, 8) NULL,
    altitude DECIMAL(8, 2) NULL, -- Höhe in Metern
    accuracy DECIMAL(6, 2) NULL, -- GPS-Genauigkeit in Metern
    besonderheiten TEXT,
    wetter ENUM('sonnig','bewölkt','regnerisch','neblig','schnee') NULL,
    temperatur DECIMAL(4,1) NULL, -- Celsius
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tier_id) REFERENCES tiere(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Sichtung-Medien Verknüpfung
CREATE TABLE sichtung_medien (
    sichtung_id VARCHAR(10) NOT NULL,
    medien_id INT NOT NULL,
    PRIMARY KEY (sichtung_id, medien_id),
    FOREIGN KEY (sichtung_id) REFERENCES sichtungen(id) ON DELETE CASCADE,
    FOREIGN KEY (medien_id) REFERENCES medien(id) ON DELETE CASCADE
);

-- Abschüsse (erweitert mit Waffe, GPS und MARKE)
CREATE TABLE abschuesse (
    id VARCHAR(10) PRIMARY KEY,
    tier_id VARCHAR(10) NOT NULL,
    datum DATE NOT NULL,
    zeit TIME NOT NULL,
    latitude DECIMAL(10, 8) NULL,
    longitude DECIMAL(11, 8) NULL,
    altitude DECIMAL(8, 2) NULL,
    accuracy DECIMAL(6, 2) NULL,
    waffe ENUM('buechse','flinte') NOT NULL,
    schussdistanz INT NULL CHECK (schussdistanz >= 0),
    treffpunktlage ENUM('Kammer','Haupt','Träger','Blatt','Weich','sonstiges') NULL,
    fluchtstrecke INT NULL CHECK (fluchtstrecke >= 0),
    marke VARCHAR(50) NULL, -- NEUE ERGÄNZUNG: Kennzeichnungsmarke
    munition VARCHAR(100) NULL,
    gewicht_kg DECIMAL(5,2) NULL,
    besonderheiten TEXT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tier_id) REFERENCES tiere(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Abschuss-Medien Verknüpfung
CREATE TABLE abschuss_medien (
    abschuss_id VARCHAR(10) NOT NULL,
    medien_id INT NOT NULL,
    PRIMARY KEY (abschuss_id, medien_id),
    FOREIGN KEY (abschuss_id) REFERENCES abschuesse(id) ON DELETE CASCADE,
    FOREIGN KEY (medien_id) REFERENCES medien(id) ON DELETE CASCADE
);

-- System-Logs für alle Aktivitäten
CREATE TABLE system_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL,
    entity_type ENUM('revier','tier','sichtung','abschuss','user','system') NOT NULL,
    entity_id VARCHAR(10) NULL,
    old_data JSON NULL,
    new_data JSON NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Performance-Monitoring
CREATE TABLE performance_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    endpoint VARCHAR(200) NOT NULL,
    method ENUM('GET','POST','PUT','DELETE') NOT NULL,
    response_time_ms INT NOT NULL,
    memory_usage_mb DECIMAL(8,2) NOT NULL,
    query_count INT DEFAULT 0,
    status_code INT NOT NULL,
    user_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Backup-Jobs
CREATE TABLE backup_jobs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    filename VARCHAR(255) NOT NULL,
    file_size INT NOT NULL,
    status ENUM('running','completed','failed') NOT NULL,
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    error_message TEXT NULL,
    created_by INT NOT NULL,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Indizes für Performance
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_active ON users(is_active);
CREATE INDEX idx_reviere_created_by ON reviere(created_by);
CREATE INDEX idx_tiere_revier ON tiere(revier_id);
CREATE INDEX idx_tiere_status ON tiere(status);
CREATE INDEX idx_tiere_created_by ON tiere(created_by);
CREATE INDEX idx_sichtungen_tier ON sichtungen(tier_id);
CREATE INDEX idx_sichtungen_datum ON sichtungen(datum);
CREATE INDEX idx_sichtungen_created_by ON sichtungen(created_by);
CREATE INDEX idx_sichtungen_gps ON sichtungen(latitude, longitude);
CREATE INDEX idx_abschuesse_tier ON abschuesse(tier_id);
CREATE INDEX idx_abschuesse_datum ON abschuesse(datum);
CREATE INDEX idx_abschuesse_created_by ON abschuesse(created_by);
CREATE INDEX idx_abschuesse_waffe ON abschuesse(waffe);
CREATE INDEX idx_logs_user ON system_logs(user_id);
CREATE INDEX idx_logs_action ON system_logs(action);
CREATE INDEX idx_logs_created ON system_logs(created_at);

-- Views für häufige Abfragen
CREATE VIEW v_tier_statistiken AS
SELECT 
    t.id,
    t.art,
    t.geschlecht,
    t.alter,
    t.status,
    r.name AS revier_name,
    COUNT(s.id) AS anzahl_sichtungen,
    MAX(CONCAT(s.datum, ' ', s.zeit)) AS letzte_sichtung,
    a.datum AS abschuss_datum,
    a.waffe AS abschuss_waffe,
    a.marke AS abschuss_marke
FROM tiere t
LEFT JOIN reviere r ON t.revier_id = r.id
LEFT JOIN sichtungen s ON t.id = s.tier_id
LEFT JOIN abschuesse a ON t.id = a.tier_id
GROUP BY t.id, a.id;

-- Trigger für automatische Status-Updates
DELIMITER //
CREATE TRIGGER tr_abschuss_status_update 
    AFTER INSERT ON abschuesse
    FOR EACH ROW
BEGIN
    UPDATE tiere SET status = 'erlegt' WHERE id = NEW.tier_id;
END//
DELIMITER ;

-- Standard Admin-User erstellen (Passwort: admin123)
INSERT INTO users (username, email, password_hash, role, first_name, last_name) 
VALUES ('admin', 'admin@wildtiermanagement.local', '$argon2id$v=19$m=65536,t=4,p=3$c29tZV9zYWx0$8kXZJKp6zIbFgQ6zKGgY7rqhZTbFcGa8VfKLZlX2pY8', 'admin', 'System', 'Administrator');

-- Beispiel Jäger erstellen (Passwort: jaeger123)
INSERT INTO users (username, email, password_hash, role, first_name, last_name) 
VALUES ('jaeger1', 'jaeger@wildtiermanagement.local', '$argon2id$v=19$m=65536,t=4,p=3$c29tZV9zYWx0$9lYaKLq7aJcGhR7aLHhZ8sqiaTcGdHb9WgLMamY3qZ9', 'jaeger', 'Max', 'Musterjäger');