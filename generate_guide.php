<?php
require 'fpdf186/fpdf.php';

class PDF extends FPDF {
    function Header() {
        // Logo
        $logoPath = __DIR__ . '/public/img/logo.jpg';
        // Check if file exists and is not empty
        if(file_exists($logoPath) && filesize($logoPath) > 0) {
            try {
                $this->Image($logoPath, 10, 6, 20);
            } catch (Exception $e) { /* Ignore */ }
        }
        
        $this->SetFont('Arial', 'B', 15);
        $this->Cell(80);
        $this->Cell(30, 10, mb_convert_encoding('GESCO-BF - Guide d\'Utilisation Complet', 'ISO-8859-1', 'UTF-8'), 0, 0, 'C');
        $this->Ln(20);
        
        // Ligne de séparation
        $this->SetDrawColor(200, 200, 200);
        $this->Line(10, 28, 200, 28);
        $this->Ln(5);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->PageNo() . '/{nb} - GESCO-BF', 0, 0, 'C');
    }

    function ChapterTitle($label) {
        $this->SetFont('Arial', 'B', 12);
        $this->SetFillColor(230, 240, 255);
        $this->SetDrawColor(100, 100, 180);
        $this->SetLineWidth(0.5);
        $this->Cell(0, 8, mb_convert_encoding("  $label", 'ISO-8859-1', 'UTF-8'), "B", 1, 'L', true);
        $this->Ln(4);
    }

    function SectionTitle($label) {
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(33, 37, 41); // Dark Gray
        $this->Cell(0, 10, mb_convert_encoding($label, 'ISO-8859-1', 'UTF-8'), 0, 1, 'L');
        $this->SetTextColor(0, 0, 0); // Reset
    }

    function BodyText($txt) {
        $this->SetFont('Times', '', 11);
        $this->MultiCell(0, 5, mb_convert_encoding($txt, 'ISO-8859-1', 'UTF-8'));
        $this->Ln(4);
    }
    
    function BulletPoint($txt) {
        $this->SetFont('Times', '', 11);
        $this->Cell(5);
        $this->Cell(5, 5, chr(149), 0, 0);
        $this->MultiCell(0, 5, mb_convert_encoding($txt, 'ISO-8859-1', 'UTF-8'));
    }
    
    function InfoBox($txt) {
        $this->SetFillColor(255, 250, 240); // Light Yellow
        $this->SetDrawColor(255, 200, 100);
        $this->SetFont('Times', 'I', 10);
        $this->MultiCell(0, 8, mb_convert_encoding("NOTE: " . $txt, 'ISO-8859-1', 'UTF-8'), 1, 'L', true);
        $this->Ln(4);
    }
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();

// --- COUVERTURE ---
$pdf->SetFont('Arial', 'B', 24);
$pdf->Ln(30);
$pdf->Cell(0, 10, mb_convert_encoding('MANUEL UTILISATEUR', 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');
$pdf->Ln(10);
$pdf->SetFont('Arial', '', 16);
$pdf->Cell(0, 10, mb_convert_encoding('Gestion Scolaire - GESCO-BF', 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');

if(file_exists(__DIR__ . '/public/img/embleme_bf.png')) {
    try {
        $pdf->Image(__DIR__ . '/public/img/embleme_bf.png', 85, 100, 40);
    } catch (Exception $e) { /* Ignore */ }
}

$pdf->SetY(200);
$pdf->SetFont('Arial', 'I', 12);
$pdf->Cell(0, 10, mb_convert_encoding('Version 2.0 - Janvier 2026', 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');

$pdf->AddPage();

// --- INTRODUCTION ---
$pdf->SectionTitle('1. Introduction');
$pdf->BodyText("Bienvenue dans GESCO-BF, la solution complète pour la gestion numérique des écoles primaires au Burkina Faso. Ce guide détaille toutes les fonctionnalités accessibles aux Administrateurs et aux Enseignants.");
$pdf->Ln(5);

// --- FONCTIONNALITÉS COMMUNES ---
$pdf->SectionTitle('2. Fonctionnalités Quotidiennes');

$pdf->ChapterTitle('A. Tableau de Bord & Recherche Rapide');
$pdf->BodyText("Le Tableau de Bord est votre centre de contrôle. En haut de la page, vous trouverez une barre de recherche intelligente.");
$pdf->BulletPoint("Utilisation : Saisissez le nom, le prénom ou le matricule d'un élève.");
$pdf->BulletPoint("Filtre : Vous pouvez restreindre la recherche à une classe spécifique via la liste déroulante.");
$pdf->BulletPoint("Résultats : Cliquez sur le nom de l'élève qui apparaît pour accéder directement à son dossier complet.");

$pdf->ChapterTitle('B. Gestion des Élèves (NOUVEAU)');
$pdf->BodyText("Les enseignants peuvent désormais gérer leur propre effectif.");
$pdf->BulletPoint("Inscription : Via la carte 'Mes Élèves' > 'Inscrire un nouvel élève'.");
$pdf->BulletPoint("Importation : Utile en début d'année pour ajouter toute une liste via un fichier Excel/CSV.");
$pdf->BulletPoint("Dossier Élève : Consultez les informations personnelles, les notes et l'historique de paiement.");

$pdf->ChapterTitle('C. Emploi du Temps');
$pdf->BodyText("Consultez et imprimez l'emploi du temps de chaque classe.");
$pdf->BulletPoint("Accès : Menu 'Planning' ou carte 'Planning' sur le tableau de bord.");
$pdf->BulletPoint("Visibilité : Les enseignants voient le planning de leur classe. L'administrateur voit tout.");

// --- MODULES SPÉCIFIQUES ---
$pdf->SectionTitle('3. Modules Spécialisés');

$pdf->ChapterTitle('A. Gestion des Finances');
$pdf->BodyText("GESCO-BF intègre un module de caisse simplifié pour la scolarité et les frais annexes.");
$pdf->BulletPoint("Configuration : L'admin définit les types de frais (Scolarité, Cantine, Tenue...).");
$pdf->BulletPoint("Paiement : Allez dans 'Finances'. Recherchez l'élève et cliquez sur 'Nouveau Paiement'.");
$pdf->BulletPoint("Reçus : Un reçu est généré automatiquement pour chaque versement (imprimable).");
$pdf->BulletPoint("Suivi : Code couleur dans les listes (Vert=Payé, Orange=Partiel, Rouge=Impayé).");

$pdf->ChapterTitle('B. Gestion des Matières et Notes');
$pdf->BodyText("Le cœur pédagogique du système.");
$pdf->BulletPoint("Matières : Définies par niveau (CP1, CM2...). Chaque matière a un coefficient.");
$pdf->BulletPoint("Saisie des Notes : Par trimestre. Possibilité de saisie rapide (toute la classe) ou individuelle.");
$pdf->BulletPoint("Bulletins : Génération automatique des bulletins avec calcul des moyennes, rangs et appréciations.");

$pdf->ChapterTitle('C. Module CEP (Examen)');
$pdf->BodyText("Dédié aux classes de CM2 pour la préparation à l'examen.");
$pdf->BulletPoint("Candidats : Liste automatique des élèves de CM2 éligibles.");
$pdf->BulletPoint("Carte d'identité scolaire : Génération des cartes pour l'examen.");
$pdf->BulletPoint("Résultats : Saisie des résultats à l'examen blanc ou final pour les statistiques de l'école.");

// --- ADMINISTRATION ---
$pdf->SectionTitle('4. Administration Système');

$pdf->ChapterTitle('Paramètres École');
$pdf->BodyText("Personnalisez l'application à l'image de votre établissement : Nom, Logo, Ville, CEB. Ces informations apparaissent sur tous les documents officiels (Bulletins, Reçus...).");

$pdf->ChapterTitle('Passage d\'Année');
$pdf->InfoBox("Attention : Cette opération est irréversible et doit être faite une seule fois par an, après la fin des cours.");
$pdf->BodyText("L'outil de migration permet de :");
$pdf->BulletPoint("Archiver l'année scolaire écoulée.");
$pdf->BulletPoint("Basculer automatiquement les élèves admis dans la classe supérieure (ex: CP1 -> CP2).");
$pdf->BulletPoint("Gérer les redoublants et les sortants.");

$pdf->Ln(20);
$pdf->SetFont('Arial', 'I', 10);
$pdf->Cell(0, 10, mb_convert_encoding('Fin du Guide - Pour toute assistance, contactez le support technique.', 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');

$pdf->Output('F', 'guide_utilisation_complet.pdf');
echo "Nouveau PDF généré : guide_utilisation_complet.pdf";
?>
