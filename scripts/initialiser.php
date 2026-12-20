<?php
// À lancer sur le poste de l'administrateur, depuis le terminal.
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/backend/config/connexion.php';
$admin=requete("SELECT u.* FROM utilisateur u JOIN role r USING(id_role)
    WHERE login='admin' AND r.libelle='ADMINISTRATEUR'")->fetch();
if (!$admin || $admin['mot_de_passe'] !== '*') exit("Initialisation déjà effectuée ou administrateur personnalisé.\n");
$mot=bin2hex(random_bytes(10));
$creation=requete("UPDATE utilisateur SET mot_de_passe=? WHERE id_utilisateur=? AND mot_de_passe='*'",
    [password_hash($mot,PASSWORD_DEFAULT),$admin['id_utilisateur']]);
if ($creation->rowCount()===1) echo "Compte admin créé. Notez votre mot de passe privé : $mot\n";
