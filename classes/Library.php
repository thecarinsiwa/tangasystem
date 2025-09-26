<?php
/**
 * Classe de gestion de la bibliothèque
 * Système de Gestion Scolaire - Tanga
 */

class Library {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Créer une ressource de bibliothèque
     */
    public function createResource($data) {
        $resourceId = generateUID();
        
        $this->db->query("
            INSERT INTO library_resources (
                resource_id, title, author, isbn, resource_type, category,
                description, total_copies, available_copies, location,
                publication_year, publisher, language, is_active
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $resourceId,
            $data['title'],
            $data['author'],
            $data['isbn'] ?? null,
            $data['resource_type'],
            $data['category'] ?? null,
            $data['description'] ?? null,
            $data['total_copies'],
            $data['available_copies'] ?? $data['total_copies'],
            $data['location'] ?? null,
            $data['publication_year'] ?? null,
            $data['publisher'] ?? null,
            $data['language'] ?? 'Français',
            $data['is_active'] ?? true
        ]);
        
        return $resourceId;
    }
    
    /**
     * Récupérer toutes les ressources
     */
    public function getResources($filters = []) {
        $where = ['lr.is_active = TRUE'];
        $params = [];
        
        if (isset($filters['search']) && $filters['search']) {
            $where[] = '(lr.title LIKE ? OR lr.author LIKE ? OR lr.isbn LIKE ?)';
            $searchTerm = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
        }
        
        if (isset($filters['resource_type']) && $filters['resource_type']) {
            $where[] = 'lr.resource_type = ?';
            $params[] = $filters['resource_type'];
        }
        
        if (isset($filters['category']) && $filters['category']) {
            $where[] = 'lr.category = ?';
            $params[] = $filters['category'];
        }
        
        if (isset($filters['available_only']) && $filters['available_only']) {
            $where[] = 'lr.available_copies > 0';
        }
        
        return $this->db->fetchAll("
            SELECT lr.*, 
                   (SELECT COUNT(*) FROM library_loans ll WHERE ll.resource_id = lr.resource_id AND ll.status = 'active') as active_loans
            FROM library_resources lr
            WHERE " . implode(' AND ', $where) . "
            ORDER BY lr.title
        ", $params);
    }
    
    /**
     * Récupérer une ressource par ID
     */
    public function getResourceById($resourceId) {
        return $this->db->fetchOne("
            SELECT * FROM library_resources WHERE resource_id = ?
        ", [$resourceId]);
    }
    
    /**
     * Mettre à jour une ressource
     */
    public function updateResource($resourceId, $data) {
        $this->db->query("
            UPDATE library_resources 
            SET title = ?, author = ?, isbn = ?, resource_type = ?, category = ?,
                description = ?, total_copies = ?, location = ?, publication_year = ?,
                publisher = ?, language = ?, is_active = ?, updated_at = NOW(), updated_by = ?
            WHERE resource_id = ?
        ", [
            $data['title'],
            $data['author'],
            $data['isbn'] ?? null,
            $data['resource_type'],
            $data['category'] ?? null,
            $data['description'] ?? null,
            $data['total_copies'],
            $data['location'] ?? null,
            $data['publication_year'] ?? null,
            $data['publisher'] ?? null,
            $data['language'] ?? 'Français',
            $data['is_active'] ?? true,
            $_SESSION['user_id'] ?? null,
            $resourceId
        ]);
        
        // Recalculer les copies disponibles
        $this->updateAvailableCopies($resourceId);
        
        return true;
    }
    
    /**
     * Recalculer les copies disponibles
     */
    private function updateAvailableCopies($resourceId) {
        $resource = $this->getResourceById($resourceId);
        if (!$resource) {
            return;
        }
        
        $activeLoans = $this->db->fetchOne("
            SELECT COUNT(*) as count FROM library_loans 
            WHERE resource_id = ? AND status = 'active'
        ", [$resourceId]);
        
        $availableCopies = $resource['total_copies'] - $activeLoans['count'];
        
        $this->db->query("
            UPDATE library_resources 
            SET available_copies = ? 
            WHERE resource_id = ?
        ", [$availableCopies, $resourceId]);
    }
    
    /**
     * Créer un emprunt
     */
    public function createLoan($data) {
        try {
            $this->db->beginTransaction();
            
            // Vérifier la disponibilité
            $resource = $this->getResourceById($data['resource_id']);
            if (!$resource || $resource['available_copies'] <= 0) {
                throw new Exception('Cette ressource n\'est pas disponible.');
            }
            
            // Vérifier si l'utilisateur a déjà emprunté cette ressource
            $existingLoan = $this->db->fetchOne("
                SELECT * FROM library_loans 
                WHERE resource_id = ? AND borrower_id = ? AND status = 'active'
            ", [$data['resource_id'], $data['borrower_id']]);
            
            if ($existingLoan) {
                throw new Exception('Vous avez déjà emprunté cette ressource.');
            }
            
            $loanId = generateUID();
            $loanNumber = $this->generateLoanNumber();
            
            // Créer l'emprunt
            $this->db->query("
                INSERT INTO library_loans (
                    loan_id, loan_number, resource_id, borrower_id, loan_date,
                    due_date, status, notes, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $loanId,
                $loanNumber,
                $data['resource_id'],
                $data['borrower_id'],
                $data['loan_date'],
                $data['due_date'],
                'active',
                $data['notes'] ?? null,
                $_SESSION['user_id'] ?? null
            ]);
            
            // Mettre à jour les copies disponibles
            $this->updateAvailableCopies($data['resource_id']);
            
            $this->db->commit();
            return $loanId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Générer un numéro d'emprunt
     */
    private function generateLoanNumber() {
        $date = date('Ymd');
        $count = $this->db->fetchOne("
            SELECT COUNT(*) as count FROM library_loans WHERE DATE(created_at) = CURDATE()
        ");
        
        $number = str_pad($count['count'] + 1, 4, '0', STR_PAD_LEFT);
        return "LOAN{$date}{$number}";
    }
    
    /**
     * Retourner un emprunt
     */
    public function returnLoan($loanId, $returnDate = null) {
        try {
            $this->db->beginTransaction();
            
            $returnDate = $returnDate ?: date('Y-m-d');
            
            // Mettre à jour l'emprunt
            $this->db->query("
                UPDATE library_loans 
                SET return_date = ?, status = 'returned', updated_at = NOW()
                WHERE loan_id = ?
            ", [$returnDate, $loanId]);
            
            // Récupérer l'ID de la ressource
            $loan = $this->db->fetchOne("
                SELECT resource_id FROM library_loans WHERE loan_id = ?
            ", [$loanId]);
            
            if ($loan) {
                // Mettre à jour les copies disponibles
                $this->updateAvailableCopies($loan['resource_id']);
            }
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Récupérer les emprunts d'un utilisateur
     */
    public function getUserLoans($borrowerId, $status = null) {
        $where = ['ll.borrower_id = ?'];
        $params = [$borrowerId];
        
        if ($status) {
            $where[] = 'll.status = ?';
            $params[] = $status;
        }
        
        return $this->db->fetchAll("
            SELECT ll.*, lr.title, lr.author, lr.isbn, lr.resource_type,
                   u.first_name, u.last_name
            FROM library_loans ll
            JOIN library_resources lr ON ll.resource_id = lr.resource_id
            JOIN users u ON ll.borrower_id = u.user_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY ll.loan_date DESC
        ", $params);
    }
    
    /**
     * Récupérer tous les emprunts
     */
    public function getAllLoans($filters = []) {
        $where = ['1=1'];
        $params = [];
        
        if (isset($filters['status']) && $filters['status']) {
            $where[] = 'll.status = ?';
            $params[] = $filters['status'];
        }
        
        if (isset($filters['borrower_id']) && $filters['borrower_id']) {
            $where[] = 'll.borrower_id = ?';
            $params[] = $filters['borrower_id'];
        }
        
        if (isset($filters['overdue_only']) && $filters['overdue_only']) {
            $where[] = 'll.due_date < CURDATE() AND ll.status = "active"';
        }
        
        return $this->db->fetchAll("
            SELECT ll.*, lr.title, lr.author, lr.isbn, lr.resource_type,
                   u.first_name, u.last_name, u.email
            FROM library_loans ll
            JOIN library_resources lr ON ll.resource_id = lr.resource_id
            JOIN users u ON ll.borrower_id = u.user_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY ll.loan_date DESC
        ", $params);
    }
    
    /**
     * Récupérer les emprunts en retard
     */
    public function getOverdueLoans() {
        return $this->db->fetchAll("
            SELECT ll.*, lr.title, lr.author, lr.isbn, lr.resource_type,
                   u.first_name, u.last_name, u.email,
                   DATEDIFF(CURDATE(), ll.due_date) as days_overdue
            FROM library_loans ll
            JOIN library_resources lr ON ll.resource_id = lr.resource_id
            JOIN users u ON ll.borrower_id = u.user_id
            WHERE ll.due_date < CURDATE() AND ll.status = 'active'
            ORDER BY ll.due_date ASC
        ");
    }
    
    /**
     * Renouveler un emprunt
     */
    public function renewLoan($loanId, $newDueDate) {
        $this->db->query("
            UPDATE library_loans 
            SET due_date = ?, renewal_count = renewal_count + 1, updated_at = NOW()
            WHERE loan_id = ?
        ", [$newDueDate, $loanId]);
        
        return true;
    }
    
    /**
     * Récupérer les statistiques de la bibliothèque
     */
    public function getLibraryStatistics() {
        $stats = [];
        
        try {
            // Total des ressources
            $result = $this->db->fetchOne("
                SELECT COUNT(*) as count, SUM(total_copies) as total_copies
                FROM library_resources WHERE is_active = TRUE
            ");
            $stats['total_resources'] = $result['count'];
            $stats['total_copies'] = $result['total_copies'];
            
            // Emprunts actifs
            $result = $this->db->fetchOne("
                SELECT COUNT(*) as count FROM library_loans WHERE status = 'active'
            ");
            $stats['active_loans'] = $result['count'];
            
            // Emprunts en retard
            $result = $this->db->fetchOne("
                SELECT COUNT(*) as count FROM library_loans 
                WHERE due_date < CURDATE() AND status = 'active'
            ");
            $stats['overdue_loans'] = $result['count'];
            
            // Ressources par type
            $result = $this->db->fetchAll("
                SELECT resource_type, COUNT(*) as count
                FROM library_resources 
                WHERE is_active = TRUE
                GROUP BY resource_type
            ");
            $stats['by_type'] = $result;
            
            // Emprunts par mois (derniers 12 mois)
            $result = $this->db->fetchAll("
                SELECT DATE_FORMAT(loan_date, '%Y-%m') as month, COUNT(*) as count
                FROM library_loans 
                WHERE loan_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                GROUP BY DATE_FORMAT(loan_date, '%Y-%m')
                ORDER BY month
            ");
            $stats['loans_by_month'] = $result;
            
            // Ressources les plus empruntées
            $result = $this->db->fetchAll("
                SELECT lr.title, lr.author, COUNT(ll.loan_id) as loan_count
                FROM library_resources lr
                LEFT JOIN library_loans ll ON lr.resource_id = ll.resource_id
                WHERE lr.is_active = TRUE
                GROUP BY lr.resource_id, lr.title, lr.author
                ORDER BY loan_count DESC
                LIMIT 10
            ");
            $stats['most_borrowed'] = $result;
            
        } catch (Exception $e) {
            logMessage('error', 'Erreur statistiques bibliothèque: ' . $e->getMessage());
        }
        
        return $stats;
    }
    
    /**
     * Rechercher des ressources
     */
    public function searchResources($query, $filters = []) {
        $where = ['lr.is_active = TRUE'];
        $params = [];
        
        if ($query) {
            $where[] = '(lr.title LIKE ? OR lr.author LIKE ? OR lr.isbn LIKE ? OR lr.description LIKE ?)';
            $searchTerm = '%' . $query . '%';
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }
        
        if (isset($filters['resource_type']) && $filters['resource_type']) {
            $where[] = 'lr.resource_type = ?';
            $params[] = $filters['resource_type'];
        }
        
        if (isset($filters['category']) && $filters['category']) {
            $where[] = 'lr.category = ?';
            $params[] = $filters['category'];
        }
        
        if (isset($filters['available_only']) && $filters['available_only']) {
            $where[] = 'lr.available_copies > 0';
        }
        
        return $this->db->fetchAll("
            SELECT lr.*, 
                   (SELECT COUNT(*) FROM library_loans ll WHERE ll.resource_id = lr.resource_id AND ll.status = 'active') as active_loans
            FROM library_resources lr
            WHERE " . implode(' AND ', $where) . "
            ORDER BY lr.title
        ", $params);
    }
    
    /**
     * Envoyer une notification de retard
     */
    public function sendOverdueNotification($loanId) {
        $loan = $this->db->fetchOne("
            SELECT ll.*, lr.title, u.email, u.first_name, u.last_name
            FROM library_loans ll
            JOIN library_resources lr ON ll.resource_id = lr.resource_id
            JOIN users u ON ll.borrower_id = u.user_id
            WHERE ll.loan_id = ?
        ", [$loanId]);
        
        if (!$loan) {
            return false;
        }
        
        $notificationId = generateUID();
        
        $this->db->query("
            INSERT INTO notifications (
                notification_id, user_id, title, message, type, is_read,
                created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ", [
            $notificationId,
            $loan['borrower_id'],
            'Livre en retard',
            "Le livre '{$loan['title']}' est en retard. Date de retour prévue: " . date('d/m/Y', strtotime($loan['due_date'])),
            'warning',
            false,
            $_SESSION['user_id'] ?? null
        ]);
        
        return $notificationId;
    }
}
