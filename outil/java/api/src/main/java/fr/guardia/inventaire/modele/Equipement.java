package fr.guardia.inventaire.modele;

import java.util.ArrayList;
import java.util.List;
import java.util.Objects;

/**
 * Un équipement du parc de l'Atelier Ardoise (classe abstraite).
 * Un équipement est toujours un Poste, un Serveur ou une Imprimante :
 * chacun donne son type et calcule sa criticité à sa manière.
 * Le nom est obligatoire : un nom vide ou absent lève une exception.
 */
public abstract class Equipement implements Evaluable{
    private final String nom;
    private final String emplacement;   // facultatif : peut valoir null
    private final List<Logiciel> logiciels = new ArrayList<>();

    public Equipement(String nom, String emplacement) {
        if (nom == null || nom.isBlank()) {
            throw new IllegalArgumentException("Le nom de l'équipement est obligatoire.");
        }
        this.nom = nom;
        this.emplacement = emplacement;
    }

    public void ajouterLogiciel(Logiciel l) {
        logiciels.add(Objects.requireNonNull(l, "Le logiciel ne peut pas être nul."));
    }

    /** Nombre total de vulnérabilités, tous logiciels confondus. */
    public int nombreVulnerabilites() {
        int total = 0;
        for (Logiciel l : logiciels) {
            total += l.getVulnerabilites().size();
        }
        return total;
    }

    /**
     * Calcul commun à tous les équipements : la somme des scores CVSS
     * de toutes leurs vulnérabilités. Une vulnérabilité sans score compte 0.
     */
    protected double criticiteDeBase() {
        double total = 0;
        for (Logiciel l : logiciels) {
            for (Vulnerabilite v : l.getVulnerabilites()) {
                if (v.getScore() != null) {
                    total += v.getScore();
                }
            }
        }
        return total;
    }

    /** Le type de l'équipement : chaque classe fille donne le sien. */
    public abstract String type();

    /** La criticité : chaque classe fille la calcule à sa manière. */
    public abstract double criticite();

    public String getType() { return type();}
    
    public String getNom() { return nom; }
    public String getEmplacement() { return emplacement; }
    public List<Logiciel> getLogiciels() { return List.copyOf(logiciels); }

    @Override
    public String toString() {
        return "[" + type() + "] " + nom
                + (emplacement != null ? " (" + emplacement + ")" : "")
                + " — criticité : " + criticite() + " (" + niveauRisque() + ")";
    }
}