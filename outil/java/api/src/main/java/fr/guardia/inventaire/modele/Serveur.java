package fr.guardia.inventaire.modele;

/**
 * Un serveur. Ses vulnérabilités touchent tout le cabinet
 * (fichiers partagés, comptes, sauvegardes) : il compte double.
 */
public class Serveur extends Equipement {

    public Serveur(String nom, String emplacement) {
        super(nom, emplacement);
    }

    @Override
    public String type() {
        return "serveur";
    }

    @Override
    public double criticite() {
        return criticiteDeBase() * 2;
    }
}