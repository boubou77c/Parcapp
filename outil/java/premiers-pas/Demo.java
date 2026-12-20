import java.util.ArrayList;
import java.util.List;

/**
 * Démonstration de l'étape 19 : un parc mélangé, trié par criticité,
 * sans jamais tester le type des équipements (polymorphisme).
 */
public class Demo {
    public static void main(String[] args) {
        // Les MÊMES vulnérabilités pour tout le monde, pour comparer à égalité
        Logiciel septZip = new Logiciel("7-zip", "7-zip", "24.08");
        septZip.ajouterVulnerabilite(new Vulnerabilite("CVE-2026-00001", "Dépassement de tampon", 9.8));
        septZip.ajouterVulnerabilite(new Vulnerabilite("CVE-2026-00002", "Lecture hors limites", null));

        // Un parc mélangé : la liste est de type Equipement, elle accepte les trois
        List<Equipement> parc = new ArrayList<>();
        parc.add(new Poste("ARD-PC01", "Open space"));
        parc.add(new Imprimante("ARD-IMP01", "Couloir"));
        parc.add(new Serveur("ARD-SRV01", "Local technique"));

        for (Equipement e : parc) {
            e.ajouterLogiciel(septZip);
        }

        // Tri par criticité décroissante (le plus critique en premier)
        parc.sort((a, b) -> Double.compare(b.criticite(), a.criticite()));

        // Affichage : aucun test de type, chaque objet répond pour lui-même (polymorphisme)        System.out.println("Parc trié par criticité :");
        for (Equipement e : parc) {
            System.out.println("  " + e.getNom() + " [" + e.type() + "] : " + e.criticite());
        }

        // Le nom vide est toujours refusé, même via une classe fille
        try {
            new Poste("   ", "Accueil");
            System.out.println("ERREUR : le nom vide a été accepté !");
        } catch (IllegalArgumentException e) {
            System.out.println("Nom vide refusé : " + e.getMessage());
        }
    }
}