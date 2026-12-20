<?php
class Fiche {
    private $table;
    private $id;

    public function __construct($table, $id) {
        $this->table = $table;
        $this->id = $id;
    }

    // Les colonnes viennent du modèle PHP. Seules les valeurs viennent du formulaire.
    public static function ecrire($table, $id, $donnees) {
        global $db;
        $colonnes=implode('=?, ',array_keys($donnees)).'=?';
        $valeurs=array_values($donnees);
        if ($id) {
            $valeurs[]=$id;
            requete("UPDATE $table SET $colonnes WHERE id_$table=?", $valeurs);
        } else {
            requete("INSERT INTO $table SET $colonnes",$valeurs);
            $id=(int)$db->lastInsertId();
        }
        return $id;
    }

    // Lire uniquement les champs définis dans includes/champs.php.
    public function valeurs($form) {
        global $champs;
        $table = $this->table;
        $donnees=[];
        foreach ($champs[$table] as $nom=>$label) {
            $v=trim($form[$nom] ?? '');
            verifier($v!=='' || !obligatoire($table,$nom), "Champ obligatoire – $label.");
            if ($nom==='email' && $v!=='') verifier(filter_var($v,FILTER_VALIDATE_EMAIL),'E-mail incorrect.');
            if (in_array($nom,['capacite','effectif']) && !($nom==='effectif' && $v==='0')) entier($v);
            if ($nom==='coefficient') verifier(is_numeric($v) && $v>0,'Coefficient incorrect.');
            $donnees[$nom]=$v==='' ? null : $v;
        }
        return $donnees;
    }

    public function sauvegarder($donnees) {
        $numero = self::ecrire($this->table, $this->id, $donnees);
        $operation = $this->id ? 'Modification' : 'Création';
        journaliser($operation, $this->table, $numero);
        return $numero;
    }

    public function verifierModification($moi,$form) {
        $table=$this->table;
        $fiche=requete("SELECT * FROM $table WHERE id_$table=?",[$this->id])->fetch();
        verifier($fiche && ($fiche['statut'] ?? '')!=='ANNULE','Fiche indisponible.');
        if ($table!=='utilisateur') return;
        verifier(!$fiche['id_etudiant'],'Passer par la fiche étudiant.');
        if ($this->id==$moi['id_utilisateur']) {
            verifier($form['action']==='sauver' && $fiche['id_role']==($form['id_role'] ?? ''),
                'Conserve ton compte et ton rôle administrateur.');
        }
    }

    public function retirer() {
        $table=$this->table;
        if ($table==='examen') {
            requete("UPDATE examen SET statut='ANNULE' WHERE id_examen=?",[$this->id]);
            journaliser('Annulation','examen',$this->id);
            return;
        }
        if ($table==='enseignant') {
            verifier(!requete('SELECT 1 FROM utilisateur WHERE id_enseignant=?',[$this->id])->fetchColumn(),
                'Un compte utilise cet enseignant.');
        }
        requete("DELETE FROM $table WHERE id_$table=?",[$this->id]);
        journaliser('Suppression',$table,$this->id);
    }
}
