-- Schéma de la base « inventaire » : à écrire à l'étape 10.
-- Ce fichier est lu seulement à la création de la base.
-- Après une modification : docker compose down -v && docker compose up -d
CREATE TABLE equipements (
 id INT AUTO_INCREMENT PRIMARY KEY,
 nom VARCHAR(40) NOT NULL UNIQUE,
 type ENUM('poste','serveur','imprimante') NOT NULL,
 utilisateur VARCHAR(60) NULL, -- une fonction, jamais un nom
 emplacement VARCHAR(60) NULL,
 adresse_ip VARCHAR(45) NULL,
 date_achat DATE NULL,
 cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE logiciels (
 id INT AUTO_INCREMENT PRIMARY KEY,
 equipement_id INT NOT NULL,
 editeur VARCHAR(60) NOT NULL, -- format de l'API : mozilla
 produit VARCHAR(80) NOT NULL, -- format de l'API : firefox
 version VARCHAR(30) NULL,
 UNIQUE (equipement_id, editeur, produit),
 FOREIGN KEY (equipement_id) REFERENCES equipements(id)
 ON DELETE CASCADE
);
CREATE TABLE vulnerabilites (
 id INT AUTO_INCREMENT PRIMARY KEY,
 editeur VARCHAR(60) NOT NULL,
 produit VARCHAR(80) NOT NULL,
 cve VARCHAR(30) NOT NULL, -- ex. CVE-2026-12345
 titre VARCHAR(255) NOT NULL,
 score_cvss DECIMAL(3,1) NULL,
 gravite ENUM('critique','haute','moyenne','basse','inconnue')
 NOT NULL,
 publiee_le DATE NULL,
 UNIQUE (editeur, produit, cve)
);
CREATE TABLE recherches ( -- cache des appels à l'API
 editeur VARCHAR(60) NOT NULL,
 produit VARCHAR(80) NOT NULL,
 faite_le DATETIME NOT NULL,
 resultats INT NOT NULL,
 PRIMARY KEY (editeur, produit)
);
CREATE TABLE comptes (
 id INT AUTO_INCREMENT PRIMARY KEY,
 identifiant VARCHAR(40) NOT NULL UNIQUE,
 mot_de_passe_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','lecteur') NOT NULL DEFAULT 'lecteur',
 cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);