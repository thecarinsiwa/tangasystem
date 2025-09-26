<?php
/**
 * Classe de gestion des années académiques
 * Système de Gestion Scolaire - Tanga
 */

class AcademicYear {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Créer une nouvelle année académique
     */
    public function create($data) {
        try {
            $this->db->beginTransaction();
            
            $academicYearId = generateUID();
            
            $this->db->query("
                INSERT INTO academic_years (
                    academic_year_id, year_name, start_date, end_date, 
                    enrollment_start, enrollment_end, school_days, 
                    holidays, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $academicYearId,
                $data['year_name'],
                $data['start_date'],
                $data['end_date'],
                $data['enrollment_start'] ?? null,
                $data['enrollment_end'] ?? null,
                $data['school_days'] ?? 180,
                json_encode($data['holidays'] ?? []),
                $_SESSION['user_id'] ?? null
            ]);
            
            // Créer les périodes académiques si fournies
            if (!empty($data['periods'])) {
                foreach ($data['periods'] as $period) {
                    $this->createPeriod($academicYearId, $period);
                }
            }
            
            $this->db->commit();
            return $academicYearId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Mettre à jour une année académique
     */
    public function update($academicYearId, $data) {
        try {
            $this->db->beginTransaction();
            
            // Récupérer les anciennes valeurs
            $oldValues = $this->db->fetchOne("
                SELECT * FROM academic_years WHERE academic_year_id = ?
            ", [$academicYearId]);
            
            $updateFields = [];
            $updateValues = [];
            
            $allowedFields = [
                'year_name', 'start_date', 'end_date', 'enrollment_start', 
                'enrollment_end', 'school_days', 'holidays'
            ];
            
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updateFields[] = "$field = ?";
                    if ($field === 'holidays') {
                        $updateValues[] = json_encode($data[$field]);
                    } else {
                        $updateValues[] = $data[$field];
                    }
                }
            }
            
            if (!empty($updateFields)) {
                $updateValues[] = $academicYearId;
                
                $this->db->query("
                    UPDATE academic_years 
                    SET " . implode(', ', $updateFields) . ", updated_at = NOW(), updated_by = ?
                    WHERE academic_year_id = ?
                ", array_merge($updateValues, [$_SESSION['user_id'] ?? null, $academicYearId]));
            }
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Supprimer une année académique
     */
    public function delete($academicYearId) {
        try {
            // Vérifier si l'année est active
            $year = $this->getById($academicYearId);
            if ($year['is_current']) {
                throw new Exception('Impossible de supprimer l\'année académique active.');
            }
            
            // Vérifier s'il y a des données liées
            $students = $this->db->fetchOne("
                SELECT COUNT(*) as count FROM students WHERE academic_year_id = ?
            ", [$academicYearId]);
            
            if ($students['count'] > 0) {
                throw new Exception('Impossible de supprimer une année académique avec des données liées.');
            }
            
            // Supprimer les périodes
            $this->db->query("
                DELETE FROM academic_periods WHERE academic_year_id = ?
            ", [$academicYearId]);
            
            // Supprimer l'année
            $this->db->query("
                DELETE FROM academic_years WHERE academic_year_id = ?
            ", [$academicYearId]);
            
            return true;
            
        } catch (Exception $e) {
            throw $e;
        }
    }
    
    /**
     * Récupérer une année académique par ID
     */
    public function getById($academicYearId) {
        return $this->db->fetchOne("
            SELECT * FROM academic_years WHERE academic_year_id = ?
        ", [$academicYearId]);
    }
    
    /**
     * Récupérer toutes les années académiques
     */
    public function getAll() {
        return $this->db->fetchAll("
            SELECT ay.*, 
                   COUNT(ap.period_id) as periods_count
            FROM academic_years ay
            LEFT JOIN academic_periods ap ON ay.academic_year_id = ap.academic_year_id
            GROUP BY ay.academic_year_id
            ORDER BY ay.start_date DESC
        ");
    }
    
    /**
     * Récupérer l'année académique active
     */
    public function getCurrent() {
        return $this->db->fetchOne("
            SELECT * FROM academic_years WHERE is_current = TRUE
        ");
    }
    
    /**
     * Définir une année comme active
     */
    public function setCurrent($academicYearId) {
        try {
            $this->db->beginTransaction();
            
            // Désactiver toutes les années
            $this->db->query("
                UPDATE academic_years SET is_current = FALSE
            ");
            
            // Activer l'année sélectionnée
            $this->db->query("
                UPDATE academic_years 
                SET is_current = TRUE, status = 'active', updated_at = NOW(), updated_by = ?
                WHERE academic_year_id = ?
            ", [$_SESSION['user_id'] ?? null, $academicYearId]);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Créer une période académique
     */
    public function createPeriod($academicYearId, $data) {
        $periodId = generateUID();
        
        $this->db->query("
            INSERT INTO academic_periods (
                period_id, academic_year_id, period_name, period_type, 
                start_date, end_date, order_index, is_evaluation_period,
                evaluation_start, evaluation_end, weight, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $periodId,
            $academicYearId,
            $data['period_name'],
            $data['period_type'],
            $data['start_date'],
            $data['end_date'],
            $data['order_index'] ?? 1,
            $data['is_evaluation_period'] ?? false,
            $data['evaluation_start'] ?? null,
            $data['evaluation_end'] ?? null,
            $data['weight'] ?? 1.00,
            $data['status'] ?? 'planned'
        ]);
        
        return $periodId;
    }
    
    /**
     * Récupérer les périodes d'une année académique
     */
    public function getPeriods($academicYearId) {
        return $this->db->fetchAll("
            SELECT * FROM academic_periods 
            WHERE academic_year_id = ? 
            ORDER BY order_index, start_date
        ", [$academicYearId]);
    }
    
    /**
     * Mettre à jour une période
     */
    public function updatePeriod($periodId, $data) {
        $updateFields = [];
        $updateValues = [];
        
        $allowedFields = [
            'period_name', 'period_type', 'start_date', 'end_date', 
            'order_index', 'is_evaluation_period', 'evaluation_start', 
            'evaluation_end', 'weight', 'status'
        ];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateFields[] = "$field = ?";
                $updateValues[] = $data[$field];
            }
        }
        
        if (!empty($updateFields)) {
            $updateValues[] = $periodId;
            
            $this->db->query("
                UPDATE academic_periods 
                SET " . implode(', ', $updateFields) . ", updated_at = NOW()
                WHERE period_id = ?
            ", $updateValues);
        }
        
        return true;
    }
    
    /**
     * Supprimer une période
     */
    public function deletePeriod($periodId) {
        $this->db->query("
            DELETE FROM academic_periods WHERE period_id = ?
        ", [$periodId]);
        
        return true;
    }
    
    /**
     * Clôturer une année académique
     */
    public function close($academicYearId) {
        try {
            $this->db->beginTransaction();
            
            // Mettre à jour le statut
            $this->db->query("
                UPDATE academic_years 
                SET status = 'completed', is_current = FALSE, updated_at = NOW(), updated_by = ?
                WHERE academic_year_id = ?
            ", [$_SESSION['user_id'] ?? null, $academicYearId]);
            
            // Clôturer toutes les périodes
            $this->db->query("
                UPDATE academic_periods 
                SET status = 'completed' 
                WHERE academic_year_id = ?
            ", [$academicYearId]);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Archiver une année académique
     */
    public function archive($academicYearId) {
        $this->db->query("
            UPDATE academic_years 
            SET status = 'archived', updated_at = NOW(), updated_by = ?
            WHERE academic_year_id = ?
        ", [$_SESSION['user_id'] ?? null, $academicYearId]);
        
        return true;
    }
    
    /**
     * Récupérer les statistiques d'une année académique
     */
    public function getStatistics($academicYearId) {
        $stats = [];
        
        try {
            // Nombre d'élèves
            $result = $this->db->fetchOne("
                SELECT COUNT(*) as count FROM students WHERE academic_year_id = ?
            ", [$academicYearId]);
            $stats['students'] = $result['count'];
            
            // Nombre de classes
            $result = $this->db->fetchOne("
                SELECT COUNT(*) as count FROM classes WHERE academic_year_id = ?
            ", [$academicYearId]);
            $stats['classes'] = $result['count'];
            
            // Nombre de périodes
            $result = $this->db->fetchOne("
                SELECT COUNT(*) as count FROM academic_periods WHERE academic_year_id = ?
            ", [$academicYearId]);
            $stats['periods'] = $result['count'];
            
            // Paiements totaux
            $result = $this->db->fetchOne("
                SELECT COALESCE(SUM(amount_paid), 0) as total 
                FROM payments p
                JOIN invoices i ON p.invoice_id = i.invoice_id
                WHERE i.academic_year_id = ?
            ", [$academicYearId]);
            $stats['payments'] = $result['total'];
            
        } catch (Exception $e) {
            logMessage('error', 'Erreur statistiques année académique: ' . $e->getMessage());
        }
        
        return $stats;
    }
    
    /**
     * Générer les périodes par défaut pour une année
     */
    public function generateDefaultPeriods($academicYearId, $yearName) {
        $periods = [
            [
                'period_name' => 'Premier Trimestre',
                'period_type' => 'trimester',
                'order_index' => 1,
                'is_evaluation_period' => true,
                'weight' => 1.00
            ],
            [
                'period_name' => 'Deuxième Trimestre',
                'period_type' => 'trimester',
                'order_index' => 2,
                'is_evaluation_period' => true,
                'weight' => 1.00
            ],
            [
                'period_name' => 'Troisième Trimestre',
                'period_type' => 'trimester',
                'order_index' => 3,
                'is_evaluation_period' => true,
                'weight' => 1.00
            ]
        ];
        
        // Calculer les dates approximatives
        $year = explode('-', $yearName)[0];
        $startDate = "$year-09-01";
        $endDate = ($year + 1) . "-06-30";
        
        $periodStart = $startDate;
        $periodDuration = 90; // 3 mois par trimestre
        
        foreach ($periods as $index => $period) {
            $period['start_date'] = $periodStart;
            $period['end_date'] = date('Y-m-d', strtotime($periodStart . " +$periodDuration days"));
            $period['evaluation_start'] = date('Y-m-d', strtotime($period['end_date'] . " -15 days"));
            $period['evaluation_end'] = $period['end_date'];
            $period['status'] = 'planned';
            
            $this->createPeriod($academicYearId, $period);
            
            $periodStart = date('Y-m-d', strtotime($period['end_date'] . " +1 day"));
        }
    }
}
