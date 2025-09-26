<?php
/**
 * En-tête commun de l'application
 * Système de Gestion Scolaire - Tanga
 */

require_once 'config/config.php';
require_once 'config/database.php';

// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté
$isLoggedIn = isset($_SESSION['user_id']);
$currentUser = $isLoggedIn ? $_SESSION : null;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' . APP_NAME : APP_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Material Design Icons -->
    <link href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css" rel="stylesheet">
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --info-color: #17a2b8;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --sidebar-width: 250px;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
        }
        
        .wrapper {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            transition: all 0.3s ease;
        }
        
        .sidebar.collapsed {
            width: 70px;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-brand {
            color: white;
            text-decoration: none;
            font-size: 1.2rem;
            font-weight: bold;
            display: flex;
            align-items: center;
        }
        
        .sidebar-brand i {
            margin-right: 10px;
            font-size: 1.5rem;
        }
        
        .sidebar-nav {
            padding: 20px 0;
        }
        
        .nav-item {
            margin-bottom: 5px;
        }
        
        .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            border-radius: 0;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            text-decoration: none;
        }
        
        .nav-link:hover,
        .nav-link.active {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
            border-left: 4px solid white;
        }
        
        .nav-link i {
            margin-right: 15px;
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
        }
        
        .nav-link .nav-text {
            transition: opacity 0.3s ease;
        }
        
        .sidebar.collapsed .nav-text {
            opacity: 0;
            width: 0;
            overflow: hidden;
        }
        
        .main-content {
            margin-left: var(--sidebar-width);
            flex: 1;
            transition: all 0.3s ease;
        }
        
        .sidebar.collapsed + .main-content {
            margin-left: 70px;
        }
        
        .topbar {
            background: white;
            padding: 15px 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: between;
            align-items: center;
        }
        
        .sidebar-toggle {
            background: none;
            border: none;
            font-size: 1.2rem;
            color: var(--primary-color);
            cursor: pointer;
            margin-right: 20px;
        }
        
        .page-title {
            margin: 0;
            color: var(--primary-color);
            font-size: 1.5rem;
        }
        
        .content {
            padding: 30px;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border: none;
            padding: 20px 25px;
        }
        
        .card-title {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 600;
        }
        
        .card-body {
            padding: 25px;
        }
        
        .btn {
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 0.875rem;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table th {
            background-color: #f8f9fa;
            border-top: none;
            font-weight: 600;
            color: var(--dark-color);
            padding: 15px;
        }
        
        .table td {
            padding: 15px;
            vertical-align: middle;
        }
        
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .alert {
            border: none;
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 20px;
        }
        
        .form-control, .form-select {
            border-radius: 8px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
        }
        
        .form-label {
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 8px;
        }
        
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
        }
        
        .stats-icon {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .stats-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stats-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .avatar-sm {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            font-weight: bold;
        }
        
        .avatar-lg {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: bold;
        }
        
        .page-title-box {
            margin-bottom: 30px;
        }
        
        .page-title {
            margin: 0;
            color: var(--primary-color);
            font-size: 1.8rem;
            font-weight: 600;
        }
        
        .breadcrumb {
            background: none;
            padding: 0;
            margin: 0;
        }
        
        .breadcrumb-item a {
            color: var(--secondary-color);
            text-decoration: none;
        }
        
        .breadcrumb-item.active {
            color: var(--dark-color);
        }
        
        .user-dropdown {
            position: relative;
        }
        
        .user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: var(--secondary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            cursor: pointer;
        }
        
        .dropdown-menu {
            border: none;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            border-radius: 10px;
            padding: 10px 0;
        }
        
        .dropdown-item {
            padding: 10px 20px;
            transition: all 0.3s ease;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: var(--primary-color);
        }
        
        .dropdown-item i {
            margin-right: 10px;
            width: 16px;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .content {
                padding: 15px;
            }
        }
        
        .text-danger {
            color: var(--danger-color) !important;
        }
        
        .text-success {
            color: var(--success-color) !important;
        }
        
        .text-warning {
            color: var(--warning-color) !important;
        }
        
        .text-info {
            color: var(--secondary-color) !important;
        }
        
        .bg-primary {
            background-color: var(--primary-color) !important;
        }
        
        .bg-success {
            background-color: var(--success-color) !important;
        }
        
        .bg-warning {
            background-color: var(--warning-color) !important;
        }
        
        .bg-danger {
            background-color: var(--danger-color) !important;
        }
        
        .bg-info {
            background-color: var(--secondary-color) !important;
        }
    </style>
</head>
<body>
    <?php if ($isLoggedIn): ?>
    <div class="wrapper">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="dashboard.php" class="sidebar-brand">
                    <i class="mdi mdi-school"></i>
                    <span class="nav-text">École Tanga</span>
                </a>
            </div>
            
            <nav class="sidebar-nav">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
                            <i class="mdi mdi-view-dashboard"></i>
                            <span class="nav-text">Tableau de bord</span>
                        </a>
                    </li>
                    
                    <?php if (hasPermission('users_view')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'users/') !== false ? 'active' : '' ?>" href="users/list.php">
                            <i class="mdi mdi-account-group"></i>
                            <span class="nav-text">Utilisateurs</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('students_view')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'students/') !== false ? 'active' : '' ?>" href="students/list.php">
                            <i class="mdi mdi-account-school"></i>
                            <span class="nav-text">Élèves</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('teachers_view')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'teachers/') !== false ? 'active' : '' ?>" href="teachers/list.php">
                            <i class="mdi mdi-account-tie"></i>
                            <span class="nav-text">Enseignants</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('classes_view')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'classes/') !== false ? 'active' : '' ?>" href="classes/list.php">
                            <i class="mdi mdi-google-classroom"></i>
                            <span class="nav-text">Classes</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('subjects_view')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'subjects/') !== false ? 'active' : '' ?>" href="subjects/list.php">
                            <i class="mdi mdi-book-open"></i>
                            <span class="nav-text">Matières</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('grades_view')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'grades/') !== false ? 'active' : '' ?>" href="grades/list.php">
                            <i class="mdi mdi-clipboard-text"></i>
                            <span class="nav-text">Notes & Bulletins</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('payments_view')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'payments/') !== false ? 'active' : '' ?>" href="payments/list.php">
                            <i class="mdi mdi-credit-card"></i>
                            <span class="nav-text">Paiements</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('parents_view')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'parents/') !== false ? 'active' : '' ?>" href="parents/list.php">
                            <i class="mdi mdi-account-heart"></i>
                            <span class="nav-text">Parents</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('financial_view')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'financial/') !== false ? 'active' : '' ?>" href="financial/dashboard.php">
                            <i class="mdi mdi-chart-line"></i>
                            <span class="nav-text">Finances</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('library_view')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'library/') !== false ? 'active' : '' ?>" href="library/resources.php">
                            <i class="mdi mdi-library"></i>
                            <span class="nav-text">Bibliothèque</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('academic_view')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'academic/') !== false ? 'active' : '' ?>" href="academic/years.php">
                            <i class="mdi mdi-calendar"></i>
                            <span class="nav-text">Années académiques</span>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <div class="topbar">
                <button class="sidebar-toggle" id="sidebarToggle">
                    <i class="mdi mdi-menu"></i>
                </button>
                
                <h1 class="page-title">
                    <?php echo isset($pageTitle) ? $pageTitle : 'Tableau de bord'; ?>
                </h1>
                
                <div class="ms-auto">
                    <div class="user-dropdown dropdown">
                        <div class="user-avatar dropdown-toggle" data-bs-toggle="dropdown">
                            <?php 
                            $firstLetter = strtoupper(substr($_SESSION['first_name'] ?? 'U', 0, 1));
                            echo $firstLetter;
                            ?>
                        </div>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item" href="users/view.php?id=<?php echo $_SESSION['user_id']; ?>">
                                    <i class="mdi mdi-account"></i> Mon profil
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="auth/change-password.php">
                                    <i class="mdi mdi-key"></i> Changer le mot de passe
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="auth/logout.php">
                                    <i class="mdi mdi-logout"></i> Déconnexion
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Content -->
            <div class="content">
    <?php endif; ?>
    
    <!-- Messages flash -->
    <?php
    $flashMessages = getFlashMessages();
    if (!empty($flashMessages)):
        foreach ($flashMessages as $message):
    ?>
        <div class="alert alert-<?php echo $message['type']; ?> alert-dismissible fade show" role="alert">
            <?php echo $message['message']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php
        endforeach;
    endif;
    ?>