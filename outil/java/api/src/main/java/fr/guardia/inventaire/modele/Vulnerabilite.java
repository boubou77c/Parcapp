package fr.guardia.inventaire.modele;

/**
 * Une vulnérabilité connue (CVE). Le score CVSS peut être absent :
 * on utilise Double (objet, accepte null) et non double (primitif, jamais null).
 */
public class Vulnerabilite {
    private final String cve;
    private final String titre;
    private final Double score;   // null si l'API ne donne pas de score

    public Vulnerabilite(String cve, String titre, Double score) {
        this.cve = cve;
        this.titre = titre;
        this.score = score;
    }

    /** Gravité de cette vulnérabilité, selon le barème du sujet. */
    public String gravite() {
        return graviteDepuisScore(score);
    }

    /**
     * Barème de la semaine 2 : 9,0 et plus critique ; 7,0 à 8,9 haute ;
     * 4,0 à 6,9 moyenne ; 0,1 à 3,9 basse ; pas de score : inconnue.
     * Méthode static : elle sera réutilisée par l'API (étape 22) à partir d'un score max.
     */
    public static String graviteDepuisScore(Double score) {
        if (score == null || score <= 0) {
            return "inconnue";
        }
        if (score >= 9.0) {
            return "critique";
        }
        if (score >= 7.0) {
            return "haute";
        }
        if (score >= 4.0) {
            return "moyenne";
        }
        return "basse";
    }

    public String getCve() { return cve; }
    public String getTitre() { return titre; }
    public Double getScore() { return score; }

    @Override
    public String toString() {
        return cve + " (" + (score != null ? score : "sans score") + ", " + gravite() + ")";
    }
}