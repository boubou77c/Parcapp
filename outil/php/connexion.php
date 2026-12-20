<?php

require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/fonctions.php';

$titre = 'Connexion';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $identifiant = trim($_POST['identifiant'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    if ($identifiant === '' || $motDePasse === '') {
        $erreur = 'Veuillez remplir tous les champs.';
    } else {
        $requete = db()->prepare(
            'SELECT id, identifiant, mot_de_passe_hash, role, tentatives_echec, bloque_jusqua
             FROM comptes
             WHERE identifiant = :identifiant'
        );

        $requete->execute([
            'identifiant' => $identifiant
        ]);

        $compte = $requete->fetch();
        $maintenant = new DateTimeImmutable();
        $estBloque = false;
        $tentativesActuelles = 0;

        if ($compte) {
            $tentativesActuelles = (int) $compte['tentatives_echec'];

            if (!empty($compte['bloque_jusqua'])) {
                $finBlocage = new DateTimeImmutable($compte['bloque_jusqua']);
                if ($maintenant < $finBlocage) {
                    $estBloque = true;
                } else {
                    // Le blocage de 15 min est expiré : on repart de 0
                    $tentativesActuelles = 0;
                }
            }
        }

        if (!$estBloque && $compte && password_verify(
            $motDePasse,
            $compte['mot_de_passe_hash']
        )) {
            $reset = db()->prepare(
                'UPDATE comptes
                 SET tentatives_echec = 0, bloque_jusqua = NULL
                 WHERE id = :id'
            );
            $reset->execute(['id' => $compte['id']]);

            session_regenerate_id(true);

            $_SESSION['utilisateur'] = [
                'id' => $compte['id'],
                'identifiant' => $compte['identifiant'],
                'role' => $compte['role']
            ];

            header('Location: index.php');
            exit;
        }

        if (!$estBloque && $compte) {
            $nouvellesTentatives = $tentativesActuelles + 1;
            $bloqueJusqua = null;

            if ($nouvellesTentatives >= 5) {
                $bloqueJusqua = $maintenant
                    ->modify('+15 minutes')
                    ->format('Y-m-d H:i:s');
            }

            $maj = db()->prepare(
                'UPDATE comptes
                 SET tentatives_echec = :tentatives, bloque_jusqua = :bloque
                 WHERE id = :id'
            );
            $maj->execute([
                'tentatives' => $nouvellesTentatives,
                'bloque' => $bloqueJusqua,
                'id' => $compte['id']
            ]);
        }

        $erreur = 'Identifiant ou mot de passe incorrect';
    }
}

require __DIR__ . '/inc/entete.php';
?>

<h1>Connexion</h1>

<?php if ($erreur !== ''): ?>
    <p><?= e($erreur) ?></p>
<?php endif; ?>

<form method="POST" action="connexion.php">
    <?= csrf_champ() ?>

    <label for="identifiant">Identifiant :</label>
    <input
        type="text"
        id="identifiant"
        name="identifiant"
        required
    >

    <label for="mot_de_passe">Mot de passe :</label>
    <input
        type="password"
        id="mot_de_passe"
        name="mot_de_passe"
        required
    >

    <button type="submit">Se connecter</button>

</form>

<?php require __DIR__ . '/inc/pied.php'; ?>