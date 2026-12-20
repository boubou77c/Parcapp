package fr.guardia.inventaire.modele;

import java.util.ArrayList;
import java.util.Comparator;
import java.util.List;

public class DemoTri {
    public static void main(String[] args) {
        Logiciel logCritique = new Logiciel("OpenBSD", "OpenSSH", "9.3");
        logCritique.ajouterVulnerabilite(new Vulnerabilite("CVE-2024-6387", "regreSSHion", 8.1));

        Logiciel logMoyen = new Logiciel("7-Zip", "7-Zip", "23.01");
        logMoyen.ajouterVulnerabilite(new Vulnerabilite("CVE-2024-11477", "Buffer overflow", 5.5));

        Equipement e1 = new Poste("POSTE-COMPTA", "Bureau 2");
        e1.ajouterLogiciel(logMoyen);

        // Deux équipements avec le même nom ("PARC-01") pour tester le 2e critère de tri
        Equipement e2 = new Serveur("PARC-01", "Baie A");
        e2.ajouterLogiciel(logCritique);

        Equipement e3 = new Poste("PARC-01", "Accueil");
        e3.ajouterLogiciel(logCritique);

        Equipement e4 = new Imprimante("IMP-RESEAU", "Couloir");

        List<Equipement> parc = new ArrayList<>(List.of(e1, e2, e3, e4));

        System.out.println("=== Parc AVANT le tri ===");
        parc.forEach(System.out::println);

        // Tri par nom puis par type, puis par criticité décroissante
        Comparator<Equipement> comparateurParc = Comparator
                .comparing(Equipement::getNom, String.CASE_INSENSITIVE_ORDER)
                .thenComparing(Equipement::type)
                .thenComparing(Comparator.comparingDouble(Evaluable::criticite).reversed());

        parc.sort(comparateurParc);

        System.out.println("\n=== Parc APRÈS le tri (nom, puis type, puis criticité) ===");
        parc.forEach(System.out::println);
    }
}