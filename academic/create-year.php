<?php
/**
 * Création d'une nouvelle année académique
 * Système de Gestion Scolaire - Tanga
 */

require_once '../includes/header.php';
require_once '../classes/AcademicYear.php';

// Vérifier les permissions
if (!hasPermission('academic.create')) {
    setFlashMessage('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
    redirect('dashboard.php');
}

$academicYearManager = new AcademicYear();

$error = '';
$success = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'year_name' => sanitizeInput($_POST['year_name'] ?? ''),
        'start_date' => $_POST['start_date'] ?? '',
        'end_date' => $_POST['end_date'] ?? '',
        'enrollment_start' => $_POST['enrollment_start'] ?? '',
        'enrollment_end' => $_POST['enrollment_end'] ?? '',
        'school_days' => (int)($_POST['school_days'] ?? 180),
        'holidays' => json_decode($_POST['holidays'] ?? '[]', true),
        'generate_periods' => isset($_POST['generate_periods']),
        'set_current' => isset($_POST['set_current'])
    ];
    
    // Validation
    if (empty($data['year_name']) || empty($data['start_date']) || empty($data['end_date'])) {
        $error = 'Veuillez remplir tous les champs obligatoires.';
    } elseif (strtotime($data['start_date']) >= strtotime($data['end_date'])) {
        $error = 'La date de fin doit être postérieure à la date de début.';
    } elseif ($data['enrollment_start'] && $data['enrollment_end'] && 
              strtotime($data['enrollment_start']) >= strtotime($data['enrollment_end'])) {
        $error = 'La date de fin des inscriptions doit être postérieure à la date de début.';
    } else {
        try {
            $academicYearId = $academicYearManager->create($data);
            
            // Générer les périodes par défaut si demandé
            if ($data['generate_periods']) {
                $academicYearManager->generateDefaultPeriods($academicYearId, $data['year_name']);
            }
            
            // Définir comme année active si demandé
            if ($data['set_current']) {
                $academicYearManager->setCurrent($academicYearId);
            }
            
            setFlashMessage('success', 'Année académique créée avec succès.');
            redirect('view-year.php?id=' . $academicYearId);
            
        } catch (Exception $e) {
            logMessage('error', 'Erreur création année académique: ' . $e->getMessage());
            $error = 'Une erreur est survenue lors de la création de l\'année académique.';
        }
    }
}

$pageTitle = 'Nouvelle Année Académique';
?>

<div class="page-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col">
                <h1><?php echo $pageTitle; ?></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Tableau de bord</a></li>
                        <li class="breadcrumb-item"><a href="years.php">Années académiques</a></li>
                        <li class="breadcrumb-item active">Nouvelle année</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-calendar-plus"></i> Informations de l'année académique
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" novalidate id="yearForm">
                        <div class="row">
                            <!-- Informations de base -->
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">
                                    <i class="bi bi-info-circle"></i> Informations générales
                                </h6>
                                
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="year_name" name="year_name" 
                                           placeholder="Nom de l'année" required 
                                           value="<?php echo htmlspecialchars($_POST['year_name'] ?? ''); ?>">
                                    <label for="year_name">Nom de l'année *</label>
                                    <div class="form-text">Ex: 2023-2024</div>
                                </div>
                                
                                <div class="form-floating mb-3">
                                    <input type="date" class="form-control" id="start_date" name="start_date" 
                                           required value="<?php echo htmlspecialchars($_POST['start_date'] ?? ''); ?>">
                                    <label for="start_date">Date de début *</label>
                                </div>
                                
                                <div class="form-floating mb-3">
                                    <input type="date" class="form-control" id="end_date" name="end_date" 
                                           required value="<?php echo htmlspecialchars($_POST['end_date'] ?? ''); ?>">
                                    <label for="end_date">Date de fin *</label>
                                </div>
                                
                                <div class="form-floating mb-3">
                                    <input type="number" class="form-control" id="school_days" name="school_days" 
                                           min="1" max="365" value="<?php echo htmlspecialchars($_POST['school_days'] ?? '180'); ?>">
                                    <label for="school_days">Nombre de jours d'école</label>
                                </div>
                            </div>
                            
                            <!-- Période d'inscription -->
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">
                                    <i class="bi bi-person-plus"></i> Période d'inscription
                                </h6>
                                
                                <div class="form-floating mb-3">
                                    <input type="date" class="form-control" id="enrollment_start" name="enrollment_start" 
                                           value="<?php echo htmlspecialchars($_POST['enrollment_start'] ?? ''); ?>">
                                    <label for="enrollment_start">Début des inscriptions</label>
                                </div>
                                
                                <div class="form-floating mb-3">
                                    <input type="date" class="form-control" id="enrollment_end" name="enrollment_end" 
                                           value="<?php echo htmlspecialchars($_POST['enrollment_end'] ?? ''); ?>">
                                    <label for="enrollment_end">Fin des inscriptions</label>
                                </div>
                                
                                <div class="alert alert-info">
                                    <small>
                                        <i class="bi bi-info-circle"></i>
                                        Les dates d'inscription sont optionnelles. Si non définies, les inscriptions seront ouvertes en permanence.
                                    </small>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Jours fériés -->
                        <div class="row">
                            <div class="col-12">
                                <h6 class="text-primary mb-3">
                                    <i class="bi bi-calendar-event"></i> Jours fériés et vacances
                                </h6>
                                
                                <div id="holidays-container">
                                    <div class="row mb-2">
                                        <div class="col-md-4">
                                            <input type="text" class="form-control holiday-name" placeholder="Nom (ex: Noël)">
                                        </div>
                                        <div class="col-md-3">
                                            <input type="date" class="form-control holiday-start" placeholder="Date de début">
                                        </div>
                                        <div class="col-md-3">
                                            <input type="date" class="form-control holiday-end" placeholder="Date de fin">
                                        </div>
                                        <div class="col-md-2">
                                            <button type="button" class="btn btn-outline-danger btn-sm remove-holiday">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <button type="button" class="btn btn-outline-primary btn-sm" id="add-holiday">
                                    <i class="bi bi-plus"></i> Ajouter un jour férié
                                </button>
                                
                                <input type="hidden" name="holidays" id="holidays-input">
                            </div>
                        </div>
                        
                        <!-- Options -->
                        <div class="row">
                            <div class="col-12">
                                <h6 class="text-primary mb-3">
                                    <i class="bi bi-gear"></i> Options
                                </h6>
                                
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="generate_periods" name="generate_periods" 
                                           <?php echo isset($_POST['generate_periods']) ? 'checked' : 'checked'; ?>>
                                    <label class="form-check-label" for="generate_periods">
                                        Générer automatiquement les périodes (3 trimestres)
                                    </label>
                                </div>
                                
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="set_current" name="set_current" 
                                           <?php echo isset($_POST['set_current']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="set_current">
                                        Définir comme année académique active
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-end gap-2">
                            <a href="years.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left"></i> Annuler
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle"></i> Créer l'année académique
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="bi bi-info-circle"></i> Informations
                    </h6>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h6>Champs obligatoires</h6>
                        <ul class="mb-0">
                            <li>Nom de l'année</li>
                            <li>Date de début</li>
                            <li>Date de fin</li>
                        </ul>
                    </div>
                    
                    <div class="alert alert-warning">
                        <h6>Périodes automatiques</h6>
                        <p class="mb-0">Si activé, 3 trimestres seront créés automatiquement avec des dates approximatives.</p>
                    </div>
                    
                    <div class="alert alert-success">
                        <h6>Année active</h6>
                        <p class="mb-0">L'année active est celle utilisée par défaut pour les nouvelles inscriptions et données.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('yearForm');
    const startDate = document.getElementById('start_date');
    const endDate = document.getElementById('end_date');
    const enrollmentStart = document.getElementById('enrollment_start');
    const enrollmentEnd = document.getElementById('enrollment_end');
    const holidaysContainer = document.getElementById('holidays-container');
    const holidaysInput = document.getElementById('holidays-input');
    const addHolidayBtn = document.getElementById('add-holiday');
    
    // Validation des dates
    function validateDates() {
        if (startDate.value && endDate.value) {
            if (new Date(startDate.value) >= new Date(endDate.value)) {
                endDate.setCustomValidity('La date de fin doit être postérieure à la date de début');
            } else {
                endDate.setCustomValidity('');
            }
        }
        
        if (enrollmentStart.value && enrollmentEnd.value) {
            if (new Date(enrollmentStart.value) >= new Date(enrollmentEnd.value)) {
                enrollmentEnd.setCustomValidity('La date de fin des inscriptions doit être postérieure à la date de début');
            } else {
                enrollmentEnd.setCustomValidity('');
            }
        }
    }
    
    startDate.addEventListener('change', validateDates);
    endDate.addEventListener('change', validateDates);
    enrollmentStart.addEventListener('change', validateDates);
    enrollmentEnd.addEventListener('change', validateDates);
    
    // Gestion des jours fériés
    function addHolidayRow() {
        const row = document.createElement('div');
        row.className = 'row mb-2';
        row.innerHTML = `
            <div class="col-md-4">
                <input type="text" class="form-control holiday-name" placeholder="Nom (ex: Noël)">
            </div>
            <div class="col-md-3">
                <input type="date" class="form-control holiday-start" placeholder="Date de début">
            </div>
            <div class="col-md-3">
                <input type="date" class="form-control holiday-end" placeholder="Date de fin">
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-outline-danger btn-sm remove-holiday">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        `;
        
        holidaysContainer.appendChild(row);
        updateHolidaysInput();
    }
    
    function removeHolidayRow(button) {
        button.closest('.row').remove();
        updateHolidaysInput();
    }
    
    function updateHolidaysInput() {
        const holidays = [];
        const rows = holidaysContainer.querySelectorAll('.row');
        
        rows.forEach(row => {
            const name = row.querySelector('.holiday-name').value;
            const start = row.querySelector('.holiday-start').value;
            const end = row.querySelector('.holiday-end').value;
            
            if (name && start && end) {
                holidays.push({
                    name: name,
                    start: start,
                    end: end
                });
            }
        });
        
        holidaysInput.value = JSON.stringify(holidays);
    }
    
    addHolidayBtn.addEventListener('click', addHolidayRow);
    
    holidaysContainer.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-holiday')) {
            removeHolidayRow(e.target);
        }
    });
    
    holidaysContainer.addEventListener('input', updateHolidaysInput);
    
    // Validation du formulaire
    form.addEventListener('submit', function(e) {
        if (!form.checkValidity()) {
            e.preventDefault();
            form.classList.add('was-validated');
        }
    });
});
</script>
