<?php
function minutes($heure) {
    [$h,$m]=explode(':',$heure);
    return $h*60+$m;
}
function verifierConflits($d,$id,$autres,$total,$capacite,$matiere) {
    $debut=minutes($d['heure_debut']);
    $fin=$debut+$d['duree'];
    verifier($fin<=1440,'L’épreuve doit finir au plus tard à minuit.');
    verifier($total<=$capacite,"Capacité insuffisante pour $matiere. $total étudiants pour $capacite places.",409);
    foreach($autres as $a) {
        if ($a['statut']==='ANNULE'||$a['id_examen']==$id||$a['date_examen']!==$d['date_examen']) continue;
        $t=minutes($a['heure_debut']);
        if ($t>=$fin || $t+$a['duree']<=$debut) continue;
        $motifs=[];
        if ($a['id_salle']==$d['id_salle']) $motifs[]='salle';
        if (array_intersect($d['groupes'],$a['groupes'])) $motifs[]='classe';
        if (array_intersect($d['surveillants'],$a['surveillants'])) $motifs[]='surveillant';
        if ($motifs) {
            $quoi=implode(', ',$motifs);
            throw new Rejet("Conflit ($quoi) avec {$a['titre']} n°{$a['id_examen']} le {$a['date_examen']} à {$a['heure_debut']}.",409);
        }
    }
}
function examens() {
    $rows=fiches('examen');
    associer($rows,'groupes','examen_groupe','id_examen','id_groupe');
    associer($rows,'surveillants','surveillance','id_examen','id_enseignant');
    return $rows;
}
function verifierCapacites() {
    $r=lire("SELECT e.id_examen,m.libelle FROM examen e
        JOIN matiere m ON m.id_matiere=e.id_matiere JOIN salle s ON s.id_salle=e.id_salle
        JOIN examen_groupe eg ON eg.id_examen=e.id_examen JOIN groupe g ON g.id_groupe=eg.id_groupe
        WHERE e.statut<>'ANNULE' GROUP BY e.id_examen,m.libelle,s.capacite HAVING SUM(g.effectif)>s.capacite");
    if ($r) throw new Rejet('Capacité dépassée pour '.$r[0]['libelle'].' n°'.$r[0]['id_examen'].'.',409);
}
function planifier($p,$id,$annuler) {
    if ($id) {
        $r=lire('SELECT statut FROM examen WHERE id_examen=:i',['i'=>$id]);
        verifier($r && $r[0]['statut']!=='ANNULE','Examen absent ou déjà annulé.',409);
    }
    if ($annuler) {
        verifier($id,'Examen requis.');
        requete("UPDATE examen SET statut='ANNULE' WHERE id_examen=:i",['i'=>$id]);
        return;
    }
    $d=valider('examen',$p,$id);
    $matieres=array_column(fiches('matiere'),'libelle','id_matiere');
    $salles=array_column(fiches('salle'),'capacite','id_salle');
    $classes=array_column(fiches('groupe'),'effectif','id_groupe');
    verifier(isset($matieres[$d['id_matiere']],$salles[$d['id_salle']]) &&
        !array_diff($d['groupes'],array_keys($classes)),'Matière, salle ou classe inconnue.');
    $total=array_sum(array_intersect_key($classes,array_flip($d['groupes'])));
    $autres=examens();
    foreach($autres as &$a) $a['titre']=$matieres[$a['id_matiere']];
    verifierConflits($d,$id,$autres,$total,$salles[$d['id_salle']],$matieres[$d['id_matiere']]);
    $groupes=$d['groupes'];
    $profs=$d['surveillants'];
    unset($d['groupes'],$d['surveillants']);
    $d['statut']=$id?'MODIFIE':'PLANIFIE';
    $id=enregistrer('examen',$d,$id);
    remplacer('examen_groupe','id_examen',$id,'id_groupe',$groupes);
    remplacer('surveillance','id_examen',$id,'id_enseignant',$profs);
}
