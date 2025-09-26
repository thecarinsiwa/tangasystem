<?php
/**
 * Liste des élèves
 * Système de Gestion Scolaire - Tanga
 */

require_once '../includes/header.php';
require_once '../classes/Student.php';
require_once '../classes/AcademicYear.php';

// Vérifier les permissions
if (!hasPermission('students.view')) {
    setFlashMessage('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
    redirect('dashboard.php');
}

$studentManager = new Student();
$academicYearManager = new AcademicYear();

// Récupérer l'année académique active
$currentYear = $academicYearManager->getCurrent();

// Filtres
$filters = [
    'academic_year_id' => $_GET['academic_year_id'] ?? ($currentYear['academic_year_id'] ?? ''),
    'class_id' => $_GET['class_id'] ?? '',
    'status' => $_GET['status'] ?? '',
    'enrollment_status' => $_GET['enrollment_status'] ?? '',
    'search' => $_GET['search'] ?? ''
];

// Récupérer les élèves
$students = $studentManager->getAll($filters);

// Récupérer les années académiques pour les filtres
$academicYears = $academicYearManager->getAll();

// Récupérer les classes pour les filtres
$classes = [];
if ($filters['academic_year_id']) {
    try {
        $db = new Database();
        $classes = $db->fetchAll("
            SELECT class_id, class_name FROM classes 
            WHERE academic_year_id = ? AND status = 'active'
            ORDER BY class_name
        ", [$filters['academic_year_id']]);
    } catch (Exception $e) {
        logMessage('error', 'Erreur récupération classes: ' . $e->getMessage());
    }
}

$pageTitle = 'Gestion des Élèves';
?>

<div class="page-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col">
                <h1><?php echo $pageTitle; ?></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Tableau de bord</a></li>
                        <li class="breadcrumb-item active">Élèves</li>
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
                    <select name="academic_year_id" class="form-select" id="academic-year-select">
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
                    <select name="class_id" class="form-select" id="class-select">
                        <option value="">Toutes les classes</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['class_id']; ?>" 
                                    <?php echo $filters['class_id'] === $class['class_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($class['class_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">Tous les statuts</option>
                        <option value="active" <?php echo $filters['status'] === 'active' ? 'selected' : ''; ?>>Actif</option>
                        <option value="inactive" <?php echo $filters['status'] === 'inactive' ? 'selected' : ''; ?>>Inactif</option>
                        <option value="graduated" <?php echo $filters['status'] === 'graduated' ? 'selected' : ''; ?>>Diplômé</option>
                        <option value="transferred" <?php echo $filters['status'] === 'transferred' ? 'selected' : ''; ?>>Transféré</option>
                        <option value="suspended" <?php echo $filters['status'] === 'suspended' ? 'selected' : ''; ?>>Suspendu</option>
                        <option value="expelled" <?php echo $filters['status'] === 'expelled' ? 'selected' : ''; ?>>Exclu</option>
                    </select>
                </div>
                <div class="col-md-3">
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
            <div class="btn-group">
                <?php if (hasPermission('students.create')): ?>
                    <a href="create.php" class="btn btn-primary">
                        <i class="bi bi-person-plus"></i> Nouvel élève
                    </a>
                <?php endif; ?>
                <?php if (hasPermission('students.applications')): ?>
                    <a href="applications.php" class="btn btn-outline-success">
                        <i class="bi bi-file-earmark-text"></i> Candidatures
                    </a>
                <?php endif; ?>
            </div>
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
                                <i class="bi bi-people"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <div class="stats-number"><?php echo count($students); ?></div>
                            <div class="stats-label">Élèves trouvés</div>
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
                            <div class="stats-number">
                                <?php echo count(array_filter($students, fn($s) => $s['student_status'] === 'active')); ?>
                            </div>
                            <div class="stats-label">Actifs</div>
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
                                <i class="bi bi-graduation-cap"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <div class="stats-number">
                                <?php echo count(array_filter($students, fn($s) => $s['student_status'] === 'graduated')); ?>
                            </div>
                            <div class="stats-label">Diplômés</div>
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
                                <i class="bi bi-arrow-right-circle"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <div class="stats-number">
                                <?php echo count(array_filter($students, fn($s) => $s['student_status'] === 'transferred')); ?>
                            </div>
                            <div class="stats-label">Transférés</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tableau des élèves -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="bi bi-person-badge"></i> Liste des élèves
                <span class="badge bg-primary ms-2"><?php echo count($students); ?></span>
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover datatable">
                    <thead>
                        <tr>
                            <th>Élève</th>
                            <th>Numéro</th>
                            <th>Classe</th>
                            <th>Année</th>
                            <th>Statut</th>
                            <th>Inscription</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2">
                                            <?php echo strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($student['email']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <code><?php echo htmlspecialchars($student['student_number']); ?></code>
                                </td>
                                <td>
                                    <?php if ($student['class_name']): ?>
                                        <span class="badge bg-info"><?php echo htmlspecialchars($student['class_name']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">Non assigné</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo htmlspecialchars($student['year_name'] ?? ''); ?></small>
                                </td>
                                <td>
                                    <?php
                                    $statusClass = [
                                        'active' => 'success',
                                        'inactive' => 'secondary',
                                        'graduated' => 'info',
                                        'transferred' => 'warning',
                                        'suspended' => 'danger',
                                        'expelled' => 'dark'
                                    ];
                                    $statusText = [
                                        'active' => 'Actif',
                                        'inactive' => 'Inactif',
                                        'graduated' => 'Diplômé',
                                        'transferred' => 'Transféré',
                                        'suspended' => 'Suspendu',
                                        'expelled' => 'Exclu'
                                    ];
                                    ?>
                                    <span class="badge bg-<?php echo $statusClass[$student['student_status']] ?? 'secondary'; ?>">
                                        <?php echo $statusText[$student['student_status']] ?? $student['student_status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $student['enrollment_status'] === 'enrolled' ? 'success' : 'warning'; ?>">
                                        <?php echo ucfirst($student['enrollment_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <?php if (hasPermission('students.view')): ?>
                                            <a href="view.php?id=<?php echo $student['student_id']; ?>" 
                                               class="btn btn-sm btn-outline-primary" 
                                               data-bs-toggle="tooltip" title="Voir">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if (hasPermission('students.edit')): ?>
                                            <a href="edit.php?id=<?php echo $student['student_id']; ?>" 
                                               class="btn btn-sm btn-outline-warning" 
                                               data-bs-toggle="tooltip" title="Modifier">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if (hasPermission('students.delete')): ?>
                                            <a href="delete.php?id=<?php echo $student['student_id']; ?>" 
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    const academicYearSelect = document.getElementById('academic-year-select');
    const classSelect = document.getElementById('class-select');
    
    // Charger les classes quand l'année académique change
    academicYearSelect.addEventListener('change', function() {
        const academicYearId = this.value;
        
        if (academicYearId) {
            // Faire une requête AJAX pour récupérer les classes
            fetch(`../api/classes.php?academic_year_id=${academicYearId}`)
                .then(response => response.json())
                .then(data => {
                    classSelect.innerHTML = '<option value="">Toutes les classes</option>';
                    data.forEach(classItem => {
                        const option = document.createElement('option');
                        option.value = classItem.class_id;
                        option.textContent = classItem.class_name;
                        classSelect.appendChild(option);
                    });
                })
                .catch(error => {
                    console.error('Erreur:', error);
                });
        } else {
            classSelect.innerHTML = '<option value="">Toutes les classes</option>';
        }
    });
});
</script>
