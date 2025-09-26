<?php
/**
 * Classe de gestion des classes et matières
 * Système de Gestion Scolaire - Tanga
 */

class ClassSubject {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Créer une nouvelle classe
     */
    public function createClass($data) {
        try {
            $this->db->beginTransaction();
            
            $classId = generateUID();
            
            $this->db->query("
                INSERT INTO classes (
                    class_id, class_name, class_code, level_id, capacity, room_number,
                    class_teacher_id, academic_year_id, status, description, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $classId,
                $data['class_name'],
                $data['class_code'],
                $data['level_id'],
                $data['capacity'] ?? 40,
                $data['room_number'] ?? null,
                $data['class_teacher_id'] ?? null,
                $data['academic_year_id'],
                $data['status'] ?? 'active',
                $data['description'] ?? null,
                $_SESSION['user_id'] ?? null
            ]);
            
            $this->db->commit();
            return $classId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Mettre à jour une classe
     */
    public function updateClass($classId, $data) {
        try {
            $this->db->beginTransaction();
            
            $updateFields = [];
            $updateValues = [];
            
            $allowedFields = [
                'class_name', 'class_code', 'level_id', 'capacity', 'room_number',
                'class_teacher_id', 'status', 'description'
            ];
            
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updateFields[] = "$field = ?";
                    $updateValues[] = $data[$field];
                }
            }
            
            if (!empty($updateFields)) {
                $updateValues[] = $classId;
                
                $this->db->query("
                    UPDATE classes 
                    SET " . implode(', ', $updateFields) . ", updated_at = NOW(), updated_by = ?
                    WHERE class_id = ?
                ", array_merge($updateValues, [$_SESSION['user_id'] ?? null, $classId]));
            }
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Supprimer une classe
     */
    public function deleteClass($classId) {
        try {
            // Vérifier s'il y a des élèves dans cette classe
            $students = $this->db->fetchOne("
                SELECT COUNT(*) as count FROM students WHERE class_id = ?
            ", [$classId]);
            
            if ($students['count'] > 0) {
                throw new Exception('Impossible de supprimer une classe contenant des élèves.');
            }
            
            // Supprimer les affectations de matières
            $this->db->query("
                DELETE FROM class_subjects WHERE class_id = ?
            ", [$classId]);
            
            // Supprimer la classe
            $this->db->query("
                DELETE FROM classes WHERE class_id = ?
            ", [$classId]);
            
            return true;
            
        } catch (Exception $e) {
            throw $e;
        }
    }
    
    /**
     * Récupérer une classe par ID
     */
    public function getClassById($classId) {
        return $this->db->fetchOne("
            SELECT c.*, el.level_name, ay.year_name, 
                   t.first_name as teacher_first_name, t.last_name as teacher_last_name
            FROM classes c
            LEFT JOIN education_levels el ON c.level_id = el.level_id
            LEFT JOIN academic_years ay ON c.academic_year_id = ay.academic_year_id
            LEFT JOIN teachers t ON c.class_teacher_id = t.teacher_id
            LEFT JOIN users u ON t.user_id = u.user_id
            WHERE c.class_id = ?
        ", [$classId]);
    }
    
    /**
     * Récupérer toutes les classes
     */
    public function getAllClasses($filters = []) {
        $where = ['1=1'];
        $params = [];
        
        if (!empty($filters['academic_year_id'])) {
            $where[] = 'c.academic_year_id = ?';
            $params[] = $filters['academic_year_id'];
        }
        
        if (!empty($filters['level_id'])) {
            $where[] = 'c.level_id = ?';
            $params[] = $filters['level_id'];
        }
        
        if (!empty($filters['status'])) {
            $where[] = 'c.status = ?';
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['search'])) {
            $where[] = '(c.class_name LIKE ? OR c.class_code LIKE ?)';
            $searchTerm = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$searchTerm, $searchTerm]);
        }
        
        $sql = "
            SELECT c.*, el.level_name, ay.year_name,
                   COUNT(s.student_id) as students_count,
                   t.first_name as teacher_first_name, t.last_name as teacher_last_name
            FROM classes c
            LEFT JOIN education_levels el ON c.level_id = el.level_id
            LEFT JOIN academic_years ay ON c.academic_year_id = ay.academic_year_id
            LEFT JOIN students s ON c.class_id = s.class_id AND s.student_status = 'active'
            LEFT JOIN teachers t ON c.class_teacher_id = t.teacher_id
            LEFT JOIN users u ON t.user_id = u.user_id
            WHERE " . implode(' AND ', $where) . "
            GROUP BY c.class_id
            ORDER BY el.level_order, c.class_name
        ";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Créer une nouvelle matière
     */
    public function createSubject($data) {
        $subjectId = generateUID();
        
        $this->db->query("
            INSERT INTO subjects (
                subject_id, subject_name, subject_code, subject_type, level_id,
                coefficient, max_marks, passing_marks, description, is_active
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $subjectId,
            $data['subject_name'],
            $data['subject_code'],
            $data['subject_type'] ?? 'core',
            $data['level_id'],
            $data['coefficient'] ?? 1.00,
            $data['max_marks'] ?? 20.00,
            $data['passing_marks'] ?? 10.00,
            $data['description'] ?? null,
            $data['is_active'] ?? true
        ]);
        
        return $subjectId;
    }
    
    /**
     * Mettre à jour une matière
     */
    public function updateSubject($subjectId, $data) {
        $updateFields = [];
        $updateValues = [];
        
        $allowedFields = [
            'subject_name', 'subject_code', 'subject_type', 'level_id',
            'coefficient', 'max_marks', 'passing_marks', 'description', 'is_active'
        ];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateFields[] = "$field = ?";
                $updateValues[] = $data[$field];
            }
        }
        
        if (!empty($updateFields)) {
            $updateValues[] = $subjectId;
            
            $this->db->query("
                UPDATE subjects 
                SET " . implode(', ', $updateFields) . ", updated_at = NOW()
                WHERE subject_id = ?
            ", $updateValues);
        }
        
        return true;
    }
    
    /**
     * Supprimer une matière
     */
    public function deleteSubject($subjectId) {
        // Vérifier s'il y a des affectations
        $assignments = $this->db->fetchOne("
            SELECT COUNT(*) as count FROM class_subjects WHERE subject_id = ?
        ", [$subjectId]);
        
        if ($assignments['count'] > 0) {
            throw new Exception('Impossible de supprimer une matière avec des affectations.');
        }
        
        $this->db->query("
            DELETE FROM subjects WHERE subject_id = ?
        ", [$subjectId]);
        
        return true;
    }
    
    /**
     * Récupérer une matière par ID
     */
    public function getSubjectById($subjectId) {
        return $this->db->fetchOne("
            SELECT s.*, el.level_name
            FROM subjects s
            LEFT JOIN education_levels el ON s.level_id = el.level_id
            WHERE s.subject_id = ?
        ", [$subjectId]);
    }
    
    /**
     * Récupérer toutes les matières
     */
    public function getAllSubjects($filters = []) {
        $where = ['1=1'];
        $params = [];
        
        if (!empty($filters['level_id'])) {
            $where[] = 's.level_id = ?';
            $params[] = $filters['level_id'];
        }
        
        if (!empty($filters['subject_type'])) {
            $where[] = 's.subject_type = ?';
            $params[] = $filters['subject_type'];
        }
        
        if (!empty($filters['is_active'])) {
            $where[] = 's.is_active = ?';
            $params[] = $filters['is_active'];
        }
        
        if (!empty($filters['search'])) {
            $where[] = '(s.subject_name LIKE ? OR s.subject_code LIKE ?)';
            $searchTerm = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$searchTerm, $searchTerm]);
        }
        
        $sql = "
            SELECT s.*, el.level_name
            FROM subjects s
            LEFT JOIN education_levels el ON s.level_id = el.level_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY el.level_order, s.subject_name
        ";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Assigner une matière à une classe
     */
    public function assignSubjectToClass($classId, $subjectId, $academicYearId, $data = []) {
        $classSubjectId = generateUID();
        
        $this->db->query("
            INSERT INTO class_subjects (
                class_subject_id, class_id, subject_id, teacher_id, hours_per_week,
                academic_year_id, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ", [
            $classSubjectId,
            $classId,
            $subjectId,
            $data['teacher_id'] ?? null,
            $data['hours_per_week'] ?? 0,
            $academicYearId,
            $data['status'] ?? 'active'
        ]);
        
        return $classSubjectId;
    }
    
    /**
     * Récupérer les matières d'une classe
     */
    public function getClassSubjects($classId, $academicYearId = null) {
        $where = ['cs.class_id = ?'];
        $params = [$classId];
        
        if ($academicYearId) {
            $where[] = 'cs.academic_year_id = ?';
            $params[] = $academicYearId;
        }
        
        return $this->db->fetchAll("
            SELECT cs.*, s.subject_name, s.subject_code, s.coefficient, s.max_marks,
                   t.first_name as teacher_first_name, t.last_name as teacher_last_name
            FROM class_subjects cs
            JOIN subjects s ON cs.subject_id = s.subject_id
            LEFT JOIN teachers t ON cs.teacher_id = t.teacher_id
            LEFT JOIN users u ON t.user_id = u.user_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY s.subject_name
        ", $params);
    }
    
    /**
     * Mettre à jour une affectation matière-classe
     */
    public function updateClassSubject($classSubjectId, $data) {
        $updateFields = [];
        $updateValues = [];
        
        $allowedFields = ['teacher_id', 'hours_per_week', 'status'];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateFields[] = "$field = ?";
                $updateValues[] = $data[$field];
            }
        }
        
        if (!empty($updateFields)) {
            $updateValues[] = $classSubjectId;
            
            $this->db->query("
                UPDATE class_subjects 
                SET " . implode(', ', $updateFields) . ", updated_at = NOW()
                WHERE class_subject_id = ?
            ", $updateValues);
        }
        
        return true;
    }
    
    /**
     * Supprimer une affectation matière-classe
     */
    public function deleteClassSubject($classSubjectId) {
        $this->db->query("
            DELETE FROM class_subjects WHERE class_subject_id = ?
        ", [$classSubjectId]);
        
        return true;
    }
    
    /**
     * Récupérer les niveaux d'éducation
     */
    public function getEducationLevels() {
        return $this->db->fetchAll("
            SELECT * FROM education_levels 
            WHERE is_active = TRUE 
            ORDER BY level_order
        ");
    }
    
    /**
     * Créer un niveau d'éducation
     */
    public function createEducationLevel($data) {
        $levelId = generateUID();
        
        $this->db->query("
            INSERT INTO education_levels (
                level_id, level_name, level_code, level_order, description, is_active
            ) VALUES (?, ?, ?, ?, ?, ?)
        ", [
            $levelId,
            $data['level_name'],
            $data['level_code'],
            $data['level_order'],
            $data['description'] ?? null,
            $data['is_active'] ?? true
        ]);
        
        return $levelId;
    }
    
    /**
     * Récupérer les statistiques des classes
     */
    public function getClassStatistics($academicYearId = null) {
        $where = $academicYearId ? "WHERE c.academic_year_id = ?" : "";
        $params = $academicYearId ? [$academicYearId] : [];
        
        $stats = [];
        
        try {
            // Total des classes
            $result = $this->db->fetchOne("
                SELECT COUNT(*) as count FROM classes c $where
            ", $params);
            $stats['total_classes'] = $result['count'];
            
            // Par niveau
            $result = $this->db->fetchAll("
                SELECT el.level_name, COUNT(*) as count 
                FROM classes c
                LEFT JOIN education_levels el ON c.level_id = el.level_id
                $where
                GROUP BY el.level_name
                ORDER BY el.level_order
            ", $params);
            $stats['by_level'] = $result;
            
            // Capacité totale
            $result = $this->db->fetchOne("
                SELECT SUM(capacity) as total FROM classes c $where
            ", $params);
            $stats['total_capacity'] = $result['total'] ?? 0;
            
            // Élèves inscrits
            $result = $this->db->fetchOne("
                SELECT COUNT(*) as count 
                FROM students s
                JOIN classes c ON s.class_id = c.class_id
                WHERE s.student_status = 'active' " . ($academicYearId ? "AND c.academic_year_id = ?" : "")
            ", $params);
            $stats['enrolled_students'] = $result['count'];
            
        } catch (Exception $e) {
            logMessage('error', 'Erreur statistiques classes: ' . $e->getMessage());
        }
        
        return $stats;
    }
    
    /**
     * Récupérer les statistiques des matières
     */
    public function getSubjectStatistics() {
        $stats = [];
        
        try {
            // Total des matières
            $result = $this->db->fetchOne("
                SELECT COUNT(*) as count FROM subjects WHERE is_active = TRUE
            ");
            $stats['total_subjects'] = $result['count'];
            
            // Par type
            $result = $this->db->fetchAll("
                SELECT subject_type, COUNT(*) as count 
                FROM subjects 
                WHERE is_active = TRUE
                GROUP BY subject_type
            ");
            $stats['by_type'] = $result;
            
            // Par niveau
            $result = $this->db->fetchAll("
                SELECT el.level_name, COUNT(*) as count 
                FROM subjects s
                LEFT JOIN education_levels el ON s.level_id = el.level_id
                WHERE s.is_active = TRUE
                GROUP BY el.level_name
                ORDER BY el.level_order
            ");
            $stats['by_level'] = $result;
            
        } catch (Exception $e) {
            logMessage('error', 'Erreur statistiques matières: ' . $e->getMessage());
        }
        
        return $stats;
    }
}
