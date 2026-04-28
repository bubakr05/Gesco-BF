# GESCO-BF - Système de Gestion Scolaire

GESCO-BF (1gesco) est une application web complète de gestion scolaire conçue pour répondre aux besoins spécifiques des établissements d'enseignement au Burkina Faso. Elle permet de centraliser la gestion des élèves, des notes, des finances et des examens.

## 🌟 Fonctionnalités Principales

### 📊 Tableau de Bord (Dashboard)
- **Statistiques en Temps Réel** : Vue d'ensemble des indicateurs de performance (Effectif total, taux de réussite/échec, moyenne générale).
- **Recherche Rapide** : Moteur de recherche d'élèves par nom ou matricule avec vue sur leur moyenne actuelle.
- **Accès Ciblé** : Tableau de bord personnalisé selon le rôle (Admin ou Enseignant).

### 🏫 Gestion Administrative
- **Années Scolaires** : Gestion des cycles académiques et activation simplifiée de l'année en cours.
- **Classes & Sections** : Organisation des niveaux (CP1 à CM2) et des divisions pédagogiques.
- **Enseignants** : Gestion du personnel et assignation rapide aux classes.
- **Matières** : Paramétrage des matières et coefficients par niveau d'étude.
- **Passage d'Année (Promotion)** : Migration automatisée des élèves d'une classe à l'autre avec conservation de l'historique.

### 🎓 Gestion Pédagogique
- **Dossier Élève Complet** :
  - Suivi détaillé de la scolarité.
  - **Bilan Annuel** : Calcul automatique de la moyenne annuelle (sur 3 trimestres) et affichage du statut de fin d'année (ex: Diplômé CEP).
- **Saisie des Notes** : 
  - Saisie par matière pour toute une classe.
  - Saisie individuelle rapide (toutes les notes d'un élève sur une seule page).
  - **Interface Fluide** : Module de saisie optimisé (React).
- **Bulletins de Notes** :
  - Calcul automatisé des moyennes, rangs et mentions par trimestre.
  - Génération et impression de bulletins PDF professionnels.
- **Suivi CEP (Examen)** : 
  - Préparation spécifique pour les élèves de CM2.
  - Édition des listes de candidats et fiches de suivi.

### 💰 Gestion Financière
- **Cotisation CE** : Suivi rigoureux des cotisations obligatoires ou cas sociaux (exonérations).
- **Entrées Diverses** : Gestion de la cantine, des dons (financiers ou en nature) et autres revenus.
- **Suivi de Caisse** : Historique complet des transactions avec distinction entre la caisse globale (Admin) et la caisse personnelle (Enseignant).

### ⚙️ Paramètres & Configuration
- Personnalisation de l'école (Nom, Logo, Ville, CEB).
- Gestion des comptes utilisateurs.
- Outils de maintenance et de réinitialisation.

## 🛠️ Stack Technique
- **Backend** : PHP 8.x (Vanilla)
- **Base de données** : MySQL / MariaDB (via PDO)
- **Frontend** : 
  - Bootstrap 5 (UI/UX)
  - JavaScript (Vanilla)
  - React & Vite (Modules interactifs spécifiques)
  - FontAwesome (Icônes)
- **Documents PDF** : FPDF

## 🚀 Installation Rapide

1. **Serveur Local** : Utiliser WAMP, XAMPP ou Laragon.
2. **Base de données** : 
   - Créer une base nommée `1gesco`.
   - Importer le fichier `modele-installation.sql`.
   - (Optionnel) Exécuter les scripts de migration si nécessaire (ex: `migration_statut_fin_annee.php`).
3. **Configuration** : Configurer les accès dans `config/db.php`.
4. **Utilisation** : Ouvrir `http://localhost/1gesco` dans votre navigateur.

---

## Instructions d'installation

1. Clonez le dépôt dans votre environnement local.
2. Configurez la base de données en important le fichier SQL fourni.
3. Mettez à jour les informations de connexion à la base de données dans `config/db.php`.
4. Lancez l'application via un serveur local (ex. : WAMP, XAMPP).

---

## Contributions
Les contributions sont les bienvenues ! Veuillez soumettre une pull request ou signaler un problème via l'onglet "Issues".

---

## Licence
GESCO-BF est sous licence MIT. Vous êtes libre de l'utiliser, de la modifier et de la distribuer sous les termes de cette licence.

## 🔧 Dépannage

### Problème de reset de l'application

Si vous rencontrez des erreurs lors du reset :

#### **Erreur : "Table matieres_modeles n'existe pas"**

**Solutions :**

1. **Méthode automatique simplifiée (recommandée) :**
   - Ouvrir `http://localhost/1gesco/fix_matieres_modeles_simple.php`
   - Version ultra-robuste sans tests complexes

2. **Méthode automatique complète :**
   - Ouvrir `http://localhost/1gesco/fix_matieres_modeles.php`
   - Inclut des tests de fonctionnalités

2. **Méthode manuelle :**
   - Ouvrir phpMyAdmin
   - Exécuter ce SQL dans votre base de données :
   ```sql
   CREATE TABLE `matieres_modeles` (
     `id` int(11) NOT NULL AUTO_INCREMENT,
     `niveau` enum('CP1','CP2','CE1','CE2','CM1','CM2') NOT NULL,
     `modeles_data` longtext NOT NULL COMMENT 'Données JSON des matières du modèle',
     `actif` tinyint(1) NOT NULL DEFAULT 1,
     `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
     `date_modification` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
     PRIMARY KEY (`id`),
     UNIQUE KEY `niveau` (`niveau`)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Modèles personnalisés de matières par niveau';
   ```

3. **Migration forcée :**
   - Ouvrir `http://localhost/1gesco/migration_force_matieres_modeles.php`

#### **Erreur générale lors du reset**

**Procédure de diagnostic :**
1. Ouvrir `http://localhost/1gesco/debug_reset.php` pour diagnostiquer
2. Si tout est OK, utiliser `http://localhost/1gesco/reset_safe.php` (recommandé)
3. Sinon, contacter le support technique

---
*GESCO-BF v1.1 | Dédié à l'excellence éducative au Burkina Faso.*
