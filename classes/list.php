<?php
/**
 * Liste des classes
 * Système de Gestion Scolaire - Tanga
 */

require_once '../includes/header.php';
require_once '../classes/ClassSubject.php';
require_once '../classes/AcademicYear.php';

// Vérifier les permissions
if (!hasPermission('classes.view')) {
    setFlashMessage('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
    redirect('dashboard.php');
}

$classSubjectManager = new ClassSubject();
$academicYearManager = new AcademicYear();

// Récupérer l'année académique active
$currentYear = $academicYearManager->getCurrent();

// Filtres
$filters = [
    'academic_year_id' => $_GET['academic_year_id'] ?? ($currentYear['academic_year_id'] ?? ''),
    'level_id' => $_GET['level_id'] ?? '',
    'status' => $_GET['status'] ?? '',
    'search' => $_GET['search'] ?? ''
];

// Récupérer les classes
$classes = $classSubjectManager->getAllClasses($filters);

// Récupérer les années académiques pour les filtres
$academicYears = $academicYearManager->getAll();

// Récupérer les niveaux d'éducation pour les filtres
$educationLevels = $classSubjectManager->getEducationLevels();

// Récupérer les statistiques
$stats = $classSubjectManager->getClassStatistics($filters['academic_year_id']);

$pageTitle = 'Gestion des Classes';
?>

<div class="page-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col">
                <h1><?php echo $pageTitle; ?></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Tableau de bord</a></li>
                        <li class="breadcrumb-item active">Classes</li>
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
                    <select name="level_id" class="form-select">
                        <option value="">Tous les niveaux</option>
                        <?php foreach ($educationLevels as $level): ?>
                            <option value="<?php echo $level['level_id']; ?>" 
                                    <?php echo $filters['level_id'] === $level['level_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($level['level_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">Tous les statuts</option>
                        <option value="active" <?php echo $filters['status'] === 'active' ? 'selected' : ''; ?>>Actif</option>
                        <option value="inactive" <?php echo $filters['status'] === 'inactive' ? 'selected' : ''; ?>>Inactif</option>
                        <option value="archived" <?php echo $filters['status'] === 'archived' ? 'selected' : ''; ?>>Archivé</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" 
                           placeholder="Rechercher par nom..." 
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
            <div class="btn-group">
                <?php if (hasPermission('classes.create')): ?>
                    <a href="create-class.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Nouvelle classe
                    </a>
                <?php endif; ?>
                <a href="subjects/list.php" class="btn btn-outline-info">
                    <i class="bi bi-book"></i> Matières
                </a>
            </div>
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
                                <i class="bi bi-book"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <div class="stats-number"><?php echo number_format($stats['total_classes'] ?? 0); ?></div>
                            <div class="stats-label">Classes</div>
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
                            <div class="stats-number"><?php echo number_format($stats['total_capacity'] ?? 0); ?></div>
                            <div class="stats-label">Capacité totale</div>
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
                                <i class="bi bi-person-check"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <div class="stats-number"><?php echo number_format($stats['enrolled_students'] ?? 0); ?></div>
                            <div class="stats-label">Élèves inscrits</div>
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
                                <i class="bi bi-graph-up"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <div class="stats-number">
                                <?php 
                                $capacity = $stats['total_capacity'] ?? 1;
                                $enrolled = $stats['enrolled_students'] ?? 0;
                                echo number_format(($enrolled / $capacity) * 100, 1);
                                ?>%
                            </div>
                            <div class="stats-label">Taux d'occupation</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tableau des classes -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="bi bi-book"></i> Liste des classes
                <span class="badge bg-primary ms-2"><?php echo count($classes); ?></span>
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover datatable">
                    <thead>
                        <tr>
                            <th>Classe</th>
                            <th>Code</th>
                            <th>Niveau</th>
                            <th>Professeur principal</th>
                            <th>Élèves</th>
                            <th>Capacité</th>
                            <th>Salle</th>
                            <th>Année</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($classes as $class): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?php echo htmlspecialchars($class['class_name']); ?></div>
                                    <?php if ($class['description']): ?>
                                        <small class="text-muted"><?php echo htmlspecialchars($class['description']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <code><?php echo htmlspecialchars($class['class_code']); ?></code>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($class['level_name'] ?? ''); ?></span>
                                </td>
                                <td>
                                    <?php if ($class['teacher_first_name']): ?>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2">
                                                <?php echo strtoupper(substr($class['teacher_first_name'], 0, 1) . substr($class['teacher_last_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($class['teacher_first_name'] . ' ' . $class['teacher_last_name']); ?></div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">Non assigné</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-success"><?php echo $class['students_count']; ?></span>
                                </td>
                                <td>
                                    <div class="progress" style="height: 20px;">
                                        <?php 
                                        $percentage = $class['capacity'] > 0 ? ($class['students_count'] / $class['capacity']) * 100 : 0;
                                        $progressClass = $percentage >= 90 ? 'bg-danger' : ($percentage >= 75 ? 'bg-warning' : 'bg-success');
                                        ?>
                                        <div class="progress-bar <?php echo $progressClass; ?>" 
                                             style="width: <?php echo min($percentage, 100); ?>%">
                                            <?php echo $class['students_count']; ?>/<?php echo $class['capacity']; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($class['room_number']): ?>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($class['room_number']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">Non défini</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo htmlspecialchars($class['year_name'] ?? ''); ?></small>
                                </td>
                                <td>
                                    <?php
                                    $statusClass = [
                                        'active' => 'success',
                                        'inactive' => 'secondary',
                                        'archived' => 'dark'
                                    ];
                                    $statusText = [
                                        'active' => 'Actif',
                                        'inactive' => 'Inactif',
                                        'archived' => 'Archivé'
                                    ];
                                    ?>
                                    <span class="badge bg-<?php echo $statusClass[$class['status']] ?? 'secondary'; ?>">
                                        <?php echo $statusText[$class['status']] ?? $class['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <?php if (hasPermission('classes.view')): ?>
                                            <a href="view-class.php?id=<?php echo $class['class_id']; ?>" 
                                               class="btn btn-sm btn-outline-primary" 
                                               data-bs-toggle="tooltip" title="Voir">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if (hasPermission('classes.edit')): ?>
                                            <a href="edit-class.php?id=<?php echo $class['class_id']; ?>" 
                                               class="btn btn-sm btn-outline-warning" 
                                               data-bs-toggle="tooltip" title="Modifier">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <a href="subjects.php?class_id=<?php echo $class['class_id']; ?>" 
                                           class="btn btn-sm btn-outline-info" 
                                           data-bs-toggle="tooltip" title="Matières">
                                            <i class="bi bi-book"></i>
                                        </a>
                                        
                                        <?php if (hasPermission('classes.delete')): ?>
                                            <a href="delete-class.php?id=<?php echo $class['class_id']; ?>" 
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
