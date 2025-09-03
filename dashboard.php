<?php
/**
 * Dashboard für Wildtiermanagement v2.0
 * Hauptseite nach erfolgreichem Login
 */

session_start();

// Login-Check
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Datenbankverbindung
try {
    $pdo = new PDO(
        "mysql:host=sql311.infinityfree.com;dbname=if0_39833229_wildtiere;charset=utf8mb4",
        "if0_39833229",
        "Ha8xd6jU5RtsnAZ", // ← Gleiches Passwort wie in login.php
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    die("Datenbankfehler");
}

// Statistiken laden
$stats = [];
try {
    $stats['reviere'] = $pdo->query("SELECT COUNT(*) FROM reviere")->fetchColumn();
    $stats['tiere'] = $pdo->query("SELECT COUNT(*) FROM tiere")->fetchColumn();
    $stats['sichtungen'] = $pdo->query("SELECT COUNT(*) FROM sichtungen")->fetchColumn();
    $stats['abschuesse'] = $pdo->query("SELECT COUNT(*) FROM abschuesse")->fetchColumn();
    $stats['tiere_erlegt'] = $pdo->query("SELECT COUNT(*) FROM tiere WHERE status = 'erlegt'")->fetchColumn();
} catch (Exception $e) {
    // Fallback bei Fehlern
    $stats = ['reviere' => 0, 'tiere' => 0, 'sichtungen' => 0, 'abschuesse' => 0, 'tiere_erlegt' => 0];
}

$user = $_SESSION;
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Wildtiermanagement v2.0</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #f8f9fa;
            line-height: 1.6;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, #2E8B57 0%, #3CB371 100%);
            color: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
        }

        .header h1 {
            font-size: 1.5rem;
            font-weight: 600;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-badge {
            background: rgba(255, 255, 255, 0.2);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
        }

        .logout-btn {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 0.5rem 1rem;
            border-radius: 5px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        /* Main Content */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .welcome-section {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .welcome-section h2 {
            color: #2E8B57;
            margin-bottom: 1rem;
        }

        /* Statistik-Karten */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card .icon {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }

        .stat-card .number {
            font-size: 2rem;
            font-weight: bold;
            color: #2E8B57;
            margin-bottom: 0.5rem;
        }

        .stat-card .label {
            color: #666;
            font-size: 0.9rem;
        }

        /* Navigation */
        .nav-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }

        .nav-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-decoration: none;
            color: inherit;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .nav-card:hover {
            transform: translateY(-5px);
            border-color: #2E8B57;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .nav-card .icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .nav-card h3 {
            color: #2E8B57;
            margin-bottom: 0.5rem;
        }

        .nav-card p {
            color: #666;
            font-size: 0.9rem;
        }

        /* Farbvarianten für Navigation */
        .nav-card.reviere { border-left: 4px solid #2E8B57; }
        .nav-card.sichtungen { border-left: 4px solid #1e88e5; }
        .nav-card.abschuesse { border-left: 4px solid #f57c00; }
        .nav-card.uebersicht { border-left: 4px solid #8e24aa; }
        .nav-card.tools { border-left: 4px solid #546e7a; }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }

            .header-content {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .nav-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Status-Badge */
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            margin-top: 0.5rem;
        }

        .status-success {
            background: rgba(46, 139, 87, 0.1);
            color: #2E8B57;
        }

        .footer {
            text-align: center;
            padding: 2rem;
            color: #666;
            font-size: 0.9rem;
            border-top: 1px solid #eee;
            margin-top: 2rem;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>🦌 Wildtiermanagement v2.0</h1>
            <div class="user-info">
                <div class="user-badge">
                    <?= htmlspecialchars($user['user_name'] ?? $user['username']) ?> 
                    (<?= $user['role'] === 'admin' ? '👑 Admin' : '🏹 Jäger' ?>)
                </div>
                <a href="login.php?logout=1" class="logout-btn">Abmelden</a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="welcome-section">
            <h2>Willkommen zurück<?= isset($user['user_name']) ? ', ' . htmlspecialchars(explode(' ', $user['user_name'])[0]) : '' ?>!</h2>
            <p>Ihr Wildtiermanagement-System v2.0 ist bereit. Hier ist eine Übersicht Ihrer aktuellen Daten:</p>
            <div class="status-badge status-success">✅ System aktiv - Datenbankverbindung erfolgreich</div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="icon">🗺️</div>
                <div class="number"><?= $stats['reviere'] ?></div>
                <div class="label">Reviere</div>
            </div>
            <div class="stat-card">
                <div class="icon">🦌</div>
                <div class="number"><?= $stats['tiere'] ?></div>
                <div class="label">Tiere erfasst</div>
            </div>
            <div class="stat-card">
                <div class="icon">👁️</div>
                <div class="number"><?= $stats['sichtungen'] ?></div>
                <div class="label">Sichtungen</div>
            </div>
            <div class="stat-card">
                <div class="icon">🎯</div>
                <div class="number"><?= $stats['abschuesse'] ?></div>
                <div class="label">Abschüsse</div>
            </div>
            <div class="stat-card">
                <div class="icon">📊</div>
                <div class="number"><?= $stats['tiere_erlegt'] ?></div>
                <div class="label">Tiere erlegt</div>
            </div>
        </div>

        <div class="nav-grid">
            <a href="reviere.php" class="nav-card reviere">
                <div class="icon">🗺️</div>
                <h3>Reviere verwalten</h3>
                <p>Neue Jagdreviere anlegen, bestehende bearbeiten und Karten-Links hinterlegen</p>
            </a>

            <a href="sichtungen.php" class="nav-card sichtungen">
                <div class="icon">👁️</div>
                <h3>Sichtungen erfassen</h3>
                <p>Wildtiersichtungen dokumentieren - neue Tiere oder erneute Sichtungen bekannter Tiere</p>
            </a>

            <a href="abschuesse.php" class="nav-card abschuesse">
                <div class="icon">🎯</div>
                <h3>Abschüsse erfassen</h3>
                <p>Erlegte Tiere dokumentieren mit detaillierten jagdlichen Informationen</p>
            </a>

            <a href="uebersicht.php" class="nav-card uebersicht">
                <div class="icon">📋</div>
                <h3>Übersicht & Listen</h3>
                <p>Alle Sichtungen und Abschüsse in der Übersicht mit Filter- und Sortierfunktionen</p>
            </a>

            <a href="export.php" class="nav-card tools">
                <div class="icon">🔧</div>
                <h3>Export & Tools</h3>
                <p>Daten exportieren, Backups erstellen und System-Tools verwenden</p>
            </a>

            <?php if ($user['role'] === 'admin'): ?>
            <a href="admin.php" class="nav-card tools">
                <div class="icon">⚙️</div>
                <h3>Administration</h3>
                <p>Benutzer verwalten, System-Einstellungen und erweiterte Funktionen</p>
            </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="footer">
        <p>Wildtiermanagement v2.0 | InfinityFree Hosting | 
        Letzte Anmeldung: <?= date('d.m.Y H:i', $_SESSION['login_time'] ?? time()) ?></p>
    </div>

    <script>
        // Einfache Dashboard-Interaktion
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-Update der Seitenzahl alle 30 Sekunden (optional)
            // setInterval(function() {
            //     location.reload();
            // }, 30000);
            
            console.log('Dashboard geladen - Wildtiermanagement v2.0');
        });
    </script>
</body>
</html>