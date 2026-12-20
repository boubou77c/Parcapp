
# Atelier Ardoise

## Présentation

Application de gestion d'un parc informatique et d'analyse des vulnérabilités pour le cabinet **Atelier Ardoise**. Le projet se compose en deux parties : 
- **Interface Web** (PHP, MySQL) : Gestion des équipements (postes,serveurs, imprimantes), des logiciels installés, authentification sécurisée (protection CSRF, blocage après 5 échecs de connexion...) et administration de la base via Adminer.
- **API REST & modèle Objet (Java / Spring Boot)** : exposition des données de l'inventaire en JSON, calcul polymorphique de la criticité selon les scores CVSS, tri multi-critères du parc

Plus d'informations sur le déroulé dans [Consulter la feuille de route complète](docs/feuille-de-route.md)

## Lancement

```
git clone https://github.com/boubou77c/Parcapp.git
cd Parcapp
cp .env.example .env
docker compose --profile java up -d --build
```
Une fois démarré : 

- **Application Web** : `http://127.0.0.1:<PORT_WEB>/outil/connexion.php`

- **API Java** : `http://127.0.0.1:<API_PORT>/api/sante`

- **Adminer** : `http://127.0.0.1:<ADMINER_PORT>/`

## Comptes de test

### Compte Admin, Consultation et gestion complète du parc : 

- identifiant : admin
- password : 123

### Compte user, Consultation du parc et des vulnérabilités

- identifiant : user
- password : 321

