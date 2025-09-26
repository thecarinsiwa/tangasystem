<?php
/**
 * Page de connexion
 * Système de Gestion Scolaire - Tanga
 */

require_once '../config/config.php';
require_once '../config/database.php';

// Rediriger si déjà connecté
if (isset($_SESSION['user_id'])) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($username) || empty($password)) {
        $error = 'Veuillez remplir tous les champs.';
    } else {
        try {
            $db = new Database();
            
            // Vérifier les tentatives de connexion
            $stmt = $db->query("
                SELECT login_attempts, locked_until 
                FROM users 
                WHERE username = ? OR email = ?
            ", [$username, $username]);
            
            $user = $stmt->fetch();
            
            if ($user) {
                // Vérifier si le compte est verrouillé
                if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
                    $error = 'Compte temporairement verrouillé. Veuillez réessayer plus tard.';
                } else {
                    // Vérifier le mot de passe
                    $stmt = $db->query("
                        SELECT user_id, username, email, password_hash, first_name, last_name, 
                               status, login_attempts, must_change_password
                        FROM users 
                        WHERE (username = ? OR email = ?) AND status = 'active'
                    ", [$username, $username]);
                    
                    $user = $stmt->fetch();
                    
                    if ($user && verifyPassword($password, $user['password_hash'])) {
                        // Connexion réussie
                        session_regenerate_id(true);
                        
                        $_SESSION['user_id'] = $user['user_id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['email'] = $user['email'];
                        $_SESSION['first_name'] = $user['first_name'];
                        $_SESSION['last_name'] = $user['last_name'];
                        $_SESSION['must_change_password'] = $user['must_change_password'];
                        $_SESSION['login_time'] = time();
                        
                        // Réinitialiser les tentatives de connexion
                        $db->query("
                            UPDATE users 
                            SET login_attempts = 0, locked_until = NULL, last_login = NOW() 
                            WHERE user_id = ?
                        ", [$user['user_id']]);
                        
                        // Enregistrer la session
                        $sessionId = session_id();
                        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
                        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                        $expiresAt = date('Y-m-d H:i:s', time() + SESSION_LIFETIME);
                        
                        $db->query("
                            INSERT INTO user_sessions (session_id, user_id, ip_address, user_agent, expires_at) 
                            VALUES (?, ?, ?, ?, ?)
                        ", [$sessionId, $user['user_id'], $ipAddress, $userAgent, $expiresAt]);
                        
                        // Enregistrer l'audit
                        $db->query("
                            INSERT INTO user_audit_log (user_id, action, ip_address, user_agent, session_id) 
                            VALUES (?, 'LOGIN', ?, ?, ?)
                        ", [$user['user_id'], $ipAddress, $userAgent, $sessionId]);
                        
                        // Cookie de mémorisation
                        if ($remember) {
                            $token = bin2hex(random_bytes(32));
                            $expires = time() + (30 * 24 * 60 * 60); // 30 jours
                            setcookie('remember_token', $token, $expires, '/', '', false, true);
                            
                            // Stocker le token en base
                            $db->query("
                                INSERT INTO user_sessions (session_id, user_id, ip_address, user_agent, expires_at) 
                                VALUES (?, ?, ?, ?, ?)
                            ", [$token, $user['user_id'], $ipAddress, $userAgent, date('Y-m-d H:i:s', $expires)]);
                        }
                        
                        // Redirection selon le statut
                        if ($user['must_change_password']) {
                            redirect('auth/change-password.php');
                        } else {
                            redirect('dashboard.php');
                        }
                    } else {
                        // Échec de connexion
                        $attempts = $user['login_attempts'] + 1;
                        $lockedUntil = null;
                        
                        if ($attempts >= MAX_LOGIN_ATTEMPTS) {
                            $lockedUntil = date('Y-m-d H:i:s', time() + LOCKOUT_TIME);
                        }
                        
                        $db->query("
                            UPDATE users 
                            SET login_attempts = ?, locked_until = ? 
                            WHERE user_id = ?
                        ", [$attempts, $lockedUntil, $user['user_id']]);
                        
                        $error = 'Nom d\'utilisateur ou mot de passe incorrect.';
                    }
                }
            } else {
                $error = 'Nom d\'utilisateur ou mot de passe incorrect.';
            }
        } catch (Exception $e) {
            logMessage('error', 'Erreur de connexion: ' . $e->getMessage());
            $error = 'Une erreur est survenue. Veuillez réessayer.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - <?php echo APP_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 1rem 3rem rgba(0, 0, 0, 0.175);
            overflow: hidden;
            max-width: 400px;
            width: 100%;
        }
        
        .login-header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .login-header h1 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 300;
        }
        
        .login-header p {
            margin: 0.5rem 0 0 0;
            opacity: 0.9;
        }
        
        .login-body {
            padding: 2rem;
        }
        
        .form-floating > .form-control:focus ~ label,
        .form-floating > .form-control:not(:placeholder-shown) ~ label {
            opacity: 0.65;
            transform: scale(0.85) translateY(-0.5rem) translateX(0.15rem);
        }
        
        .btn-login {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            border: none;
            padding: 0.75rem 2rem;
            font-weight: 500;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        
        .school-logo {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="login-card">
                    <div class="login-header">
                        <div class="school-logo">
                            <i class="bi bi-mortarboard"></i>
                        </div>
                        <h1><?php echo SCHOOL_NAME; ?></h1>
                        <p>Système de Gestion Scolaire</p>
                    </div>
                    
                    <div class="login-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="bi bi-check-circle me-2"></i>
                                <?php echo $success; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" novalidate>
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" id="username" name="username" 
                                       placeholder="Nom d'utilisateur ou email" required 
                                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                                <label for="username">
                                    <i class="bi bi-person me-2"></i>Nom d'utilisateur ou email
                                </label>
                            </div>
                            
                            <div class="form-floating mb-3">
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="Mot de passe" required>
                                <label for="password">
                                    <i class="bi bi-lock me-2"></i>Mot de passe
                                </label>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="remember" name="remember">
                                <label class="form-check-label" for="remember">
                                    Se souvenir de moi
                                </label>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-login">
                                    <i class="bi bi-box-arrow-in-right me-2"></i>
                                    Se connecter
                                </button>
                            </div>
                        </form>
                        
                        <div class="text-center mt-4">
                            <a href="forgot-password.php" class="text-decoration-none">
                                <i class="bi bi-question-circle me-1"></i>
                                Mot de passe oublié ?
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="text-center mt-4">
                    <small class="text-white-50">
                        &copy; <?php echo date('Y'); ?> <?php echo SCHOOL_NAME; ?>. Tous droits réservés.
                    </small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Auto-hide des alertes
        setTimeout(function() {
            $('.alert').fadeOut('slow');
        }, 5000);
        
        // Validation du formulaire
        document.querySelector('form').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;
            
            if (!username || !password) {
                e.preventDefault();
                alert('Veuillez remplir tous les champs.');
                return;
            }
        });
    </script>
</body>
</html>
