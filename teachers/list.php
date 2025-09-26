<?php
/**
 * Liste des enseignants
 * Système de Gestion Scolaire - Tanga
 */

require_once '../includes/header.php';
require_once '../classes/Teacher.php';

// Vérifier les permissions
if (!hasPermission('teachers.view')) {
    setFlashMessage('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
    redirect('dashboard.php');
}

$teacherManager = new Teacher();

// Filtres
$filters = [
    'employment_status' => $_GET['employment_status'] ?? '',
    'contract_type' => $_GET['contract_type'] ?? '',
    'department' => $_GET['department'] ?? '',
    'search' => $_GET['search'] ?? ''
];

// Récupérer les enseignants
$teachers = $teacherManager->getAll($filters);

// Récupérer les statistiques
$stats = $teacherManager->getStatistics();

$pageTitle = 'Gestion des Enseignants';
?>

<div class="page-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col">
                <h1><?php echo $pageTitle; ?></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Tableau de bord</a></li>
                        <li class="breadcrumb-item active">Enseignants</li>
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
                <div class="col-md-3">
                    <select name="employment_status" class="form-select">
                        <option value="">Tous les statuts</option>
                        <option value="active" <?php echo $filters['employment_status'] === 'active' ? 'selected' : ''; ?>>Actif</option>
                        <option value="inactive" <?php echo $filters['employment_status'] === 'inactive' ? 'selected' : ''; ?>>Inactif</option>
                        <option value="terminated" <?php echo $filters['employment_status'] === 'terminated' ? 'selected' : ''; ?>>Terminé</option>
                        <option value="on_leave" <?php echo $filters['employment_status'] === 'on_leave' ? 'selected' : ''; ?>>En congé</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="contract_type" class="form-select">
                        <option value="">Tous les contrats</option>
                        <option value="permanent" <?php echo $filters['contract_type'] === 'permanent' ? 'selected' : ''; ?>>Permanent</option>
                        <option value="contract" <?php echo $filters['contract_type'] === 'contract' ? 'selected' : ''; ?>>Contrat</option>
                        <option value="substitute" <?php echo $filters['contract_type'] === 'substitute' ? 'selected' : ''; ?>>Suppléant</option>
                        <option value="part_time" <?php echo $filters['contract_type'] === 'part_time' ? 'selected' : ''; ?>>Temps partiel</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" 
                           placeholder="Rechercher par nom, numéro..." 
                           value="<?php echo htmlspecialchars($filters['search']); ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-search"></i> Filtrer
                    </button>
                </div>
            </form>
        </div>
        <div class="col-md-4 text-end">
            <?php if (hasPermission('teachers.create')): ?>
                <a href="create.php" class="btn btn-primary">
                    <i class="bi bi-person-plus"></i> Nouvel enseignant
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Statistiques -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="stats-icon">
                                <i class="bi bi-person-workspace"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <div class="stats-number"><?php echo number_format($stats['total'] ?? 0); ?></div>
                            <div class="stats-label">Enseignants actifs</div>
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
                                <i class="bi bi-file-earmark-person"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <div class="stats-number">
                                <?php 
                                $permanent = array_filter($stats['by_contract'] ?? [], fn($s) => $s['contract_type'] === 'permanent');
                                echo count($permanent) > 0 ? $permanent[0]['count'] : 0;
                                ?>
                            </div>
                            <div class="stats-label">Permanents</div>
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
                                <?php 
                                $contract = array_filter($stats['by_contract'] ?? [], fn($s) => $s['contract_type'] === 'contract');
                                echo count($contract) > 0 ? $contract[0]['count'] : 0;
                                ?>
                            </div>
                            <div class="stats-label">Contrats</div>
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
                                <i class="bi bi-people"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <div class="stats-number"><?php echo count($teachers); ?></div>
                            <div class="stats-label">Résultats</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tableau des enseignants -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="bi bi-person-workspace"></i> Liste des enseignants
                <span class="badge bg-primary ms-2"><?php echo count($teachers); ?></span>
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover datatable">
                    <thead>
                        <tr>
                            <th>Enseignant</th>
                            <th>Numéro</th>
                            <th>Département</th>
                            <th>Spécialisation</th>
                            <th>Contrat</th>
                            <th>Statut</th>
                            <th>Expérience</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teachers as $teacher): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm bg-info text-white rounded-circle d-flex align-items-center justify-content-center me-2">
                                            <?php echo strtoupper(substr($teacher['first_name'], 0, 1) . substr($teacher['last_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($teacher['email']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <code><?php echo htmlspecialchars($teacher['teacher_number']); ?></code>
                                </td>
                                <td>
                                    <?php if ($teacher['department']): ?>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($teacher['department']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">Non défini</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($teacher['specialization']): ?>
                                        <small class="text-muted"><?php echo htmlspecialchars($teacher['specialization']); ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $contractClass = [
                                        'permanent' => 'success',
                                        'contract' => 'primary',
                                        'substitute' => 'warning',
                                        'part_time' => 'info'
                                    ];
                                    $contractText = [
                                        'permanent' => 'Permanent',
                                        'contract' => 'Contrat',
                                        'substitute' => 'Suppléant',
                                        'part_time' => 'Temps partiel'
                                    ];
                                    ?>
                                    <span class="badge bg-<?php echo $contractClass[$teacher['contract_type']] ?? 'secondary'; ?>">
                                        <?php echo $contractText[$teacher['contract_type']] ?? $teacher['contract_type']; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $statusClass = [
                                        'active' => 'success',
                                        'inactive' => 'secondary',
                                        'terminated' => 'danger',
                                        'on_leave' => 'warning'
                                    ];
                                    $statusText = [
                                        'active' => 'Actif',
                                        'inactive' => 'Inactif',
                                        'terminated' => 'Terminé',
                                        'on_leave' => 'En congé'
                                    ];
                                    ?>
                                    <span class="badge bg-<?php echo $statusClass[$teacher['employment_status']] ?? 'secondary'; ?>">
                                        <?php echo $statusText[$teacher['employment_status']] ?? $teacher['employment_status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="text-muted"><?php echo $teacher['years_of_experience']; ?> ans</span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <?php if (hasPermission('teachers.view')): ?>
                                            <a href="view.php?id=<?php echo $teacher['teacher_id']; ?>" 
                                               class="btn btn-sm btn-outline-primary" 
                                               data-bs-toggle="tooltip" title="Voir">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if (hasPermission('teachers.edit')): ?>
                                            <a href="edit.php?id=<?php echo $teacher['teacher_id']; ?>" 
                                               class="btn btn-sm btn-outline-warning" 
                                               data-bs-toggle="tooltip" title="Modifier">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if (hasPermission('teachers.schedules')): ?>
                                            <a href="schedules.php?id=<?php echo $teacher['teacher_id']; ?>" 
                                               class="btn btn-sm btn-outline-info" 
                                               data-bs-toggle="tooltip" title="Emploi du temps">
                                                <i class="bi bi-calendar3"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if (hasPermission('teachers.delete')): ?>
                                            <a href="delete.php?id=<?php echo $teacher['teacher_id']; ?>" 
                                               class="btn btn-sm btn-outline-danger btn-delete" 
                                               data-bs-toggle="tooltip" title="Supprimer">
                                                <i class="bi bi-trash"></i>
                                            </a>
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

<?php require_once '../includes/footer.php'; ?>
