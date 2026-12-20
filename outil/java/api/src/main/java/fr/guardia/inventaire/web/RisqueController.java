package fr.guardia.inventaire.web;

import java.sql.SQLException;
import java.util.List;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.RestController;
import fr.guardia.inventaire.dao.EquipementDao;
import fr.guardia.inventaire.modele.RisqueResume;

/** Étape 22 : le tableau des risques, trié par score max décroissant. */
@RestController
public class RisqueController {
    private final EquipementDao dao;

    public RisqueController(EquipementDao dao) {
        this.dao = dao;
    }

    @GetMapping("/api/risques")
    public List<RisqueResume> lister() throws SQLException {
        return dao.listerRisques();
    }
}