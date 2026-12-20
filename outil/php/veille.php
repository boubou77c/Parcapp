<?php
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/fonctions.php';

exiger_connexion();

$pdo = db();

function calculerGravite(?float $score): string
{
    if ($score === null) {
        return 'inconnue';
    }
    if ($score >= 9.0) {
        return 'critique';
    }
    if ($score >= 7.0) {
        return 'haute';
    }
    if ($score >= 4.0) {
        return 'moyenne';
    }
    if ($score > 0.0) {
        return 'basse';
    }
    return 'inconnue';
}

function verifierCache(PDO $pdo, string $editeur, string $produit): ?array
{
    $stmt = $pdo->prepare('
        SELECT faite_le, resultats
        FROM recherches
        WHERE editeur = :editeur
          AND produit = :produit
          AND faite_le >= NOW() - INTERVAL 24 HOUR
    ');
    $stmt->execute([
        'editeur' => $editeur,
        'produit' => $produit
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function extraireDonneesCve(array $item): ?array
{
    $idTuple = null;
    if (isset($item[0], $item[1]) && is_string($item[0]) && is_array($item[1])) {
        $idTuple = $item[0];
        $item = $item[1];
    }

    $cve = $item['cveMetadata']['cveId']
        ?? $item['id']
        ?? $item['cve']
        ?? $idTuple
        ?? null;

    if (empty($cve)) {
        return null;
    }

    $titreBrut = $item['containers']['cna']['descriptions'][0]['value']
        ?? $item['containers']['cna']['title']
        ?? $item['summary']
        ?? $item['details']
        ?? $cve;

    // Recherche du score CVSS dans CNA puis ADP
    $scoreBrut = null;
    $groupesMetrics = [$item['containers']['cna']['metrics'] ?? []];
    if (!empty($item['containers']['adp']) && is_array($item['containers']['adp'])) {
        foreach ($item['containers']['adp'] as $adp) {
            if (!empty($adp['metrics']) && is_array($adp['metrics'])) {
                $groupesMetrics[] = $adp['metrics'];
            }
        }
    }

    foreach ($groupesMetrics as $metrics) {
        if (!is_array($metrics)) {
            continue;
        }
        foreach ($metrics as $metric) {
            $scoreBrut = $metric['cvssV4_0']['baseScore']
                ?? $metric['cvssV3_1']['baseScore']
                ?? $metric['cvssV3_0']['baseScore']
                ?? null;
            if ($scoreBrut !== null) {
                break 2;
            }
        }
    }

    if ($scoreBrut === null && isset($item['cvss'])) {
        $scoreBrut = $item['cvss'];
    }

    $score = is_numeric($scoreBrut) ? round((float) $scoreBrut, 1) : null;

    $dateBrute = $item['cveMetadata']['datePublished']
        ?? $item['published']
        ?? $item['Published']
        ?? null;

    $publieeLe = (!empty($dateBrute) && ($ts = strtotime((string) $dateBrute)) !== false)
        ? date('Y-m-d', $ts)
        : null;

    return [
        'cve'        => mb_substr((string) $cve, 0, 30),
        'titre'      => mb_strimwidth(trim((string) $titreBrut), 0, 255, '...'),
        'score_cvss' => $score,
        'gravite'    => calculerGravite($score),
        'publiee_le' => $publieeLe
    ];
}

/**
 * Parcourt récursivement le JSON renvoyé par vulnerability.circl.lu
 * (gère results -> cvelistv5 -> ["CVE-...", {...}] quelle que soit la profondeur).
 */
function collecterCves(array $noeud, array &$resultat): void
{
    $estTupleCve = isset($noeud[0], $noeud[1]) && is_string($noeud[0]) && is_array($noeud[1]);
    $estObjetCve = isset($noeud['cveMetadata'])
        || ($noeud['dataType'] ?? '') === 'CVE_RECORD'
        || (isset($noeud['id']) && is_string($noeud['id']) && preg_match('/^(CVE|GHSA|PYSEC|RUSTSEC|GSD)-/i', $noeud['id']));

    if ($estTupleCve || $estObjetCve) {
        $donnees = extraireDonneesCve($noeud);
        if ($donnees !== null) {
            $resultat[] = $donnees;
        }
        return;
    }

    foreach ($noeud as $enfant) {
        if (is_array($enfant)) {
            collecterCves($enfant, $resultat);
        }
    }
}

function executerVeille(PDO $pdo, string $editeur, string $produit): string
{
    $editeur = strtolower(trim($editeur));
    $produit = strtolower(trim($produit));

    // 1. Vérification du cache de 24 h (table recherches)
    $cache = verifierCache($pdo, $editeur, $produit);
    if ($cache !== null) {
        return "Cache valide (< 24 h) pour {$editeur}/{$produit} (dernière vérification : {$cache['faite_le']}, {$cache['resultats']} CVE) — API non rappelée.";
    }

    // 2. Appel à l'API vulnerability.circl.lu
    $url = 'https://vulnerability.circl.lu/api/vulnerability/search/'
        . rawurlencode($editeur) . '/' . rawurlencode($produit);

    $contexte = stream_context_create([
        'http' => [
            'method'        => 'GET',
            'header'        => "Accept: application/json\r\nUser-Agent: Inventaire-Parc/1.0\r\n",
            'timeout'       => 20,
            'ignore_errors' => true
        ]
    ]);

    $reponse = @file_get_contents($url, false, $contexte);
    $ligneStatut = $http_response_header[0] ?? '';

    if ($reponse === false || !preg_match('#^HTTP/\S+\s+200\b#', $ligneStatut)) {
        throw new RuntimeException("Impossible de joindre l'API de veille du CIRCL (service indisponible ou délai dépassé).");
    }

    $json = json_decode($reponse, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($json)) {
        throw new RuntimeException("La réponse renvoyée par l'API du CIRCL est invalide.");
    }

    $cvesExtraites = [];
    collecterCves($json, $cvesExtraites);

    // 3. Enregistrement des vulnérabilités en base
    $stmtVuln = $pdo->prepare('
        INSERT INTO vulnerabilites (editeur, produit, cve, titre, score_cvss, gravite, publiee_le)
        VALUES (:editeur, :produit, :cve, :titre, :score_cvss, :gravite, :publiee_le)
        ON DUPLICATE KEY UPDATE
            titre      = VALUES(titre),
            score_cvss = VALUES(score_cvss),
            gravite    = VALUES(gravite),
            publiee_le = VALUES(publiee_le)
    ');

    $nbResultats = 0;
    foreach ($cvesExtraites as $donnees) {
        $stmtVuln->execute([
            'editeur'    => $editeur,
            'produit'    => $produit,
            'cve'        => $donnees['cve'],
            'titre'      => $donnees['titre'],
            'score_cvss' => $donnees['score_cvss'],
            'gravite'    => $donnees['gravite'],
            'publiee_le' => $donnees['publiee_le']
        ]);
        $nbResultats++;
    }

    // 4. Mise à jour du cache dans la table `recherches`
    $stmtCache = $pdo->prepare('
        INSERT INTO recherches (editeur, produit, faite_le, resultats)
        VALUES (:editeur, :produit, NOW(), :resultats)
        ON DUPLICATE KEY UPDATE
            faite_le  = NOW(),
            resultats = VALUES(resultats)
    ');
    $stmtCache->execute([
        'editeur'   => $editeur,
        'produit'   => $produit,
        'resultats' => $nbResultats
    ]);

    return "Veille effectuée pour {$editeur}/{$produit} : {$nbResultats} CVE enregistrée(s).";
}

$messages = [];
$erreur = null;

try {
    if (!empty($_GET['editeur']) && !empty($_GET['produit'])) {
        $messages[] = executerVeille($pdo, (string) $_GET['editeur'], (string) $_GET['produit']);
    } elseif (isset($_GET['parc'])) {
        @set_time_limit(90);
        $logiciels = $pdo->query('SELECT DISTINCT editeur, produit FROM logiciels')->fetchAll(PDO::FETCH_ASSOC);
        if (empty($logiciels)) {
            $messages[] = "Aucun logiciel présent dans l'inventaire.";
        } else {
            foreach ($logiciels as $log) {
                $messages[] = executerVeille($pdo, $log['editeur'], $log['produit']);
            }
        }
    }
} catch (RuntimeException $e) {
    $erreur = $e->getMessage();
}

$titre = 'Veille des vulnérabilités';
require __DIR__ . '/inc/entete.php';
?>

<h1>Veille des vulnérabilités (API CIRCL)</h1>

<form method="get" action="veille.php">
    <p>
        <label for="editeur">Éditeur :</label>
        <input type="text" id="editeur" name="editeur" placeholder="ex: 7-zip" required>
    </p>
    <p>
        <label for="produit">Produit :</label>
        <input type="text" id="produit" name="produit" placeholder="ex: 7-zip" required>
    </p>
    <button type="submit">Vérifier ce logiciel</button>
</form>

<p>
    <a href="veille.php?parc=1">Lancer la veille sur tout le parc</a> |
    <a href="equipements.php">Retour aux équipements</a>
</p>

<?php if ($erreur !== null): ?>
    <p role="alert"><strong>Erreur :</strong> <?= e($erreur) ?></p>
<?php endif; ?>

<?php foreach ($messages as $msg): ?>
    <p><?= e($msg) ?></p>
<?php endforeach; ?>

<?php require __DIR__ . '/inc/pied.php'; ?>