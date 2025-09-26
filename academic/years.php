<?php
/**
 * Gestion des années académiques
 * Système de Gestion Scolaire - Tanga
 */

require_once '../includes/header.php';
require_once '../classes/AcademicYear.php';

// Vérifier les permissions
if (!hasPermission('academic.view')) {
    setFlashMessage('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
    redirect('dashboard.php');
}

$academicYearManager = new AcademicYear();

// Actions
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? '';

if ($action === 'set_current' && $id) {
    if (hasPermission('academic.edit')) {
        try {
            $academicYearManager->setCurrent($id);
            setFlashMessage('success', 'Année académique définie comme active.');
        } catch (Exception $e) {
            setFlashMessage('error', 'Erreur: ' . $e->getMessage());
        }
    } else {
        setFlashMessage('error', 'Vous n\'avez pas la permission d\'effectuer cette action.');
    }
    redirect('years.php');
}

if ($action === 'close' && $id) {
    if (hasPermission('academic.edit')) {
        try {
            $academicYearManager->close($id);
            setFlashMessage('success', 'Année académique clôturée avec succès.');
        } catch (Exception $e) {
            setFlashMessage('error', 'Erreur: ' . $e->getMessage());
        }
    } else {
        setFlashMessage('error', 'Vous n\'avez pas la permission d\'effectuer cette action.');
    }
    redirect('years.php');
}

if ($action === 'archive' && $id) {
    if (hasPermission('academic.edit')) {
        try {
            $academicYearManager->archive($id);
            setFlashMessage('success', 'Année académique archivée avec succès.');
        } catch (Exception $e) {
            setFlashMessage('error', 'Erreur: ' . $e->getMessage());
        }
    } else {
        setFlashMessage('error', 'Vous n\'avez pas la permission d\'effectuer cette action.');
    }
    redirect('years.php');
}

// Récupérer les années académiques
$academicYears = $academicYearManager->getAll();
$currentYear = $academicYearManager->getCurrent();

$pageTitle = 'Années Académiques';
?>

<div class="page-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col">
                <h1><?php echo $pageTitle; ?></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Tableau de bord</a></li>
                        <li class="breadcrumb-item active">Années académiques</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <!-- Année académique active -->
    <?php if ($currentYear): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-success">
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-star-fill"></i> Année académique active
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <h4 class="text-success"><?php echo htmlspecialchars($currentYear['year_name']); ?></h4>
                            <p class="mb-2">
                                <i class="bi bi-calendar-range"></i>
                                Du <?php echo formatDate($currentYear['start_date']); ?> au <?php echo formatDate($currentYear['end_date']); ?>
                            </p>
                            <p class="mb-2">
                                <i class="bi bi-book"></i>
                                <?php echo $currentYear['school_days']; ?> jours d'école
                            </p>
                            <?php if ($currentYear['enrollment_start'] && $currentYear['enrollment_end']): ?>
                                <p class="mb-0">
                                    <i class="bi bi-person-plus"></i>
                                    Inscriptions du <?php echo formatDate($currentYear['enrollment_start']); ?> au <?php echo formatDate($currentYear['enrollment_end']); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="btn-group">
                                <a href="periods.php?year_id=<?php echo $currentYear['academic_year_id']; ?>" 
                                   class="btn btn-outline-success">
                                    <i class="bi bi-calendar3"></i> Périodes
                                </a>
                                <?php if (hasPermission('academic.edit')): ?>
                                    <a href="edit-year.php?id=<?php echo $currentYear['academic_year_id']; ?>" 
                                       class="btn btn-outline-warning">
                                        <i class="bi bi-pencil"></i> Modifier
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Actions -->
    <div class="row mb-4">
        <div class="col-md-6">
            <h5>Gestion des années académiques</h5>
            <p class="text-muted">Configurez les années scolaires et leurs périodes.</p>
        </div>
        <div class="col-md-6 text-end">
            <?php if (hasPermission('academic.create')): ?>
                <a href="create-year.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Nouvelle année académique
                </a>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Liste des années académiques -->
    <div class="row">
        <?php foreach ($academicYears as $year): ?>
            <div class="col-lg-6 col-xl-4 mb-4">
                <div class="card h-100 <?php echo $year['is_current'] ? 'border-success' : ''; ?>">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="card-title mb-0">
                            <?php echo htmlspecialchars($year['year_name']); ?>
                            <?php if ($year['is_current']): ?>
                                <span class="badge bg-success ms-2">Active</span>
                            <?php endif; ?>
                        </h6>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-three-dots-vertical"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="view-year.php?id=<?php echo $year['academic_year_id']; ?>">
                                    <i class="bi bi-eye"></i> Voir
                                </a></li>
                                <li><a class="dropdown-item" href="periods.php?year_id=<?php echo $year['academic_year_id']; ?>">
                                    <i class="bi bi-calendar3"></i> Périodes
                                </a></li>
                                <?php if (hasPermission('academic.edit')): ?>
                                    <li><a class="dropdown-item" href="edit-year.php?id=<?php echo $year['academic_year_id']; ?>">
                                        <i class="bi bi-pencil"></i> Modifier
                                    </a></li>
                                    <?php if (!$year['is_current']): ?>
                                        <li><a class="dropdown-item" href="?action=set_current&id=<?php echo $year['academic_year_id']; ?>" 
                                               onclick="return confirm('Définir cette année comme active ?')">
                                            <i class="bi bi-star"></i> Définir comme active
                                        </a></li>
                                    <?php endif; ?>
                                    <?php if ($year['status'] === 'active' && !$year['is_current']): ?>
                                        <li><a class="dropdown-item" href="?action=close&id=<?php echo $year['academic_year_id']; ?>" 
                                               onclick="return confirm('Clôturer cette année académique ?')">
                                            <i class="bi bi-lock"></i> Clôturer
                                        </a></li>
                                    <?php endif; ?>
                                    <?php if ($year['status'] === 'completed'): ?>
                                        <li><a class="dropdown-item" href="?action=archive&id=<?php echo $year['academic_year_id']; ?>" 
                                               onclick="return confirm('Archiver cette année académique ?')">
                                            <i class="bi bi-archive"></i> Archiver
                                        </a></li>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row text-center mb-3">
                            <div class="col-4">
                                <div class="text-primary">
                                    <i class="bi bi-calendar-range" style="font-size: 1.5rem;"></i>
                                </div>
                                <small class="text-muted">Période</small>
                                <div class="fw-bold">
                                    <?php echo formatDate($year['start_date'], 'M Y'); ?><br>
                                    <small><?php echo formatDate($year['end_date'], 'M Y'); ?></small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="text-info">
                                    <i class="bi bi-calendar3" style="font-size: 1.5rem;"></i>
                                </div>
                                <small class="text-muted">Périodes</small>
                                <div class="fw-bold"><?php echo $year['periods_count']; ?></div>
                            </div>
                            <div class="col-4">
                                <div class="text-success">
                                    <i class="bi bi-book" style="font-size: 1.5rem;"></i>
                                </div>
                                <small class="text-muted">Jours</small>
                                <div class="fw-bold"><?php echo $year['school_days']; ?></div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <span class="badge bg-<?php 
                                echo match($year['status']) {
                                    'planning' => 'secondary',
                                    'active' => 'success',
                                    'completed' => 'info',
                                    'archived' => 'dark',
                                    default => 'secondary'
                                };
                            ?>">
                                <?php echo ucfirst($year['status']); ?>
                            </span>
                        </div>
                        
                        <?php if ($year['enrollment_start'] && $year['enrollment_end']): ?>
                            <div class="alert alert-info py-2 mb-0">
                                <small>
                                    <i class="bi bi-person-plus"></i>
                                    Inscriptions: <?php echo formatDate($year['enrollment_start']); ?> - <?php echo formatDate($year['enrollment_end']); ?>
                                </small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <?php if (empty($academicYears)): ?>
        <div class="text-center py-5">
            <i class="bi bi-calendar-x text-muted" style="font-size: 3rem;"></i>
            <h4 class="text-muted mt-3">Aucune année académique</h4>
            <p class="text-muted">Commencez par créer votre première année académique.</p>
            <?php if (hasPermission('academic.create')): ?>
                <a href="create-year.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Créer la première année
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
