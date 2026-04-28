import React, { useState, useEffect, useCallback } from 'react';

const SaisieFluide = () => {
    const [classes] = useState(window.USER_CONTEXT?.classes || []);
    const [anneeId] = useState(window.USER_CONTEXT?.annee_active_id || 0);
    const [selectedClass, setSelectedClass] = useState('');
    const [selectedTrimestre, setSelectedTrimestre] = useState('1');
    const [selectedType, setSelectedType] = useState('IE');

    const [data, setData] = useState({ eleves: [], matieres: [], notes: {} });
    const [loading, setLoading] = useState(false);
    const [saving, setSaving] = useState(null); // {eleveId, matiereId}
    const [lastSaved, setLastSaved] = useState(null);
    const [isOffline, setIsOffline] = useState(!navigator.onLine);
    const [syncPending, setSyncPending] = useState([]);

    // Listen to online/offline events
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

    // Load initial data from localStorage or API
    useEffect(() => {
        const cacheKey = `notes_data_${selectedClass}_${selectedTrimestre}_${selectedType}`;
        const cached = localStorage.getItem(cacheKey);

        if (cached) {
            setData(JSON.parse(cached));
        }

        const fetchData = async () => {
            if (!selectedClass) return;
            if (!navigator.onLine) return; // Don't even try if offline

            setLoading(true);
            try {
                const res = await fetch(`api/notes_api_fluid.php?action=get_data&classe_id=${selectedClass}&trimestre=${selectedTrimestre}&type_eval=${selectedType}`);
                const result = await res.json();
                setData(result);
                // Cache for offline
                localStorage.setItem(cacheKey, JSON.stringify(result));
            } catch (err) {
                console.error("Fetch failed:", err);
            }
            setLoading(false);
        };

        fetchData();
    }, [selectedClass, selectedTrimestre, selectedType]);

    // Background Sync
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
                        setSyncPending(prev => prev.slice(1));
                        setLastSaved(new Date().toLocaleTimeString());
                    }
                } catch (err) {
                    console.error("Sync failed, will retry:", err);
                }
            };
            sync();
        }
    }, [isOffline, syncPending]);

    const saveNote = async (eleveId, matiereId, note, noteSur) => {
        const payload = {
            eleve_id: eleveId,
            matiere_id: matiereId,
            note: note,
            note_sur: noteSur,
            trimestre: selectedTrimestre,
            type_eval: selectedType,
            annee_id: anneeId
        };

        setSaving({ eleveId, matiereId });

        // Always save to localStorage first
        const cacheKey = `notes_data_${selectedClass}_${selectedTrimestre}_${selectedType}`;
        const updatedData = { ...data };
        updatedData.notes = {
            ...updatedData.notes,
            [eleveId]: { ...(updatedData.notes[eleveId] || {}), [matiereId]: note }
        };
        setData(updatedData);
        localStorage.setItem(cacheKey, JSON.stringify(updatedData));

        if (!navigator.onLine) {
            // Queue for sync
            setSyncPending(prev => [...prev.filter(p => !(p.eleve_id === eleveId && p.matiere_id === matiereId)), payload]);
            setSaving(null);
            setLastSaved("Local (Attente sync)");
            return;
        }

        try {
            const res = await fetch('api/notes_api_fluid.php?action=save_note', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            if (res.ok) {
                setLastSaved(new Date().toLocaleTimeString());
            } else {
                setSyncPending(prev => [...prev, payload]);
            }
        } catch (err) {
            setSyncPending(prev => [...prev, payload]);
            console.error(err);
        }
        setSaving(null);
    };

    const handleNoteChange = (eleveId, matiereId, value) => {
        setData(prev => ({
            ...prev,
            notes: {
                ...prev.notes,
                [eleveId]: {
                    ...(prev.notes[eleveId] || {}),
                    [matiereId]: value
                }
            }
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
            <div className="flex flex-col md:flex-row justify-between items-center mb-6 gap-4 bg-white p-4 rounded-xl shadow-sm">
                <div className="flex items-center">
                    <h1 className="text-2xl font-bold text-gray-800 flex items-center">
                        <span className="bg-orange-600 text-white p-2 rounded-lg mr-3">
                            <i className="fas fa-bolt"></i>
                        </span>
                        Saisie Fluide
                    </h1>
                    {isOffline && (
                        <span className="ml-4 px-3 py-1 bg-red-100 text-red-600 text-xs font-bold rounded-full animate-pulse">
                            OFFLINE
                        </span>
                    )}
                    {syncPending.length > 0 && (
                        <span className="ml-2 px-3 py-1 bg-yellow-100 text-yellow-600 text-xs font-bold rounded-full">
                            {syncPending.length} en attente
                        </span>
                    )}
                </div>

                <div className="flex flex-wrap gap-3">
                    <select
                        className="border rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500"
                        value={selectedClass}
                        onChange={(e) => setSelectedClass(e.target.value)}
                    >
                        <option value="">-- Classe --</option>
                        {classes.map(c => (
                            <option key={c.id} value={c.id}>{c.niveau} {c.section}</option>
                        ))}
                    </select>

                    <select
                        className="border rounded-lg px-3 py-2"
                        value={selectedTrimestre}
                        onChange={(e) => setSelectedTrimestre(e.target.value)}
                    >
                        <option value="1">Trimestre 1</option>
                        <option value="2">Trimestre 2</option>
                        <option value="3">Trimestre 3</option>
                    </select>

                    <select
                        className="border rounded-lg px-3 py-2"
                        value={selectedType}
                        onChange={(e) => setSelectedType(e.target.value)}
                    >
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
                </div>

                <div className="text-sm text-gray-500">
                    {lastSaved && <span><i className="fas fa-check-circle text-green-500 mr-1"></i> {lastSaved}</span>}
                </div>
            </div>

            {loading ? (
                <div className="flex justify-center items-center h-64">
                    <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-orange-600"></div>
                </div>
            ) : !selectedClass ? (
                <div className="text-center py-20 bg-white rounded-xl border-2 border-dashed border-gray-200">
                    <i className="fas fa-arrow-up text-4xl text-gray-300 mb-4"></i>
                    <p className="text-gray-500 text-lg">Sélectionnez une classe pour commencer la saisie rapide</p>
                </div>
            ) : (
                <div className="bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden">
                    <div className="overflow-x-auto max-h-[70vh]">
                        <table className="w-full text-left border-collapse">
                            <thead className="bg-gray-100 sticky top-0 z-20 shadow-sm">
                                <tr>
                                    <th className="p-3 border-b sticky left-0 bg-gray-100 z-30 min-w-[200px]">Élève</th>
                                    {data.matieres.map((m, idx) => (
                                        <th key={m.id} className="p-3 border-b text-center min-w-[100px]">
                                            <div className="text-xs font-bold text-gray-700 truncate" title={m.libelle}>
                                                {m.libelle}
                                            </div>
                                            <div className="text-[10px] text-gray-400">/{m.sur_combien}</div>
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {data.eleves.map((eleve, eIdx) => (
                                    <tr key={eleve.id} className="hover:bg-orange-50 transition-colors">
                                        <td className="p-3 border-b sticky left-0 bg-white z-10 font-medium text-gray-800 shadow-[2px_0_5px_rgba(0,0,0,0.05)]">
                                            {eleve.nom} {eleve.prenoms}
                                            <div className="text-[10px] text-gray-400 font-normal">{eleve.matricule}</div>
                                        </td>
                                        {data.matieres.map((m, mIdx) => {
                                            const isSaving = saving?.eleveId === eleve.id && saving?.matiereId === m.id;
                                            const isPending = syncPending.some(p => p.eleve_id === eleve.id && p.matiere_id === m.id);
                                            return (
                                                <td key={m.id} className="p-1 border-b">
                                                    <div className="relative">
                                                        <input
                                                            type="number"
                                                            step="0.25"
                                                            data-pos={`${eIdx}-${mIdx}`}
                                                            className={`w-full text-center py-2 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 transition-all ${isSaving ? 'bg-yellow-50' : isPending ? 'bg-blue-50' : 'bg-transparent'}`}
                                                            value={data.notes[eleve.id]?.[m.id] || ''}
                                                            onChange={(e) => handleNoteChange(eleve.id, m.id, e.target.value)}
                                                            onBlur={(e) => saveNote(eleve.id, m.id, e.target.value, m.sur_combien)}
                                                            onKeyDown={(e) => handleKeyDown(e, eIdx, mIdx)}
                                                        />
                                                        {isSaving && (
                                                            <div className="absolute right-1 top-1/2 -translate-y-1/2 text-[10px] text-yellow-600 animate-pulse">
                                                                <i className="fas fa-sync-alt fa-spin"></i>
                                                            </div>
                                                        )}
                                                        {isPending && !isSaving && (
                                                            <div className="absolute right-1 top-1/2 -translate-y-1/2 text-[10px] text-blue-500">
                                                                <i className="fas fa-cloud-upload-alt"></i>
                                                            </div>
                                                        )}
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

            <div className="mt-8 flex gap-6 text-sm text-gray-500 justify-center">
                <div className="flex items-center"><i className="fas fa-keyboard mr-2"></i> Flèches pour naviguer</div>
                <div className="flex items-center"><i className="fas fa-save mr-2"></i> Sauvegarde auto (localStorage + API)</div>
                <div className="flex items-center"><i className="fas fa-wifi mr-2"></i> Supporte le mode déconnecté</div>
            </div>
        </div>
    );
};

export default SaisieFluide;
