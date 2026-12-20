<?php
if (!defined('RACINE')) exit;

// Ce fichier reçoit les formulaires de toute l'application.
verifier(hash_equals($_SESSION['jeton'], $_POST['jeton'] ?? ''), 'Page expirée. Actualise la page.');
$action = $_POST['action'] ?? '';

if ($action === 'sortir' || $page === 'connexion') {
    require RACINE.'/controllers/authController.php';
}
if ($prof && $page === 'missions') {
    require RACINE.'/controllers/surveillanceController.php';
}

// Les autres actions nécessitent une page modifiable par ce profil.
verifier($edition, 'Action non autorisée.');
$db->beginTransaction();
// Les changements sont traités un par un pour éviter deux réservations simultanées.
requete("SELECT id_role FROM role WHERE libelle='ADMINISTRATEUR' FOR UPDATE")->fetch();
$fiche = new Fiche($table, $id);
if ($id) $fiche->verifierModification($moi, $_POST);
$message = 'Changement enregistré.';
$destination = $page;

if ($action === 'retirer' && $id) {
    $fiche->retirer();
} elseif ($action === 'sauver') {
    switch ($table) {
        case 'etudiant':
            require RACINE.'/controllers/etudiantController.php';
            break;
        case 'enseignant':
            require RACINE.'/controllers/enseignantController.php';
            break;
        case 'examen':
            require RACINE.'/controllers/examenController.php';
            break;
        case 'utilisateur':
            Utilisateur::enregistrer($fiche, $id, $_POST);
            break;
        default:
            // Les salles, filières, matières et groupes utilisent le même traitement.
            $fiche->sauvegarder($fiche->valeurs($_POST));
    }
} else {
    throw new DomainException('Action inconnue.');
}

// Ne valider que si les effectifs sont compatibles avec les salles.
Examen::verifierCapacites();
$db->commit();
retour($destination, $message);
