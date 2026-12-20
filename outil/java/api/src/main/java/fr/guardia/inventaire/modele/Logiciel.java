package fr.guardia.inventaire.modele;

import java.util.ArrayList;
import java.util.List;
import java.util.Objects;

/**
 * Un logiciel installé sur un équipement, désigné comme dans l'API du CIRCL
 * (éditeur et produit), avec les vulnérabilités connues qui le concernent.
 */

public class Logiciel {
    private final String editeur;
    private final String produit;
    private final String version;   // facultative : peut valoir null
    private final List<Vulnerabilite> vulnerabilites = new ArrayList<>();

    public Logiciel(String editeur, String produit, String version) {
        this.editeur = editeur;
        this.produit = produit;
        this.version = version;
    }

    public void ajouterVulnerabilite(Vulnerabilite v) {
        vulnerabilites.add(Objects.requireNonNull(v, "La vulnérabilité ne peut pas être nulle."));
    }

    public String getEditeur() { return editeur; }
    public String getProduit() { return produit; }
    public String getVersion() { return version; }

    /** Copie en lecture seule : on ne peut pas modifier la liste de l'extérieur. */
    public List<Vulnerabilite> getVulnerabilites() { return List.copyOf(vulnerabilites); }

    @Override
    public String toString() {
        return editeur + "/" + produit + (version != null ? " " + version : "");
    }
}