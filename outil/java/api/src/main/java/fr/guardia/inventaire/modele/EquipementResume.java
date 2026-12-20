package fr.guardia.inventaire.modele;

/** Une ligne de GET /api/equipements, exactement comme dans le contrat de l'API. */
public record EquipementResume(int id, String nom, String type, String emplacement) {
}