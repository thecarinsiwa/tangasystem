<?php
/**
 * Tableau de bord principal
 * Système de Gestion Scolaire - Tanga
 */

require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/Student.php';
require_once 'classes/Teacher.php';
require_once 'classes/Payment.php';
require_once 'classes/Grade.php';
require_once 'classes/Library.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}

$student = new Student();
$teacher = new Teacher();
$payment = new Payment();
$grade = new Grade();
$library = new Library();

// Récupérer les données selon le rôle
$userRole = $_SESSION['user_role'] ?? 'student';
$dashboardData = [];

try {
    switch ($userRole) {
        case 'admin':
            $dashboardData = getAdminDashboardData();
            break;
        case 'teacher':
            $dashboardData = getTeacherDashboardData();
            break;
        case 'student':
            $dashboardData = getStudentDashboardData();
            break;
        case 'parent':
            $dashboardData = getParentDashboardData();
            break;
        default:
            $dashboardData = getDefaultDashboardData();
    }
} catch (Exception $e) {
    $error = 'Erreur lors du chargement des données: ' . $e->getMessage();
    logMessage('error', $error);
}

function getAdminDashboardData() {
    global $student, $teacher, $payment, $grade, $library;
    
    $data = [];
    
    try {
        // Statistiques générales
        $students = $student->getStudents();
        $teachers = $teacher->getTeachers();
        $paymentStats = $payment->getPaymentStatistics();
        $libraryStats = $library->getLibraryStatistics();
        
        $data['total_students'] = count($students);
        $data['total_teachers'] = count($teachers);
        $data['total_revenues'] = $paymentStats['total_revenues'] ?? 0;
        $data['total_payments'] = $paymentStats['payments_count'] ?? 0;
        $data['library_resources'] = $libraryStats['total_resources'] ?? 0;
        $data['active_loans'] = $libraryStats['active_loans'] ?? 0;
        
        // Dernières activités
        $data['recent_payments'] = $payment->getStudentPayments(null, null);
        $data['recent_payments'] = array_slice($data['recent_payments'], 0, 5);
        
        // Alertes
        $data['overdue_loans'] = $library->getOverdueLoans();
        $data['overdue_loans'] = array_slice($data['overdue_loans'], 0, 5);
        
    } catch (Exception $e) {
        logMessage('error', 'Erreur données admin: ' . $e->getMessage());
    }
    
    return $data;
}

function getTeacherDashboardData() {
    global $grade;
    
    $data = [];
    
    try {
        // Classes de l'enseignant
        $data['my_classes'] = []; // À implémenter selon la structure
        
        // Notes récentes
        $data['recent_grades'] = []; // À implémenter selon la structure
        
        // Évaluations à venir
        $data['upcoming_evaluations'] = []; // À implémenter selon la structure
        
    } catch (Exception $e) {
        logMessage('error', 'Erreur données enseignant: ' . $e->getMessage());
    }
    
    return $data;
}

function getStudentDashboardData() {
    global $grade, $payment;
    
    $data = [];
    
    try {
        $studentId = $_SESSION['student_id'] ?? null;
        
        if ($studentId) {
            // Notes récentes
            $data['recent_grades'] = $grade->getStudentGrades($studentId);
            $data['recent_grades'] = array_slice($data['recent_grades'], 0, 5);
            
            // Paiements
            $data['recent_payments'] = $payment->getStudentPayments($studentId);
            $data['recent_payments'] = array_slice($data['recent_payments'], 0, 5);
            
            // Bulletins
            $data['report_cards'] = $grade->getStudentReportCards($studentId);
            $data['report_cards'] = array_slice($data['report_cards'], 0, 3);
        }
        
    } catch (Exception $e) {
        logMessage('error', 'Erreur données élève: ' . $e->getMessage());
    }
    
    return $data;
}

function getParentDashboardData() {
    global $grade, $payment;
    
    $data = [];
    
    try {
        $parentId = $_SESSION['parent_id'] ?? null;
        
        if ($parentId) {
            // Enfants du parent
            $data['children'] = []; // À implémenter selon la structure
            
            // Performances des enfants
            $data['children_performance'] = []; // À implémenter selon la structure
            
            // Paiements des enfants
            $data['children_payments'] = []; // À implémenter selon la structure
        }
        
    } catch (Exception $e) {
        logMessage('error', 'Erreur données parent: ' . $e->getMessage());
    }
    
    return $data;
}

function getDefaultDashboardData() {
    return [
        'message' => 'Bienvenue dans le système de gestion scolaire'
    ];
}

include 'includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item active">Tableau de bord</li>
                    </ol>
                </div>
                <h4 class="page-title">
                    Tableau de bord - <?= ucfirst($userRole) ?>
                </h4>
            </div>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="mdi mdi-alert-circle"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($userRole == 'admin'): ?>
        <!-- Tableau de bord administrateur -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="avatar-sm rounded bg-primary">
                                    <span class="avatar-title rounded">
                                        <i class="mdi mdi-account-group font-size-24"></i>
                                    </span>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <p class="text-muted mb-1">Élèves</p>
                                <h4 class="mb-0"><?= $dashboardData['total_students'] ?? 0 ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="avatar-sm rounded bg-success">
                                    <span class="avatar-title rounded">
                                        <i class="mdi mdi-account-tie font-size-24"></i>
                                    </span>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <p class="text-muted mb-1">Enseignants</p>
                                <h4 class="mb-0"><?= $dashboardData['total_teachers'] ?? 0 ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="avatar-sm rounded bg-info">
                                    <span class="avatar-title rounded">
                                        <i class="mdi mdi-credit-card font-size-24"></i>
                                    </span>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <p class="text-muted mb-1">Revenus</p>
                                <h4 class="mb-0"><?= number_format($dashboardData['total_revenues'] ?? 0, 2) ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="avatar-sm rounded bg-warning">
                                    <span class="avatar-title rounded">
                                        <i class="mdi mdi-book font-size-24"></i>
                                    </span>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <p class="text-muted mb-1">Ressources</p>
                                <h4 class="mb-0"><?= $dashboardData['library_resources'] ?? 0 ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Paiements récents -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Paiements récents</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($dashboardData['recent_payments'])): ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Élève</th>
                                            <th>Montant</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($dashboardData['recent_payments'] as $payment): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($payment['first_name'] ?? '') ?> <?= htmlspecialchars($payment['last_name'] ?? '') ?></td>
                                                <td><?= number_format($payment['amount_paid'], 2) ?> <?= htmlspecialchars($payment['currency_code'] ?? '') ?></td>
                                                <td><?= date('d/m/Y', strtotime($payment['payment_date'])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">Aucun paiement récent.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Emprunts en retard -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Emprunts en retard</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($dashboardData['overdue_loans'])): ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Emprunteur</th>
                                            <th>Livre</th>
                                            <th>Retard</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($dashboardData['overdue_loans'] as $loan): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($loan['first_name']) ?> <?= htmlspecialchars($loan['last_name']) ?></td>
                                                <td><?= htmlspecialchars($loan['title']) ?></td>
                                                <td><span class="badge bg-danger"><?= $loan['days_overdue'] ?> jours</span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">Aucun emprunt en retard.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($userRole == 'teacher'): ?>
        <!-- Tableau de bord enseignant -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Tableau de bord enseignant</h5>
                        <p class="card-text">Fonctionnalités pour les enseignants en cours de développement.</p>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($userRole == 'student'): ?>
        <!-- Tableau de bord élève -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Mes notes récentes</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($dashboardData['recent_grades'])): ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Matière</th>
                                            <th>Note</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($dashboardData['recent_grades'] as $grade): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($grade['subject_name'] ?? '') ?></td>
                                                <td>
                                                    <span class="badge bg-<?= $grade['grade_letter'] >= 'C' ? 'success' : 'danger' ?>">
                                                        <?= $grade['marks_obtained'] ?> / <?= $grade['max_marks'] ?>
                                                    </span>
                                                </td>
                                                <td><?= date('d/m/Y', strtotime($grade['evaluation_date'])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">Aucune note récente.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Mes paiements récents</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($dashboardData['recent_payments'])): ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Facture</th>
                                            <th>Montant</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($dashboardData['recent_payments'] as $payment): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($payment['invoice_number'] ?? '') ?></td>
                                                <td><?= number_format($payment['amount_paid'], 2) ?> <?= htmlspecialchars($payment['currency_code'] ?? '') ?></td>
                                                <td><?= date('d/m/Y', strtotime($payment['payment_date'])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">Aucun paiement récent.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($userRole == 'parent'): ?>
        <!-- Tableau de bord parent -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Tableau de bord parent</h5>
                        <p class="card-text">Fonctionnalités pour les parents en cours de développement.</p>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- Tableau de bord par défaut -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Bienvenue dans le système de gestion scolaire</h5>
                        <p class="card-text">Sélectionnez une option dans le menu pour commencer.</p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>