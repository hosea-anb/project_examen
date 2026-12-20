<?php
// Configuration locale XAMPP. Adapter ces valeurs si nécessaire.
$port = getenv('CAMPUS_PORT') ?: 3307;
$login = 'root';
$secret = '';
try {
    $db = new PDO("mysql:host=127.0.0.1;port=$port;dbname=campus_planning;charset=utf8mb4", $login, $secret, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    $db->exec("SET sql_mode='STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE'");
    $db->exec("SET time_zone='+00:00'");
} catch (PDOException $e) {
    if (PHP_SAPI !== 'cli') {
        http_response_code(503);
        exit(json_encode(['erreur' => 'Connexion à MariaDB impossible. Vérifie la configuration locale.']));
    }
    exit('Connexion impossible. Vérifie MariaDB, base.sql, pdo_mysql et connexion.php.');
}

// Les points d’interrogation dans le SQL sont remplacés par les valeurs fournies à PDO.
function requete($sql, $valeurs = []) {
    global $db;
    $q = $db->prepare($sql);
    $q->execute($valeurs);
    return $q;
}

function lignes($sql, $valeurs = []) {
    return requete($sql, $valeurs)->fetchAll();
}
