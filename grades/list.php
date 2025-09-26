<?php
/**
 * Liste des notes
 * Système de Gestion Scolaire - Tanga
 */

require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/Grade.php';
require_once '../classes/ClassSubject.php';
require_once '../classes/AcademicYear.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Vérifier les permissions
if (!hasPermission('grades_view')) {
    header('Location: ../dashboard.php?error=permission_denied');
    exit;
}

$grade = new Grade();
$classSubject = new ClassSubject();
$academicYear = new AcademicYear();

// Récupérer les paramètres
$classSubjectId = $_GET['class_subject_id'] ?? null;
$academicPeriodId = $_GET['academic_period_id'] ?? null;
$studentId = $_GET['student_id'] ?? null;

// Récupérer les données
$evaluations = [];
$grades = [];
$classSubjects = [];
$academicPeriods = [];

try {
    if ($classSubjectId) {
        $evaluations = $grade->getEvaluations($classSubjectId, $academicPeriodId);
    }
    
    if ($studentId) {
        $grades = $grade->getStudentGrades($studentId, $academicPeriodId);
    }
    
    $classSubjects = $classSubject->getClassSubjects();
    $academicPeriods = $academicYear->getAcademicPeriods();
    
} catch (Exception $e) {
    $error = 'Erreur lors du chargement des données: ' . $e->getMessage();
    logMessage('error', $error);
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
                        <li class="breadcrumb-item active">Gestion des notes</li>
                    </ol>
                </div>
                <h4 class="page-title">Gestion des notes</h4>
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
                case 'grade_created':
                    echo 'Note créée avec succès.';
                    break;
                case 'grade_updated':
                    echo 'Note mise à jour avec succès.';
                    break;
                case 'grade_deleted':
                    echo 'Note supprimée avec succès.';
                    break;
                default:
                    echo 'Opération effectuée avec succès.';
            }
            ?>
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
                            <label for="class_subject_id" class="form-label">Classe/Matière</label>
                            <select class="form-select" id="class_subject_id" name="class_subject_id">
                                <option value="">Toutes les classes/matières</option>
                                <?php foreach ($classSubjects as $cs): ?>
                                    <option value="<?= $cs['class_subject_id'] ?>" 
                                            <?= $classSubjectId == $cs['class_subject_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cs['class_name']) ?> - <?= htmlspecialchars($cs['subject_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label for="academic_period_id" class="form-label">Période académique</label>
                            <select class="form-select" id="academic_period_id" name="academic_period_id">
                                <option value="">Toutes les périodes</option>
                                <?php foreach ($academicPeriods as $period): ?>
                                    <option value="<?= $period['period_id'] ?>" 
                                            <?= $academicPeriodId == $period['period_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($period['period_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label for="student_id" class="form-label">Élève</label>
                            <input type="text" class="form-control" id="student_id" name="student_id" 
                                   placeholder="Numéro ou nom de l'élève" value="<?= htmlspecialchars($studentId ?? '') ?>">
                        </div>
                        
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="mdi mdi-filter"></i> Filtrer
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Évaluations -->
    <?php if ($classSubjectId && !empty($evaluations)): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Évaluations</h5>
                        <?php if (hasPermission('grades_create')): ?>
                            <a href="create-evaluation.php?class_subject_id=<?= $classSubjectId ?>" 
                               class="btn btn-primary btn-sm">
                                <i class="mdi mdi-plus"></i> Nouvelle évaluation
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Nom</th>
                                        <th>Type</th>
                                        <th>Date</th>
                                        <th>Note max</th>
                                        <th>Poids</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($evaluations as $evaluation): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($evaluation['evaluation_name']) ?></td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?= htmlspecialchars($evaluation['type_name']) ?>
                                                </span>
                                            </td>
                                            <td><?= date('d/m/Y', strtotime($evaluation['evaluation_date'])) ?></td>
                                            <td><?= number_format($evaluation['max_marks'], 2) ?></td>
                                            <td><?= number_format($evaluation['weight'], 2) ?></td>
                                            <td>
                                                <span class="badge bg-<?= $evaluation['status'] == 'completed' ? 'success' : 'warning' ?>">
                                                    <?= ucfirst($evaluation['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="evaluation-grades.php?evaluation_id=<?= $evaluation['evaluation_id'] ?>" 
                                                       class="btn btn-outline-primary">
                                                        <i class="mdi mdi-eye"></i>
                                                    </a>
                                                    <?php if (hasPermission('grades_edit')): ?>
                                                        <a href="edit-evaluation.php?evaluation_id=<?= $evaluation['evaluation_id'] ?>" 
                                                           class="btn btn-outline-secondary">
                                                            <i class="mdi mdi-pencil"></i>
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
        </div>
    <?php endif; ?>

    <!-- Notes des élèves -->
    <?php if ($studentId && !empty($grades)): ?>
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Notes de l'élève</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Matière</th>
                                        <th>Évaluation</th>
                                        <th>Date</th>
                                        <th>Note obtenue</th>
                                        <th>Note max</th>
                                        <th>Lettre</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($grades as $grade): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($grade['subject_name']) ?></td>
                                            <td><?= htmlspecialchars($grade['evaluation_name']) ?></td>
                                            <td><?= date('d/m/Y', strtotime($grade['evaluation_date'])) ?></td>
                                            <td>
                                                <span class="fw-bold"><?= number_format($grade['marks_obtained'], 2) ?></span>
                                            </td>
                                            <td><?= number_format($grade['max_marks'], 2) ?></td>
                                            <td>
                                                <span class="badge bg-<?= $grade['grade_letter'] >= 'C' ? 'success' : 'danger' ?>">
                                                    <?= $grade['grade_letter'] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $grade['status'] == 'pass' ? 'success' : 'danger' ?>">
                                                    <?= ucfirst($grade['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <?php if (hasPermission('grades_edit')): ?>
                                                        <a href="edit-grade.php?grade_id=<?= $grade['grade_id'] ?>" 
                                                           class="btn btn-outline-secondary">
                                                            <i class="mdi mdi-pencil"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if (hasPermission('grades_delete')): ?>
                                                        <a href="delete-grade.php?grade_id=<?= $grade['grade_id'] ?>" 
                                                           class="btn btn-outline-danger"
                                                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette note ?')">
                                                            <i class="mdi mdi-delete"></i>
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
        </div>
    <?php endif; ?>

    <!-- Message si aucun résultat -->
    <?php if (empty($evaluations) && empty($grades)): ?>
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="mdi mdi-school-outline text-muted" style="font-size: 4rem;"></i>
                        <h5 class="mt-3">Aucune donnée trouvée</h5>
                        <p class="text-muted">Utilisez les filtres ci-dessus pour afficher les notes et évaluations.</p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
