<?php
if (!defined('RACINE')) exit;

// Les listes réutilisent la même table HTML, seules les colonnes changent.
$journal = $page === 'journal';
if ($journal) {
    $liste = lignes('SELECT * FROM journal ORDER BY id_action DESC');
} elseif ($table === 'etudiant') {
    $liste = Etudiant::liste();
} elseif ($table === 'utilisateur') {
    $liste = Utilisateur::personnel();
} else {
    $liste = lignes("SELECT * FROM $table ORDER BY id_$table DESC");
}
