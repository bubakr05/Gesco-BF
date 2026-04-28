<?php
require 'config/db.php';
require 'src/services/FinanceService.php';

$fs = new FinanceService($pdo);

echo "<h1>Verification Finance Logic</h1>";

try {
    // 1. Check if column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM finance_categories LIKE 'is_stockable'");
    if ($stmt->fetch()) {
        echo "<p style='color:green;'>✓ Colonne is_stockable présente.</p>";
    } else {
        echo "<p style='color:red;'>✗ Colonne is_stockable MANQUANTE.</p>";
    }

    // 2. Test creation of monetary category
    $fs->addCategory("Test Monétaire " . time(), 1000, "Optionnel", null, 0);
    echo "<p style='color:green;'>✓ Catégorie monétaire créée.</p>";

    // 3. Test creation of stockable category
    $fs->addCategory("Test Stockable " . time(), 5000, "Optionnel", 50, 1);
    echo "<p style='color:green;'>✓ Catégorie stockable créée.</p>";

    // 4. Test Cotisation CE initialization
    $id_ce = $fs->getOrCreateCotisationCategory(2000);
    $stmt = $pdo->prepare("SELECT is_stockable, stock_actuel FROM finance_categories WHERE id = ?");
    $stmt->execute([$id_ce]);
    $ce = $stmt->fetch();
    if ($ce['is_stockable'] == 0 && $ce['stock_actuel'] === null) {
        echo "<p style='color:green;'>✓ Cotisation CE configurée correctement (non stockable, stock NULL).</p>";
    } else {
        echo "<p style='color:red;'>✗ Cotisation CE mal configurée.</p>";
    }

    echo "<h2>Logic verification passed (check output above).</h2>";

} catch (Exception $e) {
    echo "<p style='color:red;'>ERROR: " . $e->getMessage() . "</p>";
}
