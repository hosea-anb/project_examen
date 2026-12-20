<?php
// Exécuter en ligne de commande juste après l'import de la base de démonstration.
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/backend/includes/charger.php';
$moi=['login'=>'test'];
$exemple=['date_examen'=>'2027-01-12','heure_debut'=>'10:30','duree'=>60,
    'type_examen'=>'DS','id_matiere'=>1,'id_salle'=>2,'groupes'=>[2],'surveillants'=>[]];

function essai($titre,$changements,$attendu='', $id=0) {
    global $exemple;
    requete('SAVEPOINT debut_test');
    $resultat='';
    try {
        Examen::enregistrer($id,$changements+$exemple);
        Examen::verifierCapacites();
    } catch (DomainException $e) {
        $resultat=$e->getMessage();
    }
    requete('ROLLBACK TO SAVEPOINT debut_test');
    if ($attendu==='' ? $resultat!=='' : !str_contains($resultat,$attendu)) {
        throw new Exception("Échec $titre. Obtenu – ".($resultat ?: 'accepté'));
    }
    echo "OK $titre".PHP_EOL;
}

$db->beginTransaction();
try {
    essai('T01 Salle',['id_salle'=>1],'Salle occupée');
    essai('T02 Groupe',['groupes'=>[1]],'Groupe déjà pris');
    essai('T03 Enseignant',['surveillants'=>[1=>'SECONDAIRE']],'Surveillant déjà pris');
    essai('T04 Capacité',['heure_debut'=>'11:00','groupes'=>[1,2]],'Capacité insuffisante');
    essai('T05 Créneaux adjacents',['heure_debut'=>'11:00','groupes'=>[1],'id_salle'=>1]);
    essai('T06 En parallèle sans ressource commune',[]);
    essai('T07 Deux groupes en amphi',['heure_debut'=>'11:00','id_salle'=>3,'groupes'=>[1,2]]);
    essai('T08 Modification sans auto-conflit',['id_salle'=>1,'groupes'=>[1]],'',1);
    essai('T09 Minuit dépassé',['heure_debut'=>'23:30'],'minuit');
    essai('T10 Groupe obligatoire',['groupes'=>[]],'au moins');
    essai('T11 Date impossible',['date_examen'=>'2027-02-30'],'Date incorrecte');
    requete("UPDATE examen SET statut='ANNULE' WHERE id_examen=1");
    essai('T12 Libération après annulation',['id_salle'=>1,'groupes'=>[1],'surveillants'=>[1=>'PRINCIPAL']]);
} finally {
    $db->rollBack();
}
