<?php
// Chaque champ décrit le contrôle HTML et la validation serveur.
// Une taille négative indique un texte facultatif.
function schema() {
    $personne=['nom'=>50,'prenom'=>50,'email'=>-100,'telephone'=>-20];
    return [
        'filiere'=>['libelle'=>100],
        'groupe'=>['nom_groupe'=>50,'id_filiere'=>'ref','niveau'=>-30,'effectif'=>'effectif'],
        'matiere'=>['code'=>20,'libelle'=>100,'coefficient'=>'decimal'],
        'salle'=>['numero'=>20,'capacite'=>'positif','batiment'=>-50,'type_salle'=>-30],
        'etudiant'=>['matricule'=>30]+$personne+['date_naissance'=>'date','id_groupe'=>'ref'],
        'enseignant'=>$personne+['grade'=>-50,'specialite'=>-100,'matieres'=>'liste'],
        'utilisateur'=>['login'=>50,'email'=>100]+$personne+['id_role'=>'ref','id_enseignant'=>'option','mot_de_passe'=>'secret'],
        'examen'=>['id_matiere'=>'ref','type_examen'=>30,'date_examen'=>'jour','heure_debut'=>'heure',
            'duree'=>'positif','id_salle'=>'ref','groupes'=>'liste','surveillants'=>'liste']
    ];
}
function chaine($v,$max) {
    verifier(is_string($v) && !str_contains($v,"\0") && strlen(trim($v))<=$max,"Texte invalide ou supérieur à $max octets.");
    return trim($v);
}
function entier($v,$min=1,$max=PHP_INT_MAX) {
    verifier((is_int($v)||is_string($v)) && filter_var($v,FILTER_VALIDATE_INT,
        ['options'=>['min_range'=>$min,'max_range'=>$max]])!==false,"Entier attendu entre $min et $max.");
    return (int)$v;
}
function valider($table,$p,$id) {
    $data=[];
    foreach(schema()[$table] as $k=>$t) {
        $v=$p[$k]??'';
        if (is_int($t)) {
            $v=chaine($v,abs($t));
            verifier($v!=='' || $t<0,'Complétez les champs obligatoires.');
            if ($k==='email' && $v!=='') verifier(filter_var($v,FILTER_VALIDATE_EMAIL),'Adresse électronique invalide.');
        } elseif ($t==='liste') {
            verifier(is_array($v) && array_is_list($v),'Liste attendue.');
            $v=array_values(array_unique(array_map(fn($i)=>entier($i),$v)));
            verifier($k!=='groupes'||$v,'Sélectionnez une classe au minimum.');
        } elseif ($t==='secret') {
            if ($id && $v==='') continue;
            verifier(is_string($v) && !str_contains($v,"\0") && strlen(trim($v))>=10 && strlen($v)<=72,'Mot de passe de 10 à 72 octets requis.');
            $v=password_hash($v,PASSWORD_DEFAULT);
        } elseif ($t==='decimal') {
            verifier(is_scalar($v) && preg_match('/^\d{1,2}(\.\d{1,2})?$/D',(string)$v) && $v>0,'Coefficient attendu de 0,01 à 99,99.');
        } elseif ($t==='jour'||$t==='date') {
            if ($t==='date' && $v==='') $v=null;
            else {
                $v=chaine($v,10);
                verifier(preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$v,$m) && checkdate($m[2],$m[3],$m[1]),'Date invalide.');
                if ($t==='date') verifier($v<=date('Y-m-d'),'Naissance dans le futur.');
            }
        } elseif ($t==='heure') {
            verifier(is_string($v) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D',$v),'Heure invalide.');
        } elseif ($t==='option' && $v==='') $v=null;
        else $v=entier($v,$t==='effectif'?0:1,in_array($t,['ref','option'])?PHP_INT_MAX:9999);
        $data[$k]=$v;
    }
    return $data;
}
function fiches($table) {
    $cols=[];
    foreach(schema()[$table] as $k=>$t) {
        if ($t==='secret'||$t==='liste') continue;
        $cols[]=in_array($t,['jour','date'])?"TO_CHAR($k,'YYYY-MM-DD') AS $k":$k;
    }
    if ($table==='examen') $cols[]='statut';
    return lire("SELECT id_$table,".implode(',',$cols)." FROM $table ORDER BY ".($table==='examen'?'date_examen,heure_debut':"id_$table"));
}
function associer(&$rows,$champ,$table,$parent,$enfant) {
    $liens=[];
    foreach(lire("SELECT $parent,$enfant FROM $table") as $r) $liens[$r[$parent]][]=$r[$enfant];
    foreach($rows as &$row) $row[$champ]=$liens[$row[$parent]]??[];
}
function remplacer($table,$parent,$id,$enfant,$liste) {
    requete("DELETE FROM $table WHERE $parent=:p",['p'=>$id]);
    foreach($liste as $val) requete("INSERT INTO $table ($parent,$enfant) VALUES (:p,:v)",['p'=>$id,'v'=>$val]);
}
// Les noms SQL viennent exclusivement du schéma interne.
function enregistrer($table,$data,$id) {
    $params=$values=$sets=[];
    foreach ($data as $k=>$v) {
        $b='b'.count($params);
        $params[$b]=$v;
        $expr=str_starts_with($k,'date_')?"TO_DATE(:$b,'YYYY-MM-DD')":":$b";
        $values[]=$expr;
        $sets[]="$k=$expr";
    }
    if (!$id) {
        requete("INSERT INTO $table (".implode(',',array_keys($data)).') VALUES ('.implode(',',$values).") RETURNING id_$table INTO :nouvel_id",$params,$id);
    } else {
        $s=requete("UPDATE $table SET ".implode(',',$sets)." WHERE id_$table=:cle",$params+['cle'=>$id]);
        verifier(oci_num_rows($s)===1,'Fiche introuvable.',404);
    }
    return $id;
}
function administrer($table,$id,$p,$suppression,$u) {
    autoriser($u,ADMIN);
    verifier(isset(schema()[$table]) && $table!=='examen','Rubrique inconnue.');
    $soi=$table==='utilisateur' && $id==$u['id_utilisateur'];
    if ($suppression) {
        verifier($id && !$soi,'Impossible de supprimer votre compte actif.');
        if ($table==='enseignant') {
            verifier(!lire('SELECT id_utilisateur FROM utilisateur WHERE id_enseignant=:i',['i'=>$id]),'Dissociez d’abord le compte de cet enseignant.');
            remplacer('enseignement','id_enseignant',$id,'id_matiere',[]);
        }
        $s=requete("DELETE FROM $table WHERE id_$table=:i",['i'=>$id]);
        verifier(oci_num_rows($s)===1,'Fiche introuvable.',404);
        return;
    }
    $d=valider($table,$p,$id);
    if ($table==='utilisateur') {
        $role=lire('SELECT libelle FROM role WHERE id_role=:i',['i'=>$d['id_role']])[0]['libelle']??'';
        verifier(in_array($role,[ADMIN,GEST,PROF]) && (!$soi||$role===ADMIN),'Rôle invalide ou changement de votre propre rôle.');
        verifier(($role===PROF)===($d['id_enseignant']!==null),'Seul un compte enseignant doit être associé à un enseignant.');
    }
    $liens=$d['matieres']??[];
    unset($d['matieres']);
    $id=enregistrer($table,$d,$id);
    if ($table==='enseignant') remplacer('enseignement','id_enseignant',$id,'id_matiere',$liens);
    if (in_array($table,['salle','groupe'])) verifierCapacites();
}
