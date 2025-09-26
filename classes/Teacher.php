<?php
/**
 * Classe de gestion des enseignants
 * Système de Gestion Scolaire - Tanga
 */

class Teacher {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Créer un nouvel enseignant
     */
    public function create($data) {
        try {
            $this->db->beginTransaction();
            
            // Générer un UID pour l'utilisateur
            $userId = generateUID();
            
            // Créer l'utilisateur
            $this->db->query("
                INSERT INTO users (
                    user_id, username, email, password_hash, first_name, last_name, 
                    middle_name, phone, date_of_birth, gender, address, city, 
                    country, postal_code, status, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $userId,
                $data['username'],
                $data['email'],
                hashPassword($data['password']),
                $data['first_name'],
                $data['last_name'],
                $data['middle_name'] ?? null,
                $data['phone'] ?? null,
                $data['date_of_birth'] ?? null,
                $data['gender'] ?? null,
                $data['address'] ?? null,
                $data['city'] ?? null,
                $data['country'] ?? 'République Démocratique du Congo',
                $data['postal_code'] ?? null,
                'active',
                $_SESSION['user_id'] ?? null
            ]);
            
            // Générer le numéro d'enseignant
            $teacherNumber = $this->generateTeacherNumber();
            
            // Créer l'enseignant
            $teacherId = generateUID();
            $this->db->query("
                INSERT INTO teachers (
                    teacher_id, teacher_number, user_id, employee_id, hire_date,
                    contract_type, employment_status, department, specialization,
                    qualification, years_of_experience, salary_grade,
                    bank_name, bank_account, social_security_number, tax_id,
                    emergency_contact_name, emergency_contact_phone, emergency_contact_relationship,
                    medical_conditions, notes, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $teacherId,
                $teacherNumber,
                $userId,
                $data['employee_id'] ?? null,
                $data['hire_date'] ?? date('Y-m-d'),
                $data['contract_type'] ?? 'contract',
                $data['employment_status'] ?? 'active',
                $data['department'] ?? null,
                $data['specialization'] ?? null,
                $data['qualification'] ?? null,
                $data['years_of_experience'] ?? 0,
                $data['salary_grade'] ?? null,
                $data['bank_name'] ?? null,
                $data['bank_account'] ?? null,
                $data['social_security_number'] ?? null,
                $data['tax_id'] ?? null,
                $data['emergency_contact_name'] ?? null,
                $data['emergency_contact_phone'] ?? null,
                $data['emergency_contact_relationship'] ?? null,
                $data['medical_conditions'] ?? null,
                $data['notes'] ?? null,
                $_SESSION['user_id'] ?? null
            ]);
            
            // Assigner le rôle d'enseignant
            $this->assignTeacherRole($userId);
            
            $this->db->commit();
            return $teacherId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Mettre à jour un enseignant
     */
    public function update($teacherId, $data) {
        try {
            $this->db->beginTransaction();
            
            // Récupérer l'ID utilisateur
            $teacher = $this->getById($teacherId);
            $userId = $teacher['user_id'];
            
            // Mettre à jour les informations utilisateur
            $userFields = ['first_name', 'last_name', 'middle_name', 'phone', 'date_of_birth', 'gender', 'address', 'city', 'country', 'postal_code'];
            $userUpdates = [];
            $userValues = [];
            
            foreach ($userFields as $field) {
                if (isset($data[$field])) {
                    $userUpdates[] = "$field = ?";
                    $userValues[] = $data[$field];
                }
            }
            
            if (!empty($userUpdates)) {
                $userValues[] = $userId;
                $this->db->query("
                    UPDATE users 
                    SET " . implode(', ', $userUpdates) . ", updated_at = NOW(), updated_by = ?
                    WHERE user_id = ?
                ", array_merge($userValues, [$_SESSION['user_id'] ?? null, $userId]));
            }
            
            // Mettre à jour les informations enseignant
            $teacherFields = [
                'employee_id', 'hire_date', 'contract_type', 'employment_status', 'department',
                'specialization', 'qualification', 'years_of_experience', 'salary_grade',
                'bank_name', 'bank_account', 'social_security_number', 'tax_id',
                'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relationship',
                'medical_conditions', 'notes'
            ];
            
            $teacherUpdates = [];
            $teacherValues = [];
            
            foreach ($teacherFields as $field) {
                if (isset($data[$field])) {
                    $teacherUpdates[] = "$field = ?";
                    $teacherValues[] = $data[$field];
                }
            }
            
            if (!empty($teacherUpdates)) {
                $teacherValues[] = $teacherId;
                $this->db->query("
                    UPDATE teachers 
                    SET " . implode(', ', $teacherUpdates) . ", updated_at = NOW(), updated_by = ?
                    WHERE teacher_id = ?
                ", array_merge($teacherValues, [$_SESSION['user_id'] ?? null, $teacherId]));
            }
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Supprimer un enseignant
     */
    public function delete($teacherId) {
        try {
            $this->db->beginTransaction();
            
            // Récupérer l'ID utilisateur
            $teacher = $this->getById($teacherId);
            $userId = $teacher['user_id'];
            
            // Supprimer les données liées
            $this->db->query("DELETE FROM teacher_assignments WHERE teacher_id = ?", [$teacherId]);
            $this->db->query("DELETE FROM schedules WHERE teacher_id = ?", [$teacherId]);
            $this->db->query("DELETE FROM teacher_history WHERE teacher_id = ?", [$teacherId]);
            
            // Supprimer l'enseignant
            $this->db->query("DELETE FROM teachers WHERE teacher_id = ?", [$teacherId]);
            
            // Supprimer l'utilisateur
            $this->db->query("DELETE FROM users WHERE user_id = ?", [$userId]);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Récupérer un enseignant par ID
     */
    public function getById($teacherId) {
        return $this->db->fetchOne("
            SELECT t.*, u.username, u.email, u.first_name, u.last_name, u.middle_name, 
                   u.phone, u.date_of_birth, u.gender, u.address, u.city, u.country, u.postal_code
            FROM teachers t
            JOIN users u ON t.user_id = u.user_id
            WHERE t.teacher_id = ?
        ", [$teacherId]);
    }
    
    /**
     * Récupérer tous les enseignants
     */
    public function getAll($filters = []) {
        $where = ['1=1'];
        $params = [];
        
        if (!empty($filters['employment_status'])) {
            $where[] = 't.employment_status = ?';
            $params[] = $filters['employment_status'];
        }
        
        if (!empty($filters['contract_type'])) {
            $where[] = 't.contract_type = ?';
            $params[] = $filters['contract_type'];
        }
        
        if (!empty($filters['department'])) {
            $where[] = 't.department = ?';
            $params[] = $filters['department'];
        }
        
        if (!empty($filters['search'])) {
            $where[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR t.teacher_number LIKE ? OR u.email LIKE ?)';
            $searchTerm = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }
        
        $sql = "
            SELECT t.*, u.username, u.email, u.first_name, u.last_name, u.middle_name, 
                   u.phone, u.date_of_birth, u.gender, u.address, u.city, u.country
            FROM teachers t
            JOIN users u ON t.user_id = u.user_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY t.created_at DESC
        ";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Assigner le rôle d'enseignant à un utilisateur
     */
    private function assignTeacherRole($userId) {
        // Récupérer l'ID du rôle enseignant
        $role = $this->db->fetchOne("
            SELECT role_id FROM roles WHERE role_name = 'Enseignant'
        ");
        
        if ($role) {
            $this->db->query("
                INSERT INTO user_roles (user_role_id, user_id, role_id, is_primary, assigned_by) 
                VALUES (?, ?, ?, ?, ?)
            ", [generateUID(), $userId, $role['role_id'], true, $_SESSION['user_id'] ?? null]);
        }
    }
    
    /**
     * Générer un numéro d'enseignant unique
     */
    private function generateTeacherNumber() {
        $count = $this->db->fetchOne("
            SELECT COUNT(*) as count FROM teachers
        ");
        
        $number = str_pad($count['count'] + 1, 4, '0', STR_PAD_LEFT);
        return "TCH" . date('Y') . $number;
    }
    
    /**
     * Assigner un enseignant à une classe/matière
     */
    public function assignToClassSubject($teacherId, $classSubjectId, $academicYearId, $data = []) {
        $assignmentId = generateUID();
        
        $this->db->query("
            INSERT INTO teacher_assignments (
                assignment_id, teacher_id, class_subject_id, academic_year_id,
                assignment_type, start_date, end_date, status, hours_per_week, notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $assignmentId,
            $teacherId,
            $classSubjectId,
            $academicYearId,
            $data['assignment_type'] ?? 'primary',
            $data['start_date'] ?? date('Y-m-d'),
            $data['end_date'] ?? null,
            $data['status'] ?? 'active',
            $data['hours_per_week'] ?? 0,
            $data['notes'] ?? null
        ]);
        
        return $assignmentId;
    }
    
    /**
     * Récupérer les affectations d'un enseignant
     */
    public function getAssignments($teacherId, $academicYearId = null) {
        $where = ['ta.teacher_id = ?'];
        $params = [$teacherId];
        
        if ($academicYearId) {
            $where[] = 'ta.academic_year_id = ?';
            $params[] = $academicYearId;
        }
        
        return $this->db->fetchAll("
            SELECT ta.*, cs.hours_per_week as subject_hours, 
                   c.class_name, s.subject_name, ay.year_name
            FROM teacher_assignments ta
            JOIN class_subjects cs ON ta.class_subject_id = cs.class_subject_id
            JOIN classes c ON cs.class_id = c.class_id
            JOIN subjects s ON cs.subject_id = s.subject_id
            JOIN academic_years ay ON ta.academic_year_id = ay.academic_year_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY ta.start_date DESC
        ", $params);
    }
    
    /**
     * Créer un emploi du temps
     */
    public function createSchedule($data) {
        $scheduleId = generateUID();
        
        $this->db->query("
            INSERT INTO schedules (
                schedule_id, class_subject_id, teacher_id, academic_year_id,
                day_of_week, start_time, end_time, room, period_type, status, notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $scheduleId,
            $data['class_subject_id'],
            $data['teacher_id'],
            $data['academic_year_id'],
            $data['day_of_week'],
            $data['start_time'],
            $data['end_time'],
            $data['room'] ?? null,
            $data['period_type'] ?? 'regular',
            $data['status'] ?? 'active',
            $data['notes'] ?? null
        ]);
        
        return $scheduleId;
    }
    
    /**
     * Récupérer l'emploi du temps d'un enseignant
     */
    public function getSchedule($teacherId, $academicYearId = null) {
        $where = ['s.teacher_id = ?'];
        $params = [$teacherId];
        
        if ($academicYearId) {
            $where[] = 's.academic_year_id = ?';
            $params[] = $academicYearId;
        }
        
        return $this->db->fetchAll("
            SELECT s.*, c.class_name, sub.subject_name, cs.hours_per_week
            FROM schedules s
            JOIN class_subjects cs ON s.class_subject_id = cs.class_subject_id
            JOIN classes c ON cs.class_id = c.class_id
            JOIN subjects sub ON cs.subject_id = sub.subject_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY s.day_of_week, s.start_time
        ", $params);
    }
    
    /**
     * Ajouter une entrée à l'historique
     */
    public function addHistoryEntry($teacherId, $actionType, $description, $oldValues = null, $newValues = null) {
        $historyId = generateUID();
        
        $this->db->query("
            INSERT INTO teacher_history (
                history_id, teacher_id, action_type, action_date, description,
                old_values, new_values, performed_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $historyId,
            $teacherId,
            $actionType,
            date('Y-m-d'),
            $description,
            $oldValues ? json_encode($oldValues) : null,
            $newValues ? json_encode($newValues) : null,
            $_SESSION['user_id'] ?? null
        ]);
        
        return $historyId;
    }
    
    /**
     * Récupérer l'historique d'un enseignant
     */
    public function getHistory($teacherId, $limit = 50) {
        return $this->db->fetchAll("
            SELECT th.*, u.first_name, u.last_name
            FROM teacher_history th
            LEFT JOIN users u ON th.performed_by = u.user_id
            WHERE th.teacher_id = ?
            ORDER BY th.action_date DESC, th.created_at DESC
            LIMIT ?
        ", [$teacherId, $limit]);
    }
    
    /**
     * Récupérer les statistiques des enseignants
     */
    public function getStatistics() {
        $stats = [];
        
        try {
            // Total des enseignants
            $result = $this->db->fetchOne("
                SELECT COUNT(*) as count FROM teachers WHERE employment_status = 'active'
            ");
            $stats['total'] = $result['count'];
            
            // Par type de contrat
            $result = $this->db->fetchAll("
                SELECT contract_type, COUNT(*) as count 
                FROM teachers 
                WHERE employment_status = 'active'
                GROUP BY contract_type
            ");
            $stats['by_contract'] = $result;
            
            // Par département
            $result = $this->db->fetchAll("
                SELECT department, COUNT(*) as count 
                FROM teachers 
                WHERE employment_status = 'active' AND department IS NOT NULL
                GROUP BY department
                ORDER BY count DESC
            ");
            $stats['by_department'] = $result;
            
            // Par statut d'emploi
            $result = $this->db->fetchAll("
                SELECT employment_status, COUNT(*) as count 
                FROM teachers 
                GROUP BY employment_status
            ");
            $stats['by_status'] = $result;
            
        } catch (Exception $e) {
            logMessage('error', 'Erreur statistiques enseignants: ' . $e->getMessage());
        }
        
        return $stats;
    }
}
