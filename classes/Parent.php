<?php
/**
 * Classe de gestion des parents
 * Système de Gestion Scolaire - Tanga
 */

class Parent {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Créer un parent
     */
    public function createParent($data) {
        try {
            $this->db->beginTransaction();
            
            $parentId = generateUID();
            
            // Créer l'utilisateur parent
            $userId = generateUID();
            $this->db->query("
                INSERT INTO users (
                    user_id, username, email, password_hash, first_name, last_name,
                    phone, role_id, is_active, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $userId,
                $data['username'],
                $data['email'],
                password_hash($data['password'], PASSWORD_DEFAULT),
                $data['first_name'],
                $data['last_name'],
                $data['phone'] ?? null,
                $data['role_id'] ?? 'parent',
                $data['is_active'] ?? true,
                $_SESSION['user_id'] ?? null
            ]);
            
            // Créer le profil parent
            $this->db->query("
                INSERT INTO parents (
                    parent_id, user_id, parent_number, relationship, occupation,
                    workplace, address, emergency_contact, emergency_phone, notes
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $parentId,
                $userId,
                $this->generateParentNumber(),
                $data['relationship'],
                $data['occupation'] ?? null,
                $data['workplace'] ?? null,
                $data['address'] ?? null,
                $data['emergency_contact'] ?? null,
                $data['emergency_phone'] ?? null,
                $data['notes'] ?? null
            ]);
            
            $this->db->commit();
            return $parentId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Générer un numéro de parent
     */
    private function generateParentNumber() {
        $year = date('Y');
        $count = $this->db->fetchOne("
            SELECT COUNT(*) as count FROM parents WHERE YEAR(created_at) = ?
        ", [$year]);
        
        $number = str_pad($count['count'] + 1, 4, '0', STR_PAD_LEFT);
        return "PAR{$year}{$number}";
    }
    
    /**
     * Récupérer tous les parents
     */
    public function getParents() {
        return $this->db->fetchAll("
            SELECT p.*, u.first_name, u.last_name, u.email, u.phone, u.is_active
            FROM parents p
            JOIN users u ON p.user_id = u.user_id
            ORDER BY u.last_name, u.first_name
        ");
    }
    
    /**
     * Récupérer un parent par ID
     */
    public function getParentById($parentId) {
        return $this->db->fetchOne("
            SELECT p.*, u.first_name, u.last_name, u.email, u.phone, u.is_active
            FROM parents p
            JOIN users u ON p.user_id = u.user_id
            WHERE p.parent_id = ?
        ", [$parentId]);
    }
    
    /**
     * Mettre à jour un parent
     */
    public function updateParent($parentId, $data) {
        try {
            $this->db->beginTransaction();
            
            // Récupérer le parent
            $parent = $this->getParentById($parentId);
            if (!$parent) {
                throw new Exception('Parent non trouvé.');
            }
            
            // Mettre à jour l'utilisateur
            $userData = [
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'is_active' => $data['is_active'] ?? true
            ];
            
            if (!empty($data['password'])) {
                $userData['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }
            
            $this->db->query("
                UPDATE users 
                SET first_name = ?, last_name = ?, email = ?, phone = ?, is_active = ?
                " . (!empty($data['password']) ? ", password_hash = ?" : "") . ",
                    updated_at = NOW(), updated_by = ?
                WHERE user_id = ?
            ", array_merge([
                $userData['first_name'], $userData['last_name'], $userData['email'], 
                $userData['phone'], $userData['is_active']
            ], !empty($data['password']) ? [$userData['password_hash']] : [], [
                $_SESSION['user_id'] ?? null, $parent['user_id']
            ]));
            
            // Mettre à jour le profil parent
            $this->db->query("
                UPDATE parents 
                SET relationship = ?, occupation = ?, workplace = ?, address = ?,
                    emergency_contact = ?, emergency_phone = ?, notes = ?,
                    updated_at = NOW(), updated_by = ?
                WHERE parent_id = ?
            ", [
                $data['relationship'],
                $data['occupation'] ?? null,
                $data['workplace'] ?? null,
                $data['address'] ?? null,
                $data['emergency_contact'] ?? null,
                $data['emergency_phone'] ?? null,
                $data['notes'] ?? null,
                $_SESSION['user_id'] ?? null,
                $parentId
            ]);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Supprimer un parent
     */
    public function deleteParent($parentId) {
        try {
            $this->db->beginTransaction();
            
            // Récupérer le parent
            $parent = $this->getParentById($parentId);
            if (!$parent) {
                throw new Exception('Parent non trouvé.');
            }
            
            // Vérifier s'il y a des enfants associés
            $children = $this->getParentChildren($parentId);
            if (!empty($children)) {
                throw new Exception('Impossible de supprimer ce parent car il a des enfants associés.');
            }
            
            // Supprimer le profil parent
            $this->db->query("
                DELETE FROM parents WHERE parent_id = ?
            ", [$parentId]);
            
            // Supprimer l'utilisateur
            $this->db->query("
                DELETE FROM users WHERE user_id = ?
            ", [$parent['user_id']]);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Associer un parent à un élève
     */
    public function associateWithStudent($parentId, $studentId, $relationship = 'parent') {
        try {
            $this->db->beginTransaction();
            
            // Vérifier si l'association existe déjà
            $existing = $this->db->fetchOne("
                SELECT * FROM student_parents 
                WHERE parent_id = ? AND student_id = ?
            ", [$parentId, $studentId]);
            
            if ($existing) {
                throw new Exception('Cette association existe déjà.');
            }
            
            $associationId = generateUID();
            
            $this->db->query("
                INSERT INTO student_parents (
                    association_id, parent_id, student_id, relationship, is_primary,
                    created_by
                ) VALUES (?, ?, ?, ?, ?, ?)
            ", [
                $associationId,
                $parentId,
                $studentId,
                $relationship,
                $relationship == 'parent' ? true : false,
                $_SESSION['user_id'] ?? null
            ]);
            
            $this->db->commit();
            return $associationId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Dissocier un parent d'un élève
     */
    public function dissociateFromStudent($parentId, $studentId) {
        $this->db->query("
            DELETE FROM student_parents 
            WHERE parent_id = ? AND student_id = ?
        ", [$parentId, $studentId]);
        
        return true;
    }
    
    /**
     * Récupérer les enfants d'un parent
     */
    public function getParentChildren($parentId) {
        return $this->db->fetchAll("
            SELECT sp.*, s.first_name, s.last_name, s.student_number, s.class_id,
                   c.class_name, u.is_active as student_active
            FROM student_parents sp
            JOIN students s ON sp.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            LEFT JOIN classes c ON s.class_id = c.class_id
            WHERE sp.parent_id = ?
            ORDER BY s.last_name, s.first_name
        ", [$parentId]);
    }
    
    /**
     * Récupérer les parents d'un élève
     */
    public function getStudentParents($studentId) {
        return $this->db->fetchAll("
            SELECT sp.*, p.parent_number, u.first_name, u.last_name, u.email, u.phone
            FROM student_parents sp
            JOIN parents p ON sp.parent_id = p.parent_id
            JOIN users u ON p.user_id = u.user_id
            WHERE sp.student_id = ?
            ORDER BY sp.is_primary DESC, u.last_name, u.first_name
        ", [$studentId]);
    }
    
    /**
     * Récupérer les performances académiques des enfants
     */
    public function getChildrenAcademicPerformance($parentId, $academicYearId = null) {
        $where = ['sp.parent_id = ?'];
        $params = [$parentId];
        
        if ($academicYearId) {
            $where[] = 's.academic_year_id = ?';
            $params[] = $academicYearId;
        }
        
        return $this->db->fetchAll("
            SELECT s.student_id, s.first_name, s.last_name, s.student_number,
                   c.class_name, sa.average_marks, sa.grade_letter, sa.rank_in_class,
                   ap.period_name, sub.subject_name
            FROM student_parents sp
            JOIN students s ON sp.student_id = s.student_id
            LEFT JOIN classes c ON s.class_id = c.class_id
            LEFT JOIN subject_averages sa ON s.student_id = sa.student_id
            LEFT JOIN academic_periods ap ON sa.academic_period_id = ap.period_id
            LEFT JOIN class_subjects cs ON sa.class_subject_id = cs.class_subject_id
            LEFT JOIN subjects sub ON cs.subject_id = sub.subject_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY s.last_name, s.first_name, ap.start_date DESC, sub.subject_name
        ", $params);
    }
    
    /**
     * Récupérer les paiements des enfants
     */
    public function getChildrenPayments($parentId, $academicYearId = null) {
        $where = ['sp.parent_id = ?'];
        $params = [$parentId];
        
        if ($academicYearId) {
            $where[] = 'i.academic_year_id = ?';
            $params[] = $academicYearId;
        }
        
        return $this->db->fetchAll("
            SELECT p.*, s.first_name, s.last_name, s.student_number,
                   i.invoice_number, i.total_amount, i.status as invoice_status,
                   c.currency_code, c.currency_name
            FROM student_parents sp
            JOIN students s ON sp.student_id = s.student_id
            JOIN payments p ON s.student_id = p.student_id
            JOIN invoices i ON p.invoice_id = i.invoice_id
            JOIN currencies c ON p.currency_id = c.currency_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.payment_date DESC
        ", $params);
    }
    
    /**
     * Envoyer une notification au parent
     */
    public function sendNotification($parentId, $title, $message, $type = 'info') {
        $notificationId = generateUID();
        
        $this->db->query("
            INSERT INTO notifications (
                notification_id, user_id, title, message, type, is_read,
                created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ", [
            $notificationId,
            $this->getParentById($parentId)['user_id'],
            $title,
            $message,
            $type,
            false,
            $_SESSION['user_id'] ?? null
        ]);
        
        return $notificationId;
    }
    
    /**
     * Récupérer les notifications d'un parent
     */
    public function getParentNotifications($parentId, $limit = 10) {
        $parent = $this->getParentById($parentId);
        if (!$parent) {
            return [];
        }
        
        return $this->db->fetchAll("
            SELECT * FROM notifications 
            WHERE user_id = ?
            ORDER BY created_at DESC
            LIMIT ?
        ", [$parent['user_id'], $limit]);
    }
    
    /**
     * Marquer une notification comme lue
     */
    public function markNotificationAsRead($notificationId) {
        $this->db->query("
            UPDATE notifications 
            SET is_read = TRUE, read_at = NOW()
            WHERE notification_id = ?
        ", [$notificationId]);
        
        return true;
    }
    
    /**
     * Récupérer les statistiques des parents
     */
    public function getParentStatistics() {
        $stats = [];
        
        try {
            // Total des parents
            $result = $this->db->fetchOne("
                SELECT COUNT(*) as count FROM parents
            ");
            $stats['total_parents'] = $result['count'];
            
            // Parents actifs
            $result = $this->db->fetchOne("
                SELECT COUNT(*) as count FROM parents p
                JOIN users u ON p.user_id = u.user_id
                WHERE u.is_active = TRUE
            ");
            $stats['active_parents'] = $result['count'];
            
            // Parents avec enfants
            $result = $this->db->fetchOne("
                SELECT COUNT(DISTINCT p.parent_id) as count 
                FROM parents p
                JOIN student_parents sp ON p.parent_id = sp.parent_id
            ");
            $stats['parents_with_children'] = $result['count'];
            
            // Répartition par relation
            $result = $this->db->fetchAll("
                SELECT p.relationship, COUNT(*) as count
                FROM parents p
                GROUP BY p.relationship
            ");
            $stats['by_relationship'] = $result;
            
        } catch (Exception $e) {
            logMessage('error', 'Erreur statistiques parents: ' . $e->getMessage());
        }
        
        return $stats;
    }
}
