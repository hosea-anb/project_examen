<?php
if (!defined('RACINE')) exit;

// 1. Récupérer et vérifier les champs du formulaire.
$donnees = $fiche->valeurs($_POST);

// 2. L'objet Etudiant enregistre la fiche puis le compte associé.
$eleve = new Etudiant($donnees);
$identifiant = $eleve->enregistrer($fiche, $_POST);

// 3. Le message sera affiché après la validation de la transaction.
$message = "Fiche enregistrée · Identifiant étudiant : $identifiant";
