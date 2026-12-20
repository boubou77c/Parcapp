<?php

require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/fonctions.php';

// Seul un administrateur peut importer un CSV.
exiger_admin();

$titre = 'Import CSV';
$erreurImport = '';
$resultats = [];
$nbImportees = 0;
$nbRejetees = 0;

$pdo = db();

// Protection CSRF.
if (empty($_SESSION['csrf_import'])) {
    $_SESSION['csrf_import'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_import'], $_POST['csrf_token'])
    ) {
        $erreurImport = 'Requête invalide. Rechargez la page.';

    } elseif (
        !isset($_FILES['csv']) ||
        $_FILES['csv']['error'] !== UPLOAD_ERR_OK
    ) {
        $erreurImport = 'Erreur lors de l’envoi du fichier CSV.';

    } elseif (
        $_FILES['csv']['size'] > 1024 * 1024 ||
        !is_uploaded_file($_FILES['csv']['tmp_name']) ||
        filesize($_FILES['csv']['tmp_name']) > 1024 * 1024
    ) {
        $erreurImport = 'Fichier invalide ou supérieur à 1 Mo.';

    } else {

        // Lecture du fichier temporaire.
        // Le fichier n'est pas enregistré définitivement sur le serveur.
        $fichier = fopen($_FILES['csv']['tmp_name'], 'r');

        if ($fichier === false) {

            $erreurImport = 'Impossible de lire le fichier CSV.';

        } else {

            // Lecture de l'en-tête.
            $entete = fgetcsv($fichier, 0, ';', '"', '\\');

            if ($entete !== false && isset($entete[0])) {
                // Suppression éventuelle du BOM UTF-8.
                $entete[0] = preg_replace('/^\xEF\xBB\xBF/', '', $entete[0]);
            }

            $enteteAttendue = [
                'nom',
                'type',
                'utilisateur',
                'emplacement',
                'adresse_ip',
                'date_achat',
                'editeur',
                'produit',
                'version'
            ];

            if ($entete !== $enteteAttendue) {

                $erreurImport = 'En-tête CSV invalide. Vérifiez les 9 colonnes attendues.';

            } else {

                $numeroLigne = 1;

                while (($ligne = fgetcsv($fichier, 0, ';', '"', '\\')) !== false) {

                    $numeroLigne++;

                    // Ignorer les lignes entièrement vides.
                    if (
                        count($ligne) === 1 &&
                        ($ligne[0] === null || trim($ligne[0]) === '')
                    ) {
                        continue;
                    }

                    // Vérifier le nombre de colonnes.
                    if (count($ligne) !== 9) {

                        $nbRejetees++;

                        $resultats[] = [
                            'numero' => $numeroLigne,
                            'motif' => 'La ligne doit contenir exactement 9 colonnes.'
                        ];

                        continue;
                    }

                    // Vérifier que toutes les colonnes sont textuelles.
                    $ligneValide = true;

                    foreach ($ligne as $valeur) {
                        if (!is_string($valeur)) {
                            $ligneValide = false;
                            break;
                        }
                    }

                    if (!$ligneValide) {

                        $nbRejetees++;

                        $resultats[] = [
                            'numero' => $numeroLigne,
                            'motif' => 'La ligne contient une donnée invalide.'
                        ];

                        continue;
                    }

                    $donnees = array_combine($entete, $ligne);

                    // Lecture des données de l'équipement.
                    $valeurs = lire_equipement($donnees);

                    // Recherche de l'équipement par son nom.
                    $requete = $pdo->prepare(
                        'SELECT id
                         FROM equipements
                         WHERE nom = :nom'
                    );

                    $requete->execute([
                        'nom' => $valeurs['nom']
                    ]);

                    $equipementExistant = $requete->fetch();

                    $idExistant = $equipementExistant
                        ? (int) $equipementExistant['id']
                        : null;

                    // Réutilisation de la validation de l'étape 12.
                    // L'identifiant existant permet de ne pas rejeter
                    // l'équipement pour une règle d'unicité sur son nom.
                    $erreursEquipement = valider_equipement(
                        $valeurs,
                        $idExistant
                    );

                    // Lecture et validation du logiciel.
                    $editeur = trim($donnees['editeur']);
                    $produit = trim($donnees['produit']);
                    $version = trim($donnees['version']);

                    $erreursLogiciel = valider_logiciel(
                        $editeur,
                        $produit,
                        $version
                    );

                    // Regroupement des erreurs.
                    $erreurs = array_merge(
                        $erreursEquipement,
                        $erreursLogiciel
                    );

                    if (!empty($erreurs)) {

                        $nbRejetees++;

                        $resultats[] = [
                            'numero' => $numeroLigne,
                            'motif' => implode(' ', $erreurs)
                        ];

                        continue;
                    }

                    try {

                        // Une transaction par ligne.
                        $pdo->beginTransaction();

                        if ($equipementExistant) {

                            // Réutilisation de l'équipement existant.
                            // On ne compare pas son emplacement avec celui
                            // des autres lignes du CSV.
                            $equipementId = $idExistant;

                        } else {

                            // Création de l'équipement uniquement s'il
                            // n'existe pas encore.
                            $requete = $pdo->prepare(
                                'INSERT INTO equipements
                                (nom, type, utilisateur, emplacement,
                                 adresse_ip, date_achat)
                                VALUES
                                (:nom, :type, :utilisateur, :emplacement,
                                 :adresse_ip, :date_achat)'
                            );

                            $requete->execute([
                                'nom' => $valeurs['nom'],
                                'type' => $valeurs['type'],
                                'utilisateur' => $valeurs['utilisateur'] !== ''
                                    ? $valeurs['utilisateur'] : null,
                                'emplacement' => $valeurs['emplacement'] !== ''
                                    ? $valeurs['emplacement'] : null,
                                'adresse_ip' => $valeurs['adresse_ip'] !== ''
                                    ? $valeurs['adresse_ip'] : null,
                                'date_achat' => $valeurs['date_achat'] !== ''
                                    ? $valeurs['date_achat'] : null
                            ]);

                            $equipementId = (int) $pdo->lastInsertId();
                        }

                        // Ajout du logiciel à l'équipement.
                        // Si le logiciel existe déjà pour cet équipement,
                        // sa version est actualisée sans créer de doublon.
                        $requete = $pdo->prepare(
                            'INSERT INTO logiciels
                            (equipement_id, editeur, produit, version)
                            VALUES
                            (:equipement_id, :editeur, :produit, :version)
                            ON DUPLICATE KEY UPDATE
                            version = VALUES(version)'
                        );

                        $requete->execute([
                            'equipement_id' => $equipementId,
                            'editeur' => $editeur,
                            'produit' => $produit,
                            'version' => $version !== '' ? $version : null
                        ]);

                        $pdo->commit();

                        $nbImportees++;

                    } catch (PDOException $e) {

                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }

                        error_log($e->getMessage());

                        $nbRejetees++;

                        $resultats[] = [
                            'numero' => $numeroLigne,
                            'motif' => 'Erreur lors de l’enregistrement en base de données.'
                        ];
                    }
                }
            }

            fclose($fichier);
        }
    }
}

require_once __DIR__ . '/inc/entete.php';
?>

<h1>Import CSV</h1>

<p>
    Sélectionnez un fichier CSV contenant les équipements
    et les logiciels installés.
</p>

<p>
    Format attendu :
    nom;type;utilisateur;emplacement;adresse_ip;date_achat;editeur;produit;version
</p>

<p>
    Taille maximale : 1 Mo.
</p>

<?php if ($erreurImport !== ''): ?>
    <p style="color: red;">
        <?= e($erreurImport) ?>
    </p>
<?php endif; ?>

<form method="POST" action="import.php" enctype="multipart/form-data">
    <input
        type="hidden"
        name="csrf_token"
        value="<?= e($_SESSION['csrf_import']) ?>"
    >

    <p>
        <label for="csv">Fichier CSV :</label>

        <input
            type="file"
            id="csv"
            name="csv"
            accept=".csv,text/csv"
            required
        >
    </p>

    <button type="submit">Importer le CSV</button>

</form>

<?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && $erreurImport === ''): ?>

    <h2>Résultat de l'importation</h2>

    <p>
        Lignes importées : <?= (int) $nbImportees ?>
    </p>

    <p>
        Lignes rejetées : <?= (int) $nbRejetees ?>
    </p>

    <?php if (!empty($resultats)): ?>

        <h3>Détail des lignes rejetées</h3>

        <ul>
            <?php foreach ($resultats as $resultat): ?>
                <li>
                    Ligne <?= (int) $resultat['numero'] ?> :
                    <?= e($resultat['motif']) ?>
                </li>
            <?php endforeach; ?>
        </ul>

    <?php endif; ?>

<?php endif; ?>

<?php require_once __DIR__ . '/inc/pied.php'; ?>
