# Recette manuelle

Utiliser une base de test avec le SQL d’origine et les comptes initialisés. Conserver les deux examens initiaux. Chaque refus doit laisser le planning inchangé après rechargement.

| Cas | Manipulation | Résultat attendu |
|---|---|---|
| Accès public | Sans connexion, choisir GI1 puis GI2. | GI1 affiche les 12 et 14 janvier 2027. GI2 est vide. Aucun nom de surveillant ni commande de gestion. |
| Authentification | Essayer un mot de passe erroné puis celui de gestionnaire. | Refus puis apparition de Planifier un examen. |
| Salle | Programmer RES101, DS, le 12/01/2027 à 10 h pour 60 min, GI2, A101, sans surveillant. | Refus pour la salle avec le nom de l’examen BD101 (Bases de donnees). |
| Classe | Même essai avec GI1 et A102. | Refus pour la classe avec le nom du même examen. |
| Capacité | Sélectionner GI1 et GI2 en A101 à 15 h. | Refus, 58 étudiants pour 40 places. |
| Création | À 10 h le 12/01, créer RES101, DS, 60 min, GI2, A102 sans surveillant. | Planifié, de 10 h à 11 h. |
| Surveillance | Modifier cette nouvelle épreuve et cocher Karim Amrani. | Refus, Karim surveille déjà BD101. |
| Modification | Déplacer la nouvelle épreuve à 11 h en conservant Karim. | Modifié, de 11 h à 12 h. Le filtre Karim retrouve les deux examens. |
| Conflit à la modification | Repasser à 10 h sans retirer Karim. | Refus, l’horaire reste à 11 h. |
| Enseignant | Se connecter avec karim.amrani et ouvrir Mes surveillances. | Les deux examens du 12 sont visibles. Celui du 14 apparaît seulement dans Planning. Aucune modification proposée. |
| Calendrier | Filtrer GI2, RES101, A102 et 12/01/2027 puis passer en Semaine. | Une épreuve le mardi. Vérifier la navigation et la réinitialisation. |
| Annulation | Comme gestionnaire, cliquer sur la croix de la nouvelle épreuve, revenir, puis recommencer et confirmer. | Annulé uniquement après confirmation. Recréer au même créneau avec les mêmes ressources est possible. |
| Administration | Comme admin, créer une filière, une classe liée, un étudiant, une salle, une matière, un enseignant lié à cette matière et un compte enseignant lié. Modifier chaque fiche, chercher, actualiser et supprimer dans l’ordre inverse des dépendances. | Valeurs conservées, suppression confirmée, références encore utilisées protégées. |
| Unicité | Essayer un autre compte avec le login admin puis avec admin@example.com. | Refus dans chaque cas. |
| Capacité après édition | Réduire A101 à 29 places. | Refus car GI1 compte 30 étudiants. |
| API | Rejouer une écriture sans en-tête X-CSRF-Token, puis une action de gestionnaire avec session et jeton enseignant. | HTTP 403 dans les deux cas. |
| Concurrence | Depuis deux sessions gestionnaire, soumettre simultanément deux nouveaux examens pour une même salle et un horaire libre. | Une seule réservation aboutit. |
