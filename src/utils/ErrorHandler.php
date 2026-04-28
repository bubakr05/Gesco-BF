<?php

class ErrorHandler {
    /**
     * Register global error and exception handlers
     */
    public static function register() {
        set_exception_handler([self::class, 'handleException']);
        set_error_handler([self::class, 'handleError']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    /**
     * Global Exception Handler
     */
    public static function handleException(\Throwable $e) {
        $message = self::translateError($e);
        
        // Log the full error for the developer
        error_log("Unhandled Exception: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());

        // Decide how to respond (JSON or Redirect)
        if (self::isAjaxRequest()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => $message]);
        } else {
            // Determine redirect path
            $sender = $_SERVER['HTTP_REFERER'] ?? 'index.php';
            $sep = (strpos($sender, '?') === false) ? '?' : '&';
            
            // Avoid infinite loops
            if (strpos($sender, 'error=') === false) {
                header("Location: " . $sender . $sep . "error=" . urlencode($message));
            } else {
                echo "<h1>Erreur critique</h1><p>$message</p>";
            }
        }
        exit;
    }

    /**
     * Convert PHP errors to Exceptions
     */
    public static function handleError($errno, $errstr, $errfile, $errline) {
        if (!(error_reporting() & $errno)) return;
        throw new \ErrorException($errstr, 0, $errno, $errfile, $errline);
    }

    /**
     * Handle fatal errors
     */
    public static function handleShutdown() {
        $error = error_get_last();
        if ($error !== NULL && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            self::handleException(new \ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']));
        }
    }

    /**
     * Translate technical errors to user-friendly messages
     */
    private static function translateError(\Throwable $e) {
        $msg = $e->getMessage();
        
        // Duplicate Entry (SQL 1062)
        if (strpos($msg, '1062 Duplicate entry') !== false) {
            if (strpos($msg, "for key 'telephone'") !== false) {
                return "Ce numéro de téléphone est déjà attribué à un autre enregistrement.";
            }
            if (strpos($msg, "for key 'username'") !== false) {
                return "Cet identifiant est déjà utilisé.";
            }
            return "Une information que vous avez saisie existe déjà dans le système.";
        }

        // Database connection or general SQL errors
        if ($e instanceof \PDOException) {
            return "Une erreur de communication avec la base de données est survenue.";
        }

        return "Une erreur inattendue est survenue. Veuillez réessayer ou contacter l'assistance.";
    }

    private static function isAjaxRequest() {
        return (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') || 
               (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);
    }
}
