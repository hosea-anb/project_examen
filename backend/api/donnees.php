<?php
if (!defined('RACINE')) exit;

// Envoyer uniquement les données utiles à la page demandée.
$data = compact('page', 'titre', 'actif', 'edition', 'id', 'menu', 'moi', 'admin', 'gestion', 'prof', 'etudiant');
$data['jeton'] = $_SESSION['jeton'];
$data['info'] = $_SESSION['info'] ?? '';
unset($_SESSION['info']);
if (!$moi) return;

$data['maintenant'] = date('Y-m-d H:i');
if ($etudiant) $data['classe'] = $groupesNoms[$moi['id_groupe']];
if ($gestion && isset($alertes)) $data['compteur'] = count($alertes + $manque + $attente);

if ($edition || isset($titres[$page])) {
    $data['table'] = $table;
    $data['champs'] = $champs[$table];
    $data['options'] = $options;
}
if ($edition) {
    $data['indisponible'] = $indisponible;
    if ($indisponible) return;
    $data['fiche'] = array_intersect_key($fiche, $champs[$table]);
    $data['obligatoires'] = [];
    foreach ($champs[$table] as $nom => $label) {
        if (obligatoire($table, $nom)) $data['obligatoires'][] = $nom;
    }
    if ($table === 'etudiant') $data['compte'] = $compte;
    if ($table === 'enseignant') $data['cours'] = $cours;
    if ($table === 'examen') {
        $data += compact('groupes', 'profs', 'effectifs', 'salles', 'reponsesActuelles');
        $data['examens'] = $creneaux;
    }
} elseif (isset($liste)) {
    $data['liste'] = $liste;
} elseif ($page === 'planning') {
    $data += compact('filtres', 'selection', 'semaine');
    $data['options'] = array_intersect_key($options, $filtres);
    $data['lundi'] = date('Y-m-d', $lundi);
    $data['alertes'] = $gestion ? $alertes : [];
} elseif ($etudiant || $prof) {
    if ($page === 'mes' || $page === 'missions') {
        // Les clés numériques des objets JSON seraient retriées par le navigateur.
        $data['avenir'] = array_values($avenir);
        $data['passes'] = array_reverse(array_values($passes));
    }
} elseif ($page === 'accueil') {
    $data += compact('volume', 'stats', 'total', 'confirmes', 'enAttente', 'pourcent', 'limite',
                     'alertes', 'manque', 'attente', 'priorites');
    $data['avenir'] = array_values($avenir);
    $data['priorite'] = array_key_first($priorites);
} elseif ($page === 'annulations') {
    $data['annules'] = array_values($annules);
} elseif ($page === 'suivi' || $page === 'alertes') {
    $data += compact('alertes', 'manque', 'attente');
    $data['enseignants'] = $options['id_enseignant'];
    $data['avenir'] = array_values($avenir);
    if ($page === 'alertes') {
        $data += compact('priorites', 'annules');
        $data['ordre'] = array_keys($priorites);
    }
}
