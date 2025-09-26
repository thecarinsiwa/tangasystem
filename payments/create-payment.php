<?php
/**
 * Créer un paiement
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
if (!hasPermission('payments_create')) {
    header('Location: ../dashboard.php?error=permission_denied');
    exit;
}

$payment = new Payment();
$currency = new Currency();
$student = new Student();

// Récupérer les données
$students = [];
$currencies = [];
$invoices = [];

try {
    $students = $student->getStudents();
    $currencies = $currency->getCurrencies();
    
} catch (Exception $e) {
    $error = 'Erreur lors du chargement des données: ' . $e->getMessage();
    logMessage('error', $error);
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $data = [
            'invoice_id' => $_POST['invoice_id'],
            'student_id' => $_POST['student_id'],
            'amount_paid' => $_POST['amount_paid'],
            'currency_id' => $_POST['currency_id'],
            'payment_method' => $_POST['payment_method'],
            'payment_date' => $_POST['payment_date'],
            'reference_number' => $_POST['reference_number'] ?: null,
            'notes' => $_POST['notes'] ?: null,
            'status' => 'completed'
        ];
        
        // Récupérer la devise de la facture
        $invoice = $this->db->fetchOne("
            SELECT currency_id FROM invoices WHERE invoice_id = ?
        ", [$data['invoice_id']]);
        
        if (!$invoice) {
            throw new Exception('Facture non trouvée.');
        }
        
        $data['invoice_currency_id'] = $invoice['currency_id'];
        
        $paymentId = $payment->createPayment($data);
        
        // Log de l'action
        logMessage('info', "Paiement créé: {$data['amount_paid']} {$data['currency_id']} (ID: $paymentId)");
        
        header('Location: list.php?success=payment_created');
        exit;
        
    } catch (Exception $e) {
        $error = 'Erreur lors de la création du paiement: ' . $e->getMessage();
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
                        <li class="breadcrumb-item active">Nouveau paiement</li>
                    </ol>
                </div>
                <h4 class="page-title">Nouveau paiement</h4>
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
                    <h5 class="card-title">Informations du paiement</h5>
                </div>
                <div class="card-body">
                    <form method="POST" class="needs-validation" novalidate>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="student_id" class="form-label">Élève <span class="text-danger">*</span></label>
                                    <select class="form-select" id="student_id" name="student_id" required>
                                        <option value="">Sélectionner un élève</option>
                                        <?php foreach ($students as $s): ?>
                                            <option value="<?= $s['student_id'] ?>" 
                                                    <?= ($_POST['student_id'] ?? '') == $s['student_id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($s['last_name']) ?> <?= htmlspecialchars($s['first_name']) ?>
                                                (<?= htmlspecialchars($s['student_number']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">
                                        Veuillez sélectionner un élève.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="invoice_id" class="form-label">Facture <span class="text-danger">*</span></label>
                                    <select class="form-select" id="invoice_id" name="invoice_id" required>
                                        <option value="">Sélectionner une facture</option>
                                    </select>
                                    <div class="invalid-feedback">
                                        Veuillez sélectionner une facture.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="amount_paid" class="form-label">Montant payé <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="amount_paid" name="amount_paid" 
                                           value="<?= htmlspecialchars($_POST['amount_paid'] ?? '') ?>" 
                                           min="0" step="0.01" required>
                                    <div class="invalid-feedback">
                                        Veuillez saisir le montant payé.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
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
                            
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="payment_method" class="form-label">Méthode de paiement <span class="text-danger">*</span></label>
                                    <select class="form-select" id="payment_method" name="payment_method" required>
                                        <option value="">Sélectionner une méthode</option>
                                        <option value="cash" <?= ($_POST['payment_method'] ?? '') == 'cash' ? 'selected' : '' ?>>Espèces</option>
                                        <option value="bank_transfer" <?= ($_POST['payment_method'] ?? '') == 'bank_transfer' ? 'selected' : '' ?>>Virement bancaire</option>
                                        <option value="check" <?= ($_POST['payment_method'] ?? '') == 'check' ? 'selected' : '' ?>>Chèque</option>
                                        <option value="mobile_money" <?= ($_POST['payment_method'] ?? '') == 'mobile_money' ? 'selected' : '' ?>>Mobile Money</option>
                                        <option value="card" <?= ($_POST['payment_method'] ?? '') == 'card' ? 'selected' : '' ?>>Carte bancaire</option>
                                    </select>
                                    <div class="invalid-feedback">
                                        Veuillez sélectionner une méthode de paiement.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="payment_date" class="form-label">Date de paiement <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="payment_date" name="payment_date" 
                                           value="<?= htmlspecialchars($_POST['payment_date'] ?? date('Y-m-d')) ?>" required>
                                    <div class="invalid-feedback">
                                        Veuillez sélectionner la date de paiement.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="reference_number" class="form-label">Numéro de référence</label>
                                    <input type="text" class="form-control" id="reference_number" name="reference_number" 
                                           value="<?= htmlspecialchars($_POST['reference_number'] ?? '') ?>" 
                                           placeholder="Ex: REF123456">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="notes" class="form-label">Notes</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="3" 
                                              placeholder="Notes additionnelles sur le paiement..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Informations de la facture -->
                        <div class="row" id="invoice-info" style="display: none;">
                            <div class="col-12">
                                <div class="alert alert-info">
                                    <h6>Informations de la facture</h6>
                                    <div id="invoice-details"></div>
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
                                        <i class="mdi mdi-check"></i> Enregistrer le paiement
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

// Charger les factures de l'élève sélectionné
document.getElementById('student_id').addEventListener('change', function() {
    const studentId = this.value;
    const invoiceSelect = document.getElementById('invoice_id');
    
    if (studentId) {
        // Charger les factures via AJAX
        fetch(`get-student-invoices.php?student_id=${studentId}`)
            .then(response => response.json())
            .then(data => {
                invoiceSelect.innerHTML = '<option value="">Sélectionner une facture</option>';
                
                data.invoices.forEach(invoice => {
                    const option = document.createElement('option');
                    option.value = invoice.invoice_id;
                    option.textContent = `${invoice.invoice_number} - ${invoice.total_amount} ${invoice.currency_code} (${invoice.status})`;
                    option.dataset.invoice = JSON.stringify(invoice);
                    invoiceSelect.appendChild(option);
                });
            })
            .catch(error => {
                console.error('Erreur:', error);
                invoiceSelect.innerHTML = '<option value="">Erreur lors du chargement</option>';
            });
    } else {
        invoiceSelect.innerHTML = '<option value="">Sélectionner une facture</option>';
    }
});

// Afficher les informations de la facture
document.getElementById('invoice_id').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const invoiceInfo = document.getElementById('invoice-info');
    const invoiceDetails = document.getElementById('invoice-details');
    
    if (selectedOption.value && selectedOption.dataset.invoice) {
        const invoice = JSON.parse(selectedOption.dataset.invoice);
        
        invoiceDetails.innerHTML = `
            <p><strong>Numéro:</strong> ${invoice.invoice_number}</p>
            <p><strong>Montant total:</strong> ${invoice.total_amount} ${invoice.currency_code}</p>
            <p><strong>Montant payé:</strong> ${invoice.paid_amount || 0} ${invoice.currency_code}</p>
            <p><strong>Montant restant:</strong> ${invoice.remaining_amount || invoice.total_amount} ${invoice.currency_code}</p>
            <p><strong>Statut:</strong> ${invoice.status}</p>
        `;
        
        invoiceInfo.style.display = 'block';
    } else {
        invoiceInfo.style.display = 'none';
    }
});
</script>

<?php include '../includes/footer.php'; ?>
