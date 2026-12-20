package fr.guardia.inventaire.modele;

/**
 * Étape 23 : le corps de POST /api/equipements, tel que le client l'envoie.
 * Spring (Jackson) remplit ce record à partir du JSON reçu.
 */
public record EquipementSaisie(String nom, String type, String emplacement) {

    /** Retire les espaces autour des valeurs ; un emplacement vide devient null (comme en PHP). */
    public EquipementSaisie nettoyee() {
        String n = nom == null ? null : nom.trim();
        String t = type == null ? null : type.trim();
        String e = (emplacement == null || emplacement.isBlank()) ? null : emplacement.trim();
        return new EquipementSaisie(n, t, e);
    }
}