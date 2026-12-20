<?php
// Exécuter en ligne de commande juste après l'import de la base de démonstration.
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/backend/includes/charger.php';
$moi=['login'=>'test'];

// Reproduire les deux étapes du contrôleur étudiant.
function sauverEleve($fiche, $eleve) {
    $etudiant = new Etudiant($fiche->valeurs($eleve));
    return $etudiant->enregistrer($fiche, $eleve);
}

$db->beginTransaction();
try {
    // Ces comptes sont temporaires. La transaction est annulée à la fin du test.
    $eleve=['prenom'=>'Sâra','nom'=>'Bennani','matricule'=>'TEST-01','id_groupe'=>1];
    $nouveau=new Fiche('etudiant',0);
    $login=sauverEleve($nouveau, $eleve);
    $id=requete('SELECT id_etudiant FROM utilisateur WHERE login=?',[$login])->fetchColumn();
    verifier($login==='Sara-BENNANI.emsi' && !CompteEtudiant::trouver($id)['actif'],'T13');
    echo "OK T13 Identifiant réservé sans accès\n";
    $eleve['matricule']='TEST-02';
    verifier(sauverEleve($nouveau, $eleve)==='Sara-BENNANI2.emsi','T14');
    echo "OK T14 Homonymes\n";
    $fiche=new Fiche('etudiant',$id);
    $eleve['matricule']='TEST-03';
    $eleve['nom']='El Amrani';
    $eleve['mot_de_passe']=bin2hex(random_bytes(12));
    verifier(sauverEleve($fiche, $eleve)===$login && CompteEtudiant::trouver($id)['actif'],'T15');
    echo "OK T15 Activation et stabilité de l’identifiant\n";
    sauverEleve($fiche, ['suspendre'=>1]+$eleve);
    verifier(!CompteEtudiant::trouver($id)['actif'] && CompteEtudiant::trouver($id)['login']===$login,'T16');
    echo "OK T16 Suspension avec conservation de l’identifiant\n";
} finally {
    $db->rollBack();
}
