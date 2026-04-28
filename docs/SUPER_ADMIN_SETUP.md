# Guide d'Installation - Module de Maintenance Super Admin

## Étape 1: Migration de la Base de Données

Exécutez le script SQL pour ajouter le support du rôle Super Admin:

```sql
-- Fichier: sql/add_super_admin_role.sql
```

**Via phpMyAdmin:**
1. Ouvrez phpMyAdmin
2. Sélectionnez votre base de données `2gesco_eco`
3. Allez dans l'onglet "SQL"
4. Copiez et exécutez le contenu du fichier `sql/add_super_admin_role.sql`

**Via ligne de commande:**
```bash
mysql -u root -p 2gesco_eco < sql/add_super_admin_role.sql
```

## Étape 2: Promouvoir un Utilisateur en Super Admin

Choisissez un utilisateur existant et promouvez-le en Super Admin:

```sql
-- Remplacez 'admin' par le nom d'utilisateur souhaité
UPDATE utilisateurs 
SET is_super_admin = 1 
WHERE username = 'admin';
```

**Vérification:**
```sql
SELECT id, username, role, is_super_admin 
FROM utilisateurs 
WHERE is_super_admin = 1;
```

## Étape 3: Créer le Dossier de Backups

Le module a besoin d'un dossier pour stocker les sauvegardes:

```bash
mkdir backups
chmod 755 backups
```

Ou créez-le manuellement dans le répertoire racine de l'application.

## Étape 4: Tester l'Accès

1. **Déconnectez-vous** de votre session actuelle
2. **Reconnectez-vous** avec le compte Super Admin
3. Vous devriez voir un **bouton engrenage rouge** en bas à droite de toutes les pages
4. Cliquez dessus pour accéder au module de maintenance

## Fonctionnalités Disponibles

### 📊 Tableau de Bord Système
- Taille de la base de données
- Espace disque utilisé
- Nombre de fichiers uploadés
- Statut global du système

### 💾 Gestion de Base de Données
- **Backup**: Créer une sauvegarde complète
- **Optimisation**: Optimiser toutes les tables
- **Nettoyage**: Supprimer les anciennes données

### 🗑️ Gestion du Cache
- Vider le cache PHP (OPcache)
- Supprimer les fichiers de session
- Nettoyer les fichiers temporaires

### 🔄 Réinitialisation Application
- Réinitialiser aux données de démonstration
- Backup automatique avant réinitialisation
- Confirmation requise: taper "CONFIRMER"

### 👥 Gestion des Utilisateurs
- Vue d'ensemble de tous les utilisateurs
- Statut de connexion
- Identification des Super Admins

### 📝 Logs d'Audit
- Historique des actions Super Admin
- Horodatage et détails
- Traçabilité complète

## Sécurité

### Accès Restreint
- Seuls les utilisateurs avec `is_super_admin = 1` peuvent accéder
- Redirection automatique si accès non autorisé
- Bouton visible uniquement pour les Super Admins

### Audit Logging
Toutes les actions sont enregistrées dans `audit_logs`:
- `SUPER_ADMIN_BACKUP_DB`
- `SUPER_ADMIN_OPTIMIZE_DB`
- `SUPER_ADMIN_CLEAR_CACHE`
- `SUPER_ADMIN_RESET_APP`
- `SUPER_ADMIN_CLEANUP_DATA`

### Confirmations
- Actions destructives nécessitent une confirmation textuelle
- Backups automatiques avant réinitialisation
- Messages d'alerte clairs

## Dépannage

### Le bouton n'apparaît pas
1. Vérifiez que `is_super_admin = 1` dans la base de données
2. Déconnectez-vous et reconnectez-vous
3. Vérifiez que `public/css/super_admin.css` existe

### Erreur "Accès refusé"
- Assurez-vous d'être connecté avec un compte Super Admin
- Vérifiez la session: `var_dump($_SESSION['is_super_admin']);`

### Backup échoue
- Vérifiez que le dossier `backups/` existe et est accessible en écriture
- Vérifiez que `mysqldump` est disponible sur le serveur
- Vérifiez les permissions du dossier

### Cache ne se vide pas
- Vérifiez les permissions sur les dossiers de session
- Assurez-vous que PHP OPcache est activé
- Vérifiez les chemins dans `MaintenanceService.php`

## Fichiers Créés

```
c:/wamp64/www/2gesco/
├── super_admin_maintenance.php       # Dashboard principal
├── super_admin_actions.php           # Gestionnaire d'actions
├── sql/
│   └── add_super_admin_role.sql      # Migration SQL
├── src/
│   └── services/
│       └── MaintenanceService.php    # Service de maintenance
├── public/
│   └── css/
│       └── super_admin.css           # Styles
├── templates/
│   └── footer.php                    # Modifié (bouton ajouté)
├── session_check.php                 # Modifié (is_super_admin)
└── login_process.php                 # Modifié (is_super_admin)
```

## Maintenance Recommandée

### Backups Réguliers
- Créez des backups avant toute mise à jour majeure
- Planifiez des backups automatiques hebdomadaires
- Conservez au moins 3 backups récents

### Nettoyage des Données
- Exécutez le nettoyage tous les 3 mois
- Supprimez les logs de plus de 90 jours
- Surveillez la taille de la base de données

### Optimisation
- Optimisez la base de données mensuellement
- Videz le cache après les mises à jour
- Surveillez l'espace disque

## Support

Pour toute question ou problème:
1. Consultez les logs d'audit dans le module
2. Vérifiez les logs PHP (`error_log`)
3. Contactez le développeur système
