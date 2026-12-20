<?php
// Une seule adresse pour lire une page (GET) ou envoyer un formulaire (POST).
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
date_default_timezone_set('Africa/Casablanca');
require dirname(__DIR__).'/includes/charger.php';

try {
    require RACINE.'/includes/permissions.php';
    require RACINE.'/includes/routes.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require RACINE.'/controllers/gestionController.php';
    }

    // Rediriger vers l'écran autorisé avant de charger ses données.
    $demande = $_GET['page'] ?? '';
    if ($demande !== $page && !$nouveau) retour($page);
    require RACINE.'/controllers/affichageController.php';
    require RACINE.'/api/donnees.php';
    repondre($data);
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    if ($e instanceof DomainException) repondre(['erreur'=>$e->getMessage()], 422);
    error_log($e->getMessage());
    repondre(['erreur'=>'Vérifie les formats, les doublons et les liens entre fiches.'], 500);
}
