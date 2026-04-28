<?php
require 'session_check.php';
require 'config/db.php';

// Récupérer l'année sélectionnée
$annee_active = $annee_scolaire_info ?: null;
$annee_active_id = $annee_active ? $annee_active['id'] : 0;

// Récupérer les classes de l'enseignant ou toutes si admin/concepteur
if ($role == 'Administrateur' || $role == 'Concepteur') {
    $sql_cls = "SELECT id, niveau, section FROM classes WHERE annee_scolaires_id = ?";
    $params_cls = [$annee_active_id];
    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql_cls .= " AND ecole_id = ?";
        $params_cls[] = (int)($_SESSION['ecole_id'] ?? 1);
    }
    $sql_cls .= " ORDER BY niveau, section";
    $stmt = $pdo->prepare($sql_cls);
    $stmt->execute($params_cls);
} else {
    $sql_cls = "SELECT id, niveau, section FROM classes WHERE annee_scolaires_id = ? AND enseignant_id = ?";
    $params_cls = [$annee_active_id, $_SESSION['enseignant_id']];
    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql_cls .= " AND ecole_id = ?";
        $params_cls[] = (int)($_SESSION['ecole_id'] ?? 1);
    }
    $sql_cls .= " ORDER BY niveau, section";
    $stmt = $pdo->prepare($sql_cls);
    $stmt->execute($params_cls);
}
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Saisie Fluide des Notes";
include 'templates/header.php';
?>

<div id="root"></div>

<!-- Load React & Tailwind locally for offline support -->
<script src="public/js/react.production.min.js"></script>
<script src="public/js/react-dom.production.min.js"></script>
<script src="public/js/babel.min.js"></script>
<script src="public/js/tailwind.js"></script>

<script>
    window.addEventListener('error', function(e) {
        console.error("Runtime Error:", e.message);
        const errDiv = document.createElement('div');
        errDiv.className = 'bg-red-500 text-white p-4 fixed bottom-0 left-0 right-0 z-[9999] text-xs';
        errDiv.innerHTML = '<b>Erreur détectée:</b> ' + e.message;
        document.body.appendChild(errDiv);
    });

    window.USER_CONTEXT = {
        classes: <?php echo json_encode($classes); ?>,
        annee_active_id: <?php echo $annee_active_id; ?>
    };

    // Check if scripts are loaded
    window.onload = function() {
        if (typeof React === 'undefined') console.error("React is NOT loaded!");
        if (typeof tailwind === 'undefined') console.error("Tailwind is NOT loaded!");
    };
</script>

<script type="text/babel">
    const { useState, useEffect, useCallback } = React;

    const SaisieFluide = () => {
        const [classes] = useState(window.USER_CONTEXT.classes || []);
        const [anneeId] = useState(window.USER_CONTEXT.annee_active_id);
        const [selectedClass, setSelectedClass] = useState('');
        const [selectedTrimestre, setSelectedTrimestre] = useState('1');
        const [selectedType, setSelectedType] = useState('IE');

        const [data, setData] = useState({ eleves: [], matieres: [], notes: {} });
        const [loading, setLoading] = useState(false);
        const [saving, setSaving] = useState(null);
        const [lastSaved, setLastSaved] = useState(null);
        const [isOffline, setIsOffline] = useState(!navigator.onLine);
        const [syncPending, setSyncPending] = useState(() => {
            const saved = localStorage.getItem('notes_sync_pending');
            return saved ? JSON.parse(saved) : [];
        });

        useEffect(() => {
            const handleOnline = () => setIsOffline(false);
            const handleOffline = () => setIsOffline(true);
            window.addEventListener('online', handleOnline);
            window.addEventListener('offline', handleOffline);
            return () => {
                window.removeEventListener('online', handleOnline);
                window.removeEventListener('offline', handleOffline);
            };
        }, []);

        useEffect(() => {
            localStorage.setItem('notes_sync_pending', JSON.stringify(syncPending));
        }, [syncPending]);

        useEffect(() => {
            const cacheKey = `notes_data_${selectedClass}_${selectedTrimestre}_${selectedType}`;

            // Reset data only if selection really changed
            if (!selectedClass) {
                setData({ eleves: [], matieres: [], notes: {} });
                return;
            }

            const cached = localStorage.getItem(cacheKey);
            let hasCachedData = false;

            if (cached) {
                const parsed = JSON.parse(cached);
                // Merge with pending syncs if any
                const mergedNotes = { ...parsed.notes };
                syncPending.forEach(p => {
                    if (p.trimestre === selectedTrimestre && p.type_eval === selectedType) {
                        mergedNotes[p.eleve_id] = { ...mergedNotes[p.eleve_id], [p.matiere_id]: p.note };
                    }
                });
                setData({ ...parsed, notes: mergedNotes });
                hasCachedData = true;
            } else {
                // If no cache, clear current display to avoid confusion
                setData({ eleves: [], matieres: [], notes: {} });
            }

            const fetchData = async () => {
                if (!selectedClass) return;
                if (!navigator.onLine) {
                    if (!hasCachedData) {
                        setLastSaved("Sauvegardé hors ligne (sera synchronisé)");
                    }
                    return;
                }

                setLoading(true);
                try {
                    const res = await fetch(`api/notes_api_fluid.php?action=get_data&classe_id=${selectedClass}&trimestre=${selectedTrimestre}&type_eval=${selectedType}`);
                    const result = await res.json();

                    // Add a timestamp to the result for display
                    result._timestamp = new Date().getTime();

                    setData(result);
                    localStorage.setItem(cacheKey, JSON.stringify(result));
                    setLastSaved("Données à jour (serveur)");
                } catch (err) {
                    console.error("Fetch error:", err);
                    setLastSaved("Erreur de connexion au serveur");
                }
                setLoading(false);
            };

            fetchData();
        }, [selectedClass, selectedTrimestre, selectedType]);

        useEffect(() => {
            if (!isOffline && syncPending.length > 0) {
                const sync = async () => {
                    const item = syncPending[0];
                    try {
                        const res = await fetch('api/notes_api_fluid.php?action=save_note', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(item)
                        });
                        if (res.ok) {
                            setSyncPending(prev => {
                                const next = prev.slice(1);
                                localStorage.setItem('notes_sync_pending', JSON.stringify(next));
                                return next;
                            });
                            setLastSaved("Synchronisation réussie (" + new Date().toLocaleTimeString() + ")");
                        }
                    } catch (err) {
                        console.error("Sync failed:", err);
                    }
                };
                const timer = setTimeout(sync, 2000);
                return () => clearTimeout(timer);
            }
        }, [isOffline, syncPending]);

        const saveNote = async (eleveId, matiereId, note, noteSur) => {
            // Validation simple
            if (note !== "" && (isNaN(note) || note < 0 || note > noteSur)) {
                alert(`Note invalide (doit être entre 0 et ${noteSur})`);
                return;
            }

            const payload = {
                eleve_id: eleveId, matiere_id: matiereId, note: note, note_sur: noteSur,
                trimestre: selectedTrimestre, type_eval: selectedType, annee_id: anneeId
            };

            setSaving({ eleveId, matiereId });

            // 1. Mettre à jour l'état local et le cache IMMÉDIATEMENT
            const cacheKey = `notes_data_${selectedClass}_${selectedTrimestre}_${selectedType}`;
            const updatedData = { ...data };
            updatedData.notes = {
                ...updatedData.notes,
                [eleveId]: { ...(updatedData.notes[eleveId] || {}), [matiereId]: note }
            };
            setData(updatedData);
            localStorage.setItem(cacheKey, JSON.stringify(updatedData));

            // 2. Gérer la synchronisation
            if (!navigator.onLine) {
                setSyncPending(prev => {
                    const filtered = prev.filter(p => !(p.eleve_id === eleveId && p.matiere_id === matiereId && p.trimestre === selectedTrimestre && p.type_eval === selectedType));
                    const next = [...filtered, payload];
                    localStorage.setItem('notes_sync_pending', JSON.stringify(next));
                    return next;
                });
                setSaving(null);
                setLastSaved("Enregistré localement (hors ligne)");
                return;
            }

            try {
                const res = await fetch('api/notes_api_fluid.php?action=save_note', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                if (res.ok) {
                    setLastSaved("Sauvegardé à " + new Date().toLocaleTimeString());
                } else {
                    // Si l'API renvoie une erreur, on met en file d'attente
                    setSyncPending(prev => {
                        const next = [...prev, payload];
                        localStorage.setItem('notes_sync_pending', JSON.stringify(next));
                        return next;
                    });
                }
            } catch (err) {
                setSyncPending(prev => {
                    const next = [...prev, payload];
                    localStorage.setItem('notes_sync_pending', JSON.stringify(next));
                    return next;
                });
            }
            setSaving(null);
        };

        const handleNoteChange = (eleveId, matiereId, value) => {
            setData(prev => ({
                ...prev,
                notes: { ...prev.notes, [eleveId]: { ...(prev.notes[eleveId] || {}), [matiereId]: value } }
            }));
        };

        const handleKeyDown = (e, eleveIdx, matiereIdx) => {
            let nextEleveIdx = eleveIdx;
            let nextMatiereIdx = matiereIdx;
            if (e.key === 'ArrowDown') nextEleveIdx++;
            if (e.key === 'ArrowUp') nextEleveIdx--;
            if (e.key === 'ArrowRight') nextMatiereIdx++;
            if (e.key === 'ArrowLeft') nextMatiereIdx--;

            if (nextEleveIdx !== eleveIdx || nextMatiereIdx !== matiereIdx) {
                const nextInput = document.querySelector(`input[data-pos="${nextEleveIdx}-${nextMatiereIdx}"]`);
                if (nextInput) {
                    e.preventDefault();
                    nextInput.focus();
                    nextInput.select();
                }
            }
        };

        return (
            <div className="container mx-auto p-4 bg-gray-50 min-h-screen">
                <div className="flex flex-col md:flex-row justify-between items-center mb-6 gap-4 bg-white p-4 rounded-xl shadow-sm border border-gray-100">
                    <div className="flex items-center">
                        <h1 className="text-2xl font-bold text-gray-800 flex items-center">
                            <span className="bg-blue-600 text-white p-2 rounded-lg mr-3 shadow-md">
                                <i className="fas fa-bolt"></i>
                            </span>
                            Saisie Fluide
                        </h1>
                        {isOffline && (
                            <span className="ml-4 px-3 py-1 bg-red-100 text-red-600 text-xs font-bold rounded-full animate-pulse border border-red-200">
                                <i className="fas fa-wifi-slash mr-1"></i> MODE HORS LIGNE ACTIVÉ
                            </span>
                        )}
                        {syncPending.length > 0 && (
                            <span className="ml-2 px-3 py-1 bg-amber-100 text-amber-700 text-xs font-bold rounded-full border border-amber-200" title="Données sécurisées localement">
                                <i className="fas fa-save mr-1"></i> {syncPending.length} sauvegardé(s) hors ligne
                            </span>
                        )}
                    </div>

                    <div className="flex flex-wrap gap-3">
                        <select
                            className="border rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 bg-white"
                            value={selectedClass}
                            onChange={(e) => setSelectedClass(e.target.value)}
                        >
                            <option value="">-- Classe --</option>
                            {classes.map(c => (
                                <option key={c.id} value={c.id}>{c.niveau} {c.section}</option>
                            ))}
                        </select>

                        <select className="border rounded-lg px-3 py-2 bg-white" value={selectedTrimestre} onChange={(e) => setSelectedTrimestre(e.target.value)}>
                            <option value="1">Trimestre 1</option>
                            <option value="2">Trimestre 2</option>
                            <option value="3">Trimestre 3</option>
                        </select>

                        <select className="border rounded-lg px-3 py-2 bg-white" value={selectedType} onChange={(e) => setSelectedType(e.target.value)}>
                            <option value="IE">Interrogation</option>
                            <option value="Devoir">Devoir</option>
                            <option value="Composition">Composition</option>
                            {data.classe?.niveau === 'CM2' && (
                                <>
                                    <option value="EB1">Examen Blanc 1</option>
                                    <option value="EB2">Examen Blanc 2</option>
                                    <option value="EB3">Examen Blanc 3</option>
                                    <option value="CEP">CEP</option>
                                </>
                            )}
                        </select>
                         {!isOffline && syncPending.length > 0 && (
                            <button
                                onClick={() => setSyncPending([...syncPending])}
                                className="px-3 py-2 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition-colors text-xs font-bold"
                            >
                                <i className="fas fa-sync mr-1"></i> Forcer Synchro
                            </button>
                        )}
                    </div>

                    <div className="text-sm font-medium text-gray-600">
                        {lastSaved && <span><i className="fas fa-info-circle text-blue-500 mr-1"></i> {lastSaved}</span>}
                    </div>
                </div>

                {loading ? (
                    <div className="flex justify-center items-center h-64">
                        <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
                    </div>
                ) : !selectedClass ? (
                    <div className="text-center py-20 bg-white rounded-xl border-2 border-dashed border-gray-200 shadow-inner">
                        <i className="fas fa-arrow-up text-4xl text-gray-300 mb-4 animate-bounce"></i>
                        <p className="text-gray-500 text-lg">Sélectionnez une classe pour commencer la saisie rapide</p>
                    </div>
                ) : data.eleves.length === 0 ? (
                    <div className="text-center py-20 bg-white rounded-xl border-2 border-dashed border-red-200">
                        <i className="fas fa-exclamation-triangle text-4xl text-amber-500 mb-4"></i>
                        <p className="text-gray-600 text-lg font-medium">Aucune donnée disponible pour cette sélection</p>
                        {isOffline && (
                            <div className="mt-4 p-4 bg-blue-50 text-blue-700 rounded-lg inline-block border border-blue-100 max-w-md">
                                <i className="fas fa-lightbulb mr-2"></i>
                                Connectez-vous à Internet et sélectionnez cette classe une première fois pour qu'elle soit disponible hors ligne.
                            </div>
                        )}
                        {!isOffline && (
                            <p className="text-gray-400 mt-2">Aucun élève trouvé dans cette classe ou erreur de chargement.</p>
                        )}
                    </div>
                ) : (
                    <div className="bg-white rounded-xl shadow-xl border border-gray-200 overflow-hidden">
                        <div className="overflow-x-auto max-h-[70vh]">
                            <table className="w-full text-left border-collapse">
                                <thead className="bg-gray-50 sticky top-0 z-20 shadow-sm">
                                    <tr>
                                        <th className="p-3 border-b sticky left-0 bg-gray-50 z-30 min-w-[200px] border-r">Élève</th>
                                        {data.matieres.map((m) => (
                                            <th key={m.id} className="p-3 border-b text-center min-w-[100px]">
                                                <div className="text-xs font-bold text-gray-700 truncate" title={m.libelle}>{m.libelle}</div>
                                                <div className="text-[10px] text-gray-400">/{m.sur_combien}</div>
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {data.eleves.map((eleve, eIdx) => (
                                        <tr key={eleve.id} className="hover:bg-blue-50 transition-colors">
                                            <td className="p-3 border-b sticky left-0 bg-white z-10 font-medium text-gray-800 border-r shadow-[2px_0_5px_rgba(0,0,0,0.02)]">
                                                {eleve.nom} {eleve.prenoms}
                                                <div className="text-[10px] text-gray-400 font-normal">{eleve.matricule}</div>
                                            </td>
                                            {data.matieres.map((m, mIdx) => {
                                                const isSaving = saving?.eleveId === eleve.id && saving?.matiereId === m.id;
                                                const isPending = syncPending.some(p => p.eleve_id === eleve.id && p.matiere_id === m.id && p.trimestre === selectedTrimestre && p.type_eval === selectedType);
                                                return (
                                                    <td key={m.id} className="p-1 border-b">
                                                        <div className="relative group">
                                                            <input
                                                                type="number" step="0.25" data-pos={`${eIdx}-${mIdx}`}
                                                                className={`w-full text-center py-2 rounded focus:outline-none focus:ring-2 focus:ring-blue-400 transition-all ${isSaving ? 'bg-yellow-50' : isPending ? 'bg-amber-50' : 'bg-transparent group-hover:bg-gray-50'}`}
                                                                value={data.notes[eleve.id]?.[m.id] || ''}
                                                                onChange={(e) => handleNoteChange(eleve.id, m.id, e.target.value)}
                                                                onBlur={(e) => saveNote(eleve.id, m.id, e.target.value, m.sur_combien)}
                                                                onKeyDown={(e) => handleKeyDown(e, eIdx, mIdx)}
                                                            />
                                                            {isSaving && <div className="absolute right-1 top-1/2 -translate-y-1/2 text-[10px] text-yellow-600"><i className="fas fa-sync-alt fa-spin"></i></div>}
                                                            {isPending && !isSaving && <div className="absolute right-1 top-1/2 -translate-y-1/2 text-[10px] text-amber-500"><i className="fas fa-save"></i></div>}
                                                        </div>
                                                    </td>
                                                );
                                            })}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}

                <div className="mt-8 flex flex-wrap gap-6 text-xs text-gray-500 justify-center">
                    <div className="flex items-center bg-white px-3 py-1 rounded-full shadow-sm border border-gray-100"><i className="fas fa-keyboard mr-2 text-blue-500"></i> Flèches pour naviguer</div>
                    <div className="flex items-center bg-white px-3 py-1 rounded-full shadow-sm border border-gray-100"><i className="fas fa-save mr-2 text-green-500"></i> Sauvegarde automatique</div>
                    <div className="flex items-center bg-white px-3 py-1 rounded-full shadow-sm border border-gray-100"><i className="fas fa-wifi mr-2 text-orange-500"></i> Mode Hors Ligne activé</div>
                </div>
            </div>
        );
    };

    const root = ReactDOM.createRoot(document.getElementById('root'));
    root.render(<SaisieFluide />);
</script>

<style>
    /* Hide number input arrows */
    input::-webkit-outer-spin-button,
    input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    input[type=number] {
        -moz-appearance: textfield;
    }
</style>

<script src="public/js/validation-notes.js"></script>
</body>
</html>
