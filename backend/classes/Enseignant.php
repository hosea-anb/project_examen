<?php
class Enseignant extends Personne {
    public static function options() {
        return requete("SELECT id_enseignant,CONCAT(prenom,' ',nom,' · n°',id_enseignant) FROM enseignant ORDER BY nom")->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function enregistrer($fiche, $matieres) {
        $numero = $fiche->sauvegarder($this->donnees);
        // Refaire la liste des cours cochés évite de garder un ancien cours décoché.
        requete('DELETE FROM enseignement WHERE id_enseignant=?', [$numero]);
        foreach ($matieres as $matiere) {
            requete('INSERT INTO enseignement(id_enseignant,id_matiere) VALUES(?,?)',
                [$numero, entier($matiere)]);
        }
    }
}
