<?php
// Application-level configuration (paths, URLs, etc.)
// Définition d'une BASE_URL unique pour référencer les assets (CSS, JS, images).
//
// Adapter la valeur à ton environnement de production :
// - Si l'application est servie à la racine du domaine : ''
// - Si l'application est servie depuis un sous-dossier, ex. https://domaine.com/gesco-multi
//   alors utiliser '/gesco-multi'
if (!defined('BASE_URL')) {
    // Détection simple basée sur SCRIPT_NAME, mais peut être surchargée si besoin.
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    // Exemple : '/gesco-multi' ou ''.
    define('BASE_URL', $scriptDir === '/' ? '' : $scriptDir);
}

