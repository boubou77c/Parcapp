package fr.guardia.inventaire.modele;

import java.util.ArrayList;
import java.util.List;
import java.util.Set;
import java.util.regex.Pattern;

/**
 * Étape 23 : validation serveur, mêmes règles qu'en PHP (semaine 2).
 * Liste blanche : on décrit ce qui est permis, tout le reste est refusé.
 */
public final class ValidationEquipement {
    private static final Pattern NOM = Pattern.compile("[A-Z0-9-]{2,40}");
    private static final Set<String> TYPES = Set.of("poste", "serveur", "imprimante");

    private ValidationEquipement() {
        // Classe utilitaire : on ne l'instancie pas
    }

    /** Renvoie la liste des erreurs ; une liste vide veut dire « tout est valide ». */
    public static List<String> valider(EquipementSaisie s) {
        List<String> erreurs = new ArrayList<>();
        if (s == null) {
            erreurs.add("Corps de requête absent.");
            return erreurs;
        }
        if (s.nom() == null || !NOM.matcher(s.nom()).matches()) {
            erreurs.add("nom : de 2 à 40 caractères, lettres majuscules, chiffres et tirets uniquement.");
        }
        if (s.type() == null || !TYPES.contains(s.type())) {
            erreurs.add("type : poste, serveur ou imprimante.");
        }
        if (s.emplacement() != null && s.emplacement().length() > 60) {
            erreurs.add("emplacement : 60 caractères au plus.");
        }
        return erreurs;
    }
}