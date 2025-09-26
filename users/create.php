<?php
/**
 * Création d'un nouvel utilisateur
 * Système de Gestion Scolaire - Tanga
 */

require_once '../includes/header.php';
require_once '../classes/User.php';
require_once '../classes/Role.php';

// Vérifier les permissions
if (!hasPermission('users.create')) {
    setFlashMessage('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
    redirect('dashboard.php');
}

$userManager = new User();
$roleManager = new Role();

$error = '';
$success = '';

// Récupérer les rôles disponibles
$roles = $roleManager->getAll();

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'username' => sanitizeInput($_POST['username'] ?? ''),
        'email' => sanitizeInput($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'first_name' => sanitizeInput($_POST['first_name'] ?? ''),
        'last_name' => sanitizeInput($_POST['last_name'] ?? ''),
        'middle_name' => sanitizeInput($_POST['middle_name'] ?? ''),
        'phone' => sanitizeInput($_POST['phone'] ?? ''),
        'date_of_birth' => $_POST['date_of_birth'] ?? '',
        'gender' => $_POST['gender'] ?? '',
        'address' => sanitizeInput($_POST['address'] ?? ''),
        'city' => sanitizeInput($_POST['city'] ?? ''),
        'country' => sanitizeInput($_POST['country'] ?? 'République Démocratique du Congo'),
        'postal_code' => sanitizeInput($_POST['postal_code'] ?? ''),
        'status' => $_POST['status'] ?? 'active',
        'roles' => $_POST['roles'] ?? [],
        'primary_role' => $_POST['primary_role'] ?? null
    ];
    
    // Validation
    if (empty($data['username']) || empty($data['email']) || empty($data['password']) || 
        empty($data['first_name']) || empty($data['last_name'])) {
        $error = 'Veuillez remplir tous les champs obligatoires.';
    } elseif (!isValidEmail($data['email'])) {
        $error = 'Veuillez saisir une adresse email valide.';
    } elseif (!isValidPassword($data['password'])) {
        $error = 'Le mot de passe doit contenir au moins ' . PASSWORD_MIN_LENGTH . ' caractères.';
    } elseif ($data['password'] !== ($_POST['confirm_password'] ?? '')) {
        $error = 'Les mots de passe ne correspondent pas.';
    } else {
        try {
            // Vérifier si l'username existe déjà
            $existingUser = $userManager->getAll(['search' => $data['username']]);
            if (!empty($existingUser)) {
                $error = 'Ce nom d\'utilisateur est déjà utilisé.';
            } else {
                // Vérifier si l'email existe déjà
                $existingEmail = $userManager->getAll(['search' => $data['email']]);
                if (!empty($existingEmail)) {
                    $error = 'Cette adresse email est déjà utilisée.';
                } else {
                    $userId = $userManager->create($data);
                    setFlashMessage('success', 'Utilisateur créé avec succès.');
                    redirect('view.php?id=' . $userId);
                }
            }
        } catch (Exception $e) {
            logMessage('error', 'Erreur création utilisateur: ' . $e->getMessage());
            $error = 'Une erreur est survenue lors de la création de l\'utilisateur.';
        }
    }
}

$pageTitle = 'Nouvel Utilisateur';
?>

<div class="page-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col">
                <h1><?php echo $pageTitle; ?></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Tableau de bord</a></li>
                        <li class="breadcrumb-item"><a href="list.php">Utilisateurs</a></li>
                        <li class="breadcrumb-item active">Nouvel utilisateur</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-person-plus"></i> Informations de l'utilisateur
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" novalidate id="userForm">
                        <div class="row">
                            <!-- Informations de connexion -->
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">
                                    <i class="bi bi-key"></i> Informations de connexion
                                </h6>
                                
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="username" name="username" 
                                           placeholder="Nom d'utilisateur" required 
                                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                                    <label for="username">Nom d'utilisateur *</label>
                                </div>
                                
                                <div class="form-floating mb-3">
                                    <input type="email" class="form-control" id="email" name="email" 
                                           placeholder="Adresse email" required 
                                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                                    <label for="email">Adresse email *</label>
                                </div>
                                
                                <div class="form-floating mb-3">
                                    <input type="password" class="form-control" id="password" name="password" 
                                           placeholder="Mot de passe" required>
                                    <label for="password">Mot de passe *</label>
                                </div>
                                
                                <div class="form-floating mb-3">
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                           placeholder="Confirmer le mot de passe" required>
                                    <label for="confirm_password">Confirmer le mot de passe *</label>
                                </div>
                                
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="status" name="status">
                                        <option value="active" <?php echo ($_POST['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Actif</option>
                                        <option value="inactive" <?php echo ($_POST['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactif</option>
                                        <option value="pending" <?php echo ($_POST['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>En attente</option>
                                    </select>
                                    <label for="status">Statut</label>
                                </div>
                            </div>
                            
                            <!-- Informations personnelles -->
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">
                                    <i class="bi bi-person"></i> Informations personnelles
                                </h6>
                                
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="first_name" name="first_name" 
                                           placeholder="Prénom" required 
                                           value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>">
                                    <label for="first_name">Prénom *</label>
                                </div>
                                
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="last_name" name="last_name" 
                                           placeholder="Nom" required 
                                           value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>">
                                    <label for="last_name">Nom *</label>
                                </div>
                                
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="middle_name" name="middle_name" 
                                           placeholder="Nom du milieu" 
                                           value="<?php echo htmlspecialchars($_POST['middle_name'] ?? ''); ?>">
                                    <label for="middle_name">Nom du milieu</label>
                                </div>
                                
                                <div class="form-floating mb-3">
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           placeholder="Téléphone" 
                                           value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                                    <label for="phone">Téléphone</label>
                                </div>
                                
                                <div class="form-floating mb-3">
                                    <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" 
                                           value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? ''); ?>">
                                    <label for="date_of_birth">Date de naissance</label>
                                </div>
                                
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="gender" name="gender">
                                        <option value="">Sélectionner le genre</option>
                                        <option value="M" <?php echo ($_POST['gender'] ?? '') === 'M' ? 'selected' : ''; ?>>Masculin</option>
                                        <option value="F" <?php echo ($_POST['gender'] ?? '') === 'F' ? 'selected' : ''; ?>>Féminin</option>
                                        <option value="O" <?php echo ($_POST['gender'] ?? '') === 'O' ? 'selected' : ''; ?>>Autre</option>
                                    </select>
                                    <label for="gender">Genre</label>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Adresse -->
                        <div class="row">
                            <div class="col-12">
                                <h6 class="text-primary mb-3">
                                    <i class="bi bi-geo-alt"></i> Adresse
                                </h6>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <textarea class="form-control" id="address" name="address" 
                                              placeholder="Adresse" style="height: 100px"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                                    <label for="address">Adresse</label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="city" name="city" 
                                           placeholder="Ville" 
                                           value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>">
                                    <label for="city">Ville</label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="postal_code" name="postal_code" 
                                           placeholder="Code postal" 
                                           value="<?php echo htmlspecialchars($_POST['postal_code'] ?? ''); ?>">
                                    <label for="postal_code">Code postal</label>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Rôles -->
                        <div class="row">
                            <div class="col-12">
                                <h6 class="text-primary mb-3">
                                    <i class="bi bi-shield-check"></i> Rôles et permissions
                                </h6>
                                
                                <div class="row">
                                    <?php foreach ($roles as $role): ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" 
                                                       name="roles[]" value="<?php echo $role['role_id']; ?>" 
                                                       id="role_<?php echo $role['role_id']; ?>"
                                                       <?php echo in_array($role['role_id'], $_POST['roles'] ?? []) ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="role_<?php echo $role['role_id']; ?>">
                                                    <strong><?php echo htmlspecialchars($role['role_name']); ?></strong>
                                                    <?php if ($role['role_description']): ?>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($role['role_description']); ?></small>
                                                    <?php endif; ?>
                                                </label>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="primary_role" name="primary_role">
                                        <option value="">Sélectionner le rôle principal</option>
                                        <?php foreach ($roles as $role): ?>
                                            <option value="<?php echo $role['role_id']; ?>" 
                                                    <?php echo ($_POST['primary_role'] ?? '') === $role['role_id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($role['role_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label for="primary_role">Rôle principal</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-end gap-2">
                            <a href="list.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left"></i> Annuler
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle"></i> Créer l'utilisateur
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="bi bi-info-circle"></i> Informations
                    </h6>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h6>Champs obligatoires</h6>
                        <ul class="mb-0">
                            <li>Nom d'utilisateur</li>
                            <li>Adresse email</li>
                            <li>Mot de passe</li>
                            <li>Prénom</li>
                            <li>Nom</li>
                        </ul>
                    </div>
                    
                    <div class="alert alert-warning">
                        <h6>Statuts</h6>
                        <ul class="mb-0">
                            <li><strong>Actif :</strong> L'utilisateur peut se connecter</li>
                            <li><strong>Inactif :</strong> L'utilisateur ne peut pas se connecter</li>
                            <li><strong>En attente :</strong> En attente d'activation</li>
                        </ul>
                    </div>
                    
                    <div class="alert alert-success">
                        <h6>Rôles</h6>
                        <p class="mb-0">Sélectionnez un ou plusieurs rôles pour l'utilisateur. Le rôle principal détermine l'interface par défaut.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('userForm');
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    
    // Validation en temps réel
    confirmPassword.addEventListener('input', function() {
        if (password.value !== confirmPassword.value) {
            confirmPassword.setCustomValidity('Les mots de passe ne correspondent pas');
        } else {
            confirmPassword.setCustomValidity('');
        }
    });
    
    password.addEventListener('input', function() {
        if (password.value !== confirmPassword.value) {
            confirmPassword.setCustomValidity('Les mots de passe ne correspondent pas');
        } else {
            confirmPassword.setCustomValidity('');
        }
    });
    
    // Validation du formulaire
    form.addEventListener('submit', function(e) {
        if (!form.checkValidity()) {
            e.preventDefault();
            form.classList.add('was-validated');
        }
    });
});
</script>
