<?php

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $c = is_file(__DIR__ . '/db.local.php') ? require __DIR__ . '/db.local.php' : [];
    if (!is_array($c)) {
        $c = [];
    }
    $host = $c['host']    ?? (getenv('DB_HOST') ?: 'localhost');
    $port = $c['puerto']  ?? (getenv('DB_PORT') ?: 3306);
    $base = $c['base']    ?? (getenv('DB_NAME') ?: '');
    $user = $c['usuario'] ?? (getenv('DB_USER') ?: '');
    $pass = $c['clave']   ?? (getenv('DB_PASS') ?: '');
    if ($base === '' || $user === '') {
        error_db('Falta configurar la base de datos: copia config/db.local.ejemplo.php como config/db.local.php.');
    }

    $dsn = "mysql:host=$host;port=$port;dbname=$base;charset=utf8mb4";
    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // esto deja usar el mismo :parametro varias veces en una consulta
            PDO::ATTR_EMULATE_PREPARES   => true,
        ]);
        // PIPES_AS_CONCAT para que "a || b" pegue textos como en PostgreSQL
        // hora de CDMX (UTC-6, ya no hay horario de verano)
        $pdo->exec("SET SESSION sql_mode = CONCAT(@@sql_mode, ',PIPES_AS_CONCAT'), time_zone = '-06:00'");
    } catch (PDOException $e) {
        error_log('Conexión fallida: ' . $e->getMessage());
        error_db('No se pudo conectar con la base de datos.');
    }
    return $pdo;
}

function ultimo_id(): int
{
    return (int)db()->lastInsertId();
}

function error_db(string $mensaje): never
{
    http_response_code(503);
    echo '<!DOCTYPE html><html lang="es"><meta charset="UTF-8"><title>nexo.</title>'
       . '<body style="font-family:sans-serif;padding:40px;color:#1B2B48">'
       . '<h1>Servicio no disponible</h1><p>' . htmlspecialchars($mensaje) . '</p></body></html>';
    exit;
}
