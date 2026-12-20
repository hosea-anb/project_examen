<?php
// Libellés affichés dans les listes de choix du formulaire.
class Filiere {
    public static function options() {
        return requete("SELECT id_filiere,libelle FROM filiere")->fetchAll(PDO::FETCH_KEY_PAIR);
    }

}
