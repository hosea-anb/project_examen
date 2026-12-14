/* ================================================================
   BASE DE DONNEES : GESTION DES EXAMENS
   SGBD cible : Oracle Database (syntaxe Oracle SQL)

   Ce script réalise uniquement les étapes demandées :
   - création des tables à partir du MLD ;
   - clés primaires et clés étrangères ;
   - contraintes d'intégrité ;
   - relations entre les tables ;
   - insertion de quelques données de test.

   Remarque sur le modèle du projet :
   - ADMINISTRATEUR est une valeur de ROLE, pas une table séparée ;
   - GROUPE représente la classe ;
   ================================================================ */

/* 1. TABLES PRINCIPALES */

CREATE TABLE role (
    id_role NUMBER GENERATED ALWAYS AS IDENTITY,
    libelle VARCHAR2(50) NOT NULL,
    CONSTRAINT pk_role PRIMARY KEY (id_role),
    CONSTRAINT uq_role_libelle UNIQUE (libelle)
);

CREATE TABLE filiere (
    id_filiere NUMBER GENERATED ALWAYS AS IDENTITY,
    libelle VARCHAR2(100) NOT NULL,
    CONSTRAINT pk_filiere PRIMARY KEY (id_filiere),
    CONSTRAINT uq_filiere_libelle UNIQUE (libelle)
);

CREATE TABLE enseignant (
    id_enseignant NUMBER GENERATED ALWAYS AS IDENTITY,
    nom           VARCHAR2(50) NOT NULL,
    prenom        VARCHAR2(50) NOT NULL,
    email         VARCHAR2(100),
    telephone     VARCHAR2(20),
    grade         VARCHAR2(50),
    specialite    VARCHAR2(100),
    CONSTRAINT pk_enseignant PRIMARY KEY (id_enseignant),
    CONSTRAINT uq_enseignant_email UNIQUE (email)
);

CREATE TABLE matiere (
    id_matiere  NUMBER GENERATED ALWAYS AS IDENTITY,
    code        VARCHAR2(20) NOT NULL,
    libelle     VARCHAR2(100) NOT NULL,
    coefficient NUMBER(4,2) DEFAULT 1 NOT NULL,
    CONSTRAINT pk_matiere PRIMARY KEY (id_matiere),
    CONSTRAINT uq_matiere_code UNIQUE (code),
    CONSTRAINT ck_matiere_coefficient CHECK (coefficient > 0)
);

CREATE TABLE salle (
    id_salle   NUMBER GENERATED ALWAYS AS IDENTITY,
    numero     VARCHAR2(20) NOT NULL,
    capacite   NUMBER(4) NOT NULL,
    batiment   VARCHAR2(50),
    type_salle VARCHAR2(30),
    CONSTRAINT pk_salle PRIMARY KEY (id_salle),
    CONSTRAINT uq_salle_numero UNIQUE (numero),
    CONSTRAINT ck_salle_capacite CHECK (capacite > 0)
);

/* 2. TABLES QUI CONTIENNENT DES CLES ETRANGERES */

CREATE TABLE groupe (
    id_groupe  NUMBER GENERATED ALWAYS AS IDENTITY,
    nom_groupe VARCHAR2(50) NOT NULL,
    niveau     VARCHAR2(30),
    effectif   NUMBER(4) DEFAULT 0 NOT NULL,
    id_filiere NUMBER NOT NULL,
    CONSTRAINT pk_groupe PRIMARY KEY (id_groupe),
    CONSTRAINT uq_groupe_filiere UNIQUE (nom_groupe, id_filiere),
    CONSTRAINT fk_groupe_filiere FOREIGN KEY (id_filiere)
        REFERENCES filiere (id_filiere),
    CONSTRAINT ck_groupe_effectif CHECK (effectif >= 0)
);

CREATE TABLE utilisateur (
    id_utilisateur NUMBER GENERATED ALWAYS AS IDENTITY,
    nom            VARCHAR2(50) NOT NULL,
    prenom         VARCHAR2(50) NOT NULL,
    email          VARCHAR2(100) NOT NULL,
    login          VARCHAR2(50) NOT NULL,
    mot_de_passe   VARCHAR2(255) NOT NULL,
    telephone      VARCHAR2(20),
    id_role        NUMBER NOT NULL,
    id_enseignant  NUMBER,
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
    id_etudiant    NUMBER GENERATED ALWAYS AS IDENTITY,
    matricule      VARCHAR2(30) NOT NULL,
    nom            VARCHAR2(50) NOT NULL,
    prenom         VARCHAR2(50) NOT NULL,
    date_naissance DATE,
    email          VARCHAR2(100),
    telephone      VARCHAR2(20),
    id_groupe      NUMBER NOT NULL,
    CONSTRAINT pk_etudiant PRIMARY KEY (id_etudiant),
    CONSTRAINT uq_etudiant_matricule UNIQUE (matricule),
    CONSTRAINT fk_etudiant_groupe FOREIGN KEY (id_groupe)
        REFERENCES groupe (id_groupe)
);

CREATE TABLE examen (
    id_examen   NUMBER GENERATED ALWAYS AS IDENTITY,
    date_examen DATE NOT NULL,
    heure_debut VARCHAR2(5) NOT NULL,
    duree       NUMBER(4) NOT NULL,
    type_examen VARCHAR2(30),
    statut      VARCHAR2(20) DEFAULT 'PLANIFIE' NOT NULL,
    id_matiere  NUMBER NOT NULL,
    id_salle    NUMBER NOT NULL,
    CONSTRAINT pk_examen PRIMARY KEY (id_examen),
    CONSTRAINT fk_examen_matiere FOREIGN KEY (id_matiere)
        REFERENCES matiere (id_matiere),
    CONSTRAINT fk_examen_salle FOREIGN KEY (id_salle)
        REFERENCES salle (id_salle),
    CONSTRAINT ck_examen_duree CHECK (duree > 0),
    CONSTRAINT ck_examen_heure CHECK (
        REGEXP_LIKE(heure_debut, '^([01][0-9]|2[0-3]):[0-5][0-9]$')
    ),
    CONSTRAINT ck_examen_statut CHECK (
        statut IN ('PLANIFIE', 'MODIFIE', 'ANNULE')
    )
);

/* 3. TABLES D'ASSOCIATION POUR LES RELATIONS PLUSIEURS-A-PLUSIEURS */

CREATE TABLE examen_groupe (
    id_examen NUMBER NOT NULL,
    id_groupe NUMBER NOT NULL,
    CONSTRAINT pk_examen_groupe PRIMARY KEY (id_examen, id_groupe),
    CONSTRAINT fk_eg_examen FOREIGN KEY (id_examen)
        REFERENCES examen (id_examen) ON DELETE CASCADE,
    CONSTRAINT fk_eg_groupe FOREIGN KEY (id_groupe)
        REFERENCES groupe (id_groupe)
);

CREATE TABLE surveillance (
    id_enseignant NUMBER NOT NULL,
    id_examen     NUMBER NOT NULL,
    CONSTRAINT pk_surveillance PRIMARY KEY (id_enseignant, id_examen),
    CONSTRAINT fk_surveillance_enseignant FOREIGN KEY (id_enseignant)
        REFERENCES enseignant (id_enseignant),
    CONSTRAINT fk_surveillance_examen FOREIGN KEY (id_examen)
        REFERENCES examen (id_examen) ON DELETE CASCADE
);

CREATE TABLE enseignement (
    id_enseignant NUMBER NOT NULL,
    id_matiere    NUMBER NOT NULL,
    CONSTRAINT pk_enseignement PRIMARY KEY (id_enseignant, id_matiere),
    CONSTRAINT fk_enseignement_enseignant FOREIGN KEY (id_enseignant)
        REFERENCES enseignant (id_enseignant),
    CONSTRAINT fk_enseignement_matiere FOREIGN KEY (id_matiere)
        REFERENCES matiere (id_matiere)
);

/* 4. DONNEES DE TEST */

-- Rôles : l'administrateur est un utilisateur ayant le rôle ADMINISTRATEUR.
INSERT INTO role (libelle) VALUES ('ADMINISTRATEUR');
INSERT INTO role (libelle) VALUES ('ENSEIGNANT');
INSERT INTO role (libelle) VALUES ('GESTIONNAIRE');

INSERT INTO filiere (libelle) VALUES ('Informatique');

INSERT INTO enseignant (nom, prenom, email, telephone, grade, specialite)
VALUES ('Amrani', 'Karim', 'karim.amrani@example.com', '0600000001', 'Professeur', 'Bases de donnees');

INSERT INTO enseignant (nom, prenom, email, telephone, grade, specialite)
VALUES ('Bennani', 'Sara', 'sara.bennani@example.com', '0600000002', 'Professeur', 'Reseaux');

INSERT INTO matiere (code, libelle, coefficient)
VALUES ('BD101', 'Bases de donnees', 2);

INSERT INTO matiere (code, libelle, coefficient)
VALUES ('RES101', 'Reseaux informatiques', 2);

INSERT INTO salle (numero, capacite, batiment, type_salle)
VALUES ('A101', 40, 'A', 'Salle normale');

INSERT INTO salle (numero, capacite, batiment, type_salle)
VALUES ('A102', 30, 'A', 'Salle informatique');

INSERT INTO groupe (nom_groupe, niveau, effectif, id_filiere)
SELECT 'GI1', '1ere annee', 30, id_filiere
FROM filiere
WHERE libelle = 'Informatique';

INSERT INTO groupe (nom_groupe, niveau, effectif, id_filiere)
SELECT 'GI2', '2eme annee', 28, id_filiere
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
       'A_REMPLACER_PAR_UN_MOT_DE_PASSE_HASH', '0600000099', id_role
FROM role
WHERE libelle = 'ADMINISTRATEUR';

-- Compte utilisateur lié à l'enseignant Karim Amrani.
INSERT INTO utilisateur (nom, prenom, email, login, mot_de_passe, telephone, id_role, id_enseignant)
SELECT e.nom, e.prenom, e.email, 'karim.amrani',
       'A_REMPLACER_PAR_UN_MOT_DE_PASSE_HASH', e.telephone, r.id_role, e.id_enseignant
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

COMMIT;
