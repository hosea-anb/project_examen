-- MariaDB 10.4, conserve les affectations existantes.
ALTER TABLE surveillance ADD COLUMN IF NOT EXISTS reponse
ENUM('ATTENTE','CONFIRME','INDISPONIBLE') NOT NULL DEFAULT 'ATTENTE';
