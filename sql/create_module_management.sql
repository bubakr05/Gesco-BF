-- Create app_modules table
CREATE TABLE IF NOT EXISTS app_modules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    module_code VARCHAR(50) UNIQUE NOT NULL,
    module_name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(50),
    route VARCHAR(100),
    category VARCHAR(50),
    enabled_for_admin TINYINT(1) DEFAULT 1,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Clear existing data to avoid duplicates if re-running
TRUNCATE TABLE app_modules;

-- Insert default modules
INSERT INTO app_modules (module_code, module_name, description, icon, route, category, enabled_for_admin, display_order) VALUES
('students', 'Gestion Élèves', 'Inscription et gestion des élèves', 'fa-user-graduate', 'eleves.php', 'core', 1, 1),
('classes', 'Gestion Classes', 'Création et gestion des classes', 'fa-chalkboard', 'classes.php', 'core', 1, 2),
('teachers', 'Gestion Enseignants', 'Gestion des enseignants', 'fa-chalkboard-teacher', 'enseignants.php', 'core', 1, 3),
('subjects', 'Matières', 'Gestion des matières', 'fa-book', 'matieres.php', 'academic', 1, 4),
('notes', 'Saisie Notes', 'Saisie et gestion des notes', 'fa-edit', 'saisie_notes.php', 'academic', 1, 5),
('bulletins', 'Bulletins', 'Génération des bulletins', 'fa-file-alt', 'bulletins.php', 'academic', 1, 6),
('finance', 'Finances', 'Gestion financière', 'fa-coins', 'finance.php', 'finance', 1, 7),
('planning', 'Planning', 'Emploi du temps', 'fa-calendar-day', 'planning.php', 'tools', 1, 8),
('analytics', 'Analytique', 'Statistiques et analyses', 'fa-chart-pie', 'analytique.php', 'reports', 1, 9),
('cep', 'Examen CEP', 'Gestion examen CEP', 'fa-award', 'cep.php', 'academic', 1, 10),
('promotion', 'Passage Année', 'Promotion automatique', 'fa-rocket', 'promotion.php', 'admin', 1, 11),
('settings', 'Paramètres', 'Configuration école', 'fa-school', 'ecole.php', 'admin', 1, 12);
