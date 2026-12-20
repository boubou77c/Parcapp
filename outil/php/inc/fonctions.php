<?php
require_once __DIR__ . '/db.php';

/**
 * Échappe une chaîne pour un affichage HTML sécurisé.
 */
function e(?string $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ---------------------------------------------------------------------------
// Étape 12 : validation serveur, réutilisée par l'import CSV (étape 15)
// ---------------------------------------------------------------------------

/**
 * Lit les champs d'un équipement depuis $_POST ou une ligne de CSV.
 * Un champ absent ou qui n'est pas du texte devient une chaîne vide.
 */
function lire_equipement(array $source): array
{
    $d = [];
    foreach (['nom', 'type', 'utilisateur', 'emplacement', 'adresse_ip', 'date_achat'] as $champ) {
        $valeur = $source[$champ] ?? '';
        $d[$champ] = is_string($valeur) ? trim($valeur) : '';
    }
    return $d;
}

/**
 * Valide un équipement selon les règles du sujet.
 * Renvoie [champ => message] ; un tableau vide veut dire « tout est valide ».
 * $idActuel : id de l'équipement modifié, pour qu'il ne soit pas son propre doublon.
 */
function valider_equipement(array $d, ?int $idActuel = null): array
{
    $erreurs = [];

    // nom : obligatoire, 2 à 40 caractères, majuscules, chiffres, tirets, unique
    if (!preg_match('/^[A-Za-z0-9-]{2,40}$/', $d['nom'])) {
        $erreurs['nom'] = 'De 2 à 40 caractères : lettres majuscules, chiffres et tirets uniquement.';
    } else {
        $stmt = db()->prepare('SELECT COUNT(*) FROM equipements WHERE nom = :nom AND id <> :id');
        $stmt->execute(['nom' => $d['nom'], 'id' => $idActuel ?? 0]);
        if ($stmt->fetchColumn() > 0) {
            $erreurs['nom'] = 'Un équipement avec ce nom existe déjà.';
        }
    }

    // type : liste blanche
    if (!in_array($d['type'], ['poste', 'serveur', 'imprimante'], true)) {
        $erreurs['type'] = 'Type d\'équipement invalide : poste, serveur ou imprimante.';
    }

    // utilisateur, emplacement : facultatifs, 60 caractères au plus
    foreach (['utilisateur', 'emplacement'] as $champ) {
        if (mb_strlen($d[$champ]) > 60) {
            $erreurs[$champ] = '60 caractères au plus.';
        }
    }

    // adresse_ip : facultative, IPv4 ou IPv6
    if ($d['adresse_ip'] !== '' && filter_var($d['adresse_ip'], FILTER_VALIDATE_IP) === false) {
        $erreurs['adresse_ip'] = 'Adresse IP invalide (IPv4 ou IPv6).';
    }

    // date_achat : facultative, date valide, pas dans le futur
    if ($d['date_achat'] !== '') {
        $date = DateTime::createFromFormat('!Y-m-d', $d['date_achat']);
        if ($date === false || $date->format('Y-m-d') !== $d['date_achat']) {
            $erreurs['date_achat'] = 'Date invalide (format AAAA-MM-JJ).';
        } elseif ($date > new DateTime('today')) {
            $erreurs['date_achat'] = 'La date d\'achat ne peut pas être dans le futur.';
        }
    }

    return $erreurs;
}

/**
 * Valide un logiciel : éditeur et produit au format de l'API, version facultative.
 */
function valider_logiciel(string $editeur, string $produit, string $version = ''): array
{
    $erreurs = [];
    if (!preg_match('/^[a-z0-9_.-]{1,60}$/', $editeur)) {
        $erreurs['editeur'] = 'Obligatoire : minuscules, chiffres, _ - . uniquement (60 au plus).';
    }
    if (!preg_match('/^[a-z0-9_.-]{1,80}$/', $produit)) {
        $erreurs['produit'] = 'Obligatoire : minuscules, chiffres, _ - . uniquement (80 au plus).';
    }
    if (mb_strlen($version) > 30) {
        $erreurs['version'] = '30 caractères au plus.';
    }
    return $erreurs;
}

function envoyer_entetes_securite(): void{
    if(headers_sent()){ return;}

    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'self'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: SAMEORIGIN');

}

envoyer_entetes_securite();

function csrf_token(): string {

    if(session_status() === PHP_SESSION_NONE){
        session_start();
    }

    if (empty($_SESSION['csrf_token'])){
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    }

    return $_SESSION['csrf_token'];


}

function csrf_champ(){
return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}


function verifier_csrf(){
    if (session_status()  ===PHP_SESSION_NONE){
        session_start();
    }
    $jetonRecu = $_POST['csrf_token'] ?? '';
    $jetonSession = $_SESSION['csrf_token'] ?? '';

    if (!is_string($jetonRecu) || $jetonSession === '' || !hash_equals($jetonSession, $jetonRecu)) {
        http_response_code(403);
        exit('Requête refusée : jeton CSRF invalide ou manquant.');
    }
}


