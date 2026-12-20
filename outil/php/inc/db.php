<?php
// inc/db.php : connexion PDO unique à la base.
// Les identifiants viennent de config.php (donc du .env) : aucun secret ici.

function db(): PDO
{
    static $pdo = null;   // garde la connexion entre deux appels

    if ($pdo === null) {
        $config = require __DIR__ . '/config.php';

        try {
            $pdo = new PDO(
                'mysql:host=' . $config['db_host'] . ';dbname=' . $config['db_name'] . ';charset=utf8mb4',
                $config['db_user'],
                $config['db_password'],
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            error_log('Connexion à la base impossible : ' . $e->getMessage());
            http_response_code(500);
            exit('Une erreur est survenue.');
        }
    }

    return $pdo;
}