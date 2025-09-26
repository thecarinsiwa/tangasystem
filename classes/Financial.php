<?php
/**
 * Classe de gestion financière
 * Système de Gestion Scolaire - Tanga
 */

class Financial {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Créer un compte de caisse
     */
    public function createCashAccount($data) {
        $accountId = generateUID();
        
        $this->db->query("
            INSERT INTO cash_accounts (
                account_id, account_name, account_type, currency_id, initial_balance,
                description, is_active
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ", [
            $accountId,
            $data['account_name'],
            $data['account_type'],
            $data['currency_id'],
            $data['initial_balance'] ?? 0,
            $data['description'] ?? null,
            $data['is_active'] ?? true
        ]);
        
        return $accountId;
    }
    
    /**
     * Récupérer tous les comptes de caisse
     */
    public function getCashAccounts() {
        return $this->db->fetchAll("
            SELECT ca.*, c.currency_code, c.currency_name,
                   (SELECT COALESCE(SUM(amount), 0) FROM cash_transactions 
                    WHERE account_id = ca.account_id AND transaction_type = 'income') as total_income,
                   (SELECT COALESCE(SUM(amount), 0) FROM cash_transactions 
                    WHERE account_id = ca.account_id AND transaction_type = 'expense') as total_expense
            FROM cash_accounts ca
            JOIN currencies c ON ca.currency_id = c.currency_id
            WHERE ca.is_active = TRUE
            ORDER BY ca.account_name
        ");
    }
    
    /**
     * Récupérer un compte de caisse par ID
     */
    public function getCashAccountById($accountId) {
        return $this->db->fetchOne("
            SELECT ca.*, c.currency_code, c.currency_name
            FROM cash_accounts ca
            JOIN currencies c ON ca.currency_id = c.currency_id
            WHERE ca.account_id = ?
        ", [$accountId]);
    }
    
    /**
     * Enregistrer une transaction de caisse
     */
    public function recordCashTransaction($data) {
        try {
            $this->db->beginTransaction();
            
            $transactionId = generateUID();
            
            // Enregistrer la transaction
            $this->db->query("
                INSERT INTO cash_transactions (
                    transaction_id, account_id, amount, currency_id, transaction_type,
                    description, reference_number, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $transactionId,
                $data['account_id'],
                $data['amount'],
                $data['currency_id'],
                $data['transaction_type'],
                $data['description'],
                $data['reference_number'] ?? null,
                $_SESSION['user_id'] ?? null
            ]);
            
            // Mettre à jour le solde du compte
            $this->updateAccountBalance($data['account_id']);
            
            $this->db->commit();
            return $transactionId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Mettre à jour le solde d'un compte
     */
    private function updateAccountBalance($accountId) {
        // Calculer le solde actuel
        $result = $this->db->fetchOne("
            SELECT 
                (SELECT COALESCE(SUM(amount), 0) FROM cash_transactions 
                 WHERE account_id = ? AND transaction_type = 'income') as income,
                (SELECT COALESCE(SUM(amount), 0) FROM cash_transactions 
                 WHERE account_id = ? AND transaction_type = 'expense') as expense
        ", [$accountId, $accountId]);
        
        $currentBalance = $result['income'] - $result['expense'];
        
        // Mettre à jour le solde
        $this->db->query("
            UPDATE cash_accounts 
            SET current_balance = ?, updated_at = NOW()
            WHERE account_id = ?
        ", [$currentBalance, $accountId]);
    }
    
    /**
     * Récupérer les transactions d'un compte
     */
    public function getAccountTransactions($accountId, $limit = 50) {
        return $this->db->fetchAll("
            SELECT ct.*, c.currency_code, c.currency_name
            FROM cash_transactions ct
            JOIN currencies c ON ct.currency_id = c.currency_id
            WHERE ct.account_id = ?
            ORDER BY ct.created_at DESC
            LIMIT ?
        ", [$accountId, $limit]);
    }
    
    /**
     * Créer une catégorie de dépense
     */
    public function createExpenseCategory($data) {
        $categoryId = generateUID();
        
        $this->db->query("
            INSERT INTO expense_categories (
                category_id, category_name, description, is_active
            ) VALUES (?, ?, ?, ?)
        ", [
            $categoryId,
            $data['category_name'],
            $data['description'] ?? null,
            $data['is_active'] ?? true
        ]);
        
        return $categoryId;
    }
    
    /**
     * Récupérer toutes les catégories de dépenses
     */
    public function getExpenseCategories() {
        return $this->db->fetchAll("
            SELECT * FROM expense_categories 
            WHERE is_active = TRUE 
            ORDER BY category_name
        ");
    }
    
    /**
     * Enregistrer une dépense
     */
    public function recordExpense($data) {
        try {
            $this->db->beginTransaction();
            
            $expenseId = generateUID();
            
            // Enregistrer la dépense
            $this->db->query("
                INSERT INTO expenses (
                    expense_id, category_id, account_id, amount, currency_id,
                    description, expense_date, reference_number, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $expenseId,
                $data['category_id'],
                $data['account_id'],
                $data['amount'],
                $data['currency_id'],
                $data['description'],
                $data['expense_date'],
                $data['reference_number'] ?? null,
                $_SESSION['user_id'] ?? null
            ]);
            
            // Enregistrer la transaction de caisse
            $this->recordCashTransaction([
                'account_id' => $data['account_id'],
                'amount' => $data['amount'],
                'currency_id' => $data['currency_id'],
                'transaction_type' => 'expense',
                'description' => "Dépense: " . $data['description'],
                'reference_number' => $data['reference_number'] ?? null
            ]);
            
            $this->db->commit();
            return $expenseId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Récupérer les dépenses
     */
    public function getExpenses($filters = []) {
        $where = ['1=1'];
        $params = [];
        
        if (isset($filters['category_id']) && $filters['category_id']) {
            $where[] = 'e.category_id = ?';
            $params[] = $filters['category_id'];
        }
        
        if (isset($filters['account_id']) && $filters['account_id']) {
            $where[] = 'e.account_id = ?';
            $params[] = $filters['account_id'];
        }
        
        if (isset($filters['date_from']) && $filters['date_from']) {
            $where[] = 'e.expense_date >= ?';
            $params[] = $filters['date_from'];
        }
        
        if (isset($filters['date_to']) && $filters['date_to']) {
            $where[] = 'e.expense_date <= ?';
            $params[] = $filters['date_to'];
        }
        
        return $this->db->fetchAll("
            SELECT e.*, ec.category_name, ca.account_name,
                   c.currency_code, c.currency_name
            FROM expenses e
            JOIN expense_categories ec ON e.category_id = ec.category_id
            JOIN cash_accounts ca ON e.account_id = ca.account_id
            JOIN currencies c ON e.currency_id = c.currency_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY e.expense_date DESC
        ", $params);
    }
    
    /**
     * Récupérer les revenus
     */
    public function getRevenues($filters = []) {
        $where = ['1=1'];
        $params = [];
        
        if (isset($filters['account_id']) && $filters['account_id']) {
            $where[] = 'p.account_id = ?';
            $params[] = $filters['account_id'];
        }
        
        if (isset($filters['date_from']) && $filters['date_from']) {
            $where[] = 'p.payment_date >= ?';
            $params[] = $filters['date_from'];
        }
        
        if (isset($filters['date_to']) && $filters['date_to']) {
            $where[] = 'p.payment_date <= ?';
            $params[] = $filters['date_to'];
        }
        
        return $this->db->fetchAll("
            SELECT p.*, i.invoice_number, s.first_name, s.last_name,
                   c.currency_code, c.currency_name
            FROM payments p
            JOIN invoices i ON p.invoice_id = i.invoice_id
            JOIN students s ON p.student_id = s.student_id
            JOIN currencies c ON p.currency_id = c.currency_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.payment_date DESC
        ", $params);
    }
    
    /**
     * Générer un rapport financier
     */
    public function generateFinancialReport($filters = []) {
        $report = [];
        
        try {
            // Période
            $dateFrom = $filters['date_from'] ?? date('Y-01-01');
            $dateTo = $filters['date_to'] ?? date('Y-12-31');
            
            // Revenus
            $revenues = $this->getRevenues([
                'date_from' => $dateFrom,
                'date_to' => $dateTo
            ]);
            
            $totalRevenues = array_sum(array_column($revenues, 'amount_paid'));
            $revenuesByCurrency = [];
            foreach ($revenues as $revenue) {
                $currency = $revenue['currency_code'];
                if (!isset($revenuesByCurrency[$currency])) {
                    $revenuesByCurrency[$currency] = 0;
                }
                $revenuesByCurrency[$currency] += $revenue['amount_paid'];
            }
            
            // Dépenses
            $expenses = $this->getExpenses([
                'date_from' => $dateFrom,
                'date_to' => $dateTo
            ]);
            
            $totalExpenses = array_sum(array_column($expenses, 'amount'));
            $expensesByCategory = [];
            foreach ($expenses as $expense) {
                $category = $expense['category_name'];
                if (!isset($expensesByCategory[$category])) {
                    $expensesByCategory[$category] = 0;
                }
                $expensesByCategory[$category] += $expense['amount'];
            }
            
            // Bénéfice/Perte
            $netIncome = $totalRevenues - $totalExpenses;
            
            $report = [
                'period' => [
                    'from' => $dateFrom,
                    'to' => $dateTo
                ],
                'revenues' => [
                    'total' => $totalRevenues,
                    'by_currency' => $revenuesByCurrency,
                    'transactions' => $revenues
                ],
                'expenses' => [
                    'total' => $totalExpenses,
                    'by_category' => $expensesByCategory,
                    'transactions' => $expenses
                ],
                'net_income' => $netIncome,
                'profit_margin' => $totalRevenues > 0 ? ($netIncome / $totalRevenues) * 100 : 0
            ];
            
        } catch (Exception $e) {
            logMessage('error', 'Erreur génération rapport financier: ' . $e->getMessage());
        }
        
        return $report;
    }
    
    /**
     * Récupérer les statistiques financières
     */
    public function getFinancialStatistics($academicYearId = null) {
        $stats = [];
        
        try {
            // Revenus totaux
            $where = $academicYearId ? "WHERE i.academic_year_id = ?" : "";
            $params = $academicYearId ? [$academicYearId] : [];
            
            $result = $this->db->fetchOne("
                SELECT SUM(p.amount_paid) as total, COUNT(*) as count
                FROM payments p
                JOIN invoices i ON p.invoice_id = i.invoice_id
                $where AND p.status = 'completed'
            ", $params);
            $stats['total_revenues'] = $result['total'] ?? 0;
            $stats['revenues_count'] = $result['count'] ?? 0;
            
            // Dépenses totales
            $result = $this->db->fetchOne("
                SELECT SUM(e.amount) as total, COUNT(*) as count
                FROM expenses e
                $where
            ", $params);
            $stats['total_expenses'] = $result['total'] ?? 0;
            $stats['expenses_count'] = $result['count'] ?? 0;
            
            // Bénéfice net
            $stats['net_income'] = $stats['total_revenues'] - $stats['total_expenses'];
            
            // Revenus par mois (derniers 12 mois)
            $result = $this->db->fetchAll("
                SELECT DATE_FORMAT(p.payment_date, '%Y-%m') as month,
                       SUM(p.amount_paid) as total
                FROM payments p
                JOIN invoices i ON p.invoice_id = i.invoice_id
                WHERE p.payment_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                " . ($academicYearId ? "AND i.academic_year_id = ?" : "") . "
                AND p.status = 'completed'
                GROUP BY DATE_FORMAT(p.payment_date, '%Y-%m')
                ORDER BY month
            ", $academicYearId ? [$academicYearId] : []);
            $stats['revenues_by_month'] = $result;
            
            // Dépenses par catégorie
            $result = $this->db->fetchAll("
                SELECT ec.category_name, SUM(e.amount) as total, COUNT(*) as count
                FROM expenses e
                JOIN expense_categories ec ON e.category_id = ec.category_id
                " . ($academicYearId ? "WHERE e.academic_year_id = ?" : "") . "
                GROUP BY ec.category_id, ec.category_name
                ORDER BY total DESC
            ", $academicYearId ? [$academicYearId] : []);
            $stats['expenses_by_category'] = $result;
            
        } catch (Exception $e) {
            logMessage('error', 'Erreur statistiques financières: ' . $e->getMessage());
        }
        
        return $stats;
    }
    
    /**
     * Générer un budget
     */
    public function createBudget($data) {
        $budgetId = generateUID();
        
        $this->db->query("
            INSERT INTO budgets (
                budget_id, budget_name, academic_year_id, total_budget,
                currency_id, description, status, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $budgetId,
            $data['budget_name'],
            $data['academic_year_id'],
            $data['total_budget'],
            $data['currency_id'],
            $data['description'] ?? null,
            $data['status'] ?? 'draft',
            $_SESSION['user_id'] ?? null
        ]);
        
        return $budgetId;
    }
    
    /**
     * Récupérer les budgets
     */
    public function getBudgets($academicYearId = null) {
        $where = $academicYearId ? "WHERE b.academic_year_id = ?" : "";
        $params = $academicYearId ? [$academicYearId] : [];
        
        return $this->db->fetchAll("
            SELECT b.*, ay.year_name, c.currency_code, c.currency_name
            FROM budgets b
            JOIN academic_years ay ON b.academic_year_id = ay.academic_year_id
            JOIN currencies c ON b.currency_id = c.currency_id
            $where
            ORDER BY b.created_at DESC
        ", $params);
    }
    
    /**
     * Vérifier les alertes financières
     */
    public function checkFinancialAlerts() {
        $alerts = [];
        
        try {
            // Comptes avec solde faible
            $lowBalanceAccounts = $this->db->fetchAll("
                SELECT ca.*, c.currency_code
                FROM cash_accounts ca
                JOIN currencies c ON ca.currency_id = c.currency_id
                WHERE ca.current_balance < 1000 AND ca.is_active = TRUE
            ");
            
            foreach ($lowBalanceAccounts as $account) {
                $alerts[] = [
                    'type' => 'low_balance',
                    'title' => 'Solde faible',
                    'message' => "Le compte {$account['account_name']} a un solde faible: {$account['current_balance']} {$account['currency_code']}",
                    'priority' => 'warning'
                ];
            }
            
            // Factures en retard
            $overdueInvoices = $this->db->fetchAll("
                SELECT i.*, s.first_name, s.last_name, s.student_number
                FROM invoices i
                JOIN students s ON i.student_id = s.student_id
                WHERE i.due_date < CURDATE() AND i.status = 'pending'
            ");
            
            foreach ($overdueInvoices as $invoice) {
                $alerts[] = [
                    'type' => 'overdue_invoice',
                    'title' => 'Facture en retard',
                    'message' => "Facture {$invoice['invoice_number']} de {$invoice['first_name']} {$invoice['last_name']} en retard depuis " . date('d/m/Y', strtotime($invoice['due_date'])),
                    'priority' => 'danger'
                ];
            }
            
        } catch (Exception $e) {
            logMessage('error', 'Erreur vérification alertes: ' . $e->getMessage());
        }
        
        return $alerts;
    }
}
