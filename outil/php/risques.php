<?php
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/fonctions.php';
require_once __DIR__ . '/inc/auth.php';
exiger_connexion();   // ← le vrai nom de votre fonction : lecteur ET admin peuvent voir cette page

// Une seule requête : jointures + GROUP BY (critère de l'étape 16)
$equipements = db()->query("
    SELECT e.id, e.nom, e.type,
           COUNT(v.id)       AS nb_vulns,
           MAX(v.score_cvss) AS score_max,
           CASE
               WHEN COUNT(v.id) = 0         THEN 'aucune'
               WHEN MAX(v.score_cvss) >= 9  THEN 'critique'
               WHEN MAX(v.score_cvss) >= 7  THEN 'haute'
               WHEN MAX(v.score_cvss) >= 4  THEN 'moyenne'
               WHEN MAX(v.score_cvss) > 0   THEN 'basse'
               ELSE 'inconnue'
           END AS gravite_max
    FROM equipements e
    LEFT JOIN logiciels l      ON l.equipement_id = e.id
    LEFT JOIN vulnerabilites v ON v.editeur = l.editeur AND v.produit = l.produit
    GROUP BY e.id, e.nom, e.type
    ORDER BY score_max DESC, nb_vulns DESC, e.nom
")->fetchAll();

// Rang de chaque gravité, pour que le JS trie par gravité et pas par ordre alphabétique
$rangs = ['aucune' => 0, 'inconnue' => 1, 'basse' => 2, 'moyenne' => 3, 'haute' => 4, 'critique' => 5];

$titre = 'Tableau des risques';
require_once __DIR__ . '/inc/entete.php';
?>

<h1>Tableau des risques</h1>
<p>Les équipements les plus exposés apparaissent en premier. Cliquez sur un titre de colonne pour trier.</p>

<p>
    <label for="filtre-gravite">Gravité :</label>
    <select id="filtre-gravite">
        <option value="">Toutes</option>
        <option value="critique">Critique</option>
        <option value="haute">Haute</option>
        <option value="moyenne">Moyenne</option>
        <option value="basse">Basse</option>
        <option value="inconnue">Inconnue</option>
        <option value="aucune">Aucune vulnérabilité</option>
    </select>
</p>

<table id="tableau-risques" border="1" cellpadding="6" cellspacing="0">
    <thead>
        <tr>
            <th data-colonne="nom"   data-type="texte">Équipement</th>
            <th data-colonne="type"  data-type="texte">Type</th>
            <th data-colonne="nb"    data-type="nombre">Vulnérabilités</th>
            <th data-colonne="score" data-type="nombre">Score max</th>
            <th data-colonne="rang"  data-type="nombre">Gravité max</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($equipements as $eq): ?>
            <?php $score = $eq['score_max'] !== null ? (string) $eq['score_max'] : ''; ?>
            <tr data-nom="<?= e($eq['nom']) ?>"
                data-type="<?= e($eq['type']) ?>"
                data-nb="<?= e((string) $eq['nb_vulns']) ?>"
                data-score="<?= e($score) ?>"
                data-gravite="<?= e($eq['gravite_max']) ?>"
                data-rang="<?= e((string) $rangs[$eq['gravite_max']]) ?>">
                <td><a href="equipement.php?id=<?= e((string) $eq['id']) ?>"><?= e($eq['nom']) ?></a></td>
                <td><?= e($eq['type']) ?></td>
                <td><?= e((string) $eq['nb_vulns']) ?></td>
                <td><?= e($score !== '' ? $score : '—') ?></td>
                <td><?= e($eq['gravite_max']) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<script src="js/risques.js"></script>

<?php require_once __DIR__ . '/inc/pied.php'; ?>