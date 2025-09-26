<?php
/**
 * Liste des parents
 * Système de Gestion Scolaire - Tanga
 */

require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/Parent.php';
require_once '../classes/Student.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Vérifier les permissions
if (!hasPermission('parents_view')) {
    header('Location: ../dashboard.php?error=permission_denied');
    exit;
}

$parent = new Parent();
$student = new Student();

// Récupérer les paramètres
$search = $_GET['search'] ?? '';
$relationship = $_GET['relationship'] ?? '';

// Récupérer les données
$parents = [];
$students = [];
$statistics = [];

try {
    $parents = $parent->getParents();
    $students = $student->getStudents();
    $statistics = $parent->getParentStatistics();
    
    // Filtrer les parents
    if ($search || $relationship) {
        $parents = array_filter($parents, function($p) use ($search, $relationship) {
            $matchesSearch = !$search || 
                stripos($p['first_name'], $search) !== false || 
                stripos($p['last_name'], $search) !== false ||
                stripos($p['email'], $search) !== false ||
                stripos($p['parent_number'], $search) !== false;
            
            $matchesRelationship = !$relationship || $p['relationship'] == $relationship;
            
            return $matchesSearch && $matchesRelationship;
        });
    }
    
} catch (Exception $e) {
    $error = 'Erreur lors du chargement des données: ' . $e->getMessage();
    logMessage('error', $error);
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="../dashboard.php">Tableau de bord</a></li>
                        <li class="breadcrumb-item active">Gestion des parents</li>
                    </ol>
                </div>
                <h4 class="page-title">Gestion des parents</h4>
            </div>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="mdi mdi-alert-circle"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <i class="mdi mdi-check-circle"></i> 
            <?php
            switch ($_GET['success']) {
                case 'parent_created':
                    echo 'Parent créé avec succès.';
                    break;
                case 'parent_updated':
                    echo 'Parent mis à jour avec succès.';
                    break;
                case 'parent_deleted':
                    echo 'Parent supprimé avec succès.';
                    break;
                case 'association_created':
                    echo 'Association parent-élève créée avec succès.';
                    break;
                case 'association_removed':
                    echo 'Association parent-élève supprimée avec succès.';
                    break;
                default:
                    echo 'Opération effectuée avec succès.';
            }
            ?>
        </div>
    <?php endif; ?>

    <!-- Statistiques -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Statistiques des parents</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center">
                                <h3 class="text-primary"><?= $statistics['total_parents'] ?? 0 ?></h3>
                                <p class="text-muted">Total des parents</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h3 class="text-success"><?= $statistics['active_parents'] ?? 0 ?></h3>
                                <p class="text-muted">Parents actifs</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h3 class="text-info"><?= $statistics['parents_with_children'] ?? 0 ?></h3>
                                <p class="text-muted">Avec enfants</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h3 class="text-warning"><?= count($parents) ?></h3>
                                <p class="text-muted">Résultats affichés</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtres -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Filtres</h5>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="search" class="form-label">Recherche</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   placeholder="Nom, email, numéro..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                        
                        <div class="col-md-3">
                            <label for="relationship" class="form-label">Relation</label>
                            <select class="form-select" id="relationship" name="relationship">
                                <option value="">Toutes les relations</option>
                                <option value="parent" <?= $relationship == 'parent' ? 'selected' : '' ?>>Parent</option>
                                <option value="guardian" <?= $relationship == 'guardian' ? 'selected' : '' ?>>Tuteur</option>
                                <option value="grandparent" <?= $relationship == 'grandparent' ? 'selected' : '' ?>>Grand-parent</option>
                                <option value="other" <?= $relationship == 'other' ? 'selected' : '' ?>>Autre</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="mdi mdi-filter"></i> Filtrer
                                </button>
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <a href="list.php" class="btn btn-outline-secondary">
                                    <i class="mdi mdi-refresh"></i> Réinitialiser
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Liste des parents -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Parents</h5>
                    <?php if (hasPermission('parents_create')): ?>
                        <a href="create.php" class="btn btn-primary btn-sm">
                            <i class="mdi mdi-plus"></i> Nouveau parent
                        </a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if (!empty($parents)): ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Numéro</th>
                                        <th>Nom</th>
                                        <th>Email</th>
                                        <th>Téléphone</th>
                                        <th>Relation</th>
                                        <th>Profession</th>
                                        <th>Enfants</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($parents as $p): ?>
                                        <?php
                                        $children = $parent->getParentChildren($p['parent_id']);
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($p['parent_number']) ?></strong>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($p['first_name']) ?> <?= htmlspecialchars($p['last_name']) ?></strong>
                                            </td>
                                            <td><?= htmlspecialchars($p['email']) ?></td>
                                            <td><?= htmlspecialchars($p['phone'] ?? '-') ?></td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?= ucfirst($p['relationship']) ?>
                                                </span>
                                            </td>
                                            <td><?= htmlspecialchars($p['occupation'] ?? '-') ?></td>
                                            <td>
                                                <span class="badge bg-primary"><?= count($children) ?></span>
                                                <?php if (!empty($children)): ?>
                                                    <br><small class="text-muted">
                                                        <?php foreach ($children as $child): ?>
                                                            <?= htmlspecialchars($child['first_name']) ?> <?= htmlspecialchars($child['last_name']) ?><br>
                                                        <?php endforeach; ?>
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $p['is_active'] ? 'success' : 'danger' ?>">
                                                    <?= $p['is_active'] ? 'Actif' : 'Inactif' ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="view.php?parent_id=<?= $p['parent_id'] ?>" 
                                                       class="btn btn-outline-primary">
                                                        <i class="mdi mdi-eye"></i>
                                                    </a>
                                                    <?php if (hasPermission('parents_edit')): ?>
                                                        <a href="edit.php?parent_id=<?= $p['parent_id'] ?>" 
                                                           class="btn btn-outline-secondary">
                                                            <i class="mdi mdi-pencil"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <a href="children.php?parent_id=<?= $p['parent_id'] ?>" 
                                                       class="btn btn-outline-info">
                                                        <i class="mdi mdi-account-group"></i>
                                                    </a>
                                                    <?php if (hasPermission('parents_delete')): ?>
                                                        <a href="delete.php?parent_id=<?= $p['parent_id'] ?>" 
                                                           class="btn btn-outline-danger"
                                                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce parent ?')">
                                                            <i class="mdi mdi-delete"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="mdi mdi-account-group-outline text-muted" style="font-size: 4rem;"></i>
                            <h5 class="mt-3">Aucun parent trouvé</h5>
                            <p class="text-muted">
                                <?php if ($search || $relationship): ?>
                                    Aucun parent ne correspond aux critères de recherche.
                                <?php else: ?>
                                    Aucun parent n'est encore enregistré dans le système.
                                <?php endif; ?>
                            </p>
                            <?php if (hasPermission('parents_create')): ?>
                                <a href="create.php" class="btn btn-primary">
                                    <i class="mdi mdi-plus"></i> Créer le premier parent
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
