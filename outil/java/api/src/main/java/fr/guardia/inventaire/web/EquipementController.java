package fr.guardia.inventaire.web;

import java.nio.charset.StandardCharsets;
import java.security.MessageDigest;
import java.sql.SQLException;
import java.util.List;
import java.util.Map;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;
import org.springframework.beans.factory.annotation.Value;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.http.converter.HttpMessageNotReadableException;
import org.springframework.web.bind.annotation.ExceptionHandler;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestHeader;
import org.springframework.web.bind.annotation.RestController;
import fr.guardia.inventaire.dao.EquipementDao;
import fr.guardia.inventaire.modele.EquipementResume;
import fr.guardia.inventaire.modele.EquipementSaisie;
import fr.guardia.inventaire.modele.ValidationEquipement;

/**
 * Routes /api/equipements.
 * GET (étape 21) : lecture, publique.
 * POST (étape 23) : écriture, protégée par le jeton API_TOKEN et validée.
 */
@RestController
public class EquipementController {
    private static final Logger journal = LoggerFactory.getLogger(EquipementController.class);
    private static final int MARIADB_DOUBLON = 1062;   // code d'erreur MariaDB : clé UNIQUE déjà utilisée

    private final EquipementDao dao;
    private final String jeton;

    public EquipementController(EquipementDao dao, @Value("${app.jeton}") String jeton) {
        this.dao = dao;
        this.jeton = jeton;   // lu dans application.properties, donc dans le .env : jamais dans le code
    }

    @GetMapping("/api/equipements")
    public List<EquipementResume> lister() throws SQLException {
        return dao.lister();
    }

    @PostMapping("/api/equipements")
    public ResponseEntity<Object> creer(
            @RequestHeader(value = "Authorization", required = false) String authorization,
            @RequestBody(required = false) EquipementSaisie saisie) {

        // ① Le jeton d'abord : un visiteur non autorisé n'apprend rien
        if (!jetonValide(authorization)) {
            return erreurs(HttpStatus.UNAUTHORIZED, List.of("Jeton d'API absent ou invalide."));
        }

        // ② La validation : mêmes règles qu'en PHP
        EquipementSaisie propre = (saisie == null) ? null : saisie.nettoyee();
        List<String> problemes = ValidationEquipement.valider(propre);
        if (!problemes.isEmpty()) {
            return erreurs(HttpStatus.BAD_REQUEST, problemes);
        }

        // ③ L'insertion : la contrainte UNIQUE de la base tranche les doublons
        try {
            EquipementResume cree = dao.creer(propre);
            return ResponseEntity.status(HttpStatus.CREATED).body(cree);
        } catch (SQLException e) {
            if (e.getErrorCode() == MARIADB_DOUBLON) {
                return erreurs(HttpStatus.CONFLICT, List.of("Un équipement porte déjà ce nom."));
            }
            // Le détail reste dans les journaux, sans donnée sensible ; le client reçoit un message neutre
            journal.error("Échec de création d'un équipement (code SQL {})", e.getErrorCode());
            return erreurs(HttpStatus.INTERNAL_SERVER_ERROR, List.of("Erreur interne, réessayez plus tard."));
        }
    }

    /** JSON mal formé : 400 propre, au lieu de l'erreur par défaut de Spring. */
    @ExceptionHandler(HttpMessageNotReadableException.class)
    public ResponseEntity<Object> jsonInvalide() {
        return erreurs(HttpStatus.BAD_REQUEST, List.of("Corps JSON invalide."));
    }

    /**
     * Vérifie l'en-tête « Authorization: Bearer <jeton> ».
     * Comparaison en temps constant (MessageDigest.isEqual) : la durée de la vérification
     * ne révèle pas combien de caractères du jeton sont justes.
     */
    private boolean jetonValide(String authorization) {
        if (jeton == null || jeton.isBlank()) {
            return false;   // jeton non configuré : on refuse tout (on échoue « fermé »)
        }
        if (authorization == null || !authorization.startsWith("Bearer ")) {
            return false;
        }
        byte[] recu = authorization.substring("Bearer ".length()).getBytes(StandardCharsets.UTF_8);
        byte[] attendu = jeton.getBytes(StandardCharsets.UTF_8);
        return MessageDigest.isEqual(recu, attendu);
    }

    /** Toutes les erreurs ont la même forme : {"erreurs":[...]} */
    private ResponseEntity<Object> erreurs(HttpStatus statut, List<String> messages) {
        return ResponseEntity.status(statut).body(Map.of("erreurs", messages));
    }
}