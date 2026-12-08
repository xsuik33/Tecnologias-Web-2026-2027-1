<?php
/* ==========================================================================
   Conexión a la base de datos (PostgreSQL en Supabase)
   --------------------------------------------------------------------------
   La cadena de conexión se toma de la variable de entorno DATABASE_URL,
   con el formato que da Supabase en "Connect → Session pooler":

     postgresql://postgres.REF:CONTRASEÑA@aws-0-REGION.pooler.supabase.com:5432/postgres

   - En Render se define en Environment → DATABASE_URL.
   - En tu computadora se puede definir igual, o copiar
     config/db.local.ejemplo.php como config/db.local.php y poner ahí la
     cadena (ese archivo no se sube a GitHub).
   ========================================================================== */

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $url = getenv('DATABASE_URL') ?: ($_ENV['DATABASE_URL'] ?? '');
    if ($url === '' && is_file(__DIR__ . '/db.local.php')) {
        $url = require __DIR__ . '/db.local.php';
    }
    if ($url === '') {
        error_db('Falta configurar DATABASE_URL (revisa config/db.php).');
    }

    $p = parse_url($url);
    if ($p === false || empty($p['host'])) {
        error_db('DATABASE_URL no tiene un formato válido.');
    }

    $host = $p['host'];
    $port = $p['port'] ?? 5432;
    $base = ltrim($p['path'] ?? '/postgres', '/') ?: 'postgres';
    $user = urldecode($p['user'] ?? 'postgres');
    $pass = urldecode($p['pass'] ?? '');

    // Supabase exige conexión cifrada; en un PostgreSQL local no hace falta.
    $local = in_array($host, ['localhost', '127.0.0.1'], true) || str_starts_with($host, '/');
    $ssl   = $local ? 'prefer' : 'require';

    $dsn = "pgsql:host=$host;port=$port;dbname=$base;sslmode=$ssl";

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // El pooler de Supabase en modo transacción (puerto 6543) no admite
            // sentencias preparadas del servidor; emularlas funciona en ambos modos.
            PDO::ATTR_EMULATE_PREPARES   => true,
        ]);
        $pdo->exec("SET TIME ZONE 'America/Mexico_City'");
    } catch (PDOException $e) {
        error_log('Conexión fallida: ' . $e->getMessage());
        error_db('No se pudo conectar con la base de datos.');
    }
    return $pdo;
}

function error_db(string $mensaje): never
{
    http_response_code(503);
    echo '<!DOCTYPE html><html lang="es"><meta charset="UTF-8"><title>nexo.</title>'
       . '<body style="font-family:sans-serif;padding:40px;color:#1B2B48">'
       . '<h1>Servicio no disponible</h1><p>' . htmlspecialchars($mensaje) . '</p></body></html>';
    exit;
}
