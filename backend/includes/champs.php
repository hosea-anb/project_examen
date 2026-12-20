<?php
// Les seules tables et colonnes modifiables depuis les formulaires.
$titres = ['filiere'=>'Filières','groupe'=>'Groupes','etudiant'=>'Étudiants',
    'enseignant'=>'Enseignants','matiere'=>'Matières','salle'=>'Salles','utilisateur'=>'Comptes du personnel'];
$identite = Personne::champs();
$champs = [
    'filiere'=>['libelle'=>'Filière'],
    'groupe'=>['nom_groupe'=>'Groupe','niveau'=>'Niveau','effectif'=>'Effectif prévu','id_filiere'=>'Filière'],
    'etudiant'=>['matricule'=>'Matricule'] + $identite + ['date_naissance'=>'Naissance','id_groupe'=>'Groupe'],
    'enseignant'=>$identite + ['grade'=>'Grade','specialite'=>'Spécialité'],
    'matiere'=>['code'=>'Code','libelle'=>'Matière','coefficient'=>'Coefficient'],
    'salle'=>['numero'=>'Salle','capacite'=>'Places','batiment'=>'Bâtiment','type_salle'=>'Type de salle'],
    'utilisateur'=>['login'=>'Identifiant'] + $identite + ['id_role'=>'Rôle','id_enseignant'=>'Enseignant associé'],
    'examen'=>['id_matiere'=>'Matière','type_examen'=>'Type d’épreuve','date_examen'=>'Date',
               'heure_debut'=>'Début','duree'=>'Durée (min)','id_salle'=>'Salle']
];

function obligatoire($table,$nom) {
    if ($nom==='email') return $table==='utilisateur';
    return !in_array($nom,['telephone','grade','specialite','date_naissance','niveau','type_salle','batiment','type_examen','id_enseignant']);
}


// Ces listes relient les numéros de la base aux libellés des menus déroulants.
function choix() {
    return [
        'id_groupe' => Groupe::options(),
        'id_matiere' => Matiere::options(),
        'id_salle' => Salle::options(),
        'id_filiere' => Filiere::options(),
        'id_role' => Utilisateur::roles(),
        'id_enseignant' => Enseignant::options()
    ];
}
