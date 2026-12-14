<?php
// Coquille commune publique. Les données et droits sont déterminés par l’API à chaque requête.
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>EMSI · Examens</title>
<link rel="stylesheet" href="css/app.css">
<script src="js/app.js" defer></script>
<script src="js/forms.js" defer></script>
</head>
<body>
<header><div class="wrap bar"><div class="brand">
<svg width="39" height="39" viewBox="0 0 40 40" aria-hidden="true"><rect width="40" height="40" rx="12" fill="#007752"/><path fill="white" d="M8 11h25l-5 5H8zm0 8h20l-5 5H8zm0 8h15l-5 5H8z"/></svg>
EMSI <span>Examens</span></div><nav></nav><div id="account"></div></div></header>
<main class="wrap"><div id="message" role="alert"></div><section id="app">Chargement du planning…</section></main>
<dialog aria-labelledby="titre"><form id="form" method="dialog"></form></dialog>
<div id="toast" role="status"></div>
</body></html>
