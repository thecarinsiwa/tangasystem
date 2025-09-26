<?php
/**
 * Déconnexion utilisateur
 * Système de Gestion Scolaire - Tanga
 */

require_once '../config/config.php';
require_once '../config/database.php';

// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    try {
        $db = new Database();
        
        // Enregistrer l'audit de déconnexion
        $db->query("
            INSERT INTO user_audit_log (user_id, action, ip_address, user_agent, session_id) 
            VALUES (?, 'LOGOUT', ?, ?, ?)
        ", [
            $_SESSION['user_id'],
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            session_id()
        ]);
        
        // Supprimer la session de la base de données
        $db->query("
            DELETE FROM user_sessions 
            WHERE session_id = ? AND user_id = ?
        ", [session_id(), $_SESSION['user_id']]);
        
        // Supprimer le cookie de mémorisation
        if (isset($_COOKIE['remember_token'])) {
            $db->query("
                DELETE FROM user_sessions 
                WHERE session_id = ? AND user_id = ?
            ", [$_COOKIE['remember_token'], $_SESSION['user_id']]);
            
            setcookie('remember_token', '', time() - 3600, '/', '', false, true);
        }
        
    } catch (Exception $e) {
        logMessage('error', 'Erreur lors de la déconnexion: ' . $e->getMessage());
    }
}

// Détruire la session
session_destroy();

// Rediriger vers la page de connexion
redirect('login.php');
