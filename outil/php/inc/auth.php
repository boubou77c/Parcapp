<?php

// Démarrer de la session si elle n'existe pas.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si un utilisateur est connecté.
function utilisateur_connecte(): bool
{
    return isset($_SESSION['utilisateur']);
}

// Empêcher l'accès aux personnes non connectées.
function exiger_connexion(): void
{
    if (!utilisateur_connecte()) {
        header('Location: connexion.php');
        exit;
    }
}

// Vérifier que l'utilisateur est administrateur.
function exiger_admin(): void
{
    exiger_connexion();

    if (($_SESSION['utilisateur']['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Accès interdit : droits administrateur nécessaires.');
    }
}
