<?php
require 'session_check.php';
require 'config/db.php';

if ($role != 'Administrateur') {
    exit;
}

$action = $_POST['action'] ?? '';
$ecoleId = (int)($_SESSION['ecole_id'] ?? 1);
$hasEcoleColumn = function_exists('table_has_column') && table_has_column($pdo, 'annees_scolaires', 'ecole_id');

if ($action === 'add') {
    try {
        if ($hasEcoleColumn) {
            $stmt = $pdo->prepare('INSERT INTO annees_scolaires (libelle, date_debut, date_fin, ecole_id) VALUES (?, ?, ?, ?)');
            $stmt->execute([$_POST['libelle'], $_POST['date_debut'], $_POST['date_fin'], $ecoleId]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO annees_scolaires (libelle, date_debut, date_fin) VALUES (?, ?, ?)');
            $stmt->execute([$_POST['libelle'], $_POST['date_debut'], $_POST['date_fin']]);
        }

        header('Location: annees_scolaires.php?success=' . urlencode('Annee creee avec succes'));
        exit;
    } catch (PDOException $e) {
        if ($e->getCode() == '23000') {
            header('Location: annees_scolaires.php?error=' . urlencode('Cette annee existe deja !'));
        } else {
            header('Location: annees_scolaires.php?error=' . urlencode('Erreur SQL: ' . $e->getMessage()));
        }
        exit;
    }
}

try {
    if ($action === 'edit') {
        $sql = 'UPDATE annees_scolaires SET libelle = ?, date_debut = ?, date_fin = ? WHERE id = ?';
        $params = [$_POST['libelle'], $_POST['date_debut'], $_POST['date_fin'], (int)$_POST['annee_id']];
        if ($hasEcoleColumn) {
            $sql .= ' AND ecole_id = ?';
            $params[] = $ecoleId;
        }
        $pdo->prepare($sql)->execute($params);

    } elseif ($action === 'activate') {
        $anneeId = (int)($_POST['annee_id'] ?? 0);
        if ($anneeId <= 0) {
            throw new Exception('Identifiant annee invalide.');
        }

        $pdo->beginTransaction();

        if ($hasEcoleColumn) {
            $pdo->prepare('UPDATE annees_scolaires SET active = 0 WHERE ecole_id = ?')->execute([$ecoleId]);
            $stmtAct = $pdo->prepare('UPDATE annees_scolaires SET active = 1 WHERE id = ? AND ecole_id = ?');
            $stmtAct->execute([$anneeId, $ecoleId]);
        } else {
            $pdo->exec('UPDATE annees_scolaires SET active = 0');
            $stmtAct = $pdo->prepare('UPDATE annees_scolaires SET active = 1 WHERE id = ?');
            $stmtAct->execute([$anneeId]);
        }

        if ($stmtAct->rowCount() < 1) {
            throw new Exception('Annee introuvable pour cette ecole.');
        }

        $pdo->commit();
        $_SESSION['selected_annee_id'] = $anneeId;

    } elseif ($action === 'delete') {
        $sql = 'DELETE FROM annees_scolaires WHERE id = ? AND active = 0';
        $params = [(int)$_POST['annee_id']];
        if ($hasEcoleColumn) {
            $sql .= ' AND ecole_id = ?';
            $params[] = $ecoleId;
        }
        $pdo->prepare($sql)->execute($params);
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($e->getCode() == '23000') {
        $error = 'Cette annee existe deja !';
    } else {
        $error = 'Erreur: ' . $e->getMessage();
    }
    header('Location: annees_scolaires.php?error=' . urlencode($error));
    exit;
}

header('Location: annees_scolaires.php?success=' . urlencode('Operation effectuee'));
exit;
?>
