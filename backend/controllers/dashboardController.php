<?php
if (!defined('RACINE')) exit;

// Préparer les chiffres des cartes et des deux graphiques.
$dispo = Salle::libresMaintenant();
// La semaine proposée est celle de la prochaine épreuve.
$depart=$prochain['date_examen'] ?? date('Y-m-d');
$choix=$_GET['debut'] ?? '';
if (is_string($choix) && preg_match('/^\d{4}-\d\d-\d\d$/',$choix) && strtotime($choix)) $depart=$choix;
$lundi=(new DateTimeImmutable($depart))->modify('monday this week');
$volume=[];
for ($i=0;$i<7;$i++) $volume[$lundi->modify("+$i days")->format('Y-m-d')]=0;
foreach ($planning as $e) {
    if (isset($volume[$e['date_examen']])) $volume[$e['date_examen']]++;
}
$total=count($avenir);
$confirmes=$total-count($priorites);
$enAttente=count(array_diff_key($attente,$alertes,$manque));
$pourcent=$total ? round(100*$confirmes/$total,2) : 0;
$limite=$total ? round(100*($confirmes+$enAttente)/$total,2) : 0;
$stats=[
    ['planning','Épreuves à venir',$total,'cal'],
    [$admin?'salle':'planning','Salles libres maintenant',$dispo,'porte'],
    ['suivi','Surveillants affectés',count($affectes),'personnes'],
    ['alertes','Alertes à traiter',count($priorites),'cloche']
];
