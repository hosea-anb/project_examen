<?php
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../includes/db.php';
try {
    $tables=lire('SELECT table_name FROM user_tables');
    if (!$tables) {
        $sql=file_get_contents(__DIR__.'/../sql/base_de_donnees_projet_examens_sans_session.sql');
        $sql=preg_replace('~/\*.*?\*/|--[^\r\n]*~s','',$sql);
        foreach(explode(';',$sql) as $stmt) {
            if(trim($stmt)!=='') requete(trim($stmt));
        }
    }
    verifier(count(lire('SELECT table_name FROM user_tables'))>=12,'Schéma incomplet. Vérifiez Oracle.');
    echo "Base disponible.\n";
} catch(Throwable $e) {
    fwrite(STDERR,$e->getMessage()."\n");
    exit(1);
}
