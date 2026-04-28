-- Script SQL pour vérifier et corriger les années scolaires actives
-- À exécuter dans phpMyAdmin ou via la ligne de commande MySQL

USE gesco_eco; -- Remplacez par le nom de votre base de données

-- 1. Voir toutes les années scolaires
SELECT '=== ANNÉES SCOLAIRES ===' as Info;
SELECT id, libelle, active, date_debut, date_fin
FROM annees_scolaires
ORDER BY date_debut DESC;

-- 2. Compter les années actives
SELECT '=== STATISTIQUES ===' as Info;
SELECT
    COUNT(*) as total_annees,
    SUM(CASE WHEN active = 1 THEN 1 ELSE 0 END) as annees_actives
FROM annees_scolaires;

-- 3. Identifier les problèmes
SELECT '=== DIAGNOSTIC ===' as Info;

-- Cas 1: Aucune année active
SELECT CASE
    WHEN (SELECT COUNT(*) FROM annees_scolaires WHERE active = 1) = 0
    THEN 'PROBLÈME: Aucune année active'
    ELSE 'OK: Au moins une année active'
END as Diagnostic;

-- Cas 2: Plusieurs années actives
SELECT CASE
    WHEN (SELECT COUNT(*) FROM annees_scolaires WHERE active = 1) > 1
    THEN CONCAT('PROBLÈME: ', (SELECT COUNT(*) FROM annees_scolaires WHERE active = 1), ' années actives')
    ELSE 'OK: Une seule année active maximum'
END as Diagnostic;

-- 4. CORRECTIONS AUTOMATIQUES (désactivez les lignes que vous ne voulez pas exécuter)

-- Correction 1: Désactiver toutes les années
-- UPDATE annees_scolaires SET active = 0;

-- Correction 2: Activer la plus récente année (uncomment pour exécuter)
-- UPDATE annees_scolaires
-- SET active = 1
-- WHERE id = (
--     SELECT id FROM (
--         SELECT id FROM annees_scolaires
--         ORDER BY date_debut DESC LIMIT 1
--     ) as temp
-- );

-- Correction 3: Activer une année spécifique (remplacez ID par l'ID réel)
-- UPDATE annees_scolaires SET active = 1 WHERE id = 1;

-- 5. Vérification finale
SELECT '=== APRÈS CORRECTION ===' as Info;
SELECT id, libelle, active, date_debut, date_fin
FROM annees_scolaires
WHERE active = 1;

-- Message de confirmation
SELECT CASE
    WHEN (SELECT COUNT(*) FROM annees_scolaires WHERE active = 1) = 1
    THEN '✅ SUCCÈS: Une seule année active'
    ELSE '❌ ÉCHEC: Problème persistant'
END as Resultat;