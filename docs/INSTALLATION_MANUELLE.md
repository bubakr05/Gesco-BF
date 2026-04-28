# Installation Manuelle - Module Super Admin

## Option 1: Via Navigateur (RECOMMANDÉ)

1. **Ouvrez votre navigateur**
2. **Naviguez vers**: `http://localhost/2gesco/install_super_admin.php`
3. **Attendez** que le script s'exécute
4. **Vérifiez** les messages de succès

## Option 2: Via phpMyAdmin

### Étape 1: Exécuter le SQL
1. Ouvrez **phpMyAdmin** (`http://localhost/phpmyadmin`)
2. Sélectionnez la base de données **`2gesco_eco`**
3. Cliquez sur l'onglet **SQL**
4. Copiez et collez le code suivant:

```sql
-- 1. Ajouter la colonne is_super_admin
ALTER TABLE utilisateurs 
ADD COLUMN IF NOT EXISTS is_super_admin TINYINT(1) DEFAULT 0 AFTER role;

-- 2. Créer l'index
CREATE INDEX IF NOT EXISTS idx_super_admin ON utilisateurs(is_super_admin);

-- 3. Créer la table maintenance_backups
CREATE TABLE IF NOT EXISTS maintenance_backups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(255) NOT NULL,
    file_size BIGINT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    backup_type ENUM('manual', 'automatic', 'pre_reset') DEFAULT 'manual',
    description TEXT,
    FOREIGN KEY (created_by) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Créer la table system_health_logs
CREATE TABLE IF NOT EXISTS system_health_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    check_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    db_size_mb DECIMAL(10,2),
    total_users INT,
    total_students INT,
    total_classes INT,
    disk_usage_percent DECIMAL(5,2),
    php_memory_mb INT,
    status ENUM('healthy', 'warning', 'critical') DEFAULT 'healthy',
    notes TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Promouvoir le premier admin en Super Admin
UPDATE utilisateurs 
SET is_super_admin = 1 
WHERE role IN ('Administrateur', 'Concepteur') 
ORDER BY id 
LIMIT 1;
```

5. Cliquez sur **Exécuter**

### Étape 2: Créer le dossier backups
1. Ouvrez l'explorateur Windows
2. Naviguez vers `C:\wamp64\www\2gesco\`
3. Créez un nouveau dossier nommé **`backups`**

### Étape 3: Vérification
Dans phpMyAdmin, exécutez:
```sql
SELECT username, role, is_super_admin 
FROM utilisateurs 
WHERE is_super_admin = 1;
```

Vous devriez voir au moins un utilisateur avec `is_super_admin = 1`.

## Étape Finale: Test

1. **Déconnectez-vous** de votre session GESCO actuelle
2. **Reconnectez-vous** avec le compte qui a été promu Super Admin
3. **Vérifiez** la présence d'un **bouton engrenage rouge** en bas à droite de la page
4. **Cliquez** sur le bouton pour accéder au module de maintenance

## Dépannage

### Le bouton n'apparaît pas
```sql
-- Vérifiez votre compte
SELECT id, username, role, is_super_admin 
FROM utilisateurs 
WHERE username = 'VOTRE_USERNAME';

-- Si is_super_admin = 0, exécutez:
UPDATE utilisateurs 
SET is_super_admin = 1 
WHERE username = 'VOTRE_USERNAME';
```

### Erreur de table existante
Si vous obtenez une erreur "table already exists", c'est normal. Continuez avec les autres étapes.

## Résumé des Fichiers

✅ Fichiers créés automatiquement:
- `install_super_admin.php` - Script d'installation
- `super_admin_maintenance.php` - Dashboard
- `super_admin_actions.php` - Gestionnaire d'actions
- `src/services/MaintenanceService.php` - Service
- `public/css/super_admin.css` - Styles
- `sql/add_super_admin_role.sql` - Migration SQL

✅ Fichiers modifiés:
- `templates/footer.php` - Bouton ajouté
- `session_check.php` - Variable is_super_admin
- `login_process.php` - Session is_super_admin

## Support

Pour toute question, consultez:
- `docs/SUPER_ADMIN_SETUP.md` - Guide complet
- `walkthrough.md` - Documentation détaillée
