<?php
/**
 * Mot de passe oublié
 * Système de Gestion Scolaire - Tanga
 */

require_once '../config/config.php';
require_once '../config/database.php';

$error = '';
$success = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Veuillez saisir votre adresse email.';
    } elseif (!isValidEmail($email)) {
        $error = 'Veuillez saisir une adresse email valide.';
    } else {
        try {
            $db = new Database();
            
            // Vérifier si l'email existe
            $stmt = $db->query("
                SELECT user_id, first_name, last_name, email 
                FROM users 
                WHERE email = ? AND status = 'active'
            ", [$email]);
            
            $user = $stmt->fetch();
            
            if ($user) {
                // Générer un token de réinitialisation
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', time() + 3600); // 1 heure
                
                // Stocker le token en base
                $db->query("
                    INSERT INTO user_sessions (session_id, user_id, ip_address, user_agent, expires_at) 
                    VALUES (?, ?, ?, ?, ?)
                ", [$token, $user['user_id'], $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', $expires]);
                
                // Enregistrer l'audit
                $db->query("
                    INSERT INTO user_audit_log (user_id, action, ip_address, user_agent, session_id) 
                    VALUES (?, 'PASSWORD_RESET_REQUEST', ?, ?, ?)
                ", [$user['user_id'], $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', $token]);
                
                // Ici, vous devriez envoyer un email avec le lien de réinitialisation
                // Pour l'instant, on affiche le lien (en développement)
                $resetLink = APP_URL . "/auth/reset-password.php?token=" . $token;
                
                if (ENVIRONMENT === 'development') {
                    $success = "Lien de réinitialisation généré : <a href='$resetLink' target='_blank'>$resetLink</a>";
                } else {
                    $success = "Un lien de réinitialisation a été envoyé à votre adresse email.";
                }
                
                logMessage('info', "Demande de réinitialisation de mot de passe pour l'utilisateur: " . $user['user_id']);
            } else {
                // Pour des raisons de sécurité, on affiche le même message
                $success = "Si cette adresse email existe dans notre système, vous recevrez un lien de réinitialisation.";
            }
        } catch (Exception $e) {
            logMessage('error', 'Erreur réinitialisation mot de passe: ' . $e->getMessage());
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
    <title>Mot de passe oublié - <?php echo APP_NAME; ?></title>
    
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
        
        .forgot-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 1rem 3rem rgba(0, 0, 0, 0.175);
            overflow: hidden;
            max-width: 400px;
            width: 100%;
        }
        
        .forgot-header {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .forgot-header h1 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 300;
        }
        
        .forgot-body {
            padding: 2rem;
        }
        
        .form-floating > .form-control:focus ~ label,
        .form-floating > .form-control:not(:placeholder-shown) ~ label {
            opacity: 0.65;
            transform: scale(0.85) translateY(-0.5rem) translateX(0.15rem);
        }
        
        .btn-forgot {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            border: none;
            padding: 0.75rem 2rem;
            font-weight: 500;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .btn-forgot:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        
        .back-to-login {
            text-align: center;
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="forgot-card">
                    <div class="forgot-header">
                        <i class="bi bi-key" style="font-size: 2rem; margin-bottom: 1rem;"></i>
                        <h1>Mot de passe oublié</h1>
                        <p class="mb-0">Saisissez votre adresse email pour recevoir un lien de réinitialisation.</p>
                    </div>
                    
                    <div class="forgot-body">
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
                                <input type="email" class="form-control" id="email" name="email" 
                                       placeholder="Adresse email" required 
                                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                                <label for="email">
                                    <i class="bi bi-envelope me-2"></i>Adresse email
                                </label>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-forgot">
                                    <i class="bi bi-send me-2"></i>
                                    Envoyer le lien
                                </button>
                            </div>
                        </form>
                        
                        <div class="back-to-login">
                            <a href="login.php" class="text-decoration-none">
                                <i class="bi bi-arrow-left me-1"></i>
                                Retour à la connexion
                            </a>
                        </div>
                    </div>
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
            const email = document.getElementById('email').value.trim();
            
            if (!email) {
                e.preventDefault();
                alert('Veuillez saisir votre adresse email.');
                return;
            }
            
            // Validation email basique
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                alert('Veuillez saisir une adresse email valide.');
                return;
            }
        });
    </script>
</body>
</html>
