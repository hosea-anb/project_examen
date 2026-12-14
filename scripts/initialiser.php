<?php
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../includes/db.php';
try {
    $codes=transaction(function(){
        $codes=[];
        foreach (['admin','karim.amrani','gestionnaire'] as $login) {
            $r=lire('SELECT mot_de_passe FROM utilisateur WHERE login=:l',['l'=>$login])[0]??null;
            if ($r && $r['mot_de_passe']!=='A_REMPLACER_PAR_UN_MOT_DE_PASSE_HASH') continue;
            $codes[$login]=bin2hex(random_bytes(10));
            $params=['l'=>$login,'h'=>password_hash($codes[$login],PASSWORD_DEFAULT)];
            if ($r) requete('UPDATE utilisateur SET mot_de_passe=:h WHERE login=:l',$params);
            else {
                verifier($login==='gestionnaire','Importez le script SQL original avant cette étape.');
                requete("INSERT INTO utilisateur(nom,prenom,email,login,mot_de_passe,id_role)
                    VALUES ('Examens','Service','gestionnaire@example.com',:l,:h,
                    (SELECT id_role FROM role WHERE libelle='GESTIONNAIRE')) RETURNING id_utilisateur INTO :nouvel_id",$params,$id);
            }
        }
        return $codes;
    });
    foreach ($codes as $login=>$code) echo "$login  $code\n";
    if (!$codes) echo "Comptes déjà initialisés.\n";
} catch(Throwable $e) {
    fwrite(STDERR,$e instanceof Rejet?$e->getMessage():"Échec de l’initialisation.");
    exit(1);
}
