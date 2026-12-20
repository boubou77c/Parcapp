package fr.guardia.inventaire.modele;

/**
 * Une imprimante. Choix du groupe : elle compte normalement, comme un poste
 * (le sujet n'impose rien ; une imprimante en réseau reste une porte d'entrée).
 */
public class Imprimante extends Equipement {

    public Imprimante(String nom, String emplacement) {
        super(nom, emplacement);
    }

    @Override
    public String type() {
        return "imprimante";
    }

    @Override
    public double criticite() {
        return criticiteDeBase();
    }
}