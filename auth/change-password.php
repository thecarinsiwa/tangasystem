<?php
/**
 * Changement de mot de passe obligatoire
 * Système de Gestion Scolaire - Tanga
 */

require_once '../config/config.php';
require_once '../config/database.php';

// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    redirect('login.php');
}

// Vérifier si le changement de mot de passe est requis
if (!isset($_SESSION['must_change_password']) || !$_SESSION['must_change_password']) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $error = 'Veuillez remplir tous les champs.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Les mots de passe ne correspondent pas.';
    } elseif (!isValidPassword($newPassword)) {
        $error = 'Le mot de passe doit contenir au moins ' . PASSWORD_MIN_LENGTH . ' caractères.';
    } elseif ($currentPassword === $newPassword) {
        $error = 'Le nouveau mot de passe doit être différent de l\'ancien.';
    } else {
        try {
            $db = new Database();
            
            // Vérifier le mot de passe actuel
            $stmt = $db->query("
                SELECT password_hash FROM users WHERE user_id = ?
            ", [$_SESSION['user_id']]);
            
            $user = $stmt->fetch();
            
            if ($user && verifyPassword($currentPassword, $user['password_hash'])) {
                // Mettre à jour le mot de passe
                $newPasswordHash = hashPassword($newPassword);
                
                $db->query("
                    UPDATE users 
                    SET password_hash = ?, must_change_password = FALSE, password_changed_at = NOW() 
                    WHERE user_id = ?
                ", [$newPasswordHash, $_SESSION['user_id']]);
                
                // Enregistrer l'audit
                $db->query("
                    INSERT INTO user_audit_log (user_id, action, ip_address, user_agent, session_id) 
                    VALUES (?, 'PASSWORD_CHANGE', ?, ?, ?)
                ", [
                    $_SESSION['user_id'],
                    $_SERVER['REMOTE_ADDR'] ?? '',
                    $_SERVER['HTTP_USER_AGENT'] ?? '',
                    session_id()
                ]);
                
                // Mettre à jour la session
                $_SESSION['must_change_password'] = false;
                
                setFlashMessage('success', 'Votre mot de passe a été modifié avec succès.');
                redirect('dashboard.php');
            } else {
                $error = 'Mot de passe actuel incorrect.';
            }
        } catch (Exception $e) {
            logMessage('error', 'Erreur changement mot de passe: ' . $e->getMessage());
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
    <title>Changement de mot de passe - <?php echo APP_NAME; ?></title>
    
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
        
        .password-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 1rem 3rem rgba(0, 0, 0, 0.175);
            overflow: hidden;
            max-width: 500px;
            width: 100%;
        }
        
        .password-header {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .password-header h1 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 300;
        }
        
        .password-body {
            padding: 2rem;
        }
        
        .form-floating > .form-control:focus ~ label,
        .form-floating > .form-control:not(:placeholder-shown) ~ label {
            opacity: 0.65;
            transform: scale(0.85) translateY(-0.5rem) translateX(0.15rem);
        }
        
        .btn-change {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            border: none;
            padding: 0.75rem 2rem;
            font-weight: 500;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .btn-change:hover {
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
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="password-card">
                    <div class="password-header">
                        <i class="bi bi-shield-lock" style="font-size: 2rem; margin-bottom: 1rem;"></i>
                        <h1>Changement de mot de passe obligatoire</h1>
                        <p class="mb-0">Pour des raisons de sécurité, vous devez changer votre mot de passe.</p>
                    </div>
                    
                    <div class="password-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" novalidate id="passwordForm">
                            <div class="form-floating mb-3">
                                <input type="password" class="form-control" id="current_password" name="current_password" 
                                       placeholder="Mot de passe actuel" required>
                                <label for="current_password">
                                    <i class="bi bi-lock me-2"></i>Mot de passe actuel
                                </label>
                            </div>
                            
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
                                <div class="requirement" id="req-different">
                                    <i class="bi bi-circle me-2"></i>
                                    Différent du mot de passe actuel
                                </div>
                            </div>
                            
                            <div class="d-grid mt-4">
                                <button type="submit" class="btn btn-primary btn-change">
                                    <i class="bi bi-check-circle me-2"></i>
                                    Changer le mot de passe
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const newPassword = document.getElementById('new_password');
            const confirmPassword = document.getElementById('confirm_password');
            const currentPassword = document.getElementById('current_password');
            const strengthBar = document.getElementById('strengthBar');
            const form = document.getElementById('passwordForm');
            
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
            currentPassword.addEventListener('input', updateRequirements);
            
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
                const currentPass = currentPassword.value;
                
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
                
                // Différent
                const reqDifferent = document.getElementById('req-different');
                if (newPass && currentPass && newPass !== currentPass) {
                    reqDifferent.classList.remove('not-met');
                    reqDifferent.classList.add('met');
                    reqDifferent.querySelector('i').className = 'bi bi-check-circle-fill me-2';
                } else {
                    reqDifferent.classList.remove('met');
                    reqDifferent.classList.add('not-met');
                    reqDifferent.querySelector('i').className = 'bi bi-circle me-2';
                }
            }
            
            // Validation du formulaire
            form.addEventListener('submit', function(e) {
                const newPass = newPassword.value;
                const confirmPass = confirmPassword.value;
                const currentPass = currentPassword.value;
                
                if (!currentPass || !newPass || !confirmPass) {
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
                
                if (newPass === currentPass) {
                    e.preventDefault();
                    alert('Le nouveau mot de passe doit être différent de l\'ancien.');
                    return;
                }
            });
        });
    </script>
</body>
</html>
