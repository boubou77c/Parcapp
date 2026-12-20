package fr.guardia.inventaire.modele;

/**
 * Contrat commun à tout élément du parc dont on peut évaluer le risque.
 */
public interface Evaluable {

    double criticite();

    default String niveauRisque() {
        double score = criticite();
        if (score >= 15.0) {
            return "critique";
        }
        if (score >= 7.0) {
            return "élevé";
        }
        if (score > 0.0) {
            return "modéré";
        }
        return "aucun";
    }
}