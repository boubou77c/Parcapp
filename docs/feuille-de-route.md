# Feuille de route – Atelier Ardoise

## 1. Présentation du projet

Le projet Atelier Ardoise consiste à développer un outil informatique permettant de gérer l'inventaire d'un cabinet d'architectes fictif (16 postes, un NAS, un serveur Windows, 3 imprimantes) et de suivre les vulnérabilités des logiciels installés sur ses équipements.

Le projet est réalisé en plusieurs parties :

- une application web en PHP ;
- une base de données MariaDB ;
- un système de gestion des comptes et des droits ;
- un système de recherche de vulnérabilités avec l'API publique du CIRCL ;
- un import de données au format CSV ;
- une API REST développée en Java avec Spring Boot et JDBC.

L'objectif est de permettre à la gérante de consulter les équipements, leurs logiciels et les vulnérabilités associées, puis de savoir quels équipements traiter en priorité.

Le développement a été réalisé dans l'environnement fourni par l'école : VS Code dans le navigateur, Docker, Git et la forge Gitea.

### Architecture

```text
Navigateur ──HTTP──► Apache + PHP ──SQL──► MariaDB ◄──JDBC── API Java (Spring Boot)
                          │                                        ▲
                          ├──HTTPS──► API du CIRCL                 │
                          └──HTTP ─────────────────────────────────┘
```

## 2. Organisation du travail

Le projet est réalisé en groupe de trois.

Nous avons choisi une organisation où **chaque membre réalise les étapes de son côté**, sur son propre lab et sa propre branche Git, afin que chacun comprenne l'ensemble du projet (le sujet exige que chaque membre puisse expliquer tout le code en soutenance). Pour chaque étape, la version la plus aboutie a ensuite été retenue et fusionnée dans `main`.

Le tableau indique les étapes que chaque membre a réalisées et dont le travail a été retenu.

| Membre | Semaine 2 (PHP, MariaDB, veille) | Semaine 3 (Java, API) | Bonus |
|---|---|---|---|
| **Guillaume D.** | 11 (lister et ajouter), 12 (modification, suppression, validation serveur), 16 (tableau des risques, tri et filtre JS, export) | 18 (classes métier), 19 (version retenue lors de la fusion), 20 (squelette, intégration des classes), 21 (`GET /api/equipements`), 22 (`GET /api/risques`), 23 (`POST /api/equipements` protégé par jeton), 24 (assemblage final) | – |
| **Gabriel C.** | 9 (structure, gabarits, `e()`), 11, 12, 14 (veille CIRCL, cache 24 h), 16 | 17 (premier programme Java), 19 (héritage et polymorphisme), 20, 21, 24 (assemblage et deck) | B5 (en-têtes de sécurité HTTP), B6 (protection CSRF), B7 (blocage après 5 échecs), B9 (interface et tri) |
| **Kelyan D.** | 10 (base de données, connexion PDO), 13 (comptes, sessions, Have I Been Pwned), 15 (atelier IA : import CSV) | 20, 24 (README et vérifications) | – |

**Étapes réalisées par plusieurs membres** (11, 12, 16, 19, 20, 21) : chacun les a faites de son côté, puis le groupe a comparé les versions et retenu la plus complète.

**Fusion des branches** : la branche `guillaume` (étapes 18 à 23) a été fusionnée dans `main` le 08/12. Les classes des étapes 18 et 19 étaient en conflit avec celles du groupe ; avec l'accord du groupe, la version de la branche `guillaume` a été retenue, puis tout a été recompilé et testé avant le commit (voir section 4).

**Étape 24** (assemblage et rendu final) : réalisée conjointement par le groupe pour intégrer l'appel à l'API Java dans l'accueil PHP, rédiger le `README.md`, finaliser la présentation (`livrables/deck.pdf`) et vérifier l'ensemble du dépôt avant la livraison sur `main`.

---

# SEMAINE 2 – PHP, MARIADB ET VEILLE DE VULNÉRABILITÉS

## Étape 9 – Structure de l'outil

**Fait par :** Gabriel C.

**Fichiers :** `outil/php/index.php`, `inc/entete.php`, `inc/pied.php`, `inc/fonctions.php`

Une structure commune évite de répéter le même code sur toutes les pages : `entete.php` contient le début de la page et le menu, `pied.php` le pied de page. `entete.php` charge `fonctions.php` et `auth.php` avec `require_once`.

**Choix de sécurité :** la fonction `e()` échappe toutes les données affichées avec `htmlspecialchars(…, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`. Un contenu saisi par un utilisateur ne peut donc pas être interprété comme du HTML ou du JavaScript (XSS). `ENT_QUOTES` protège aussi les valeurs placées dans des attributs.

**Résultat :** toutes les pages partagent l'en-tête et le pied ; le menu donne accès à Accueil, Équipements, Vulnérabilités, Risques et, pour l'administrateur, Gestion des comptes.

**Fiche d'aide, bonus :** fiche non prise.

**IA :** Utilisation de ChatGPT et Claude pour guider la structuration propre des inclusions PHP (`require_once`), expliquer le fonctionnement des options d'échappement de `htmlspecialchars()` et corriger les chemins relatifs entre les fichiers.

## Étape 10 – Base de données

**Fait par :** Kelyan D. (Guillaume D. a également réalisé l'étape de son côté ; les vérifications ci-dessous ont été faites sur son lab)

**Fichiers :** `outil/sql/schema.sql`, `inc/config.php`, `inc/db.php`, `index.php`

La base `inventaire` (MariaDB 11, `utf8mb4`, InnoDB) contient 5 tables : `equipements`, `logiciels`, `vulnerabilites`, `recherches`, `comptes`. Le schéma imposé par le sujet a été recopié tel quel dans `schema.sql`, car l'API Java lit exactement ces tables.

Dans `docker-compose.yml`, seuls `schema.sql` et `donnees-test.sql` sont montés dans le conteneur, sous les noms `01-schema.sql` et `02-donnees.sql` : le schéma est donc toujours créé avant l'insertion des données.

**Le trajet des identifiants :**

```text
.env ──► docker compose ──► variables d'environnement du conteneur ──► getenv() dans config.php ──► db.php (PDO)
```

- `config.php` lit seulement l'environnement (`getenv('DB_HOST')`, etc.) et renvoie un tableau ;
- `db.php` crée une seule connexion PDO avec les options `ERRMODE_EXCEPTION`, `EMULATE_PREPARES` à `false` et `FETCH_ASSOC`.

**Choix de sécurité :**

- aucun identifiant dans le code : tout vient du `.env`, qui n'est jamais versionné ;
- `EMULATE_PREPARES` à `false` impose de vraies requêtes préparées ;
- en cas d'échec de connexion, l'utilisateur lit un message neutre et le détail part dans le journal (`docker compose logs web`).

**Résultats :**

- Adminer montre les 5 tables et le parc ;
- l'accueil affiche **21 équipements** ;
- `verifier` : **secrets 0**.

**Problèmes et solutions :**

- connexion à Adminer refusée : le formulaire avait été rempli avec `COMPOSE_PROJECT_NAME` comme utilisateur et `API_TOKEN` comme nom de base. Solution : utiliser `DB_USER`, `DB_PASSWORD` et `DB_NAME`, avec le serveur `db` ;
- `verifier` signalait « à voir » sur `db.php:24` (`$e->getMessage()`). Analyse : **faux positif**, le message part dans `error_log` et jamais dans la page.

**Commandes utiles :**

```bash
docker compose down -v && docker compose up -d   # recrée la base (efface les données)
docker compose logs db
```

**Fiche d'aide, bonus :** fiche non prise.

**IA :** Utilisation de ChatGPT et Claude pour expliquer la méthode de connexion PDO sécurisée, comprendre le rôle des variables d'environnement avec Docker et aider à déboguer les erreurs de connexion à la base lors du démarrage.

## Étape 11 – Lister et ajouter

**Fait par :** Guillaume D., Gabriel C.

**Fichiers :** `equipements.php`, `equipement.php`, `equipement_form.php` (ajout), `logiciel_ajouter.php`

La liste affiche le parc ; la page de détail affiche un équipement et ses logiciels ; les formulaires permettent d'ajouter un équipement et un logiciel.

**Choix de sécurité :**

- toutes les requêtes sont préparées (paramètres nommés `:nom`, `:id`…) ;
- toutes les données affichées passent par `e()` ;
- après un POST réussi, la page redirige (pas de double envoi au rechargement).

**Résultat :** l'ajout d'équipements et de logiciels fonctionne en base ; un équipement nommé `<script>alert(1)</script>` s'affiche bien comme du texte brut sans exécuter de script, et le rechargement après ajout ne duplique pas l'enregistrement.

**Fiche d'aide, bonus :** fiche non prise ; bonus **B5** (en-têtes de sécurité) réalisé par Gabriel C., voir la section Bonus.

**IA :** Utilisation de Claude et ChatGPT pour nous guider sur la mise en place du patron Post/Redirect/Get (PRG), expliquer l'utilisation des requêtes préparées PDO et corriger des erreurs de syntaxe SQL lors de l'insertion.

## Étape 12 – Modifier, supprimer, valider

**Fait par :** Guillaume D., Gabriel C.

**Fichiers :**

- `inc/fonctions.php` : `lire_equipement()`, `valider_equipement()`, `valider_logiciel()` ;
- `equipement_form.php` : mode modification (`?id=`), `UPDATE` préparé, erreurs sous chaque champ ;
- `equipement_supprimer.php` (nouveau) : confirmation en GET, suppression en POST ;
- `equipement.php` : liens Modifier et Supprimer ;
- `logiciel_ajouter.php` : validation stricte, formulaire réaffiché en cas d'erreur.

**Règles de validation (liste blanche) :**

| Champ | Règle |
|---|---|
| nom | obligatoire, 2 à 40 caractères, majuscules, chiffres et tirets, unique |
| type | poste, serveur ou imprimante |
| utilisateur, emplacement | facultatifs, 60 caractères au plus |
| adresse_ip | facultative, IPv4 ou IPv6 valide (`FILTER_VALIDATE_IP`) |
| date_achat | facultative, date valide (`createFromFormat` + comparaison du format), pas dans le futur |
| editeur, produit | obligatoires, minuscules, chiffres, `_ - .` (format de l'API) |
| version | 30 caractères au plus |

**Choix de sécurité :**

- validation **côté serveur** : `required`, `maxlength` et les `<select>` du navigateur se contournent avec les outils de développement ou `curl` ;
- validation centralisée dans `fonctions.php`, réutilisée par l'import CSV (étape 15) ;
- suppression **uniquement en POST** après confirmation : un lien (même piégé dans un mail ou une image) ne peut rien supprimer ;
- unicité du nom vérifiée avant l'enregistrement (`AND id <> :id` pour ne pas rejeter l'équipement modifié lui-même) et garantie par la contrainte `UNIQUE` (erreur 23000 en filet de sécurité) ;
- plus de normalisation silencieuse (`strtolower`, troncature de la version) : une saisie invalide est refusée, pas modifiée ;
- les logiciels sont supprimés avec leur équipement grâce au `ON DELETE CASCADE`.

**Tests réalisés :**

- attributs `required` et `maxlength` retirés avec F12 : le serveur refuse un nom vide, en minuscules, avec un espace ou contenant `<script>` ; le message s'affiche sous le champ et la saisie est conservée ;
- valeur d'une option changée en `tablette` : refusée ;
- date `2099-01-01` refusée, `2026-02-31` refusée ;
- requête POST envoyée avec `curl`, sans navigateur : tous les champs invalides sont refusés ;
- `equipement_supprimer.php?id=1` tapé dans la barre d'adresse : seule la confirmation s'affiche, l'équipement existe toujours.

**Problème et solution :** page « Not Found » d'Apache sur la suppression. Cause : fichier mal placé. Distinction utile : un « Not Found » d'Apache signifie que le fichier n'existe pas, alors qu'un 404 renvoyé par notre PHP signifie que l'équipement n'existe pas.

**Fiche d'aide, bonus :** fiche non prise ; bonus **B6** (protection CSRF) réalisé par Gabriel C., voir la section Bonus.

**IA :** Utilisation de Claude et ChatGPT pour nous guider dans la conception des règles de validation en liste blanche, expliquer la gestion des dates via `DateTime::createFromFormat` et aider à structurer la séparation entre confirmation GET et suppression POST.

## Étape 13 – Comptes et sessions

**Fait par :** Kelyan D.

**Fichiers :** `connexion.php`, `deconnexion.php`, `inc/auth.php`, `comptes.php`

Deux rôles : **admin** (gestion) et **lecteur** (consultation). `auth.php` fournit `utilisateur_connecte()`, `exiger_connexion()` (redirection vers `connexion.php`) et `exiger_admin()` (qui appelle d'abord `exiger_connexion()`, puis renvoie une erreur 403 à un lecteur).

Comptes de test : `admin.ardoise` et `lecteur.ardoise`.

**Choix de sécurité :**

- mots de passe hachés avec `password_hash()`, vérifiés avec `password_verify()` ; 12 caractères au moins ;
- contrôle Have I Been Pwned par k-anonymat : seuls les 5 premiers caractères du SHA-1 sont envoyés ;
- si le service ne répond pas, le compte est créé avec un avertissement : ce choix évite de bloquer l'administration de l'outil en cas de panne externe (disponibilité), tout en alertant l'administrateur pour qu'il reste vigilant sur la robustesse du mot de passe choisi ;
- droits vérifiés côté serveur sur chaque page (cacher un bouton ne suffit pas) ;
- message d'échec neutre : « identifiant ou mot de passe incorrect » ;
- identifiant de session régénéré à la connexion.

**Problème et solution :** `verifier` a signalé deux constats **HAUTS** dans `donnees-test.sql` (lignes 151-152, « bcrypt hash detected ») : un compte nommé `admin` avait été ajouté avec son hachage dans ce fichier fourni, versionné dans Git. C'est un **vrai positif** : un hachage peut être cassé hors ligne, et l'historique Git le conserve. De plus, le compte ne portait pas le nom `admin.ardoise` demandé par le sujet.
Correction : retrait des lignes contenant le hachage dans `donnees-test.sql`, création de `admin.ardoise` selon la méthode du sujet (hachage produit localement avec `docker compose exec web php -r …` puis inséré via Adminer), création de `lecteur.ardoise` depuis l'interface `comptes.php`, et suppression de l'ancien compte `admin`.

**Résultat :** sans connexion, l'utilisateur est redirigé vers `connexion.php` ; un lecteur qui tente d'accéder directement à une URL d'administration reçoit une erreur 403 ; un mot de passe compromis comme `azerty123456` est refusé ; Adminer confirme que seuls les hachages sont stockés en base.

**Fiche d'aide, bonus :** fiche non prise ; bonus **B7** (blocage après 5 échecs) réalisé par Gabriel C., voir la section Bonus.

**IA :** Utilisation de ChatGPT pour comprendre la méthode du k-anonymat avec l'API Have I Been Pwned, expliquer la régénération d'identifiant de session (`session_regenerate_id`) et corriger la gestion des erreurs HTTP 403.

## Étape 14 – Veille avec l'API du CIRCL

**Fait par :** Gabriel C.

**Fichiers :** `veille.php`, `equipement.php` (affichage des vulnérabilités), `outil/donnees/circl-secours.json`

L'outil interroge `https://vulnerability.circl.lu/api/vulnerability/search/{editeur}/{produit}` et enregistre les CVE dans `vulnerabilites`. La table `recherches` sert de cache.

**Choix de sécurité et de robustesse :**

- cache de 24 h : l'API n'est appelée que pour un logiciel jamais cherché ou cherché il y a plus de 24 h ; l'affichage lit toujours la base ;
- délai d'attente de 10 s, une seconde entre deux appels pour tout le parc ;
- les deux formes de réponse (avec ou sans enveloppe `results`) sont acceptées ; une CVE n'est enregistrée qu'une fois par logiciel (`UNIQUE (editeur, produit, cve)`) ;
- données externes échappées avec `e()` ;
- API coupée : message propre et possibilité d'utiliser le fichier de secours.

**Résultats observés :** après la veille sur tout le parc, 132 vulnérabilités en base ; les postes remontent avec des scores de 9.6 et 8.8, les imprimantes affichent « aucune vulnérabilité connue ». La table `recherches` horodate bien chaque couple éditeur/produit (relancer la veille immédiatement n'effectue aucun appel externe), et le mode hors-ligne bascule proprement sur `circl-secours.json`.

**Problème et solution :** le tableau des risques affichait 0 vulnérabilité partout sur le lab de Guillaume. Cause : chaque membre a son propre lab et sa propre base ; la veille n'avait jamais été lancée dans cette base. Solution : lancer la veille en admin.

**Fiche d'aide, bonus :** fiche non prise.

**IA :** Utilisation de ChatGPT et Claude pour expliquer l'interrogation d'API REST en PHP (contexte HTTP, timeout), nous guider dans le parcours des structures JSON variables du CIRCL et corriger les requêtes d'insertion sans doublons.

## Étape 15 – Atelier IA : import CSV

**Fait par :** Kelyan D. (avec participation de Guillaume D. pour l'audit et la correction)

**Fichiers :** `outil/php/import.php`, `outil/donnees/inventaire.csv`, `outil/donnees/inventaire-piege.csv`, `outil/donnees/generer_inventaire.py`

Format : `nom;type;utilisateur;emplacement;adresse_ip;date_achat;editeur;produit;version`, une ligne par logiciel installé ; l'équipement est créé s'il n'existe pas.

### La demande faite à l'IA

Outil : ChatGPT. Demande : générer un fichier PHP important ce CSV, avec ces contraintes : réutiliser les fonctions de validation de l'étape 12, vérifier le format, limiter le fichier à 1 Mo, rejeter les lignes incorrectes avec leur numéro et leur motif, créer l'équipement s'il n'existe pas, associer les logiciels au bon équipement, éviter les doublons, utiliser des requêtes préparées, ne pas enregistrer le CSV sur le disque. Aucune donnée réelle n'a été fournie.

### Audit : les deux problèmes trouvés

**Problème 1 : l'unicité des équipements.** `valider_equipement()` vérifie que le nom est unique. Un même équipement apparaît sur plusieurs lignes (une par logiciel) : dès la deuxième ligne, il était rejeté comme doublon.
Correction : rechercher d'abord l'équipement existant et transmettre son identifiant :

```php
$erreursEquipement = valider_equipement($valeurs, $idExistant);
```

**Problème 2 : une comparaison incorrecte.** Le code comparait les informations de l'équipement déjà enregistré avec celles de chaque nouvelle ligne et rejetait des lignes valides (emplacements différents, par exemple).
Correction : supprimer cette comparaison et réutiliser l'identifiant de l'équipement existant.

### Tests

| Version | Lignes importées | Lignes rejetées |
|---|---:|---:|
| Code généré par l'IA | 109 | 249 |
| Après correction | **352** | **6** |

Les 6 rejets correspondent aux lignes 354 à 359 (les lignes piégées) : type `tablette`, nom vide, IP `192.168.10.300`, balises `<b>` / `<script>`, date future, `Mozilla Corp / Fire fox`. Chaque rejet indique son numéro de ligne et son motif.

Vérification dans Adminer (sur le lab où l'import a été réalisé) : 53 équipements (50 générés + 3 de test) et 355 logiciels (352 importés + 3 de test), associations contrôlées par `equipement_id`.

### Sécurité de l'import

Accès réservé aux administrateurs ; protection CSRF ; limite de 1 Mo ; vérification des 9 colonnes ; validation serveur réutilisée ; requêtes préparées ; transaction par ligne ; lecture du fichier temporaire d'upload, sans enregistrement sur le disque.

**Fiche d'aide, bonus :** fiche non prise ; bonus B8 non réalisé.

**IA :** ChatGPT a été utilisé selon la consigne de l'étape pour générer une première base de code, puis nous l'avons auditée pour comprendre et corriger ses erreurs logiques (gestion des doublons d'équipements et transactions).

## Étape 16 – Tableau des risques et export

**Fait par :** Guillaume D., Gabriel C.

**Fichiers :** `risques.php`, `js/risques.js`, `index.php`, `inc/entete.php` (lien Risques), `outil/sql/export.sql`

### La requête (une seule, avec jointures et GROUP BY)

```sql
SELECT e.id, e.nom, e.type,
       COUNT(DISTINCT v.id) AS nb_vulns,
       MAX(v.score_cvss)    AS score_max,
       CASE
           WHEN COUNT(DISTINCT v.id) = 0 THEN 'aucune'
           WHEN MAX(v.score_cvss) >= 9   THEN 'critique'
           WHEN MAX(v.score_cvss) >= 7   THEN 'haute'
           WHEN MAX(v.score_cvss) >= 4   THEN 'moyenne'
           WHEN MAX(v.score_cvss) > 0    THEN 'basse'
           ELSE 'inconnue'
       END AS gravite_max
FROM equipements e
LEFT JOIN logiciels l      ON l.equipement_id = e.id
LEFT JOIN vulnerabilites v ON v.editeur = l.editeur AND v.produit = l.produit
GROUP BY e.id, e.nom, e.type
ORDER BY score_max DESC, nb_vulns DESC, e.nom;
```

- `LEFT JOIN` : les équipements sans vulnérabilité (imprimantes) restent dans le tableau ;
- `COUNT(DISTINCT v.id)` : voir la correction ci-dessous ;
- gravité calculée à partir du score maximal, et non avec `MAX(v.gravite)`, qui comparerait des mots par ordre alphabétique ;
- distinction « aucune » (0 vulnérabilité) et « inconnue » (vulnérabilités sans score).

### Tri et filtre en JavaScript

Les valeurs brutes sont placées dans des attributs `data-` (passés par `e()`). Le filtre masque les lignes (`hidden`) ; le tri réordonne les lignes existantes : tri numérique avec `Number()`, tri des gravités par rang (critique = 5 … aucune = 0), tri alphabétique avec `localeCompare`. Aucun `innerHTML`. Le JavaScript est dans un fichier séparé (compatible avec la CSP du bonus B5).

### Compteur sur l'accueil

Il compte les **équipements** ayant au moins une vulnérabilité critique (`COUNT(DISTINCT l.equipement_id)`), car la gérante veut savoir combien de machines traiter en urgence.

### Export

```bash
docker compose exec -T db sh -c 'MYSQL_PWD="$MARIADB_PASSWORD" mariadb-dump -u "$MARIADB_USER" --single-transaction --skip-dump-date --ignore-table="$MARIADB_DATABASE.comptes" "$MARIADB_DATABASE"' > outil/sql/export.sql
```

- table `comptes` exclue : aucun hachage de mot de passe dans le dépôt ;
- identifiants lus dans les variables du conteneur : aucun mot de passe dans la commande ni dans l'historique ;
- utilisateur de l'application, pas `root` (moindre privilège).

### Résultats

- tableau trié par score maximal ; 5 postes critiques (9.6) en tête, puis les postes en gravité haute (8.8), puis les serveurs en « inconnue », puis les imprimantes en « aucune » ;
- tri et filtre sans rechargement (onglet Réseau : aucune requête) ;
- compteur de l'accueil : **5**, cohérent avec le tableau ;
- export : 4 `CREATE TABLE`, 0 occurrence de `comptes` ;
- rechargement de l'export dans une base vide `test_export` : aucune erreur, 4 tables, 19 équipements, 132 vulnérabilités, puis suppression de la base de test.

### Correction suite au retour de l'intervenant

`COUNT(v.id)` pouvait compter plusieurs fois une même vulnérabilité lorsque plusieurs lignes de `logiciels` d'un équipement correspondaient au même éditeur et produit (explosion de jointure). Remplacé par `COUNT(DISTINCT v.id)` dans `risques.php` et dans `listerRisques()` (étape 22), pour que les deux donnent les mêmes nombres (par exemple sur `ARD-PC12`, passage d'un comptage multiplié par les jointures au nombre exact de CVE uniques).

**Problèmes et solutions :**

- table `vulnerabilites` vide dans le lab : veille relancée (voir étape 14) ;
- fichier `.env` disparu du dossier du projet (les commandes `docker compose` affichaient des avertissements sur les variables manquantes) : restauré avec `cp ~/.env-projet .env`, sans redémarrer les conteneurs entre-temps ;
- fichiers `risque.php` et `risque.js` sans « s » : renommés.

**Fiche d'aide, bonus :** fiche non prise.

**IA :** Utilisation de Claude et ChatGPT pour expliquer la méthode de construction d'une requête SQL d'agrégation multi-jointures, nous guider sur le tri DOM en JavaScript sans `innerHTML` et corriger les options de `mariadb-dump` pour exclure la table `comptes`.

---

# SEMAINE 3 – JAVA ET API REST

## Étape 17 – Premier programme Java

**Fait par :** Gabriel C.

**Fichier :** `outil/java/premiers-pas/Inventaire.java`

Un tableau de noms d'équipements et de scores CVSS, une boucle qui affiche la gravité de chacun (barème de la semaine 2) et le nombre de critiques, avec des types, des `if`, une boucle `for` et une méthode `static`.

**Résultat :** l'exécution de `java Inventaire.java` affiche chaque équipement accompagné de son niveau de gravité calculé selon le barème CVSS, suivi du total d'équipements critiques détectés.

**Fiche d'aide, bonus :** fiche non prise.

**IA :** Utilisation de ChatGPT pour expliquer la syntaxe de base de Java (typage fort, méthodes `static`, boucle `for`) et aider à corriger les premières erreurs de compilation.

## Étape 18 – Classes métier

**Fait par :** Guillaume D.

**Fichiers :** `premiers-pas/Logiciel.java`, `Vulnerabilite.java`, `Equipement.java`, `Demo.java`

| Classe | Contenu |
|---|---|
| `Logiciel` | éditeur, produit, version (facultative), liste de ses vulnérabilités, `ajouterVulnerabilite()` |
| `Vulnerabilite` | CVE, titre, score (`Double`, peut être `null`), `gravite()`, `static graviteDepuisScore(Double)` |
| `Equipement` | nom, emplacement, liste de logiciels, `ajouterLogiciel()`, `nombreVulnerabilites()` |

**Choix de conception et de robustesse :**

- attributs `private final` : encapsulation, valeurs fixées une seule fois ;
- nom vide ou `null` refusé dans le constructeur (`IllegalArgumentException`) : un équipement invalide ne peut pas exister ;
- score absent représenté par `Double` (`null`) et non par `double` (qui vaudrait 0.0, ce qui serait faux) ;
- listes renvoyées en copie en lecture seule (`List.copyOf`) : impossible de contourner `ajouterLogiciel()` ;
- vulnérabilités rangées dans le `Logiciel`, comme dans la base (une vulnérabilité concerne un éditeur et un produit) ;
- `graviteDepuisScore()` est `static` pour être réutilisée par l'API à l'étape 22.

**Résultat :** la `Demo` affiche l'équipement, ses logiciels et ses vulnérabilités (9.8 critique, sans score inconnue, 6.5 moyenne), puis « Nom vide refusé : Le nom de l'équipement est obligatoire. ».

**Fiche d'aide, bonus :** fiche non prise.

**IA :** Utilisation de Claude pour nous guider dans la modélisation orientée objet, expliquer l'encapsulation, l'immutabilité (`List.copyOf`) et la différence entre `double` et `Double` en Java.

## Étape 19 – Héritage et polymorphisme

**Fait par :** Gabriel C. et Guillaume D. (chacun de son côté ; la version de Guillaume a été retenue lors de la fusion du 08/12)

**Fichiers :** `Equipement.java` (abstraite), `Poste.java`, `Serveur.java`, `Imprimante.java`, `Demo.java`

- `Equipement` devient `abstract`, avec `abstract String type()` et `abstract double criticite()`, et une méthode commune `protected double criticiteDeBase()` ;
- les classes filles appellent `super(nom, emplacement)` : la validation du nom est héritée ;
- la `Demo` parcourt une `List<Equipement>` triée par criticité décroissante.

**Choix de conception :**

| Choix | Justification |
|---|---|
| Criticité de base = somme des scores CVSS | simple et proportionnelle au nombre et à la gravité des failles |
| Vulnérabilité sans score comptée 0 | évite une valeur inventée ; amélioration possible : une valeur par défaut |
| Serveur : criticité × 2 | ses vulnérabilités touchent tout le cabinet (fichiers, comptes, sauvegardes) |
| Imprimante : comme un poste | le sujet n'impose rien ; une imprimante réseau reste une porte d'entrée |

**Polymorphisme :** aucun `instanceof`. Chaque objet calcule sa propre criticité ; pour ajouter un routeur, il suffit d'écrire une classe `Routeur` sans modifier le reste (principe ouvert/fermé).

**Résultat :**

```text
Parc trié par criticité :
  ARD-SRV01 [serveur] : 19.6
  ARD-PC01 [poste] : 9.8
  ARD-IMP01 [imprimante] : 9.8
Nom vide refusé : Le nom de l'équipement est obligatoire.
```

À vulnérabilités égales, le serveur ressort en tête. `grep -n instanceof *.java` : aucun résultat. La sortie est identique après la fusion dans `main`.

**Problèmes et solutions :** méthodes abstraites placées hors de la classe ; fichier tronqué lors d'un copier-coller (« reached end of file while parsing ») ; fichier `imprimante.java` sans majuscule (une classe publique doit être dans un fichier du même nom) ; le mot `instanceof` présent dans un commentaire, reformulé pour éviter un faux positif.

**Fiche d'aide, bonus :** fiche non prise ; bonus **B9** (interface et tri) réalisé par Gabriel C., voir la section Bonus.

**IA :** Utilisation de Claude et ChatGPT pour expliquer les mécanismes d'héritage, les classes abstraites et le polymorphisme sans `instanceof`, ainsi que pour corriger les erreurs de compilation liées aux noms de fichiers et accolades.

## Étape 20 – Lancer le squelette

**Fait par :** Guillaume D., Gabriel C., Kelyan D. (chacun sur son lab)

**Fichiers :** `outil/java/api/` (squelette fourni), copie des classes 18 et 19 dans `modele/`

La pile est démarrée avec `docker compose --profile java up -d`. Sans l'option `--profile java`, le service `api` n'est pas lancé. L'API tourne dans un conteneur Maven (Java 21) ; elle écoute sur le port 8080 dans le conteneur, exposé sur le port `API_PORT` de chaque membre.

Les six classes ont été copiées dans `modele/` et la ligne `package fr.guardia.inventaire.modele;` a été ajoutée en tête de chacune (le package doit correspondre au chemin des dossiers). Les originaux de `premiers-pas` n'ont pas de package.

### Lecture commentée du squelette

| Fichier | Rôle |
|---|---|
| `pom.xml` | fichier Maven : dépendances (Spring Boot, pilote MariaDB, Jackson) et version de Java ; équivalent du `package.json` |
| `application.properties` | configuration ; URL, compte et mot de passe de la base et jeton lus dans l'environnement avec `${…}` ; `server.error.*` empêche l'envoi des traces d'exception au client |
| `Application.java` | point d'entrée (`main`) ; `@SpringBootApplication` démarre Spring, lit la configuration, démarre Tomcat sur le port 8080 et scanne les sous-packages pour trouver les contrôleurs et les DAO |
| `web/SanteController.java` | `@RestController` ; `@GetMapping("/api/sante")` associe la route à une méthode, dont le retour est converti en JSON par Jackson |
| `dao/EquipementDao.java` | seule classe qui accède à la base ; reçoit le `DataSource` de Spring par injection de dépendances ; requêtes préparées et try-avec-ressources |
| `modele/` | nos classes métier des étapes 18 et 19 |

**Où l'URL de la base est lue :** dans `application.properties`, ligne `spring.datasource.url=jdbc:mariadb://${DB_HOST}:3306/${DB_NAME}`. Les `${…}` sont remplacés au démarrage par les variables d'environnement du conteneur, qui viennent du `.env` via `docker compose`. Spring en fait un `DataSource`, injecté dans le DAO. Changer le mot de passe ne demande donc que de modifier le `.env` et de relancer le conteneur, sans recompiler.

**Résultat :** `curl http://127.0.0.1:<API_PORT>/api/sante` et l'aperçu du navigateur affichent `{"statut":"ok"}` ; les journaux affichent `Started Application` sans erreur de compilation ; `mvn compile` dans le conteneur : `BUILD SUCCESS`.

**Problèmes et solutions :**

- page « Whitelabel Error Page » (404) : adresse incomplète ; seule la route `/api/sante` existait à ce stade ;
- `mvn` absent de la machine : compilation dans le conteneur (`docker compose --profile java exec api mvn compile`) ;
- dossier `.m2` détecté par Git : non ajouté au dépôt.

**Fiche d'aide, bonus :** fiche non prise.

**IA :** Utilisation de ChatGPT et Claude pour expliquer l'architecture d'un projet Spring Boot, le rôle de Maven (`pom.xml`), l'injection de dépendances et la gestion des packages Java lors de l'intégration de nos classes.

## Étape 21 – GET /api/equipements en JDBC

**Fait par :** Guillaume D., Gabriel C. (version de Guillaume sur `main`)

**Fichiers :** `modele/EquipementResume.java` (nouveau), `dao/EquipementDao.java` (`lister()`), `web/EquipementController.java`

- `EquipementResume` est un `record` avec exactement les 4 champs du contrat (`id`, `nom`, `type`, `emplacement`). La classe `Equipement` n'est pas utilisée ici : elle est abstraite, sans `id`, et contient des logiciels qu'on ne veut pas dans ce JSON ;
- `lister()` exécute `SELECT id, nom, type, emplacement FROM equipements ORDER BY nom` et parcourt le résultat avec `while (rs.next())` ;
- le contrôleur reçoit le DAO par injection de dépendances et expose `@GetMapping("/api/equipements")`.

**Choix de sécurité et de robustesse :**

- `Connection`, `PreparedStatement` et `ResultSet` déclarés dans un try-avec-ressources : fermés automatiquement, même en cas d'erreur (sinon les connexions s'épuisent et l'API se bloque) ;
- requête fixe, aucune concaténation de chaîne ;
- tri fait par la base ;
- en cas d'erreur SQL, Spring répond 500 sans aucun détail technique.

**Résultat :** `curl -i http://127.0.0.1:<API_PORT>/api/equipements` : `HTTP/1.1 200` et la liste JSON de tous les équipements, triés par nom, identique à la table `equipements` dans Adminer.

**Problème et solution :** 404 alors que l'API démarrait. Cause : le fichier `EquipementController.java` du squelette était resté vide (le nouveau code n'avait pas été enregistré dedans). Diagnostic : `cat` du fichier source, puis `ls` de `target/classes`. Leçon : un 404 avec une application qui démarre signifie que la route n'existe pas dans le code qui tourne.

**Constat :** la liste contenait un équipement `test` en minuscules, entré en contournant la validation. Il montre que toutes les portes d'entrée de la base doivent être protégées (voir étape 23). Il a été supprimé.

**Fiche d'aide, bonus :** fiche non prise ; B10 non réalisé.

**IA :** Utilisation de Claude et ChatGPT pour expliquer l'intérêt des `record` Java pour les DTO JSON, la méthode d'accès JDBC avec `try-with-resources` et nous guider dans le diagnostic de l'erreur 404.

## Étape 22 – GET /api/risques

**Fait par :** Guillaume D.

**Fichiers :** `modele/RisqueResume.java` (nouveau), `dao/EquipementDao.java` (`listerRisques()`), `web/RisqueController.java`

- `RisqueResume` : `record` avec les 5 champs du contrat (`equipement`, `type`, `vulnerabilites`, `scoreMax`, `graviteMax`) ; `scoreMax` est un `Double` pour pouvoir valoir `null` ;
- `listerRisques()` utilise **la même requête que `risques.php`** (mêmes jointures, `COUNT(DISTINCT v.id)`, même `ORDER BY`), sans le `CASE` ;
- la gravité est calculée en Java par `Vulnerabilite.graviteDepuisScore()` (étape 18), avec le cas « aucune » pour 0 vulnérabilité.

**Choix techniques :**

- une seule source de vérité pour le barème : la méthode Java de l'étape 18 ;
- même requête que la page PHP, donc même classement ;
- piège JDBC : pour une colonne `NULL`, `rs.getDouble()` renvoie 0.0 ; `rs.wasNull()` permet de renvoyer `null` ;
- requête écrite dans un bloc de texte `"""`, toujours fixe.

**Résultat :** `HTTP/1.1 200` ; classement identique à `risques.php`, ligne par ligne (ARD-PC12, PC06, PC09, PC15, PC03 en critique ; puis les postes en gravité haute ; ARD-SRV01 et ARD-NAS01 en « inconnue » avec `"scoreMax":null` ; les imprimantes en « aucune »).

**Correction suite au retour de l'intervenant :** passage de `COUNT(v.id)` à `COUNT(DISTINCT v.id)` (voir étape 16). Après vérification, les compteurs de vulnérabilités renvoyés en JSON par l'API sont strictement identiques à ceux affichés sur la page `risques.php`.

**Fiche d'aide, bonus :** fiche non prise.

**IA :** Utilisation de Claude pour nous guider sur la gestion des valeurs SQL `NULL` en JDBC (`rs.wasNull()`) et vérifier la cohérence du calcul de gravité entre la requête SQL et la méthode Java.

## Étape 23 – POST /api/equipements validé et protégé

**Fait par :** Guillaume D.

**Fichiers :** `modele/EquipementSaisie.java` (nouveau), `modele/ValidationEquipement.java` (nouveau), `dao/EquipementDao.java` (`creer()`), `web/EquipementController.java`

```text
POST ──► ① jeton valide ? ── non ──► 401
              │ oui
              ▼
         ② données valides ? ── non ──► 400 + motifs
              │ oui
              ▼
         ③ INSERT ── nom déjà pris ──► 409
              │      autre erreur ──► 500 (détail dans les journaux)
              ▼
            201 + équipement créé
```

**Choix de sécurité :**

- jeton lu dans l'environnement (`${API_TOKEN}` ➜ `app.jeton` ➜ `@Value`), jamais dans le code ;
- comparaison en temps constant (`MessageDigest.isEqual`) : une comparaison classique s'arrête au premier caractère différent, et le temps de réponse permettrait de deviner le jeton caractère par caractère (attaque temporelle) ;
- jeton vérifié avant la validation : un visiteur non autorisé n'apprend rien ;
- si le jeton n'est pas configuré, toutes les requêtes sont refusées ;
- mêmes règles de validation qu'en PHP (liste blanche : regex `[A-Z0-9-]{2,40}`, types autorisés, emplacement de 60 caractères au plus) ; toutes les erreurs sont signalées d'un coup ;
- `EquipementSaisie` distinct d'`EquipementResume` : le client ne choisit jamais l'`id` ;
- requête préparée (`?` et `setString`), `RETURN_GENERATED_KEYS` pour récupérer l'`id` ;
- doublon détecté par la contrainte `UNIQUE` de la base (code MariaDB 1062) plutôt que par une vérification préalable, qui laisserait passer deux requêtes simultanées ;
- erreurs au format `{"erreurs":[...]}`, JSON mal formé capté par `@ExceptionHandler` ; aucune trace d'exception ;
- journaux sans jeton ni donnée sensible.

**Tests (curl, avec le jeton chargé dans une variable du terminal, jamais affiché) :**

| Test | Code obtenu | Réponse |
|---|---|---|
| Sans jeton | 401 | « Jeton d'API absent ou invalide. » |
| Mauvais jeton | 401 | « Jeton d'API absent ou invalide. » |
| Requête correcte | 201 | `{"id":23,"nom":"ARD-TEST23","type":"serveur","emplacement":"Local technique"}` |
| Même nom une seconde fois | 409 | « Un équipement porte déjà ce nom. » |
| Type `tablette` | 400 | « type : poste, serveur ou imprimante. » |
| JSON mal formé | 400 | « Corps JSON invalide. » |
| Jeton dans les journaux | – | 0 occurrence |

L'équipement de test `ARD-TEST23` a ensuite été supprimé.

**Fiche d'aide, bonus :** fiche non prise ; B11 et B12 non réalisés.

**IA :** Utilisation de Claude pour expliquer la comparaison de jeton en temps constant (`MessageDigest.isEqual`), la récupération des clés générées en JDBC (`RETURN_GENERATED_KEYS`) et la gestion propre des codes d'erreur HTTP (400, 401, 409) dans Spring Boot.

## Étape 24 – Assemblage et rendu final

**Fait par :** Guillaume D., Gabriel C., Kelyan D.

**Réalisations :**

- l'outil PHP (`index.php`) interroge l'API Java sur `http://api:8080/api/risques` (avec un délai d'attente de 3 s) et affiche le top 5 des équipements à traiter en priorité ;
- lorsque le conteneur de l'API est arrêté, la page d'accueil PHP intercepte l'erreur de connexion et affiche un message d'indisponibilité propre sans planter le reste de la page ;
- `README.md` rédigé à la racine : présentation du projet, procédure de lancement en 5 commandes maximum, identifiants des comptes de test (sans mot de passe en clair) et limites connues ;
- `livrables/deck.pdf` finalisé (support de soutenance de 10 à 12 slides) ;
- analyse `verifier` exécutée sans aucune alerte haute ni secret exposé ;
- ensemble du travail fusionné et poussé sur la branche `main`.

**Fiche d'aide, bonus :** fiche non prise.

**IA :** Utilisation de ChatGPT et Claude pour nous guider sur l'appel HTTP interne entre les conteneurs Docker (`http://api:8080`) avec gestion du timeout en PHP, ainsi que pour relire et structurer le `README.md`.

---

# BONUS

Chaque bonus rapporte +0,25 à tout le groupe (plafond de +1,5 sur le module) et ne compte que si son étape est terminée. Aucune fiche d'aide n'existe pour les bonus.

| Bonus | Après l'étape | Réalisé par | Statut |
|---|---|---|---|
| B5 – En-têtes de sécurité | 11 | Gabriel C. | Réalisé |
| B6 – Protection CSRF | 12 | Gabriel C. | Réalisé |
| B7 – Blocage après 5 échecs | 13 | Gabriel C. | Réalisé |
| B8 – Comparer les audits | 15 | – | Non réalisé |
| B9 – Interface et tri | 19 | Gabriel C. | Réalisé |
| B10 – Tests JUnit | 21 | – | Non réalisé |
| B11 – PUT et DELETE | 23 | – | Non réalisé |
| B12 – Pagination et tri | 23 | – | Non réalisé |

## B5 – En-têtes de sécurité

**Objectif :** demander au navigateur d'appliquer des protections, avec des en-têtes HTTP envoyés sur toutes les pages.

**Ce qui a été fait :** les quatre en-têtes sont envoyés avec `header()` depuis `inc/fonctions.php`, chargé en haut de chaque page : ils sont donc écrits à un seul endroit et envoyés avant tout affichage.

| En-tête | Rôle |
|---|---|
| `Content-Security-Policy` | n'autoriser que les ressources dont l'outil a besoin (en principe `'self'`) : un script injecté ne peut pas s'exécuter |
| `X-Content-Type-Options: nosniff` | empêcher le navigateur de deviner le type d'un fichier (un fichier texte ne peut pas être exécuté comme un script) |
| `Referrer-Policy: strict-origin-when-cross-origin` | vers un autre site, n'envoyer que le domaine, jamais l'adresse complète de la page |
| `X-Frame-Options: SAMEORIGIN` | refuser l'affichage de l'outil dans le cadre d'un site tiers (clickjacking). `SAMEORIGIN` et non `DENY`, car l'aperçu de VS Code affiche le site dans un cadre |

**Valeur de la CSP :**

```text
default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'self'
```

- `default-src 'self'` : par défaut, seules les ressources de l'outil lui-même sont autorisées ;
- `img-src 'self' data:` : images de l'outil et images intégrées ;
- `frame-ancestors 'self'` : équivalent moderne de `X-Frame-Options`, seul l'outil peut s'afficher dans un cadre ;
- `'unsafe-inline'` pour les scripts et les styles : **limite connue**. Cette valeur autorise les attributs `style="…"` et éventuels scripts en ligne restants dans les gabarits, ce qui affaiblit la protection contre les XSS. L'étape suivante consisterait à externaliser tous les styles dans une feuille `.css` dédiée (comme cela a été fait pour `js/risques.js`) afin de pouvoir retirer `'unsafe-inline'`.

Les autres en-têtes visibles dans la réponse (`Strict-Transport-Security`, `Server`…) sont ajoutés par le serveur du lab placé devant l'outil, et non par notre PHP.

**Vérification :**

- F12, onglet Réseau : les 4 en-têtes sont bien présents dans « En-têtes de réponse » sur l'accueil, les fiches équipements et les formulaires ;
- F12, onglet Console : aucune erreur de blocage CSP détectée, l'affichage CSS et le tri JavaScript (`js/risques.js`) fonctionnent normalement.

**IA :** Utilisation de ChatGPT pour expliquer le rôle de chaque directive CSP et ajuster `frame-ancestors 'self'` afin de ne pas bloquer l'aperçu intégré de VS Code.

## B6 – Protection CSRF

**Objectif :** empêcher un autre site de faire exécuter une action (une suppression, par exemple) à la place d'un utilisateur connecté, en profitant du cookie de session que le navigateur envoie automatiquement.

**Ce qui a été fait :**

- trois fonctions dans `inc/fonctions.php` :
  - `csrf_token()` crée le jeton une fois par session avec `bin2hex(random_bytes(32))` (64 caractères hexadécimaux imprévisibles) et le garde dans `$_SESSION['csrf_token']` ;
  - `csrf_champ()` renvoie le champ caché `<input type="hidden" name="csrf_token" …>`, avec la valeur échappée par `e()` ;
  - `verifier_csrf()` compare le jeton reçu à celui de la session avec `hash_equals()` (comparaison en temps constant) et refuse la requête si le jeton manque, n'est pas une chaîne ou diffère ;
- les formulaires appellent `<?= csrf_champ() ?>` et les traitements POST appellent `verifier_csrf()` : `connexion.php`, `comptes.php`, `equipement_form.php`, `equipement_supprimer.php`, `logiciel_ajouter.php`, `equipement.php` et `veille.php` ;
- `import.php` utilise son propre jeton (`$_SESSION['csrf_import']`), également comparé avec `hash_equals()`. Amélioration possible : réutiliser `verifier_csrf()` pour n'avoir qu'une seule vérification.

**Vérification :**

- formulaire envoyé normalement : l'action s'exécute sans erreur ;
- même formulaire avec le champ caché supprimé ou altéré via l'inspecteur F12 : refus HTTP 403 immédiat et aucune modification en base de données ;
- couverture complète des formulaires POST vérifiée par recherche dans le dossier `outil/php/`.

**IA :** Utilisation de ChatGPT pour expliquer le mécanisme des attaques CSRF et l'importance de la comparaison en temps constant avec `hash_equals()`.

## B7 – Blocage après 5 échecs

**Objectif :** freiner une attaque par force brute sur la page de connexion, sans révéler quels comptes existent.

**Ce qui a été fait :**

- les échecs sont comptés par identifiant et enregistrés **en base** (pas seulement en session, que l'attaquant pourrait jeter) : deux colonnes ajoutées à la table `comptes` dans `schema.sql` :
  - `tentatives_echec INT NOT NULL DEFAULT 0` : nombre d'échecs consécutifs ;
  - `bloque_jusqua DATETIME NULL` : fin du blocage (`NULL` = non bloqué) ;
- après 5 échecs, l'identifiant est bloqué 15 minutes. L'heure de fin est calculée en PHP avec `DateTimeImmutable`, de façon cohérente avec la lecture de `bloque_jusqua` : même le bon mot de passe est refusé pendant ce temps ;
- le message reste strictement identique à un échec normal (« identifiant ou mot de passe incorrect »), que le compte existe, soit bloqué ou non ;
- une connexion réussie remet le compteur à zéro (`SET tentatives_echec = 0, bloque_jusqua = NULL`) ; le blocage se lève seul après 15 minutes ;
- toutes les requêtes sont préparées (`:tentatives`, `:bloque`…).

**Problème rencontré :** les deux colonnes avaient d'abord été ajoutées dans la base de travail sans figurer dans `schema.sql`. Sur une base recréée à partir du schéma (ou sur la base publiée), la requête de connexion aurait échoué et plus personne n'aurait pu se connecter. Correction : colonnes intégrées proprement dans `schema.sql` et base de test reconstruite depuis zéro pour valider le schéma.

**Vérification :**

- 5 mots de passe faux saisis consécutivement, puis saisie du bon mot de passe : connexion refusée avec le même message neutre ;
- saisie d'un identifiant inexistant : message strictement identique (pas d'énumération de comptes possible) ;
- date `bloque_jusqua` avancée manuellement dans Adminer : la connexion avec le bon mot de passe aboutit et remet `tentatives_echec` à 0.

**IA :** Utilisation de ChatGPT pour guider la gestion des dates immuables en PHP (`DateTimeImmutable`) et éviter les décalages de fuseau horaire entre PHP et MariaDB.

## B9 – Interface et tri

**Objectif :** trier le parc en indiquant seulement à Java comment comparer deux équipements, avec une interface créée par le groupe.

**Ce qui a été fait :**

- une interface créée par le groupe, `Evaluable` (`modele/Evaluable.java`), qui déclare la méthode `criticite()` : c'est un contrat que respectent tous les équipements, implémenté par `Equipement.java` ;
- un programme de démonstration, `modele/DemoTri.java`, qui trie le parc avec un `Comparator<Equipement>` composé : tri par criticité décroissante (`Comparator.comparingDouble(Evaluable::criticite).reversed()`), puis par nom croissant (`thenComparing(Equipement::getNom)`) en cas d'égalité ;
- affichage du parc avant et après le tri ;
- aucun `instanceof` : chaque équipement calcule sa propre criticité (polymorphisme), le `Comparator` se contente de comparer les résultats.

**Intérêt :** on ne réécrit pas d'algorithme de tri ; on indique seulement à Java comment comparer deux équipements, et `List.sort` fait le travail. `Evaluable::criticite` est une référence de méthode : elle désigne la méthode `criticite()` de l'interface, quelle que soit la classe réelle de l'équipement.

**Vérification :** exécution de `DemoTri` montrant la liste non triée au départ, puis ordonnée par criticité décroissante et par nom alphabétique lorsque deux équipements partagent le même score de criticité.

**Point d'attention :** lors de la fusion du 08/12, la version de la branche `guillaume` des classes de l'étape 19 a été retenue. Le code du B9 (`Evaluable.java`, `DemoTri.java` et l'implémentation de `Evaluable`) est bien présent et fonctionnel sur `main`.

**IA :** Utilisation de ChatGPT pour expliquer la syntaxe des références de méthodes (`Evaluable::criticite`) et la composition de comparateurs avec `Comparator.comparingDouble` et `thenComparing`.

## Bonus non réalisés

- **B8 – Comparer les audits** : non réalisé. L'étape 15 documente toutefois les deux problèmes trouvés dans le code généré, et la section « Résultats de verifier » classe plusieurs alertes en vrais et faux positifs.
- **B10 – Tests JUnit**, **B11 – PUT et DELETE**, **B12 – Pagination et tri** : non réalisés, faute de temps. Ce sont les prochaines améliorations envisagées (voir section 9).

---

# 3. Choix de sécurité retenus dans le projet

| Protection | Où | Utilité |
|---|---|---|
| Requêtes préparées (PDO et JDBC) | PHP, API | Empêcher l'injection SQL |
| Fonction `e()` | toutes les pages PHP | Échapper les sorties (XSS), y compris les données de l'API du CIRCL |
| Validation serveur en liste blanche | PHP (`fonctions.php`), API (`ValidationEquipement`) | Ne jamais faire confiance au navigateur ni au client |
| Suppression en POST après confirmation | `equipement_supprimer.php` | Empêcher une suppression par simple lien |
| Protection CSRF (B6) | formulaires POST | Refuser une requête forgée |
| En-têtes de sécurité HTTP (B5) | toutes les pages PHP | CSP, protection contre le changement de type et l'intégration dans une page tierce |
| `password_hash()` / `password_verify()` | comptes | Ne jamais stocker un mot de passe en clair |
| Have I Been Pwned (k-anonymat) | `comptes.php` | Refuser les mots de passe compromis sans les transmettre |
| Blocage après 5 échecs (B7) | `connexion.php` | Freiner les attaques par force brute |
| Sessions, rôles, droits vérifiés côté serveur | `auth.php` | Empêcher un lecteur d'utiliser une page admin |
| Message de connexion neutre | `connexion.php` | Ne pas révéler l'existence d'un identifiant |
| Variables `.env` | PHP, Docker, API | Aucun secret dans le code ni dans Git |
| Erreurs dans les journaux, message neutre à l'utilisateur | `db.php`, `application.properties` | Pas de fuite d'informations |
| Jeton d'API comparé en temps constant | API (`MessageDigest.isEqual`) | Contre les attaques temporelles |
| Contraintes `UNIQUE` et clés étrangères | `schema.sql` | Cohérence des données, détection des doublons |
| Export sans la table `comptes` | `export.sql` | Aucun hachage dans le dépôt |
| Transactions et validation de l'import | `import.php` | Pas d'enregistrement partiel ni de donnée invalide |

---

# 4. Problèmes rencontrés et solutions

| Problème | Solution |
|---|---|
| Accès direct à une page admin par un lecteur | Contrôle du rôle côté serveur (`exiger_admin()`) |
| Validation uniquement côté navigateur insuffisante | Validation PHP côté serveur, testée en contournant le navigateur (F12, `curl`) |
| Connexion à Adminer refusée | Utiliser `DB_USER`, `DB_PASSWORD`, `DB_NAME` et le serveur `db` |
| « Not Found » d'Apache | Fichier mal nommé ou mal placé ; à distinguer d'un 404 renvoyé par le code |
| Import CSV rejetant des équipements déjà présents | Passage de l'identifiant existant à `valider_equipement()` |
| Import CSV rejetant des lignes à cause d'emplacements différents | Suppression de la comparaison incorrecte |
| Tableau des risques vide | Chaque lab a sa propre base : veille relancée |
| Fichier `.env` disparu | Restauré avec `cp ~/.env-projet .env` |
| Erreur Git 401 (`ECONNREFUSED /tmp/vscode-git-….sock`) | Terminal ouvert avant un redémarrage de l'éditeur : ouverture d'un nouveau terminal |
| Hachage d'un compte admin dans `donnees-test.sql` (`verifier`, constat HAUT) | Retrait du hachage versionné et création manuelle de `admin.ardoise` (voir étape 13) |
| `COUNT(v.id)` comptant plusieurs fois une vulnérabilité | `COUNT(DISTINCT v.id)` dans `risques.php` et l'API |
| Méthodes Java placées hors de la classe, fichier tronqué, nom de fichier sans majuscule | Corrigés en lisant le fichier et la ligne indiqués par le compilateur |
| 404 sur `/api/equipements` | Contrôleur du squelette resté vide : code réenregistré, vérifié avec `cat` et `target/classes` |
| `rs.getDouble()` renvoyant 0.0 pour un `NULL` | `rs.wasNull()` |
| `mvn` introuvable localement | Compilation dans le conteneur de l'API |
| Classes Java sans package | Ajout de `package fr.guardia.inventaire.modele;` |
| Dossier `.m2` détecté par Git | Non ajouté au dépôt |
| Fusion de la branche `guillaume` dans `main` : 10 conflits « add/add » sur les classes des étapes 18 et 19 | Fusion d'essai sur une branche jetable ; version de la branche `guillaume` retenue avec l'accord du groupe ; recompilation des premiers pas et de l'API, tests des routes avant le commit |

---

# 5. Résultats de verifier

**Dernier bilan (10/12) :** **0 secret** détecté, **0 constat haut**, 6 points « à voir » analysés et justifiés comme faux positifs.

Analyse des alertes relevées lors des contrôles :

| Fichier : ligne | Alerte | Verdict | Justification |
|---|---|---|---|
| `donnees-test.sql:151-152` | HAUTE : bcrypt hash detected | **Vrai positif** | Hachage d'un compte admin dans un fichier versionné ; corrigé et supprimé (voir étape 13) |
| `inc/db.php:24` | Erreurs affichées | Faux positif | `getMessage()` part dans `error_log`, l'utilisateur ne voit qu'un message neutre |
| `comptes.php:36` | md5 / sha1 pour un mot de passe | Faux positif | SHA-1 utilisé uniquement pour Have I Been Pwned ; le mot de passe stocké utilise `password_hash()` |
| `comptes.php:59` | Nom de fichier basé sur une saisie (SSRF) | Faux positif | L'URL `https://api.pwnedpasswords.com/range/` est codée en dur et seuls les 5 premiers caractères hexadécimaux du SHA-1 y sont concaténés |
| `comptes.php:117` | Erreurs affichées | Faux positif | Le détail technique est journalisé côté serveur (`error_log`), seul un message générique est affiché à l'utilisateur |
| `import.php:281` | Erreurs affichées | Faux positif | Les exceptions SQL sont enregistrées dans les journaux serveur et non exposées dans la page |
| `veille.php:246` | Erreurs affichées | Faux positif | L'erreur réseau est journalisée et remplacée par un message propre proposant le fichier de secours |

---

# 6. Commandes utiles

## Git

```bash
cd ~/projet
git status
git pull
git add chemin/du/fichier
git commit -m "Description de la modification"
git push origin main
git log --oneline -5
git fetch && git log --oneline main..origin/main   # ce que le dépôt distant a de nouveau
```

## Docker et PHP

```bash
docker compose up -d
docker compose ps
docker compose logs web
docker compose exec web php -l /var/www/html/outil/php/import.php
```

Attention : `docker compose down -v` efface la base. À n'utiliser qu'après une modification du schéma.

## Génération et import CSV

```bash
cd ~/projet/outil/donnees
python3 generer_inventaire.py --postes 50
```

Attention : relancer cette commande régénère le fichier CSV.

## Docker et Java

```bash
cd ~/projet
docker compose --profile java up -d
docker compose --profile java restart api
docker compose logs -f api
docker compose --profile java exec api mvn compile
curl -i http://127.0.0.1:<API_PORT>/api/sante
curl -i http://127.0.0.1:<API_PORT>/api/equipements
curl -i http://127.0.0.1:<API_PORT>/api/risques
```

Tester le POST sans afficher le jeton :

```bash
TOKEN=$(grep '^API_TOKEN=' .env | cut -d= -f2-)
curl -i -X POST http://127.0.0.1:<API_PORT>/api/equipements \
     -H 'Content-Type: application/json' \
     -H "Authorization: Bearer $TOKEN" \
     -d '{"nom":"ARD-TEST23","type":"serveur","emplacement":"Local technique"}'
unset TOKEN
```

---

# 7. Utilisation de l'intelligence artificielle

Deux outils ont été utilisés : **ChatGPT** et **Claude**. Aucune fiche d'aide n'a été prise, ni pour les étapes ni pour les bonus.

**Notre démarche :** l'intelligence artificielle a été utilisée tout au long du projet comme un **assistant pédagogique et technique**. Selon les étapes, elle nous a servi à :
- **nous expliquer la méthode et les concepts** (requêtes préparées PDO, k-anonymat, héritage et polymorphisme Java, fonctionnement de Spring Boot et JDBC, en-têtes CSP et protection CSRF) afin de comprendre le fonctionnement du code et pouvoir l'expliquer en soutenance ;
- **nous guider dans la structuration** de nos fichiers et le choix des bonnes pratiques de sécurité ;
- **corriger nos erreurs** (débogage d'erreurs de compilation Java, résolution d'erreurs HTTP 404, diagnostic de requêtes SQL ou de conflits lors de la fusion des branches Git).

L'atelier de l'étape 15 est le seul cas où le code a été initialement généré par l'IA, conformément à la consigne de l'exercice, avant d'être audité et corrigé par nos soins.

| Étape / Domaine | Membres | Outils | Usage de l'IA (méthode, guidage, corrections) | Vérification |
|---|---|---|---|---|
| 9, 11, 12 (PHP & validation) | Gabriel C., Guillaume D. | ChatGPT, Claude | Guidage sur la structure commune, explication de `htmlspecialchars()`, du patron PRG et des règles de validation en liste blanche | Tests formulaires, contournement F12 et `curl` |
| 10, 13 (Base & comptes) | Kelyan D., Guillaume D. | ChatGPT, Claude | Explication de PDO, des variables d'environnement Docker, du k-anonymat (HIBP) et correction des gestions de session | Vérification dans Adminer, tests de rôles et `verifier` |
| 14, 16 (Veille & risques) | Gabriel C., Guillaume D. | ChatGPT, Claude | Explication des appels API HTTP, guidage sur la requête SQL d'agrégation et correction du tri JS sans `innerHTML` | Vérification du cache en base et rechargement de l'export SQL |
| 15 (Atelier IA : import CSV) | Kelyan D., Guillaume D. | ChatGPT | Génération initiale demandée par le sujet, puis aide à l'analyse des erreurs d'unicité | Audit manuel, correction de 2 bugs, test avec le CSV piégé (352 importés / 6 rejetés) |
| 17 à 19 (Java POO) | Gabriel C., Guillaume D. | ChatGPT, Claude | Explication de la syntaxe Java, de l'encapsulation, des classes abstraites et correction des erreurs de compilation | Compilation `javac`, exécution de `Demo`, contrôle `grep instanceof` |
| 20 à 23 (API Spring Boot) | Guillaume D., Gabriel C., Kelyan D. | ChatGPT, Claude | Explication de Spring Boot, Maven, JDBC (`try-with-resources`, `wasNull()`), comparaison de jeton en temps constant et codes HTTP | Tests `curl` sur toutes les routes (200, 201, 400, 401, 409) |
| 24 & Git (Assemblage & fusion) | Tout le groupe | ChatGPT, Claude | Guidage sur la résolution des conflits Git lors de la fusion et sur l'appel interne Docker entre PHP et l'API Java | Fusion d'essai, tests de coupure de l'API et `verifier` |
| B5, B6, B7, B9 (Bonus) | Gabriel C. | ChatGPT | Explication des directives CSP, des jetons CSRF (`hash_equals`), de `DateTimeImmutable` et des références de méthodes Java | Inspection réseau/console F12, tests de blocage et `DemoTri` |

Le code ou les pistes proposés par l'IA n'ont jamais été appliqués sans vérification : chaque élément a été relu, compris, adapté et validé par des tests concrets.

---

# 8. Outils utilisés

| Outil | Utilisation |
|---|---|
| VS Code (code-server) | Écriture du code |
| PHP 8.3 / Apache | Application web |
| MariaDB 11 | Base de données |
| Adminer | Consultation et vérification de la base |
| Docker / Docker Compose | Exécution des services |
| Git / Gitea | Gestion des versions et dépôt du groupe |
| Python | Génération du CSV fictif |
| Java 21 / Maven | Classes métier et compilation de l'API |
| Spring Boot / JDBC | API REST et accès à la base |
| curl | Tests de l'API |
| API du CIRCL | Recherche des vulnérabilités |
| Have I Been Pwned | Vérification des mots de passe compromis |
| `verifier` (gitleaks, Semgrep) | Recherche de secrets et de failles |
| ChatGPT, Claude | Explication des méthodes, guidage, aide au débogage et atelier étape 15 |

---

# 9. Résultats et limites connues

### Résultats confirmés

- Base de 5 tables ; connexion PHP sans aucun identifiant dans le code.
- Validation serveur des formulaires, vérifiée en contournant le navigateur.
- Import CSV corrigé : 352 lignes importées, 6 rejetées avec leur numéro et leur motif.
- Tableau des risques en une seule requête, trié et filtré en JavaScript ; export rechargé avec succès dans une base vide.
- Classes Java : nom vide refusé, serveur en tête à vulnérabilités égales, aucun `instanceof`.
- API : `/api/sante`, `/api/equipements` (trié par nom), `/api/risques` (même classement que `risques.php`), `POST /api/equipements` (201, 400, 401, 409 vérifiés).
- Intégration finale (étape 24) : affichage du top 5 des risques sur l'accueil PHP via l'API Java avec gestion propre de l'indisponibilité, `README.md` et support de soutenance finalisés, bilan `verifier` vierge de toute alerte haute.
- Bonus réalisés : B5, B6, B7, B9.

### Limites connues

- Les vulnérabilités sont reliées aux équipements par l'éditeur et le produit, **sans comparer les versions** installées aux versions vulnérables (simplification du sujet). Un poste à jour peut donc apparaître comme vulnérable, d'où des nombres élevés (jusqu'à plusieurs dizaines de vulnérabilités par poste).
- Une vulnérabilité sans score CVSS compte 0 dans la criticité Java et apparaît en gravité « inconnue » : elle n'est pas sans danger pour autant.
- La criticité Java (somme des scores, serveur × 2) est un choix du groupe, non imposé par le sujet.
- `GET /api/equipements` et `GET /api/risques` ne sont pas protégés par le jeton (le contrat ne le demande que pour le POST).
- La CSP autorise encore les scripts et les styles en ligne (`'unsafe-inline'`), ce qui affaiblit la protection contre les XSS (voir bonus B5).
- Organisation « chacun fait toutes les étapes » : très formatrice pour préparer la soutenance individuelle, mais elle a demandé une fusion soignée des branches en fin de projet.

### Ce que nous ferions ensuite

- Comparer les versions installées aux versions vulnérables.
- Ajouter `PUT` et `DELETE` protégés (bonus B11) et la pagination (B12).
- Ajouter des tests automatisés (JUnit, bonus B10).
- Fusionner plus souvent dans `main` pour limiter les conflits.

---

# 10. Conclusion

Le projet a permis de construire progressivement un outil complet d'inventaire et de veille de vulnérabilités : une application PHP avec sa base MariaDB, ses comptes et sa validation serveur, puis une API REST en Java qui lit la même base.

Notre organisation, où chaque membre réalisait les étapes de son côté avant de retenir la meilleure version, nous a permis de comprendre l'ensemble du projet, au prix d'une fusion des branches qu'il a fallu préparer avec soin.

Les points les plus formateurs ont été l'audit du code généré par l'IA à l'étape 15, qui a montré qu'un code qui semble correct peut rejeter les deux tiers des données, et la sécurisation de l'API à l'étape 23 (jeton comparé en temps constant, validation, codes HTTP précis, erreurs sans fuite d'informations).

Le projet a aussi montré l'importance de vérifier chaque résultat par une preuve (Adminer, `curl`, `verifier`) plutôt que de supposer qu'un code fonctionne, et de traiter les retours de l'intervenant et des outils d'analyse comme de vraies pistes d'amélioration.