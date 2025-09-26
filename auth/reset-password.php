<?php
/**
 * Réinitialisation du mot de passe
 * Système de Gestion Scolaire - Tanga
 */

require_once '../config/config.php';
require_once '../config/database.php';

$error = '';
$success = '';
$token = $_GET['token'] ?? '';

// Vérifier le token
if (empty($token)) {
    $error = 'Token de réinitialisation invalide.';
} else {
    try {
        $db = new Database();
        
        // Vérifier si le token existe et est valide
        $stmt = $db->query("
            SELECT us.user_id, u.first_name, u.last_name, u.email 
            FROM user_sessions us
            JOIN users u ON us.user_id = u.user_id
            WHERE us.session_id = ? AND us.expires_at > NOW() AND u.status = 'active'
        ", [$token]);
        
        $user = $stmt->fetch();
        
        if (!$user) {
            $error = 'Token de réinitialisation invalide ou expiré.';
        }
    } catch (Exception $e) {
        logMessage('error', 'Erreur vérification token: ' . $e->getMessage());
        $error = 'Une erreur est survenue. Veuillez réessayer.';
    }
}

// Traitement du formulaire de réinitialisation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($newPassword) || empty($confirmPassword)) {
        $error = 'Veuillez remplir tous les champs.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Les mots de passe ne correspondent pas.';
    } elseif (!isValidPassword($newPassword)) {
        $error = 'Le mot de passe doit contenir au moins ' . PASSWORD_MIN_LENGTH . ' caractères.';
    } else {
        try {
            $db = new Database();
            
            // Mettre à jour le mot de passe
            $newPasswordHash = hashPassword($newPassword);
            
            $db->query("
                UPDATE users 
                SET password_hash = ?, must_change_password = FALSE, password_changed_at = NOW() 
                WHERE user_id = ?
            ", [$newPasswordHash, $user['user_id']]);
            
            // Supprimer le token de réinitialisation
            $db->query("
                DELETE FROM user_sessions 
                WHERE session_id = ? AND user_id = ?
            ", [$token, $user['user_id']]);
            
            // Enregistrer l'audit
            $db->query("
                INSERT INTO user_audit_log (user_id, action, ip_address, user_agent, session_id) 
                VALUES (?, 'PASSWORD_RESET', ?, ?, ?)
            ", [
                $user['user_id'],
                $_SERVER['REMOTE_ADDR'] ?? '',
                $_SERVER['HTTP_USER_AGENT'] ?? '',
                $token
            ]);
            
            $success = 'Votre mot de passe a été réinitialisé avec succès. Vous pouvez maintenant vous connecter.';
            $token = ''; // Masquer le formulaire
            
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
    <title>Réinitialisation du mot de passe - <?php echo APP_NAME; ?></title>
    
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
        
        .reset-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 1rem 3rem rgba(0, 0, 0, 0.175);
            overflow: hidden;
            max-width: 500px;
            width: 100%;
        }
        
        .reset-header {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .reset-header h1 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 300;
        }
        
        .reset-body {
            padding: 2rem;
        }
        
        .form-floating > .form-control:focus ~ label,
        .form-floating > .form-control:not(:placeholder-shown) ~ label {
            opacity: 0.65;
            transform: scale(0.85) translateY(-0.5rem) translateX(0.15rem);
        }
        
        .btn-reset {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            border: none;
            padding: 0.75rem 2rem;
            font-weight: 500;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        
        .password-strength {
            height: 4px;
            background: #e9ecef;
            border-radius: 2px;
            margin-top: 0.5rem;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            transition: all 0.3s ease;
            border-radius: 2px;
        }
        
        .strength-weak { background: #dc3545; width: 25%; }
        .strength-fair { background: #ffc107; width: 50%; }
        .strength-good { background: #17a2b8; width: 75%; }
        .strength-strong { background: #28a745; width: 100%; }
        
        .password-requirements {
            font-size: 0.875rem;
            color: #6c757d;
        }
        
        .requirement {
            display: flex;
            align-items: center;
            margin: 0.25rem 0;
        }
        
        .requirement.met {
            color: #28a745;
        }
        
        .requirement.not-met {
            color: #dc3545;
        }
        
        .success-message {
            text-align: center;
            padding: 2rem;
        }
        
        .success-message i {
            font-size: 3rem;
            color: #28a745;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="reset-card">
                    <?php if ($success): ?>
                        <div class="success-message">
                            <i class="bi bi-check-circle-fill"></i>
                            <h3>Succès !</h3>
                            <p><?php echo $success; ?></p>
                            <a href="login.php" class="btn btn-primary btn-reset">
                                <i class="bi bi-box-arrow-in-right me-2"></i>
                                Se connecter
                            </a>
                        </div>
                    <?php elseif ($error): ?>
                        <div class="reset-header">
                            <i class="bi bi-exclamation-triangle" style="font-size: 2rem; margin-bottom: 1rem;"></i>
                            <h1>Erreur</h1>
                        </div>
                        <div class="reset-body">
                            <div class="alert alert-danger" role="alert">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                <?php echo $error; ?>
                            </div>
                            <div class="text-center">
                                <a href="forgot-password.php" class="btn btn-outline-primary">
                                    <i class="bi bi-arrow-left me-2"></i>
                                    Demander un nouveau lien
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="reset-header">
                            <i class="bi bi-shield-check" style="font-size: 2rem; margin-bottom: 1rem;"></i>
                            <h1>Nouveau mot de passe</h1>
                            <p class="mb-0">Bonjour <?php echo htmlspecialchars($user['first_name']); ?>, veuillez saisir votre nouveau mot de passe.</p>
                        </div>
                        
                        <div class="reset-body">
                            <form method="POST" novalidate id="resetForm">
                                <div class="form-floating mb-3">
                                    <input type="password" class="form-control" id="new_password" name="new_password" 
                                           placeholder="Nouveau mot de passe" required>
                                    <label for="new_password">
                                        <i class="bi bi-key me-2"></i>Nouveau mot de passe
                                    </label>
                                    <div class="password-strength">
                                        <div class="password-strength-bar" id="strengthBar"></div>
                                    </div>
                                </div>
                                
                                <div class="form-floating mb-3">
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                           placeholder="Confirmer le mot de passe" required>
                                    <label for="confirm_password">
                                        <i class="bi bi-key-fill me-2"></i>Confirmer le mot de passe
                                    </label>
                                </div>
                                
                                <div class="password-requirements">
                                    <h6>Exigences du mot de passe :</h6>
                                    <div class="requirement" id="req-length">
                                        <i class="bi bi-circle me-2"></i>
                                        Au moins <?php echo PASSWORD_MIN_LENGTH; ?> caractères
                                    </div>
                                    <div class="requirement" id="req-match">
                                        <i class="bi bi-circle me-2"></i>
                                        Les mots de passe correspondent
                                    </div>
                                </div>
                                
                                <div class="d-grid mt-4">
                                    <button type="submit" class="btn btn-primary btn-reset">
                                        <i class="bi bi-check-circle me-2"></i>
                                        Réinitialiser le mot de passe
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <?php if (!$success && !$error): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const newPassword = document.getElementById('new_password');
            const confirmPassword = document.getElementById('confirm_password');
            const strengthBar = document.getElementById('strengthBar');
            const form = document.getElementById('resetForm');
            
            // Vérification de la force du mot de passe
            newPassword.addEventListener('input', function() {
                const password = this.value;
                const strength = calculatePasswordStrength(password);
                
                strengthBar.className = 'password-strength-bar';
                if (password.length > 0) {
                    if (strength < 25) {
                        strengthBar.classList.add('strength-weak');
                    } else if (strength < 50) {
                        strengthBar.classList.add('strength-fair');
                    } else if (strength < 75) {
                        strengthBar.classList.add('strength-good');
                    } else {
                        strengthBar.classList.add('strength-strong');
                    }
                }
                
                updateRequirements();
            });
            
            confirmPassword.addEventListener('input', updateRequirements);
            
            function calculatePasswordStrength(password) {
                let strength = 0;
                
                if (password.length >= <?php echo PASSWORD_MIN_LENGTH; ?>) strength += 25;
                if (password.length >= 12) strength += 25;
                if (/[a-z]/.test(password)) strength += 10;
                if (/[A-Z]/.test(password)) strength += 10;
                if (/[0-9]/.test(password)) strength += 10;
                if (/[^A-Za-z0-9]/.test(password)) strength += 20;
                
                return Math.min(strength, 100);
            }
            
            function updateRequirements() {
                const newPass = newPassword.value;
                const confirmPass = confirmPassword.value;
                
                // Longueur
                const reqLength = document.getElementById('req-length');
                if (newPass.length >= <?php echo PASSWORD_MIN_LENGTH; ?>) {
                    reqLength.classList.remove('not-met');
                    reqLength.classList.add('met');
                    reqLength.querySelector('i').className = 'bi bi-check-circle-fill me-2';
                } else {
                    reqLength.classList.remove('met');
                    reqLength.classList.add('not-met');
                    reqLength.querySelector('i').className = 'bi bi-circle me-2';
                }
                
                // Correspondance
                const reqMatch = document.getElementById('req-match');
                if (newPass && confirmPass && newPass === confirmPass) {
                    reqMatch.classList.remove('not-met');
                    reqMatch.classList.add('met');
                    reqMatch.querySelector('i').className = 'bi bi-check-circle-fill me-2';
                } else {
                    reqMatch.classList.remove('met');
                    reqMatch.classList.add('not-met');
                    reqMatch.querySelector('i').className = 'bi bi-circle me-2';
                }
            }
            
            // Validation du formulaire
            form.addEventListener('submit', function(e) {
                const newPass = newPassword.value;
                const confirmPass = confirmPassword.value;
                
                if (!newPass || !confirmPass) {
                    e.preventDefault();
                    alert('Veuillez remplir tous les champs.');
                    return;
                }
                
                if (newPass !== confirmPass) {
                    e.preventDefault();
                    alert('Les mots de passe ne correspondent pas.');
                    return;
                }
                
                if (newPass.length < <?php echo PASSWORD_MIN_LENGTH; ?>) {
                    e.preventDefault();
                    alert('Le mot de passe doit contenir au moins <?php echo PASSWORD_MIN_LENGTH; ?> caractères.');
                    return;
                }
            });
        });
    </script>
    <?php endif; ?>
</body>
</html>
