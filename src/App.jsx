import React, { useMemo } from 'react';
import Dock from './Dock';
import { VscHome, VscAccount, VscSettingsGear, VscMortarBoard, VscBook, VscGraph, VscCalendar, VscChecklist } from "react-icons/vsc";
import { FaMoneyBillWave, FaChalkboardTeacher } from "react-icons/fa";
import { BiChalkboard } from "react-icons/bi";


function App() {
    const role = window.USER_CONTEXT?.role || 'Guest';

    const items = useMemo(() => {
        const baseItems = [
            {
                icon: <VscHome size={24} />,
                label: 'Tableau de Bord',
                onClick: () => window.location.href = 'dashboard.php'
            }
        ];

        if (role === 'Administrateur' || role === 'Enseignant') {
            baseItems.push(
                {
                    icon: <VscMortarBoard size={24} />,
                    label: 'Élèves',
                    onClick: () => window.location.href = 'eleves.php'
                }
            );
        }

        // Finances accessible to both teachers and admins
        if (role === 'Administrateur' || role === 'Enseignant') {
            baseItems.push({
                icon: <FaMoneyBillWave size={24} />,
                label: 'Finances',
                onClick: () => window.location.href = 'finance.php'
            });
        }

        if (role === 'Administrateur') {
            baseItems.push(
                {
                    icon: <BiChalkboard size={24} />,
                    label: 'Classes',
                    onClick: () => window.location.href = 'classes.php'
                },
                {
                    icon: <FaChalkboardTeacher size={24} />,
                    label: 'Enseignants',
                    onClick: () => window.location.href = 'enseignants.php'
                },
                {
                    icon: <VscSettingsGear size={24} />,
                    label: 'Configuration',
                    onClick: () => window.location.href = 'ecole.php'
                }
            );
        }

        if (role === 'Enseignant' || role === 'Administrateur') {
            // Avoid duplicates if admin already has them (though in this logic, admins get everything)
            // Actually, the original PHP logic had "OR" so admins see these too.
            // Let's add them.
            baseItems.push(
                {
                    icon: <VscBook size={24} />,
                    label: 'Matières',
                    onClick: () => window.location.href = 'matieres.php'
                },
                {
                    icon: <VscChecklist size={24} />,
                    label: 'Notes',
                    onClick: () => window.location.href = 'saisie_notes.php'
                },
                {
                    icon: <VscGraph size={24} />,
                    label: 'Bulletins',
                    onClick: () => window.location.href = 'bulletins.php'
                },
                {
                    icon: <VscCalendar size={24} />,
                    label: 'Planning',
                    onClick: () => window.location.href = 'planning.php'
                }
            );
        }

        // Common footer items
        baseItems.push({
            icon: <VscAccount size={24} />,
            label: 'Profil',
            onClick: () => window.location.href = 'profil.php'
        });

        return baseItems;
    }, [role]);

    const isMobile = typeof window !== 'undefined' && window.innerWidth < 640;

    return (
        <>
            <Dock
                items={items}
                panelHeight={isMobile ? 55 : 68}
                baseItemSize={isMobile ? 38 : 50}
                magnification={isMobile ? 55 : 70}
                distance={isMobile ? 120 : 200}
            />
        </>
    );
}

export default App;
