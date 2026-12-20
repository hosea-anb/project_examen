<?php
if (!defined('RACINE')) exit;

// Vider la session met fin à la connexion de cet utilisateur.
if ($action === 'sortir') {
    $_SESSION = [];
    retour('connexion');
}
Auth::connecter($_POST);
$compte = Auth::utilisateur();
if ($compte['libelle'] === 'ETUDIANT') retour('mes');
if ($compte['libelle'] === 'ENSEIGNANT') retour('missions');
retour('accueil');
