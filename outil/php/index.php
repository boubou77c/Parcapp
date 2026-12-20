<?php

// Vérifier la connexion avant tout affichage.
require_once __DIR__ . '/inc/auth.php';
exiger_connexion();

// Préparer la page.
$titre = 'Accueil';

require_once __DIR__ . '/inc/entete.php';
require_once __DIR__ . '/inc/db.php';

// Récupérer le nombre d'équipements.
$nbEquipements = db()->query(
    'SELECT COUNT(*) FROM equipements'
)->fetchColumn();
// Nombre d'équipements ayant au moins une vulnérabilité critique
$nbCritiques = db()->query("
    SELECT COUNT(DISTINCT l.equipement_id)
    FROM logiciels l
    JOIN vulnerabilites v ON v.editeur = l.editeur AND v.produit = l.produit
    WHERE v.gravite = 'critique'
")->fetchColumn();
?>

<h1>Inventaire et veille de vulnérabilités</h1>

<p>
    Équipements dans le parc :
    <?= e((string) $nbEquipements) ?>
</p>


<?php require __DIR__ . '/inc/pied.php'; ?>
