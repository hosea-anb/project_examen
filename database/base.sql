-- Installation unique sur une base neuve (MariaDB 10.4)
CREATE DATABASE campus_planning CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE campus_planning;
SET NAMES utf8mb4;
SET default_storage_engine=InnoDB;
/* 1. TABLES PRINCIPALES */

CREATE TABLE role (
    id_role INT AUTO_INCREMENT,
    libelle VARCHAR(50) NOT NULL,
    CONSTRAINT pk_role PRIMARY KEY (id_role),
    CONSTRAINT uq_role_libelle UNIQUE (libelle)
);

CREATE TABLE filiere (
    id_filiere INT AUTO_INCREMENT,
    libelle VARCHAR(100) NOT NULL,
    CONSTRAINT pk_filiere PRIMARY KEY (id_filiere),
    CONSTRAINT uq_filiere_libelle UNIQUE (libelle)
);

CREATE TABLE enseignant (
    id_enseignant INT AUTO_INCREMENT,
    nom           VARCHAR(50) NOT NULL,
    prenom        VARCHAR(50) NOT NULL,
    email         VARCHAR(100),
    telephone     VARCHAR(20),
    grade         VARCHAR(50),
    specialite    VARCHAR(100),
    CONSTRAINT pk_enseignant PRIMARY KEY (id_enseignant),
    CONSTRAINT uq_enseignant_email UNIQUE (email)
);

CREATE TABLE matiere (
    id_matiere  INT AUTO_INCREMENT,
    code        VARCHAR(20) NOT NULL,
    libelle     VARCHAR(100) NOT NULL,
    coefficient DECIMAL(4,2) DEFAULT 1 NOT NULL,
    CONSTRAINT pk_matiere PRIMARY KEY (id_matiere),
    CONSTRAINT uq_matiere_code UNIQUE (code),
    CONSTRAINT ck_matiere_coefficient CHECK (coefficient > 0)
);

CREATE TABLE salle (
    id_salle   INT AUTO_INCREMENT,
    numero     VARCHAR(20) NOT NULL,
    capacite   INT NOT NULL,
    batiment   VARCHAR(50),
    type_salle VARCHAR(30),
    CONSTRAINT pk_salle PRIMARY KEY (id_salle),
    CONSTRAINT uq_salle_numero UNIQUE (numero),
    CONSTRAINT ck_salle_capacite CHECK (capacite > 0)
);

/* 2. TABLES QUI CONTIENNENT DES CLES ETRANGERES */

CREATE TABLE groupe (
    id_groupe  INT AUTO_INCREMENT,
    nom_groupe VARCHAR(50) NOT NULL,
    niveau     VARCHAR(30),
    effectif   INT DEFAULT 0 NOT NULL,
    id_filiere INT NOT NULL,
    CONSTRAINT pk_groupe PRIMARY KEY (id_groupe),
    CONSTRAINT uq_groupe_filiere UNIQUE (nom_groupe, id_filiere),
    CONSTRAINT fk_groupe_filiere FOREIGN KEY (id_filiere)
        REFERENCES filiere (id_filiere),
    CONSTRAINT ck_groupe_effectif CHECK (effectif >= 0)
);

CREATE TABLE utilisateur (
    id_utilisateur INT AUTO_INCREMENT,
    nom            VARCHAR(50) NOT NULL,
    prenom         VARCHAR(50) NOT NULL,
    email          VARCHAR(100),
    login          VARCHAR(50) NOT NULL,
    mot_de_passe   VARCHAR(255) NOT NULL,
    telephone      VARCHAR(20),
    id_role        INT NOT NULL,
    id_enseignant  INT,
    CONSTRAINT pk_utilisateur PRIMARY KEY (id_utilisateur),
    CONSTRAINT uq_utilisateur_email UNIQUE (email),
    CONSTRAINT uq_utilisateur_login UNIQUE (login),
    CONSTRAINT uq_utilisateur_enseignant UNIQUE (id_enseignant),
    CONSTRAINT fk_utilisateur_role FOREIGN KEY (id_role)
        REFERENCES role (id_role),
    CONSTRAINT fk_utilisateur_enseignant FOREIGN KEY (id_enseignant)
        REFERENCES enseignant (id_enseignant) ON DELETE SET NULL
);

CREATE TABLE etudiant (
    id_etudiant    INT AUTO_INCREMENT,
    matricule      VARCHAR(30) NOT NULL,
    nom            VARCHAR(50) NOT NULL,
    prenom         VARCHAR(50) NOT NULL,
    date_naissance DATE,
    email          VARCHAR(100),
    telephone      VARCHAR(20),
    id_groupe      INT NOT NULL,
    CONSTRAINT pk_etudiant PRIMARY KEY (id_etudiant),
    CONSTRAINT uq_etudiant_matricule UNIQUE (matricule),
    CONSTRAINT fk_etudiant_groupe FOREIGN KEY (id_groupe)
        REFERENCES groupe (id_groupe)
);

ALTER TABLE utilisateur
    ADD id_etudiant INT NULL UNIQUE,
    ADD CONSTRAINT fk_compte_etudiant FOREIGN KEY (id_etudiant)
        REFERENCES etudiant(id_etudiant) ON DELETE CASCADE;

CREATE TABLE examen (
    id_examen   INT AUTO_INCREMENT,
    date_examen DATE NOT NULL,
    heure_debut TIME NOT NULL,
    duree       INT NOT NULL,
    type_examen VARCHAR(30),
    statut      VARCHAR(20) DEFAULT 'PLANIFIE' NOT NULL,
    id_matiere  INT NOT NULL,
    id_salle    INT NOT NULL,
    CONSTRAINT pk_examen PRIMARY KEY (id_examen),
    CONSTRAINT fk_examen_matiere FOREIGN KEY (id_matiere)
        REFERENCES matiere (id_matiere),
    CONSTRAINT fk_examen_salle FOREIGN KEY (id_salle)
        REFERENCES salle (id_salle),
    CONSTRAINT ck_examen_duree CHECK (duree > 0),
    CONSTRAINT ck_examen_heure CHECK (
        TIME_TO_SEC(heure_debut) BETWEEN 0 AND 86399 AND SECOND(heure_debut)=0 AND TIME_TO_SEC(heure_debut)+60*duree<=86400
    ),
    CONSTRAINT ck_examen_statut CHECK (
        statut IN ('PLANIFIE', 'MODIFIE', 'ANNULE')
    )
);

/* 3. TABLES D'ASSOCIATION POUR LES RELATIONS PLUSIEURS-A-PLUSIEURS */

CREATE TABLE examen_groupe (
    id_examen INT NOT NULL,
    id_groupe INT NOT NULL,
    CONSTRAINT pk_examen_groupe PRIMARY KEY (id_examen, id_groupe),
    CONSTRAINT fk_eg_examen FOREIGN KEY (id_examen)
        REFERENCES examen (id_examen) ON DELETE CASCADE,
    CONSTRAINT fk_eg_groupe FOREIGN KEY (id_groupe)
        REFERENCES groupe (id_groupe)
);

CREATE TABLE surveillance (
    reponse ENUM('ATTENTE','CONFIRME','INDISPONIBLE') NOT NULL DEFAULT 'ATTENTE',
    id_enseignant INT NOT NULL,
    id_examen     INT NOT NULL,
    role_surveillance VARCHAR(15) NOT NULL DEFAULT 'PRINCIPAL' CHECK (role_surveillance IN ('PRINCIPAL','SECONDAIRE')),
    CONSTRAINT pk_surveillance PRIMARY KEY (id_enseignant, id_examen),
    CONSTRAINT fk_surveillance_enseignant FOREIGN KEY (id_enseignant)
        REFERENCES enseignant (id_enseignant),
    CONSTRAINT fk_surveillance_examen FOREIGN KEY (id_examen)
        REFERENCES examen (id_examen) ON DELETE CASCADE
);

CREATE TABLE enseignement (
    id_enseignant INT NOT NULL,
    id_matiere    INT NOT NULL,
    CONSTRAINT pk_enseignement PRIMARY KEY (id_enseignant, id_matiere),
    CONSTRAINT fk_enseignement_enseignant FOREIGN KEY (id_enseignant)
        REFERENCES enseignant (id_enseignant),
    CONSTRAINT fk_enseignement_matiere FOREIGN KEY (id_matiere)
        REFERENCES matiere (id_matiere)
);

CREATE TABLE journal (
 id_action INT AUTO_INCREMENT PRIMARY KEY,
 instant DATETIME DEFAULT CURRENT_TIMESTAMP,
 auteur VARCHAR(50) NOT NULL,
 operation VARCHAR(30) NOT NULL,
 objet VARCHAR(30) NOT NULL,
 reference_id INT NOT NULL
);

/* 4. DONNEES DE TEST */

-- Rôles : l'administrateur est un utilisateur ayant le rôle ADMINISTRATEUR.
INSERT INTO role (libelle) VALUES ('ADMINISTRATEUR');
INSERT INTO role (libelle) VALUES ('ENSEIGNANT');
INSERT INTO role (libelle) VALUES ('GESTIONNAIRE');
INSERT INTO role (libelle) VALUES ('ETUDIANT');

INSERT INTO filiere (libelle) VALUES ('Informatique');

INSERT INTO enseignant (nom, prenom, email, telephone, grade, specialite)
VALUES ('Amrani', 'Karim', 'karim.amrani@example.com', '0600000001', 'Professeur', 'Bases de données');

INSERT INTO enseignant (nom, prenom, email, telephone, grade, specialite)
VALUES ('Bennani', 'Sara', 'sara.bennani@example.com', '0600000002', 'Professeur', 'Réseaux');

INSERT INTO matiere (code, libelle, coefficient)
VALUES ('BD101', 'Bases de données', 2);

INSERT INTO matiere (code, libelle, coefficient)
VALUES ('RES101', 'Réseaux informatiques', 2);

INSERT INTO salle (numero, capacite, batiment, type_salle)
VALUES ('A101', 40, 'A', 'Salle normale');

INSERT INTO salle (numero, capacite, batiment, type_salle)
VALUES ('A102', 30, 'A', 'Salle informatique');

INSERT INTO groupe (nom_groupe, niveau, effectif, id_filiere)
SELECT 'GI1', '1re année', 30, id_filiere
FROM filiere
WHERE libelle = 'Informatique';

INSERT INTO groupe (nom_groupe, niveau, effectif, id_filiere)
SELECT 'GI2', '2e année', 28, id_filiere
FROM filiere
WHERE libelle = 'Informatique';

INSERT INTO etudiant (matricule, nom, prenom, date_naissance, email, telephone, id_groupe)
SELECT 'E2026001', 'Idrissi', 'Youssef', DATE '2005-04-12',
       'youssef.idrissi@example.com', '0600000011', id_groupe
FROM groupe
WHERE nom_groupe = 'GI1';

INSERT INTO etudiant (matricule, nom, prenom, date_naissance, email, telephone, id_groupe)
SELECT 'E2026002', 'Alaoui', 'Meryem', DATE '2005-09-20',
       'meryem.alaoui@example.com', '0600000012', id_groupe
FROM groupe
WHERE nom_groupe = 'GI1';

-- Compte administrateur.
INSERT INTO utilisateur (nom, prenom, email, login, mot_de_passe, telephone, id_role)
SELECT 'Admin', 'Principal', 'admin@example.com', 'admin',
       '*', '0600000099', id_role
FROM role
WHERE libelle = 'ADMINISTRATEUR';

-- Compte utilisateur lié à l'enseignant Karim Amrani.
INSERT INTO utilisateur (nom, prenom, email, login, mot_de_passe, telephone, id_role, id_enseignant)
SELECT e.nom, e.prenom, e.email, 'karim.amrani',
       '*', e.telephone, r.id_role, e.id_enseignant
FROM role r
CROSS JOIN enseignant e
WHERE r.libelle = 'ENSEIGNANT'
  AND e.email = 'karim.amrani@example.com';

-- Examens de test.
INSERT INTO examen (date_examen, heure_debut, duree, type_examen, statut,
                    id_matiere, id_salle)
SELECT DATE '2027-01-12', '09:00', 120, 'DS', 'PLANIFIE',
       m.id_matiere, s.id_salle
FROM matiere m
CROSS JOIN salle s
WHERE m.code = 'BD101'
  AND s.numero = 'A101';

INSERT INTO examen (date_examen, heure_debut, duree, type_examen, statut,
                    id_matiere, id_salle)
SELECT DATE '2027-01-14', '14:00', 90, 'DS', 'PLANIFIE',
       m.id_matiere, s.id_salle
FROM matiere m
CROSS JOIN salle s
WHERE m.code = 'RES101'
  AND s.numero = 'A102';

-- Le groupe GI1 passe les deux examens.
INSERT INTO examen_groupe (id_examen, id_groupe)
SELECT e.id_examen, g.id_groupe
FROM examen e
CROSS JOIN matiere m
CROSS JOIN groupe g
WHERE e.id_matiere = m.id_matiere
  AND m.code = 'BD101'
  AND g.nom_groupe = 'GI1';

INSERT INTO examen_groupe (id_examen, id_groupe)
SELECT e.id_examen, g.id_groupe
FROM examen e
CROSS JOIN matiere m
CROSS JOIN groupe g
WHERE e.id_matiere = m.id_matiere
  AND m.code = 'RES101'
  AND g.nom_groupe = 'GI1';

-- Surveillance assurée par Karim Amrani.
INSERT INTO surveillance (id_enseignant, id_examen)
SELECT ens.id_enseignant, ex.id_examen
FROM enseignant ens
CROSS JOIN examen ex
CROSS JOIN matiere mat
WHERE ens.email = 'karim.amrani@example.com'
  AND ex.id_matiere = mat.id_matiere
  AND mat.code = 'BD101';

-- Matières enseignées par les enseignants.
INSERT INTO enseignement (id_enseignant, id_matiere)
SELECT ens.id_enseignant, mat.id_matiere
FROM enseignant ens
CROSS JOIN matiere mat
WHERE ens.email = 'karim.amrani@example.com'
  AND mat.code = 'BD101';

INSERT INTO enseignement (id_enseignant, id_matiere)
SELECT ens.id_enseignant, mat.id_matiere
FROM enseignant ens
CROSS JOIN matiere mat
WHERE ens.email = 'sara.bennani@example.com'
  AND mat.code = 'RES101';

INSERT INTO salle(numero,capacite,batiment) VALUES ('Amphi 1',90,'B');
INSERT INTO utilisateur(nom,prenom,email,login,mot_de_passe,id_role)
SELECT 'Exemple','Gestion','gestion@example.com','gestion','*',id_role FROM role WHERE libelle='GESTIONNAIRE';
COMMIT;
