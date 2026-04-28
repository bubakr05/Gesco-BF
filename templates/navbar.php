<?php
// Determine role for React Context
$currentRole = $role ?? 'Guest';
$layout_mode = $layout_mode ?? 'default';
$is_maintenance_layout = ($layout_mode === 'maintenance');

// Better detection of dashboard to prevent Dock overlap
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$isDashboard = (strpos($requestUri, 'dashboard.php') !== false) || ($requestUri == '/1gesco/') || ($requestUri == '/1gesco/index.php') || (basename($_SERVER['PHP_SELF']) == 'dashboard.php');
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<script>
  window.USER_CONTEXT = {
    role: "<?php echo $currentRole; ?>"
  };
</script>

<style>
.brand-logo {
    font-weight: 700;
    font-size: 1.1rem !important;
    letter-spacing: -0.02em;
    transition: opacity 0.2s ease;
}
.brand-logo:hover { opacity: 0.8; }
</style>

<nav class="navbar navbar-expand-lg navbar-glass fixed-top">
  <div class="container-fluid">
    <a class="navbar-brand brand-logo" href="<?php echo $is_maintenance_layout ? ((isset($_SESSION['is_super_admin']) && $_SESSION['is_super_admin'] == 1) ? 'super_admin_maintenance.php' : 'maintenance.php') : 'dashboard.php'; ?>">
        <img src="public/img/logo.jpg" alt="Logo" width="36" height="36" class="d-inline-block align-text-top me-2 rounded-circle shadow-sm">
        GESCO-BF
    </a>
    <div class="d-flex align-items-center">
      <a href="logout.php" class="btn btn-outline-danger btn-sm me-2 d-lg-none shadow-sm" title="Déconnexion">
        <i class="fas fa-sign-out-alt"></i>
      </a>
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
        <span class="navbar-toggler-icon" style="filter: invert(1);"></span>
      </button>
    </div>

    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">

        <?php if (!$is_maintenance_layout && isset($role) && in_array($role, ['Administrateur', 'Enseignant', 'Concepteur'])): ?>

        <!-- PÉDAGOGIE -->
        <li class="nav-item dropdown">
          <?php $isPedago = in_array($currentPage, ['eleves.php','eleve_form.php','saisie_notes.php','saisie_indiv.php','saisie_fluide.php','bulletins.php','bulletin_view.php','matieres.php','gestion_notes_classe.php','dossier_eleve.php']); ?>
          <a class="nav-link dropdown-toggle fw-medium <?php echo $isPedago ? 'text-primary fw-bold' : 'text-dark'; ?>" href="#" role="button" data-bs-toggle="dropdown">
            <i class="fas fa-graduation-cap me-1"></i> Pédagogie
          </a>
          <ul class="dropdown-menu border-0 shadow-lg">
            <?php if(can_access('students')): ?>
            <li><a class="dropdown-item<?php echo in_array($currentPage,['eleves.php','eleve_form.php','dossier_eleve.php']) ? ' active' : ''; ?>" href="eleves.php"><i class="fas fa-user-graduate me-2 text-info"></i>Élèves</a></li>
            <?php endif; ?>
            <?php if(can_access('notes')): ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item<?php echo in_array($currentPage,['saisie_notes.php','gestion_notes_classe.php']) ? ' active' : ''; ?>" href="saisie_notes.php"><i class="fas fa-users me-2 text-success"></i>Saisie par Classe</a></li>
            <li><a class="dropdown-item<?php echo $currentPage == 'saisie_indiv.php' ? ' active' : ''; ?>" href="saisie_indiv.php"><i class="fas fa-user-edit me-2 text-warning"></i>Saisie par Élève</a></li>
            <li><a class="dropdown-item<?php echo $currentPage == 'saisie_fluide.php' ? ' active' : ''; ?>" href="saisie_fluide.php"><i class="fas fa-bolt me-2 text-primary"></i>Saisie Rapide <span class="badge bg-primary ms-1" style="font-size:9px">BETA</span></a></li>
            <?php endif; ?>
            <?php if(can_access('bulletins')): ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item<?php echo in_array($currentPage,['bulletins.php','bulletin_view.php']) ? ' active' : ''; ?>" href="bulletins.php"><i class="fas fa-file-alt me-2 text-danger"></i>Bulletins & Bilans</a></li>
            <?php endif; ?>
            <?php if(can_access('subjects')): ?>
            <li><a class="dropdown-item<?php echo $currentPage == 'matieres.php' ? ' active' : ''; ?>" href="matieres.php"><i class="fas fa-book me-2 text-secondary"></i>Matières</a></li>
            <?php endif; ?>
          </ul>
        </li>

        <!-- FINANCE -->
        <?php if(can_access('finance')): ?>
        <li class="nav-item">
          <?php $isFinance = in_array($currentPage,['finance.php','finance_recouvrement.php']); ?>
          <a class="nav-link fw-medium <?php echo $isFinance ? 'text-primary fw-bold' : 'text-dark'; ?>"
             href="finance.php" <?php echo $isFinance ? 'aria-current="page"' : ''; ?>>
            <i class="fas fa-coins me-1"></i> Caisse
          </a>
        </li>
        <?php endif; ?>

        <!-- ADMINISTRATION (Admin/Concepteur seulement) -->
        <?php if (in_array($role, ['Administrateur', 'Concepteur'])): ?>
        <li class="nav-item dropdown">
          <?php $isAdmin = in_array($currentPage, ['classes.php','enseignants.php','annees_scolaires.php','ecole.php','planning.php','promotion.php','cep.php','classe_details.php']); ?>
          <a class="nav-link dropdown-toggle fw-medium <?php echo $isAdmin ? 'text-primary fw-bold' : 'text-dark'; ?>" href="#" role="button" data-bs-toggle="dropdown">
            <i class="fas fa-cog me-1"></i> Administration
          </a>
          <ul class="dropdown-menu border-0 shadow-lg">
            <?php if(can_access('classes')): ?>
            <li><a class="dropdown-item<?php echo in_array($currentPage,['classes.php','classe_details.php']) ? ' active' : ''; ?>" href="classes.php"><i class="fas fa-school me-2 text-secondary"></i>Classes</a></li>
            <?php endif; ?>
            <?php if(can_access('teachers')): ?>
            <li><a class="dropdown-item<?php echo $currentPage=='enseignants.php' ? ' active' : ''; ?>" href="enseignants.php"><i class="fas fa-chalkboard-teacher me-2 text-warning"></i>Enseignants</a></li>
            <?php endif; ?>
            <?php if(can_access('planning')): ?>
            <li><a class="dropdown-item<?php echo $currentPage=='planning.php' ? ' active' : ''; ?>" href="planning.php"><i class="fas fa-calendar-alt me-2 text-info"></i>Planning</a></li>
            <?php endif; ?>
            <li><hr class="dropdown-divider"></li>
            <?php if(can_access('promotion')): ?>
            <li><a class="dropdown-item<?php echo $currentPage=='promotion.php' ? ' active' : ''; ?>" href="promotion.php"><i class="fas fa-rocket me-2 text-primary"></i>Passage d'Année</a></li>
            <?php endif; ?>
            <?php if(can_access('cep')): ?>
            <li><a class="dropdown-item<?php echo $currentPage=='cep.php' ? ' active' : ''; ?>" href="cep.php"><i class="fas fa-award me-2 text-warning"></i>Session CEP</a></li>
            <?php endif; ?>
            <?php if(can_access('settings')): ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item<?php echo $currentPage=='ecole.php' ? ' active' : ''; ?>" href="ecole.php"><i class="fas fa-cogs me-2 text-secondary"></i>Paramètres École</a></li>
            <li><a class="dropdown-item<?php echo $currentPage=='annees_scolaires.php' ? ' active' : ''; ?>" href="annees_scolaires.php"><i class="fas fa-calendar me-2 text-secondary"></i>Années Scolaires</a></li>
            <?php endif; ?>
          </ul>
        </li>

        <!-- IA & ANALYTICS -->
        <li class="nav-item dropdown">
          <?php $isAnalytics = in_array($currentPage,['analytique.php','ai_alerts.php','ia_dashboard.php']); ?>
          <a class="nav-link dropdown-toggle fw-medium <?php echo $isAnalytics ? 'text-primary fw-bold' : 'text-dark'; ?>" href="#" role="button" data-bs-toggle="dropdown">
            <i class="fas fa-chart-line me-1"></i> Analytics
          </a>
          <ul class="dropdown-menu border-0 shadow-lg">
            <li><a class="dropdown-item<?php echo $currentPage=='analytique.php' ? ' active' : ''; ?>" href="analytique.php"><i class="fas fa-chart-pie me-2 text-primary"></i>Statistiques Globales</a></li>
            <li><a class="dropdown-item<?php echo $currentPage=='ai_alerts.php' ? ' active' : ''; ?>" href="ai_alerts.php"><i class="fas fa-brain me-2 text-danger"></i>Antigravity Predictor</a></li>
            <li><a class="dropdown-item<?php echo $currentPage=='ia_dashboard.php' ? ' active' : ''; ?>" href="ia_dashboard.php"><i class="fas fa-robot me-2 text-info"></i>IA Insights</a></li>
          </ul>
        </li>
        <?php endif; ?>

        <?php endif; // end !is_maintenance_layout ?>

      </ul>

      <!-- User Menu (Kept in top right) -->
      <ul class="navbar-nav ms-auto align-items-center gap-2">
        <?php if (!$is_maintenance_layout): ?>
        <!-- Sélecteur d'Année Scolaire -->
        <li class="nav-item dropdown me-2">
          <?php
            $sql_all_annees = 'SELECT id, libelle, active FROM annees_scolaires WHERE 1=1';
            $params_all_annees = [];
            if (function_exists('table_has_column') && table_has_column($pdo, 'annees_scolaires', 'ecole_id')) {
                $sql_all_annees .= ' AND ecole_id = ?';
                $params_all_annees[] = (int)($_SESSION['ecole_id'] ?? 1);
            }
            $sql_all_annees .= ' ORDER BY date_debut DESC, id DESC';
            $stmt_all_annees = $pdo->prepare($sql_all_annees);
            $stmt_all_annees->execute($params_all_annees);
            $all_annees = $stmt_all_annees->fetchAll();
            $label_annee = $annee_scolaire_info['libelle'] ?? 'Année ?';
          ?>
          <a class="nav-link dropdown-toggle badge <?php echo $is_archive ? 'bg-warning text-dark' : 'bg-primary text-white'; ?> px-3 py-2 shadow-sm"
             href="#" role="button" data-bs-toggle="dropdown" style="font-size: 0.85rem; border-radius: 20px;">
            <i class="fas fa-calendar-alt me-1"></i> <?php echo htmlspecialchars($label_annee); ?>
            <?php if ($is_archive): ?> <span class="ms-1 small">(Archive)</span> <?php endif; ?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0">
            <li><h6 class="dropdown-header">Changer d'année scolaire</h6></li>
            <?php foreach ($all_annees as $a): ?>
              <li>
                <a class="dropdown-item d-flex justify-content-between align-items-center <?php echo ($selected_annee_id == $a['id']) ? 'active bg-primary' : ''; ?>"
                   href="?set_annee=<?php echo $a['id']; ?>">
                  <?php echo htmlspecialchars($a['libelle']); ?>
                  <?php if ($a['active']): ?>
                    <span class="badge bg-success ms-2" style="font-size: 0.6rem;">ACTIVE</span>
                  <?php endif; ?>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </li>
        <?php endif; ?>

        <?php if ($is_archive && !$is_maintenance_layout): ?>
          <li class="nav-item d-none d-lg-block">
            <span class="badge bg-soft-warning text-warning border border-warning px-2" style="font-size: 0.7rem; letter-spacing: 1px;">MODE CONSULTATION</span>
          </li>
        <?php endif; ?>

        <?php if (!$isDashboard && !$is_maintenance_layout): ?>
          <li class="nav-item">
            <a href="javascript:history.back()" class="btn btn-sm btn-back-global shadow-sm me-lg-2">
              <i class="fas fa-chevron-left me-1"></i> Retour
            </a>
          </li>
        <?php endif; ?>

        <?php if ($is_maintenance_layout): ?>
          <?php if ($role === 'Concepteur' || (isset($_SESSION['is_super_admin']) && $_SESSION['is_super_admin'] == 1)): ?>
            <li class="nav-item">
              <a class="btn btn-sm btn-light shadow-sm me-2" href="maintenance.php">
                <i class="fas fa-tools me-1 text-danger"></i>Maintenance
              </a>
            </li>
          <?php endif; ?>
          <?php if (isset($_SESSION['is_super_admin']) && $_SESSION['is_super_admin'] == 1): ?>
            <li class="nav-item">
              <a class="btn btn-sm btn-outline-light shadow-sm" href="super_admin_maintenance.php">
                <i class="fas fa-shield-alt me-1"></i>Super Admin
              </a>
            </li>
          <?php endif; ?>
        <?php elseif ($role === 'Concepteur'): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle fw-bold text-danger" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="fas fa-user-shield me-1"></i>Concepteur
            </a>
            <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg rounded-lg">
              <li><a class="dropdown-item" href="admin_permissions.php"><i class="fas fa-shield-alt me-2 text-primary"></i>Droits Admin</a></li>
              <li><a class="dropdown-item" href="maintenance.php"><i class="fas fa-tools me-2 text-danger"></i>Maintenance</a></li>
            </ul>
          </li>
        <?php endif; ?>

        <li class="nav-item"><a class="nav-link active text-dark fw-bold" href="profil.php">👤 Mon Profil</a></li>
        <li class="nav-item d-none d-lg-block"><span class="badge bg-light text-dark border shadow-sm"><?php echo htmlspecialchars($username ?? ''); ?></span></li>
        <li class="nav-item"><a class="btn btn-danger btn-sm shadow-sm" href="logout.php">Déconnexion</a></li>
      </ul>
    </div>
  </div>
</nav>

<!-- Bottom Navigation Mobile (remplace le dock sur mobile) -->
<?php if (isset($_SESSION['role']) && !$is_maintenance_layout):
    $role_bn = $_SESSION['role'];
    $has_access_bn = function($code) {
        if (function_exists('can_access')) return can_access($code);
        return true;
    };
?>
<nav class="ag-bottom-nav d-lg-none" aria-label="Navigation mobile">
  <div class="ag-bottom-nav-items">
    <a href="dashboard.php" class="ag-bottom-nav-item <?php echo $currentPage=='dashboard.php' ? 'active' : ''; ?>">
      <i class="fas fa-th-large"></i>
      <span>Accueil</span>
    </a>
    <?php if ($has_access_bn('students')): ?>
    <a href="eleves.php" class="ag-bottom-nav-item <?php echo in_array($currentPage,['eleves.php','eleve_form.php','dossier_eleve.php']) ? 'active' : ''; ?>">
      <i class="fas fa-user-graduate"></i>
      <span>Élèves</span>
    </a>
    <?php endif; ?>
    <?php if ($has_access_bn('notes')): ?>
    <a href="saisie_notes.php" class="ag-bottom-nav-item <?php echo in_array($currentPage,['saisie_notes.php','gestion_notes_classe.php','saisie_indiv.php']) ? 'active' : ''; ?>">
      <i class="fas fa-edit"></i>
      <span>Notes</span>
    </a>
    <?php endif; ?>
    <?php if ($has_access_bn('finance')): ?>
    <a href="finance.php" class="ag-bottom-nav-item <?php echo in_array($currentPage,['finance.php','finance_recouvrement.php']) ? 'active' : ''; ?>">
      <i class="fas fa-coins"></i>
      <span>Caisse</span>
    </a>
    <?php endif; ?>
    <a href="profil.php" class="ag-bottom-nav-item <?php echo $currentPage=='profil.php' ? 'active' : ''; ?>">
      <i class="fas fa-user-circle"></i>
      <span>Profil</span>
    </a>
  </div>
</nav>
<?php endif; ?>

<!-- macOS Dock (desktop uniquement, pages non-dashboard) -->
<?php
$_isDashboard = ($currentPage == 'dashboard.php' || $currentPage == 'index.php' || empty($currentPage));
if (isset($_SESSION['role']) && !$_isDashboard && !$is_maintenance_layout):
    $role = $_SESSION['role'];
    $has_access = function($code) {
        if (function_exists('can_access')) return can_access($code);
        return true;
    };
?>
<style>
.gesco-dock-container {
    position: fixed;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 99999;
    transition: bottom 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    background: rgba(255, 255, 255, 0.88);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 20px;
    padding: 10px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
    display: flex;
    align-items: center;
    gap: 10px;
    pointer-events: auto;
}

.gesco-dock-container.visible { bottom: 20px; }

/* Desktop uniquement */
@media (max-width: 991px) {
    .gesco-dock-container, #dockTriggerZone { display: none !important; }
}

.dock-item {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    background: white;
    border-radius: 12px;
    color: #333;
    text-decoration: none;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.dock-item i { font-size: 1.3rem; }
.dock-item:hover { transform: translateY(-12px) scale(1.3); z-index: 10; }

.dock-item .tooltip-text {
    position: absolute;
    bottom: 58px;
    background: rgba(0, 0, 0, 0.8);
    color: white;
    padding: 4px 10px;
    border-radius: 8px;
    font-size: 0.75rem;
    white-space: nowrap;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.2s ease;
}
.dock-item:hover .tooltip-text { opacity: 1; }
.dock-dashboard { color: var(--primary, #D97706) !important; }
.dock-students  { color: #3f37c9 !important; }
.dock-classes   { color: #0EA5E9 !important; }
.dock-grades    { color: #059669 !important; }
.dock-finance   { color: #EF4444 !important; }
.dock-profile   { color: #6B7280 !important; }

#dockTriggerZone {
    position: fixed;
    bottom: 0; left: 0;
    width: 100%; height: 60px;
    z-index: 99998;
    pointer-events: auto;
    background: transparent;
}
</style>

<div id="dockTriggerZone"></div>
<div class="gesco-dock-container" id="gescoDock">
    <a href="dashboard.php" class="dock-item dock-dashboard">
        <i class="fas fa-th-large"></i>
        <span class="tooltip-text">Tableau de Bord</span>
    </a>
    <?php if ($has_access('students')): ?>
    <a href="eleves.php" class="dock-item dock-students">
        <i class="fas fa-user-graduate"></i>
        <span class="tooltip-text">Élèves</span>
    </a>
    <?php endif; ?>
    <?php if ($has_access('classes')): ?>
    <a href="classes.php" class="dock-item dock-classes">
        <i class="fas fa-chalkboard-teacher"></i>
        <span class="tooltip-text">Classes</span>
    </a>
    <?php endif; ?>
    <?php if ($has_access('notes')): ?>
    <a href="saisie_notes.php" class="dock-item dock-grades">
        <i class="fas fa-edit"></i>
        <span class="tooltip-text">Saisie des Notes</span>
    </a>
    <?php endif; ?>
    <?php if ($has_access('finance')): ?>
    <a href="finance.php" class="dock-item dock-finance">
        <i class="fas fa-coins"></i>
        <span class="tooltip-text">Finances</span>
    </a>
    <?php endif; ?>
    <a href="profil.php" class="dock-item dock-profile">
        <i class="fas fa-user-circle"></i>
        <span class="tooltip-text">Mon Profil</span>
    </a>
</div>

<script>
(function() {
    const initDock = () => {
        const dock = document.getElementById('gescoDock');
        const trigger = document.getElementById('dockTriggerZone');
        if (!dock || !trigger) return;
        if (dock.parentNode !== document.body) {
            document.body.appendChild(trigger);
            document.body.appendChild(dock);
        }
        let hideTimeout;
        const showDock = () => { clearTimeout(hideTimeout); dock.classList.add('visible'); };
        const hideDock = () => {
            hideTimeout = setTimeout(() => {
                if (!dock.matches(':hover') && !trigger.matches(':hover')) {
                    dock.classList.remove('visible');
                }
            }, 1000);
        };
        trigger.addEventListener('mouseenter', showDock);
        dock.addEventListener('mouseenter', showDock);
        dock.addEventListener('mouseleave', hideDock);
        document.addEventListener('mousemove', (e) => {
            if (window.innerWidth < 992) return; // Desktop only
            if (window.innerHeight - e.clientY < 80) showDock();
        });
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDock);
    } else { initDock(); }
    window.addEventListener('load', initDock);
})();
</script>
<?php endif; ?>
