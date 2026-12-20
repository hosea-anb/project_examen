<?php
// __DIR__ désigne le dossier de ce fichier. Son parent est la racine du projet.
define('RACINE', dirname(__DIR__));
require RACINE.'/config/connexion.php';
require RACINE.'/includes/fonctions.php';

// Charger les classes parentes avant leurs enfants.
require RACINE.'/classes/Auth.php';
require RACINE.'/classes/Fiche.php';
require RACINE.'/classes/Personne.php';
require RACINE.'/classes/Etudiant.php';
require RACINE.'/classes/Enseignant.php';
require RACINE.'/classes/CompteEtudiant.php';
require RACINE.'/classes/Utilisateur.php';
require RACINE.'/classes/Filiere.php';
require RACINE.'/classes/Groupe.php';
require RACINE.'/classes/Matiere.php';
require RACINE.'/classes/Salle.php';
require RACINE.'/classes/Surveillance.php';
require RACINE.'/classes/Examen.php';
require RACINE.'/includes/champs.php';
