<?php
/**
 * Gestion des ressources de la bibliothèque
 * Système de Gestion Scolaire - Tanga
 */

require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/Library.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Vérifier les permissions
if (!hasPermission('library_view')) {
    header('Location: ../dashboard.php?error=permission_denied');
    exit;
}

$library = new Library();

// Récupérer les paramètres
$search = $_GET['search'] ?? '';
$resourceType = $_GET['resource_type'] ?? '';
$category = $_GET['category'] ?? '';
$availableOnly = isset($_GET['available_only']);

// Récupérer les données
$resources = [];
$statistics = [];

try {
    $filters = [];
    if ($search) $filters['search'] = $search;
    if ($resourceType) $filters['resource_type'] = $resourceType;
    if ($category) $filters['category'] = $category;
    if ($availableOnly) $filters['available_only'] = true;
    
    $resources = $library->getResources($filters);
    $statistics = $library->getLibraryStatistics();
    
} catch (Exception $e) {
    $error = 'Erreur lors du chargement des données: ' . $e->getMessage();
    logMessage('error', $error);
}

// Traitement du formulaire de création de ressource
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'create_resource') {
    try {
        $data = [
            'title' => $_POST['title'],
            'author' => $_POST['author'],
            'isbn' => $_POST['isbn'] ?: null,
            'resource_type' => $_POST['resource_type'],
            'category' => $_POST['category'] ?: null,
            'description' => $_POST['description'] ?: null,
            'total_copies' => $_POST['total_copies'],
            'location' => $_POST['location'] ?: null,
            'publication_year' => $_POST['publication_year'] ?: null,
            'publisher' => $_POST['publisher'] ?: null,
            'language' => $_POST['language'] ?: 'Français'
        ];
        
        $resourceId = $library->createResource($data);
        
        // Log de l'action
        logMessage('info', "Ressource créée: {$data['title']} par {$data['author']} (ID: $resourceId)");
        
        header('Location: resources.php?success=resource_created');
        exit;
        
    } catch (Exception $e) {
        $error = 'Erreur lors de la création de la ressource: ' . $e->getMessage();
        logMessage('error', $error);
    }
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
                        <li class="breadcrumb-item active">Bibliothèque</li>
                    </ol>
                </div>
                <h4 class="page-title">Gestion de la bibliothèque</h4>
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
                case 'resource_created':
                    echo 'Ressource créée avec succès.';
                    break;
                case 'resource_updated':
                    echo 'Ressource mise à jour avec succès.';
                    break;
                case 'resource_deleted':
                    echo 'Ressource supprimée avec succès.';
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
                    <h5 class="card-title">Statistiques de la bibliothèque</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center">
                                <h3 class="text-primary"><?= $statistics['total_resources'] ?? 0 ?></h3>
                                <p class="text-muted">Ressources</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h3 class="text-success"><?= $statistics['total_copies'] ?? 0 ?></h3>
                                <p class="text-muted">Exemplaires</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h3 class="text-info"><?= $statistics['active_loans'] ?? 0 ?></h3>
                                <p class="text-muted">Emprunts actifs</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h3 class="text-warning"><?= $statistics['overdue_loans'] ?? 0 ?></h3>
                                <p class="text-muted">En retard</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtres et recherche -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Recherche et filtres</h5>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="search" class="form-label">Recherche</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   placeholder="Titre, auteur, ISBN..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                        
                        <div class="col-md-2">
                            <label for="resource_type" class="form-label">Type</label>
                            <select class="form-select" id="resource_type" name="resource_type">
                                <option value="">Tous les types</option>
                                <option value="book" <?= $resourceType == 'book' ? 'selected' : '' ?>>Livre</option>
                                <option value="magazine" <?= $resourceType == 'magazine' ? 'selected' : '' ?>>Magazine</option>
                                <option value="journal" <?= $resourceType == 'journal' ? 'selected' : '' ?>>Journal</option>
                                <option value="document" <?= $resourceType == 'document' ? 'selected' : '' ?>>Document</option>
                                <option value="digital" <?= $resourceType == 'digital' ? 'selected' : '' ?>>Numérique</option>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label for="category" class="form-label">Catégorie</label>
                            <input type="text" class="form-control" id="category" name="category" 
                                   placeholder="Ex: Sciences, Littérature..." value="<?= htmlspecialchars($category) ?>">
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="available_only" name="available_only" 
                                       <?= $availableOnly ? 'checked' : '' ?>>
                                <label class="form-check-label" for="available_only">
                                    Disponibles seulement
                                </label>
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="mdi mdi-magnify"></i> Rechercher
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Nouvelle ressource -->
    <?php if (hasPermission('library_manage')): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Nouvelle ressource</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="needs-validation" novalidate>
                            <input type="hidden" name="action" value="create_resource">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="title" class="form-label">Titre <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="title" name="title" 
                                               value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>
                                        <div class="invalid-feedback">
                                            Veuillez saisir le titre.
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="author" class="form-label">Auteur <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="author" name="author" 
                                               value="<?= htmlspecialchars($_POST['author'] ?? '') ?>" required>
                                        <div class="invalid-feedback">
                                            Veuillez saisir l'auteur.
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label for="isbn" class="form-label">ISBN</label>
                                        <input type="text" class="form-control" id="isbn" name="isbn" 
                                               value="<?= htmlspecialchars($_POST['isbn'] ?? '') ?>" 
                                               placeholder="978-2-123456-78-9">
                                    </div>
                                </div>
                                
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label for="resource_type" class="form-label">Type <span class="text-danger">*</span></label>
                                        <select class="form-select" id="resource_type" name="resource_type" required>
                                            <option value="">Sélectionner un type</option>
                                            <option value="book" <?= ($_POST['resource_type'] ?? '') == 'book' ? 'selected' : '' ?>>Livre</option>
                                            <option value="magazine" <?= ($_POST['resource_type'] ?? '') == 'magazine' ? 'selected' : '' ?>>Magazine</option>
                                            <option value="journal" <?= ($_POST['resource_type'] ?? '') == 'journal' ? 'selected' : '' ?>>Journal</option>
                                            <option value="document" <?= ($_POST['resource_type'] ?? '') == 'document' ? 'selected' : '' ?>>Document</option>
                                            <option value="digital" <?= ($_POST['resource_type'] ?? '') == 'digital' ? 'selected' : '' ?>>Numérique</option>
                                        </select>
                                        <div class="invalid-feedback">
                                            Veuillez sélectionner un type.
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label for="total_copies" class="form-label">Nombre d'exemplaires <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" id="total_copies" name="total_copies" 
                                               value="<?= htmlspecialchars($_POST['total_copies'] ?? '1') ?>" 
                                               min="1" required>
                                        <div class="invalid-feedback">
                                            Veuillez saisir le nombre d'exemplaires.
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label for="language" class="form-label">Langue</label>
                                        <input type="text" class="form-control" id="language" name="language" 
                                               value="<?= htmlspecialchars($_POST['language'] ?? 'Français') ?>" 
                                               placeholder="Français">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="category" class="form-label">Catégorie</label>
                                        <input type="text" class="form-control" id="category" name="category" 
                                               value="<?= htmlspecialchars($_POST['category'] ?? '') ?>" 
                                               placeholder="Ex: Sciences, Littérature...">
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="publisher" class="form-label">Éditeur</label>
                                        <input type="text" class="form-control" id="publisher" name="publisher" 
                                               value="<?= htmlspecialchars($_POST['publisher'] ?? '') ?>">
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="publication_year" class="form-label">Année de publication</label>
                                        <input type="number" class="form-control" id="publication_year" name="publication_year" 
                                               value="<?= htmlspecialchars($_POST['publication_year'] ?? '') ?>" 
                                               min="1900" max="<?= date('Y') ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="location" class="form-label">Localisation</label>
                                        <input type="text" class="form-control" id="location" name="location" 
                                               value="<?= htmlspecialchars($_POST['location'] ?? '') ?>" 
                                               placeholder="Ex: Étagère A1, Section Sciences...">
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="description" class="form-label">Description</label>
                                        <textarea class="form-control" id="description" name="description" rows="2" 
                                                  placeholder="Description de la ressource..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="mdi mdi-plus"></i> Ajouter la ressource
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Liste des ressources -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Ressources (<?= count($resources) ?>)</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($resources)): ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Titre</th>
                                        <th>Auteur</th>
                                        <th>Type</th>
                                        <th>Catégorie</th>
                                        <th>Exemplaires</th>
                                        <th>Disponibles</th>
                                        <th>Emprunts</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($resources as $resource): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($resource['title']) ?></strong>
                                                <?php if ($resource['isbn']): ?>
                                                    <br><small class="text-muted">ISBN: <?= htmlspecialchars($resource['isbn']) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($resource['author']) ?></td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?= ucfirst($resource['resource_type']) ?>
                                                </span>
                                            </td>
                                            <td><?= htmlspecialchars($resource['category'] ?? '-') ?></td>
                                            <td>
                                                <span class="badge bg-primary"><?= $resource['total_copies'] ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $resource['available_copies'] > 0 ? 'success' : 'danger' ?>">
                                                    <?= $resource['available_copies'] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-warning"><?= $resource['active_loans'] ?></span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="view-resource.php?resource_id=<?= $resource['resource_id'] ?>" 
                                                       class="btn btn-outline-primary">
                                                        <i class="mdi mdi-eye"></i>
                                                    </a>
                                                    <?php if (hasPermission('library_manage')): ?>
                                                        <a href="edit-resource.php?resource_id=<?= $resource['resource_id'] ?>" 
                                                           class="btn btn-outline-secondary">
                                                            <i class="mdi mdi-pencil"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if (hasPermission('library_loan') && $resource['available_copies'] > 0): ?>
                                                        <a href="loan-resource.php?resource_id=<?= $resource['resource_id'] ?>" 
                                                           class="btn btn-outline-success">
                                                            <i class="mdi mdi-book-plus"></i>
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
                            <i class="mdi mdi-book-outline text-muted" style="font-size: 4rem;"></i>
                            <h5 class="mt-3">Aucune ressource trouvée</h5>
                            <p class="text-muted">
                                <?php if ($search || $resourceType || $category): ?>
                                    Aucune ressource ne correspond aux critères de recherche.
                                <?php else: ?>
                                    Aucune ressource n'est encore enregistrée dans la bibliothèque.
                                <?php endif; ?>
                            </p>
                            <?php if (hasPermission('library_manage')): ?>
                                <p class="text-muted">Utilisez le formulaire ci-dessus pour ajouter des ressources.</p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Validation du formulaire
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();
</script>

<?php include '../includes/footer.php'; ?>
