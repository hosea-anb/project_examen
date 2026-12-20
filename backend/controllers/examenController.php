<?php
if (!defined('RACINE')) exit;

// La classe Examen contrôle les chevauchements et enregistre l'épreuve.
Examen::enregistrer($id, $_POST);
$destination = 'planning&semaine='.urlencode($_POST['date_examen']);
$message = 'Examen enregistré.';
