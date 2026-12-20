<?php
class Utilisateur {
    // Les comptes étudiants se gèrent dans la rubrique Étudiants.
    public static function roles() {
        return requete("SELECT id_role,libelle FROM role WHERE libelle<>'ETUDIANT'")->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public static function personnel() {
        return lignes('SELECT login,prenom,nom,email,telephone,id_role,id_enseignant,id_utilisateur
            FROM utilisateur WHERE id_etudiant IS NULL ORDER BY id_utilisateur DESC');
    }

    public static function enregistrer($fiche, $id, $form) {
        $donnees = $fiche->valeurs($form);
        $role=requete('SELECT libelle FROM role WHERE id_role=?',[$donnees['id_role']])->fetchColumn();
        verifier($role && $role!=='ETUDIANT','Utilise la fiche étudiant pour ce rôle.');
        verifier(($role==='ENSEIGNANT') === (bool)$donnees['id_enseignant'], 'Associe une fiche enseignant uniquement et obligatoirement au rôle ENSEIGNANT.');
        if (!$id || $form['mot_de_passe']!=='') {
            $donnees['mot_de_passe']=Auth::hacher($form['mot_de_passe']);
        }
        $fiche->sauvegarder($donnees);
    }
}
