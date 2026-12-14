<?php
const ADMIN='ADMINISTRATEUR', GEST='GESTIONNAIRE', PROF='ENSEIGNANT';
session_start(['use_strict_mode'=>1,'cookie_httponly'=>1,'cookie_samesite'=>'Lax',
    'cookie_secure'=>isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
header('Cache-Control: no-store');
$_SESSION['csrf']??=bin2hex(random_bytes(32));
function compte($valeur,$login=false) {
    $champ=$login?'u.login':'u.id_utilisateur';
    return lire("SELECT u.id_utilisateur,u.prenom,u.nom,u.id_enseignant,u.mot_de_passe,r.libelle AS profil
        FROM utilisateur u JOIN role r ON r.id_role=u.id_role WHERE $champ=:v",['v'=>$valeur])[0]??null;
}
function connecter($p) {
    $u=compte(chaine($p['login']??'',50),true);
    verifier($u && is_string($p['mot_de_passe']??null) && password_verify($p['mot_de_passe'],$u['mot_de_passe']),
        'Identifiant ou mot de passe incorrect.',401);
    session_regenerate_id(true);
    $_SESSION=['id'=>$u['id_utilisateur'],'empreinte'=>hash('sha256',$u['mot_de_passe']),'csrf'=>bin2hex(random_bytes(32))];
    return sessionActive();
}
function sessionActive() {
    if (empty($_SESSION['id'])) return null;
    $u=compte($_SESSION['id']);
    if (!$u || hash('sha256',$u['mot_de_passe'])!==$_SESSION['empreinte'] ||
        !in_array($u['profil'],[ADMIN,GEST,PROF],true) || ($u['profil']===PROF && !$u['id_enseignant'])) {
        unset($_SESSION['id']);
        return null;
    }
    unset($u['mot_de_passe']);
    return $u;
}
function autoriser($u,$role) {
    verifier($u,'Reconnectez-vous pour continuer.',401);
    verifier($u['profil']===$role,'Accès refusé.',403);
}
