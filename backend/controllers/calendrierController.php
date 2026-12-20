<?php
if (!defined('RACINE')) exit;

// Filtrer le planning déjà limité aux droits du compte connecté.
$filtres=['id_groupe'=>'classe','id_matiere'=>'matière','id_salle'=>'salle','date'=>'date'];
if ($etudiant) unset($filtres['id_groupe']);
else $filtres['id_enseignant']='surveillant';
$selection=array_intersect_key($_GET,$filtres);
$selection=array_filter($selection);
if ($etudiant) foreach (['id_matiere','id_salle'] as $cle) {
    $options[$cle]=array_intersect_key($options[$cle],array_flip(array_column($planning,$cle)));
}
$visible=[];
foreach ($planning as $n=>$e) {
    if (isset($selection['id_groupe']) && !in_array($selection['id_groupe'],$e['groupes'])) continue;
    if (isset($selection['id_enseignant']) && !isset($e['profs'][$selection['id_enseignant']])) continue;
    if (isset($selection['id_matiere']) && $selection['id_matiere']!=$e['id_matiere']) continue;
    if (isset($selection['id_salle']) && $selection['id_salle']!=$e['id_salle']) continue;
    if (isset($selection['date']) && $selection['date']!==$e['date_examen']) continue;
    $visible[]=$e;
}
$cible=$selection['date'] ?? $_GET['semaine'] ?? ($selection?($visible[0]['date_examen'] ?? $ancre):$ancre);
if (!is_string($cible) || !preg_match('/^\d{4}-\d\d-\d\d$/',$cible) || !strtotime($cible)) $cible=$ancre;
$lundi=strtotime('monday this week',strtotime($cible));
$semaine=[];
for ($i=0;$i<7;$i++) $semaine[date('Y-m-d',$lundi+$i*86400)]=[];
foreach ($visible as $e) if (isset($semaine[$e['date_examen']])) $semaine[$e['date_examen']][]=$e;
foreach ($semaine as $date=>$items) {
    if (date('N',strtotime($date))>5 && !$items && $date!==$cible) unset($semaine[$date]);
}
unset($selection['date']);
