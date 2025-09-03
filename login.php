<?php
/**
 * Login-Seite für Wildtiermanagement v2.0
 * Authentifizierung gegen MySQL-Datenbank
 */

// Verhindere direkten Zugriff ohne Konfiguration
define('SECURE_ACCESS', true);

// Session starten
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Einfache Datenbankverbindung (ohne komplexe config.php)
try {
    $pdo = new PDO(
        "mysql:host=sql311.infinityfree.com;dbname=if0_39833229_wildtiere;charset=utf8mb4",
        "if0_39833229",
        "Ha8xd6jU5RtsnAZ", // ← Hier Ihr echtes Passwort eintragen!
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Datenbankverbindung fehlgeschlagen. Bitte später versuchen.");
}

// CSRF-Token generieren
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Login-Verarbeitung
$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    // CSRF-Schutz
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        $error_message = 'Sicherheitsfehler. Bitte versuchen Sie es erneut.';
    }
    // Eingaben validieren
    elseif (empty($username) || empty($password)) {
        $error_message = 'Bitte geben Sie Benutzername und Passwort ein.';
    }
    else {
        // Benutzer aus Datenbank laden
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                // Login erfolgreich
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                $_SESSION['login_time'] = time();
                
                // Last-Login aktualisieren
                $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $stmt->execute([$user['id']]);
                
                // Weiterleitung zum Dashboard
                header('Location: dashboard.php');
                exit;
            } else {
                $error_message = 'Ungültige Anmeldedaten.';
            }
        } catch (PDOException $e) {
            $error_message = 'Anmeldefehler. Bitte versuchen Sie es später erneut.';
        }
    }
}

// Logout-Behandlung
if (isset($_GET['logout'])) {
    session_destroy();
    $success_message = 'Sie wurden erfolgreich abgemeldet.';
}

// Bereits eingeloggt?
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anmelden - Wildtiermanagement v2.0</title>
    <meta name="description" content="Anmeldung zum Wildtiermanagement-System">
    
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            padding: 40px;
            width: 100%;
            max-width: 400px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-header h1 {
            color: #2E8B57;
            font-size: 2rem;
            margin-bottom: 5px;
        }

        .login-header .version {
            color: #666;
            font-size: 0.9rem;
        }

        .login-header p {
            color: #666;
            margin-top: 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }

        .form-input {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1e8ed;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.8);
        }

        .form-input:focus {
            outline: none;
            border-color: #2E8B57;
            background: rgba(255, 255, 255, 1);
            box-shadow: 0 0 0 3px rgba(46, 139, 87, 0.1);
        }

        .form-input.error {
            border-color: #e74c3c;
            background: rgba(231, 76, 60, 0.05);
        }

        .login-button {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #2E8B57 0%, #3CB371 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }

        .login-button:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(46, 139, 87, 0.3);
        }

        .login-button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .message {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .error-message {
            background: rgba(231, 76, 60, 0.1);
            color: #c0392b;
            border: 1px solid rgba(231, 76, 60, 0.2);
        }

        .success-message {
            background: rgba(46, 139, 87, 0.1);
            color: #27ae60;
            border: 1px solid rgba(46, 139, 87, 0.2);
        }

        .system-info {
            margin-top: 30px;
            padding: 20px;
            background: rgba(0, 0, 0, 0.05);
            border-radius: 10px;
            font-size: 0.85em;
        }

        .system-info h4 {
            color: #2E8B57;
            margin-bottom: 10px;
        }

        .system-info ul {
            color: #666;
            line-height: 1.6;
        }

        .system-info ul li {
            margin-bottom: 5px;
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 30px 20px;
                margin: 10px;
                border-radius: 15px;
            }
            
            .login-header h1 {
                font-size: 1.5rem;
            }
        }

        /* Loading-Animation */
        .loading {
            display: none;
            text-align: center;
            color: #666;
            font-style: italic;
            margin-top: 10px;
        }

        .loading::after {
            content: '';
            animation: dots 1.5s steps(5, end) infinite;
        }

        @keyframes dots {
            0%, 20% { content: '.'; }
            40% { content: '..'; }
            60% { content: '...'; }
            80%, 100% { content: ''; }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>🦌 Wildtiermanagement</h1>
            <span class="version">v2.0</span>
            <p>Bitte melden Sie sich an</p>
        </div>

        <?php if ($error_message): ?>
            <div class="message error-message">
                <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <div class="message success-message">
                <?= htmlspecialchars($success_message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" id="loginForm">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">

            <div class="form-group">
                <label for="username">Benutzername oder E-Mail</label>
                <input type="text" 
                       id="username" 
                       name="username" 
                       class="form-input" 
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       required 
                       autocomplete="username"
                       placeholder="admin">
            </div>

            <div class="form-group">
                <label for="password">Passwort</label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       class="form-input" 
                       required 
                       autocomplete="current-password"
                       placeholder="admin123">
            </div>

            <button type="submit" class="login-button" id="loginButton">
                Anmelden
            </button>

            <div class="loading" id="loading">
                Anmeldung wird verarbeitet
            </div>
        </form>

        <div class="system-info">
            <h4>🔒 System-Information</h4>
            <ul>
                <li><strong>Standard-Accounts:</strong></li>
                <li>&nbsp;&nbsp;• Admin: admin / admin123</li>
                <li>&nbsp;&nbsp;• Jäger: jaeger1 / jaeger123</li>
                <li><strong>Status:</strong> Datenbank-Version v2.0</li>
                <li><strong>Hosting:</strong> InfinityFree</li>
            </ul>
        </div>
    </div>

    <script>
        // Login-Form Enhancement
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('loginForm');
            const submitButton = document.getElementById('loginButton');
            const loading = document.getElementById('loading');
            const inputs = document.querySelectorAll('.form-input');

            // Form-Validierung
            form.addEventListener('submit', function(e) {
                let isValid = true;

                inputs.forEach(input => {
                    input.classList.remove('error');
                    if (!input.value.trim()) {
                        input.classList.add('error');
                        isValid = false;
                    }
                });

                if (!isValid) {
                    e.preventDefault();
                    return;
                }

                // Loading-State
                submitButton.disabled = true;
                submitButton.style.display = 'none';
                loading.style.display = 'block';
            });

            // Input-Error beim Tippen entfernen
            inputs.forEach(input => {
                input.addEventListener('input', function() {
                    this.classList.remove('error');
                });
            });

            // Auto-Focus auf erstes leeres Feld
            const firstEmptyInput = Array.from(inputs).find(input => !input.value.trim());
            if (firstEmptyInput) {
                firstEmptyInput.focus();
            }
        });

        // Entwickler-Konsolen-Warnung
        console.log('%c🚨 SICHERHEITSWARNUNG', 'color: red; font-size: 20px; font-weight: bold;');
        console.log('Dies ist eine Browser-Funktion für Entwickler. Fügen Sie hier keinen Code ein, den Ihnen jemand gegeben hat.');
    </script>
</body>
</html>