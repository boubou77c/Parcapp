<?php
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/auth.php';
exiger_connexion();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Identifiant d\'équipement invalide.');
}

$pdo = db();

$stmt = $pdo->prepare('SELECT * FROM equipements WHERE id = :id');
$stmt->execute(['id' => $id]);
$equipement = $stmt->fetch();

if (!$equipement) {
    http_response_code(404);
    exit('Équipement introuvable.');
}

$stmtLog = $pdo->prepare('SELECT id, editeur, produit, version FROM logiciels WHERE equipement_id = :id ORDER BY editeur, produit');
$stmtLog->execute(['id' => $id]);
$logiciels = $stmtLog->fetchAll();

$stmtVulns = $pdo->prepare('
    SELECT 
        v.cve,
        v.editeur,
        v.produit,
        v.titre,
        v.score_cvss,
        v.gravite,
        v.publiee_le
    FROM vulnerabilites v
    INNER JOIN logiciels l 
        ON l.editeur = v.editeur 
       AND l.produit = v.produit
    WHERE l.equipement_id = :id
    ORDER BY v.score_cvss DESC, v.publiee_le DESC
');
$stmtVulns->execute(['id' => $id]);
$vulnerabilites = $stmtVulns->fetchAll();

$titre = 'Détail : ' . $equipement['nom'];
require_once __DIR__ . '/inc/entete.php';
?>

<h1>Équipement : <?= e($equipement['nom']) ?></h1>

<ul>
    <li><strong>Type :</strong> <?= e($equipement['type']) ?></li>
    <li><strong>Fonction (utilisateur) :</strong> <?= e($equipement['utilisateur'] ?? '-') ?></li>
    <li><strong>Emplacement :</strong> <?= e($equipement['emplacement'] ?? '-') ?></li>
    <li><strong>Adresse IP :</strong> <?= e($equipement['adresse_ip'] ?? '-') ?></li>
    <li><strong>Date d'achat :</strong> <?= e($equipement['date_achat'] ?? '-') ?></li>
    <li><strong>Créé le :</strong> <?= e($equipement['cree_le']) ?></li>
</ul>
<p>
    <a href="equipement_form.php?id=<?= e((string) $equipement['id']) ?>">Modifier</a>
    · <a href="equipement_supprimer.php?id=<?= e((string) $equipement['id']) ?>">Supprimer</a>
</p>

<h2>Logiciels installés (<?= e((string) count($logiciels)) ?>)</h2>

<?php if (empty($logiciels)): ?>
    <p>Aucun logiciel enregistré sur cet équipement.</p>
<?php else: ?>
    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Éditeur</th>
                <th>Produit</th>
                <th>Version</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($logiciels as $log): ?>
                <tr>
                    <td><?= e($log['editeur']) ?></td>
                    <td><?= e($log['produit']) ?></td>
                    <td><?= e($log['version'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<h2>Vulnérabilités connues (<?= e((string) count($vulnerabilites)) ?>)</h2>

<?php if (empty($vulnerabilites)): ?>
    <p>Aucune vulnérabilité connue</p>
<?php else: ?>
    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>CVE</th>
                <th>Logiciel</th>
                <th>Gravité</th>
                <th>Score CVSS</th>
                <th>Publiée le</th>
                <th>Titre</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($vulnerabilites as $vuln): ?>
                <tr>
                    <td><?= e($vuln['cve']) ?></td>
                    <td><?= e($vuln['editeur'] . '/' . $vuln['produit']) ?></td>
                    <td><?= e($vuln['gravite']) ?></td>
                    <td><?= e($vuln['score_cvss'] !== null ? (string) $vuln['score_cvss'] : '-') ?></td>
                    <td><?= e($vuln['publiee_le'] ?? '-') ?></td>
                    <td><?= e($vuln['titre']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<h3>Ajouter un logiciel</h3>
<form action="logiciel_ajouter.php" method="post">
    <input type="hidden" name="equipement_id" value="<?= e((string) $equipement['id']) ?>">

    <p>
        <label for="editeur">Éditeur (ex. mozilla) * :</label><br>
        <input type="text" id="editeur" name="editeur" maxlength="60" required>
    </p>
    <p>
        <label for="produit">Produit (ex. firefox) * :</label><br>
        <input type="text" id="produit" name="produit" maxlength="80" required>
    </p>
    <p>
        <label for="version">Version :</label><br>
        <input type="text" id="version" name="version" maxlength="30">
    </p>
    <button type="submit">Ajouter le logiciel</button>
</form>

<p><a href="equipements.php">← Retour à la liste</a></p>

<?php require_once __DIR__ . '/inc/pied.php'; ?>