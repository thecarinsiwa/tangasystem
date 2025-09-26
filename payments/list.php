<?php
/**
 * Liste des paiements
 * Système de Gestion Scolaire - Tanga
 */

require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/Payment.php';
require_once '../classes/Currency.php';
require_once '../classes/Student.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Vérifier les permissions
if (!hasPermission('payments_view')) {
    header('Location: ../dashboard.php?error=permission_denied');
    exit;
}

$payment = new Payment();
$currency = new Currency();
$student = new Student();

// Récupérer les paramètres
$studentId = $_GET['student_id'] ?? null;
$academicYearId = $_GET['academic_year_id'] ?? null;
$status = $_GET['status'] ?? null;

// Récupérer les données
$payments = [];
$students = [];
$academicYears = [];
$currencies = [];

try {
    if ($studentId) {
        $payments = $payment->getStudentPayments($studentId, $academicYearId);
    }
    
    $students = $student->getStudents();
    $academicYears = $academicYear->getAcademicYears();
    $currencies = $currency->getCurrencies();
    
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
                        <li class="breadcrumb-item active">Gestion des paiements</li>
                    </ol>
                </div>
                <h4 class="page-title">Gestion des paiements</h4>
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
                case 'payment_created':
                    echo 'Paiement enregistré avec succès.';
                    break;
                case 'payment_updated':
                    echo 'Paiement mis à jour avec succès.';
                    break;
                case 'payment_deleted':
                    echo 'Paiement supprimé avec succès.';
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
                            <label for="academic_year_id" class="form-label">Année académique</label>
                            <select class="form-select" id="academic_year_id" name="academic_year_id">
                                <option value="">Toutes les années</option>
                                <?php foreach ($academicYears as $year): ?>
                                    <option value="<?= $year['academic_year_id'] ?>" 
                                            <?= $academicYearId == $year['academic_year_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($year['year_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label for="status" class="form-label">Statut</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">Tous les statuts</option>
                                <option value="completed" <?= $status == 'completed' ? 'selected' : '' ?>>Complété</option>
                                <option value="pending" <?= $status == 'pending' ? 'selected' : '' ?>>En attente</option>
                                <option value="cancelled" <?= $status == 'cancelled' ? 'selected' : '' ?>>Annulé</option>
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

    <!-- Statistiques -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Statistiques des paiements</h5>
                </div>
                <div class="card-body">
                    <?php
                    try {
                        $stats = $payment->getPaymentStatistics($academicYearId);
                    ?>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h3 class="text-primary"><?= number_format($stats['total_payments'] ?? 0, 2) ?></h3>
                                    <p class="text-muted">Total des paiements</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h3 class="text-success"><?= $stats['payments_count'] ?? 0 ?></h3>
                                    <p class="text-muted">Nombre de paiements</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h3 class="text-warning"><?= $stats['pending_invoices']['count'] ?? 0 ?></h3>
                                    <p class="text-muted">Factures en attente</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h3 class="text-info"><?= count($stats['by_currency'] ?? []) ?></h3>
                                    <p class="text-muted">Devises utilisées</p>
                                </div>
                            </div>
                        </div>
                    <?php } catch (Exception $e) {
                        echo '<p class="text-muted">Erreur lors du chargement des statistiques.</p>';
                    } ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Liste des paiements -->
    <?php if (!empty($payments)): ?>
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Paiements</h5>
                        <?php if (hasPermission('payments_create')): ?>
                            <a href="create-payment.php" class="btn btn-primary btn-sm">
                                <i class="mdi mdi-plus"></i> Nouveau paiement
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Numéro reçu</th>
                                        <th>Élève</th>
                                        <th>Facture</th>
                                        <th>Montant</th>
                                        <th>Méthode</th>
                                        <th>Date</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payments as $payment): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($payment['receipt_number']) ?></strong>
                                            </td>
                                            <td>
                                                <?php
                                                $student = null;
                                                foreach ($students as $s) {
                                                    if ($s['student_id'] == $payment['student_id']) {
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
                                            <td><?= htmlspecialchars($payment['invoice_number']) ?></td>
                                            <td>
                                                <strong><?= number_format($payment['amount_paid'], 2) ?></strong>
                                                <br><small class="text-muted"><?= htmlspecialchars($payment['currency_code']) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?= ucfirst($payment['payment_method']) ?>
                                                </span>
                                            </td>
                                            <td><?= date('d/m/Y', strtotime($payment['payment_date'])) ?></td>
                                            <td>
                                                <span class="badge bg-<?= $payment['status'] == 'completed' ? 'success' : ($payment['status'] == 'pending' ? 'warning' : 'danger') ?>">
                                                    <?= ucfirst($payment['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="view-payment.php?payment_id=<?= $payment['payment_id'] ?>" 
                                                       class="btn btn-outline-primary">
                                                        <i class="mdi mdi-eye"></i>
                                                    </a>
                                                    <a href="receipt.php?payment_id=<?= $payment['payment_id'] ?>" 
                                                       class="btn btn-outline-secondary" target="_blank">
                                                        <i class="mdi mdi-printer"></i>
                                                    </a>
                                                    <?php if (hasPermission('payments_edit')): ?>
                                                        <a href="edit-payment.php?payment_id=<?= $payment['payment_id'] ?>" 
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
                        <i class="mdi mdi-credit-card-outline text-muted" style="font-size: 4rem;"></i>
                        <h5 class="mt-3">Aucun paiement trouvé</h5>
                        <p class="text-muted">Utilisez les filtres ci-dessus pour afficher les paiements ou créez-en de nouveaux.</p>
                        <?php if (hasPermission('payments_create')): ?>
                            <a href="create-payment.php" class="btn btn-primary">
                                <i class="mdi mdi-plus"></i> Nouveau paiement
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
