<?php
/**
 * Gestion des bulletins
 * Système de Gestion Scolaire - Tanga
 */

require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/Grade.php';
require_once '../classes/Student.php';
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
$student = new Student();
$academicYear = new AcademicYear();

// Récupérer les paramètres
$studentId = $_GET['student_id'] ?? null;
$academicPeriodId = $_GET['academic_period_id'] ?? null;
$classId = $_GET['class_id'] ?? null;

// Récupérer les données
$reportCards = [];
$students = [];
$academicPeriods = [];
$classes = [];

try {
    if ($studentId) {
        $reportCards = $grade->getStudentReportCards($studentId);
    }
    
    $students = $student->getStudents();
    $academicPeriods = $academicYear->getAcademicPeriods();
    $classes = $academicYear->getClasses();
    
} catch (Exception $e) {
    $error = 'Erreur lors du chargement des données: ' . $e->getMessage();
    logMessage('error', $error);
}

// Traitement de la génération de bulletin
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'generate_report_card') {
    try {
        $studentId = $_POST['student_id'];
        $academicPeriodId = $_POST['academic_period_id'];
        
        $reportCardId = $grade->generateReportCard($studentId, $academicPeriodId);
        
        // Log de l'action
        logMessage('info', "Bulletin généré pour l'élève $studentId, période $academicPeriodId (ID: $reportCardId)");
        
        header('Location: report-cards.php?success=report_card_generated');
        exit;
        
    } catch (Exception $e) {
        $error = 'Erreur lors de la génération du bulletin: ' . $e->getMessage();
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
                        <li class="breadcrumb-item"><a href="list.php">Gestion des notes</a></li>
                        <li class="breadcrumb-item active">Bulletins</li>
                    </ol>
                </div>
                <h4 class="page-title">Gestion des bulletins</h4>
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
                case 'report_card_generated':
                    echo 'Bulletin généré avec succès.';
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
                            <label for="student_id" class="form-label">Élève</label>
                            <select class="form-select" id="student_id" name="student_id">
                                <option value="">Tous les élèves</option>
                                <?php foreach ($students as $s): ?>
                                    <option value="<?= $s['student_id'] ?>" 
                                            <?= $studentId == $s['student_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($s['last_name']) ?> <?= htmlspecialchars($s['first_name']) ?>
                                        (<?= htmlspecialchars($s['student_number']) ?>)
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
                            <label for="class_id" class="form-label">Classe</label>
                            <select class="form-select" id="class_id" name="class_id">
                                <option value="">Toutes les classes</option>
                                <?php foreach ($classes as $c): ?>
                                    <option value="<?= $c['class_id'] ?>" 
                                            <?= $classId == $c['class_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['class_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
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

    <!-- Génération de bulletin -->
    <?php if (hasPermission('grades_create')): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Générer un bulletin</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <input type="hidden" name="action" value="generate_report_card">
                            
                            <div class="col-md-4">
                                <label for="generate_student_id" class="form-label">Élève <span class="text-danger">*</span></label>
                                <select class="form-select" id="generate_student_id" name="student_id" required>
                                    <option value="">Sélectionner un élève</option>
                                    <?php foreach ($students as $s): ?>
                                        <option value="<?= $s['student_id'] ?>">
                                            <?= htmlspecialchars($s['last_name']) ?> <?= htmlspecialchars($s['first_name']) ?>
                                            (<?= htmlspecialchars($s['student_number']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-4">
                                <label for="generate_academic_period_id" class="form-label">Période académique <span class="text-danger">*</span></label>
                                <select class="form-select" id="generate_academic_period_id" name="academic_period_id" required>
                                    <option value="">Sélectionner une période</option>
                                    <?php foreach ($academicPeriods as $period): ?>
                                        <option value="<?= $period['period_id'] ?>">
                                            <?= htmlspecialchars($period['period_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-success">
                                        <i class="mdi mdi-file-document-outline"></i> Générer le bulletin
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Liste des bulletins -->
    <?php if (!empty($reportCards)): ?>
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Bulletins générés</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Numéro</th>
                                        <th>Élève</th>
                                        <th>Période</th>
                                        <th>Total</th>
                                        <th>Lettre</th>
                                        <th>Rang classe</th>
                                        <th>Rang niveau</th>
                                        <th>Statut</th>
                                        <th>Date création</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reportCards as $reportCard): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($reportCard['report_card_number']) ?></strong>
                                            </td>
                                            <td>
                                                <?php
                                                $student = null;
                                                foreach ($students as $s) {
                                                    if ($s['student_id'] == $reportCard['student_id']) {
                                                        $student = $s;
                                                        break;
                                                    }
                                                }
                                                if ($student) {
                                                    echo htmlspecialchars($student['last_name']) . ' ' . htmlspecialchars($student['first_name']);
                                                } else {
                                                    echo 'Élève non trouvé';
                                                }
                                                ?>
                                            </td>
                                            <td><?= htmlspecialchars($reportCard['period_name']) ?></td>
                                            <td>
                                                <strong><?= number_format($reportCard['total_marks'], 2) ?></strong>
                                                <br><small class="text-muted">/ <?= number_format($reportCard['max_marks'], 2) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $reportCard['grade_letter'] >= 'C' ? 'success' : 'danger' ?>">
                                                    <?= $reportCard['grade_letter'] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?= $reportCard['rank_in_class'] ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary"><?= $reportCard['rank_in_level'] ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $reportCard['status'] == 'published' ? 'success' : 'warning' ?>">
                                                    <?= ucfirst($reportCard['status']) ?>
                                                </span>
                                            </td>
                                            <td><?= date('d/m/Y H:i', strtotime($reportCard['created_at'])) ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="view-report-card.php?report_card_id=<?= $reportCard['report_card_id'] ?>" 
                                                       class="btn btn-outline-primary" target="_blank">
                                                        <i class="mdi mdi-eye"></i>
                                                    </a>
                                                    <a href="print-report-card.php?report_card_id=<?= $reportCard['report_card_id'] ?>" 
                                                       class="btn btn-outline-secondary" target="_blank">
                                                        <i class="mdi mdi-printer"></i>
                                                    </a>
                                                    <?php if (hasPermission('grades_edit')): ?>
                                                        <a href="edit-report-card.php?report_card_id=<?= $reportCard['report_card_id'] ?>" 
                                                           class="btn btn-outline-warning">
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
    <?php else: ?>
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="mdi mdi-file-document-outline text-muted" style="font-size: 4rem;"></i>
                        <h5 class="mt-3">Aucun bulletin trouvé</h5>
                        <p class="text-muted">
                            <?php if ($studentId): ?>
                                Aucun bulletin généré pour cet élève.
                            <?php else: ?>
                                Utilisez les filtres ci-dessus pour afficher les bulletins ou générez-en de nouveaux.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
