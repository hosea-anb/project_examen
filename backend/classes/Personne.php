<?php
// Étudiants et enseignants partagent les mêmes coordonnées.
class Personne {
    protected $donnees;

    public function __construct($donnees) {
        $this->donnees = $donnees;
    }

    public static function champs() {
        return ['prenom'=>'Prénom', 'nom'=>'Nom', 'email'=>'E-mail', 'telephone'=>'Téléphone'];
    }

    public function nomComplet() {
        return $this->donnees['prenom'].' '.$this->donnees['nom'];
    }
}
