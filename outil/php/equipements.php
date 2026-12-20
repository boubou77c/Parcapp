<?php
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/auth.php';
exiger_connexion();

$pdo = db();
$stmt = $pdo->prepare('SELECT id, nom, type, utilisateur, emplacement, adresse_ip FROM equipements ORDER BY nom ASC');
$stmt->execute();
$equipements = $stmt->fetchAll();

$titre = 'Équipements';
require_once __DIR__ . '/inc/entete.php';
?>

<h1>Liste des équipements (<?= e((string) count($equipements)) ?>)</h1>

<p><a href="equipement_form.php">+ Ajouter un équipement</a></p>

<?php if (empty($equipements)): ?>
    <p>Aucun équipement enregistré.</p>
<?php else: ?>
    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Nom</th>
                <th>Type</th>
                <th>Fonction (utilisateur)</th>
                <th>Emplacement</th>
                <th>Adresse IP</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($equipements as $eq): ?>
                <tr>
                    <td><?= e($eq['nom']) ?></td>
                    <td><?= e($eq['type']) ?></td>
                    <td><?= e($eq['utilisateur'] ?? '-') ?></td>
                    <td><?= e($eq['emplacement'] ?? '-') ?></td>
                    <td><?= e($eq['adresse_ip'] ?? '-') ?></td>
                    <td>
                        <a href="equipement.php?id=<?= e((string) $eq['id']) ?>">Détail</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require_once __DIR__ . '/inc/pied.php'; ?>