<?php
// Libellés affichés dans les listes de choix du formulaire.
class Salle {
    public static function options() {
        return requete("SELECT id_salle, CONCAT(numero,' · ',capacite,' places') FROM salle ORDER BY numero")->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    // Les épreuves annulées libèrent la salle.
    public static function libresMaintenant() {
        $maintenant = date('Y-m-d H:i:s');
        return requete("SELECT COUNT(*) FROM salle WHERE id_salle NOT IN (
            SELECT id_salle FROM examen WHERE statut<>'ANNULE'
            AND TIMESTAMP(date_examen,heure_debut)<=?
            AND TIMESTAMP(date_examen,heure_debut)+INTERVAL duree MINUTE>?)",
            [$maintenant,$maintenant])->fetchColumn();
    }
}
