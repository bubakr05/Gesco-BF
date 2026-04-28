# 🛠️ Guide des Fonctionnalités de Maintenance

## Vue d'Ensemble

Les fonctionnalités de maintenance permettent au **Concepteur** de gérer l'application, nettoyer le système, sauvegarder les données et exporter les informations.

**Accès :** Menu Concepteur → Maintenance → Onglet "Système"

---

## 🧹 1. Nettoyage du Cache

### Description

Nettoie les fichiers temporaires, sessions expirées et optimise la base de données pour améliorer les performances.

### Éléments nettoyés

| Élément | Description | Critère |
|---------|-------------|---------|
| **Sessions expirées** | Fichiers de session PHP | Plus de 24 heures |
| **Fichiers temporaires** | Dossier `/tmp` | Plus de 24 heures |
| **Anciens logs** | Dossier `/logs` | Plus de 30 jours |
| **Tables BDD** | Optimisation MySQL | Toutes les tables |

### Utilisation

1. Dans la page **Maintenance**, onglet **"Système"**
2. Cliquez sur le bouton **"Nettoyer"** (icône balai)
3. Confirmez l'action
4. Un message affiche les éléments nettoyés

### Résultat attendu

```
✅ Cache nettoyé avec succès :
   - 12 sessions expirées
   - 5 fichiers temporaires
   - 2 anciens logs
   - 45 tables optimisées
```

### Quand l'utiliser ?

✅ **Recommandé :**
- Une fois par semaine
- Après une période d'utilisation intensive
- Avant une sauvegarde importante
- Si l'application ralentit

❌ **Pas nécessaire :**
- Tous les jours
- Si aucun problème de performance

### Sécurité

- ✅ Seules les données temporaires sont supprimées
- ✅ Aucune donnée utilisateur n'est affectée
- ✅ Les sessions actives sont préservées
- ✅ Opération réversible (aucun impact critique)

---

## 💾 2. Sauvegarde de la Base de Données

### Description

Crée un fichier SQL complet contenant toute la structure et les données de la base de données.

### Contenu de la sauvegarde

- ✅ Structure de toutes les tables
- ✅ Toutes les données (élèves, notes, finances, etc.)
- ✅ Relations et clés étrangères
- ✅ Commentaires et métadonnées

### Format du fichier

```
Nom : backup_nom_bdd_YYYY-MM-DD_HH-MM-SS.sql
Taille : Variable (selon les données)
Format : SQL (compatible MySQL/MariaDB)
Encodage : UTF-8
```

### Utilisation

1. Dans la page **Maintenance**, onglet **"Système"**
2. Cliquez sur **"Télécharger"** (icône download)
3. Le téléchargement démarre automatiquement
4. Le fichier est sauvegardé dans `/backups` ET téléchargé

### Structure du fichier SQL

```sql
-- GESCO-BF Database Backup
-- Date: 2025-01-07 14:30:00
-- Database: gesco_db

SET FOREIGN_KEY_CHECKS=0;

-- Structure for table `utilisateurs`
DROP TABLE IF EXISTS `utilisateurs`;
CREATE TABLE `utilisateurs` (...);

-- Data for table `utilisateurs`
INSERT INTO `utilisateurs` (...) VALUES (...);

-- Structure for table `eleves`
...

SET FOREIGN_KEY_CHECKS=1;
```

### Restauration d'une sauvegarde

**Via phpMyAdmin :**
1. Connectez-vous à phpMyAdmin
2. Sélectionnez la base de données
3. Onglet **"Importer"**
4. Sélectionnez le fichier `.sql`
5. Cliquez sur **"Exécuter"**

**Via ligne de commande :**
```bash
mysql -u username -p nom_bdd < backup_fichier.sql
```

### Quand l'utiliser ?

✅ **OBLIGATOIRE avant :**
- Réinitialisation de l'application
- Mise à jour majeure
- Passage d'année scolaire
- Modification de la structure

✅ **Recommandé :**
- Une fois par jour (automatique si possible)
- Avant toute manipulation importante
- Fin de trimestre
- Fin d'année scolaire

### Sécurité

⚠️ **IMPORTANT :**
- Conservez les sauvegardes dans un endroit sûr
- Ne laissez pas les fichiers sur le serveur
- Téléchargez-les sur un disque externe
- Testez régulièrement la restauration

🔐 **Protection :**
- Le dossier `/backups` est protégé par `.htaccess`
- Accès web direct bloqué
- Seul le Concepteur peut créer des sauvegardes

### Stockage

**Local (serveur) :**
- Dossier : `/backups/`
- Protection : `.htaccess`
- Conservation : Manuelle

**Recommandation :**
- Télécharger immédiatement après création
- Stocker sur plusieurs supports
- Cloud + Disque externe + Clé USB

---

## 📤 3. Export des Données

### Description

Exporte les données dans un format CSV compatible avec Excel pour analyse ou archivage.

### Types d'export disponibles

#### 📚 Export Élèves

**Colonnes exportées :**
- Matricule
- Nom et Prénoms
- Date et Lieu de naissance
- Sexe
- Classe (Niveau + Section)
- Statut
- Nom et Contact du tuteur
- Adresse

**Utilité :**
- Liste complète des élèves
- Statistiques externes
- Rapports pour le Ministère
- Archivage annuel

---

#### 📝 Export Notes

**Colonnes exportées :**
- Matricule élève
- Nom et Prénoms
- Classe
- Matière
- Trimestre
- Type d'évaluation (IE, Devoir, Composition...)
- Note obtenue
- Note sur (barème)
- Coefficient

**Portée :** Année scolaire active uniquement

**Utilité :**
- Analyse statistique
- Calculs externes
- Rapports académiques
- Vérification des données

---

#### 💰 Export Finances

**Colonnes exportées :**
- Date de paiement
- Élève (nom complet)
- Matricule
- Classe
- Catégorie (Scolarité, CEP, etc.)
- Montant payé
- Mode de paiement
- Donateur (si applicable)
- Remarque

**Portée :** Année scolaire active uniquement

**Utilité :**
- Comptabilité
- Rapports financiers
- Audit
- Déclarations

---

### Format du fichier

```
Nom : export_type_YYYY-MM-DD_HH-MM-SS.csv
Format : CSV (Comma Separated Values)
Séparateur : ; (point-virgule)
Encodage : UTF-8 avec BOM
Compatible : Excel, LibreOffice, Google Sheets
```

### Utilisation

1. Cliquez sur **"Exporter"** (icône Excel)
2. Une fenêtre s'ouvre avec les options
3. Sélectionnez le type de données :
   - ⚪ Élèves
   - ⚪ Notes
   - ⚪ Finances
4. Cliquez sur **"Télécharger"**
5. Le fichier CSV est généré et téléchargé

### Ouverture dans Excel

**Méthode 1 : Double-clic**
- Double-cliquez sur le fichier `.csv`
- Excel l'ouvre automatiquement
- Les colonnes sont bien séparées

**Méthode 2 : Import manuel (recommandé)**
1. Ouvrez Excel
2. Données → Importer des données → À partir d'un fichier texte
3. Sélectionnez le fichier
4. Choisissez "Délimité" → Séparateur ";"
5. Encodage UTF-8
6. Terminer

### Quand l'utiliser ?

✅ **Recommandé :**
- Fin de trimestre
- Fin d'année scolaire
- Avant archivage
- Pour analyses externes
- Rapports au Ministère

💡 **Astuce :**
- Exportez régulièrement
- Conservez les exports datés
- Utilisez pour validation croisée

---

## 📋 Bonnes Pratiques

### Routine de Maintenance Hebdomadaire

**Lundi matin :**
1. 🧹 Nettoyer le cache
2. 💾 Sauvegarder la BDD
3. 📊 Vérifier les statistiques système

### Routine Mensuelle

**Dernier jour du mois :**
1. 💾 Sauvegarde complète
2. 📤 Export des données du mois
3. 📁 Archivage externe
4. 🔍 Vérification de l'intégrité

### Avant Opération Critique

**Checklist :**
- [ ] Sauvegarde BDD récente (< 24h)
- [ ] Export des données importantes
- [ ] Copie sur support externe
- [ ] Test de restauration (optionnel)
- [ ] Information aux utilisateurs

### Après Opération Critique

**Vérification :**
- [ ] Nouvelle sauvegarde immédiate
- [ ] Vérification des données
- [ ] Test des fonctionnalités
- [ ] Archivage de l'ancienne sauvegarde

---

## 🔒 Sécurité et Confidentialité

### Protection des Données

**Fichiers locaux :**
- Dossiers protégés par `.htaccess`
- Accès web bloqué
- Seul le Concepteur peut créer des sauvegardes

**Fichiers téléchargés :**
- ⚠️ Contiennent des données sensibles
- 🔐 Chiffrez-les si possible
- 🗑️ Supprimez après utilisation si non nécessaires
- 💾 Stockez en lieu sûr

### Recommandations RGPD

1. **Minimisation :** N'exportez que ce qui est nécessaire
2. **Sécurisation :** Chiffrez les fichiers sensibles
3. **Conservation :** Durée limitée (recommandé : 1 an)
4. **Suppression :** Effacez les sauvegardes obsolètes
5. **Accès :** Seules personnes autorisées

### Nettoyage Régulier

**Dossier `/backups` :**
- Supprimer les sauvegardes > 30 jours
- Conserver seulement les plus récentes
- Archiver les importantes ailleurs

---

## ⚠️ Dépannage

### Problème : Cache ne se nettoie pas

**Causes possibles :**
- Permissions insuffisantes sur les dossiers
- Dossiers inexistants

**Solution :**
```bash
chmod 755 /tmp /logs
chown www-data:www-data /tmp /logs
```

---

### Problème : Sauvegarde échoue

**Causes possibles :**
- Dossier `/backups` non accessible
- Manque d'espace disque
- Timeout PHP

**Solutions :**
1. Vérifier les permissions : `chmod 755 backups`
2. Vérifier l'espace disque : `df -h`
3. Augmenter le timeout PHP : `max_execution_time = 300`

---

### Problème : Export CSV illisible dans Excel

**Cause :** Problème d'encodage

**Solution :**
1. Ouvrir Excel
2. Données → Importer (ne pas double-cliquer)
3. Sélectionner "Délimité" + Séparateur ";"
4. Encodage : UTF-8

---

### Problème : Fichier de sauvegarde trop volumineux

**Solution :**
- Compresser avec ZIP avant téléchargement
- Nettoyer les anciennes données d'abord
- Augmenter la limite de mémoire PHP

---

## 📞 Support

En cas de problème persistant :

1. Vérifiez les logs PHP (`/logs`)
2. Vérifiez les permissions des dossiers
3. Consultez la documentation technique
4. Contactez le support technique

---

## 📊 Résumé des Fonctionnalités

| Fonctionnalité | Action | Fréquence | Critique |
|----------------|--------|-----------|----------|
| **Nettoyage Cache** | 🧹 Nettoyer | Hebdomadaire | Non |
| **Sauvegarde BDD** | 💾 Télécharger | Quotidienne | ⚠️ OUI |
| **Export Données** | 📤 Exporter | Mensuelle | Non |

---

**Version :** 1.0  
**Date :** 07 Janvier 2025  
**Application :** GESCO-BF  
**Rôle requis :** Concepteur uniquement