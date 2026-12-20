<?php
if (!defined('RACINE')) exit;

// Répartir les épreuves entre planning, historique et annulations.
$planning = [];
$passes = [];
$annules = [];

// L’étudiant ne reçoit que les examens de sa classe.
$sql="SELECT e.*,m.libelle,s.numero,LEFT(heure_debut,5) debut,
      TIME_FORMAT(ADDTIME(heure_debut,SEC_TO_TIME(duree*60)),'%H:%i') fin
      FROM examen e JOIN matiere m USING(id_matiere) JOIN salle s USING(id_salle) WHERE 1=1";
$params=[];
if (!$gestion) $sql.=" AND statut<>'ANNULE'";
if ($etudiant) {
    $sql.=' AND id_examen IN (SELECT id_examen FROM examen_groupe WHERE id_groupe=?)';
    $params[]=$moi['id_groupe'];
}
if ($page==='missions') {
    $sql.=' AND id_examen IN (SELECT id_examen FROM surveillance WHERE id_enseignant=?)';
    $params[]=$moi['id_enseignant'];
}
foreach (lignes($sql.' ORDER BY date_examen,heure_debut,id_examen',$params) as $e) {
    $n=$e['id_examen'];
    $e['groupes']=$etudiant ? [$moi['id_groupe']] :
        requete('SELECT id_groupe FROM examen_groupe WHERE id_examen=?',[$n])->fetchAll(PDO::FETCH_COLUMN);
    $e['classes']=implode(', ',array_map(fn($g)=>$groupesNoms[$g],$e['groupes']));
    $e['profs']=[];
    if (!$etudiant) {
        foreach (lignes('SELECT * FROM surveillance WHERE id_examen=?',[$n]) as $s) {
            $e['profs'][$s['id_enseignant']]=$s['reponse'] ?? 'ATTENTE';
        }
    }
    if ($e['statut']==='ANNULE') $annules[$n]=$e;
    else {
        $planning[$n]=$e;
        if (strtotime($e['date_examen'].' '.$e['debut'])+60*$e['duree']<=time()) $passes[$n]=$e;
    }
}
$avenir=array_diff_key($planning,$passes);
$prochain=reset($avenir);
$reference=$prochain ?: end($planning);
$ancre=$reference['date_examen'] ?? date('Y-m-d');
$alertes=[];
$manque=[];
$attente=[];
$affectes=[];
foreach ($avenir as $n=>$e) {
    if (!$e['profs']) $manque[$n]='Surveillant manquant';
    foreach ($e['profs'] as $k=>$rep) {
        if ($rep==='INDISPONIBLE') $alertes[$n]='Indisponibilité signalée';
        else $affectes[$k]=true;
        if ($rep==='ATTENTE') $attente[$n]='Présence à confirmer';
    }
}

// Une épreuve ne compte qu'une fois, même si deux surveillants sont en attente.
$priorites = $alertes + $manque + $attente;
if ($page === 'alertes') {
    foreach ($avenir as $n=>$e) {
        if ($e['statut']==='MODIFIE') $priorites[$n] ??= 'Examen modifié';
    }
    foreach ($annules as $n=>$e) $priorites[$n]='Examen annulé';
}
