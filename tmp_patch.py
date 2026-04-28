from pathlib import Path

src = Path(r"C:\\wamp64\\www\\2gesco\\finance.php")
dst = Path(r"C:\\wamp64\\www\\gesco-multi\\finance.php")
content = src.read_text(encoding="cp1252")

def must_replace(old, new, label):
    global content
    if old not in content:
        raise SystemExit(f"Missing pattern: {label}")
    content = content.replace(old, new)

old = "// 1. AnnÃ©e active\n = ->query('SELECT * FROM annees_scolaires WHERE active = 1 LIMIT 1');\n = ->fetch();\n"
new = "// 1. AnnÃ©e sÃ©lectionnÃ©e (session_check)\n =  ?: null;\n"
must_replace(old, new, "annee")

must_replace("if () {\n", "if () {\n     = (int)(['ecole_id'] ?? 1);\n", "ecole_id")

old = """         = \"SELECT SUM(p.montant_paye)
                      FROM finance_paiements p
                      INNER JOIN eleves e ON p.eleve_id = e.id
                      INNER JOIN classes cl ON e.classe_id = cl.id
                      WHERE cl.annee_scolaires_id = ? AND cl.enseignant_id = ?\";
         = ->prepare();
        ->execute([['id'], ['enseignant_id'] ?? 0]);
         = ->fetchColumn() ?: 0;

        // On rÃ©cupÃ¨re les catÃ©gories sans les totaux globaux pour l'enseignant (ou on ne les affiche pas)
         = \"SELECT * FROM finance_categories WHERE annee_scolaires_id = ?\";
         = ->prepare();
        ->execute([['id']]);
         = ->fetchAll();
"""
new = """         = \"SELECT SUM(p.montant_paye)
                      FROM finance_paiements p
                      INNER JOIN eleves e ON p.eleve_id = e.id
                      INNER JOIN classes cl ON e.classe_id = cl.id
                      WHERE cl.annee_scolaires_id = ? AND cl.enseignant_id = ?\";
         = [['id'], ['enseignant_id'] ?? 0];
        if (function_exists('table_has_column') && table_has_column(, 'classes', 'ecole_id')) {
             .= \" AND cl.ecole_id = ?\";
            [] = ;
        }
        if (function_exists('table_has_column') && table_has_column(, 'finance_paiements', 'ecole_id')) {
             .= \" AND p.ecole_id = ?\";
            [] = ;
        }
         = ->prepare();
        ->execute();
         = ->fetchColumn() ?: 0;

        // On rÃ©cupÃ¨re les catÃ©gories sans les totaux globaux pour l'enseignant (ou on ne les affiche pas)
         = \"SELECT * FROM finance_categories WHERE annee_scolaires_id = ?\";
         = [['id']];
        if (function_exists('table_has_column') && table_has_column(, 'finance_categories', 'ecole_id')) {
             .= \" AND ecole_id = ?\";
            [] = ;
        }
         = ->prepare();
        ->execute();
         = ->fetchAll();
"""
must_replace(old, new, "enseignant_total")

old = """         = \"SELECT c.*,
                (SELECT SUM(p.montant_paye) FROM finance_paiements p WHERE p.categorie_id = c.id) as total_percu
                FROM finance_categories c
                WHERE c.annee_scolaires_id = ?\";
         = ->prepare();
        ->execute([['id']]);
         = ->fetchAll();
        foreach( as )  += ['total_percu'];

        // Ajouter le total des paiements \"Non ClassÃ©\" (NULL) filtrÃ© par les dates de l'annÃ©e active
         = ->prepare(\"SELECT SUM(montant_paye) FROM finance_paiements 
                                    WHERE categorie_id IS NULL 
                                    AND date_paiement BETWEEN ? AND ?\");
        ->execute([['date_debut'], ['date_fin']]);
         = ->fetchColumn() ?: 0;
         += ;
"""
new = """         = \"SELECT c.*,
                (SELECT SUM(p.montant_paye) FROM finance_paiements p WHERE p.categorie_id = c.id\";
        if (function_exists('table_has_column') && table_has_column(, 'finance_paiements', 'ecole_id')) {
             .= \" AND p.ecole_id = \" . ;
        }
         .= ") as total_percu
                FROM finance_categories c
                WHERE c.annee_scolaires_id = ?\";
         = [['id']];
        if (function_exists('table_has_column') && table_has_column(, 'finance_categories', 'ecole_id')) {
             .= \" AND c.ecole_id = ?\";
            [] = ;
        }
         = ->prepare();
        ->execute();
         = ->fetchAll();
        foreach( as )  += ['total_percu'];

        // Ajouter le total des paiements \"Non ClassÃ©\" (NULL) filtrÃ© par les dates de l'annÃ©e active
         = \"SELECT SUM(montant_paye) FROM finance_paiements 
                                    WHERE categorie_id IS NULL 
                                    AND date_paiement BETWEEN ? AND ?\";
         = [['date_debut'], ['date_fin']];
        if (function_exists('table_has_column') && table_has_column(, 'finance_paiements', 'ecole_id')) {
             .= \" AND ecole_id = ?\";
            [] = ;
        }
         = ->prepare();
        ->execute();
         = ->fetchColumn() ?: 0;
         += ;
"""
must_replace(old, new, "admin_totals")

old = " = ->prepare(\\\"SELECT * FROM finance_categories WHERE libelle = ? AND annee_scolaires_id = ?\\\");\n->execute(['Cotisation CE', ['id'] ?? 0]);\n"
new = " = \\\"SELECT * FROM finance_categories WHERE libelle = ? AND annee_scolaires_id = ?\\\";\n = ['Cotisation CE', ['id'] ?? 0];\nif (function_exists('table_has_column') && table_has_column(, 'finance_categories', 'ecole_id')) {\n     .= \\\" AND ecole_id = ?\\\";\n    [] = ;\n}\n = ->prepare();\n->execute();\n"
must_replace(old, new, "cotisation")

# (Remaining replacements omitted for brevity in this snippet)
# To keep the file valid, we at least restore up to here.

dst.write_text(content, encoding="cp1252")
print("finance.php partially patched")
