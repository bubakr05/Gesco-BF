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
    <title>GESCO-BF | Authentification</title>
    <link rel="stylesheet" href="public/css/bootstrap.min.css">
    <link rel="stylesheet" href="public/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="public/css/app-theme.css?v=<?php echo time(); ?>">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: var(--bg-soft);
            color: var(--dark);
        }

        .login-wrapper {
            display: flex;
            min-height: 100vh;
            background: var(--bg-soft);
        }

        .hero-side {
            flex: 1.2;
            background: var(--gradient-hero);
            position: relative;
            display: none;
            flex-direction: column;
            justify-content: center;
            padding: 5rem;
            color: #fff;
            overflow: hidden;
        }

        @media (min-width: 992px) {
            .hero-side { display: flex; }
        }

        .hero-side::before {
            content: '';
            position: absolute;
            top: -20%;
            right: -20%;
            width: 80%;
            height: 80%;
            background: radial-gradient(circle, var(--primary-glow) 0%, transparent 70%);
            z-index: 0;
        }

        .hero-content { position: relative; z-index: 1; }

        .hero-title {
            font-size: 3.8rem;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 2rem;
            letter-spacing: -0.03em;
        }

        .hero-title span {
            display: block;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero-subtitle {
            font-size: 1.25rem;
            opacity: 0.8;
            margin-bottom: 3rem;
            max-width: 520px;
            line-height: 1.6;
        }

        .feature-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .chip {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            padding: 0.6rem 1.2rem;
            border-radius: 99px;
            font-size: 0.9rem;
            font-weight: 600;
            transition: var(--transition-base);
        }

        .chip:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
        }

        .form-side {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            position: relative;
        }

        .login-card {
            width: 100%;
            max-width: 480px;
            padding: 3rem;
            z-index: 1;
        }

        .brand-logo {
            width: 84px;
            height: 84px;
            border-radius: 20px;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-lg);
        }

        .auth-toggle {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            background: var(--gray-100);
            border-radius: 16px;
            padding: 6px;
            margin-bottom: 2rem;
            position: relative;
        }

        .auth-toggle-indicator {
            position: absolute;
            bottom: 6px;
            left: 6px;
            width: calc(50% - 9px);
            height: 44px;
            border-radius: 12px;
            background: var(--white);
            box-shadow: var(--shadow-soft);
            transition: transform 0.4s var(--ease-out);
        }

        .auth-toggle.show-signup .auth-toggle-indicator {
            transform: translateX(calc(100% + 6px));
        }

        .auth-toggle-btn {
            border: 0;
            background: transparent;
            min-height: 44px;
            font-weight: 700;
            color: var(--gray-500);
            position: relative;
            z-index: 1;
            transition: color 0.3s ease;
        }

        .auth-toggle-btn.active {
            color: var(--dark);
        }

        .form-label {
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--gray-700);
            margin-bottom: 0.6rem;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate-fade-in {
            animation: fadeIn 1s var(--ease-out) forwards;
        }

        /* Auth Panels & Transitions */
        .auth-panels {
            position: relative;
            min-height: 440px;
            overflow: hidden;
        }

        .auth-panel {
            position: absolute;
            inset: 0;
            transition: opacity 0.4s var(--ease-out), transform 0.4s var(--ease-out);
        }

        .auth-panel-login {
            opacity: 1;
            transform: translateX(0);
            pointer-events: auto;
        }

        .auth-panel-signup {
            opacity: 0;
            transform: translateX(30px);
            pointer-events: none;
        }

        .auth-panels.show-signup .auth-panel-login {
            opacity: 0;
            transform: translateX(-30px);
            pointer-events: none;
        }

        .auth-panels.show-signup .auth-panel-signup {
            opacity: 1;
            transform: translateX(0);
            pointer-events: auto;
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <section class="hero-side">
            <div class="hero-content">
                <div class="navbar-brand text-white fw-bold fs-3 mb-5">GESCO-BF</div>
                <h1 class="hero-title animate-fade-in">L'excellence scolaire <span>commence ici.</span></h1>
                <p class="hero-subtitle animate-fade-in">
                    Simplifiez la gestion de votre etablissement avec une plateforme intuitive, securisee et adaptee a vos besoins quotidiens.
                </p>
                <div class="feature-chips animate-fade-in">
                    <span class="chip">Bulletins PDF</span>
                    <span class="chip">Stats temps reel</span>
                    <span class="chip">Gestion financiere</span>
                </div>
            </div>

            <div class="mt-auto animate-fade-in" style="opacity: 0.6; font-size: 0.85rem;">
                Copyright <?php echo date('Y'); ?> GESCO-BF.
            </div>
        </section>

        <main class="form-side">
            <div class="login-card card animate-fade-in">
                <div class="text-center mb-5">
                    <img src="public/img/logo.jpg" class="brand-logo" alt="Logo">
                    <h2 class="fw-bold h3 mb-2">Bienvenue</h2>
                    <p class="text-muted small mb-3">Connectez-vous ou creez votre ecole.</p>
                    <a href="index.php" class="small text-decoration-none fw-bold text-primary">
                        <i class="fas fa-arrow-left me-1"></i>Retour à l'accueil
                    </a>
                </div>

                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-3 small fw-medium">
                        <?php echo htmlspecialchars($_GET['error']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success border-0 shadow-sm rounded-4 mb-3 small fw-medium">
                        <?php echo htmlspecialchars($_GET['success']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['signup_credentials_fallback'])): ?>
                    <?php $fallback = $_SESSION['signup_credentials_fallback']; unset($_SESSION['signup_credentials_fallback']); ?>
                    <div class="alert alert-warning border-0 shadow-sm rounded-4 mb-3 small">
                        <strong>Acces temporaires:</strong><br>
                        Identifiant: <code><?php echo htmlspecialchars($fallback['username']); ?></code><br>
                        Mot de passe: <code><?php echo htmlspecialchars($fallback['password']); ?></code><br>
                        Email cible: <code><?php echo htmlspecialchars($fallback['email']); ?></code>
                    </div>
                <?php endif; ?>

                <div class="auth-toggle" role="tablist" aria-label="Choix d'authentification">
                    <span class="auth-toggle-indicator" aria-hidden="true"></span>
                    <button type="button" id="tab-login" class="auth-toggle-btn active" aria-controls="panel-login">Je me connecte</button>
                    <button type="button" id="tab-signup" class="auth-toggle-btn" aria-controls="panel-signup">Je cree mon ecole</button>
                </div>

                <div id="auth-panels" class="auth-panels">
                    <section id="panel-login" class="auth-panel auth-panel-login">
                        <form action="login_process.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label">Identifiant</label>
                                <input type="text" class="form-control" name="username" placeholder="votre_nom" required autofocus>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Mot de passe</label>
                                <input type="password" class="form-control" name="password" placeholder="********" required>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-3 mt-2">
                                <div class="form-check small">
                                    <input class="form-check-input" type="checkbox" id="remember">
                                    <label class="form-check-label text-muted" for="remember">Rester connecte</label>
                                </div>
                                <span class="small text-muted">Mot de passe oublie</span>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 mt-4">Connexion a mon ecole</button>
                        </form>
                    </section>

                    <section id="panel-signup" class="auth-panel auth-panel-signup">
                        <?php if (isset($_GET['signup_error'])): ?>
                            <div class="alert alert-danger small"><?php echo htmlspecialchars($_GET['signup_error']); ?></div>
                        <?php endif; ?>

                        <form method="POST" action="inscription_ecole_action.php">
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label class="form-label">Nom de l'ecole</label>
                                    <input type="text" name="nom_ecole" class="form-control" required maxlength="150">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Ville</label>
                                    <input type="text" name="ville" class="form-control" maxlength="100" value="Ouagadougou">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Telephone</label>
                                    <input type="text" name="telephone" class="form-control" required maxlength="50">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email administrateur</label>
                                    <input type="email" name="email" class="form-control" required maxlength="150">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 mt-4">Creer mon espace</button>
                        </form>
                    </section>
                </div>

                <div class="text-center mt-4">
                    <p class="text-muted small mb-0">Besoin d'aide ?</p>
                    <a href="mailto:support@gesco-bf.net" class="text-decoration-none fw-bold small text-dark">Contacter l'administrateur</a>
                </div>
            </div>
        </main>
    </div>

    <div style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; opacity: 0.35;">
        <svg xmlns="http://www.w3.org/2000/svg" width="100%" height="100%">
            <defs>
                <pattern id="grid" width="40" height="40" patternUnits="userSpaceOnUse">
                    <path d="M 40 0 L 0 0 0 40" fill="none" stroke="#e2e8f0" stroke-width="1"/>
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#grid)" />
        </svg>
    </div>

    <script>
      window.addEventListener('DOMContentLoaded', function () {
        var panels = document.getElementById('auth-panels');
        var btnLogin = document.getElementById('tab-login');
        var btnSignup = document.getElementById('tab-signup');
        var toggle = document.querySelector('.auth-toggle');
        if (!panels || !btnLogin || !btnSignup) return;

        function activate(mode) {
            var signup = mode === 'signup';
            panels.classList.toggle('show-signup', signup);
            if (toggle) toggle.classList.toggle('show-signup', signup);
            btnLogin.classList.toggle('active', !signup);
            btnSignup.classList.toggle('active', signup);
        }

        btnLogin.addEventListener('click', function () { activate('login'); });
        btnSignup.addEventListener('click', function () { activate('signup'); });

        <?php if (isset($_GET['signup_error']) || (($_GET['tab'] ?? '') === 'signup')): ?>
            activate('signup');
        <?php endif; ?>
      });
    </script>
</body>
</html>
