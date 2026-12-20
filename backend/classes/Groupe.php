<?php
// Libellés affichés dans les listes de choix du formulaire.
class Groupe {
    public static function options() {
        return requete("SELECT id_groupe, CONCAT(nom_groupe,' · ',libelle) FROM groupe JOIN filiere USING(id_filiere) ORDER BY nom_groupe")->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public static function effectifs() {
        return lignes('SELECT id_groupe,effectif FROM groupe');
    }
}
