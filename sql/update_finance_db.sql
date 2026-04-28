
ALTER TABLE finance_paiements MODIFY eleve_id INT NULL;
ALTER TABLE finance_paiements MODIFY type_transaction ENUM('Espece', 'Exoneration', 'Don_Financier', 'Don_Nature', 'Autre_Revenu') NOT NULL DEFAULT 'Espece';
ALTER TABLE finance_paiements ADD COLUMN donateur VARCHAR(150) NULL AFTER eleve_id;
ALTER TABLE finance_paiements ADD COLUMN description TEXT NULL AFTER motif_exoneration;
