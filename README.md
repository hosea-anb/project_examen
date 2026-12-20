# EMSI Exams

EMSI Exams aide une école à organiser ses sessions d’examens. L’équipe pédagogique peut préparer le planning, affecter les salles et les enseignants, puis suivre les confirmations de surveillance et les annulations.

Les étudiants consultent les dates, les horaires et les salles de leurs épreuves. Les enseignants retrouvent leurs missions de surveillance et signalent leurs disponibilités. Les administrateurs gèrent les comptes et consultent le journal des opérations.

## Équipe du projet

Les quatre membres de l’équipe ont contribué à parts égales à la réalisation d’EMSI Exams.

- Hossam ANNAB
- Doha LOUTFI
- Adnane LAKRAA
- Ismail BOULAC

## Installation locale sous Windows avec XAMPP

L’application utilise PHP avec PDO MySQL. Dans le panneau XAMPP, le service **MySQL** lance MariaDB. Le script fourni cible MariaDB 10.4. Les étapes ci-dessous supposent une installation locale de XAMPP dans `C:\xampp` avec PHP 8.2 et le compte de développement MySQL `root` sans mot de passe.

### 1. Placer le projet dans le dossier web

1. Télécharger et extraire le projet.
2. Copier le dossier qui contient `index.php`, `frontend` et `backend` dans `C:\xampp\htdocs` et le nommer `Examens`.
3. Vérifier que le fichier d’entrée se trouve directement dans `C:\xampp\htdocs\Examens\index.php`.

### 2. Démarrer Apache et MySQL

Dans le panneau de contrôle XAMPP, cliquer sur **Start** pour **Apache** et **MySQL**. Relever le port affiché pour MySQL.

L’application utilise le port `3307` par défaut. Si MySQL utilise ce port, passer à l’étape suivante. Si le port est `3306`, ouvrir **Config** à côté d’Apache, choisir **Apache (httpd.conf)** et ajouter cette ligne à la fin du fichier de configuration Apache.

```apache
SetEnv CAMPUS_PORT 3306
```

Enregistrer puis redémarrer Apache. Pour un autre port, remplacer `3306` par le numéro relevé. Ce réglage permet de conserver les fichiers du projet intacts.

### 3. Importer la base de données

1. Cliquer sur **Admin** à côté de MySQL pour ouvrir phpMyAdmin.
2. Vérifier qu’il n’existe pas déjà de base `campus_planning`. Si elle existe, conserver ses données et utiliser une instance vierge pour cette installation.
3. Depuis l’accueil de phpMyAdmin, ouvrir **Importer**, sélectionner `C:\xampp\htdocs\Examens\database\base.sql` puis cliquer sur **Exécuter**.
4. Vérifier que la base `campus_planning` contient notamment les tables `utilisateur`, `enseignant` et `salle`. Le script crée lui-même la base. Les migrations séparées sont destinées aux anciennes installations.

### 4. Initialiser le compte administrateur

Ouvrir PowerShell et exécuter les commandes suivantes. Utiliser le port MySQL relevé à l’étape 2, car le terminal ne reprend pas les réglages d’Apache.

```powershell
Set-Location C:\xampp\htdocs\Examens
$env:CAMPUS_PORT = '3306'
& 'C:\xampp\php\php.exe' .\scripts\initialiser.php
```

Le script génère un mot de passe pour le compte `admin` et l’affiche une seule fois. Le conserver en lieu sûr.

### 5. Ouvrir l’application

Dans le navigateur, saisir `localhost/Examens/` dans la barre d’adresse. Si Apache utilise un port différent de 80, préciser ce port après `localhost`, par exemple `localhost:8080/Examens/`. Se connecter avec `admin` et le mot de passe généré, puis ouvrir le planning.

Pour les utilisations suivantes, démarrer simplement Apache et MySQL. L’import et l’initialisation du compte ne sont nécessaires qu’à la première installation.

> Cette configuration est destinée à un usage local. Ne pas exposer sur Internet une installation XAMPP utilisant un compte de base de données sans mot de passe.
