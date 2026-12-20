<?php
class Etudiant extends Personne {
    // Créer la fiche avant le compte pour connaître le numéro de l'étudiant.
    public function enregistrer($fiche, $form) {
        $id = $fiche->sauvegarder($this->donnees);
        return CompteEtudiant::enregistrer($id, $this->donnees, $form);
    }

    public static function liste() {
        // LEFT JOIN affiche aussi les anciennes fiches sans compte.
        return lignes("SELECT e.*, u.login, IF(u.mot_de_passe<>'*','Autorisé','Sans accès') acces
            FROM etudiant e LEFT JOIN utilisateur u USING(id_etudiant)
            ORDER BY e.id_etudiant DESC");
    }
}
