-- Multi-ecole migration (shared database, row-level tenant key)
-- Compatible avec un schema existant mono-ecole.

START TRANSACTION;

CREATE TABLE IF NOT EXISTS ecoles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    nom VARCHAR(150) NOT NULL,
    ville VARCHAR(100) DEFAULT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO ecoles (id, code, nom, ville, actif)
SELECT 1, 'ECOLE-001', COALESCE((SELECT nom_ecole FROM ecole_info WHERE id = 1 LIMIT 1), 'Ecole 1'), COALESCE((SELECT ville FROM ecole_info WHERE id = 1 LIMIT 1), NULL), 1
WHERE NOT EXISTS (SELECT 1 FROM ecoles WHERE id = 1);

ALTER TABLE utilisateurs ADD COLUMN IF NOT EXISTS ecole_id INT NULL AFTER is_super_admin;
ALTER TABLE annees_scolaires ADD COLUMN IF NOT EXISTS ecole_id INT NULL AFTER id;
ALTER TABLE ecole_info ADD COLUMN IF NOT EXISTS ecole_id INT NULL AFTER id;
ALTER TABLE enseignants ADD COLUMN IF NOT EXISTS ecole_id INT NULL AFTER id;
ALTER TABLE classes ADD COLUMN IF NOT EXISTS ecole_id INT NULL AFTER id;
ALTER TABLE eleves ADD COLUMN IF NOT EXISTS ecole_id INT NULL AFTER id;
ALTER TABLE matieres ADD COLUMN IF NOT EXISTS ecole_id INT NULL AFTER id;
ALTER TABLE notes ADD COLUMN IF NOT EXISTS ecole_id INT NULL AFTER id;
ALTER TABLE inscriptions ADD COLUMN IF NOT EXISTS ecole_id INT NULL AFTER id;
ALTER TABLE finance_categories ADD COLUMN IF NOT EXISTS ecole_id INT NULL AFTER id;
ALTER TABLE finance_paiements ADD COLUMN IF NOT EXISTS ecole_id INT NULL AFTER id;
ALTER TABLE finance_depenses ADD COLUMN IF NOT EXISTS ecole_id INT NULL AFTER id;

UPDATE utilisateurs SET ecole_id = 1 WHERE ecole_id IS NULL;
UPDATE annees_scolaires SET ecole_id = 1 WHERE ecole_id IS NULL;
UPDATE ecole_info SET ecole_id = 1 WHERE ecole_id IS NULL;
UPDATE enseignants SET ecole_id = 1 WHERE ecole_id IS NULL;
UPDATE classes SET ecole_id = 1 WHERE ecole_id IS NULL;
UPDATE eleves SET ecole_id = 1 WHERE ecole_id IS NULL;
UPDATE matieres SET ecole_id = 1 WHERE ecole_id IS NULL;
UPDATE notes SET ecole_id = 1 WHERE ecole_id IS NULL;
UPDATE inscriptions SET ecole_id = 1 WHERE ecole_id IS NULL;
UPDATE finance_categories SET ecole_id = 1 WHERE ecole_id IS NULL;
UPDATE finance_paiements SET ecole_id = 1 WHERE ecole_id IS NULL;
UPDATE finance_depenses SET ecole_id = 1 WHERE ecole_id IS NULL;

ALTER TABLE utilisateurs MODIFY ecole_id INT NOT NULL;
ALTER TABLE annees_scolaires MODIFY ecole_id INT NOT NULL;
ALTER TABLE ecole_info MODIFY ecole_id INT NOT NULL;
ALTER TABLE enseignants MODIFY ecole_id INT NOT NULL;
ALTER TABLE classes MODIFY ecole_id INT NOT NULL;
ALTER TABLE eleves MODIFY ecole_id INT NOT NULL;
ALTER TABLE matieres MODIFY ecole_id INT NOT NULL;
ALTER TABLE notes MODIFY ecole_id INT NOT NULL;
ALTER TABLE inscriptions MODIFY ecole_id INT NOT NULL;
ALTER TABLE finance_categories MODIFY ecole_id INT NOT NULL;
ALTER TABLE finance_paiements MODIFY ecole_id INT NOT NULL;
ALTER TABLE finance_depenses MODIFY ecole_id INT NOT NULL;

CREATE INDEX IF NOT EXISTS idx_utilisateurs_ecole ON utilisateurs(ecole_id);
CREATE INDEX IF NOT EXISTS idx_annees_ecole ON annees_scolaires(ecole_id);
CREATE INDEX IF NOT EXISTS idx_ecole_info_ecole ON ecole_info(ecole_id);
CREATE INDEX IF NOT EXISTS idx_enseignants_ecole ON enseignants(ecole_id);
CREATE INDEX IF NOT EXISTS idx_classes_ecole_annee ON classes(ecole_id, annee_scolaires_id);
CREATE INDEX IF NOT EXISTS idx_eleves_ecole_classe ON eleves(ecole_id, classe_id);
CREATE INDEX IF NOT EXISTS idx_matieres_ecole_niveau ON matieres(ecole_id, niveau);
CREATE INDEX IF NOT EXISTS idx_notes_ecole_annee ON notes(ecole_id, annee_scolaires_id);
CREATE INDEX IF NOT EXISTS idx_inscriptions_ecole_annee ON inscriptions(ecole_id, annee_id);
CREATE INDEX IF NOT EXISTS idx_fin_cat_ecole_annee ON finance_categories(ecole_id, annee_scolaires_id);
CREATE INDEX IF NOT EXISTS idx_fin_pay_ecole_date ON finance_paiements(ecole_id, date_paiement);
CREATE INDEX IF NOT EXISTS idx_fin_dep_ecole_annee ON finance_depenses(ecole_id, annee_scolaires_id);

ALTER TABLE utilisateurs
    ADD CONSTRAINT fk_utilisateurs_ecole FOREIGN KEY (ecole_id) REFERENCES ecoles(id);
ALTER TABLE annees_scolaires
    ADD CONSTRAINT fk_annees_ecole FOREIGN KEY (ecole_id) REFERENCES ecoles(id);
ALTER TABLE ecole_info
    ADD CONSTRAINT fk_ecole_info_ecole FOREIGN KEY (ecole_id) REFERENCES ecoles(id);
ALTER TABLE enseignants
    ADD CONSTRAINT fk_enseignants_ecole FOREIGN KEY (ecole_id) REFERENCES ecoles(id);
ALTER TABLE classes
    ADD CONSTRAINT fk_classes_ecole FOREIGN KEY (ecole_id) REFERENCES ecoles(id);
ALTER TABLE eleves
    ADD CONSTRAINT fk_eleves_ecole FOREIGN KEY (ecole_id) REFERENCES ecoles(id);
ALTER TABLE matieres
    ADD CONSTRAINT fk_matieres_ecole FOREIGN KEY (ecole_id) REFERENCES ecoles(id);
ALTER TABLE notes
    ADD CONSTRAINT fk_notes_ecole FOREIGN KEY (ecole_id) REFERENCES ecoles(id);
ALTER TABLE inscriptions
    ADD CONSTRAINT fk_inscriptions_ecole FOREIGN KEY (ecole_id) REFERENCES ecoles(id);
ALTER TABLE finance_categories
    ADD CONSTRAINT fk_fin_cat_ecole FOREIGN KEY (ecole_id) REFERENCES ecoles(id);
ALTER TABLE finance_paiements
    ADD CONSTRAINT fk_fin_pay_ecole FOREIGN KEY (ecole_id) REFERENCES ecoles(id);
ALTER TABLE finance_depenses
    ADD CONSTRAINT fk_fin_dep_ecole FOREIGN KEY (ecole_id) REFERENCES ecoles(id);

COMMIT;
