<?php
declare(strict_types=1);

final class Connection
{
    public static function create(): PDO
    {
        $host = self::environment('DB_HOST', '127.0.0.1');
        $port = self::environment('DB_PORT', '3306');
        $database = self::environment('DB_NAME', 'presentismo_escolar');
        $username = self::environment('DB_USER', 'root');
        $password = self::environment('DB_PASSWORD', '');

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $database)) {
            throw new RuntimeException('DB_NAME solo puede contener letras, números y guion bajo.');
        }
        if (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
            throw new RuntimeException('DB_PORT no es válido.');
        }

        $dsn = 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $database . ';charset=utf8mb4';
        return new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    private static function environment(string $key, string $default): string
    {
        $value = getenv($key);
        return $value === false ? $default : $value;
    }
}
