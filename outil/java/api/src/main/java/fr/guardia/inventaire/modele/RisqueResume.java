package fr.guardia.inventaire.modele;

/** Une ligne de GET /api/risques, exactement comme dans le contrat de l'API. */
public record RisqueResume(String equipement, String type, int vulnerabilites,
                           Double scoreMax, String graviteMax) {
}