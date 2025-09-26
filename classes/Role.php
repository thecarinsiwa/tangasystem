<?php
/**
 * Classe de gestion des rôles et permissions
 * Système de Gestion Scolaire - Tanga
 */

class Role {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Créer un nouveau rôle
     */
    public function create($data) {
        try {
            $this->db->beginTransaction();
            
            $roleId = generateUID();
            
            $this->db->query("
                INSERT INTO roles (role_id, role_name, role_description, role_level, is_system_role, created_by) 
                VALUES (?, ?, ?, ?, ?, ?)
            ", [
                $roleId,
                $data['role_name'],
                $data['role_description'] ?? null,
                $data['role_level'] ?? 1,
                $data['is_system_role'] ?? false,
                $_SESSION['user_id'] ?? null
            ]);
            
            // Assigner les permissions si fournies
            if (!empty($data['permissions'])) {
                foreach ($data['permissions'] as $permissionId) {
                    $this->assignPermission($roleId, $permissionId);
                }
            }
            
            $this->db->commit();
            return $roleId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Mettre à jour un rôle
     */
    public function update($roleId, $data) {
        try {
            $this->db->beginTransaction();
            
            // Récupérer les anciennes valeurs
            $oldValues = $this->db->fetchOne("
                SELECT * FROM roles WHERE role_id = ?
            ", [$roleId]);
            
            $updateFields = [];
            $updateValues = [];
            
            $allowedFields = ['role_name', 'role_description', 'role_level'];
            
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updateFields[] = "$field = ?";
                    $updateValues[] = $data[$field];
                }
            }
            
            if (!empty($updateFields)) {
                $updateValues[] = $roleId;
                
                $this->db->query("
                    UPDATE roles 
                    SET " . implode(', ', $updateFields) . ", updated_at = NOW(), updated_by = ?
                    WHERE role_id = ?
                ", array_merge($updateValues, [$_SESSION['user_id'] ?? null, $roleId]));
            }
            
            // Mettre à jour les permissions si fournies
            if (isset($data['permissions'])) {
                $this->updatePermissions($roleId, $data['permissions']);
            }
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Supprimer un rôle
     */
    public function delete($roleId) {
        try {
            // Vérifier si c'est un rôle système
            $role = $this->getById($roleId);
            if ($role['is_system_role']) {
                throw new Exception('Impossible de supprimer un rôle système.');
            }
            
            // Vérifier si le rôle est utilisé
            $users = $this->db->fetchAll("
                SELECT COUNT(*) as count FROM user_roles WHERE role_id = ?
            ", [$roleId]);
            
            if ($users[0]['count'] > 0) {
                throw new Exception('Impossible de supprimer un rôle assigné à des utilisateurs.');
            }
            
            $this->db->query("
                DELETE FROM role_permissions WHERE role_id = ?
            ", [$roleId]);
            
            $this->db->query("
                DELETE FROM roles WHERE role_id = ?
            ", [$roleId]);
            
            return true;
            
        } catch (Exception $e) {
            throw $e;
        }
    }
    
    /**
     * Récupérer un rôle par ID
     */
    public function getById($roleId) {
        return $this->db->fetchOne("
            SELECT r.*, 
                   GROUP_CONCAT(p.permission_name) as permissions,
                   GROUP_CONCAT(p.permission_id) as permission_ids
            FROM roles r
            LEFT JOIN role_permissions rp ON r.role_id = rp.role_id
            LEFT JOIN permissions p ON rp.permission_id = p.permission_id
            WHERE r.role_id = ?
            GROUP BY r.role_id
        ", [$roleId]);
    }
    
    /**
     * Récupérer tous les rôles
     */
    public function getAll() {
        return $this->db->fetchAll("
            SELECT r.*, 
                   COUNT(ur.user_id) as user_count
            FROM roles r
            LEFT JOIN user_roles ur ON r.role_id = ur.role_id
            GROUP BY r.role_id
            ORDER BY r.role_level, r.role_name
        ");
    }
    
    /**
     * Assigner une permission à un rôle
     */
    public function assignPermission($roleId, $permissionId) {
        $this->db->query("
            INSERT INTO role_permissions (role_permission_id, role_id, permission_id, granted_by) 
            VALUES (?, ?, ?, ?)
        ", [generateUID(), $roleId, $permissionId, $_SESSION['user_id'] ?? null]);
    }
    
    /**
     * Retirer une permission d'un rôle
     */
    public function removePermission($roleId, $permissionId) {
        $this->db->query("
            DELETE FROM role_permissions 
            WHERE role_id = ? AND permission_id = ?
        ", [$roleId, $permissionId]);
    }
    
    /**
     * Mettre à jour les permissions d'un rôle
     */
    public function updatePermissions($roleId, $permissionIds) {
        // Supprimer les permissions existantes
        $this->db->query("
            DELETE FROM role_permissions WHERE role_id = ?
        ", [$roleId]);
        
        // Assigner les nouvelles permissions
        foreach ($permissionIds as $permissionId) {
            $this->assignPermission($roleId, $permissionId);
        }
    }
    
    /**
     * Récupérer les permissions d'un rôle
     */
    public function getPermissions($roleId) {
        return $this->db->fetchAll("
            SELECT p.*
            FROM permissions p
            JOIN role_permissions rp ON p.permission_id = rp.permission_id
            WHERE rp.role_id = ?
            ORDER BY p.permission_module, p.permission_category, p.permission_name
        ", [$roleId]);
    }
    
    /**
     * Récupérer les utilisateurs ayant un rôle
     */
    public function getUsers($roleId) {
        return $this->db->fetchAll("
            SELECT u.*, ur.is_primary, ur.assigned_at
            FROM users u
            JOIN user_roles ur ON u.user_id = ur.user_id
            WHERE ur.role_id = ?
            ORDER BY u.first_name, u.last_name
        ", [$roleId]);
    }
}

/**
 * Classe de gestion des permissions
 */
class Permission {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Créer une nouvelle permission
     */
    public function create($data) {
        $permissionId = generateUID();
        
        $this->db->query("
            INSERT INTO permissions (permission_id, permission_name, permission_description, permission_category, permission_module) 
            VALUES (?, ?, ?, ?, ?)
        ", [
            $permissionId,
            $data['permission_name'],
            $data['permission_description'] ?? null,
            $data['permission_category'],
            $data['permission_module']
        ]);
        
        return $permissionId;
    }
    
    /**
     * Récupérer toutes les permissions
     */
    public function getAll() {
        return $this->db->fetchAll("
            SELECT * FROM permissions 
            ORDER BY permission_module, permission_category, permission_name
        ");
    }
    
    /**
     * Récupérer les permissions par module
     */
    public function getByModule($module) {
        return $this->db->fetchAll("
            SELECT * FROM permissions 
            WHERE permission_module = ?
            ORDER BY permission_category, permission_name
        ", [$module]);
    }
    
    /**
     * Récupérer les permissions par catégorie
     */
    public function getByCategory($category) {
        return $this->db->fetchAll("
            SELECT * FROM permissions 
            WHERE permission_category = ?
            ORDER BY permission_module, permission_name
        ", [$category]);
    }
    
    /**
     * Initialiser les permissions par défaut
     */
    public function initializeDefaultPermissions() {
        $defaultPermissions = [
            // Module Utilisateurs
            ['users.view', 'Voir les utilisateurs', 'users', 'users'],
            ['users.create', 'Créer des utilisateurs', 'users', 'users'],
            ['users.edit', 'Modifier les utilisateurs', 'users', 'users'],
            ['users.delete', 'Supprimer les utilisateurs', 'users', 'users'],
            ['users.suspend', 'Suspendre les utilisateurs', 'users', 'users'],
            
            // Module Rôles
            ['roles.view', 'Voir les rôles', 'roles', 'users'],
            ['roles.create', 'Créer des rôles', 'roles', 'users'],
            ['roles.edit', 'Modifier les rôles', 'roles', 'users'],
            ['roles.delete', 'Supprimer les rôles', 'roles', 'users'],
            
            // Module Année Académique
            ['academic.view', 'Voir les années académiques', 'academic', 'academic'],
            ['academic.create', 'Créer des années académiques', 'academic', 'academic'],
            ['academic.edit', 'Modifier les années académiques', 'academic', 'academic'],
            ['academic.delete', 'Supprimer les années académiques', 'academic', 'academic'],
            
            // Module Élèves
            ['students.view', 'Voir les élèves', 'students', 'students'],
            ['students.create', 'Créer des élèves', 'students', 'students'],
            ['students.edit', 'Modifier les élèves', 'students', 'students'],
            ['students.delete', 'Supprimer les élèves', 'students', 'students'],
            ['students.applications', 'Gérer les candidatures', 'students', 'students'],
            ['students.enrollments', 'Gérer les inscriptions', 'students', 'students'],
            
            // Module Enseignants
            ['teachers.view', 'Voir les enseignants', 'teachers', 'teachers'],
            ['teachers.create', 'Créer des enseignants', 'teachers', 'teachers'],
            ['teachers.edit', 'Modifier les enseignants', 'teachers', 'teachers'],
            ['teachers.delete', 'Supprimer les enseignants', 'teachers', 'teachers'],
            ['teachers.schedules', 'Gérer les emplois du temps', 'teachers', 'teachers'],
            
            // Module Classes et Matières
            ['classes.view', 'Voir les classes', 'classes', 'classes'],
            ['classes.create', 'Créer des classes', 'classes', 'classes'],
            ['classes.edit', 'Modifier les classes', 'classes', 'classes'],
            ['classes.delete', 'Supprimer les classes', 'classes', 'classes'],
            ['subjects.view', 'Voir les matières', 'subjects', 'classes'],
            ['subjects.create', 'Créer des matières', 'subjects', 'classes'],
            ['subjects.edit', 'Modifier les matières', 'subjects', 'classes'],
            ['subjects.delete', 'Supprimer les matières', 'subjects', 'classes'],
            
            // Module Notes et Bulletins
            ['grades.view', 'Voir les notes', 'grades', 'grades'],
            ['grades.create', 'Saisir les notes', 'grades', 'grades'],
            ['grades.edit', 'Modifier les notes', 'grades', 'grades'],
            ['grades.delete', 'Supprimer les notes', 'grades', 'grades'],
            ['grades.reports', 'Générer les bulletins', 'grades', 'grades'],
            
            // Module Paiements
            ['payments.view', 'Voir les paiements', 'payments', 'payments'],
            ['payments.create', 'Enregistrer les paiements', 'payments', 'payments'],
            ['payments.edit', 'Modifier les paiements', 'payments', 'payments'],
            ['payments.delete', 'Supprimer les paiements', 'payments', 'payments'],
            ['payments.receipts', 'Générer les reçus', 'payments', 'payments'],
            
            // Module Parents
            ['parents.view', 'Voir les parents', 'parents', 'parents'],
            ['parents.create', 'Créer des parents', 'parents', 'parents'],
            ['parents.edit', 'Modifier les parents', 'parents', 'parents'],
            ['parents.delete', 'Supprimer les parents', 'parents', 'parents'],
            
            // Module Gestion Financière
            ['finance.view', 'Voir la gestion financière', 'finance', 'finance'],
            ['finance.accounts', 'Gérer les comptes', 'finance', 'finance'],
            ['finance.transactions', 'Gérer les transactions', 'finance', 'finance'],
            ['finance.budgets', 'Gérer les budgets', 'finance', 'finance'],
            
            // Module Bibliothèque
            ['library.view', 'Voir la bibliothèque', 'library', 'library'],
            ['library.resources', 'Gérer les ressources', 'library', 'library'],
            ['library.loans', 'Gérer les prêts', 'library', 'library'],
            ['library.members', 'Gérer les abonnés', 'library', 'library'],
            
            // Module Paramètres
            ['settings.view', 'Voir les paramètres', 'settings', 'settings'],
            ['settings.edit', 'Modifier les paramètres', 'settings', 'settings'],
            
            // Permissions système
            ['system.admin', 'Accès administrateur', 'system', 'system'],
            ['system.audit', 'Voir les logs d\'audit', 'system', 'system'],
            ['system.backup', 'Sauvegarder le système', 'system', 'system']
        ];
        
        foreach ($defaultPermissions as $permission) {
            // Vérifier si la permission existe déjà
            $existing = $this->db->fetchOne("
                SELECT permission_id FROM permissions WHERE permission_name = ?
            ", [$permission[0]]);
            
            if (!$existing) {
                $this->create([
                    'permission_name' => $permission[0],
                    'permission_description' => $permission[1],
                    'permission_category' => $permission[2],
                    'permission_module' => $permission[3]
                ]);
            }
        }
    }
}
