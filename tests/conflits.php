<?php
require __DIR__.'/../includes/db.php';
require __DIR__.'/../includes/catalogue.php';
require __DIR__.'/../includes/examens.php';
$base=['id_examen'=>1,'titre'=>'BD101','statut'=>'PLANIFIE','date_examen'=>'2027-01-12','heure_debut'=>'09:00',
    'duree'=>120,'id_salle'=>1,'groupes'=>['1'],'surveillants'=>['1']];
$nouveau=['heure_debut'=>'10:00','duree'=>60,'id_salle'=>2,'groupes'=>[2],'surveillants'=>[2]]+$base;
function essai($nom,$change=[],$attendu=null,$id=null,$total=28,$ancien=[]) {
    global $nouveau,$base;
    try {
        verifierConflits($change+$nouveau,$id,[$ancien+$base],$total,30,'RES101');
        if ($attendu) throw new Exception("Conflit ignoré ($nom)");
    } catch(Rejet $e) {
        if (!$attendu || !str_contains($e->getMessage(),$attendu)) throw $e;
    }
    echo "OK $nom\n";
}
essai('ressources différentes');
essai('salle',['id_salle'=>1],'salle');
essai('classe',['groupes'=>[2,1]],'classe');
essai('surveillant',['surveillants'=>[1]],'surveillant');
essai('capacité',[],'Capacité',null,58);
essai('capacité exacte',[],null,null,30);
essai('modification de soi',['id_salle'=>1],null,1);
essai('annulation',['id_salle'=>1],null,null,28,['statut'=>'ANNULE']);
essai('créneaux adjacents',['heure_debut'=>'11:00','id_salle'=>1]);
essai('autre jour',['date_examen'=>'2027-01-13','id_salle'=>1]);
essai('englobe',['heure_debut'=>'08:00','duree'=>240,'id_salle'=>1],'BD101');
essai('minuit dépassé',['heure_debut'=>'23:30'],'minuit');
