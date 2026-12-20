package fr.guardia.inventaire.dao;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.List;
import javax.sql.DataSource;
import org.springframework.stereotype.Repository;
import fr.guardia.inventaire.modele.EquipementResume;
import fr.guardia.inventaire.modele.RisqueResume;
import fr.guardia.inventaire.modele.Vulnerabilite;
import java.sql.Statement;
import fr.guardia.inventaire.modele.EquipementSaisie;

// À compléter (étapes 21 à 23). Le DataSource est fourni par Spring à partir de application.properties (.env).
@Repository
public class EquipementDao {
    private final DataSource source;

    public EquipementDao(DataSource source) {
        this.source = source;
    }

    /** Exemple fourni : une requête préparée, ressources fermées automatiquement (try-avec-ressources). */
    public int compter() throws SQLException {
        try (Connection c = source.getConnection();
             PreparedStatement ps = c.prepareStatement("SELECT COUNT(*) FROM equipements");
             ResultSet rs = ps.executeQuery()) {
            rs.next();
            return rs.getInt(1);
        }
    }

    /** Étape 21 : tous les équipements, triés par nom. */
    public List<EquipementResume> lister() throws SQLException {
        String sql = "SELECT id, nom, type, emplacement FROM equipements ORDER BY nom";
        List<EquipementResume> resultat = new ArrayList<>();

        try (Connection c = source.getConnection();
             PreparedStatement ps = c.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {

            while (rs.next()) {
                resultat.add(new EquipementResume(
                    rs.getInt("id"),
                    rs.getString("nom"),
                    rs.getString("type"),
                    rs.getString("emplacement")
                ));
            }
        }
        return resultat;
    }
        /**
     * Étape 23 : insère un équipement déjà validé et renvoie l'équipement créé, avec son id.
     * Si le nom existe déjà, MariaDB refuse (contrainte UNIQUE) et lève une SQLException (code 1062).
     */
    public EquipementResume creer(EquipementSaisie s) throws SQLException {
        String sql = "INSERT INTO equipements (nom, type, emplacement) VALUES (?, ?, ?)";

        try (Connection c = source.getConnection();
             PreparedStatement ps = c.prepareStatement(sql, Statement.RETURN_GENERATED_KEYS)) {
            ps.setString(1, s.nom());
            ps.setString(2, s.type());
            ps.setString(3, s.emplacement());   // null accepté : la colonne est facultative
            ps.executeUpdate();

            try (ResultSet cles = ps.getGeneratedKeys()) {
                cles.next();
                return new EquipementResume(cles.getInt(1), s.nom(), s.type(), s.emplacement());
            }
        }
    }

    /**
     * Étape 22 : le tableau des risques, une ligne par équipement.
     * Même requête que risques.php (une seule requête, jointures + GROUP BY),
     * mais la gravité est calculée en Java avec la méthode de l'étape 18.
     */
    public List<RisqueResume> listerRisques() throws SQLException {
        String sql = """
            SELECT e.nom, e.type,
                   COUNT(v.id)       AS nb_vulns,
                   MAX(v.score_cvss) AS score_max
            FROM equipements e
            LEFT JOIN logiciels l      ON l.equipement_id = e.id
            LEFT JOIN vulnerabilites v ON v.editeur = l.editeur AND v.produit = l.produit
            GROUP BY e.id, e.nom, e.type
            ORDER BY score_max DESC, nb_vulns DESC, e.nom
            """;
        List<RisqueResume> resultat = new ArrayList<>();

        try (Connection c = source.getConnection();
             PreparedStatement ps = c.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {

            while (rs.next()) {
                int nbVulns = rs.getInt("nb_vulns");

                // Un score SQL NULL : getDouble renverrait 0.0, wasNull() permet de le détecter
                double score = rs.getDouble("score_max");
                Double scoreMax = rs.wasNull() ? null : score;

                // Gravité calculée par la méthode Java de l'étape 18
                String graviteMax = (nbVulns == 0)
                        ? "aucune"
                        : Vulnerabilite.graviteDepuisScore(scoreMax);

                resultat.add(new RisqueResume(
                    rs.getString("nom"),
                    rs.getString("type"),
                    nbVulns,
                    scoreMax,
                    graviteMax
                ));
            }
        }
        return resultat;
    }
}