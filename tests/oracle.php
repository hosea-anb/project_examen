<?php
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../includes/db.php';
require __DIR__.'/../includes/catalogue.php';
require __DIR__.'/../includes/examens.php';
function identifiant($table,$colonne,$valeur) {
    $rows=lire("SELECT id_$table FROM $table WHERE $colonne=:v",['v'=>$valeur]);
    verifier(count($rows)===1,"Jeu initial indisponible ($valeur).");
    return $rows[0]["id_$table"];
}
function conflit($p,$id,$mot) {
    try {planifier($p,$id,false);}
    catch(Rejet $e) {
        if ($e->getCode()===409 && str_contains($e->getMessage(),$mot)) {
            echo "OK $mot\n";
            return;
        }
        throw $e;
    }
    throw new Exception("Conflit ignoré ($mot)");
}
try {
    $c=db();
    try {
        requete('LOCK TABLE examen IN EXCLUSIVE MODE WAIT 5');
        $a=identifiant('salle','numero','A101');
        $b=identifiant('salle','numero','A102');
        $g1=identifiant('groupe','nom_groupe','GI1');
        $g2=identifiant('groupe','nom_groupe','GI2');
        $karim=identifiant('enseignant','email','karim.amrani@example.com');
        $p=['id_matiere'=>identifiant('matiere','code','RES101'),'id_salle'=>$b,'groupes'=>[$g2],
            'surveillants'=>[],'date_examen'=>'2027-01-12','heure_debut'=>'10:00','duree'=>60,
            'type_examen'=>'Test '.bin2hex(random_bytes(6))];
        conflit(['id_salle'=>$a]+$p,null,'salle');
        conflit(['groupes'=>[$g1]]+$p,null,'classe');
        conflit(['groupes'=>[$g1,$g2]]+$p,null,'Capacité');
        planifier($p,null,false);
        $id=identifiant('examen','type_examen',$p['type_examen']);
        conflit(['surveillants'=>[$karim]]+$p,$id,'surveillant');
        $p['heure_debut']='11:00';
        $p['surveillants']=[$karim];
        planifier($p,$id,false);
        $e=array_column(examens(),null,'id_examen')[$id];
        verifier($e['statut']==='MODIFIE' && in_array($karim,$e['surveillants']) && in_array($g2,$e['groupes']),'Associations incorrectes.');
        planifier([],$id,true);
        verifier(lire('SELECT statut FROM examen WHERE id_examen=:i',['i'=>$id])[0]['statut']==='ANNULE','Annulation incorrecte.');
        planifier($p,null,false);
        echo "OK création, modification, surveillance, annulation et réutilisation\n";
    } finally {
        if (!oci_rollback($c)) throw new Exception('Échec du retour arrière.');
    }
} catch(Throwable $e) {
    fwrite(STDERR,$e->getMessage()."\n");
    exit(1);
}
