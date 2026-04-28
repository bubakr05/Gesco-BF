<?php

class StudentHelper {
    /**
     * Formats status badge HTML
     */
    public static function getStatusBadge($statut) {
        $statut = trim($statut ?? '');
        if ($statut === '') $statut = 'Actif'; // Fallback par défaut si vide

        $configs = [
            'Actif' => ['class' => 'bg-success text-white', 'icon' => 'fa-check-circle'],
            'Redoublant' => ['class' => 'bg-warning text-dark', 'icon' => 'fa-redo'],
            'Transféré' => ['class' => 'bg-info text-white', 'icon' => 'fa-exchange-alt'],
            'Abandonné' => ['class' => 'bg-danger text-white', 'icon' => 'fa-times-circle'],
            'Diplômé' => ['class' => 'bg-success text-white', 'icon' => 'fa-graduation-cap']
        ];
        
        $config = $configs[$statut] ?? ['class' => 'bg-secondary text-white', 'icon' => 'fa-question-circle'];
        
        return sprintf(
            '<span class="badge %s"><i class="fas %s me-1"></i> %s</span>',
            $config['class'],
            $config['icon'],
            htmlspecialchars($statut)
        );
    }

    /**
     * Formats gender badge HTML
     */
    public static function getGenderBadge($sexe) {
        $class = ($sexe == 'M') ? 'bg-info' : 'bg-danger';
        $icon = ($sexe == 'M') ? 'fa-mars' : 'fa-venus';
        $label = ($sexe == 'M') ? 'Masculin' : 'Féminin';
        
        return sprintf(
            '<span class="badge %s"><i class="fas %s me-1"></i> %s</span>',
            $class,
            $icon,
            $label
        );
    }

    /**
     * Calculates age from birth date
     */
    public static function formatAge($birthDate) {
        if (empty($birthDate)) return 'non assigné';
        
        try {
            $date = new DateTime($birthDate);
            $today = new DateTime();
            $age = $today->diff($date)->y;
            return $age . ' ans';
        } catch (Exception $e) {
            return 'invalide';
        }
    }

    /**
     * Formats initials for avatar
     */
    public static function getInitials($nom, $prenoms) {
        $n = !empty($nom) ? strtoupper(substr($nom, 0, 1)) : '';
        $p = !empty($prenoms) ? strtoupper(substr($prenoms, 0, 1)) : '';
        return $n . $p;
    }
}
