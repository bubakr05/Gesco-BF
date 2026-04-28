<?php
/**
 * stats.php - Dashboard Statistics Controller
 * Centralizes data fetching for the modern Antigravity UI.
 */
require_once 'config/db.php';
require_once 'src/services/StudentService.php';

$studentService = new StudentService($pdo, $_SESSION['ecole_id'] ?? null);

// 1. Determine the relevant school year
// Use the already defined $annee_active from dashboard.php if available, else fetch
if (!isset($annee_active) || !$annee_active) {
    $annee_active_stats = $studentService->determineActiveAnnee($_SESSION['selected_annee_id'] ?? null);
} else {
    $annee_active_stats = $annee_active;
}

$annee_id_stats = $annee_active_stats ? $annee_active_stats['id'] : null;

// 2. Fetch statistics (Role aware)
$current_role = $_SESSION['role'] ?? null;
$current_teacher_id = $_SESSION['enseignant_id'] ?? null;
$global_stats = $studentService->getGlobalStats($annee_id_stats, $current_role, $current_teacher_id);

// 3. Fetch Best Student (Role aware)
$best_student = $studentService->getBestStudent($annee_id_stats, $current_role, $current_teacher_id);

// 4. Prepare variables for the view
$total_eleves = $global_stats['effectif'] ?? 0;
$eleves_garcons = $global_stats['garcons'] ?? 0;
$eleves_filles = $global_stats['filles'] ?? 0;
$eleves_evalues = $global_stats['evalues'] ?? 0;
$eleves_admis = $global_stats['admis'] ?? 0;
$eleves_echoues = $global_stats['echoues'] ?? 0;
$nb_trim_stats = $global_stats['nb_trim'] ?? 0;
$moyenne_ecole = $global_stats['moyenne'] ?? 0;

// Note: This file is designed to be included in dashboard.php 
// or called via AJAX if needed in the future.
