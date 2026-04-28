<?php
// Simulate the API environment
$_GET['term'] = 'a'; // Try a common letter to match many
$_GET['classe_id'] = '';
$_GET['trimestre'] = '';

// Include the API file (adjusted path for CLI execution from root)
// We will run this from c:\wamp64\www\1gesco\
// API expects '../config/db.php', so if we include it from root, we need to be careful about relative paths inside it?
// Actually, if we run it from root, the API file's relative require might fail if it relies on __DIR__ or calling script location.
// API has: require '../config/db.php';
// If I run `php api/search_eleve.php` from root, the CWD is root. `../config` won't exist relative to CWD if it thinks it is in API but CWD is root...
// Actually PHP `require` with relative paths is relative to the *file containing the require* or the *include path*.
// If `api/search_eleve.php` says `require '../config/db.php'`, PHP looks for `../config/db.php` relative to `api/search_eleve.php`. That should work regardless of where I call it from, usually.

// Let's just try running the API file directly via php-cgi or just php
// But I need to mock $_GET.

// Better: create a test wrapper in api/test_api.php
?>
