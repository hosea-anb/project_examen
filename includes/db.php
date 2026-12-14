<?php
ini_set('display_errors','0');
date_default_timezone_set('Africa/Casablanca');
class Rejet extends RuntimeException {}
function verifier($ok, $message, $code=422) {
    if (!$ok) throw new Rejet($message, $code);
}
function db() {
    static $c;
    if ($c) return $c;
    $path=__DIR__.'/../config/oracle.php';
    verifier(is_file($path) && function_exists('oci_connect'), 'Vérifiez la configuration Oracle et l’extension OCI8.',503);
    $cfg=require $path;
    $c=@oci_connect($cfg['user'],$cfg['password'],$cfg['dsn'],'AL32UTF8');
    verifier($c,'Connexion Oracle impossible. Vérifiez le service et les identifiants.',503);
    requete("ALTER SESSION SET NLS_NUMERIC_CHARACTERS = '.,'");
    return $c;
}
function erreurOracle($s) {
    $e=oci_error($s);
    error_log('Oracle '.($e['code']??'inconnu'));
    $msg=match($e['code']??0) {
        1=>'Valeur déjà utilisée. Vérifiez les champs uniques et les liens.',
        2292=>'Suppression impossible. Des données dépendent de cette fiche.',
        2291=>'Référence introuvable. Actualisez la page.',
        12899=>'Un champ dépasse la taille autorisée par Oracle.',
        54,30006=>'Modification en cours. Réessayez dans un instant.',
        default=>'Opération Oracle impossible. Consultez le journal du serveur.'
    };
    throw new Rejet($msg,409);
}
function requete($sql,$params=[], &$id=null) {
    $s=@oci_parse(db(),$sql);
    if (!$s) erreurOracle(db());
    foreach ($params as $k=>&$v)
        if (!@oci_bind_by_name($s,':'.$k,$v)) erreurOracle($s);
    if (str_contains($sql,'INTO :nouvel_id'))
        if (!oci_bind_by_name($s,':nouvel_id',$id,40)) erreurOracle($s);
    if (!@oci_execute($s,OCI_NO_AUTO_COMMIT)) erreurOracle($s);
    return $s;
}
function lire($sql,$params=[]) {
    $s=requete($sql,$params);
    $rows=[];
    while ($r=oci_fetch_assoc($s)) $rows[]=array_change_key_case($r);
    if (oci_error($s)) erreurOracle($s);
    return $rows;
}
function transaction(callable $fn) {
    $c=db();
    try {
        // Un seul rédacteur pour le mini-projet, y compris les changements de capacité.
        requete('LOCK TABLE examen IN EXCLUSIVE MODE WAIT 5');
        $result=$fn();
        if (!@oci_commit($c)) erreurOracle($c);
        return $result;
    } catch(Throwable $e) {
        oci_rollback($c);
        throw $e;
    }
}
