<?php
if (!defined('RACINE')) exit;

// Le nom reçu dans l'adresse doit appartenir au menu de cet utilisateur.
$page = $_GET['page'] ?? '';
if (!$moi) {
    $page = 'connexion';
} elseif (!isset($menu[$page]) && !($gestion && $page === 'gestion')) {
    $page = array_key_first($menu);
}

// La valeur 0 correspond à une création. Un numéro positif désigne une fiche existante.
$nouveau = $page === 'nouveau';
if ($nouveau) $page = 'planning';
$id = $nouveau ? 0 : max(0, (int)($_GET['id'] ?? 0));
$table = isset($titres[$page]) ? $page : 'examen';
$edition = ($nouveau || isset($_GET['id'])) &&
           (($page === 'planning' && $gestion) || isset($titres[$page]));
$titre = $menu[$page] ?? ($moi ? 'Gestion' : 'Connexion');
$actif = $edition && $page === 'planning' ? 'nouveau' : $page;
