<?php
/**
 * Créer un parent
 * Système de Gestion Scolaire - Tanga
 */

require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/Parent.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Vérifier les permissions
if (!hasPermission('parents_create')) {
    header('Location: ../dashboard.php?error=permission_denied');
    exit;
}

$parent = new Parent();

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $data = [
            'username' => $_POST['username'],
            'email' => $_POST['email'],
            'password' => $_POST['password'],
            'first_name' => $_POST['first_name'],
            'last_name' => $_POST['last_name'],
            'phone' => $_POST['phone'] ?: null,
            'relationship' => $_POST['relationship'],
            'occupation' => $_POST['occupation'] ?: null,
            'workplace' => $_POST['workplace'] ?: null,
            'address' => $_POST['address'] ?: null,
            'emergency_contact' => $_POST['emergency_contact'] ?: null,
            'emergency_phone' => $_POST['emergency_phone'] ?: null,
            'notes' => $_POST['notes'] ?: null,
            'role_id' => 'parent',
            'is_active' => true
        ];
        
        $parentId = $parent->createParent($data);
        
        // Log de l'action
        logMessage('info', "Parent créé: {$data['first_name']} {$data['last_name']} (ID: $parentId)");
        
        header('Location: list.php?success=parent_created');
        exit;
        
    } catch (Exception $e) {
        $error = 'Erreur lors de la création du parent: ' . $e->getMessage();
        logMessage('error', $error);
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="../dashboard.php">Tableau de bord</a></li>
                        <li class="breadcrumb-item"><a href="list.php">Gestion des parents</a></li>
                        <li class="breadcrumb-item active">Nouveau parent</li>
                    </ol>
                </div>
                <h4 class="page-title">Nouveau parent</h4>
            </div>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="mdi mdi-alert-circle"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Informations du parent</h5>
                </div>
                <div class="card-body">
                    <form method="POST" class="needs-validation" novalidate>
                        <!-- Informations de connexion -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-muted">Informations de connexion</h6>
                                <hr>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="username" class="form-label">Nom d'utilisateur <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="username" name="username" 
                                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                                    <div class="invalid-feedback">
                                        Veuillez saisir le nom d'utilisateur.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                                    <div class="invalid-feedback">
                                        Veuillez saisir une adresse email valide.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="password" class="form-label">Mot de passe <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" id="password" name="password" 
                                           minlength="6" required>
                                    <div class="invalid-feedback">
                                        Le mot de passe doit contenir au moins 6 caractères.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirmer le mot de passe <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                           minlength="6" required>
                                    <div class="invalid-feedback">
                                        Les mots de passe ne correspondent pas.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Informations personnelles -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-muted">Informations personnelles</h6>
                                <hr>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="first_name" class="form-label">Prénom <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="first_name" name="first_name" 
                                           value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" required>
                                    <div class="invalid-feedback">
                                        Veuillez saisir le prénom.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="last_name" class="form-label">Nom <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="last_name" name="last_name" 
                                           value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" required>
                                    <div class="invalid-feedback">
                                        Veuillez saisir le nom.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Téléphone</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" 
                                           placeholder="Ex: +243 123 456 789">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="relationship" class="form-label">Relation avec l'élève <span class="text-danger">*</span></label>
                                    <select class="form-select" id="relationship" name="relationship" required>
                                        <option value="">Sélectionner une relation</option>
                                        <option value="parent" <?= ($_POST['relationship'] ?? '') == 'parent' ? 'selected' : '' ?>>Parent</option>
                                        <option value="guardian" <?= ($_POST['relationship'] ?? '') == 'guardian' ? 'selected' : '' ?>>Tuteur</option>
                                        <option value="grandparent" <?= ($_POST['relationship'] ?? '') == 'grandparent' ? 'selected' : '' ?>>Grand-parent</option>
                                        <option value="other" <?= ($_POST['relationship'] ?? '') == 'other' ? 'selected' : '' ?>>Autre</option>
                                    </select>
                                    <div class="invalid-feedback">
                                        Veuillez sélectionner une relation.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Informations professionnelles -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-muted">Informations professionnelles</h6>
                                <hr>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="occupation" class="form-label">Profession</label>
                                    <input type="text" class="form-control" id="occupation" name="occupation" 
                                           value="<?= htmlspecialchars($_POST['occupation'] ?? '') ?>" 
                                           placeholder="Ex: Enseignant, Médecin, Commerçant...">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="workplace" class="form-label">Lieu de travail</label>
                                    <input type="text" class="form-control" id="workplace" name="workplace" 
                                           value="<?= htmlspecialchars($_POST['workplace'] ?? '') ?>" 
                                           placeholder="Ex: Hôpital Général, École Primaire...">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="address" class="form-label">Adresse</label>
                                    <textarea class="form-control" id="address" name="address" rows="2" 
                                              placeholder="Adresse complète du parent..."><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Contact d'urgence -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-muted">Contact d'urgence</h6>
                                <hr>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="emergency_contact" class="form-label">Contact d'urgence</label>
                                    <input type="text" class="form-control" id="emergency_contact" name="emergency_contact" 
                                           value="<?= htmlspecialchars($_POST['emergency_contact'] ?? '') ?>" 
                                           placeholder="Nom du contact d'urgence">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="emergency_phone" class="form-label">Téléphone d'urgence</label>
                                    <input type="tel" class="form-control" id="emergency_phone" name="emergency_phone" 
                                           value="<?= htmlspecialchars($_POST['emergency_phone'] ?? '') ?>" 
                                           placeholder="Ex: +243 987 654 321">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Notes -->
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="notes" class="form-label">Notes</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="3" 
                                              placeholder="Notes additionnelles sur le parent..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="list.php" class="btn btn-secondary">
                                        <i class="mdi mdi-arrow-left"></i> Annuler
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="mdi mdi-check"></i> Créer le parent
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Validation du formulaire
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();

// Validation de la confirmation du mot de passe
document.getElementById('confirm_password').addEventListener('input', function() {
    const password = document.getElementById('password').value;
    const confirmPassword = this.value;
    
    if (password !== confirmPassword) {
        this.setCustomValidity('Les mots de passe ne correspondent pas.');
    } else {
        this.setCustomValidity('');
    }
});

// Validation du mot de passe
document.getElementById('password').addEventListener('input', function() {
    const confirmPassword = document.getElementById('confirm_password');
    
    if (confirmPassword.value && this.value !== confirmPassword.value) {
        confirmPassword.setCustomValidity('Les mots de passe ne correspondent pas.');
    } else {
        confirmPassword.setCustomValidity('');
    }
});
</script>

<?php include '../includes/footer.php'; ?>
