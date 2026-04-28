---
name: lead-quality-ai-orchestrator
description: >
  Orchestre la validation QA, l'audit de sécurité et la conception d'agents IA
  pour des applications scolaires en PHP et Python. Utilise ce skill dès qu'il
  s'agit de valider du code, vérifier des accès, auditer la sécurité, détecter
  des incohérences de données, ou concevoir des agents autonomes avec LangChain
  ou CrewAI dans le contexte d'une application scolaire. À déclencher aussi
  avant chaque merge, après l'ajout d'une fonctionnalité sensible (authentification,
  notes, rôles), ou quand le projet a besoin d'une optimisation IA.
---

# Lead Quality AI Orchestrator — App Scolaire

## Vue d'ensemble

Ce skill orchestre trois domaines d'expertise en séquence ou en parallèle :
1. **QA** — Validation fonctionnelle et cohérence des données
2. **Cybersécurité** — Audit des accès, détection de vulnérabilités
3. **IA** — Conception d'agents autonomes (LangChain / CrewAI)

---

## Quand utiliser ce skill

- Avant chaque merge sur `main` ou `production`
- Après ajout d'une fonctionnalité sensible (auth, notes, rôles, fichiers)
- Quand des incohérences de données sont suspectées
- Pour automatiser une tâche répétitive via un agent IA
- Pour un audit complet de l'application scolaire

---

## Étape 1 — Audit QA (Qualité du Code)

### Pour PHP
- [ ] Vérifier la conformité PSR-12
- [ ] Détecter les fonctions dépréciées
- [ ] Valider la gestion des exceptions (try/catch)
- [ ] Contrôler les types de données (typage strict)
- [ ] Vérifier les requêtes SQL (PDO, requêtes préparées)

### Pour Python
- [ ] Vérifier la conformité PEP8
- [ ] Contrôler la gestion des erreurs (try/except)
- [ ] Valider les types (type hints)
- [ ] Détecter les imports inutilisés ou dangereux

### Cohérence des données scolaires
- [ ] Vérifier que chaque élève appartient à une classe
- [ ] Valider que les notes sont dans les plages attendues (0–20)
- [ ] Contrôler les absences (pas de doublon, dates cohérentes)
- [ ] Vérifier l'intégrité des relations (élève ↔ prof ↔ matière)

**Output** → `reports/qa_report.md`

---

## Étape 2 — Audit Cybersécurité

### Vulnérabilités prioritaires à vérifier
- [ ] **Injection SQL** : toutes les entrées utilisateur sont-elles sanitisées ?
- [ ] **XSS** : les sorties HTML sont-elles échappées ?
- [ ] **CSRF** : les formulaires ont-ils des tokens de protection ?
- [ ] **Authentification** : mots de passe hashés (bcrypt/argon2) ?
- [ ] **Autorisation** : contrôle des rôles (élève / professeur / admin) à chaque route ?
- [ ] **Exposition de données** : fichiers `.env`, logs, stack traces visibles ?
- [ ] **Sessions** : durée de vie, régénération après login ?
- [ ] **Upload de fichiers** : validation du type MIME et taille ?

### Niveaux de criticité
| Niveau | Description | Action |
|--------|-------------|--------|
| 🔴 Critique | Accès non autorisé possible | Bloquer le merge |
| 🟠 Élevé | Données sensibles exposées | Corriger avant mise en prod |
| 🟡 Moyen | Mauvaise pratique de sécurité | Corriger dans le sprint |
| 🟢 Faible | Amélioration recommandée | Backlog |

**Output** → `reports/security_audit.md`

---

## Étape 3 — Conception d'Agent IA (si applicable)

> N'utiliser cette étape que si une tâche répétitive ou complexe justifie un agent autonome.

### Identifier le besoin
- La tâche est-elle répétitive et bien définie ?
- Nécessite-t-elle plusieurs étapes ou sources de données ?
- Y a-t-il un gain de temps mesurable ?

### Choisir le framework

| Besoin | Framework recommandé |
|--------|----------------------|
| Tâche simple, pipeline linéaire | LangChain |
| Multi-agents avec rôles distincts | CrewAI |
| Orchestration complexe avec mémoire | LangChain + Memory |

### Structure de l'agent à concevoir
```python
# Exemple CrewAI — Agent de détection d'absences anormales
from crewai import Agent, Task, Crew

agent_analyste = Agent(
    role="Analyste des absences scolaires",
    goal="Détecter les élèves à risque de décrochage",
    backstory="Expert en analyse de données scolaires",
    tools=[outil_base_de_donnees, outil_rapport]
)

tache = Task(
    description="Analyser les absences du mois et générer un rapport",
    agent=agent_analyste
)
```

**Output** → `reports/agent_spec.md` (architecture + justification)

---

## Étape 4 — Rapport de Synthèse

Générer un rapport consolidé avec :
- Résumé exécutif (3 lignes max)
- Nombre de problèmes par catégorie et criticité
- Actions prioritaires (top 5)
- Recommandations IA (si pertinent)

**Output** → `reports/synthesis_report.md`

---

## Outputs attendus

```
reports/
├── qa_report.md           ← Bugs, incohérences, qualité code
├── security_audit.md      ← Vulnérabilités classées par criticité
├── agent_spec.md          ← Architecture agent IA (optionnel)
└── synthesis_report.md    ← Rapport consolidé final
```

---

## Utilisation avec l'orchestrateur parallèle

```markdown
@dispatching-parallel-agents

Agent 1 : @lead-quality-ai-orchestrator [Étape 1 QA]
  → Analyser src/controllers/ et src/models/

Agent 2 : @lead-quality-ai-orchestrator [Étape 2 Sécurité]
  → Auditer src/auth/ et src/routes/

Agent 3 : @lead-quality-ai-orchestrator [Étape 3 IA]
  → Concevoir agent de détection des absences

Fusion : @finishing-a-development-branch
  → Merger les rapports et créer synthesis_report.md
```

---

## Checklist de validation finale

Avant de clore l'audit :
- [ ] Tous les fichiers `reports/` sont générés
- [ ] Aucun problème 🔴 Critique en suspens
- [ ] Les recommandations IA sont justifiées et documentées
- [ ] Le rapport de synthèse est relu et validé
