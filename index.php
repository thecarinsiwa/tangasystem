<?php
/**
 * Page d'accueil de l'application
 * Système de Gestion Scolaire - Tanga
 */

require_once 'config/config.php';
require_once 'config/database.php';

// Démarrer la session
session_start();

// Rediriger vers le dashboard si l'utilisateur est connecté
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

// Rediriger vers la page de connexion
header('Location: auth/login.php');
exit;
