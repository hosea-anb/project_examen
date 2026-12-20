<?php
if (!defined('RACINE')) exit;

// Préparer uniquement les données nécessaires à la vue choisie.
$options = [];
if (!$moi) return;
$options = choix();
$groupesNoms = requete('SELECT id_groupe,nom_groupe FROM groupe')->fetchAll(PDO::FETCH_KEY_PAIR);

if (!isset($titres[$page]) && !in_array($page, ['journal','profil','gestion'])) {
    require RACINE.'/controllers/agendaController.php';
}

if ($edition) {
    require RACINE.'/controllers/formulaireController.php';
} elseif ($page === 'accueil') {
    require RACINE.'/controllers/dashboardController.php';
} elseif ($page === 'planning') {
    require RACINE.'/controllers/calendrierController.php';
} elseif (isset($titres[$page]) || $page === 'journal') {
    require RACINE.'/controllers/listeController.php';
}
