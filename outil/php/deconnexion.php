<?php

require_once __DIR__ . '/inc/auth.php';

// Vérifier qu'une session est active.
if (session_status() === PHP_SESSION_ACTIVE) {

    // Effacer les données de session.
    $_SESSION = [];

    // Supprimer le cookie de session.
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    // Détruire la session.
    session_destroy();
}

// Retourner à la connexion.
header('Location: connexion.php');
exit;
