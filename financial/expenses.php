<?php
/**
 * Gestion des dépenses
 * Système de Gestion Scolaire - Tanga
 */

require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/Financial.php';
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
$currency = new Currency();

// Récupérer les paramètres
$categoryId = $_GET['category_id'] ?? '';
$accountId = $_GET['account_id'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

// Récupérer les données
$expenses = [];
$categories = [];
$cashAccounts = [];
$currencies = [];

try {
    $filters = [];
    if ($categoryId) $filters['category_id'] = $categoryId;
    if ($accountId) $filters['account_id'] = $accountId;
    if ($dateFrom) $filters['date_from'] = $dateFrom;
    if ($dateTo) $filters['date_to'] = $dateTo;
    
    $expenses = $financial->getExpenses($filters);
    $categories = $financial->getExpenseCategories();
    $cashAccounts = $financial->getCashAccounts();
    $currencies = $currency->getCurrencies();
    
} catch (Exception $e) {
    $error = 'Erreur lors du chargement des données: ' . $e->getMessage();
    logMessage('error', $error);
}

// Traitement du formulaire de création de dépense
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'create_expense') {
    try {
        $data = [
            'category_id' => $_POST['category_id'],
            'account_id' => $_POST['account_id'],
            'amount' => $_POST['amount'],
            'currency_id' => $_POST['currency_id'],
            'description' => $_POST['description'],
            'expense_date' => $_POST['expense_date'],
            'reference_number' => $_POST['reference_number'] ?: null
        ];
        
        $expenseId = $financial->recordExpense($data);
        
        // Log de l'action
        logMessage('info', "Dépense enregistrée: {$data['description']} - {$data['amount']} (ID: $expenseId)");
        
        header('Location: expenses.php?success=expense_created');
        exit;
        
    } catch (Exception $e) {
        $error = 'Erreur lors de l\'enregistrement de la dépense: ' . $e->getMessage();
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
                        <li class="breadcrumb-item"><a href="dashboard.php">Gestion financière</a></li>
                        <li class="breadcrumb-item active">Dépenses</li>
                    </ol>
                </div>
                <h4 class="page-title">Gestion des dépenses</h4>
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
                case 'expense_created':
                    echo 'Dépense enregistrée avec succès.';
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
                            <label for="category_id" class="form-label">Catégorie</label>
                            <select class="form-select" id="category_id" name="category_id">
                                <option value="">Toutes les catégories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['category_id'] ?>" 
                                            <?= $categoryId == $cat['category_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['category_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label for="account_id" class="form-label">Compte</label>
                            <select class="form-select" id="account_id" name="account_id">
                                <option value="">Tous les comptes</option>
                                <?php foreach ($cashAccounts as $acc): ?>
                                    <option value="<?= $acc['account_id'] ?>" 
                                            <?= $accountId == $acc['account_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($acc['account_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label for="date_from" class="form-label">Date début</label>
                            <input type="date" class="form-control" id="date_from" name="date_from" 
                                   value="<?= htmlspecialchars($dateFrom) ?>">
                        </div>
                        
                        <div class="col-md-2">
                            <label for="date_to" class="form-label">Date fin</label>
                            <input type="date" class="form-control" id="date_to" name="date_to" 
                                   value="<?= htmlspecialchars($dateTo) ?>">
                        </div>
                        
                        <div class="col-md-2">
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

    <!-- Nouvelle dépense -->
    <?php if (hasPermission('financial_manage')): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Nouvelle dépense</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="needs-validation" novalidate>
                            <input type="hidden" name="action" value="create_expense">
                            
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label for="category_id" class="form-label">Catégorie <span class="text-danger">*</span></label>
                                        <select class="form-select" id="category_id" name="category_id" required>
                                            <option value="">Sélectionner une catégorie</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?= $cat['category_id'] ?>" 
                                                        <?= ($_POST['category_id'] ?? '') == $cat['category_id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($cat['category_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">
                                            Veuillez sélectionner une catégorie.
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label for="account_id" class="form-label">Compte <span class="text-danger">*</span></label>
                                        <select class="form-select" id="account_id" name="account_id" required>
                                            <option value="">Sélectionner un compte</option>
                                            <?php foreach ($cashAccounts as $acc): ?>
                                                <option value="<?= $acc['account_id'] ?>" 
                                                        <?= ($_POST['account_id'] ?? '') == $acc['account_id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($acc['account_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">
                                            Veuillez sélectionner un compte.
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-2">
                                    <div class="mb-3">
                                        <label for="amount" class="form-label">Montant <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" id="amount" name="amount" 
                                               value="<?= htmlspecialchars($_POST['amount'] ?? '') ?>" 
                                               min="0" step="0.01" required>
                                        <div class="invalid-feedback">
                                            Veuillez saisir le montant.
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-2">
                                    <div class="mb-3">
                                        <label for="currency_id" class="form-label">Devise <span class="text-danger">*</span></label>
                                        <select class="form-select" id="currency_id" name="currency_id" required>
                                            <option value="">Sélectionner une devise</option>
                                            <?php foreach ($currencies as $c): ?>
                                                <option value="<?= $c['currency_id'] ?>" 
                                                        <?= ($_POST['currency_id'] ?? '') == $c['currency_id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($c['currency_name']) ?> (<?= htmlspecialchars($c['currency_code']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">
                                            Veuillez sélectionner une devise.
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-2">
                                    <div class="mb-3">
                                        <label for="expense_date" class="form-label">Date <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="expense_date" name="expense_date" 
                                               value="<?= htmlspecialchars($_POST['expense_date'] ?? date('Y-m-d')) ?>" required>
                                        <div class="invalid-feedback">
                                            Veuillez sélectionner la date.
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="description" name="description" 
                                               value="<?= htmlspecialchars($_POST['description'] ?? '') ?>" 
                                               placeholder="Description de la dépense..." required>
                                        <div class="invalid-feedback">
                                            Veuillez saisir la description.
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label for="reference_number" class="form-label">Numéro de référence</label>
                                        <input type="text" class="form-control" id="reference_number" name="reference_number" 
                                               value="<?= htmlspecialchars($_POST['reference_number'] ?? '') ?>" 
                                               placeholder="Ex: REF123456">
                                    </div>
                                </div>
                                
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label">&nbsp;</label>
                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="mdi mdi-plus"></i> Enregistrer
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Liste des dépenses -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Dépenses (<?= count($expenses) ?>)</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($expenses)): ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Catégorie</th>
                                        <th>Compte</th>
                                        <th>Description</th>
                                        <th>Montant</th>
                                        <th>Devise</th>
                                        <th>Référence</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($expenses as $expense): ?>
                                        <tr>
                                            <td><?= date('d/m/Y', strtotime($expense['expense_date'])) ?></td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?= htmlspecialchars($expense['category_name']) ?>
                                                </span>
                                            </td>
                                            <td><?= htmlspecialchars($expense['account_name']) ?></td>
                                            <td><?= htmlspecialchars($expense['description']) ?></td>
                                            <td>
                                                <strong class="text-danger">
                                                    -<?= number_format($expense['amount'], 2) ?>
                                                </strong>
                                            </td>
                                            <td><?= htmlspecialchars($expense['currency_code']) ?></td>
                                            <td><?= htmlspecialchars($expense['reference_number'] ?? '-') ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="view-expense.php?expense_id=<?= $expense['expense_id'] ?>" 
                                                       class="btn btn-outline-primary">
                                                        <i class="mdi mdi-eye"></i>
                                                    </a>
                                                    <?php if (hasPermission('financial_edit')): ?>
                                                        <a href="edit-expense.php?expense_id=<?= $expense['expense_id'] ?>" 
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
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="mdi mdi-cash-minus text-muted" style="font-size: 4rem;"></i>
                            <h5 class="mt-3">Aucune dépense trouvée</h5>
                            <p class="text-muted">
                                <?php if ($categoryId || $accountId || $dateFrom || $dateTo): ?>
                                    Aucune dépense ne correspond aux critères de recherche.
                                <?php else: ?>
                                    Aucune dépense n'est encore enregistrée dans le système.
                                <?php endif; ?>
                            </p>
                            <?php if (hasPermission('financial_manage')): ?>
                                <p class="text-muted">Utilisez le formulaire ci-dessus pour enregistrer une nouvelle dépense.</p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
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
</script>

<?php include '../includes/footer.php'; ?>
