<?php
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/fonctions.php';
require_once __DIR__ . '/inc/auth.php';
exiger_admin();

// L'id arrive dans l'URL (confirmation) ou dans le formulaire (suppression)
$id = filter_var($_POST['id'] ?? $_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    http_response_code(400);
    exit('Identifiant d\'équipement invalide.');
}

$pdo = db();

$stmt = $pdo->prepare('SELECT id, nom FROM equipements WHERE id = :id');
$stmt->execute(['id' => $id]);
$equipement = $stmt->fetch();
if (!$equipement) {
    http_response_code(404);
    exit('Équipement introuvable.');
}

// La suppression n'a lieu QU'EN POST : un simple lien ne peut rien supprimer
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('DELETE FROM equipements WHERE id = :id');
    $stmt->execute(['id' => $id]);   // les logiciels partent avec (ON DELETE CASCADE)
    header('Location: equipements.php');
    exit;
}

// En GET : seulement la demande de confirmation
$titre = 'Supprimer un équipement';
require_once __DIR__ . '/inc/entete.php';
?>

<h1>Supprimer un équipement</h1>
<p>Supprimer <strong><?= e($equipement['nom']) ?></strong> et tous ses logiciels ? Cette action est définitive.</p>

<form method="post">
    <input type="hidden" name="id" value="<?= e((string) $equipement['id']) ?>">
    <button type="submit">Confirmer la suppression</button>
    <a href="equipement.php?id=<?= e((string) $equipement['id']) ?>">Annuler</a>
</form>

<?php require_once __DIR__ . '/inc/pied.php'; ?>