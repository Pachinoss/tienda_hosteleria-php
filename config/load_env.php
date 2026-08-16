<?php
/**
 * ============================================================================
 * LOAD_ENV — Cargador de variables de entorno
 * ============================================================================
 * Lee el archivo .env de la raiz del proyecto y expone cada variable KL=valor
 * con putenv() y $_ENV. Se usa para centralizar datos sensibles/entorno
 * (BD, credenciales admin, clave Web3Forms) fuera del codigo.
 * En el hosting el .env NO se sube si .gitignore lo excluye; este archivo
 * simplemente deja de encontrar nada y se usan los valores por defecto.
 * ============================================================================
 */
function loadEnv($path) {
    if (!file_exists($path)) {
        error_log(".env file not found at: " . $path);
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;

        $parts = explode('=', $line, 2);
        if (count($parts) !== 2) continue;

        $key = trim($parts[0]);
        $value = trim($parts[1]);

        $value = trim($value, '"\'');
        putenv("$key=$value");
        $_ENV[$key] = $value;
    }
}

loadEnv(__DIR__ . '/../.env');
