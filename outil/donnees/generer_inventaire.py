#!/usr/bin/env python3
"""Génère un inventaire CSV FICTIF pour l'atelier IA (étape 15). Aucune donnée réelle.

Usage : python3 generer_inventaire.py [--postes 16] [--graine 42] [--sortie inventaire.csv] [--sans-pieges]
Par défaut, quelques lignes sont volontairement invalides : votre import doit les rejeter.
"""
import argparse
import csv
import random

LOGICIELS_POSTE = [("microsoft", "windows_11"), ("microsoft", "365_apps"), ("mozilla", "firefox"),
                   ("adobe", "acrobat_reader_dc"), ("7-zip", "7-zip")]
EN_PLUS = [("google", "chrome"), ("autodesk", "autocad"), ("videolan", "vlc_media_player"),
           ("keepass", "keepass"), ("fortinet", "forticlient"), ("zoom", "zoom")]
EMPLACEMENTS = ["Open space", "Bureau direction", "Salle de réunion", "Accueil", "Atelier maquette"]
COLONNES = ["nom", "type", "utilisateur", "emplacement", "adresse_ip", "date_achat", "editeur", "produit", "version"]


def main():
    p = argparse.ArgumentParser(description=__doc__)
    p.add_argument("--postes", type=int, default=16)
    p.add_argument("--graine", type=int, default=42)
    p.add_argument("--sortie", default="inventaire.csv")
    p.add_argument("--sans-pieges", action="store_true")
    a = p.parse_args()
    rnd = random.Random(a.graine)

    lignes = []
    for i in range(1, a.postes + 1):
        nom = f"ARD-PC{i:02d}"
        ip = f"192.168.10.{20 + i}"
        achat = f"20{rnd.randint(21, 25)}-{rnd.randint(1, 12):02d}-{rnd.randint(1, 28):02d}"
        logiciels = LOGICIELS_POSTE + rnd.sample(EN_PLUS, k=rnd.randint(1, 3))
        for editeur, produit in logiciels:
            lignes.append([nom, "poste", f"Poste {i}", rnd.choice(EMPLACEMENTS), ip, achat,
                           editeur, produit, f"{rnd.randint(1, 30)}.{rnd.randint(0, 9)}"])

    if not a.sans_pieges:
        lignes += [
            ["ARD-TAB01", "tablette", "Accueil", "Accueil", "192.168.10.90", "2024-03-01", "mozilla", "firefox", "1.0"],   # type inconnu
            ["", "poste", "Poste X", "Open space", "192.168.10.91", "2024-03-01", "mozilla", "firefox", "1.0"],            # nom vide
            ["ARD-PC99", "poste", "Poste 99", "Open space", "192.168.10.300", "2024-03-01", "7-zip", "7-zip", "1.0"],     # IP invalide
            ["ARD-<b>PC</b>", "poste", "<script>alert(1)</script>", "Open space", "", "", "mozilla", "firefox", "1.0"],   # balises HTML
            ["ARD-PC98", "poste", "Poste 98", "Open space", "", "2099-01-01", "mozilla", "firefox", "1.0"],               # date future
            ["ARD-PC97", "poste", "Poste 97", "Open space", "", "", "Mozilla Corp", "Fire fox", "1.0"],                   # éditeur mal formé
        ]

    with open(a.sortie, "w", newline="", encoding="utf-8") as f:
        w = csv.writer(f, delimiter=";")
        w.writerow(COLONNES)
        w.writerows(lignes)
    print(f"{len(lignes)} lignes écrites dans {a.sortie}" + ("" if a.sans_pieges else " (dont 6 volontairement invalides)"))


if __name__ == "__main__":
    main()
