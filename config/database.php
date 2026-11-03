<?php
require_once __DIR__ . '/load_env.php';

class Database {
    public $conn;
    private static array $connections = [];

    /** Validación previa a cualquier conexión; no incluye valores en errores. */
    public static function connectionOptions(): array {
        $name = appEnv('DB_NAME') ?: '';
        $user = appEnv('DB_USER') ?: '';
        $password = appEnv('DB_PASS') ?: '';
        $host = appEnv('DB_HOST') ?: '';
        $port = appEnv('DB_PORT') ?: '3306';
        $socket = appEnv('DB_SOCKET') ?: '';
        if (!preg_match('/^[a-zA-Z0-9_]+$/D', $name) || $user === '') {
            throw new RuntimeException('Configuración de base de datos incompleta');
        }
        if (appEnv('APP_ENV') === 'test') {
            if (appEnv('APP_ENV_FILE') === false ||
                !preg_match('~^/(?:private/)?tmp/tienda-v[67]-db\.[a-zA-Z0-9]+/mysql\.sock$~D', $socket) ||
                !preg_match('/^tienda_v[67]_test_[a-zA-Z0-9_]+$/D', $name)) {
                throw new RuntimeException('Pruebas requieren configuración explícita y base temporal por socket');
            }
        }
        if ($socket !== '') {
            if ($socket[0] !== '/' || preg_match('/[;\r\n]/', $socket)) {
                throw new RuntimeException('Socket de base de datos inválido');
            }
            $dsn = 'mysql:unix_socket=' . $socket;
        } else {
            if ($host === '' || preg_match('/[;\s]/', $host) ||
                !ctype_digit($port) || (int)$port < 1 || (int)$port > 65535) {
                throw new RuntimeException('Servidor de base de datos inválido');
            }
            $dsn = 'mysql:host=' . $host . ';port=' . $port;
        }
        return [$dsn . ';dbname=' . $name . ';charset=utf8mb4', $user, $password];
    }

    public function getConnection() {
        if ($this->conn instanceof PDO) return $this->conn;
        try {
            [$dsn, $user, $password] = self::connectionOptions();
            $key = hash('sha256', serialize([$dsn, $user, $password]));
            if (array_key_exists($key, self::$connections)) {
                return $this->conn = self::$connections[$key];
            }
            // Compartir también los fallos: no repetir esperas en una petición.
            self::$connections[$key] = null;
            $this->conn = new PDO($dsn, $user, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 3,
            ]);
            self::$connections[$key] = $this->conn;
        } catch (Throwable $exception) {
            // No exponer DSN, usuarios, rutas ni secretos en registros o respuestas.
            $errno = $exception instanceof PDOException ? (int)($exception->errorInfo[1] ?? 0) : 0;
            $reason = $exception instanceof PDOException ? match ($errno) {
                1044 => 'USUARIO_SIN_PERMISOS_EN_LA_BASE',
                1045 => 'USUARIO_O_CONTRASENA_RECHAZADOS',
                1049 => 'BASE_DE_DATOS_NO_EXISTE',
                2002, 2003, 2005 => 'SERVIDOR_MYSQL_NO_ACCESIBLE_REVISAR_HOST',
                2006, 2013 => 'CONEXION_MYSQL_INTERRUMPIDA',
                default => 'ERROR_PDO_REVISAR_CODIGO',
            } : 'CONFIGURACION_INVALIDA_REVISAR_ENV';
            error_log('No se pudo abrir la conexión de base de datos [BD] ' . $reason . '; codigo_mysql=' . $errno);
            $this->conn = null;
        }
        return $this->conn;
    }
}
