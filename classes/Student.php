<?php
/**
 * Classe de gestion des élèves
 * Système de Gestion Scolaire - Tanga
 */

class Student {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Créer un nouvel élève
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
                $data['date_of_birth'],
                $data['gender'],
                $data['address'] ?? null,
                $data['city'] ?? null,
                $data['country'] ?? 'République Démocratique du Congo',
                $data['postal_code'] ?? null,
                'active',
                $_SESSION['user_id'] ?? null
            ]);
            
            // Générer le numéro d'élève
            $studentNumber = $this->generateStudentNumber($data['academic_year_id']);
            
            // Créer l'élève
            $studentId = generateUID();
            $this->db->query("
                INSERT INTO students (
                    student_id, student_number, user_id, admission_number, admission_date,
                    class_id, academic_year_id, student_status, enrollment_status,
                    date_of_birth, place_of_birth, nationality, religion, blood_group,
                    medical_conditions, emergency_contact_name, emergency_contact_phone,
                    emergency_contact_relationship, previous_school, previous_class,
                    transport_mode, transport_route, photo, notes, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $studentId,
                $studentNumber,
                $userId,
                $data['admission_number'] ?? null,
                $data['admission_date'] ?? date('Y-m-d'),
                $data['class_id'] ?? null,
                $data['academic_year_id'],
                $data['student_status'] ?? 'active',
                $data['enrollment_status'] ?? 'enrolled',
                $data['date_of_birth'],
                $data['place_of_birth'] ?? null,
                $data['nationality'] ?? 'Congolaise',
                $data['religion'] ?? null,
                $data['blood_group'] ?? null,
                $data['medical_conditions'] ?? null,
                $data['emergency_contact_name'] ?? null,
                $data['emergency_contact_phone'] ?? null,
                $data['emergency_contact_relationship'] ?? null,
                $data['previous_school'] ?? null,
                $data['previous_class'] ?? null,
                $data['transport_mode'] ?? null,
                $data['transport_route'] ?? null,
                $data['photo'] ?? null,
                $data['notes'] ?? null,
                $_SESSION['user_id'] ?? null
            ]);
            
            // Assigner le rôle d'élève
            $this->assignStudentRole($userId);
            
            $this->db->commit();
            return $studentId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Mettre à jour un élève
     */
    public function update($studentId, $data) {
        try {
            $this->db->beginTransaction();
            
            // Récupérer l'ID utilisateur
            $student = $this->getById($studentId);
            $userId = $student['user_id'];
            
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
            
            // Mettre à jour les informations élève
            $studentFields = [
                'class_id', 'student_status', 'enrollment_status', 'place_of_birth', 
                'nationality', 'religion', 'blood_group', 'medical_conditions',
                'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relationship',
                'previous_school', 'previous_class', 'transport_mode', 'transport_route', 'notes'
            ];
            
            $studentUpdates = [];
            $studentValues = [];
            
            foreach ($studentFields as $field) {
                if (isset($data[$field])) {
                    $studentUpdates[] = "$field = ?";
                    $studentValues[] = $data[$field];
                }
            }
            
            if (!empty($studentUpdates)) {
                $studentValues[] = $studentId;
                $this->db->query("
                    UPDATE students 
                    SET " . implode(', ', $studentUpdates) . ", updated_at = NOW(), updated_by = ?
                    WHERE student_id = ?
                ", array_merge($studentValues, [$_SESSION['user_id'] ?? null, $studentId]));
            }
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Supprimer un élève
     */
    public function delete($studentId) {
        try {
            $this->db->beginTransaction();
            
            // Récupérer l'ID utilisateur
            $student = $this->getById($studentId);
            $userId = $student['user_id'];
            
            // Supprimer les données liées
            $this->db->query("DELETE FROM parent_students WHERE student_id = ?", [$studentId]);
            $this->db->query("DELETE FROM student_re_enrollments WHERE student_id = ?", [$studentId]);
            $this->db->query("DELETE FROM student_applications WHERE student_id = ?", [$studentId]);
            
            // Supprimer l'élève
            $this->db->query("DELETE FROM students WHERE student_id = ?", [$studentId]);
            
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
     * Récupérer un élève par ID
     */
    public function getById($studentId) {
        return $this->db->fetchOne("
            SELECT s.*, u.username, u.email, u.first_name, u.last_name, u.middle_name, 
                   u.phone, u.date_of_birth, u.gender, u.address, u.city, u.country, u.postal_code,
                   c.class_name, ay.year_name
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            LEFT JOIN classes c ON s.class_id = c.class_id
            LEFT JOIN academic_years ay ON s.academic_year_id = ay.academic_year_id
            WHERE s.student_id = ?
        ", [$studentId]);
    }
    
    /**
     * Récupérer tous les élèves
     */
    public function getAll($filters = []) {
        $where = ['1=1'];
        $params = [];
        
        if (!empty($filters['academic_year_id'])) {
            $where[] = 's.academic_year_id = ?';
            $params[] = $filters['academic_year_id'];
        }
        
        if (!empty($filters['class_id'])) {
            $where[] = 's.class_id = ?';
            $params[] = $filters['class_id'];
        }
        
        if (!empty($filters['status'])) {
            $where[] = 's.student_status = ?';
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['enrollment_status'])) {
            $where[] = 's.enrollment_status = ?';
            $params[] = $filters['enrollment_status'];
        }
        
        if (!empty($filters['search'])) {
            $where[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR s.student_number LIKE ? OR u.email LIKE ?)';
            $searchTerm = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }
        
        $sql = "
            SELECT s.*, u.username, u.email, u.first_name, u.last_name, u.middle_name, 
                   u.phone, u.date_of_birth, u.gender, u.address, u.city, u.country,
                   c.class_name, ay.year_name
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            LEFT JOIN classes c ON s.class_id = c.class_id
            LEFT JOIN academic_years ay ON s.academic_year_id = ay.academic_year_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY s.created_at DESC
        ";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Assigner le rôle d'élève à un utilisateur
     */
    private function assignStudentRole($userId) {
        // Récupérer l'ID du rôle élève
        $role = $this->db->fetchOne("
            SELECT role_id FROM roles WHERE role_name = 'Élève'
        ");
        
        if ($role) {
            $this->db->query("
                INSERT INTO user_roles (user_role_id, user_id, role_id, is_primary, assigned_by) 
                VALUES (?, ?, ?, ?, ?)
            ", [generateUID(), $userId, $role['role_id'], true, $_SESSION['user_id'] ?? null]);
        }
    }
    
    /**
     * Générer un numéro d'élève unique
     */
    private function generateStudentNumber($academicYearId) {
        // Récupérer l'année académique
        $year = $this->db->fetchOne("
            SELECT year_name FROM academic_years WHERE academic_year_id = ?
        ", [$academicYearId]);
        
        $yearCode = substr($year['year_name'], 2, 2); // Ex: 2023-2024 -> 23
        
        // Compter les élèves existants pour cette année
        $count = $this->db->fetchOne("
            SELECT COUNT(*) as count FROM students WHERE academic_year_id = ?
        ", [$academicYearId]);
        
        $number = str_pad($count['count'] + 1, 4, '0', STR_PAD_LEFT);
        return "STU{$yearCode}{$number}";
    }
    
    /**
     * Créer une candidature
     */
    public function createApplication($data) {
        $applicationId = generateUID();
        $applicationNumber = $this->generateApplicationNumber();
        
        $this->db->query("
            INSERT INTO student_applications (
                application_id, application_number, academic_year_id, level_id, desired_class_id,
                first_name, last_name, middle_name, date_of_birth, gender, place_of_birth,
                nationality, father_name, father_phone, father_email, father_occupation,
                mother_name, mother_phone, mother_email, mother_occupation,
                guardian_name, guardian_phone, guardian_email, guardian_relationship,
                previous_school, previous_class, previous_marks, application_documents,
                application_status, application_notes, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ", [
            $applicationId,
            $applicationNumber,
            $data['academic_year_id'],
            $data['level_id'],
            $data['desired_class_id'] ?? null,
            $data['first_name'],
            $data['last_name'],
            $data['middle_name'] ?? null,
            $data['date_of_birth'],
            $data['gender'],
            $data['place_of_birth'] ?? null,
            $data['nationality'] ?? 'Congolaise',
            $data['father_name'] ?? null,
            $data['father_phone'] ?? null,
            $data['father_email'] ?? null,
            $data['father_occupation'] ?? null,
            $data['mother_name'] ?? null,
            $data['mother_phone'] ?? null,
            $data['mother_email'] ?? null,
            $data['mother_occupation'] ?? null,
            $data['guardian_name'] ?? null,
            $data['guardian_phone'] ?? null,
            $data['guardian_email'] ?? null,
            $data['guardian_relationship'] ?? null,
            $data['previous_school'] ?? null,
            $data['previous_class'] ?? null,
            json_encode($data['previous_marks'] ?? []),
            json_encode($data['application_documents'] ?? []),
            $data['application_status'] ?? 'submitted',
            $data['application_notes'] ?? null
        ]);
        
        return $applicationId;
    }
    
    /**
     * Générer un numéro de candidature
     */
    private function generateApplicationNumber() {
        $date = date('Ymd');
        $count = $this->db->fetchOne("
            SELECT COUNT(*) as count FROM student_applications WHERE DATE(created_at) = CURDATE()
        ");
        
        $number = str_pad($count['count'] + 1, 4, '0', STR_PAD_LEFT);
        return "APP{$date}{$number}";
    }
    
    /**
     * Récupérer toutes les candidatures
     */
    public function getApplications($filters = []) {
        $where = ['1=1'];
        $params = [];
        
        if (!empty($filters['academic_year_id'])) {
            $where[] = 'sa.academic_year_id = ?';
            $params[] = $filters['academic_year_id'];
        }
        
        if (!empty($filters['status'])) {
            $where[] = 'sa.application_status = ?';
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['search'])) {
            $where[] = '(sa.first_name LIKE ? OR sa.last_name LIKE ? OR sa.application_number LIKE ?)';
            $searchTerm = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
        }
        
        $sql = "
            SELECT sa.*, el.level_name, c.class_name, ay.year_name
            FROM student_applications sa
            LEFT JOIN education_levels el ON sa.level_id = el.level_id
            LEFT JOIN classes c ON sa.desired_class_id = c.class_id
            LEFT JOIN academic_years ay ON sa.academic_year_id = ay.academic_year_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY sa.created_at DESC
        ";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Traiter une candidature
     */
    public function processApplication($applicationId, $action, $notes = '') {
        $status = $action === 'accept' ? 'accepted' : 'rejected';
        
        $this->db->query("
            UPDATE student_applications 
            SET application_status = ?, application_notes = ?, reviewed_by = ?, reviewed_at = NOW()
            WHERE application_id = ?
        ", [$status, $notes, $_SESSION['user_id'] ?? null, $applicationId]);
        
        // Si accepté, créer l'élève
        if ($action === 'accept') {
            $application = $this->db->fetchOne("
                SELECT * FROM student_applications WHERE application_id = ?
            ", [$applicationId]);
            
            // Créer l'utilisateur et l'élève
            $studentData = [
                'username' => strtolower($application['first_name'] . '.' . $application['last_name']),
                'email' => $application['father_email'] ?? $application['mother_email'] ?? '',
                'password' => 'password123', // Mot de passe temporaire
                'first_name' => $application['first_name'],
                'last_name' => $application['last_name'],
                'middle_name' => $application['middle_name'],
                'date_of_birth' => $application['date_of_birth'],
                'gender' => $application['gender'],
                'academic_year_id' => $application['academic_year_id'],
                'class_id' => $application['desired_class_id'],
                'student_status' => 'active',
                'enrollment_status' => 'enrolled'
            ];
            
            $studentId = $this->create($studentData);
            
            // Mettre à jour la candidature avec l'ID de l'élève
            $this->db->query("
                UPDATE student_applications 
                SET student_id = ? 
                WHERE application_id = ?
            ", [$studentId, $applicationId]);
            
            return $studentId;
        }
        
        return true;
    }
    
    /**
     * Créer une réinscription
     */
    public function createReEnrollment($studentId, $academicYearId, $newClassId) {
        // Récupérer la classe actuelle
        $student = $this->getById($studentId);
        $previousClassId = $student['class_id'];
        
        $reEnrollmentId = generateUID();
        
        $this->db->query("
            INSERT INTO student_re_enrollments (
                re_enrollment_id, student_id, academic_year_id, previous_class_id, 
                new_class_id, re_enrollment_status, application_date, created_at
            ) VALUES (?, ?, ?, ?, ?, 'pending', CURDATE(), NOW())
        ", [$reEnrollmentId, $studentId, $academicYearId, $previousClassId, $newClassId]);
        
        return $reEnrollmentId;
    }
    
    /**
     * Traiter une réinscription
     */
    public function processReEnrollment($reEnrollmentId, $action, $notes = '') {
        $status = $action === 'approve' ? 'approved' : 'rejected';
        
        $this->db->query("
            UPDATE student_re_enrollments 
            SET re_enrollment_status = ?, notes = ?, approved_by = ?, approved_at = NOW()
            WHERE re_enrollment_id = ?
        ", [$status, $notes, $_SESSION['user_id'] ?? null, $reEnrollmentId]);
        
        // Si approuvé, mettre à jour la classe de l'élève
        if ($action === 'approve') {
            $reEnrollment = $this->db->fetchOne("
                SELECT * FROM student_re_enrollments WHERE re_enrollment_id = ?
            ", [$reEnrollmentId]);
            
            $this->db->query("
                UPDATE students 
                SET class_id = ?, updated_at = NOW(), updated_by = ?
                WHERE student_id = ?
            ", [$reEnrollment['new_class_id'], $_SESSION['user_id'] ?? null, $reEnrollment['student_id']]);
        }
        
        return true;
    }
    
    /**
     * Récupérer les statistiques des élèves
     */
    public function getStatistics($academicYearId = null) {
        $where = $academicYearId ? "WHERE s.academic_year_id = ?" : "";
        $params = $academicYearId ? [$academicYearId] : [];
        
        $stats = [];
        
        // Total des élèves
        $result = $this->db->fetchOne("
            SELECT COUNT(*) as count FROM students s $where
        ", $params);
        $stats['total'] = $result['count'];
        
        // Par statut
        $result = $this->db->fetchAll("
            SELECT student_status, COUNT(*) as count 
            FROM students s $where
            GROUP BY student_status
        ", $params);
        $stats['by_status'] = $result;
        
        // Par classe
        $result = $this->db->fetchAll("
            SELECT c.class_name, COUNT(*) as count 
            FROM students s
            LEFT JOIN classes c ON s.class_id = c.class_id
            $where
            GROUP BY c.class_name
            ORDER BY count DESC
        ", $params);
        $stats['by_class'] = $result;
        
        return $stats;
    }
}
