<?php
/**
 * Classe de gestion des paiements
 * Système de Gestion Scolaire - Tanga
 */

class Payment {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Créer un type de frais
     */
    public function createFeeType($data) {
        $feeTypeId = generateUID();
        
        $this->db->query("
            INSERT INTO fee_types (
                fee_type_id, fee_name, fee_code, description, amount, currency_id,
                is_mandatory, is_recurring, frequency, due_date, is_active
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $feeTypeId,
            $data['fee_name'],
            $data['fee_code'],
            $data['description'] ?? null,
            $data['amount'],
            $data['currency_id'],
            $data['is_mandatory'] ?? true,
            $data['is_recurring'] ?? false,
            $data['frequency'] ?? null,
            $data['due_date'] ?? null,
            $data['is_active'] ?? true
        ]);
        
        return $feeTypeId;
    }
    
    /**
     * Récupérer tous les types de frais
     */
    public function getFeeTypes() {
        return $this->db->fetchAll("
            SELECT ft.*, c.currency_code, c.currency_name
            FROM fee_types ft
            JOIN currencies c ON ft.currency_id = c.currency_id
            WHERE ft.is_active = TRUE 
            ORDER BY ft.fee_name
        ");
    }
    
    /**
     * Créer une facture
     */
    public function createInvoice($data) {
        try {
            $this->db->beginTransaction();
            
            $invoiceId = generateUID();
            $invoiceNumber = $this->generateInvoiceNumber();
            
            // Créer la facture
            $this->db->query("
                INSERT INTO invoices (
                    invoice_id, invoice_number, student_id, academic_year_id,
                    total_amount, currency_id, due_date, status, description,
                    created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $invoiceId,
                $invoiceNumber,
                $data['student_id'],
                $data['academic_year_id'],
                $data['total_amount'],
                $data['currency_id'],
                $data['due_date'],
                $data['status'] ?? 'pending',
                $data['description'] ?? null,
                $_SESSION['user_id'] ?? null
            ]);
            
            // Ajouter les lignes de facture
            if (isset($data['invoice_items']) && is_array($data['invoice_items'])) {
                foreach ($data['invoice_items'] as $item) {
                    $this->addInvoiceItem($invoiceId, $item);
                }
            }
            
            $this->db->commit();
            return $invoiceId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Ajouter un article à une facture
     */
    public function addInvoiceItem($invoiceId, $itemData) {
        $itemId = generateUID();
        
        $this->db->query("
            INSERT INTO invoice_items (
                item_id, invoice_id, fee_type_id, description, quantity,
                unit_price, total_price, currency_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $itemId,
            $invoiceId,
            $itemData['fee_type_id'],
            $itemData['description'] ?? null,
            $itemData['quantity'] ?? 1,
            $itemData['unit_price'],
            $itemData['total_price'],
            $itemData['currency_id']
        ]);
        
        return $itemId;
    }
    
    /**
     * Générer un numéro de facture
     */
    private function generateInvoiceNumber() {
        $date = date('Ymd');
        $count = $this->db->fetchOne("
            SELECT COUNT(*) as count FROM invoices WHERE DATE(created_at) = CURDATE()
        ");
        
        $number = str_pad($count['count'] + 1, 4, '0', STR_PAD_LEFT);
        return "INV{$date}{$number}";
    }
    
    /**
     * Récupérer les factures d'un élève
     */
    public function getStudentInvoices($studentId, $academicYearId = null) {
        $where = ['i.student_id = ?'];
        $params = [$studentId];
        
        if ($academicYearId) {
            $where[] = 'i.academic_year_id = ?';
            $params[] = $academicYearId;
        }
        
        return $this->db->fetchAll("
            SELECT i.*, c.currency_code, c.currency_name,
                   (SELECT SUM(p.amount_paid) FROM payments p WHERE p.invoice_id = i.invoice_id) as paid_amount,
                   (i.total_amount - COALESCE((SELECT SUM(p.amount_paid) FROM payments p WHERE p.invoice_id = i.invoice_id), 0)) as remaining_amount
            FROM invoices i
            JOIN currencies c ON i.currency_id = c.currency_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY i.created_at DESC
        ", $params);
    }
    
    /**
     * Enregistrer un paiement
     */
    public function createPayment($data) {
        try {
            $this->db->beginTransaction();
            
            $paymentId = generateUID();
            $receiptNumber = $this->generateReceiptNumber();
            
            // Convertir le montant si nécessaire
            $convertedAmount = $this->convertCurrency(
                $data['amount_paid'], 
                $data['currency_id'], 
                $data['invoice_currency_id']
            );
            
            // Enregistrer le paiement
            $this->db->query("
                INSERT INTO payments (
                    payment_id, invoice_id, student_id, amount_paid, currency_id,
                    payment_method, payment_date, receipt_number, reference_number,
                    notes, status, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $paymentId,
                $data['invoice_id'],
                $data['student_id'],
                $convertedAmount,
                $data['invoice_currency_id'],
                $data['payment_method'],
                $data['payment_date'],
                $receiptNumber,
                $data['reference_number'] ?? null,
                $data['notes'] ?? null,
                $data['status'] ?? 'completed',
                $_SESSION['user_id'] ?? null
            ]);
            
            // Mettre à jour le statut de la facture
            $this->updateInvoiceStatus($data['invoice_id']);
            
            // Enregistrer dans la caisse
            $this->recordCashTransaction($paymentId, $convertedAmount, $data['invoice_currency_id'], 'income');
            
            $this->db->commit();
            return $paymentId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Mettre à jour le statut d'une facture
     */
    private function updateInvoiceStatus($invoiceId) {
        // Calculer le montant payé
        $paidAmount = $this->db->fetchOne("
            SELECT SUM(amount_paid) as total FROM payments 
            WHERE invoice_id = ? AND status = 'completed'
        ", [$invoiceId]);
        
        // Récupérer le montant total de la facture
        $invoice = $this->db->fetchOne("
            SELECT total_amount FROM invoices WHERE invoice_id = ?
        ", [$invoiceId]);
        
        $status = 'pending';
        if ($paidAmount['total'] >= $invoice['total_amount']) {
            $status = 'paid';
        } elseif ($paidAmount['total'] > 0) {
            $status = 'partial';
        }
        
        $this->db->query("
            UPDATE invoices SET status = ? WHERE invoice_id = ?
        ", [$status, $invoiceId]);
    }
    
    /**
     * Générer un numéro de reçu
     */
    private function generateReceiptNumber() {
        $date = date('Ymd');
        $count = $this->db->fetchOne("
            SELECT COUNT(*) as count FROM payments WHERE DATE(payment_date) = CURDATE()
        ");
        
        $number = str_pad($count['count'] + 1, 4, '0', STR_PAD_LEFT);
        return "REC{$date}{$number}";
    }
    
    /**
     * Convertir une devise
     */
    private function convertCurrency($amount, $fromCurrencyId, $toCurrencyId) {
        if ($fromCurrencyId == $toCurrencyId) {
            return $amount;
        }
        
        // Récupérer le taux de change
        $exchangeRate = $this->db->fetchOne("
            SELECT exchange_rate FROM currency_rates 
            WHERE from_currency_id = ? AND to_currency_id = ? 
            AND is_active = TRUE
            ORDER BY created_at DESC LIMIT 1
        ", [$fromCurrencyId, $toCurrencyId]);
        
        if (!$exchangeRate) {
            throw new Exception('Taux de change non trouvé pour la conversion.');
        }
        
        return $amount * $exchangeRate['exchange_rate'];
    }
    
    /**
     * Récupérer les paiements d'un élève
     */
    public function getStudentPayments($studentId, $academicYearId = null) {
        $where = ['p.student_id = ?'];
        $params = [$studentId];
        
        if ($academicYearId) {
            $where[] = 'i.academic_year_id = ?';
            $params[] = $academicYearId;
        }
        
        return $this->db->fetchAll("
            SELECT p.*, i.invoice_number, c.currency_code, c.currency_name
            FROM payments p
            JOIN invoices i ON p.invoice_id = i.invoice_id
            JOIN currencies c ON p.currency_id = c.currency_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.payment_date DESC
        ", $params);
    }
    
    /**
     * Récupérer les paiements d'une facture
     */
    public function getInvoicePayments($invoiceId) {
        return $this->db->fetchAll("
            SELECT p.*, c.currency_code, c.currency_name
            FROM payments p
            JOIN currencies c ON p.currency_id = c.currency_id
            WHERE p.invoice_id = ?
            ORDER BY p.payment_date DESC
        ", [$invoiceId]);
    }
    
    /**
     * Enregistrer une transaction de caisse
     */
    private function recordCashTransaction($paymentId, $amount, $currencyId, $type) {
        $transactionId = generateUID();
        
        $this->db->query("
            INSERT INTO cash_transactions (
                transaction_id, payment_id, amount, currency_id, transaction_type,
                description, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ", [
            $transactionId,
            $paymentId,
            $amount,
            $currencyId,
            $type,
            "Paiement reçu - ID: $paymentId",
            $_SESSION['user_id'] ?? null
        ]);
    }
    
    /**
     * Récupérer les statistiques des paiements
     */
    public function getPaymentStatistics($academicYearId = null) {
        $where = $academicYearId ? "WHERE i.academic_year_id = ?" : "";
        $params = $academicYearId ? [$academicYearId] : [];
        
        $stats = [];
        
        try {
            // Total des paiements
            $result = $this->db->fetchOne("
                SELECT SUM(p.amount_paid) as total, COUNT(*) as count 
                FROM payments p
                JOIN invoices i ON p.invoice_id = i.invoice_id
                $where AND p.status = 'completed'
            ", $params);
            $stats['total_payments'] = $result['total'] ?? 0;
            $stats['payments_count'] = $result['count'] ?? 0;
            
            // Paiements par devise
            $result = $this->db->fetchAll("
                SELECT c.currency_code, SUM(p.amount_paid) as total, COUNT(*) as count
                FROM payments p
                JOIN invoices i ON p.invoice_id = i.invoice_id
                JOIN currencies c ON p.currency_id = c.currency_id
                $where AND p.status = 'completed'
                GROUP BY c.currency_id, c.currency_code
            ", $params);
            $stats['by_currency'] = $result;
            
            // Paiements par méthode
            $result = $this->db->fetchAll("
                SELECT p.payment_method, SUM(p.amount_paid) as total, COUNT(*) as count
                FROM payments p
                JOIN invoices i ON p.invoice_id = i.invoice_id
                $where AND p.status = 'completed'
                GROUP BY p.payment_method
            ", $params);
            $stats['by_method'] = $result;
            
            // Factures en attente
            $result = $this->db->fetchOne("
                SELECT COUNT(*) as count, SUM(total_amount) as total
                FROM invoices i
                $where AND i.status = 'pending'
            ", $params);
            $stats['pending_invoices'] = $result;
            
        } catch (Exception $e) {
            logMessage('error', 'Erreur statistiques paiements: ' . $e->getMessage());
        }
        
        return $stats;
    }
    
    /**
     * Générer un reçu PDF
     */
    public function generateReceiptPDF($paymentId) {
        // Récupérer les données du paiement
        $payment = $this->db->fetchOne("
            SELECT p.*, s.first_name, s.last_name, s.student_number,
                   i.invoice_number, c.currency_code, c.currency_name
            FROM payments p
            JOIN students s ON p.student_id = s.student_id
            JOIN invoices i ON p.invoice_id = i.invoice_id
            JOIN currencies c ON p.currency_id = c.currency_id
            WHERE p.payment_id = ?
        ", [$paymentId]);
        
        if (!$payment) {
            throw new Exception('Paiement non trouvé.');
        }
        
        // Générer le PDF (implémentation simplifiée)
        $html = $this->generateReceiptHTML($payment);
        
        // Ici, vous pouvez utiliser une bibliothèque comme TCPDF ou mPDF
        // pour générer le PDF réel
        
        return $html;
    }
    
    /**
     * Générer le HTML du reçu
     */
    private function generateReceiptHTML($payment) {
        $html = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Reçu de paiement</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .header { text-align: center; margin-bottom: 30px; }
                .receipt-info { margin-bottom: 20px; }
                .student-info { margin-bottom: 20px; }
                .payment-details { margin-bottom: 20px; }
                .footer { margin-top: 30px; text-align: center; }
                table { width: 100%; border-collapse: collapse; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f2f2f2; }
            </style>
        </head>
        <body>
            <div class='header'>
                <h1>École Tanga</h1>
                <h2>Reçu de Paiement</h2>
            </div>
            
            <div class='receipt-info'>
                <p><strong>Numéro de reçu:</strong> {$payment['receipt_number']}</p>
                <p><strong>Date:</strong> " . date('d/m/Y', strtotime($payment['payment_date'])) . "</p>
            </div>
            
            <div class='student-info'>
                <h3>Informations de l'élève</h3>
                <p><strong>Nom:</strong> {$payment['last_name']} {$payment['first_name']}</p>
                <p><strong>Numéro:</strong> {$payment['student_number']}</p>
            </div>
            
            <div class='payment-details'>
                <h3>Détails du paiement</h3>
                <table>
                    <tr>
                        <th>Facture</th>
                        <td>{$payment['invoice_number']}</td>
                    </tr>
                    <tr>
                        <th>Montant payé</th>
                        <td>" . number_format($payment['amount_paid'], 2) . " {$payment['currency_code']}</td>
                    </tr>
                    <tr>
                        <th>Méthode de paiement</th>
                        <td>" . ucfirst($payment['payment_method']) . "</td>
                    </tr>
                    <tr>
                        <th>Référence</th>
                        <td>{$payment['reference_number']}</td>
                    </tr>
                </table>
            </div>
            
            <div class='footer'>
                <p>Merci pour votre paiement!</p>
                <p>École Tanga - Système de Gestion Scolaire</p>
            </div>
        </body>
        </html>";
        
        return $html;
    }
}
