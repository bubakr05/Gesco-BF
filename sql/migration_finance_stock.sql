ALTER TABLE finance_categories ADD COLUMN is_stockable TINYINT(1) DEFAULT 0;

-- Marquer les catégories existantes comme non stockables par défaut
UPDATE finance_categories SET is_stockable = 0;

-- Si des catégories ont un stock non nul ou > 0 (sauf Cotisation CE), on pourrait supposer qu'elles sont stockables
-- Mais par sécurité, on laisse l'utilisateur choisir ou on traite Cotisation CE spécifiquement
UPDATE finance_categories SET is_stockable = 0 WHERE libelle = 'Cotisation CE';
UPDATE finance_categories SET stock_actuel = NULL WHERE libelle = 'Cotisation CE';
