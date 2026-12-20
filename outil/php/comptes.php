<?php

require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/fonctions.php';

// Seul un administrateur peut créer des comptes.
exiger_admin();

$titre = 'Gestion des comptes';
$message = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $identifiant = trim($_POST['identifiant'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';
    $role = $_POST['role'] ?? 'lecteur';

    if (
        $identifiant === '' ||
        strlen($identifiant) > 40 ||
        !preg_match('/^[a-zA-Z0-9._-]+$/', $identifiant)
    ) {
        $erreur = 'Identifiant invalide.';

    } elseif (strlen($motDePasse) < 12) {
        $erreur = 'Le mot de passe doit contenir au moins 12 caractères.';

    } elseif (!in_array($role, ['admin', 'lecteur'], true)) {
        $erreur = 'Rôle invalide.';

    } else {

        // Contrôle Have I Been Pwned (k-anonymity).
        $sha1 = strtoupper(sha1($motDePasse));
        $prefixe = substr($sha1, 0, 5);
        $suffixe = substr($sha1, 5);

        // Vérification du préfixe SHA-1.
        if (!preg_match('/\A[0-9A-F]{5}\z/', $prefixe)) {
            $erreur = 'Erreur lors de la vérification du mot de passe.';

        } else {

            // Seuls les 5 premiers caractères du SHA-1 sont envoyés.
            $url = 'https://api.pwnedpasswords.com/range/' . rawurlencode($prefixe);

            $options = [
                'http' => [
                    'method' => 'GET',
                    'header' => "Add-Padding: true\r\nUser-Agent: Inventaire-Ardoise\r\n",
                    'timeout' => 5,
                    'ignore_errors' => true
                ]
            ];

            $contexte = stream_context_create($options);
            $reponse = @file_get_contents($url, false, $contexte);

            $avertissement = '';

            if ($reponse === false) {

                // Si l'API est indisponible, le compte peut être créé.
                $avertissement = 'Attention : Have I Been Pwned est indisponible. Compte créé sans vérification.';

            } else {

                $compromis = false;

                foreach (explode("\n", $reponse) as $ligne) {
                    $parties = explode(':', trim($ligne));

                    if (
                        isset($parties[0]) &&
                        strtoupper($parties[0]) === $suffixe
                    ) {
                        $compromis = true;
                        break;
                    }
                }

                if ($compromis) {
                    $erreur = 'Ce mot de passe a déjà été compromis. Choisissez-en un autre.';
                }
            }

            // Création du compte uniquement si aucune erreur n'est présente.
            if ($erreur === '') {

                // Le mot de passe est enregistré sous forme de hash.
                $hash = password_hash($motDePasse, PASSWORD_DEFAULT);

                try {

                    $requete = db()->prepare(
                        'INSERT INTO comptes
                        (identifiant, mot_de_passe_hash, role)
                        VALUES (:identifiant, :hash, :role)'
                    );

                    $requete->execute([
                        'identifiant' => $identifiant,
                        'hash' => $hash,
                        'role' => $role
                    ]);

                    $message = 'Compte créé avec succès. ' . $avertissement;

                } catch (PDOException $e) {

                    if ($e->getCode() === '23000') {
                        $erreur = 'Cet identifiant existe déjà.';
                    } else {
                        $erreur = 'Une erreur est survenue lors de la création.';
                        error_log($e->getMessage());
                    }
                }
            }
        }
    }
}

require __DIR__ . '/inc/entete.php';
?>

<h1>Gestion des comptes</h1>

<?php if ($message !== ''): ?>
    <p><?= e($message) ?></p>
<?php endif; ?>

<?php if ($erreur !== ''): ?>
    <p><?= e($erreur) ?></p>
<?php endif; ?>

<form method="POST" action="comptes.php">
    <?= csrf_champ() ?>

    <p>
        <label for="identifiant">Identifiant :</label>
        <input
            type="text"
            id="identifiant"
            name="identifiant"
            maxlength="40"
            required
        >
    </p>

    <p>
        <label for="mot_de_passe">Mot de passe :</label>
        <input
            type="password"
            id="mot_de_passe"
            name="mot_de_passe"
            minlength="12"
            required
        >
    </p>

    <p>
        <label for="role">Rôle :</label>
        <select name="role" id="role">
            <option value="lecteur">Lecteur</option>
            <option value="admin">Administrateur</option>
        </select>
    </p>

    <button type="submit">Créer le compte</button>

</form>

<?php require __DIR__ . '/inc/pied.php'; ?>
