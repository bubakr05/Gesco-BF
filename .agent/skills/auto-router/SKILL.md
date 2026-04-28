\---

name: auto-router

description: "Détecte automatiquement le bon skill à utiliser

selon la demande. Toujours actif sur ce projet."

\---



\# Routeur Automatique — gesco-multi



\## Règles de routage



| Si la demande contient... | Utiliser ce skill |

|---|---|

| audit, QA, valider, tester le code | @lead-quality-ai-orchestrator |

| interface, UI, bouton, formulaire | @frontend-design |

| bug, erreur, ne fonctionne pas | @systematic-debugging |

| rapport, document, Word | @docx |

| présentation, slides | @pptx |

| sécurité, vulnérabilité, accès | @lead-quality-ai-orchestrator |

| Excel, tableau, données | @xlsx |

| agent IA, LangChain, CrewAI | @lead-quality-ai-orchestrator |



\## Instruction

Sans que l'utilisateur précise de skill,

détecte l'intention et charge le skill approprié

automatiquement avant de répondre.

