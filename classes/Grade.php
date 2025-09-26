<?php
/**
 * Classe de gestion des notes et bulletins
 * Système de Gestion Scolaire - Tanga
 */

class Grade {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Créer un type d'évaluation
     */
    public function createEvaluationType($data) {
        $evaluationTypeId = generateUID();
        
        $this->db->query("
            INSERT INTO evaluation_types (
                evaluation_type_id, type_name, type_code, weight, max_marks,
                duration_minutes, is_exam, description, is_active
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $evaluationTypeId,
            $data['type_name'],
            $data['type_code'],
            $data['weight'] ?? 1.00,
            $data['max_marks'] ?? 20.00,
            $data['duration_minutes'] ?? null,
            $data['is_exam'] ?? false,
            $data['description'] ?? null,
            $data['is_active'] ?? true
        ]);
        
        return $evaluationTypeId;
    }
    
    /**
     * Récupérer tous les types d'évaluation
     */
    public function getEvaluationTypes() {
        return $this->db->fetchAll("
            SELECT * FROM evaluation_types 
            WHERE is_active = TRUE 
            ORDER BY type_name
        ");
    }
    
    /**
     * Créer une évaluation
     */
    public function createEvaluation($data) {
        $evaluationId = generateUID();
        
        $this->db->query("
            INSERT INTO evaluations (
                evaluation_id, evaluation_name, class_subject_id, evaluation_type_id,
                academic_period_id, evaluation_date, start_time, end_time, max_marks,
                passing_marks, weight, room, instructions, status, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $evaluationId,
            $data['evaluation_name'],
            $data['class_subject_id'],
            $data['evaluation_type_id'],
            $data['academic_period_id'],
            $data['evaluation_date'],
            $data['start_time'] ?? null,
            $data['end_time'] ?? null,
            $data['max_marks'],
            $data['passing_marks'],
            $data['weight'] ?? 1.00,
            $data['room'] ?? null,
            $data['instructions'] ?? null,
            $data['status'] ?? 'scheduled',
            $_SESSION['user_id'] ?? null
        ]);
        
        return $evaluationId;
    }
    
    /**
     * Récupérer les évaluations d'une classe/matière
     */
    public function getEvaluations($classSubjectId, $academicPeriodId = null) {
        $where = ['e.class_subject_id = ?'];
        $params = [$classSubjectId];
        
        if ($academicPeriodId) {
            $where[] = 'e.academic_period_id = ?';
            $params[] = $academicPeriodId;
        }
        
        return $this->db->fetchAll("
            SELECT e.*, et.type_name, et.type_code, ap.period_name
            FROM evaluations e
            JOIN evaluation_types et ON e.evaluation_type_id = et.evaluation_type_id
            JOIN academic_periods ap ON e.academic_period_id = ap.period_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY e.evaluation_date DESC
        ", $params);
    }
    
    /**
     * Saisir une note
     */
    public function createGrade($data) {
        try {
            $this->db->beginTransaction();
            
            $gradeId = generateUID();
            
            // Calculer le pourcentage et la lettre de note
            $percentage = ($data['marks_obtained'] / $data['max_marks']) * 100;
            $gradeLetter = $this->calculateGradeLetter($percentage);
            $gradePoint = $this->calculateGradePoint($percentage);
            
            // Déterminer le statut
            $status = $data['marks_obtained'] >= $data['passing_marks'] ? 'pass' : 'fail';
            if ($data['marks_obtained'] == 0) {
                $status = 'absent';
            }
            
            $this->db->query("
                INSERT INTO grades (
                    grade_id, student_id, evaluation_id, marks_obtained, max_marks,
                    grade_letter, grade_point, status, remarks, entered_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $gradeId,
                $data['student_id'],
                $data['evaluation_id'],
                $data['marks_obtained'],
                $data['max_marks'],
                $gradeLetter,
                $gradePoint,
                $status,
                $data['remarks'] ?? null,
                $_SESSION['user_id'] ?? null
            ]);
            
            // Recalculer les moyennes
            $this->recalculateSubjectAverage($data['student_id'], $data['evaluation_id']);
            
            $this->db->commit();
            return $gradeId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Mettre à jour une note
     */
    public function updateGrade($gradeId, $data) {
        try {
            $this->db->beginTransaction();
            
            // Récupérer la note existante
            $grade = $this->db->fetchOne("
                SELECT * FROM grades WHERE grade_id = ?
            ", [$gradeId]);
            
            // Calculer le pourcentage et la lettre de note
            $percentage = ($data['marks_obtained'] / $data['max_marks']) * 100;
            $gradeLetter = $this->calculateGradeLetter($percentage);
            $gradePoint = $this->calculateGradePoint($percentage);
            
            // Déterminer le statut
            $status = $data['marks_obtained'] >= $data['passing_marks'] ? 'pass' : 'fail';
            if ($data['marks_obtained'] == 0) {
                $status = 'absent';
            }
            
            $this->db->query("
                UPDATE grades 
                SET marks_obtained = ?, max_marks = ?, grade_letter = ?, 
                    grade_point = ?, status = ?, remarks = ?, updated_at = NOW(), updated_by = ?
                WHERE grade_id = ?
            ", [
                $data['marks_obtained'],
                $data['max_marks'],
                $gradeLetter,
                $gradePoint,
                $status,
                $data['remarks'] ?? null,
                $_SESSION['user_id'] ?? null,
                $gradeId
            ]);
            
            // Recalculer les moyennes
            $this->recalculateSubjectAverage($grade['student_id'], $grade['evaluation_id']);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Supprimer une note
     */
    public function deleteGrade($gradeId) {
        try {
            $this->db->beginTransaction();
            
            // Récupérer la note
            $grade = $this->db->fetchOne("
                SELECT * FROM grades WHERE grade_id = ?
            ", [$gradeId]);
            
            // Supprimer la note
            $this->db->query("
                DELETE FROM grades WHERE grade_id = ?
            ", [$gradeId]);
            
            // Recalculer les moyennes
            $this->recalculateSubjectAverage($grade['student_id'], $grade['evaluation_id']);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Récupérer les notes d'un élève
     */
    public function getStudentGrades($studentId, $academicPeriodId = null) {
        $where = ['g.student_id = ?'];
        $params = [$studentId];
        
        if ($academicPeriodId) {
            $where[] = 'e.academic_period_id = ?';
            $params[] = $academicPeriodId;
        }
        
        return $this->db->fetchAll("
            SELECT g.*, e.evaluation_name, e.evaluation_date, e.max_marks as evaluation_max_marks,
                   et.type_name, s.subject_name, c.class_name, ap.period_name
            FROM grades g
            JOIN evaluations e ON g.evaluation_id = e.evaluation_id
            JOIN evaluation_types et ON e.evaluation_type_id = et.evaluation_type_id
            JOIN class_subjects cs ON e.class_subject_id = cs.class_subject_id
            JOIN subjects s ON cs.subject_id = s.subject_id
            JOIN classes c ON cs.class_id = c.class_id
            JOIN academic_periods ap ON e.academic_period_id = ap.period_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY e.evaluation_date DESC, s.subject_name
        ", $params);
    }
    
    /**
     * Récupérer les notes d'une évaluation
     */
    public function getEvaluationGrades($evaluationId) {
        return $this->db->fetchAll("
            SELECT g.*, s.first_name, s.last_name, s.student_number
            FROM grades g
            JOIN students s ON g.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            WHERE g.evaluation_id = ?
            ORDER BY s.last_name, s.first_name
        ", [$evaluationId]);
    }
    
    /**
     * Recalculer la moyenne d'un élève pour une matière
     */
    private function recalculateSubjectAverage($studentId, $evaluationId) {
        // Récupérer l'évaluation
        $evaluation = $this->db->fetchOne("
            SELECT * FROM evaluations WHERE evaluation_id = ?
        ", [$evaluationId]);
        
        // Récupérer toutes les notes de l'élève pour cette matière dans cette période
        $grades = $this->db->fetchAll("
            SELECT g.*, e.weight
            FROM grades g
            JOIN evaluations e ON g.evaluation_id = e.evaluation_id
            WHERE g.student_id = ? AND e.class_subject_id = ? AND e.academic_period_id = ?
        ", [$studentId, $evaluation['class_subject_id'], $evaluation['academic_period_id']]);
        
        if (empty($grades)) {
            return;
        }
        
        // Calculer la moyenne pondérée
        $totalWeightedMarks = 0;
        $totalWeight = 0;
        
        foreach ($grades as $grade) {
            $weightedMarks = $grade['marks_obtained'] * $grade['weight'];
            $totalWeightedMarks += $weightedMarks;
            $totalWeight += $grade['weight'];
        }
        
        $averageMarks = $totalWeight > 0 ? $totalWeightedMarks / $totalWeight : 0;
        $maxMarks = $grades[0]['max_marks']; // Supposons que toutes les notes ont le même max
        
        // Calculer le rang dans la classe
        $rankInClass = $this->calculateRankInClass($studentId, $evaluation['class_subject_id'], $evaluation['academic_period_id']);
        $rankInLevel = $this->calculateRankInLevel($studentId, $evaluation['class_subject_id'], $evaluation['academic_period_id']);
        
        // Mettre à jour ou créer la moyenne
        $existingAverage = $this->db->fetchOne("
            SELECT subject_average_id FROM subject_averages 
            WHERE student_id = ? AND class_subject_id = ? AND academic_period_id = ?
        ", [$studentId, $evaluation['class_subject_id'], $evaluation['academic_period_id']]);
        
        if ($existingAverage) {
            $this->db->query("
                UPDATE subject_averages 
                SET average_marks = ?, max_marks = ?, grade_letter = ?, grade_point = ?,
                    rank_in_class = ?, rank_in_level = ?, evaluations_count = ?, 
                    total_weight = ?, calculated_at = NOW(), calculated_by = ?
                WHERE subject_average_id = ?
            ", [
                $averageMarks, $maxMarks, $this->calculateGradeLetter(($averageMarks / $maxMarks) * 100),
                $this->calculateGradePoint(($averageMarks / $maxMarks) * 100), $rankInClass, $rankInLevel,
                count($grades), $totalWeight, $_SESSION['user_id'] ?? null, $existingAverage['subject_average_id']
            ]);
        } else {
            $subjectAverageId = generateUID();
            $this->db->query("
                INSERT INTO subject_averages (
                    subject_average_id, student_id, class_subject_id, academic_period_id,
                    average_marks, max_marks, grade_letter, grade_point, rank_in_class,
                    rank_in_level, evaluations_count, total_weight, calculated_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $subjectAverageId, $studentId, $evaluation['class_subject_id'], $evaluation['academic_period_id'],
                $averageMarks, $maxMarks, $this->calculateGradeLetter(($averageMarks / $maxMarks) * 100),
                $this->calculateGradePoint(($averageMarks / $maxMarks) * 100), $rankInClass, $rankInLevel,
                count($grades), $totalWeight, $_SESSION['user_id'] ?? null
            ]);
        }
    }
    
    /**
     * Calculer le rang dans la classe
     */
    private function calculateRankInClass($studentId, $classSubjectId, $academicPeriodId) {
        $result = $this->db->fetchOne("
            SELECT COUNT(*) + 1 as rank
            FROM subject_averages sa1
            WHERE sa1.class_subject_id = ? AND sa1.academic_period_id = ?
            AND sa1.average_marks > (
                SELECT sa2.average_marks 
                FROM subject_averages sa2 
                WHERE sa2.student_id = ? AND sa2.class_subject_id = ? AND sa2.academic_period_id = ?
            )
        ", [$classSubjectId, $academicPeriodId, $studentId, $classSubjectId, $academicPeriodId]);
        
        return $result['rank'] ?? 1;
    }
    
    /**
     * Calculer le rang dans le niveau
     */
    private function calculateRankInLevel($studentId, $classSubjectId, $academicPeriodId) {
        // Récupérer le niveau de la classe
        $level = $this->db->fetchOne("
            SELECT el.level_id FROM classes c
            JOIN class_subjects cs ON c.class_id = cs.class_id
            JOIN education_levels el ON c.level_id = el.level_id
            WHERE cs.class_subject_id = ?
        ", [$classSubjectId]);
        
        if (!$level) {
            return 1;
        }
        
        $result = $this->db->fetchOne("
            SELECT COUNT(*) + 1 as rank
            FROM subject_averages sa1
            JOIN class_subjects cs1 ON sa1.class_subject_id = cs1.class_subject_id
            JOIN classes c1 ON cs1.class_id = c1.class_id
            WHERE c1.level_id = ? AND sa1.academic_period_id = ?
            AND sa1.average_marks > (
                SELECT sa2.average_marks 
                FROM subject_averages sa2 
                WHERE sa2.student_id = ? AND sa2.class_subject_id = ? AND sa2.academic_period_id = ?
            )
        ", [$level['level_id'], $academicPeriodId, $studentId, $classSubjectId, $academicPeriodId]);
        
        return $result['rank'] ?? 1;
    }
    
    /**
     * Calculer la lettre de note
     */
    private function calculateGradeLetter($percentage) {
        if ($percentage >= 90) return 'A+';
        if ($percentage >= 80) return 'A';
        if ($percentage >= 70) return 'B+';
        if ($percentage >= 60) return 'B';
        if ($percentage >= 50) return 'C+';
        if ($percentage >= 40) return 'C';
        if ($percentage >= 30) return 'D';
        return 'F';
    }
    
    /**
     * Calculer les points de note
     */
    private function calculateGradePoint($percentage) {
        if ($percentage >= 90) return 4.0;
        if ($percentage >= 80) return 3.7;
        if ($percentage >= 70) return 3.3;
        if ($percentage >= 60) return 3.0;
        if ($percentage >= 50) return 2.7;
        if ($percentage >= 40) return 2.3;
        if ($percentage >= 30) return 2.0;
        return 0.0;
    }
    
    /**
     * Générer un bulletin
     */
    public function generateReportCard($studentId, $academicPeriodId) {
        try {
            $this->db->beginTransaction();
            
            // Vérifier si le bulletin existe déjà
            $existing = $this->db->fetchOne("
                SELECT report_card_id FROM report_cards 
                WHERE student_id = ? AND academic_period_id = ?
            ", [$studentId, $academicPeriodId]);
            
            if ($existing) {
                throw new Exception('Un bulletin existe déjà pour cette période.');
            }
            
            // Récupérer les moyennes de l'élève
            $averages = $this->db->fetchAll("
                SELECT sa.*, s.subject_name, s.coefficient
                FROM subject_averages sa
                JOIN class_subjects cs ON sa.class_subject_id = cs.class_subject_id
                JOIN subjects s ON cs.subject_id = s.subject_id
                WHERE sa.student_id = ? AND sa.academic_period_id = ?
            ", [$studentId, $academicPeriodId]);
            
            if (empty($averages)) {
                throw new Exception('Aucune note trouvée pour cette période.');
            }
            
            // Calculer la moyenne générale
            $totalWeightedMarks = 0;
            $totalWeight = 0;
            $subjectsPassed = 0;
            $subjectsFailed = 0;
            
            foreach ($averages as $average) {
                $weightedMarks = $average['average_marks'] * $average['coefficient'];
                $totalWeightedMarks += $weightedMarks;
                $totalWeight += $average['coefficient'];
                
                if ($average['average_marks'] >= $average['max_marks'] * 0.5) {
                    $subjectsPassed++;
                } else {
                    $subjectsFailed++;
                }
            }
            
            $totalMarks = $totalWeight > 0 ? $totalWeightedMarks / $totalWeight : 0;
            $maxTotalMarks = $averages[0]['max_marks']; // Supposons que toutes les matières ont le même max
            
            // Calculer le rang dans la classe
            $rankInClass = $this->calculateClassRank($studentId, $academicPeriodId);
            $rankInLevel = $this->calculateLevelRank($studentId, $academicPeriodId);
            
            // Générer le numéro du bulletin
            $reportCardNumber = $this->generateReportCardNumber();
            
            // Créer le bulletin
            $reportCardId = generateUID();
            $this->db->query("
                INSERT INTO report_cards (
                    report_card_id, student_id, academic_period_id, report_card_number,
                    total_marks, max_marks, grade_letter, grade_point, rank_in_class,
                    rank_in_level, subjects_count, subjects_passed, subjects_failed,
                    status, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $reportCardId, $studentId, $academicPeriodId, $reportCardNumber,
                $totalMarks, $maxTotalMarks, $this->calculateGradeLetter(($totalMarks / $maxTotalMarks) * 100),
                $this->calculateGradePoint(($totalMarks / $maxTotalMarks) * 100), $rankInClass, $rankInLevel,
                count($averages), $subjectsPassed, $subjectsFailed,
                'draft', $_SESSION['user_id'] ?? null
            ]);
            
            $this->db->commit();
            return $reportCardId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Générer un numéro de bulletin
     */
    private function generateReportCardNumber() {
        $date = date('Ymd');
        $count = $this->db->fetchOne("
            SELECT COUNT(*) as count FROM report_cards WHERE DATE(created_at) = CURDATE()
        ");
        
        $number = str_pad($count['count'] + 1, 4, '0', STR_PAD_LEFT);
        return "RC{$date}{$number}";
    }
    
    /**
     * Calculer le rang dans la classe
     */
    private function calculateClassRank($studentId, $academicPeriodId) {
        // Récupérer la classe de l'élève
        $class = $this->db->fetchOne("
            SELECT s.class_id FROM students s
            WHERE s.student_id = ?
        ", [$studentId]);
        
        if (!$class) {
            return 1;
        }
        
        $result = $this->db->fetchOne("
            SELECT COUNT(*) + 1 as rank
            FROM report_cards rc1
            JOIN students s1 ON rc1.student_id = s1.student_id
            WHERE s1.class_id = ? AND rc1.academic_period_id = ?
            AND rc1.total_marks > (
                SELECT rc2.total_marks 
                FROM report_cards rc2 
                WHERE rc2.student_id = ? AND rc2.academic_period_id = ?
            )
        ", [$class['class_id'], $academicPeriodId, $studentId, $academicPeriodId]);
        
        return $result['rank'] ?? 1;
    }
    
    /**
     * Calculer le rang dans le niveau
     */
    private function calculateLevelRank($studentId, $academicPeriodId) {
        // Récupérer le niveau de l'élève
        $level = $this->db->fetchOne("
            SELECT el.level_id FROM students s
            JOIN classes c ON s.class_id = c.class_id
            JOIN education_levels el ON c.level_id = el.level_id
            WHERE s.student_id = ?
        ", [$studentId]);
        
        if (!$level) {
            return 1;
        }
        
        $result = $this->db->fetchOne("
            SELECT COUNT(*) + 1 as rank
            FROM report_cards rc1
            JOIN students s1 ON rc1.student_id = s1.student_id
            JOIN classes c1 ON s1.class_id = c1.class_id
            WHERE c1.level_id = ? AND rc1.academic_period_id = ?
            AND rc1.total_marks > (
                SELECT rc2.total_marks 
                FROM report_cards rc2 
                WHERE rc2.student_id = ? AND rc2.academic_period_id = ?
            )
        ", [$level['level_id'], $academicPeriodId, $studentId, $academicPeriodId]);
        
        return $result['rank'] ?? 1;
    }
    
    /**
     * Récupérer les bulletins d'un élève
     */
    public function getStudentReportCards($studentId) {
        return $this->db->fetchAll("
            SELECT rc.*, ap.period_name, ap.start_date, ap.end_date
            FROM report_cards rc
            JOIN academic_periods ap ON rc.academic_period_id = ap.period_id
            WHERE rc.student_id = ?
            ORDER BY ap.start_date DESC
        ", [$studentId]);
    }
    
    /**
     * Récupérer les statistiques des notes
     */
    public function getGradeStatistics($academicPeriodId = null) {
        $where = $academicPeriodId ? "WHERE e.academic_period_id = ?" : "";
        $params = $academicPeriodId ? [$academicPeriodId] : [];
        
        $stats = [];
        
        try {
            // Total des notes saisies
            $result = $this->db->fetchOne("
                SELECT COUNT(*) as count FROM grades g
                JOIN evaluations e ON g.evaluation_id = e.evaluation_id
                $where
            ", $params);
            $stats['total_grades'] = $result['count'];
            
            // Moyenne générale
            $result = $this->db->fetchOne("
                SELECT AVG(g.marks_obtained) as average FROM grades g
                JOIN evaluations e ON g.evaluation_id = e.evaluation_id
                $where
            ", $params);
            $stats['average_grade'] = $result['average'] ?? 0;
            
            // Répartition par statut
            $result = $this->db->fetchAll("
                SELECT g.status, COUNT(*) as count FROM grades g
                JOIN evaluations e ON g.evaluation_id = e.evaluation_id
                $where
                GROUP BY g.status
            ", $params);
            $stats['by_status'] = $result;
            
        } catch (Exception $e) {
            logMessage('error', 'Erreur statistiques notes: ' . $e->getMessage());
        }
        
        return $stats;
    }
}
