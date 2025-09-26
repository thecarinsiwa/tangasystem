<?php
/**
 * Tableau de bord financier
 * Système de Gestion Scolaire - Tanga
 */

require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/Financial.php';
require_once '../classes/Payment.php';
require_once '../classes/Currency.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Vérifier les permissions
if (!hasPermission('financial_view')) {
    header('Location: ../dashboard.php?error=permission_denied');
    exit;
}

$financial = new Financial();
$payment = new Payment();
$currency = new Currency();

// Récupérer les paramètres
$academicYearId = $_GET['academic_year_id'] ?? null;
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-t');

// Récupérer les données
$statistics = [];
$cashAccounts = [];
$recentTransactions = [];
$alerts = [];
$revenuesByMonth = [];
$expensesByCategory = [];

try {
    $statistics = $financial->getFinancialStatistics($academicYearId);
    $cashAccounts = $financial->getCashAccounts();
    $alerts = $financial->checkFinancialAlerts();
    
    // Transactions récentes (tous comptes)
    $recentTransactions = [];
    foreach ($cashAccounts as $account) {
        $transactions = $financial->getAccountTransactions($account['account_id'], 5);
        $recentTransactions = array_merge($recentTransactions, $transactions);
    }
    
    // Trier par date
    usort($recentTransactions, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    
    $recentTransactions = array_slice($recentTransactions, 0, 10);
    
    $revenuesByMonth = $statistics['revenues_by_month'] ?? [];
    $expensesByCategory = $statistics['expenses_by_category'] ?? [];
    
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
                        <li class="breadcrumb-item active">Gestion financière</li>
                    </ol>
                </div>
                <h4 class="page-title">Tableau de bord financier</h4>
            </div>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="mdi mdi-alert-circle"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- Alertes -->
    <?php if (!empty($alerts)): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="mdi mdi-alert-circle text-warning"></i> Alertes financières
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($alerts as $alert): ?>
                            <div class="alert alert-<?= $alert['priority'] == 'danger' ? 'danger' : 'warning' ?> alert-dismissible fade show">
                                <strong><?= htmlspecialchars($alert['title']) ?>:</strong>
                                <?= htmlspecialchars($alert['message']) ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Statistiques principales -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avatar-sm rounded bg-success">
                                <span class="avatar-title rounded">
                                    <i class="mdi mdi-trending-up font-size-24"></i>
                                </span>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Revenus totaux</p>
                            <h4 class="mb-0"><?= number_format($statistics['total_revenues'] ?? 0, 2) ?></h4>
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
                            <div class="avatar-sm rounded bg-danger">
                                <span class="avatar-title rounded">
                                    <i class="mdi mdi-trending-down font-size-24"></i>
                                </span>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Dépenses totales</p>
                            <h4 class="mb-0"><?= number_format($statistics['total_expenses'] ?? 0, 2) ?></h4>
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
                            <div class="avatar-sm rounded bg-<?= ($statistics['net_income'] ?? 0) >= 0 ? 'success' : 'danger' ?>">
                                <span class="avatar-title rounded">
                                    <i class="mdi mdi-<?= ($statistics['net_income'] ?? 0) >= 0 ? 'plus' : 'minus' ?> font-size-24"></i>
                                </span>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Bénéfice net</p>
                            <h4 class="mb-0"><?= number_format($statistics['net_income'] ?? 0, 2) ?></h4>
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
                                    <i class="mdi mdi-account-multiple font-size-24"></i>
                                </span>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Transactions</p>
                            <h4 class="mb-0"><?= ($statistics['revenues_count'] ?? 0) + ($statistics['expenses_count'] ?? 0) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Comptes de caisse -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Comptes de caisse</h5>
                    <?php if (hasPermission('financial_manage')): ?>
                        <a href="cash-accounts.php" class="btn btn-primary btn-sm">
                            <i class="mdi mdi-plus"></i> Gérer les comptes
                        </a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach ($cashAccounts as $account): ?>
                            <div class="col-md-4 mb-3">
                                <div class="card border">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="card-title"><?= htmlspecialchars($account['account_name']) ?></h6>
                                                <p class="text-muted mb-1"><?= htmlspecialchars($account['account_type']) ?></p>
                                                <h4 class="text-<?= $account['current_balance'] >= 0 ? 'success' : 'danger' ?>">
                                                    <?= number_format($account['current_balance'], 2) ?> <?= htmlspecialchars($account['currency_code']) ?>
                                                </h4>
                                            </div>
                                            <div class="text-end">
                                                <small class="text-muted">
                                                    Revenus: <?= number_format($account['total_income'], 2) ?><br>
                                                    Dépenses: <?= number_format($account['total_expense'], 2) ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Graphiques -->
    <div class="row mb-4">
        <!-- Revenus par mois -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Revenus par mois</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($revenuesByMonth)): ?>
                        <canvas id="revenuesChart" height="300"></canvas>
                    <?php else: ?>
                        <p class="text-muted text-center">Aucune donnée de revenus disponible.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Dépenses par catégorie -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Dépenses par catégorie</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($expensesByCategory)): ?>
                        <canvas id="expensesChart" height="300"></canvas>
                    <?php else: ?>
                        <p class="text-muted text-center">Aucune donnée de dépenses disponible.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Transactions récentes -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Transactions récentes</h5>
                    <a href="transactions.php" class="btn btn-outline-primary btn-sm">
                        <i class="mdi mdi-eye"></i> Voir toutes
                    </a>
                </div>
                <div class="card-body">
                    <?php if (!empty($recentTransactions)): ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Compte</th>
                                        <th>Type</th>
                                        <th>Description</th>
                                        <th>Montant</th>
                                        <th>Devise</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentTransactions as $transaction): ?>
                                        <tr>
                                            <td><?= date('d/m/Y H:i', strtotime($transaction['created_at'])) ?></td>
                                            <td>
                                                <?php
                                                $account = null;
                                                foreach ($cashAccounts as $acc) {
                                                    if ($acc['account_id'] == $transaction['account_id']) {
                                                        $account = $acc;
                                                        break;
                                                    }
                                                }
                                                echo $account ? htmlspecialchars($account['account_name']) : 'Compte inconnu';
                                                ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $transaction['transaction_type'] == 'income' ? 'success' : 'danger' ?>">
                                                    <?= $transaction['transaction_type'] == 'income' ? 'Entrée' : 'Sortie' ?>
                                                </span>
                                            </td>
                                            <td><?= htmlspecialchars($transaction['description']) ?></td>
                                            <td>
                                                <strong class="text-<?= $transaction['transaction_type'] == 'income' ? 'success' : 'danger' ?>">
                                                    <?= $transaction['transaction_type'] == 'income' ? '+' : '-' ?><?= number_format($transaction['amount'], 2) ?>
                                                </strong>
                                            </td>
                                            <td><?= htmlspecialchars($transaction['currency_code']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="mdi mdi-cash-multiple text-muted" style="font-size: 3rem;"></i>
                            <h5 class="mt-3">Aucune transaction</h5>
                            <p class="text-muted">Aucune transaction récente trouvée.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Graphique des revenus par mois
<?php if (!empty($revenuesByMonth)): ?>
const revenuesCtx = document.getElementById('revenuesChart').getContext('2d');
const revenuesChart = new Chart(revenuesCtx, {
    type: 'line',
    data: {
        labels: [<?= implode(',', array_map(function($item) { return "'" . $item['month'] . "'"; }, $revenuesByMonth)) ?>],
        datasets: [{
            label: 'Revenus',
            data: [<?= implode(',', array_column($revenuesByMonth, 'total')) ?>],
            borderColor: 'rgb(75, 192, 192)',
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            tension: 0.1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
<?php endif; ?>

// Graphique des dépenses par catégorie
<?php if (!empty($expensesByCategory)): ?>
const expensesCtx = document.getElementById('expensesChart').getContext('2d');
const expensesChart = new Chart(expensesCtx, {
    type: 'doughnut',
    data: {
        labels: [<?= implode(',', array_map(function($item) { return "'" . $item['category_name'] . "'"; }, $expensesByCategory)) ?>],
        datasets: [{
            data: [<?= implode(',', array_column($expensesByCategory, 'total')) ?>],
            backgroundColor: [
                '#FF6384',
                '#36A2EB',
                '#FFCE56',
                '#4BC0C0',
                '#9966FF',
                '#FF9F40'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false
    }
});
<?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?>
