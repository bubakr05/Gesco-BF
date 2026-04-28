<?php
session_start();
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'Concepteur') {
        header('Location: maintenance.php');
    } else {
        header('Location: dashboard.php');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GESCO-BF | Gestion scolaire intuitive pour les &eacute;coles primaires</title>
    <meta name="description" content="GESCO-BF centralise les &eacute;l&egrave;ves, notes, bulletins et finances dans une plateforme claire, locale et adapt&eacute;e aux &eacute;coles primaires du Burkina Faso.">
    <link rel="stylesheet" href="public/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/aos@2.3.1/dist/aos.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="public/css/landing-main.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="public/css/landing-components.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="public/css/app-theme.css?v=<?php echo time(); ?>">
</head>
<body>
<a class="skip-link" href="#main-content">Aller au contenu</a>
<div class="page-progress" aria-hidden="true">
    <span class="page-progress-bar"></span>
</div>

<nav class="navbar navbar-expand-lg fixed-top navbar-gesco" aria-label="Navigation principale">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-graduation-cap" aria-hidden="true"></i>
            GESCO-BF
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Ouvrir le menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link" href="#pourquoi">Pourquoi</a></li>
                <li class="nav-item"><a class="nav-link" href="#fonctionnalites">Modules</a></li>
                <li class="nav-item"><a class="nav-link" href="#parcours">Parcours</a></li>
                <li class="nav-item"><a class="nav-link" href="#tarifs">Tarifs</a></li>
                <li class="nav-item"><a class="nav-link" href="#faq">FAQ</a></li>
            </ul>

            <div class="nav-actions d-flex gap-2">
                <a href="auth.php" class="btn btn-outline-gesco btn-sm">Se connecter</a>
                <a href="auth.php?tab=signup" class="btn btn-primary-gesco btn-sm btn-icon">
                    Cr&eacute;er mon &eacute;cole <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>
</nav>

<main id="main-content">
    <section class="hero-section">
        <div class="hero-pattern"></div>
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6" data-aos="fade-right">
                    <div class="hero-badge">
                        <i class="fas fa-shield-heart" aria-hidden="true"></i>
                        Pens&eacute; pour les &eacute;coles primaires au Burkina Faso
                    </div>

                    <h1 class="hero-title">
                        Pilotez votre &eacute;cole dans un espace <span class="text-gradient">plus clair</span>, <span class="text-gradient">plus rapide</span>, plus serein
                    </h1>

                    <p class="hero-subtitle">
                        GESCO-BF r&eacute;unit les &eacute;l&egrave;ves, les notes, les bulletins et les finances dans une interface simple &agrave; prendre en main par la direction, les enseignants et l'administration.
                    </p>

                    <div class="hero-actions">
                        <a href="auth.php?tab=signup" class="btn btn-primary-gesco btn-lg btn-icon">
                            Cr&eacute;er mon &eacute;cole <i class="fas fa-arrow-right" aria-hidden="true"></i>
                        </a>
                        <a href="#parcours" class="btn btn-secondary-gesco btn-lg">
                            Voir comment &ccedil;a marche
                        </a>
                    </div>

                    <div class="hero-support-row">
                        <div class="hero-support-note">
                            <i class="fas fa-circle-check" aria-hidden="true"></i>
                            Mise en route accompagn&eacute;e, import initial et support local.
                        </div>
                        <a href="https://wa.me/22671460802" target="_blank" rel="noopener noreferrer" class="hero-assistance-link">
                            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                            Parler &agrave; l'assistance
                        </a>
                    </div>

                    <ul class="hero-benefits list-unstyled">
                        <li><i class="fas fa-check" aria-hidden="true"></i> Une seule source de v&eacute;rit&eacute; pour toute l'&eacute;cole</li>
                        <li><i class="fas fa-check" aria-hidden="true"></i> Des &eacute;crans pens&eacute;s pour aller &agrave; l'essentiel</li>
                        <li><i class="fas fa-check" aria-hidden="true"></i> Bulletins et paiements suivis sans tableurs dispers&eacute;s</li>
                    </ul>

                    <div class="hero-stats">
                        <div class="stat-item">
                            <h4 class="counter" data-target="50+">0</h4>
                            <p>&Eacute;coles accompagn&eacute;es</p>
                        </div>
                        <div class="stat-item">
                            <h4 class="counter" data-target="10000+">0</h4>
                            <p>&Eacute;l&egrave;ves g&eacute;r&eacute;s</p>
                        </div>
                        <div class="stat-item">
                            <h4 class="counter" data-target="89%">0</h4>
                            <p>Satisfaction client</p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6" data-aos="fade-left" data-aos-delay="120">
                    <div class="hero-visual">
                        <div class="hero-card tilt-card">
                            <div class="hero-card-heading">
                                <div class="hero-card-brand">
                                    <div class="hero-card-icon">
                                        <i class="fas fa-school text-warning fs-3" aria-hidden="true"></i>
                                    </div>
                                    <div>
                                        <h5 class="fw-bold mb-0">&Eacute;cole Primaire Les &Eacute;toiles</h5>
                                        <small class="text-muted">Ouagadougou, Burkina Faso</small>
                                    </div>
                                </div>
                                <span class="badge-gesco badge-success"><i class="fas fa-check-circle" aria-hidden="true"></i> Ann&eacute;e active</span>
                            </div>

                            <div class="row g-3">
                                <div class="col-6">
                                    <div class="p-3 bg-light rounded-3">
                                        <small class="text-muted d-block">Total &eacute;l&egrave;ves</small>
                                        <strong class="fs-4 text-warning">487</strong>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-3 bg-light rounded-3">
                                        <small class="text-muted d-block">Moyenne g&eacute;n&eacute;rale</small>
                                        <strong class="fs-4 text-success">12.4/20</strong>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-3 bg-light rounded-3">
                                        <small class="text-muted d-block">Taux de r&eacute;ussite</small>
                                        <strong class="fs-4 text-info">89%</strong>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-3 bg-light rounded-3">
                                        <small class="text-muted d-block">Recouvrement</small>
                                        <strong class="fs-4 text-primary">94%</strong>
                                    </div>
                                </div>
                            </div>

                            <div class="hero-card-checklist">
                                <div class="hero-card-check">
                                    <i class="fas fa-file-circle-check" aria-hidden="true"></i>
                                    Bulletins du trimestre pr&ecirc;ts pour impression
                                </div>
                                <div class="hero-card-check">
                                    <i class="fas fa-wallet" aria-hidden="true"></i>
                                    Paiements du jour visibles en un coup d'oeil
                                </div>
                                <div class="hero-card-check">
                                    <i class="fas fa-users-viewfinder" aria-hidden="true"></i>
                                    Direction, enseignants et caisse align&eacute;s
                                </div>
                            </div>
                        </div>

                        <div class="floating-element floating-element-1">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fas fa-file-pdf text-danger fs-4" aria-hidden="true"></i>
                                <div>
                                    <small class="text-muted d-block">Bulletin g&eacute;n&eacute;r&eacute;</small>
                                    <strong>CE1 - Trimestre 1</strong>
                                </div>
                            </div>
                        </div>

                        <div class="floating-element floating-element-2">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fas fa-bell text-warning fs-4" aria-hidden="true"></i>
                                <div>
                                    <small class="text-muted d-block">Alerte utile</small>
                                    <strong>3 paiements re&ccedil;us aujourd'hui</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="proof-strip-section" aria-label="Points de confiance">
        <div class="container">
            <div class="proof-strip" data-aos="fade-up">
                <div class="proof-item">
                    <i class="fas fa-bolt" aria-hidden="true"></i>
                    <div>
                        <strong>Mise en route guid&eacute;e</strong>
                        <span>Param&eacute;trage initial plus simple pour l'&eacute;quipe.</span>
                    </div>
                </div>
                <div class="proof-item">
                    <i class="fas fa-file-pdf" aria-hidden="true"></i>
                    <div>
                        <strong>Bulletins PDF pr&ecirc;ts</strong>
                        <span>Sorties rapides avec logo et donn&eacute;es centralis&eacute;es.</span>
                    </div>
                </div>
                <div class="proof-item">
                    <i class="fas fa-comments" aria-hidden="true"></i>
                    <div>
                        <strong>Support local</strong>
                        <span>Assistance WhatsApp et accompagnement &agrave; l'usage.</span>
                    </div>
                </div>
                <div class="proof-item">
                    <i class="fas fa-chart-pie" aria-hidden="true"></i>
                    <div>
                        <strong>Vision quotidienne</strong>
                        <span>Notes, recouvrements et effectifs visibles au bon moment.</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="problem-section" id="pourquoi">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-label"><i class="fas fa-compass me-2" aria-hidden="true"></i>Pourquoi les &eacute;quipes gagnent du temps</span>
                <h2 class="section-title">Une gestion plus intuitive, du premier clic au bilan de fin de trimestre</h2>
                <p class="section-subtitle">La page vous montre clairement ce que vous pouvez faire, mais l'outil vous aide surtout &agrave; savoir quoi faire ensuite.</p>
            </div>

            <div class="problem-grid">
                <article class="problem-card" data-aos="fade-up">
                    <span class="problem-chip">Avant</span>
                    <h3 class="problem-title">Des informations dispers&eacute;es entre cahiers, tableurs et messages</h3>
                    <p class="problem-desc">Difficile de savoir quelle donn&eacute;e est &agrave; jour quand l'inscription, les notes et les paiements vivent dans plusieurs supports.</p>
                    <div class="problem-solution">
                        <i class="fas fa-check-circle" aria-hidden="true"></i>
                        GESCO-BF regroupe les dossiers, les classes, les notes et les r&egrave;glements dans le m&ecirc;me parcours.
                    </div>
                </article>

                <article class="problem-card" data-aos="fade-up" data-aos-delay="80">
                    <span class="problem-chip">Pendant</span>
                    <h3 class="problem-title">Des actions importantes cach&eacute;es au milieu de l'interface</h3>
                    <p class="problem-desc">Quand l'interface charge trop d'options, l'utilisateur h&eacute;site et perd du temps sur les t&acirc;ches les plus urgentes.</p>
                    <div class="problem-solution">
                        <i class="fas fa-check-circle" aria-hidden="true"></i>
                        Les actions cl&eacute;s sont mises en avant, regroup&eacute;es par besoin et compr&eacute;hensibles sans formation longue.
                    </div>
                </article>

                <article class="problem-card" data-aos="fade-up" data-aos-delay="160">
                    <span class="problem-chip">Apr&egrave;s</span>
                    <h3 class="problem-title">Des bulletins et rapports sortis dans l'urgence</h3>
                    <p class="problem-desc">La fin de trimestre devient stressante quand il faut recalculer, corriger ou recompter &agrave; la main.</p>
                    <div class="problem-solution">
                        <i class="fas fa-check-circle" aria-hidden="true"></i>
                        Les calculs, les documents et les indicateurs sont pr&ecirc;ts plus vite pour aider la direction &agrave; d&eacute;cider.
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="features-section" id="fonctionnalites">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-label"><i class="fas fa-th-large me-2" aria-hidden="true"></i>Modules utiles au quotidien</span>
                <h2 class="section-title">Chaque &eacute;quipe retrouve vite son chemin</h2>
                <p class="section-subtitle">L'exp&eacute;rience est organis&eacute;e autour des t&acirc;ches concr&egrave;tes de l'&eacute;cole, pas autour d'options abstraites.</p>
            </div>

            <div class="use-case-grid">
                <article class="use-case-card" data-aos="fade-up">
                    <div class="use-case-icon"><i class="fas fa-school" aria-hidden="true"></i></div>
                    <h3>Direction</h3>
                    <p>Suivre les effectifs, les performances et les paiements sans chercher l'information &agrave; plusieurs endroits.</p>
                    <ul class="use-case-points">
                        <li>Vue d'ensemble imm&eacute;diate</li>
                        <li>Indicateurs de pilotage plus lisibles</li>
                    </ul>
                </article>

                <article class="use-case-card" data-aos="fade-up" data-aos-delay="80">
                    <div class="use-case-icon"><i class="fas fa-chalkboard-user" aria-hidden="true"></i></div>
                    <h3>Enseignants</h3>
                    <p>Saisir les notes et retrouver les classes sans faire d'aller-retour inutiles ni ressaisies manuelles.</p>
                    <ul class="use-case-points">
                        <li>Saisie plus fluide par classe</li>
                        <li>Bulletins pr&ecirc;ts plus rapidement</li>
                    </ul>
                </article>

                <article class="use-case-card" data-aos="fade-up" data-aos-delay="160">
                    <div class="use-case-icon"><i class="fas fa-wallet" aria-hidden="true"></i></div>
                    <h3>Administration</h3>
                    <p>Encaisser, v&eacute;rifier et relancer avec un historique fiable pour chaque &eacute;l&egrave;ve et chaque ann&eacute;e scolaire.</p>
                    <ul class="use-case-points">
                        <li>Recouvrements mieux suivis</li>
                        <li>Rapports financiers plus clairs</li>
                    </ul>
                </article>
            </div>

            <div class="features-grid">
                <div class="feature-card card" data-aos="fade-up">
                    <div class="feature-icon icon-box"><i class="fas fa-chart-line" aria-hidden="true"></i></div>
                    <h3 class="feature-title">Tableau de bord guid&eacute;</h3>
                    <p class="feature-desc">Les chiffres les plus utiles remontent d'abord pour aider &agrave; prioriser les actions du jour sans surcharger l'&eacute;cran.</p>
                </div>
                <div class="feature-card card" data-aos="fade-up" data-aos-delay="60">
                    <div class="feature-icon icon-box"><i class="fas fa-user-graduate" aria-hidden="true"></i></div>
                    <h3 class="feature-title">Dossiers &eacute;l&egrave;ves centralis&eacute;s</h3>
                    <p class="feature-desc">Inscription, classe, statut et historique restent regroup&eacute;s pour retrouver chaque &eacute;l&egrave;ve plus vite.</p>
                </div>
                <div class="feature-card card" data-aos="fade-up" data-aos-delay="120">
                    <div class="feature-icon icon-box"><i class="fas fa-edit" aria-hidden="true"></i></div>
                    <h3 class="feature-title">Saisie des notes simplifi&eacute;e</h3>
                    <p class="feature-desc">Les moyennes, rangs et appr&eacute;ciations se calculent automatiquement pour r&eacute;duire les erreurs de fin de p&eacute;riode.</p>
                </div>
                <div class="feature-card card" data-aos="fade-up">
                    <div class="feature-icon icon-box"><i class="fas fa-file-pdf" aria-hidden="true"></i></div>
                    <h3 class="feature-title">Bulletins et documents pr&ecirc;ts</h3>
                    <p class="feature-desc">Les PDF sont g&eacute;n&eacute;r&eacute;s rapidement avec une mise en forme coh&eacute;rente et les donn&eacute;es de l'&eacute;cole.</p>
                </div>
                <div class="feature-card card" data-aos="fade-up" data-aos-delay="60">
                    <div class="feature-icon icon-box"><i class="fas fa-coins" aria-hidden="true"></i></div>
                    <h3 class="feature-title">Finances plus lisibles</h3>
                    <p class="feature-desc">Les paiements, retards et encaissements sont visibles en contexte pour mieux relancer et mieux d&eacute;cider.</p>
                </div>
                <div class="feature-card card" data-aos="fade-up" data-aos-delay="120">
                    <div class="feature-icon icon-box"><i class="fas fa-layer-group" aria-hidden="true"></i></div>
                    <h3 class="feature-title">Organisation multi-&eacute;tapes</h3>
                    <p class="feature-desc">Ann&eacute;es scolaires, classes, param&egrave;tres et sauvegardes suivent un parcours logique plus facile &agrave; comprendre.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="how-it-works" id="parcours">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-label"><i class="fas fa-route me-2" aria-hidden="true"></i>Parcours de d&eacute;marrage</span>
                <h2 class="section-title">Vous savez quoi faire ensuite, sans vous perdre</h2>
                <p class="section-subtitle">Le chemin de mise en route est d&eacute;coup&eacute; en &eacute;tapes simples pour garder l'&eacute;quipe en confiance.</p>
            </div>

            <div class="steps-container">
                <div class="step-item" data-aos="fade-up">
                    <div class="step-number">1</div>
                    <div class="step-content">
                        <h4 class="fw-bold mb-2"><i class="fas fa-user-plus me-2" style="color:var(--primary)" aria-hidden="true"></i>Cr&eacute;ez votre &eacute;cole</h4>
                        <p class="mb-0" style="color:var(--gray-500)">Vous renseignez l'&eacute;tablissement et le premier compte administrateur, puis l'interface vous guide vers les param&egrave;tres essentiels.</p>
                    </div>
                </div>
                <div class="step-item" data-aos="fade-up" data-aos-delay="100">
                    <div class="step-number">2</div>
                    <div class="step-content">
                        <h4 class="fw-bold mb-2"><i class="fas fa-cogs me-2" style="color:var(--primary)" aria-hidden="true"></i>Ajoutez les donn&eacute;es de base</h4>
                        <p class="mb-0" style="color:var(--gray-500)">Classes, mati&egrave;res, enseignants et &eacute;l&egrave;ves sont configur&eacute;s dans l'ordre utile pour &eacute;viter les blocages au moment de l'usage.</p>
                    </div>
                </div>
                <div class="step-item" data-aos="fade-up" data-aos-delay="200">
                    <div class="step-number">3</div>
                    <div class="step-content">
                        <h4 class="fw-bold mb-2"><i class="fas fa-rocket me-2" style="color:var(--primary)" aria-hidden="true"></i>Travaillez au quotidien</h4>
                        <p class="mb-0" style="color:var(--gray-500)">La saisie des notes, les bulletins, les paiements et les statistiques suivent ensuite un parcours coh&eacute;rent qui limite les retours en arri&egrave;re.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="dashboard-preview-section" id="apercu">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-label"><i class="fas fa-desktop me-2" aria-hidden="true"></i>Aper&ccedil;u de l'interface</span>
                <h2 class="section-title">Une interface qui met les bons rep&egrave;res au bon endroit</h2>
                <p class="section-subtitle">Navigation simple, blocs lisibles et informations prioritaires visibles rapidement.</p>
            </div>

            <div class="preview-highlights" data-aos="fade-up">
                <div class="preview-highlight"><i class="fas fa-eye" aria-hidden="true"></i> Lecture rapide des indicateurs</div>
                <div class="preview-highlight"><i class="fas fa-folder-open" aria-hidden="true"></i> Acc&egrave;s direct aux modules essentiels</div>
                <div class="preview-highlight"><i class="fas fa-list-check" aria-hidden="true"></i> Priorit&eacute;s du jour plus faciles &agrave; rep&eacute;rer</div>
            </div>

            <div data-aos="zoom-in" data-aos-duration="900">
                <div class="mockup">
                    <div class="mockup-header">
                        <div class="mockup-dot"></div>
                        <div class="mockup-dot"></div>
                        <div class="mockup-dot"></div>
                    </div>
                    <div class="mockup-content">
                        <div class="mockup-sidebar">
                            <div class="mockup-nav-item active"><i class="fas fa-home" aria-hidden="true"></i> Dashboard</div>
                            <div class="mockup-nav-item"><i class="fas fa-user-graduate" aria-hidden="true"></i> &Eacute;l&egrave;ves</div>
                            <div class="mockup-nav-item"><i class="fas fa-chalkboard" aria-hidden="true"></i> Classes</div>
                            <div class="mockup-nav-item"><i class="fas fa-edit" aria-hidden="true"></i> Notes</div>
                            <div class="mockup-nav-item"><i class="fas fa-file-pdf" aria-hidden="true"></i> Bulletins</div>
                            <div class="mockup-nav-item"><i class="fas fa-coins" aria-hidden="true"></i> Finances</div>
                            <div class="mockup-nav-item"><i class="fas fa-chart-bar" aria-hidden="true"></i> Statistiques</div>
                        </div>
                        <div class="mockup-main">
                            <div class="mockup-stats">
                                <div class="mockup-stat-card">
                                    <div class="mockup-stat-value">487</div>
                                    <div class="mockup-stat-label">&Eacute;l&egrave;ves inscrits</div>
                                </div>
                                <div class="mockup-stat-card">
                                    <div class="mockup-stat-value">12</div>
                                    <div class="mockup-stat-label">Classes actives</div>
                                </div>
                                <div class="mockup-stat-card">
                                    <div class="mockup-stat-value">94%</div>
                                    <div class="mockup-stat-label">Recouvrement</div>
                                </div>
                            </div>
                            <div class="mockup-chart">
                                <div class="chart-bar"></div>
                                <div class="chart-bar"></div>
                                <div class="chart-bar"></div>
                                <div class="chart-bar"></div>
                                <div class="chart-bar"></div>
                                <div class="chart-bar"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="pricing-section" id="tarifs">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-label badge-info"><i class="fas fa-tags me-2" aria-hidden="true"></i>Tarification transparente</span>
                <h2 class="section-title">Choisissez une formule claire d&egrave;s le d&eacute;part</h2>
                <p class="section-subtitle">Tous les plans incluent l'acc&egrave;s &agrave; la plateforme et un accompagnement &agrave; la prise en main.</p>
            </div>

            <div class="pricing-note" data-aos="fade-up">
                <i class="fas fa-circle-info" aria-hidden="true"></i>
                Vous h&eacute;sitez sur la formule ? L'&eacute;quipe vous aide &agrave; choisir selon le nombre d'&eacute;l&egrave;ves et l'organisation de votre &eacute;cole.
            </div>

            <div class="pricing-grid">
                <div class="pricing-card card" data-aos="fade-up">
                    <h3 class="pricing-name">Starter</h3>
                    <p class="pricing-desc">Pour d&eacute;marrer avec une petite structure</p>
                    <div class="pricing-price">15 000 <span>FCFA/mois</span></div>
                    <p class="small text-muted">Jusqu'&agrave; 100 &eacute;l&egrave;ves</p>
                    <ul class="pricing-features">
                        <li><i class="fas fa-check-circle" aria-hidden="true"></i> Gestion des &eacute;l&egrave;ves</li>
                        <li><i class="fas fa-check-circle" aria-hidden="true"></i> Notes et bulletins PDF</li>
                        <li><i class="fas fa-check-circle" aria-hidden="true"></i> Support de prise en main</li>
                        <li><i class="fas fa-check-circle" aria-hidden="true"></i> 1 administrateur</li>
                    </ul>
                    <a href="auth.php?tab=signup&plan=starter" class="btn btn-outline-gesco w-100">Commencer simplement</a>
                </div>
                <div class="pricing-card card featured" data-aos="fade-up" data-aos-delay="100">
                    <h3 class="pricing-name">Pro</h3>
                    <p class="pricing-desc">Pour les &eacute;coles qui veulent tout centraliser</p>
                    <div class="pricing-price">35 000 <span>FCFA/mois</span></div>
                    <p class="small text-muted">Jusqu'&agrave; 500 &eacute;l&egrave;ves</p>
                    <ul class="pricing-features">
                        <li><i class="fas fa-check-circle" aria-hidden="true"></i> Tout du plan Starter</li>
                        <li><i class="fas fa-check-circle" aria-hidden="true"></i> Finances compl&egrave;tes</li>
                        <li><i class="fas fa-check-circle" aria-hidden="true"></i> Statistiques avanc&eacute;es</li>
                        <li><i class="fas fa-check-circle" aria-hidden="true"></i> 3 administrateurs</li>
                    </ul>
                    <a href="auth.php?tab=signup&plan=pro" class="btn btn-primary-gesco w-100">Choisir la formule Pro</a>
                </div>
                <div class="pricing-card card" data-aos="fade-up" data-aos-delay="200">
                    <h3 class="pricing-name">Enterprise</h3>
                    <p class="pricing-desc">Pour les r&eacute;seaux et organisations multi-&eacute;coles</p>
                    <div class="pricing-price">Sur <span>devis</span></div>
                    <p class="small text-muted">&Eacute;l&egrave;ves illimit&eacute;s</p>
                    <ul class="pricing-features">
                        <li><i class="fas fa-check-circle" aria-hidden="true"></i> Multi-&eacute;coles</li>
                        <li><i class="fas fa-check-circle" aria-hidden="true"></i> Accompagnement d&eacute;di&eacute;</li>
                        <li><i class="fas fa-check-circle" aria-hidden="true"></i> Support prioritaire</li>
                        <li><i class="fas fa-check-circle" aria-hidden="true"></i> Administrateurs illimit&eacute;s</li>
                    </ul>
                    <a href="https://wa.me/22671460802" target="_blank" rel="noopener noreferrer" class="btn btn-outline-gesco w-100">Demander un devis</a>
                </div>
            </div>
        </div>
    </section>

    <section class="testimonials-section" id="temoignages">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-label"><i class="fas fa-heart me-2" aria-hidden="true"></i>T&eacute;moignages</span>
                <h2 class="section-title">Des retours concrets, pas seulement des promesses</h2>
                <p class="section-subtitle">Les &eacute;tablissements mettent surtout en avant le gain de clart&eacute; et de temps au quotidien.</p>
            </div>

            <div class="trust-metrics" data-aos="fade-up">
                <div class="trust-metric"><strong>Temps gagn&eacute;</strong><span>sur les bulletins et les contr&ocirc;les de paiements</span></div>
                <div class="trust-metric"><strong>Moins d'erreurs</strong><span>gr&acirc;ce aux calculs et historiques centralis&eacute;s</span></div>
                <div class="trust-metric"><strong>Plus de visibilit&eacute;</strong><span>pour la direction et l'administration</span></div>
            </div>

            <div class="row g-4">
                <div class="col-md-4" data-aos="fade-up">
                    <div class="testimonial-card">
                        <div class="testimonial-stars">
                            <i class="fas fa-star" aria-hidden="true"></i><i class="fas fa-star" aria-hidden="true"></i><i class="fas fa-star" aria-hidden="true"></i><i class="fas fa-star" aria-hidden="true"></i><i class="fas fa-star" aria-hidden="true"></i>
                        </div>
                        <div class="testimonial-text">"Les bulletins sortent vite et proprement. Nos enseignants ne perdent plus des heures &agrave; tout reprendre &agrave; la main."</div>
                        <div class="testimonial-author">
                            <div class="testimonial-avatar">AD</div>
                            <div>
                                <strong>Amadou Diallo</strong>
                                <small class="d-block" style="color:var(--gray-500)">Directeur, Ouagadougou</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="80">
                    <div class="testimonial-card">
                        <div class="testimonial-stars">
                            <i class="fas fa-star" aria-hidden="true"></i><i class="fas fa-star" aria-hidden="true"></i><i class="fas fa-star" aria-hidden="true"></i><i class="fas fa-star" aria-hidden="true"></i><i class="fas fa-star" aria-hidden="true"></i>
                        </div>
                        <div class="testimonial-text">"La gestion financi&egrave;re est devenue plus claire. On voit tout de suite o&ugrave; en sont les recouvrements et les retards."</div>
                        <div class="testimonial-author">
                            <div class="testimonial-avatar">SK</div>
                            <div>
                                <strong>Sarah Konat&eacute;</strong>
                                <small class="d-block" style="color:var(--gray-500)">Directrice, Bobo-Dioulasso</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="160">
                    <div class="testimonial-card">
                        <div class="testimonial-stars">
                            <i class="fas fa-star" aria-hidden="true"></i><i class="fas fa-star" aria-hidden="true"></i><i class="fas fa-star" aria-hidden="true"></i><i class="fas fa-star" aria-hidden="true"></i><i class="fas fa-star-half-alt" aria-hidden="true"></i>
                        </div>
                        <div class="testimonial-text">"Le suivi acad&eacute;mique est plus fiable et les fins d'ann&eacute;e sont moins stressantes, parce que les donn&eacute;es sont d&eacute;j&agrave; bien organis&eacute;es."</div>
                        <div class="testimonial-author">
                            <div class="testimonial-avatar">IO</div>
                            <div>
                                <strong>Issa Ou&eacute;draogo</strong>
                                <small class="d-block" style="color:var(--gray-500)">Directeur, Koudougou</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="faq-section" id="faq">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-label"><i class="fas fa-circle-question me-2" aria-hidden="true"></i>Questions fr&eacute;quentes</span>
                <h2 class="section-title">Les r&eacute;ponses essentielles avant de vous lancer</h2>
                <p class="section-subtitle">Les blocages les plus courants sont clarifi&eacute;s ici pour rassurer l'&eacute;quipe d&egrave;s la premi&egrave;re visite.</p>
            </div>

            <div class="faq-grid">
                <details class="faq-item" data-aos="fade-up">
                    <summary>Est-ce que l'&eacute;quipe peut prendre l'outil en main rapidement ?</summary>
                    <p>Oui. Le parcours de configuration est progressif et l'assistance peut accompagner les premi&egrave;res &eacute;tapes pour &eacute;viter les blocages au d&eacute;marrage.</p>
                </details>
                <details class="faq-item" data-aos="fade-up" data-aos-delay="60">
                    <summary>Peut-on suivre les paiements et les retards par &eacute;l&egrave;ve ?</summary>
                    <p>Oui. Les r&egrave;glements, les montants attendus et l'historique des encaissements restent reli&eacute;s au dossier de l'&eacute;l&egrave;ve.</p>
                </details>
                <details class="faq-item" data-aos="fade-up" data-aos-delay="120">
                    <summary>Les bulletins sont-ils g&eacute;n&eacute;r&eacute;s automatiquement ?</summary>
                    <p>Oui. Une fois les notes renseign&eacute;es, les bulletins PDF peuvent &ecirc;tre produits rapidement avec une mise en page coh&eacute;rente.</p>
                </details>
                <details class="faq-item" data-aos="fade-up">
                    <summary>Faut-il tout ressaisir si l'&eacute;cole a d&eacute;j&agrave; des fichiers ?</summary>
                    <p>Pas forc&eacute;ment. Selon l'organisation actuelle, l'&eacute;quipe peut vous aider &agrave; pr&eacute;parer l'import des donn&eacute;es de base pour gagner du temps.</p>
                </details>
                <details class="faq-item" data-aos="fade-up" data-aos-delay="60">
                    <summary>Le support est-il disponible apr&egrave;s l'inscription ?</summary>
                    <p>Oui. L'assistance reste accessible pour la prise en main, les questions de param&eacute;trage et le choix de la formule la plus adapt&eacute;e.</p>
                </details>
                <details class="faq-item" data-aos="fade-up" data-aos-delay="120">
                    <summary>GESCO-BF convient-il &agrave; plusieurs &eacute;coles ?</summary>
                    <p>Oui. Une formule multi-&eacute;coles est pr&eacute;vue pour les r&eacute;seaux, avec un accompagnement plus pouss&eacute; selon les besoins.</p>
                </details>
            </div>
        </div>
    </section>

    <section class="cta-section">
        <div class="cta-pattern"></div>
        <div class="container position-relative">
            <h2 class="display-5 fw-bold mb-3" data-aos="zoom-in">Pr&ecirc;t &agrave; rendre votre gestion scolaire plus fluide ?</h2>
            <p class="lead mb-4" data-aos="zoom-in" data-aos-delay="60" style="color:rgba(255,255,255,0.78)">
                Cr&eacute;ez votre &eacute;cole, avancez &eacute;tape par &eacute;tape, et gardez une vue claire sur l'essentiel.
            </p>

            <div class="cta-checklist" data-aos="zoom-in" data-aos-delay="90">
                <div class="cta-check-item"><i class="fas fa-check" aria-hidden="true"></i> Param&eacute;trage initial guid&eacute;</div>
                <div class="cta-check-item"><i class="fas fa-check" aria-hidden="true"></i> Support de proximit&eacute;</div>
                <div class="cta-check-item"><i class="fas fa-check" aria-hidden="true"></i> Tarifs faciles &agrave; comparer</div>
            </div>

            <div class="d-flex flex-wrap justify-content-center gap-3" data-aos="zoom-in" data-aos-delay="120">
                <a href="auth.php?tab=signup" class="btn btn-primary-gesco btn-lg">
                    <i class="fas fa-rocket me-2" aria-hidden="true"></i>Cr&eacute;er mon &eacute;cole
                </a>
                <a href="https://wa.me/22671460802" target="_blank" rel="noopener noreferrer" class="btn btn-outline-gesco btn-lg cta-outline-light">
                    <i class="fa-brands fa-whatsapp me-2" aria-hidden="true"></i>Contacter l'assistance
                </a>
            </div>
        </div>
    </section>
</main>

<footer class="footer-gesco">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="footer-brand"><i class="fas fa-graduation-cap" aria-hidden="true"></i> GESCO-BF</div>
                <p class="footer-desc">La solution de gestion scolaire moderne pour les &eacute;tablissements primaires qui veulent gagner en clart&eacute;, en rapidit&eacute; et en s&eacute;r&eacute;nit&eacute;.</p>
            </div>
            <div class="col-lg-2 col-md-4">
                <h5 class="footer-title">Produit</h5>
                <ul class="footer-links">
                    <li><a href="#pourquoi">Pourquoi</a></li>
                    <li><a href="#fonctionnalites">Modules</a></li>
                    <li><a href="#tarifs">Tarifs</a></li>
                </ul>
            </div>
            <div class="col-lg-2 col-md-4">
                <h5 class="footer-title">Acc&egrave;s</h5>
                <ul class="footer-links">
                    <li><a href="auth.php">Connexion</a></li>
                    <li><a href="auth.php?tab=signup">Inscription</a></li>
                    <li><a href="#faq">FAQ</a></li>
                </ul>
            </div>
            <div class="col-lg-4 col-md-4">
                <h5 class="footer-title">Contact</h5>
                <ul class="footer-links">
                    <li><a href="mailto:support@gesco-bf.net"><i class="fas fa-envelope me-2" aria-hidden="true"></i>support@gesco-bf.net</a></li>
                    <li><a href="tel:+22671460802"><i class="fas fa-phone me-2" aria-hidden="true"></i>+226 71 46 08 02</a></li>
                    <li><a href="https://wa.me/22671460802" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-whatsapp me-2" aria-hidden="true"></i>WhatsApp assistance</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p class="mb-0">&copy; <?php echo date('Y'); ?> GESCO-BF. Tous droits r&eacute;serv&eacute;s.</p>
            <p class="mb-0" style="color:var(--gray-700)">Con&ccedil;u pour accompagner les &eacute;coles au Burkina Faso.</p>
        </div>
    </div>
</footer>

<script src="public/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script src="public/js/landing.js?v=<?php echo time(); ?>"></script>
</body>
</html>
