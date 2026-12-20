package fr.guardia.inventaire.web;

import java.util.Map;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.RestController;

// Fourni (étape 20) : vérifie que l'API répond
@RestController
public class SanteController {
    @GetMapping("/api/sante")
    public Map<String, String> sante() {
        return Map.of("statut", "ok");
    }
}
