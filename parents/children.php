<?php
/**
 * Gestion des enfants d'un parent
 * Système de Gestion Scolaire - Tanga
 */

require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/Parent.php';
require_once '../classes/Student.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Vérifier les permissions
if (!hasPermission('parents_view')) {
    header('Location: ../dashboard.php?error=permission_denied');
    exit;
}

$parent = new Parent();
$student = new Student();

// Récupérer les paramètres
$parentId = $_GET['parent_id'] ?? null;

if (!$parentId) {
    header('Location: list.php?error=missing_parent');
    exit;
}

// Récupérer les données
$parentData = null;
$children = [];
$allStudents = [];

try {
    $parentData = $parent->getParentById($parentId);
    if (!$parentData) {
        throw new Exception('Parent non trouvé.');
    }
    
    $children = $parent->getParentChildren($parentId);
    $allStudents = $student->getStudents();
    
} catch (Exception $e) {
    $error = 'Erreur lors du chargement des données: ' . $e->getMessage();
    logMessage('error', $error);
}

// Traitement de l'association parent-élève
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'associate_student') {
    try {
        $studentId = $_POST['student_id'];
        $relationship = $_POST['relationship'];
        
        $associationId = $parent->associateWithStudent($parentId, $studentId, $relationship);
        
        // Log de l'action
        logMessage('info', "Association parent-élève créée: Parent $parentId - Élève $studentId");
        
        header('Location: children.php?parent_id=' . $parentId . '&success=association_created');
        exit;
        
    } catch (Exception $e) {
        $error = 'Erreur lors de l\'association: ' . $e->getMessage();
        logMessage('error', $error);
    }
}

// Traitement de la suppression d'association
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'remove_association') {
    try {
        $studentId = $_POST['student_id'];
        
        $parent->dissociateFromStudent($parentId, $studentId);
        
        // Log de l'action
        logMessage('info', "Association parent-élève supprimée: Parent $parentId - Élève $studentId");
        
        header('Location: children.php?parent_id=' . $parentId . '&success=association_removed');
        exit;
        
    } catch (Exception $e) {
        $error = 'Erreur lors de la suppression: ' . $e->getMessage();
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
                        <li class="breadcrumb-item active">Enfants de <?= htmlspecialchars($parentData['first_name'] ?? '') ?> <?= htmlspecialchars($parentData['last_name'] ?? '') ?></li>
                    </ol>
                </div>
                <h4 class="page-title">Enfants de <?= htmlspecialchars($parentData['first_name'] ?? '') ?> <?= htmlspecialchars($parentData['last_name'] ?? '') ?></h4>
            </div>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="mdi mdi-alert-circle"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <i class="mdi mdi-check-circle"></i> 
            <?php
            switch ($_GET['success']) {
                case 'association_created':
                    echo 'Association parent-élève créée avec succès.';
                    break;
                case 'association_removed':
                    echo 'Association parent-élève supprimée avec succès.';
                    break;
                default:
                    echo 'Opération effectuée avec succès.';
            }
            ?>
        </div>
    <?php endif; ?>

    <!-- Informations du parent -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Informations du parent</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <strong>Nom:</strong> <?= htmlspecialchars($parentData['first_name']) ?> <?= htmlspecialchars($parentData['last_name']) ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Email:</strong> <?= htmlspecialchars($parentData['email']) ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Téléphone:</strong> <?= htmlspecialchars($parentData['phone'] ?? '-') ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Relation:</strong> <?= ucfirst($parentData['relationship']) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Ajouter un enfant -->
    <?php if (hasPermission('parents_edit')): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Associer un élève</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="needs-validation" novalidate>
                            <input type="hidden" name="action" value="associate_student">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="student_id" class="form-label">Élève <span class="text-danger">*</span></label>
                                        <select class="form-select" id="student_id" name="student_id" required>
                                            <option value="">Sélectionner un élève</option>
                                            <?php 
                                            $associatedStudentIds = array_column($children, 'student_id');
                                            foreach ($allStudents as $s): 
                                                if (!in_array($s['student_id'], $associatedStudentIds)):
                                            ?>
                                                <option value="<?= $s['student_id'] ?>">
                                                    <?= htmlspecialchars($s['last_name']) ?> <?= htmlspecialchars($s['first_name']) ?>
                                                    (<?= htmlspecialchars($s['student_number']) ?>)
                                                </option>
                                            <?php 
                                                endif;
                                            endforeach; 
                                            ?>
                                        </select>
                                        <div class="invalid-feedback">
                                            Veuillez sélectionner un élève.
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="relationship" class="form-label">Relation <span class="text-danger">*</span></label>
                                        <select class="form-select" id="relationship" name="relationship" required>
                                            <option value="">Sélectionner une relation</option>
                                            <option value="parent">Parent</option>
                                            <option value="guardian">Tuteur</option>
                                            <option value="grandparent">Grand-parent</option>
                                            <option value="other">Autre</option>
                                        </select>
                                        <div class="invalid-feedback">
                                            Veuillez sélectionner une relation.
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-2">
                                    <div class="mb-3">
                                        <label class="form-label">&nbsp;</label>
                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="mdi mdi-plus"></i> Associer
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Liste des enfants -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Enfants associés (<?= count($children) ?>)</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($children)): ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Numéro</th>
                                        <th>Nom</th>
                                        <th>Classe</th>
                                        <th>Relation</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($children as $child): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($child['student_number']) ?></strong>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($child['first_name']) ?> <?= htmlspecialchars($child['last_name']) ?></strong>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($child['class_name'] ?? '-') ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?= ucfirst($child['relationship']) ?>
                                                </span>
                                                <?php if ($child['is_primary']): ?>
                                                    <br><small class="text-muted">Principal</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $child['student_active'] ? 'success' : 'danger' ?>">
                                                    <?= $child['student_active'] ? 'Actif' : 'Inactif' ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="../students/view.php?student_id=<?= $child['student_id'] ?>" 
                                                       class="btn btn-outline-primary">
                                                        <i class="mdi mdi-eye"></i>
                                                    </a>
                                                    <a href="../students/grades.php?student_id=<?= $child['student_id'] ?>" 
                                                       class="btn btn-outline-info">
                                                        <i class="mdi mdi-school"></i>
                                                    </a>
                                                    <a href="../students/payments.php?student_id=<?= $child['student_id'] ?>" 
                                                       class="btn btn-outline-success">
                                                        <i class="mdi mdi-credit-card"></i>
                                                    </a>
                                                    <?php if (hasPermission('parents_edit')): ?>
                                                        <form method="POST" style="display: inline;" 
                                                              onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette association ?')">
                                                            <input type="hidden" name="action" value="remove_association">
                                                            <input type="hidden" name="student_id" value="<?= $child['student_id'] ?>">
                                                            <button type="submit" class="btn btn-outline-danger">
                                                                <i class="mdi mdi-delete"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="mdi mdi-account-group-outline text-muted" style="font-size: 4rem;"></i>
                            <h5 class="mt-3">Aucun enfant associé</h5>
                            <p class="text-muted">Ce parent n'a pas encore d'enfants associés dans le système.</p>
                            <?php if (hasPermission('parents_edit')): ?>
                                <p class="text-muted">Utilisez le formulaire ci-dessus pour associer des élèves.</p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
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
</script>

<?php include '../includes/footer.php'; ?>
