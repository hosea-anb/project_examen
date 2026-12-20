<?php
if (!defined('RACINE')) exit;

// Le jeton rattache chaque formulaire à la session qui l’a affiché.
$_SESSION['jeton'] ??= bin2hex(random_bytes(24));
$moi=Auth::utilisateur();
$etudiant=($moi['libelle'] ?? '')==='ETUDIANT';
$role=$moi['libelle'] ?? '';
$admin=$role==='ADMINISTRATEUR';
$gestion=$admin || $role==='GESTIONNAIRE';
$prof=$role==='ENSEIGNANT';

// Le gestionnaire planifie les épreuves. Seul l'administrateur modifie les fiches.
$menu=[];
if ($gestion) {
    $menu=['accueil'=>'Tableau de bord','nouveau'=>'Planifier','planning'=>'Calendrier',
        'suivi'=>'Surveillances','alertes'=>'Alertes'];
    if ($admin) $menu+=$titres;
    $menu+=['annulations'=>'Annulations'];
    if ($admin) $menu['journal']='Journal';
} elseif ($prof) $menu=['missions'=>'Surveillances','planning'=>'Calendrier','profil'=>'Profil'];
elseif ($etudiant) $menu=['mes'=>'Mes examens','planning'=>'Calendrier','profil'=>'Profil'];
