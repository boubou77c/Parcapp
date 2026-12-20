package fr.guardia.inventaire.modele;

/**
 * Un poste de travail. Il compte « normalement » :
 * sa criticité est simplement le calcul de base.
 */
public class Poste extends Equipement {

    public Poste(String nom, String emplacement) {
        super(nom, emplacement);
    }

    @Override
    public String type() {
        return "poste";
    }

    @Override
    public double criticite() {
        return criticiteDeBase();
    }
}