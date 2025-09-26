<?php
/**
 * Gestion des devises
 * Système de Gestion Scolaire - Tanga
 */

require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/Currency.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Vérifier les permissions
if (!hasPermission('payments_manage')) {
    header('Location: ../dashboard.php?error=permission_denied');
    exit;
}

$currency = new Currency();

// Récupérer les données
$currencies = [];
$exchangeRates = [];
$statistics = [];

try {
    $currencies = $currency->getCurrencies();
    $exchangeRates = $currency->getExchangeRates();
    $statistics = $currency->getCurrencyStatistics();
    
} catch (Exception $e) {
    $error = 'Erreur lors du chargement des données: ' . $e->getMessage();
    logMessage('error', $error);
}

// Traitement du formulaire de création de devise
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'create_currency') {
    try {
        $data = [
            'currency_code' => strtoupper($_POST['currency_code']),
            'currency_name' => $_POST['currency_name'],
            'symbol' => $_POST['symbol'],
            'is_primary' => isset($_POST['is_primary']),
            'decimal_places' => $_POST['decimal_places'],
            'is_active' => true
        ];
        
        $currencyId = $currency->createCurrency($data);
        
        // Log de l'action
        logMessage('info', "Devise créée: {$data['currency_name']} ({$data['currency_code']})");
        
        header('Location: currencies.php?success=currency_created');
        exit;
        
    } catch (Exception $e) {
        $error = 'Erreur lors de la création de la devise: ' . $e->getMessage();
        logMessage('error', $error);
    }
}

// Traitement du formulaire de taux de change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'create_exchange_rate') {
    try {
        $data = [
            'from_currency_id' => $_POST['from_currency_id'],
            'to_currency_id' => $_POST['to_currency_id'],
            'exchange_rate' => $_POST['exchange_rate'],
            'effective_date' => $_POST['effective_date'],
            'is_active' => true
        ];
        
        $rateId = $currency->createExchangeRate($data);
        
        // Log de l'action
        logMessage('info', "Taux de change créé: {$data['exchange_rate']}");
        
        header('Location: currencies.php?success=exchange_rate_created');
        exit;
        
    } catch (Exception $e) {
        $error = 'Erreur lors de la création du taux de change: ' . $e->getMessage();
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
                        <li class="breadcrumb-item"><a href="list.php">Gestion des paiements</a></li>
                        <li class="breadcrumb-item active">Gestion des devises</li>
                    </ol>
                </div>
                <h4 class="page-title">Gestion des devises</h4>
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
                case 'currency_created':
                    echo 'Devise créée avec succès.';
                    break;
                case 'exchange_rate_created':
                    echo 'Taux de change créé avec succès.';
                    break;
                default:
                    echo 'Opération effectuée avec succès.';
            }
            ?>
        </div>
    <?php endif; ?>

    <!-- Statistiques des devises -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Statistiques des devises</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($statistics['by_currency'])): ?>
                        <div class="row">
                            <?php foreach ($statistics['by_currency'] as $stat): ?>
                                <div class="col-md-3">
                                    <div class="text-center">
                                        <h3 class="text-primary"><?= number_format($stat['total_payments'] ?? 0, 2) ?></h3>
                                        <p class="text-muted"><?= htmlspecialchars($stat['currency_name']) ?> (<?= htmlspecialchars($stat['currency_code']) ?>)</p>
                                        <small class="text-muted"><?= $stat['payments_count'] ?? 0 ?> paiements</small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">Aucune statistique disponible.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Créer une nouvelle devise -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Nouvelle devise</h5>
                </div>
                <div class="card-body">
                    <form method="POST" class="needs-validation" novalidate>
                        <input type="hidden" name="action" value="create_currency">
                        
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="currency_code" class="form-label">Code devise <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="currency_code" name="currency_code" 
                                           value="<?= htmlspecialchars($_POST['currency_code'] ?? '') ?>" 
                                           maxlength="3" required>
                                    <div class="invalid-feedback">
                                        Veuillez saisir le code de la devise.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="currency_name" class="form-label">Nom de la devise <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="currency_name" name="currency_name" 
                                           value="<?= htmlspecialchars($_POST['currency_name'] ?? '') ?>" required>
                                    <div class="invalid-feedback">
                                        Veuillez saisir le nom de la devise.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <label for="symbol" class="form-label">Symbole</label>
                                    <input type="text" class="form-control" id="symbol" name="symbol" 
                                           value="<?= htmlspecialchars($_POST['symbol'] ?? '') ?>" 
                                           maxlength="5">
                                </div>
                            </div>
                            
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <label for="decimal_places" class="form-label">Décimales</label>
                                    <input type="number" class="form-control" id="decimal_places" name="decimal_places" 
                                           value="<?= htmlspecialchars($_POST['decimal_places'] ?? '2') ?>" 
                                           min="0" max="4" required>
                                </div>
                            </div>
                            
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <div class="form-check mt-4">
                                        <input class="form-check-input" type="checkbox" id="is_primary" name="is_primary" 
                                               <?= isset($_POST['is_primary']) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="is_primary">
                                            Devise principale
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="mdi mdi-plus"></i> Créer la devise
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Liste des devises -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Devises configurées</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Nom</th>
                                    <th>Symbole</th>
                                    <th>Décimales</th>
                                    <th>Principale</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($currencies as $c): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($c['currency_code']) ?></strong>
                                        </td>
                                        <td><?= htmlspecialchars($c['currency_name']) ?></td>
                                        <td><?= htmlspecialchars($c['symbol']) ?></td>
                                        <td><?= $c['decimal_places'] ?></td>
                                        <td>
                                            <?php if ($c['is_primary']): ?>
                                                <span class="badge bg-success">Oui</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Non</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $c['is_active'] ? 'success' : 'danger' ?>">
                                                <?= $c['is_active'] ? 'Actif' : 'Inactif' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="edit-currency.php?currency_id=<?= $c['currency_id'] ?>" 
                                                   class="btn btn-outline-secondary">
                                                    <i class="mdi mdi-pencil"></i>
                                                </a>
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

    <!-- Gestion des taux de change -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Taux de change</h5>
                </div>
                <div class="card-body">
                    <!-- Formulaire de création de taux de change -->
                    <form method="POST" class="needs-validation mb-4" novalidate>
                        <input type="hidden" name="action" value="create_exchange_rate">
                        
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="from_currency_id" class="form-label">De <span class="text-danger">*</span></label>
                                    <select class="form-select" id="from_currency_id" name="from_currency_id" required>
                                        <option value="">Sélectionner une devise</option>
                                        <?php foreach ($currencies as $c): ?>
                                            <option value="<?= $c['currency_id'] ?>" 
                                                    <?= ($_POST['from_currency_id'] ?? '') == $c['currency_id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($c['currency_name']) ?> (<?= htmlspecialchars($c['currency_code']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="to_currency_id" class="form-label">Vers <span class="text-danger">*</span></label>
                                    <select class="form-select" id="to_currency_id" name="to_currency_id" required>
                                        <option value="">Sélectionner une devise</option>
                                        <?php foreach ($currencies as $c): ?>
                                            <option value="<?= $c['currency_id'] ?>" 
                                                    <?= ($_POST['to_currency_id'] ?? '') == $c['currency_id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($c['currency_name']) ?> (<?= htmlspecialchars($c['currency_code']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <label for="exchange_rate" class="form-label">Taux <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="exchange_rate" name="exchange_rate" 
                                           value="<?= htmlspecialchars($_POST['exchange_rate'] ?? '') ?>" 
                                           min="0" step="0.000001" required>
                                </div>
                            </div>
                            
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <label for="effective_date" class="form-label">Date effective</label>
                                    <input type="date" class="form-control" id="effective_date" name="effective_date" 
                                           value="<?= htmlspecialchars($_POST['effective_date'] ?? date('Y-m-d')) ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <label class="form-label">&nbsp;</label>
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-success">
                                            <i class="mdi mdi-plus"></i> Ajouter
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                    
                    <!-- Liste des taux de change -->
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>De</th>
                                    <th>Vers</th>
                                    <th>Taux</th>
                                    <th>Date effective</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($exchangeRates as $rate): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($rate['from_currency_code']) ?></strong>
                                            <br><small class="text-muted"><?= htmlspecialchars($rate['from_currency_name']) ?></small>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($rate['to_currency_code']) ?></strong>
                                            <br><small class="text-muted"><?= htmlspecialchars($rate['to_currency_name']) ?></small>
                                        </td>
                                        <td>
                                            <strong><?= number_format($rate['exchange_rate'], 6) ?></strong>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($rate['effective_date'])) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $rate['is_active'] ? 'success' : 'danger' ?>">
                                                <?= $rate['is_active'] ? 'Actif' : 'Inactif' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="edit-exchange-rate.php?rate_id=<?= $rate['rate_id'] ?>" 
                                                   class="btn btn-outline-secondary">
                                                    <i class="mdi mdi-pencil"></i>
                                                </a>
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

// Validation des devises différentes
document.getElementById('to_currency_id').addEventListener('change', function() {
    const fromCurrency = document.getElementById('from_currency_id').value;
    const toCurrency = this.value;
    
    if (fromCurrency && toCurrency && fromCurrency === toCurrency) {
        this.setCustomValidity('Les devises source et destination doivent être différentes.');
    } else {
        this.setCustomValidity('');
    }
});
</script>

<?php include '../includes/footer.php'; ?>
