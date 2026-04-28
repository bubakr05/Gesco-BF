# 🛠️ Guide d'Utilisation - Page de Maintenance

## Accès à la Page

**Pour accéder à la page de maintenance :**

1. Connectez-vous avec le compte **Concepteur**
   - Login : `concepteur`
   - Mot de passe : `concepteur`

2. Dans la barre de navigation, cliquez sur le menu déroulant **Concepteur** (en rouge)

3. Sélectionnez **🛠️ Maintenance**

---

## 📊 Vue d'Ensemble

La page de maintenance se compose de **4 sections principales** :

### 1. Statistiques Système (En-tête)

4 cartes interactives affichent :
- 👥 **Utilisateurs** : Nombre total de comptes utilisateurs
- 🎓 **Élèves** : Nombre total d'élèves inscrits
- 💾 **Base de données** : Taille de la BDD (Mo/Go)
- 📁 **Fichiers** : Espace disque utilisé par les uploads

> **💡 Astuce :** Passez la souris sur les cartes pour voir l'animation

---

### 2. Onglet "Droits d'Accès" 🛡️

**Objectif :** Contrôler les permissions de l'Administrateur

#### Comment ça marche ?

1. **Activez/Désactivez** les modules avec les switches :
   - ✅ **Switch vert** = Module accessible par l'Admin
   - ⬜ **Switch gris** = Module bloqué pour l'Admin

2. **Modules disponibles :**

   **📚 Pédagogie & Scolarité**
   - Gestion des Élèves
   - Gestion des Classes
   - Gestion des Notes

   **🏢 Administration & Finances**
   - Gestion des Enseignants
   - Gestion Financière
   - Paramètres Généraux

3. Cliquez sur **"Enregistrer les Permissions"** pour sauvegarder

#### ⚠️ Important

- Le **Concepteur** garde TOUJOURS tous les droits (non modifiable)
- Seules les permissions de l'**Administrateur** sont configurables
- Les changements prennent effet immédiatement

#### Cas d'usage

**Scénario 1 :** Vous voulez que l'Admin gère TOUT
- ✅ Cochez tous les modules
- 💡 Configuration par défaut recommandée

**Scénario 2 :** Admin limité à la pédagogie uniquement
- ✅ Cochez uniquement : Élèves, Classes, Notes
- ❌ Décochez : Enseignants, Finances, Paramètres

**Scénario 3 :** Admin sans accès aux finances
- ✅ Cochez tous SAUF "Gestion Financière"
- 💡 Utile pour séparer les responsabilités

---

### 3. Onglet "Système" ⚙️

**Informations Système**

Affiche les détails techniques :
- Version PHP installée
- Serveur Web (Apache, Nginx, etc.)
- Système d'exploitation
- Version MySQL/MariaDB
- Année scolaire active

**Statistiques Détaillées**

- Années scolaires créées
- Classes totales
- Enseignants enregistrés
- Matières configurées
- Transactions financières

**Actions de Maintenance** *(Fonctionnalités futures)*

- 🧹 Nettoyer le cache
- 💾 Sauvegarder la BDD
- 📤 Exporter les données

---

### 4. Onglet "Zone de Danger" ⚠️

**ATTENTION : Cette section est CRITIQUE !**

#### 🔴 Réinitialisation Complète de l'Application

**Ce qui sera SUPPRIMÉ définitivement :**
- ❌ Tous les élèves et leurs informations
- ❌ Toutes les notes et bulletins
- ❌ Tous les paiements et transactions
- ❌ Toutes les classes et affectations
- ❌ Tous les enseignants
- ❌ Toutes les années scolaires
- ❌ Tous les fichiers uploadés (photos, documents)

**Ce qui sera RECRÉÉ :**
- ✅ Compte Admin (login: admin / pass: admin)
- ✅ Année scolaire 2025-2026 (active)
- ✅ Structure de base vide
- ✅ Configuration par défaut

#### 📋 Procédure de Réinitialisation

1. Cliquez sur **"Lancer la Réinitialisation Complète"**

2. Une fenêtre de confirmation apparaît

3. **Lisez attentivement** les avertissements

4. Tapez **EXACTEMENT** le mot : `CONFIRMER` (en majuscules)

5. Cliquez sur **"TOUT EFFACER DÉFINITIVEMENT"**

6. Patientez pendant le processus (quelques secondes)

7. Un rapport détaillé s'affichera

#### ⚠️ QUAND utiliser cette fonction ?

✅ **OUI** dans ces cas :
- Fin de formation/démonstration
- Préparation d'une nouvelle année scolaire (après sauvegarde)
- Résolution de problèmes graves de données
- Tests de l'application

❌ **NON** dans ces cas :
- Pendant l'année scolaire en cours
- Sans avoir fait de sauvegarde
- Par simple curiosité
- Si vous n'êtes pas sûr

#### 💾 AVANT de réinitialiser

**TOUJOURS faire une sauvegarde complète :**

1. **Base de données :**
   ```
   Via phpMyAdmin : Exporter → Format SQL
   ```

2. **Fichiers uploads :**
   ```
   Copier le dossier uploads/ vers un endroit sûr
   ```

3. **Configuration :**
   ```
   Copier le fichier config/db.php
   ```

---

## 🎯 Bonnes Pratiques

### Gestion des Droits

1. **Commencez large** : Donnez tous les droits à l'Admin au début
2. **Affinez progressivement** : Retirez les modules non nécessaires
3. **Testez** : Connectez-vous en tant qu'Admin pour vérifier
4. **Documentez** : Notez les permissions accordées

### Sécurité

1. **Changez les mots de passe par défaut** :
   - concepteur / concepteur → Changez-le !
   - admin / admin → À changer après chaque reset

2. **Limitez l'accès** :
   - Seul le Concepteur doit accéder à cette page
   - Ne partagez JAMAIS le compte Concepteur

3. **Sauvegardes régulières** :
   - Hebdomadaire minimum
   - Avant chaque opération critique
   - Avant chaque reset

### Maintenance

1. **Vérifiez régulièrement** :
   - Taille de la base de données
   - Espace disque utilisé
   - Nombre de transactions

2. **Nettoyez périodiquement** :
   - Anciennes photos d'élèves partis
   - Années scolaires obsolètes (après archivage)
   - Fichiers temporaires

---

## ❓ FAQ

**Q : Je ne vois pas le menu "Concepteur" dans la navbar**
> R : Vous n'êtes pas connecté avec le bon compte. Déconnectez-vous et reconnectez-vous avec `concepteur / concepteur`

**Q : J'ai désactivé un module mais l'Admin y a toujours accès**
> R : Vérifiez que vous avez bien cliqué sur "Enregistrer les Permissions". Demandez à l'Admin de se déconnecter/reconnecter.

**Q : Puis-je annuler une réinitialisation ?**
> R : **NON**. Une fois lancée, elle est irréversible. C'est pourquoi la confirmation est obligatoire.

**Q : Que faire si je réinitialise par erreur ?**
> R : Seule une sauvegarde récente peut vous sauver. Restaurez-la immédiatement via phpMyAdmin.

**Q : L'Admin peut-il accéder à la page de maintenance ?**
> R : **NON**. Cette page est strictement réservée au Concepteur (super-admin).

**Q : Puis-je créer d'autres comptes Concepteur ?**
> R : Oui, via la base de données (table `utilisateurs`, colonne `role` = 'Concepteur')

---

## 🆘 En cas de problème

### La page ne s'affiche pas

1. Vérifiez que vous êtes bien connecté en tant que Concepteur
2. Videz le cache de votre navigateur (Ctrl+F5)
3. Vérifiez les logs d'erreurs PHP

### Les permissions ne se sauvegardent pas

1. Vérifiez que la table `config_droits` existe dans la BDD
2. Vérifiez les droits d'écriture dans la base de données
3. Consultez les logs d'erreurs

### Le reset ne fonctionne pas

1. Vérifiez les permissions du dossier `uploads/`
2. Vérifiez que le fichier `reset_app.php` existe
3. Vérifiez les logs pour voir les erreurs SQL

---

## 📞 Support

Pour toute question ou problème :

1. Consultez d'abord cette documentation
2. Vérifiez le fichier `CORRECTIONS_CONCEPTEUR.md`
3. Consultez les logs d'erreurs PHP
4. Contactez le support technique

---

**Version du guide :** 1.0  
**Dernière mise à jour :** 07 Janvier 2025  
**Compatibilité :** GESCO-BF v1.0+