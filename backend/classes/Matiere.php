<?php
// Libellés affichés dans les listes de choix du formulaire.
class Matiere {
    public static function options() {
        return requete("SELECT id_matiere, CONCAT(code,' · ',libelle) FROM matiere ORDER BY libelle")->fetchAll(PDO::FETCH_KEY_PAIR);
    }

}
