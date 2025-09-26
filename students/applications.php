<?php
/**
 * Gestion des candidatures d'élèves
 * Système de Gestion Scolaire - Tanga
 */

require_once '../includes/header.php';
require_once '../classes/Student.php';
require_once '../classes/AcademicYear.php';

// Vérifier les permissions
if (!hasPermission('students.applications')) {
    setFlashMessage('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
    redirect('dashboard.php');
}

$studentManager = new Student();
$academicYearManager = new AcademicYear();

// Actions
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? '';

if ($action === 'process' && $id) {
    $processAction = $_POST['action'] ?? '';
    $notes = sanitizeInput($_POST['notes'] ?? '');
    
    if ($processAction === 'accept' || $processAction === 'reject') {
        try {
            $result = $studentManager->processApplication($id, $processAction, $notes);
            
            if ($processAction === 'accept') {
                setFlashMessage('success', 'Candidature acceptée. L\'élève a été créé avec succès.');
            } else {
                setFlashMessage('success', 'Candidature rejetée.');
            }
        } catch (Exception $e) {
            logMessage('error', 'Erreur traitement candidature: ' . $e->getMessage());
            setFlashMessage('error', 'Erreur lors du traitement de la candidature.');
        }
    }
    redirect('applications.php');
}

// Récupérer l'année académique active
$currentYear = $academicYearManager->getCurrent();

// Filtres
$filters = [
    'academic_year_id' => $_GET['academic_year_id'] ?? ($currentYear['academic_year_id'] ?? ''),
    'status' => $_GET['status'] ?? '',
    'search' => $_GET['search'] ?? ''
];

// Récupérer les candidatures
$applications = $studentManager->getApplications($filters);

// Récupérer les années académiques pour les filtres
$academicYears = $academicYearManager->getAll();

$pageTitle = 'Candidatures d\'Élèves';
?>

<div class="page-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col">
                <h1><?php echo $pageTitle; ?></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Tableau de bord</a></li>
                        <li class="breadcrumb-item"><a href="list.php">Élèves</a></li>
                        <li class="breadcrumb-item active">Candidatures</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <!-- Filtres et actions -->
    <div class="row mb-4">
        <div class="col-md-8">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <select name="academic_year_id" class="form-select">
                        <option value="">Toutes les années</option>
                        <?php foreach ($academicYears as $year): ?>
                            <option value="<?php echo $year['academic_year_id']; ?>" 
                                    <?php echo $filters['academic_year_id'] === $year['academic_year_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($year['year_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">Tous les statuts</option>
                        <option value="submitted" <?php echo $filters['status'] === 'submitted' ? 'selected' : ''; ?>>Soumise</option>
                        <option value="under_review" <?php echo $filters['status'] === 'under_review' ? 'selected' : ''; ?>>En cours</option>
                        <option value="accepted" <?php echo $filters['status'] === 'accepted' ? 'selected' : ''; ?>>Acceptée</option>
                        <option value="rejected" <?php echo $filters['status'] === 'rejected' ? 'selected' : ''; ?>>Rejetée</option>
                        <option value="waitlisted" <?php echo $filters['status'] === 'waitlisted' ? 'selected' : ''; ?>>Liste d'attente</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" 
                           placeholder="Rechercher par nom, numéro..." 
                           value="<?php echo htmlspecialchars($filters['search']); ?>">
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </form>
        </div>
        <div class="col-md-4 text-end">
            <a href="create-application.php" class="btn btn-primary">
                <i class="bi bi-file-earmark-plus"></i> Nouvelle candidature
            </a>
        </div>
    </div>

    <!-- Statistiques rapides -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="stats-icon">
                                <i class="bi bi-file-earmark-text"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <div class="stats-number"><?php echo count($applications); ?></div>
                            <div class="stats-label">Candidatures</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="stats-icon">
                                <i class="bi bi-clock"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <div class="stats-number">
                                <?php echo count(array_filter($applications, fn($a) => in_array($a['application_status'], ['submitted', 'under_review']))); ?>
                            </div>
                            <div class="stats-label">En attente</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="stats-icon">
                                <i class="bi bi-check-circle"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <div class="stats-number">
                                <?php echo count(array_filter($applications, fn($a) => $a['application_status'] === 'accepted')); ?>
                            </div>
                            <div class="stats-label">Acceptées</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="stats-icon">
                                <i class="bi bi-x-circle"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <div class="stats-number">
                                <?php echo count(array_filter($applications, fn($a) => $a['application_status'] === 'rejected')); ?>
                            </div>
                            <div class="stats-label">Rejetées</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tableau des candidatures -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="bi bi-file-earmark-text"></i> Liste des candidatures
                <span class="badge bg-primary ms-2"><?php echo count($applications); ?></span>
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover datatable">
                    <thead>
                        <tr>
                            <th>Candidat</th>
                            <th>Numéro</th>
                            <th>Niveau</th>
                            <th>Classe souhaitée</th>
                            <th>Année</th>
                            <th>Statut</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $application): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2">
                                            <?php echo strtoupper(substr($application['first_name'], 0, 1) . substr($application['last_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($application['first_name'] . ' ' . $application['last_name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($application['father_name'] ?? $application['mother_name'] ?? ''); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <code><?php echo htmlspecialchars($application['application_number']); ?></code>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($application['level_name'] ?? ''); ?></span>
                                </td>
                                <td>
                                    <?php if ($application['class_name']): ?>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($application['class_name']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">Non spécifiée</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo htmlspecialchars($application['year_name'] ?? ''); ?></small>
                                </td>
                                <td>
                                    <?php
                                    $statusClass = [
                                        'submitted' => 'primary',
                                        'under_review' => 'warning',
                                        'accepted' => 'success',
                                        'rejected' => 'danger',
                                        'waitlisted' => 'info'
                                    ];
                                    $statusText = [
                                        'submitted' => 'Soumise',
                                        'under_review' => 'En cours',
                                        'accepted' => 'Acceptée',
                                        'rejected' => 'Rejetée',
                                        'waitlisted' => 'Liste d\'attente'
                                    ];
                                    ?>
                                    <span class="badge bg-<?php echo $statusClass[$application['application_status']] ?? 'secondary'; ?>">
                                        <?php echo $statusText[$application['application_status']] ?? $application['application_status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo formatDate($application['created_at'], 'd/m/Y'); ?></small>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="view-application.php?id=<?php echo $application['application_id']; ?>" 
                                           class="btn btn-sm btn-outline-primary" 
                                           data-bs-toggle="tooltip" title="Voir">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        
                                        <?php if (in_array($application['application_status'], ['submitted', 'under_review'])): ?>
                                            <button type="button" class="btn btn-sm btn-outline-success" 
                                                    data-bs-toggle="modal" data-bs-target="#processModal"
                                                    data-application-id="<?php echo $application['application_id']; ?>"
                                                    data-action="accept"
                                                    data-bs-toggle="tooltip" title="Accepter">
                                                <i class="bi bi-check"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" 
                                                    data-bs-toggle="modal" data-bs-target="#processModal"
                                                    data-application-id="<?php echo $application['application_id']; ?>"
                                                    data-action="reject"
                                                    data-bs-toggle="tooltip" title="Rejeter">
                                                <i class="bi bi-x"></i>
                                            </button>
                                        <?php endif; ?>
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

<!-- Modal de traitement -->
<div class="modal fade" id="processModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Traiter la candidature</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="?action=process&id=" id="processForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Action</label>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="action" id="accept" value="accept">
                            <label class="form-check-label text-success" for="accept">
                                <i class="bi bi-check-circle"></i> Accepter la candidature
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="action" id="reject" value="reject">
                            <label class="form-check-label text-danger" for="reject">
                                <i class="bi bi-x-circle"></i> Rejeter la candidature
                            </label>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes (optionnel)</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3" 
                                  placeholder="Ajoutez des commentaires sur votre décision..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Confirmer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const processModal = document.getElementById('processModal');
    const processForm = document.getElementById('processForm');
    
    processModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const applicationId = button.getAttribute('data-application-id');
        const action = button.getAttribute('data-action');
        
        // Mettre à jour l'action du formulaire
        processForm.action = `?action=process&id=${applicationId}`;
        
        // Sélectionner l'action appropriée
        if (action === 'accept') {
            document.getElementById('accept').checked = true;
        } else if (action === 'reject') {
            document.getElementById('reject').checked = true;
        }
    });
});
</script>
