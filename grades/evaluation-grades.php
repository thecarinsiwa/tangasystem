<?php
/**
 * Gestion des notes d'une évaluation
 * Système de Gestion Scolaire - Tanga
 */

require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/Grade.php';
require_once '../classes/Student.php';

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

// Récupérer les paramètres
$evaluationId = $_GET['evaluation_id'] ?? null;

if (!$evaluationId) {
    header('Location: list.php?error=missing_evaluation');
    exit;
}

// Récupérer les données
$evaluation = null;
$grades = [];
$students = [];

try {
    // Récupérer l'évaluation
    $evaluations = $grade->getEvaluations(null, null);
    $evaluation = null;
    foreach ($evaluations as $eval) {
        if ($eval['evaluation_id'] == $evaluationId) {
            $evaluation = $eval;
            break;
        }
    }
    
    if (!$evaluation) {
        throw new Exception('Évaluation non trouvée.');
    }
    
    // Récupérer les notes existantes
    $grades = $grade->getEvaluationGrades($evaluationId);
    
    // Récupérer les élèves de la classe
    $students = $student->getStudentsByClass($evaluation['class_id'] ?? null);
    
} catch (Exception $e) {
    $error = 'Erreur lors du chargement des données: ' . $e->getMessage();
    logMessage('error', $error);
}

// Traitement du formulaire de saisie des notes
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'save_grades') {
    try {
        $savedCount = 0;
        $updatedCount = 0;
        
        foreach ($_POST['grades'] as $studentId => $gradeData) {
            if (empty($gradeData['marks_obtained']) && $gradeData['marks_obtained'] !== '0') {
                continue; // Ignorer les notes vides
            }
            
            $data = [
                'student_id' => $studentId,
                'evaluation_id' => $evaluationId,
                'marks_obtained' => floatval($gradeData['marks_obtained']),
                'max_marks' => floatval($gradeData['max_marks']),
                'passing_marks' => floatval($gradeData['passing_marks']),
                'remarks' => $gradeData['remarks'] ?? null
            ];
            
            // Vérifier si la note existe déjà
            $existingGrade = null;
            foreach ($grades as $existing) {
                if ($existing['student_id'] == $studentId) {
                    $existingGrade = $existing;
                    break;
                }
            }
            
            if ($existingGrade) {
                // Mettre à jour la note existante
                $grade->updateGrade($existingGrade['grade_id'], $data);
                $updatedCount++;
            } else {
                // Créer une nouvelle note
                $grade->createGrade($data);
                $savedCount++;
            }
        }
        
        // Log de l'action
        logMessage('info', "Notes sauvegardées pour l'évaluation {$evaluation['evaluation_name']}: $savedCount nouvelles, $updatedCount mises à jour");
        
        header('Location: evaluation-grades.php?evaluation_id=' . $evaluationId . '&success=grades_saved');
        exit;
        
    } catch (Exception $e) {
        $error = 'Erreur lors de la sauvegarde des notes: ' . $e->getMessage();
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
                        <li class="breadcrumb-item active">Saisie des notes</li>
                    </ol>
                </div>
                <h4 class="page-title">Saisie des notes</h4>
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
                case 'grades_saved':
                    echo 'Notes sauvegardées avec succès.';
                    break;
                case 'evaluation_created':
                    echo 'Évaluation créée avec succès.';
                    break;
                default:
                    echo 'Opération effectuée avec succès.';
            }
            ?>
        </div>
    <?php endif; ?>

    <?php if ($evaluation): ?>
        <!-- Informations de l'évaluation -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Informations de l'évaluation</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <strong>Nom:</strong> <?= htmlspecialchars($evaluation['evaluation_name']) ?>
                            </div>
                            <div class="col-md-3">
                                <strong>Type:</strong> <?= htmlspecialchars($evaluation['type_name']) ?>
                            </div>
                            <div class="col-md-3">
                                <strong>Date:</strong> <?= date('d/m/Y', strtotime($evaluation['evaluation_date'])) ?>
                            </div>
                            <div class="col-md-3">
                                <strong>Note max:</strong> <?= number_format($evaluation['max_marks'], 2) ?>
                            </div>
                        </div>
                        <?php if ($evaluation['instructions']): ?>
                            <div class="row mt-2">
                                <div class="col-12">
                                    <strong>Instructions:</strong> <?= htmlspecialchars($evaluation['instructions']) ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Formulaire de saisie des notes -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Saisie des notes</h5>
                        <div>
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="fillAllPassing()">
                                <i class="mdi mdi-check-all"></i> Remplir notes de passage
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="clearAll()">
                                <i class="mdi mdi-close"></i> Effacer tout
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="gradesForm">
                            <input type="hidden" name="action" value="save_grades">
                            
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th width="5%">#</th>
                                            <th width="25%">Élève</th>
                                            <th width="15%">Note obtenue</th>
                                            <th width="10%">Note max</th>
                                            <th width="10%">Note passage</th>
                                            <th width="10%">Lettre</th>
                                            <th width="10%">Statut</th>
                                            <th width="15%">Remarques</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $index = 1;
                                        foreach ($students as $student): 
                                            // Chercher la note existante
                                            $existingGrade = null;
                                            foreach ($grades as $grade) {
                                                if ($grade['student_id'] == $student['student_id']) {
                                                    $existingGrade = $grade;
                                                    break;
                                                }
                                            }
                                            
                                            $marksObtained = $existingGrade ? $existingGrade['marks_obtained'] : '';
                                            $maxMarks = $existingGrade ? $existingGrade['max_marks'] : $evaluation['max_marks'];
                                            $passingMarks = $evaluation['passing_marks'];
                                            $remarks = $existingGrade ? $existingGrade['remarks'] : '';
                                        ?>
                                            <tr>
                                                <td><?= $index++ ?></td>
                                                <td>
                                                    <strong><?= htmlspecialchars($student['last_name']) ?> <?= htmlspecialchars($student['first_name']) ?></strong>
                                                    <br><small class="text-muted"><?= htmlspecialchars($student['student_number']) ?></small>
                                                </td>
                                                <td>
                                                    <input type="number" 
                                                           name="grades[<?= $student['student_id'] ?>][marks_obtained]" 
                                                           class="form-control marks-input" 
                                                           value="<?= $marksObtained ?>" 
                                                           min="0" 
                                                           max="<?= $evaluation['max_marks'] ?>" 
                                                           step="0.01"
                                                           data-student-id="<?= $student['student_id'] ?>"
                                                           data-max-marks="<?= $evaluation['max_marks'] ?>"
                                                           data-passing-marks="<?= $evaluation['passing_marks'] ?>">
                                                </td>
                                                <td>
                                                    <input type="number" 
                                                           name="grades[<?= $student['student_id'] ?>][max_marks]" 
                                                           class="form-control" 
                                                           value="<?= $maxMarks ?>" 
                                                           readonly>
                                                </td>
                                                <td>
                                                    <input type="number" 
                                                           name="grades[<?= $student['student_id'] ?>][passing_marks]" 
                                                           class="form-control" 
                                                           value="<?= $passingMarks ?>" 
                                                           readonly>
                                                </td>
                                                <td>
                                                    <span class="grade-letter badge bg-secondary" 
                                                          data-student-id="<?= $student['student_id'] ?>">
                                                        -
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="grade-status badge bg-secondary" 
                                                          data-student-id="<?= $student['student_id'] ?>">
                                                        -
                                                    </span>
                                                </td>
                                                <td>
                                                    <input type="text" 
                                                           name="grades[<?= $student['student_id'] ?>][remarks]" 
                                                           class="form-control" 
                                                           value="<?= htmlspecialchars($remarks) ?>" 
                                                           placeholder="Remarques...">
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="row mt-3">
                                <div class="col-12">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a href="list.php" class="btn btn-secondary">
                                            <i class="mdi mdi-arrow-left"></i> Retour
                                        </a>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="mdi mdi-content-save"></i> Sauvegarder les notes
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="mdi mdi-alert-circle-outline text-muted" style="font-size: 4rem;"></i>
                        <h5 class="mt-3">Évaluation non trouvée</h5>
                        <p class="text-muted">L'évaluation demandée n'existe pas ou a été supprimée.</p>
                        <a href="list.php" class="btn btn-primary">
                            <i class="mdi mdi-arrow-left"></i> Retour à la liste
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
// Calcul automatique des lettres et statuts
document.addEventListener('DOMContentLoaded', function() {
    const marksInputs = document.querySelectorAll('.marks-input');
    
    marksInputs.forEach(input => {
        input.addEventListener('input', function() {
            updateGradeInfo(this);
        });
        
        // Calculer au chargement
        updateGradeInfo(input);
    });
});

function updateGradeInfo(input) {
    const studentId = input.dataset.studentId;
    const marksObtained = parseFloat(input.value) || 0;
    const maxMarks = parseFloat(input.dataset.maxMarks);
    const passingMarks = parseFloat(input.dataset.passingMarks);
    
    // Calculer le pourcentage
    const percentage = maxMarks > 0 ? (marksObtained / maxMarks) * 100 : 0;
    
    // Calculer la lettre
    const gradeLetter = calculateGradeLetter(percentage);
    
    // Calculer le statut
    let status = 'absent';
    if (marksObtained > 0) {
        status = marksObtained >= passingMarks ? 'pass' : 'fail';
    }
    
    // Mettre à jour l'affichage
    const gradeLetterSpan = document.querySelector(`.grade-letter[data-student-id="${studentId}"]`);
    const gradeStatusSpan = document.querySelector(`.grade-status[data-student-id="${studentId}"]`);
    
    if (gradeLetterSpan) {
        gradeLetterSpan.textContent = gradeLetter;
        gradeLetterSpan.className = `grade-letter badge ${gradeLetter >= 'C' ? 'bg-success' : 'bg-danger'}`;
    }
    
    if (gradeStatusSpan) {
        gradeStatusSpan.textContent = status === 'pass' ? 'Réussi' : (status === 'fail' ? 'Échoué' : 'Absent');
        gradeStatusSpan.className = `grade-status badge ${status === 'pass' ? 'bg-success' : (status === 'fail' ? 'bg-danger' : 'bg-warning')}`;
    }
}

function calculateGradeLetter(percentage) {
    if (percentage >= 90) return 'A+';
    if (percentage >= 80) return 'A';
    if (percentage >= 70) return 'B+';
    if (percentage >= 60) return 'B';
    if (percentage >= 50) return 'C+';
    if (percentage >= 40) return 'C';
    if (percentage >= 30) return 'D';
    return 'F';
}

function fillAllPassing() {
    const marksInputs = document.querySelectorAll('.marks-input');
    marksInputs.forEach(input => {
        if (!input.value) {
            input.value = input.dataset.passingMarks;
            updateGradeInfo(input);
        }
    });
}

function clearAll() {
    const marksInputs = document.querySelectorAll('.marks-input');
    marksInputs.forEach(input => {
        input.value = '';
        updateGradeInfo(input);
    });
}

// Validation du formulaire
document.getElementById('gradesForm').addEventListener('submit', function(e) {
    const marksInputs = document.querySelectorAll('.marks-input');
    let hasGrades = false;
    
    marksInputs.forEach(input => {
        if (input.value && parseFloat(input.value) > 0) {
            hasGrades = true;
        }
    });
    
    if (!hasGrades) {
        e.preventDefault();
        alert('Veuillez saisir au moins une note avant de sauvegarder.');
        return false;
    }
});
</script>

<?php include '../includes/footer.php'; ?>
