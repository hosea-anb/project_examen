<?php
// Connexion du personnel et des étudiants. Les mots de passe sont stockés sous forme de hachages.
class Auth {
    public static function hacher($mot) {
        verifier(strlen($mot)>=8, 'Le mot de passe doit contenir au moins 8 caractères.');
        return password_hash($mot, PASSWORD_DEFAULT);
    }

    public static function connecter($form) {
        $compte = requete('SELECT id_utilisateur,mot_de_passe FROM utilisateur WHERE login=?',
            [trim($form['login'] ?? '')])->fetch();
        verifier($compte && password_verify($form['mot_de_passe'] ?? '', $compte['mot_de_passe']),
            'Identifiant ou mot de passe incorrect.');
        session_regenerate_id(true);
        $_SESSION = ['uid'=>$compte['id_utilisateur'], 'version'=>hash('sha256',$compte['mot_de_passe'])];
    }

    public static function utilisateur() {
        if (!isset($_SESSION['uid'])) return false;
        $moi = requete('SELECT u.id_utilisateur,u.login,u.prenom,u.nom,u.email,u.id_enseignant,
            u.mot_de_passe,r.libelle,e.id_groupe FROM utilisateur u JOIN role r USING(id_role)
            LEFT JOIN etudiant e ON e.id_etudiant=u.id_etudiant
            WHERE u.id_utilisateur=?', [$_SESSION['uid']])->fetch();
        // Tout changement de mot de passe ou suspension impose une reconnexion.
        if (!$moi || ($_SESSION['version'] ?? '') !== hash('sha256',$moi['mot_de_passe'])
            || ($moi['libelle']==='ETUDIANT' && !$moi['id_groupe'])) {
            unset($_SESSION['uid'],$_SESSION['version']);
            return false;
        }
        unset($moi['mot_de_passe']);
        return $moi;
    }
}
