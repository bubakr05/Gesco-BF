# Guide de Gestion des Super Admins

## 🔐 Concept de Sécurité

Le bouton de maintenance **N'APPARAÎT PAS** automatiquement pour tous les Administrateurs.

Il n'apparaît **UNIQUEMENT** pour les utilisateurs ayant `is_super_admin = 1` dans la base de données.

## 👥 Rôles vs Super Admin

| Rôle | Accès Dashboard | Accès Maintenance |
|------|----------------|-------------------|
| **Concepteur** | ✅ Oui | ⚠️ Seulement si Super Admin |
| **Administrateur** | ✅ Oui | ⚠️ Seulement si Super Admin |
| **Enseignant** | ✅ Oui | ❌ Non |

**Important:** Un Administrateur n'est PAS automatiquement Super Admin!

## ✅ Promouvoir un Utilisateur en Super Admin

### Via phpMyAdmin:

```sql
-- Promouvoir un utilisateur spécifique
UPDATE utilisateurs 
SET is_super_admin = 1 
WHERE username = 'nom_utilisateur';

-- Vérifier les Super Admins actuels
SELECT id, username, role, is_super_admin 
FROM utilisateurs 
WHERE is_super_admin = 1;
```

### Via le Script de Fix:

1. Allez sur: `http://localhost/2gesco/fix_super_admin.php`
2. Connectez-vous avec le compte à promouvoir
3. Cliquez sur "Oui, me promouvoir en Super Admin"

## ❌ Révoquer le Statut Super Admin

```sql
-- Révoquer le statut Super Admin d'un utilisateur
UPDATE utilisateurs 
SET is_super_admin = 0 
WHERE username = 'nom_utilisateur';
```

## 📋 Bonnes Pratiques

### ✅ À FAIRE:
- Limiter les Super Admins à 1-2 personnes de confiance
- Utiliser des comptes séparés pour les tâches quotidiennes
- Vérifier régulièrement qui a le statut Super Admin
- Révoquer l'accès quand il n'est plus nécessaire

### ❌ À ÉVITER:
- Donner le statut Super Admin à tous les Administrateurs
- Partager les identifiants Super Admin
- Laisser des comptes Super Admin inactifs

## 🔍 Vérifier Qui Est Super Admin

### Via phpMyAdmin:
```sql
SELECT username, role, is_super_admin, 
       (SELECT MAX(created_at) FROM audit_logs WHERE user_id = utilisateurs.id) as derniere_activite
FROM utilisateurs 
ORDER BY is_super_admin DESC, role;
```

### Via le Diagnostic:
`http://localhost/2gesco/diagnostic_super_admin.php`

## 🎯 Cas d'Usage Recommandé

**Scénario Idéal:**
- **1 Super Admin**: Le responsable technique/développeur
- **1-2 Administrateurs**: Responsables de l'école (gestion quotidienne)
- **X Enseignants**: Professeurs (saisie notes, bulletins)

**Qui devrait être Super Admin?**
- La personne qui gère la maintenance technique
- La personne qui fait les backups
- La personne qui peut réinitialiser le système en cas de problème

**Qui NE devrait PAS être Super Admin?**
- Le responsable de l'école (sauf s'il gère aussi la technique)
- Les enseignants
- Les utilisateurs temporaires

## 🚨 Sécurité

Le bouton de maintenance donne accès à:
- ⚠️ Réinitialisation complète de l'application
- ⚠️ Suppression de données anciennes
- ⚠️ Gestion de tous les utilisateurs
- ⚠️ Backups de la base de données

**Ces opérations sont CRITIQUES** - Réservez-les aux personnes de confiance!

## 📝 Exemple de Configuration

```sql
-- Configuration recommandée pour une école

-- Super Admin (Technicien/Développeur)
UPDATE utilisateurs SET is_super_admin = 1 WHERE username = 'admin_tech';

-- Administrateur (Responsable école) - PAS Super Admin
UPDATE utilisateurs SET is_super_admin = 0 WHERE username = 'directeur';

-- Vérification
SELECT username, role, is_super_admin FROM utilisateurs;
```

## ✅ État Actuel de Votre Système

D'après le diagnostic précédent, l'utilisateur **admin** a le statut Super Admin.

Pour le responsable de l'école (Administrateur):
```sql
-- Si son username est par exemple 'directeur'
UPDATE utilisateurs 
SET is_super_admin = 0 
WHERE username = 'directeur' OR role = 'Administrateur';

-- Garder UNIQUEMENT le compte technique comme Super Admin
UPDATE utilisateurs 
SET is_super_admin = 0 
WHERE username != 'admin';  -- Remplacez 'admin' par votre compte technique
```
