# EMSI Exams

EMSI Exams permet à une équipe pédagogique de préparer les examens, de répartir les groupes dans les salles et de suivre les missions de surveillance.

**[Essayer le planning sur GitHub Pages](https://hosea-anb.github.io/project_examen/)** · La démonstration utilise des données fictives. La connexion, les modifications et les données partagées nécessitent le serveur PHP et MariaDB.

## Utilisation

- Les gestionnaires planifient les épreuves, consultent les alertes et suivent les annulations.
- Les enseignants consultent leurs missions et indiquent leurs disponibilités.
- Les étudiants retrouvent leurs épreuves et les salles attribuées.
- Les administrateurs gèrent les comptes et consultent le journal des opérations.

## Installation locale

Prévoir PHP 8.2 avec PDO MySQL et MariaDB 10.4. Depuis la racine du dépôt, sur une instance locale de développement, procéder comme suit.

1. Démarrer MariaDB. Vérifier le port dans `backend/config/connexion.php` (3307 par défaut, modifiable avec `CAMPUS_PORT`). Adapter les identifiants localement sans publier de secret.
2. Importer `database/base.sql` avec phpMyAdmin sur une instance sans base `campus_planning`. Ce script crée la base et les tables. Les migrations séparées concernent les anciennes installations.
3. Exécuter `php scripts/initialiser.php` une fois. Conserver le mot de passe généré pour le compte `admin`.
4. Lancer `php -S 127.0.0.1:8000` puis ouvrir [EMSI Exams en local](http://127.0.0.1:8000/).

## Organisation du dépôt

| Dossier | Contenu |
| --- | --- |
| `frontend/` | Pages HTML, styles et interactions JavaScript |
| `backend/` | API PHP, classes métier et connexion à MariaDB |
| `database/` | Schéma SQL et migrations |
| `documentation/Conception/` | Modèles et diagrammes de conception |
| `tests/` | Tests PHP des examens et des étudiants |
| `docs/` | Démonstration autonome publiée depuis la branche `main` |
