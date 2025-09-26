<?php
/**
 * Classe de gestion des utilisateurs
 * Système de Gestion Scolaire - Tanga
 */

class User {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Créer un nouvel utilisateur
     */
    public function create($data) {
        try {
            $this->db->beginTransaction();
            
            // Générer un UID
            $userId = generateUID();
            
            // Hasher le mot de passe
            $passwordHash = hashPassword($data['password']);
            
            // Insérer l'utilisateur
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
                $passwordHash,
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
                $data['status'] ?? 'active',
                $_SESSION['user_id'] ?? null
            ]);
            
            // Assigner les rôles
            if (!empty($data['roles'])) {
                foreach ($data['roles'] as $roleId) {
                    $this->assignRole($userId, $roleId, $data['primary_role'] ?? null);
                }
            }
            
            // Enregistrer l'audit
            $this->db->query("
                INSERT INTO user_audit_log (user_id, action, new_values, performed_by) 
                VALUES (?, 'CREATE', ?, ?)
            ", [
                $userId,
                json_encode($data),
                $_SESSION['user_id'] ?? null
            ]);
            
            $this->db->commit();
            return $userId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Mettre à jour un utilisateur
     */
    public function update($userId, $data) {
        try {
            $this->db->beginTransaction();
            
            // Récupérer les anciennes valeurs
            $oldValues = $this->db->fetchOne("
                SELECT * FROM users WHERE user_id = ?
            ", [$userId]);
            
            // Construire la requête de mise à jour
            $updateFields = [];
            $updateValues = [];
            
            $allowedFields = [
                'first_name', 'last_name', 'middle_name', 'phone', 'date_of_birth', 
                'gender', 'address', 'city', 'country', 'postal_code', 'status'
            ];
            
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updateFields[] = "$field = ?";
                    $updateValues[] = $data[$field];
                }
            }
            
            if (!empty($updateFields)) {
                $updateValues[] = $userId;
                
                $this->db->query("
                    UPDATE users 
                    SET " . implode(', ', $updateFields) . ", updated_at = NOW(), updated_by = ?
                    WHERE user_id = ?
                ", array_merge($updateValues, [$_SESSION['user_id'] ?? null, $userId]));
            }
            
            // Mettre à jour le mot de passe si fourni
            if (!empty($data['password'])) {
                $passwordHash = hashPassword($data['password']);
                $this->db->query("
                    UPDATE users 
                    SET password_hash = ?, password_changed_at = NOW() 
                    WHERE user_id = ?
                ", [$passwordHash, $userId]);
            }
            
            // Mettre à jour les rôles si fournis
            if (isset($data['roles'])) {
                $this->updateRoles($userId, $data['roles'], $data['primary_role'] ?? null);
            }
            
            // Enregistrer l'audit
            $newValues = $this->db->fetchOne("
                SELECT * FROM users WHERE user_id = ?
            ", [$userId]);
            
            $this->db->query("
                INSERT INTO user_audit_log (user_id, action, old_values, new_values, performed_by) 
                VALUES (?, 'UPDATE', ?, ?, ?)
            ", [
                $userId,
                json_encode($oldValues),
                json_encode($newValues),
                $_SESSION['user_id'] ?? null
            ]);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Supprimer un utilisateur
     */
    public function delete($userId) {
        try {
            $this->db->beginTransaction();
            
            // Récupérer les valeurs avant suppression
            $oldValues = $this->db->fetchOne("
                SELECT * FROM users WHERE user_id = ?
            ", [$userId]);
            
            // Supprimer les sessions
            $this->db->query("
                DELETE FROM user_sessions WHERE user_id = ?
            ", [$userId]);
            
            // Supprimer les rôles
            $this->db->query("
                DELETE FROM user_roles WHERE user_id = ?
            ", [$userId]);
            
            // Supprimer l'utilisateur
            $this->db->query("
                DELETE FROM users WHERE user_id = ?
            ", [$userId]);
            
            // Enregistrer l'audit
            $this->db->query("
                INSERT INTO user_audit_log (user_id, action, old_values, performed_by) 
                VALUES (?, 'DELETE', ?, ?)
            ", [
                $userId,
                json_encode($oldValues),
                $_SESSION['user_id'] ?? null
            ]);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Récupérer un utilisateur par ID
     */
    public function getById($userId) {
        return $this->db->fetchOne("
            SELECT u.*, 
                   GROUP_CONCAT(r.role_name) as roles,
                   GROUP_CONCAT(r.role_id) as role_ids
            FROM users u
            LEFT JOIN user_roles ur ON u.user_id = ur.user_id
            LEFT JOIN roles r ON ur.role_id = r.role_id
            WHERE u.user_id = ?
            GROUP BY u.user_id
        ", [$userId]);
    }
    
    /**
     * Récupérer tous les utilisateurs
     */
    public function getAll($filters = []) {
        $where = ['1=1'];
        $params = [];
        
        if (!empty($filters['status'])) {
            $where[] = 'u.status = ?';
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['role'])) {
            $where[] = 'r.role_name = ?';
            $params[] = $filters['role'];
        }
        
        if (!empty($filters['search'])) {
            $where[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.username LIKE ?)';
            $searchTerm = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }
        
        $sql = "
            SELECT u.*, 
                   GROUP_CONCAT(r.role_name) as roles,
                   GROUP_CONCAT(r.role_id) as role_ids
            FROM users u
            LEFT JOIN user_roles ur ON u.user_id = ur.user_id
            LEFT JOIN roles r ON ur.role_id = r.role_id
            WHERE " . implode(' AND ', $where) . "
            GROUP BY u.user_id
            ORDER BY u.created_at DESC
        ";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Assigner un rôle à un utilisateur
     */
    public function assignRole($userId, $roleId, $isPrimary = false) {
        $this->db->query("
            INSERT INTO user_roles (user_role_id, user_id, role_id, is_primary, assigned_by) 
            VALUES (?, ?, ?, ?, ?)
        ", [generateUID(), $userId, $roleId, $isPrimary ? 1 : 0, $_SESSION['user_id'] ?? null]);
    }
    
    /**
     * Mettre à jour les rôles d'un utilisateur
     */
    public function updateRoles($userId, $roleIds, $primaryRoleId = null) {
        // Supprimer les rôles existants
        $this->db->query("
            DELETE FROM user_roles WHERE user_id = ?
        ", [$userId]);
        
        // Assigner les nouveaux rôles
        foreach ($roleIds as $roleId) {
            $isPrimary = ($roleId === $primaryRoleId);
            $this->assignRole($userId, $roleId, $isPrimary);
        }
    }
    
    /**
     * Vérifier les permissions d'un utilisateur
     */
    public function hasPermission($userId, $permission) {
        $result = $this->db->fetchOne("
            SELECT COUNT(*) as count
            FROM user_roles ur
            JOIN role_permissions rp ON ur.role_id = rp.role_id
            JOIN permissions p ON rp.permission_id = p.permission_id
            WHERE ur.user_id = ? AND p.permission_name = ?
        ", [$userId, $permission]);
        
        return $result['count'] > 0;
    }
    
    /**
     * Récupérer les permissions d'un utilisateur
     */
    public function getPermissions($userId) {
        return $this->db->fetchAll("
            SELECT DISTINCT p.permission_name, p.permission_category, p.permission_module
            FROM user_roles ur
            JOIN role_permissions rp ON ur.role_id = rp.role_id
            JOIN permissions p ON rp.permission_id = p.permission_id
            WHERE ur.user_id = ?
            ORDER BY p.permission_module, p.permission_category, p.permission_name
        ", [$userId]);
    }
    
    /**
     * Suspendre un utilisateur
     */
    public function suspend($userId, $reason = '') {
        $this->db->query("
            UPDATE users 
            SET status = 'suspended', updated_at = NOW(), updated_by = ?
            WHERE user_id = ?
        ", [$_SESSION['user_id'] ?? null, $userId]);
        
        // Supprimer les sessions actives
        $this->db->query("
            DELETE FROM user_sessions WHERE user_id = ?
        ", [$userId]);
        
        // Enregistrer l'audit
        $this->db->query("
            INSERT INTO user_audit_log (user_id, action, new_values, performed_by) 
            VALUES (?, 'SUSPEND', ?, ?)
        ", [
            $userId,
            json_encode(['reason' => $reason]),
            $_SESSION['user_id'] ?? null
        ]);
    }
    
    /**
     * Réactiver un utilisateur
     */
    public function activate($userId) {
        $this->db->query("
            UPDATE users 
            SET status = 'active', updated_at = NOW(), updated_by = ?
            WHERE user_id = ?
        ", [$_SESSION['user_id'] ?? null, $userId]);
        
        // Enregistrer l'audit
        $this->db->query("
            INSERT INTO user_audit_log (user_id, action, performed_by) 
            VALUES (?, 'ACTIVATE', ?)
        ", [$userId, $_SESSION['user_id'] ?? null]);
    }
    
    /**
     * Changer le mot de passe
     */
    public function changePassword($userId, $newPassword) {
        $passwordHash = hashPassword($newPassword);
        
        $this->db->query("
            UPDATE users 
            SET password_hash = ?, must_change_password = FALSE, password_changed_at = NOW() 
            WHERE user_id = ?
        ", [$passwordHash, $userId]);
        
        // Enregistrer l'audit
        $this->db->query("
            INSERT INTO user_audit_log (user_id, action, performed_by) 
            VALUES (?, 'PASSWORD_CHANGE', ?)
        ", [$userId, $_SESSION['user_id'] ?? null]);
    }
    
    /**
     * Récupérer l'historique d'audit d'un utilisateur
     */
    public function getAuditHistory($userId, $limit = 50) {
        return $this->db->fetchAll("
            SELECT ual.*, u.first_name, u.last_name
            FROM user_audit_log ual
            LEFT JOIN users u ON ual.performed_by = u.user_id
            WHERE ual.user_id = ?
            ORDER BY ual.created_at DESC
            LIMIT ?
        ", [$userId, $limit]);
    }
}
