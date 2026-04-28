# Scénarios de Test : Passage d'Année

Voici une proposition de test complet pour vérifier que le système gère correctement tous les cas de figure lors d'une migration.

## Préparation du Test

1.  Créez une **Nouvelle Année Scolaire** (ex: "2026-2027") dans le menu "Configuration > Années Scolaires".
2.  Dans l'**Année Actuelle** (ex: "2025-2026"), identifiez ou créez 3 élèves tests :

| Élève | Niveau Actuel | Moyenne (Simulée) | Résultat Attendu |
| :--- | :--- | :--- | :--- |
| **Test Admis** | CM1 | 7.5 / 10 | Passe en **CM2** (2026-2027) |
| **Test Redoublant** | CE2 | 3.2 / 10 | Reste en **CE2** (2026-2027) |
| **Test Diplômé** | CM2 | Notes **CEP** >= 5/10 | Devient **Diplômé** (Note CEP prioritaire sur l'année) |
| **Test Echec CEP**| CM2 | Notes **CEP** < 5/10 | **Redouble** le CM2 (même si moyenne annuelle correcte) |

---

## Étapes de Validation

### 1. Lancement de la Migration
- Allez dans **🚀 Passage d'Année**.
- Sélectionnez l'année source (actuelle) et l'année cible (nouvelle).
- Laissez le seuil de passage à **5.0**.
- Cliquez sur **Lancer la Migration**.

### 2. Vérification des Résultats

#### Cas A : Promotion (CM1 ➔ CM2)
- Recherchez l'élève **"Test Admis"**.
- Allez dans son **Dossier Élève**.
- **Vérification** : Il doit être affecté à une classe de **CM2** pour l'année 2026-2027. Son statut reste "Actif".

#### Cas B : Redoublement (CE2 ➔ CE2)
- Recherchez l'élève **"Test Redoublant"**.
- **Vérification** : Il doit être affecté à une classe de **CE2** (la même qu'avant) dans la nouvelle année. Son statut devient (ou reste) "Redoublant".

#### Cas C : Fin de Cycle (CM2 ➔ Diplômé)
- Recherchez l'élève **"Test Diplômé"**.
- **Vérification** : 
    - Son statut est désormais **"Diplômé"**.
    - Sa classe est **vide** (N/A) car il a fini son cycle primaire.
    - Il n'apparaît plus dans les listes de classes "Actives" de la nouvelle année.

---

## Outils de Contrôle Technique
Pour être sûr à 100% que la base de données est propre, vous pouvez consulter :
1.  **verify_enrollment.php** : Pour voir si tous les promus sont bien enregistrés.
2.  **L'Historique dans le dossier élève** : Vous devriez voir les deux lignes (l'ancienne année et la nouvelle).

> [!TIP]
> Si vous voulez faire un test "à blanc", créez une année cible "Test" et supprimez-la une fois le test fini.
