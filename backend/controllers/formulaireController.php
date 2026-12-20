<?php
if (!defined('RACINE')) exit;

// En modification, préremplir les champs avec les données de la base.
$indisponible = false;
$fiche=[];
$groupes=[];
$profs=[];
$cours=[];
if ($id) {
    $fiche=requete("SELECT * FROM $table WHERE id_$table=?",[$id])->fetch();
    // Les champs privés restent côté serveur.
    unset($fiche['mot_de_passe']);
    if (!$fiche || ($table==='utilisateur' && $fiche['id_etudiant']) || ($fiche['statut'] ?? '')==='ANNULE') {
        $indisponible = true;
        return;
    }
    if ($table==='examen') {
        $groupes=requete('SELECT id_groupe FROM examen_groupe WHERE id_examen=?',[$id])->fetchAll(PDO::FETCH_COLUMN);
        $profs=requete('SELECT id_enseignant,role_surveillance FROM surveillance WHERE id_examen=?',[$id])->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    if ($table==='enseignant') $cours=requete('SELECT id_matiere FROM enseignement WHERE id_enseignant=?',[$id])->fetchAll(PDO::FETCH_COLUMN);
}
if ($table === 'etudiant') {
    $compte = $id ? CompteEtudiant::trouver($id) : null;
}
if ($table === 'examen') {
    $effectifs = Groupe::effectifs();
    $salles = lignes('SELECT id_salle,numero,capacite FROM salle ORDER BY capacite');
    // Exclure l'épreuve en cours de modification des contrôles JavaScript.
    $reponsesActuelles = $planning[$id]['profs'] ?? [];
    unset($planning[$id]);
    $creneaux=[];
    foreach ($planning as $e) $creneaux[]=[
        'date'=>$e['date_examen'],'debut'=>$e['debut'],'fin'=>$e['fin'],'salle'=>$e['id_salle'],
        'nom'=>$e['libelle'],'groupes'=>$e['groupes'],'profs'=>array_keys($e['profs'])
    ];
}
