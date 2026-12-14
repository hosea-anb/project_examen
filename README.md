# EMSI · Gestion des examens

## Démarrage Windows avec Docker

Sur un PC Windows x64, installer [Docker Desktop](https://docs.docker.com/desktop/setup/install/windows-install/) avec le moteur Linux. Extraire le dossier emsi dans C:\EMSI sans le placer dans un dossier public. Ouvrir Docker Desktop, attendre le démarrage du moteur et double-cliquer sur Demarrer.cmd. Le premier lancement télécharge les composants et crée une nouvelle base Oracle Free. Il nécessite Internet et plusieurs Go libres. Les programmes téléchargés sont soumis aux licences de leurs éditeurs.

Conserver les trois mots de passe affichés une seule fois. Ouvrir http://127.0.0.1:8080/ puis Connexion. Cette installation crée sa propre base et ne reprend pas les modifications de la démo. Ne pas exécuter les étapes d’installation manuelle ci-dessous si Docker est utilisé.

Arreter.cmd arrête les services. Relancer Demarrer.cmd pour reprendre. Conserver le dossier, le fichier privé .env et le volume Docker. Ne pas utiliser docker compose down -v qui efface les données. Sauvegarder la base séparément avant une migration. Le serveur est limité au PC local. Ne pas ouvrir le port sur Internet sans configuration HTTPS et revue de sécurité.

Diagnostic depuis le dossier du projet avec Docker Desktop ouvert

```powershell
docker compose ps
docker compose logs --tail 60
docker compose exec web php tests/conflits.php
docker compose exec web php tests/oracle.php
```

Exécuter le dernier test avant de modifier les données initiales. Si le port 8080 est occupé, remplacer 8080 par 8085 dans compose.yaml et Demarrer.cmd.

Application en français avec PHP 8.2 ou 8.3, OCI8, Oracle et JavaScript natif. Les fichiers du navigateur utilisent directement les ressources locales. Aucun outil de compilation ni serveur Node requis.

## Installation locale

1. Préparer Apache 2.4 avec PHP activé et une base Oracle avec colonnes d’identité, par exemple Oracle XE 21c. Utiliser un schéma de test vide disposant de CREATE SESSION, CREATE TABLE, CREATE SEQUENCE, ALTER SESSION et d’un quota sur son espace de tables. Le schéma propriétaire exécute les requêtes de l’application.
2. Installer Oracle Instant Client Basic et l’extension PHP OCI8 compatibles avec PHP, l’architecture et le mode de compilation utilisés. Sous Windows, placer le répertoire Instant Client dans le PATH du service Apache et activer la DLL OCI8 installée dans php.ini. Sous Linux, charger oci8.so dans la configuration PHP. Redémarrer Apache. Vérifier avec `php --ini` et `php -m` que le PHP de la console charge aussi oci8. Les deux configurations PHP peuvent être distinctes.
3. Depuis la racine du projet, ouvrir SQL*Plus avec `sqlplus EMSI@localhost:1521/XEPDB1` en adaptant le schéma et le service. Saisir le mot de passe à l’invite. Exécuter une seule fois le script fourni. Si le schéma existe déjà avec ses données, sauter cette étape.

```sql
@sql/base_de_donnees_projet_examens_sans_session.sql
EXIT
```

4. Copier `config/oracle.example.php` vers `config/oracle.php`. Renseigner user, password et dsn dans cette copie privée. Exemple de service pour Oracle Free, `localhost:1521/FREEPDB1`. Le fichier local est ignoré par Git. Ne jamais publier ce dossier de configuration.
5. Initialiser les comptes dans un terminal privé à la racine du projet.

```sh
php scripts/initialiser.php
```

Le script remplace les deux valeurs provisoires par des empreintes password_hash et crée le gestionnaire s’il manque. Il affiche une seule fois les mots de passe aléatoires générés. Les conserver en lieu sûr. Une nouvelle exécution préserve les mots de passe déjà initialisés.

6. Placer le projet hors du répertoire web existant. N’exposer que **public/**. Exemple de configuration Apache locale pour une copie dans C:/projets/emsi, avec un port disponible et PHP déjà configuré. Ajouter Listen une seule fois.

```apache
Listen 127.0.0.1:8080
<VirtualHost 127.0.0.1:8080>
    ServerName localhost
    DocumentRoot "C:/projets/emsi/public"
    <Directory "C:/projets/emsi/public">
        Require local
        AllowOverride None
        Options -Indexes
        DirectoryIndex index.php
    </Directory>
</VirtualHost>
```

Redémarrer Apache et ouvrir [le planning local](http://127.0.0.1:8080/). Pour un essai local sans Apache, exécuter `php -S 127.0.0.1:8080 -t public` depuis la racine. Oracle et OCI8 restent nécessaires. Prévoir HTTPS avant toute ouverture sur le réseau.

## Démonstration

| Accès | Parcours |
|---|---|
| Public | Choisir GI1 et le 12 janvier 2027. Basculer entre Liste et Semaine. Retirer la date pour voir aussi le 14 janvier. |
| admin | Gérer comptes, filières, classes, étudiants, enseignants, matières et salles. Cocher les matières sur la fiche de l’enseignant. Pour un compte enseignant, choisir la fiche correspondante. |
| gestionnaire | Planifier un examen, choisir une ou plusieurs classes et cocher les surveillants. Le crayon permet aussi d’affecter des enseignants après création. La croix annule après confirmation. Filtrer par surveillant pour consulter ses affectations. |
| karim.amrani | Comparer le planning général avec Mes surveillances. Au départ, seul BD101 est attribué à Karim. |

Les trois comptes utilisent les mots de passe affichés par le script. Les étudiants consultent le planning sans compte.

## Hypothèses

- L’effectif de GROUPE est saisi manuellement, indépendamment des fiches étudiantes partielles.
- Les épreuves restent dans une journée et peuvent se toucher à la minute près.
- Toute modification, y compris celle des surveillants, passe l’épreuve à MODIFIE. Une annulation reste visible, définitive et libère les ressources.
- La première classe est proposée à l’ouverture publique. La semaine commence le lundi et présente les épreuves de chaque jour dans l’ordre horaire.
- Les surveillants sont facultatifs à la création. Tout enseignant peut surveiller une matière.
- Une écriture actualise immédiatement la vue courante. Les autres navigateurs récupèrent les changements au rechargement.
- Pour ce mini-projet, les écritures sont sérialisées par un verrou Oracle sur EXAMEN. Les listes sont chargées en mémoire. Deux modifications successives de la même fiche conservent la dernière écriture valide.

## Organisation et vérifications

- `config/` contient la connexion locale. `sql/` conserve le fichier fourni sans modification.
- `includes/` contient les sessions, l’accès OCI8, les règles de saisie, les associations et les conflits.
- `public/index.php` est la page commune. `public/api.php` appelle `api/index.php`. Chaque lecture détermine les données visibles depuis la session. Chaque écriture vérifie le jeton CSRF et les droits de l’action. L’API utilise des paramètres liés pour les valeurs et des identifiants SQL définis par le serveur.
- `public/js/` et `public/css/` gèrent le calendrier, les formulaires et l’affichage adaptatif.
- `php tests/conflits.php` lance 12 cas PHP sans base.
- `php tests/oracle.php` vérifie l’intégration sur le jeu initial de test avant toute modification manuelle. Les écritures sont annulées en fin de test. Les compteurs d’identité Oracle peuvent avancer.
- [Recette manuelle](tests/RECETTE.md) détaille les manipulations et résultats attendus.

En cas d’erreur de connexion, vérifier le nom du service Oracle, la configuration privée, la disponibilité d’OCI8 côté Apache et les journaux PHP. Un refus de suppression peut signaler une référence encore utilisée. Dissocier le compte avant de supprimer son enseignant.
