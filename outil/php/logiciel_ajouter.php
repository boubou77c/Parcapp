<?php
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/fonctions.php';   // Étape 12 : valider_logiciel()
require_once __DIR__ . '/inc/auth.php';
exiger_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée.');
}

$equipementId = filter_input(INPUT_POST, 'equipement_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$equipementId) {
    http_response_code(400);
    exit('Identifiant d\'équipement invalide.');
}

// Étape 12 : plus de strtolower() ; une majuscule est refusée, pas corrigée en silence
$texte   = fn(string $champ): string => is_string($_POST[$champ] ?? null) ? trim($_POST[$champ]) : '';
$editeur = $texte('editeur');
$produit = $texte('produit');
$version = $texte('version');

$pdo = db();

$stmtCheck = $pdo->prepare('SELECT id, nom FROM equipements WHERE id = :id');
$stmtCheck->execute(['id' => $equipementId]);
$equipement = $stmtCheck->fetch();
if (!$equipement) {
    http_response_code(404);
    exit('Équipement introuvable.');
}

$erreurs = valider_logiciel($editeur, $produit, $version);

if (empty($erreurs)) {
    $stmt = $pdo->prepare('
        INSERT INTO logiciels (equipement_id, editeur, produit, version)
        VALUES (:equipement_id, :editeur, :produit, :version)
        ON DUPLICATE KEY UPDATE version = VALUES(version)
    ');
    $stmt->execute([
        'equipement_id' => $equipementId,
        'editeur'       => $editeur,
        'produit'       => $produit,
        'version'       => $version !== '' ? $version : null,
    ]);

    header('Location: equipement.php?id=' . urlencode((string) $equipementId));
    exit;
}

// Erreur : on réaffiche le formulaire avec la saisie et les messages
$titre = 'Ajouter un logiciel';
require_once __DIR__ . '/inc/entete.php';
?>

<h1>Ajouter un logiciel à <?= e($equipement['nom']) ?></h1>

<form action="logiciel_ajouter.php" method="post">
    <input type="hidden" name="equipement_id" value="<?= e((string) $equipement['id']) ?>">
    <p>
        <label for="editeur">Éditeur (ex. mozilla) * :</label><br>
        <input type="text" id="editeur" name="editeur" maxlength="60" value="<?= e($editeur) ?>" required>
        <?php if (isset($erreurs['editeur'])): ?><br><span style="color: red;"><?= e($erreurs['editeur']) ?></span><?php endif; ?>
    </p>
    <p>
        <label for="produit">Produit (ex. firefox) * :</label><br>
        <input type="text" id="produit" name="produit" maxlength="80" value="<?= e($produit) ?>" required>
        <?php if (isset($erreurs['produit'])): ?><br><span style="color: red;"><?= e($erreurs['produit']) ?></span><?php endif; ?>
    </p>
    <p>
        <label for="version">Version :</label><br>
        <input type="text" id="version" name="version" maxlength="30" value="<?= e($version) ?>">
        <?php if (isset($erreurs['version'])): ?><br><span style="color: red;"><?= e($erreurs['version']) ?></span><?php endif; ?>
    </p>
    <button type="submit">Ajouter le logiciel</button>
</form>

<p><a href="equipement.php?id=<?= e((string) $equipement['id']) ?>">← Retour à l'équipement</a></p>

<?php require_once __DIR__ . '/inc/pied.php'; ?>