<?php
/**
 * Gestion des emprunts de la bibliothèque
 * Système de Gestion Scolaire - Tanga
 */

require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/Library.php';
require_once '../classes/Student.php';
require_once '../classes/Teacher.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Vérifier les permissions
if (!hasPermission('library_view')) {
    header('Location: ../dashboard.php?error=permission_denied');
    exit;
}

$library = new Library();
$student = new Student();
$teacher = new Teacher();

// Récupérer les paramètres
$status = $_GET['status'] ?? '';
$borrowerId = $_GET['borrower_id'] ?? '';
$overdueOnly = isset($_GET['overdue_only']);

// Récupérer les données
$loans = [];
$students = [];
$teachers = [];
$overdueLoans = [];

try {
    $filters = [];
    if ($status) $filters['status'] = $status;
    if ($borrowerId) $filters['borrower_id'] = $borrowerId;
    if ($overdueOnly) $filters['overdue_only'] = true;
    
    $loans = $library->getAllLoans($filters);
    $students = $student->getStudents();
    $teachers = $teacher->getTeachers();
    $overdueLoans = $library->getOverdueLoans();
    
} catch (Exception $e) {
    $error = 'Erreur lors du chargement des données: ' . $e->getMessage();
    logMessage('error', $error);
}

// Traitement du formulaire de création d'emprunt
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'create_loan') {
    try {
        $data = [
            'resource_id' => $_POST['resource_id'],
            'borrower_id' => $_POST['borrower_id'],
            'loan_date' => $_POST['loan_date'],
            'due_date' => $_POST['due_date'],
            'notes' => $_POST['notes'] ?: null
        ];
        
        $loanId = $library->createLoan($data);
        
        // Log de l'action
        logMessage('info', "Emprunt créé: Ressource {$data['resource_id']} - Emprunteur {$data['borrower_id']} (ID: $loanId)");
        
        header('Location: loans.php?success=loan_created');
        exit;
        
    } catch (Exception $e) {
        $error = 'Erreur lors de la création de l\'emprunt: ' . $e->getMessage();
        logMessage('error', $error);
    }
}

// Traitement du retour d'emprunt
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'return_loan') {
    try {
        $loanId = $_POST['loan_id'];
        $returnDate = $_POST['return_date'] ?: date('Y-m-d');
        
        $library->returnLoan($loanId, $returnDate);
        
        // Log de l'action
        logMessage('info', "Emprunt retourné: ID $loanId");
        
        header('Location: loans.php?success=loan_returned');
        exit;
        
    } catch (Exception $e) {
        $error = 'Erreur lors du retour de l\'emprunt: ' . $e->getMessage();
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
                        <li class="breadcrumb-item"><a href="resources.php">Bibliothèque</a></li>
                        <li class="breadcrumb-item active">Emprunts</li>
                    </ol>
                </div>
                <h4 class="page-title">Gestion des emprunts</h4>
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
                case 'loan_created':
                    echo 'Emprunt créé avec succès.';
                    break;
                case 'loan_returned':
                    echo 'Emprunt retourné avec succès.';
                    break;
                case 'loan_renewed':
                    echo 'Emprunt renouvelé avec succès.';
                    break;
                default:
                    echo 'Opération effectuée avec succès.';
            }
            ?>
        </div>
    <?php endif; ?>

    <!-- Alertes pour les emprunts en retard -->
    <?php if (!empty($overdueLoans)): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-warning">
                    <div class="card-header bg-warning text-white">
                        <h5 class="card-title mb-0">
                            <i class="mdi mdi-alert-circle"></i> Emprunts en retard (<?= count($overdueLoans) ?>)
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Emprunteur</th>
                                        <th>Ressource</th>
                                        <th>Date de retour</th>
                                        <th>Jours de retard</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($overdueLoans as $loan): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($loan['first_name']) ?> <?= htmlspecialchars($loan['last_name']) ?></strong>
                                                <br><small class="text-muted"><?= htmlspecialchars($loan['email']) ?></small>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($loan['title']) ?></strong>
                                                <br><small class="text-muted">par <?= htmlspecialchars($loan['author']) ?></small>
                                            </td>
                                            <td><?= date('d/m/Y', strtotime($loan['due_date'])) ?></td>
                                            <td>
                                                <span class="badge bg-danger"><?= $loan['days_overdue'] ?> jours</span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="return-loan.php?loan_id=<?= $loan['loan_id'] ?>" 
                                                       class="btn btn-outline-success">
                                                        <i class="mdi mdi-check"></i> Retourner
                                                    </a>
                                                    <a href="renew-loan.php?loan_id=<?= $loan['loan_id'] ?>" 
                                                       class="btn btn-outline-warning">
                                                        <i class="mdi mdi-refresh"></i> Renouveler
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Filtres -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Filtres</h5>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label for="status" class="form-label">Statut</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">Tous les statuts</option>
                                <option value="active" <?= $status == 'active' ? 'selected' : '' ?>>Actif</option>
                                <option value="returned" <?= $status == 'returned' ? 'selected' : '' ?>>Retourné</option>
                                <option value="overdue" <?= $status == 'overdue' ? 'selected' : '' ?>>En retard</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label for="borrower_id" class="form-label">Emprunteur</label>
                            <select class="form-select" id="borrower_id" name="borrower_id">
                                <option value="">Tous les emprunteurs</option>
                                <?php foreach ($students as $s): ?>
                                    <option value="<?= $s['user_id'] ?>" 
                                            <?= $borrowerId == $s['user_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($s['last_name']) ?> <?= htmlspecialchars($s['first_name']) ?>
                                        (Élève)
                                    </option>
                                <?php endforeach; ?>
                                <?php foreach ($teachers as $t): ?>
                                    <option value="<?= $t['user_id'] ?>" 
                                            <?= $borrowerId == $t['user_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($t['last_name']) ?> <?= htmlspecialchars($t['first_name']) ?>
                                        (Enseignant)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="overdue_only" name="overdue_only" 
                                       <?= $overdueOnly ? 'checked' : '' ?>>
                                <label class="form-check-label" for="overdue_only">
                                    En retard seulement
                                </label>
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="mdi mdi-filter"></i> Filtrer
                                </button>
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <a href="loans.php" class="btn btn-outline-secondary">
                                    <i class="mdi mdi-refresh"></i> Réinitialiser
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Nouvel emprunt -->
    <?php if (hasPermission('library_loan')): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Nouvel emprunt</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="needs-validation" novalidate>
                            <input type="hidden" name="action" value="create_loan">
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="resource_id" class="form-label">Ressource <span class="text-danger">*</span></label>
                                        <select class="form-select" id="resource_id" name="resource_id" required>
                                            <option value="">Sélectionner une ressource</option>
                                            <!-- Les options seront chargées via AJAX -->
                                        </select>
                                        <div class="invalid-feedback">
                                            Veuillez sélectionner une ressource.
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="borrower_id" class="form-label">Emprunteur <span class="text-danger">*</span></label>
                                        <select class="form-select" id="borrower_id" name="borrower_id" required>
                                            <option value="">Sélectionner un emprunteur</option>
                                            <optgroup label="Élèves">
                                                <?php foreach ($students as $s): ?>
                                                    <option value="<?= $s['user_id'] ?>">
                                                        <?= htmlspecialchars($s['last_name']) ?> <?= htmlspecialchars($s['first_name']) ?>
                                                        (<?= htmlspecialchars($s['student_number']) ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                            <optgroup label="Enseignants">
                                                <?php foreach ($teachers as $t): ?>
                                                    <option value="<?= $t['user_id'] ?>">
                                                        <?= htmlspecialchars($t['last_name']) ?> <?= htmlspecialchars($t['first_name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        </select>
                                        <div class="invalid-feedback">
                                            Veuillez sélectionner un emprunteur.
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-2">
                                    <div class="mb-3">
                                        <label for="loan_date" class="form-label">Date d'emprunt <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="loan_date" name="loan_date" 
                                               value="<?= htmlspecialchars($_POST['loan_date'] ?? date('Y-m-d')) ?>" required>
                                        <div class="invalid-feedback">
                                            Veuillez sélectionner la date d'emprunt.
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-2">
                                    <div class="mb-3">
                                        <label for="due_date" class="form-label">Date de retour <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="due_date" name="due_date" 
                                               value="<?= htmlspecialchars($_POST['due_date'] ?? date('Y-m-d', strtotime('+14 days'))) ?>" required>
                                        <div class="invalid-feedback">
                                            Veuillez sélectionner la date de retour.
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-10">
                                    <div class="mb-3">
                                        <label for="notes" class="form-label">Notes</label>
                                        <textarea class="form-control" id="notes" name="notes" rows="2" 
                                                  placeholder="Notes sur l'emprunt..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                                    </div>
                                </div>
                                
                                <div class="col-md-2">
                                    <div class="mb-3">
                                        <label class="form-label">&nbsp;</label>
                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="mdi mdi-plus"></i> Créer l'emprunt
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

    <!-- Liste des emprunts -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Emprunts (<?= count($loans) ?>)</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($loans)): ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Numéro</th>
                                        <th>Emprunteur</th>
                                        <th>Ressource</th>
                                        <th>Date emprunt</th>
                                        <th>Date retour</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($loans as $loan): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($loan['loan_number']) ?></strong>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($loan['first_name']) ?> <?= htmlspecialchars($loan['last_name']) ?></strong>
                                                <br><small class="text-muted"><?= htmlspecialchars($loan['email']) ?></small>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($loan['title']) ?></strong>
                                                <br><small class="text-muted">par <?= htmlspecialchars($loan['author']) ?></small>
                                                <br><small class="text-muted"><?= ucfirst($loan['resource_type']) ?></small>
                                            </td>
                                            <td><?= date('d/m/Y', strtotime($loan['loan_date'])) ?></td>
                                            <td>
                                                <?= date('d/m/Y', strtotime($loan['due_date'])) ?>
                                                <?php if ($loan['status'] == 'active' && strtotime($loan['due_date']) < time()): ?>
                                                    <br><span class="badge bg-danger">En retard</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $loan['status'] == 'active' ? 'success' : 'secondary' ?>">
                                                    <?= $loan['status'] == 'active' ? 'Actif' : 'Retourné' ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="view-loan.php?loan_id=<?= $loan['loan_id'] ?>" 
                                                       class="btn btn-outline-primary">
                                                        <i class="mdi mdi-eye"></i>
                                                    </a>
                                                    <?php if ($loan['status'] == 'active'): ?>
                                                        <a href="return-loan.php?loan_id=<?= $loan['loan_id'] ?>" 
                                                           class="btn btn-outline-success">
                                                            <i class="mdi mdi-check"></i>
                                                        </a>
                                                        <a href="renew-loan.php?loan_id=<?= $loan['loan_id'] ?>" 
                                                           class="btn btn-outline-warning">
                                                            <i class="mdi mdi-refresh"></i>
                                                        </a>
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
                            <i class="mdi mdi-book-open-outline text-muted" style="font-size: 4rem;"></i>
                            <h5 class="mt-3">Aucun emprunt trouvé</h5>
                            <p class="text-muted">
                                <?php if ($status || $borrowerId || $overdueOnly): ?>
                                    Aucun emprunt ne correspond aux critères de recherche.
                                <?php else: ?>
                                    Aucun emprunt n'est encore enregistré dans le système.
                                <?php endif; ?>
                            </p>
                            <?php if (hasPermission('library_loan')): ?>
                                <p class="text-muted">Utilisez le formulaire ci-dessus pour créer un nouvel emprunt.</p>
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

// Charger les ressources disponibles
document.addEventListener('DOMContentLoaded', function() {
    fetch('get-available-resources.php')
        .then(response => response.json())
        .then(data => {
            const resourceSelect = document.getElementById('resource_id');
            resourceSelect.innerHTML = '<option value="">Sélectionner une ressource</option>';
            
            data.resources.forEach(resource => {
                const option = document.createElement('option');
                option.value = resource.resource_id;
                option.textContent = `${resource.title} par ${resource.author} (${resource.available_copies} disponibles)`;
                resourceSelect.appendChild(option);
            });
        })
        .catch(error => {
            console.error('Erreur:', error);
        });
});
</script>

<?php include '../includes/footer.php'; ?>
