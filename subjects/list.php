<?php
/**
 * Liste des matières
 * Système de Gestion Scolaire - Tanga
 */

require_once '../includes/header.php';
require_once '../classes/ClassSubject.php';

// Vérifier les permissions
if (!hasPermission('subjects.view')) {
    setFlashMessage('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
    redirect('dashboard.php');
}

$classSubjectManager = new ClassSubject();

// Filtres
$filters = [
    'level_id' => $_GET['level_id'] ?? '',
    'subject_type' => $_GET['subject_type'] ?? '',
    'is_active' => $_GET['is_active'] ?? '',
    'search' => $_GET['search'] ?? ''
];

// Récupérer les matières
$subjects = $classSubjectManager->getAllSubjects($filters);

// Récupérer les niveaux d'éducation pour les filtres
$educationLevels = $classSubjectManager->getEducationLevels();

// Récupérer les statistiques
$stats = $classSubjectManager->getSubjectStatistics();

$pageTitle = 'Gestion des Matières';
?>

<div class="page-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col">
                <h1><?php echo $pageTitle; ?></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Tableau de bord</a></li>
                        <li class="breadcrumb-item"><a href="../classes/list.php">Classes</a></li>
                        <li class="breadcrumb-item active">Matières</li>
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
                    <select name="subject_type" class="form-select">
                        <option value="">Tous les types</option>
                        <option value="core" <?php echo $filters['subject_type'] === 'core' ? 'selected' : ''; ?>>Tronc commun</option>
                        <option value="elective" <?php echo $filters['subject_type'] === 'elective' ? 'selected' : ''; ?>>Optionnel</option>
                        <option value="extracurricular" <?php echo $filters['subject_type'] === 'extracurricular' ? 'selected' : ''; ?>>Extra-scolaire</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="is_active" class="form-select">
                        <option value="">Tous</option>
                        <option value="1" <?php echo $filters['is_active'] === '1' ? 'selected' : ''; ?>>Actif</option>
                        <option value="0" <?php echo $filters['is_active'] === '0' ? 'selected' : ''; ?>>Inactif</option>
                    </select>
                </div>
                <div class="col-md-4">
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
                <?php if (hasPermission('subjects.create')): ?>
                    <a href="create-subject.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Nouvelle matière
                    </a>
                <?php endif; ?>
                <a href="../classes/list.php" class="btn btn-outline-info">
                    <i class="bi bi-book"></i> Classes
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
                            <div class="stats-number"><?php echo number_format($stats['total_subjects'] ?? 0); ?></div>
                            <div class="stats-label">Matières</div>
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
                                <i class="bi bi-bookmark"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <div class="stats-number">
                                <?php 
                                $core = array_filter($stats['by_type'] ?? [], fn($s) => $s['subject_type'] === 'core');
                                echo count($core) > 0 ? $core[0]['count'] : 0;
                                ?>
                            </div>
                            <div class="stats-label">Tronc commun</div>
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
                                <i class="bi bi-star"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <div class="stats-number">
                                <?php 
                                $elective = array_filter($stats['by_type'] ?? [], fn($s) => $s['subject_type'] === 'elective');
                                echo count($elective) > 0 ? $elective[0]['count'] : 0;
                                ?>
                            </div>
                            <div class="stats-label">Optionnelles</div>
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
                            <div class="stats-number"><?php echo count($subjects); ?></div>
                            <div class="stats-label">Résultats</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tableau des matières -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="bi bi-book"></i> Liste des matières
                <span class="badge bg-primary ms-2"><?php echo count($subjects); ?></span>
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover datatable">
                    <thead>
                        <tr>
                            <th>Matière</th>
                            <th>Code</th>
                            <th>Niveau</th>
                            <th>Type</th>
                            <th>Coefficient</th>
                            <th>Note max</th>
                            <th>Note de passage</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($subjects as $subject): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?php echo htmlspecialchars($subject['subject_name']); ?></div>
                                    <?php if ($subject['description']): ?>
                                        <small class="text-muted"><?php echo htmlspecialchars($subject['description']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <code><?php echo htmlspecialchars($subject['subject_code']); ?></code>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($subject['level_name'] ?? ''); ?></span>
                                </td>
                                <td>
                                    <?php
                                    $typeClass = [
                                        'core' => 'primary',
                                        'elective' => 'warning',
                                        'extracurricular' => 'success'
                                    ];
                                    $typeText = [
                                        'core' => 'Tronc commun',
                                        'elective' => 'Optionnel',
                                        'extracurricular' => 'Extra-scolaire'
                                    ];
                                    ?>
                                    <span class="badge bg-<?php echo $typeClass[$subject['subject_type']] ?? 'secondary'; ?>">
                                        <?php echo $typeText[$subject['subject_type']] ?? $subject['subject_type']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo $subject['coefficient']; ?></span>
                                </td>
                                <td>
                                    <strong><?php echo $subject['max_marks']; ?></strong>
                                </td>
                                <td>
                                    <span class="text-muted"><?php echo $subject['passing_marks']; ?></span>
                                </td>
                                <td>
                                    <?php if ($subject['is_active']): ?>
                                        <span class="badge bg-success">Actif</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <?php if (hasPermission('subjects.view')): ?>
                                            <a href="view-subject.php?id=<?php echo $subject['subject_id']; ?>" 
                                               class="btn btn-sm btn-outline-primary" 
                                               data-bs-toggle="tooltip" title="Voir">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if (hasPermission('subjects.edit')): ?>
                                            <a href="edit-subject.php?id=<?php echo $subject['subject_id']; ?>" 
                                               class="btn btn-sm btn-outline-warning" 
                                               data-bs-toggle="tooltip" title="Modifier">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if (hasPermission('subjects.delete')): ?>
                                            <a href="delete-subject.php?id=<?php echo $subject['subject_id']; ?>" 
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
