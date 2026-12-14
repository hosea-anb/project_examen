<?php
require __DIR__.'/../includes/db.php';
require __DIR__.'/../includes/auth.php';
require __DIR__.'/../includes/catalogue.php';
require __DIR__.'/../includes/examens.php';
header('Content-Type: application/json; charset=utf-8');
function planning($u,$classe) {
    $admin=($u['profil']??'')===ADMIN;
    $data=['user'=>$u,'schema'=>$admin?schema():(($u['profil']??'')===GEST?['examen'=>schema()['examen']]:[])];
    foreach(['filiere','groupe','matiere','salle'] as $t) $data[$t]=fiches($t);
    if ($admin) {
        $data['role']=lire('SELECT id_role,libelle FROM role');
        foreach(['utilisateur','etudiant','enseignant'] as $t) $data[$t]=fiches($t);
        associer($data['enseignant'],'matieres','enseignement','id_enseignant','id_matiere');
    } elseif ($u) $data['enseignant']=lire('SELECT id_enseignant,prenom,nom FROM enseignant ORDER BY nom');
    $data['examen']=[];
    if ($u || $classe) {
        foreach(examens() as $e) {
            if (!$u) {
                if (!in_array($classe,$e['groupes'])) continue;
                $e['groupes']=[(string)$classe];
                unset($e['surveillants']);
            }
            $data['examen'][]=$e;
        }
    }
    return $data;
}
function traiter() {
    if ($_SERVER['REQUEST_METHOD']==='GET') {
        $classe=empty($_GET['classe'])?null:entier($_GET['classe']);
        return planning(sessionActive(),$classe);
    }
    verifier($_SERVER['REQUEST_METHOD']==='POST','Méthode refusée.',405);
    verifier(hash_equals($_SESSION['csrf'],$_SERVER['HTTP_X_CSRF_TOKEN']??''),'Session expirée. Rechargez la page.',403);
    $p=json_decode(file_get_contents('php://input'),true);
    verifier(is_array($p),'Données invalides.');
    $action=$p['action']??'';
    if ($action==='connexion') {
        verifier(connecter($p),'Compte sans rattachement valide.',403);
        return [];
    }
    if ($action==='sortie') {
        $_SESSION=[];
        session_destroy();
        return [];
    }
    return transaction(function() use ($p,$action) {
        $u=sessionActive();
        $id=isset($p['id'])?entier($p['id']):null;
        $table=$p['table']??'';
        verifier(is_string($table) && in_array($action,['sauver','supprimer','annuler'],true),'Action inconnue.');
        if ($table==='examen') {
            autoriser($u,GEST);
            verifier($action!=='supprimer','Utilisez l’annulation.');
            planifier($p,$id,$action==='annuler');
        } else {
            verifier($action!=='annuler','Action inconnue.');
            administrer($table,$id,$p,$action==='supprimer',$u);
        }
        return [];
    });
}
try {
    $result=traiter();
    echo json_encode($result+['csrf'=>$_SESSION['csrf']??''],JSON_THROW_ON_ERROR);
} catch(Throwable $e) {
    $known=$e instanceof Rejet;
    http_response_code($known?$e->getCode():500);
    if (!$known) error_log(get_class($e).' dans '.basename($e->getFile()).' ligne '.$e->getLine());
    echo json_encode(['erreur'=>$known?$e->getMessage():'Erreur interne du serveur.']);
}
