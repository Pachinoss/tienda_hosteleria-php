<?php
// Prueba aislada de configuracion; no abre conexiones ni usa el .env del negocio.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$fixture = tempnam(sys_get_temp_dir(), 'hosting-env-');
$projectRoot = dirname(__DIR__);
file_put_contents($fixture, "\xEF\xBB\xBFAPP_ENV=production\r\nDB_HOST=example.invalid\r\nDB_PORT=3307\r\nDB_NAME=fixture_hosting\r\nDB_USER=fixture_user\r\nDB_PASS='fixture=a=b'\r\nDB_SOCKET=\r\nADMIN_USER=fixture_admin\r\nADMIN_PASS=fixture_password\r\nWEB3FORMS_KEY=fixture_contact\r\n");
$code = <<<'PHP'
$_ENV['APP_ENV_FILE'] = $argv[1];
require $argv[2] . '/config/database.php';
[$dsn, $user, $password] = Database::connectionOptions();
if ($dsn !== 'mysql:host=example.invalid;port=3307;dbname=fixture_hosting;charset=utf8mb4'
    || $user !== 'fixture_user' || $password !== 'fixture=a=b'
    || appEnv('APP_ENV') !== 'production' || appEnv('DB_SOCKET') !== ''
    || appEnv('ADMIN_USER') !== 'fixture_admin' || appEnv('ADMIN_PASS') !== 'fixture_password'
    || appEnv('WEB3FORMS_KEY') !== 'fixture_contact'
    || appEnv('MISSING_CONFIG', 'default') !== 'default') {
    throw new RuntimeException('Configuracion de hosting incorrecta');
}
echo "OK\n";
PHP;
try {
    foreach (['putenv', 'getenv', 'getenv,putenv'] as $disabled) {
        $process = proc_open([PHP_BINARY, '-d', 'disable_functions=' . $disabled,
            '-r', $code, $fixture, $projectRoot],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes,
            $projectRoot, ['APP_ENV_FILE' => $fixture, 'SystemRoot' => getenv('SystemRoot') ?: 'C:\\Windows']);
        if (!is_resource($process)) throw new RuntimeException('No se pudo iniciar la prueba');
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        if (proc_close($process) !== 0 || trim($output) !== 'OK' || trim($errors) !== '') {
            throw new RuntimeException('Fallo con funciones deshabilitadas: ' . $disabled . ' ' . $errors);
        }
    }
    echo "OK: BD, acceso y contacto sin putenv, sin getenv y sin ambas; BOM, CRLF, vacios y contrasena con signos igual. Sin conexiones.\n";
} finally { unlink($fixture); }
