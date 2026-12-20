<?php
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/fonctions.php'; 
require_once __DIR__ . '/inc/auth.php';
exiger_admin();  // Étape 12 : fonctions de validation

// Étape 12 : ajout (pas d'id) ou modification (?id=5)
$id = null;
if (isset($_GET['id'])) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) {
        http_response_code(400);
        exit('Identifiant d\'équipement invalide.');
    }
}

$erreurs = [];
$valeurs = [
    'nom'         => '',
    'type'        => 'poste',
    'utilisateur' => '',
    'emplacement' => '',
    'adresse_ip'  => '',
    'date_achat'  => '',
];

$pdo = db();

// Étape 12 : en modification, on pré-remplit avec l'équipement existant
if ($id !== null) {
    $stmt = $pdo->prepare('SELECT nom, type, utilisateur, emplacement, adresse_ip, date_achat
                           FROM equipements WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $existant = $stmt->fetch();
    if (!$existant) {
        http_response_code(404);
        exit('Équipement introuvable.');
    }
    $valeurs = array_map(fn($v) => (string) $v, $existant);   // NULL devient ''
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    // Étape 12 : lecture et validation communes (réutilisées à l'import, étape 15)
    $valeurs = lire_equipement($_POST);
    $erreurs = valider_equipement($valeurs, $id);

    if (empty($erreurs)) {
        $params = [
            'nom'         => $valeurs['nom'],
            'type'        => $valeurs['type'],
            'utilisateur' => $valeurs['utilisateur'] !== '' ? $valeurs['utilisateur'] : null,
            'emplacement' => $valeurs['emplacement'] !== '' ? $valeurs['emplacement'] : null,
            'adresse_ip'  => $valeurs['adresse_ip']  !== '' ? $valeurs['adresse_ip']  : null,
            'date_achat'  => $valeurs['date_achat']  !== '' ? $valeurs['date_achat']  : null,
        ];

        try {
            if ($id === null) {
                $stmt = $pdo->prepare('
                    INSERT INTO equipements (nom, type, utilisateur, emplacement, adresse_ip, date_achat)
                    VALUES (:nom, :type, :utilisateur, :emplacement, :adresse_ip, :date_achat)
                ');
                $stmt->execute($params);
                $id = (int) $pdo->lastInsertId();
            } else {
                // Étape 12 : modification
                $stmt = $pdo->prepare('
                    UPDATE equipements
                    SET nom = :nom, type = :type, utilisateur = :utilisateur,
                        emplacement = :emplacement, adresse_ip = :adresse_ip, date_achat = :date_achat
                    WHERE id = :id
                ');
                $stmt->execute($params + ['id' => $id]);
            }

            header('Location: equipement.php?id=' . urlencode((string) $id));
            exit;
        } catch (PDOException $e) {
            // Filet de sécurité : deux ajouts simultanés du même nom
            if ($e->getCode() === '23000') {
                $erreurs['nom'] = 'Un équipement avec ce nom existe déjà.';
            } else {
                throw $e;
            }
        }
    }
}

$titre = $id === null ? 'Ajouter un équipement' : 'Modifier un équipement';
require_once __DIR__ . '/inc/entete.php';
?>

<h1><?= e($titre) ?></h1>

<form method="post">
    <?= csrf_champ() ?>
    <p>
        <label for="nom">Nom * :</label><br>
        <input type="text" id="nom" name="nom" maxlength="40" value="<?= e($valeurs['nom']) ?>" required>
        <?php if (isset($erreurs['nom'])): ?><br><span style="color: red;"><?= e($erreurs['nom']) ?></span><?php endif; ?>
    </p>
    <p>
        <label for="type">Type * :</label><br>
        <select id="type" name="type">
            <option value="poste" <?= $valeurs['type'] === 'poste' ? 'selected' : '' ?>>Poste</option>
            <option value="serveur" <?= $valeurs['type'] === 'serveur' ? 'selected' : '' ?>>Serveur</option>
            <option value="imprimante" <?= $valeurs['type'] === 'imprimante' ? 'selected' : '' ?>>Imprimante</option>
        </select>
        <?php if (isset($erreurs['type'])): ?><br><span style="color: red;"><?= e($erreurs['type']) ?></span><?php endif; ?>
    </p>
    <p>
        <label for="utilisateur">Fonction (utilisateur) :</label><br>
        <input type="text" id="utilisateur" name="utilisateur" maxlength="60" value="<?= e($valeurs['utilisateur']) ?>">
        <?php if (isset($erreurs['utilisateur'])): ?><br><span style="color: red;"><?= e($erreurs['utilisateur']) ?></span><?php endif; ?>
    </p>
    <p>
        <label for="emplacement">Emplacement :</label><br>
        <input type="text" id="emplacement" name="emplacement" maxlength="60" value="<?= e($valeurs['emplacement']) ?>">
        <?php if (isset($erreurs['emplacement'])): ?><br><span style="color: red;"><?= e($erreurs['emplacement']) ?></span><?php endif; ?>
    </p>
    <p>
        <label for="adresse_ip">Adresse IP :</label><br>
        <input type="text" id="adresse_ip" name="adresse_ip" maxlength="45" value="<?= e($valeurs['adresse_ip']) ?>">
        <?php if (isset($erreurs['adresse_ip'])): ?><br><span style="color: red;"><?= e($erreurs['adresse_ip']) ?></span><?php endif; ?>
    </p>
    <p>
        <label for="date_achat">Date d'achat :</label><br>
        <input type="date" id="date_achat" name="date_achat" value="<?= e($valeurs['date_achat']) ?>">
        <?php if (isset($erreurs['date_achat'])): ?><br><span style="color: red;"><?= e($erreurs['date_achat']) ?></span><?php endif; ?>
    </p>
    <button type="submit">Enregistrer</button>
    <a href="<?= $id === null ? 'equipements.php' : 'equipement.php?id=' . e((string) $id) ?>">Annuler</a>
</form>

<?php require_once __DIR__ . '/inc/pied.php'; ?>