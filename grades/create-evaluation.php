<?php
/**
 * Créer une évaluation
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
if (!hasPermission('grades_create')) {
    header('Location: ../dashboard.php?error=permission_denied');
    exit;
}

$grade = new Grade();
$classSubject = new ClassSubject();
$academicYear = new AcademicYear();

// Récupérer les paramètres
$classSubjectId = $_GET['class_subject_id'] ?? null;

// Récupérer les données
$classSubjects = [];
$evaluationTypes = [];
$academicPeriods = [];

try {
    $classSubjects = $classSubject->getClassSubjects();
    $evaluationTypes = $grade->getEvaluationTypes();
    $academicPeriods = $academicYear->getAcademicPeriods();
    
} catch (Exception $e) {
    $error = 'Erreur lors du chargement des données: ' . $e->getMessage();
    logMessage('error', $error);
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $data = [
            'evaluation_name' => $_POST['evaluation_name'],
            'class_subject_id' => $_POST['class_subject_id'],
            'evaluation_type_id' => $_POST['evaluation_type_id'],
            'academic_period_id' => $_POST['academic_period_id'],
            'evaluation_date' => $_POST['evaluation_date'],
            'start_time' => $_POST['start_time'] ?: null,
            'end_time' => $_POST['end_time'] ?: null,
            'max_marks' => $_POST['max_marks'],
            'passing_marks' => $_POST['passing_marks'],
            'weight' => $_POST['weight'],
            'room' => $_POST['room'] ?: null,
            'instructions' => $_POST['instructions'] ?: null,
            'status' => 'scheduled'
        ];
        
        $evaluationId = $grade->createEvaluation($data);
        
        // Log de l'action
        logMessage('info', "Évaluation créée: {$data['evaluation_name']} (ID: $evaluationId)");
        
        header('Location: evaluation-grades.php?evaluation_id=' . $evaluationId . '&success=evaluation_created');
        exit;
        
    } catch (Exception $e) {
        $error = 'Erreur lors de la création de l\'évaluation: ' . $e->getMessage();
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
                        <li class="breadcrumb-item active">Nouvelle évaluation</li>
                    </ol>
                </div>
                <h4 class="page-title">Nouvelle évaluation</h4>
            </div>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="mdi mdi-alert-circle"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Informations de l'évaluation</h5>
                </div>
                <div class="card-body">
                    <form method="POST" class="needs-validation" novalidate>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="evaluation_name" class="form-label">Nom de l'évaluation <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="evaluation_name" name="evaluation_name" 
                                           value="<?= htmlspecialchars($_POST['evaluation_name'] ?? '') ?>" required>
                                    <div class="invalid-feedback">
                                        Veuillez saisir le nom de l'évaluation.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="class_subject_id" class="form-label">Classe/Matière <span class="text-danger">*</span></label>
                                    <select class="form-select" id="class_subject_id" name="class_subject_id" required>
                                        <option value="">Sélectionner une classe/matière</option>
                                        <?php foreach ($classSubjects as $cs): ?>
                                            <option value="<?= $cs['class_subject_id'] ?>" 
                                                    <?= ($classSubjectId == $cs['class_subject_id'] || ($_POST['class_subject_id'] ?? '') == $cs['class_subject_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($cs['class_name']) ?> - <?= htmlspecialchars($cs['subject_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">
                                        Veuillez sélectionner une classe/matière.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="evaluation_type_id" class="form-label">Type d'évaluation <span class="text-danger">*</span></label>
                                    <select class="form-select" id="evaluation_type_id" name="evaluation_type_id" required>
                                        <option value="">Sélectionner un type</option>
                                        <?php foreach ($evaluationTypes as $type): ?>
                                            <option value="<?= $type['evaluation_type_id'] ?>" 
                                                    <?= ($_POST['evaluation_type_id'] ?? '') == $type['evaluation_type_id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($type['type_name']) ?> (<?= htmlspecialchars($type['type_code']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">
                                        Veuillez sélectionner un type d'évaluation.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="academic_period_id" class="form-label">Période académique <span class="text-danger">*</span></label>
                                    <select class="form-select" id="academic_period_id" name="academic_period_id" required>
                                        <option value="">Sélectionner une période</option>
                                        <?php foreach ($academicPeriods as $period): ?>
                                            <option value="<?= $period['period_id'] ?>" 
                                                    <?= ($_POST['academic_period_id'] ?? '') == $period['period_id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($period['period_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">
                                        Veuillez sélectionner une période académique.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="evaluation_date" class="form-label">Date de l'évaluation <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="evaluation_date" name="evaluation_date" 
                                           value="<?= htmlspecialchars($_POST['evaluation_date'] ?? '') ?>" required>
                                    <div class="invalid-feedback">
                                        Veuillez sélectionner la date de l'évaluation.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="start_time" class="form-label">Heure de début</label>
                                    <input type="time" class="form-control" id="start_time" name="start_time" 
                                           value="<?= htmlspecialchars($_POST['start_time'] ?? '') ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="end_time" class="form-label">Heure de fin</label>
                                    <input type="time" class="form-control" id="end_time" name="end_time" 
                                           value="<?= htmlspecialchars($_POST['end_time'] ?? '') ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="max_marks" class="form-label">Note maximale <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="max_marks" name="max_marks" 
                                           value="<?= htmlspecialchars($_POST['max_marks'] ?? '20') ?>" 
                                           min="0" step="0.01" required>
                                    <div class="invalid-feedback">
                                        Veuillez saisir la note maximale.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="passing_marks" class="form-label">Note de passage <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="passing_marks" name="passing_marks" 
                                           value="<?= htmlspecialchars($_POST['passing_marks'] ?? '10') ?>" 
                                           min="0" step="0.01" required>
                                    <div class="invalid-feedback">
                                        Veuillez saisir la note de passage.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="weight" class="form-label">Poids <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="weight" name="weight" 
                                           value="<?= htmlspecialchars($_POST['weight'] ?? '1.00') ?>" 
                                           min="0" step="0.01" required>
                                    <div class="invalid-feedback">
                                        Veuillez saisir le poids de l'évaluation.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="room" class="form-label">Salle</label>
                                    <input type="text" class="form-control" id="room" name="room" 
                                           value="<?= htmlspecialchars($_POST['room'] ?? '') ?>" 
                                           placeholder="Ex: Salle A1">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="instructions" class="form-label">Instructions</label>
                                    <textarea class="form-control" id="instructions" name="instructions" rows="3" 
                                              placeholder="Instructions spéciales pour l'évaluation..."><?= htmlspecialchars($_POST['instructions'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="list.php" class="btn btn-secondary">
                                        <i class="mdi mdi-arrow-left"></i> Annuler
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="mdi mdi-check"></i> Créer l'évaluation
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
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

// Validation des notes
document.getElementById('max_marks').addEventListener('input', function() {
    const maxMarks = parseFloat(this.value);
    const passingMarks = document.getElementById('passing_marks');
    
    if (maxMarks > 0) {
        passingMarks.max = maxMarks;
        if (parseFloat(passingMarks.value) > maxMarks) {
            passingMarks.value = maxMarks;
        }
    }
});

document.getElementById('passing_marks').addEventListener('input', function() {
    const passingMarks = parseFloat(this.value);
    const maxMarks = parseFloat(document.getElementById('max_marks').value);
    
    if (passingMarks > maxMarks) {
        this.setCustomValidity('La note de passage ne peut pas être supérieure à la note maximale.');
    } else {
        this.setCustomValidity('');
    }
});
</script>

<?php include '../includes/footer.php'; ?>
