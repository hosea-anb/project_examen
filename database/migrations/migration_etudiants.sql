-- Une seule fois, uniquement pour une installation de la version 1.0.
USE campus_planning;
SET NAMES utf8mb4;
ALTER TABLE utilisateur
    MODIFY email VARCHAR(100) NULL,
    ADD id_etudiant INT NULL UNIQUE,
    ADD CONSTRAINT fk_compte_etudiant FOREIGN KEY (id_etudiant)
        REFERENCES etudiant(id_etudiant) ON DELETE CASCADE;
INSERT INTO role(libelle) VALUES ('ETUDIANT');
-- Les fiches existantes restent sans accès jusqu’à activation individuelle.


-- Désactiver les trois mots de passe de démonstration inchangés.
UPDATE utilisateur SET mot_de_passe='*'
WHERE login IN ('admin','gestion','karim.amrani') AND mot_de_passe IN (
'$2y$10$wn4H8LUaYSQhI2fmi4mY0.FgRAtb9JE4Kg.lqhUMy2Qhv3rr6rbEi',
'$2y$10$FcM1a/uOpxZhCtXGVPWZUuZV/t0OV04/waTDYzHzYnaXoYpOUOMF2'
);
