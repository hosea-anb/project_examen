<?php
if (!defined('RACINE')) exit;

// Une liste vide signifie que l'enseignant n'a aucune matière cochée.
$personne = new Enseignant($fiche->valeurs($_POST));
$personne->enregistrer($fiche, $_POST['matieres'] ?? []);
