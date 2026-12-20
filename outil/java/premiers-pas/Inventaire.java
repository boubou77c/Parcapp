public class Inventaire{

    public static String calculerGravite(double score){
        if(score >= 9.0){
            return "critique";
        }else if(score >=7.0){
            return "haute";
        }else if(score >=4.0){
            return "moyenne";
        }else if(score >=0.0){
            return "basse";
        }else {
            return "inconnue";
        }

    }

    public static void main(String[] args){
            String[] equipements = {
                "PC-COMPTA-01",
            "SERVEUR-WEB",
            "IMPRIMANTE-HP",
            "PORTABLE-RH-02",
            "ROUTEUR-AGENCE"
            };

            double[] scoreCvss = {
                9.8,
                7.5,
                0.0,
                5.3,
                9.1
            };

            int nbCritiques = 0;

            for (int i = 0; i < equipements.length; i++){
                String gravite = calculerGravite(scoreCvss[i]);
                System.out.println(
                    equipements[i] + "(score " + scoreCvss[i] + " - gravité "+ gravite + " )" );


                    if (gravite.equals("critique")){
                        nbCritiques++;
                    }
            }

        System.out.println("Nombre d'équipements critiques : " + nbCritiques); 
    }
}