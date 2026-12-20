<?php
// Arrêter le traitement si une règle métier n'est pas respectée.
function verifier($condition, $message) {
    if (!$condition) throw new DomainException($message);
}

function entier($valeur) {
    verifier(filter_var($valeur, FILTER_VALIDATE_INT) !== false && $valeur > 0, 'Nombre entier positif attendu.');
    return (int)$valeur;
}

function journaliser($operation, $objet, $id) {
    global $moi;
    requete('INSERT INTO journal(auteur,operation,objet,reference_id) VALUES(?,?,?,?)',
            [$moi['login'], $operation, $objet, $id]);
}

// L'API renvoie uniquement des données, jamais une page HTML.
function repondre($donnees, $statut = 200) {
    http_response_code($statut);
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// Le navigateur ouvrira la page indiquée après une écriture réussie.
function retour($page, $message = '') {
    $_SESSION['info'] = $message;
    repondre(['destination' => $page]);
}
