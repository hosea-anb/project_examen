<?php
// Conserver les anciens favoris et leurs filtres.
header('Location: ../frontend/index.html?'.http_build_query($_GET));
exit;
