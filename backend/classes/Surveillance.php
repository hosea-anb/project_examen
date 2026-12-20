<?php
class Surveillance {
    // Seuls les enseignants qui ont un rôle sont affectés.
    public static function affecter($id, $profs) {
        foreach ($profs as $prof=>$role) {
            if ($role === '') continue;
            verifier(in_array($role,['PRINCIPAL','SECONDAIRE'],true),'Rôle inconnu.');
            requete('INSERT INTO surveillance(id_enseignant,id_examen,role_surveillance) VALUES(?,?,?)',
                    [entier($prof),$id,$role]);
        }
    }

    public static function repondre($prof,$numero,$action) {
        global $db;
        // Compatibilité avec les installations V2.
        if (!$db->query("SHOW COLUMNS FROM surveillance LIKE 'reponse'")->fetch()) {
            $db->exec(file_get_contents(dirname(RACINE).'/database/migrations/migration_emsi.sql'));
        }
        $db->beginTransaction();
        $mission=requete("SELECT s.id_examen FROM surveillance s JOIN examen e USING(id_examen)
            WHERE id_enseignant=? AND id_examen=? AND statut<>'ANNULE'
            AND TIMESTAMP(date_examen,heure_debut) + INTERVAL duree MINUTE > ? FOR UPDATE",
            [$prof,$numero,date('Y-m-d H:i:s')])->fetch();
        verifier($mission,'Cette surveillance n’est plus disponible.');
        requete('UPDATE surveillance SET reponse=? WHERE id_enseignant=? AND id_examen=?',
            [$action,$prof,$numero]);
        journaliser($action,'surveillance',$numero);
        $db->commit();
    }
}
