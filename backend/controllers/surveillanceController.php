<?php
if (!defined('RACINE')) exit;

// Le numéro de l'enseignant vient du compte connecté.
verifier(in_array($action, ['CONFIRME','INDISPONIBLE'], true), 'Réponse inconnue.');
Surveillance::repondre($moi['id_enseignant'], entier($_POST['examen']), $action);
retour('missions', 'Réponse enregistrée.');
