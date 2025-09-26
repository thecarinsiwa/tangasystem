<?php
/**
 * Liste des utilisateurs
 * Système de Gestion Scolaire - Tanga
 */

require_once '../includes/header.php';
require_once '../classes/User.php';
require_once '../classes/Role.php';

// Vérifier les permissions
if (!hasPermission('users.view')) {
    setFlashMessage('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
    redirect('dashboard.php');
}

$userManager = new User();
$roleManager = new Role();

// Filtres
$filters = [
    'status' => $_GET['status'] ?? '',
    'role' => $_GET['role'] ?? '',
    'search' => $_GET['search'] ?? ''
];

// Récupérer les utilisateurs
$users = $userManager->getAll($filters);

// Récupérer les rôles pour les filtres
$roles = $roleManager->getAll();

$pageTitle = 'Gestion des Utilisateurs';
?>

<div class="page-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col">
                <h1><?php echo $pageTitle; ?></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Tableau de bord</a></li>
                        <li class="breadcrumb-item active">Utilisateurs</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <!-- Filtres et actions -->
    <div class="row mb-4">
        <div class="col-md-8">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">Tous les statuts</option>
                        <option value="active" <?php echo $filters['status'] === 'active' ? 'selected' : ''; ?>>Actif</option>
                        <option value="inactive" <?php echo $filters['status'] === 'inactive' ? 'selected' : ''; ?>>Inactif</option>
                        <option value="suspended" <?php echo $filters['status'] === 'suspended' ? 'selected' : ''; ?>>Suspendu</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="role" class="form-select">
                        <option value="">Tous les rôles</option>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?php echo $role['role_name']; ?>" 
                                    <?php echo $filters['role'] === $role['role_name'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($role['role_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" 
                           placeholder="Rechercher par nom, email..." 
                           value="<?php echo htmlspecialchars($filters['search']); ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-search"></i> Filtrer
                    </button>
                </div>
            </form>
        </div>
        <div class="col-md-4 text-end">
            <?php if (hasPermission('users.create')): ?>
                <a href="create.php" class="btn btn-primary">
                    <i class="bi bi-person-plus"></i> Nouvel utilisateur
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tableau des utilisateurs -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="bi bi-people"></i> Liste des utilisateurs
                <span class="badge bg-primary ms-2"><?php echo count($users); ?></span>
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover datatable">
                    <thead>
                        <tr>
                            <th>Nom complet</th>
                            <th>Email</th>
                            <th>Nom d'utilisateur</th>
                            <th>Rôles</th>
                            <th>Statut</th>
                            <th>Dernière connexion</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2">
                                            <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($user['middle_name'] ?? ''); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <a href="mailto:<?php echo htmlspecialchars($user['email']); ?>" class="text-decoration-none">
                                        <?php echo htmlspecialchars($user['email']); ?>
                                    </a>
                                </td>
                                <td>
                                    <code><?php echo htmlspecialchars($user['username']); ?></code>
                                </td>
                                <td>
                                    <?php if ($user['roles']): ?>
                                        <?php 
                                        $userRoles = explode(',', $user['roles']);
                                        foreach ($userRoles as $role): 
                                        ?>
                                            <span class="badge bg-secondary me-1"><?php echo htmlspecialchars($role); ?></span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="text-muted">Aucun rôle</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $statusClass = [
                                        'active' => 'success',
                                        'inactive' => 'secondary',
                                        'suspended' => 'danger',
                                        'pending' => 'warning'
                                    ];
                                    $statusText = [
                                        'active' => 'Actif',
                                        'inactive' => 'Inactif',
                                        'suspended' => 'Suspendu',
                                        'pending' => 'En attente'
                                    ];
                                    ?>
                                    <span class="badge bg-<?php echo $statusClass[$user['status']] ?? 'secondary'; ?>">
                                        <?php echo $statusText[$user['status']] ?? $user['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($user['last_login']): ?>
                                        <span class="text-muted">
                                            <?php echo formatDate($user['last_login'], 'd/m/Y H:i'); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">Jamais</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <?php if (hasPermission('users.view')): ?>
                                            <a href="view.php?id=<?php echo $user['user_id']; ?>" 
                                               class="btn btn-sm btn-outline-primary" 
                                               data-bs-toggle="tooltip" title="Voir">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if (hasPermission('users.edit')): ?>
                                            <a href="edit.php?id=<?php echo $user['user_id']; ?>" 
                                               class="btn btn-sm btn-outline-warning" 
                                               data-bs-toggle="tooltip" title="Modifier">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if (hasPermission('users.suspend') && $user['status'] === 'active'): ?>
                                            <a href="suspend.php?id=<?php echo $user['user_id']; ?>" 
                                               class="btn btn-sm btn-outline-warning btn-delete" 
                                               data-bs-toggle="tooltip" title="Suspendre">
                                                <i class="bi bi-pause-circle"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if (hasPermission('users.suspend') && $user['status'] === 'suspended'): ?>
                                            <a href="activate.php?id=<?php echo $user['user_id']; ?>" 
                                               class="btn btn-sm btn-outline-success" 
                                               data-bs-toggle="tooltip" title="Réactiver">
                                                <i class="bi bi-play-circle"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if (hasPermission('users.delete') && $user['user_id'] !== $_SESSION['user_id']): ?>
                                            <a href="delete.php?id=<?php echo $user['user_id']; ?>" 
                                               class="btn btn-sm btn-outline-danger btn-delete" 
                                               data-bs-toggle="tooltip" title="Supprimer">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
