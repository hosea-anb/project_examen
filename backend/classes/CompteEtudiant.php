<?php
// Une seule ligne utilisateur est associée à chaque fiche étudiant.
class CompteEtudiant {
    // Réserver au moins une lettre pour chaque nom et 5 caractères pour .emsi.
    public static function identifiant($prenom, $nom) {
        $prenom = mb_convert_case(self::nettoyer($prenom), MB_CASE_TITLE, 'UTF-8');
        $nom = mb_strtoupper(self::nettoyer($nom), 'UTF-8');
        $prenom = mb_substr($prenom, 0, 22, 'UTF-8');
        $base = "$prenom-$nom";
        $numero = 1;
        do {
            $fin = ($numero === 1 ? '' : $numero).'.emsi';
            $login = mb_substr($base, 0, 50-strlen($fin), 'UTF-8').$fin;
            $numero++;
        } while (requete('SELECT 1 FROM utilisateur WHERE login=?', [$login])->fetchColumn());
        return $login;
    }

    private static function nettoyer($texte) {
        $texte = mb_strtolower($texte, 'UTF-8');
        $texte = strtr($texte, ['à'=>'a','â'=>'a','ä'=>'a','ç'=>'c','é'=>'e','è'=>'e','ê'=>'e',
            'ë'=>'e','î'=>'i','ï'=>'i','ô'=>'o','ö'=>'o','ù'=>'u','û'=>'u','ü'=>'u','œ'=>'oe']);
        $texte = preg_replace('/[^\p{L}]+/u', '', $texte);
        verifier($texte !== '', 'Le nom et le prénom doivent contenir des lettres.');
        return $texte;
    }

    public static function trouver($id) {
        return requete("SELECT id_utilisateur,login,mot_de_passe<>'*' AS actif
                        FROM utilisateur WHERE id_etudiant=?", [$id])->fetch();
    }

    public static function enregistrer($id, $fiche, $form) {
        $ancien = self::trouver($id);
        $compte = array_intersect_key($fiche, array_flip(['prenom','nom','email','telephone']));
        // Le login reste stable même après une correction du nom ou du matricule.
        $compte['login'] = $ancien['login'] ?? self::identifiant($fiche['prenom'], $fiche['nom']);
        $mot = $form['mot_de_passe'] ?? '';
        if (isset($form['suspendre'])) {
            $compte['mot_de_passe'] = '*';
            journaliser('Accès retiré','etudiant',$id);
        } elseif ($mot !== '') {
            $compte['mot_de_passe'] = Auth::hacher($mot);
            journaliser(!empty($ancien['actif']) ? 'Mot de passe modifié' : 'Accès accordé','etudiant',$id);
        }
        if (!$ancien) {
            $compte['mot_de_passe'] ??= '*';
            $compte['id_etudiant'] = $id;
            $compte['id_role'] = requete("SELECT id_role FROM role WHERE libelle='ETUDIANT'")->fetchColumn();
        }
        Fiche::ecrire('utilisateur', $ancien['id_utilisateur'] ?? 0, $compte);
        return $compte['login'];
    }
}
