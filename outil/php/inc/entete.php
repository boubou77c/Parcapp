<?php

require_once __DIR__ . '/fonctions.php';
require_once __DIR__ . '/auth.php';

$titre = $titre ?? 'Accueil';

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title><?= e($titre) ?></title>
</head>
<body>

<nav>
    <a href="index.php">Accueil</a>
    <a href="equipements.php">Équipements</a>
    <a href="veille.php">Vulnérabilités</a>
    <a href="risques.php">Risques</a>
    <a href="import.php">Import</a>
    
    <?php if (utilisateur_connecte()): ?>


        <?php if (($_SESSION['utilisateur']['role'] ?? '') === 'admin'): ?>
            <a href="comptes.php">Gestion des comptes</a>
        <?php endif; ?>

        <span>
            Connecté : <?= e($_SESSION['utilisateur']['identifiant']) ?>
        </span>

        <a href="deconnexion.php">Déconnexion</a>

    <?php else: ?>

        <a href="connexion.php">Connexion</a>

    <?php endif; ?>
</nav>

<main>
