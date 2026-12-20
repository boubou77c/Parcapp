
# Atelier Ardoise

## Présentation

Application de gestion d'un parc informatique et d'analyse des vulnérabilités pour le cabinet **Atelier Ardoise**. Le projet se compose en deux parties : 
- **Interface Web** (PHP, MySQL) : Gestion des équipements (postes,serveurs, imprimantes), des logiciels installés, authentification sécurisée (protection CSRF, blocage après 5 échecs de connexion...) et administration de la base via Adminer.
- **API REST & modèle Objet (Java / Spring Boot)** : exposition des données de l'inventaire en JSON, calcul polymorphique de la criticité selon les scores CVSS, tri multi-critères du parc

## Lancement

```
git clone https://wgit.acces.novidemo.fr/g07/projet.git
cd projet
docker compose --profile java up -d --build
```
Une fois démarré : 

- **Application Web** : https://wt07.acces.novidemo.fr/proxy/<PORT_WEB>/outil/equipements.php

- **API Java** : https://wt07.acces.novidemo.fr/proxy/<PORT_WEB>/api/sante`

- **Adminer** : `https://wtNN.acces.novidemo.fr/proxy/<ADMINER_PORT>/`

## Comptes de test

### Compte Admin, Consultation et gestion complète du parc : 

- identifiant : admin
- password : 123

### Compte user, Consultation du parc et des vulnérabilités

- identifiant : user
- password : 321

