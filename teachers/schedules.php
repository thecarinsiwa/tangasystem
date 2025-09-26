<?php
/**
 * Gestion des emplois du temps des enseignants
 * Système de Gestion Scolaire - Tanga
 */

require_once '../includes/header.php';
require_once '../classes/Teacher.php';
require_once '../classes/AcademicYear.php';

// Vérifier les permissions
if (!hasPermission('teachers.schedules')) {
    setFlashMessage('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
    redirect('dashboard.php');
}

$teacherManager = new Teacher();
$academicYearManager = new AcademicYear();

// Récupérer l'année académique active
$currentYear = $academicYearManager->getCurrent();

// Récupérer l'enseignant spécifique si fourni
$teacherId = $_GET['id'] ?? '';
$teacher = null;
if ($teacherId) {
    $teacher = $teacherManager->getById($teacherId);
    if (!$teacher) {
        setFlashMessage('error', 'Enseignant non trouvé.');
        redirect('list.php');
    }
}

// Récupérer l'année académique sélectionnée
$selectedYearId = $_GET['academic_year_id'] ?? ($currentYear['academic_year_id'] ?? '');

// Récupérer les emplois du temps
$schedules = [];
if ($teacherId && $selectedYearId) {
    $schedules = $teacherManager->getSchedule($teacherId, $selectedYearId);
}

// Récupérer les années académiques
$academicYears = $academicYearManager->getAll();

// Récupérer tous les enseignants pour le sélecteur
$teachers = $teacherManager->getAll(['employment_status' => 'active']);

$pageTitle = $teacher ? 'Emploi du temps - ' . $teacher['first_name'] . ' ' . $teacher['last_name'] : 'Emplois du temps';
?>

<div class="page-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col">
                <h1><?php echo $pageTitle; ?></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Tableau de bord</a></li>
                        <li class="breadcrumb-item"><a href="list.php">Enseignants</a></li>
                        <li class="breadcrumb-item active">Emplois du temps</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <!-- Filtres -->
    <div class="row mb-4">
        <div class="col-md-12">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <select name="id" class="form-select" id="teacher-select">
                        <option value="">Sélectionner un enseignant</option>
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?php echo $t['teacher_id']; ?>" 
                                    <?php echo $teacherId === $t['teacher_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($t['first_name'] . ' ' . $t['last_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <select name="academic_year_id" class="form-select">
                        <option value="">Sélectionner une année</option>
                        <?php foreach ($academicYears as $year): ?>
                            <option value="<?php echo $year['academic_year_id']; ?>" 
                                    <?php echo $selectedYearId === $year['academic_year_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($year['year_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i> Afficher
                    </button>
                    <?php if ($teacherId && $selectedYearId): ?>
                        <a href="create-schedule.php?teacher_id=<?php echo $teacherId; ?>&academic_year_id=<?php echo $selectedYearId; ?>" 
                           class="btn btn-success">
                            <i class="bi bi-plus"></i> Ajouter un cours
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <?php if ($teacher && $selectedYearId): ?>
        <!-- Informations de l'enseignant -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-person-workspace"></i> Informations de l'enseignant
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <strong>Nom complet:</strong><br>
                                <?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?>
                            </div>
                            <div class="col-md-3">
                                <strong>Numéro:</strong><br>
                                <code><?php echo htmlspecialchars($teacher['teacher_number']); ?></code>
                            </div>
                            <div class="col-md-3">
                                <strong>Département:</strong><br>
                                <?php echo htmlspecialchars($teacher['department'] ?? 'Non défini'); ?>
                            </div>
                            <div class="col-md-3">
                                <strong>Spécialisation:</strong><br>
                                <?php echo htmlspecialchars($teacher['specialization'] ?? 'Non définie'); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Emploi du temps -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-calendar3"></i> Emploi du temps
                            <span class="badge bg-primary ms-2"><?php echo count($schedules); ?> cours</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($schedules)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-calendar-x text-muted" style="font-size: 3rem;"></i>
                                <h4 class="text-muted mt-3">Aucun cours programmé</h4>
                                <p class="text-muted">Cet enseignant n'a pas encore d'emploi du temps pour cette année.</p>
                                <a href="create-schedule.php?teacher_id=<?php echo $teacherId; ?>&academic_year_id=<?php echo $selectedYearId; ?>" 
                                   class="btn btn-primary">
                                    <i class="bi bi-plus"></i> Ajouter le premier cours
                                </a>
                            </div>
                        <?php else: ?>
                            <!-- Vue par jour -->
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Jour</th>
                                            <th>Heure</th>
                                            <th>Classe</th>
                                            <th>Matière</th>
                                            <th>Salle</th>
                                            <th>Type</th>
                                            <th>Statut</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $days = ['monday' => 'Lundi', 'tuesday' => 'Mardi', 'wednesday' => 'Mercredi', 
                                                'thursday' => 'Jeudi', 'friday' => 'Vendredi', 'saturday' => 'Samedi', 'sunday' => 'Dimanche'];
                                        
                                        foreach ($schedules as $schedule): 
                                        ?>
                                            <tr>
                                                <td>
                                                    <span class="badge bg-primary"><?php echo $days[$schedule['day_of_week']]; ?></span>
                                                </td>
                                                <td>
                                                    <strong><?php echo formatTime($schedule['start_time']); ?> - <?php echo formatTime($schedule['end_time']); ?></strong>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo htmlspecialchars($schedule['class_name']); ?></span>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($schedule['subject_name']); ?></strong>
                                                </td>
                                                <td>
                                                    <?php if ($schedule['room']): ?>
                                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($schedule['room']); ?></span>
                                                    <?php else: ?>
                                                        <span class="text-muted">Non défini</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    $typeClass = [
                                                        'regular' => 'primary',
                                                        'exam' => 'warning',
                                                        'remedial' => 'info',
                                                        'extracurricular' => 'success'
                                                    ];
                                                    $typeText = [
                                                        'regular' => 'Régulier',
                                                        'exam' => 'Examen',
                                                        'remedial' => 'Rattrapage',
                                                        'extracurricular' => 'Extra-scolaire'
                                                    ];
                                                    ?>
                                                    <span class="badge bg-<?php echo $typeClass[$schedule['period_type']] ?? 'secondary'; ?>">
                                                        <?php echo $typeText[$schedule['period_type']] ?? $schedule['period_type']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php
                                                    $statusClass = [
                                                        'active' => 'success',
                                                        'inactive' => 'secondary',
                                                        'cancelled' => 'danger'
                                                    ];
                                                    $statusText = [
                                                        'active' => 'Actif',
                                                        'inactive' => 'Inactif',
                                                        'cancelled' => 'Annulé'
                                                    ];
                                                    ?>
                                                    <span class="badge bg-<?php echo $statusClass[$schedule['status']] ?? 'secondary'; ?>">
                                                        <?php echo $statusText[$schedule['status']] ?? $schedule['status']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <a href="edit-schedule.php?id=<?php echo $schedule['schedule_id']; ?>" 
                                                           class="btn btn-sm btn-outline-warning" 
                                                           data-bs-toggle="tooltip" title="Modifier">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                        <a href="delete-schedule.php?id=<?php echo $schedule['schedule_id']; ?>" 
                                                           class="btn btn-sm btn-outline-danger btn-delete" 
                                                           data-bs-toggle="tooltip" title="Supprimer">
                                                            <i class="bi bi-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Sélection d'un enseignant -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-calendar3 text-muted" style="font-size: 3rem;"></i>
                        <h4 class="text-muted mt-3">Sélectionnez un enseignant</h4>
                        <p class="text-muted">Choisissez un enseignant et une année académique pour voir son emploi du temps.</p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
