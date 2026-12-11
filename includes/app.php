<?php

require_once __DIR__ . '/../config/db.php';

date_default_timezone_set('America/Mexico_City');

if (session_status() === PHP_SESSION_NONE) {
    $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_set_cookie_params([
        'httponly' => true,
        'secure'   => $https,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// si algo truena, se guarda el error y el usuario ve un mensaje en vez de la pantalla en blanco
set_exception_handler(function (Throwable $ex): void {
    error_log('nexo: ' . $ex);
    if (!headers_sent()) http_response_code(500);
    echo '<!DOCTYPE html><html lang="es"><meta charset="UTF-8"><title>nexo.</title>'
       . '<body style="font-family:sans-serif;padding:40px;color:#1B2B48">'
       . '<h1>Algo salió mal</h1><p>No pudimos guardar o mostrar esta información. Revisa los datos y vuelve a intentarlo.</p>'
       . '<p><a href="javascript:history.back()">Regresar</a></p></body></html>';
});


function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

function redirigir(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function es_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function consulta(string $sql, array $params = []): PDOStatement
{
    // en MySQL los booleanos son 0/1, así que cambiamos 'true'/'false' (venían de PostgreSQL)
    foreach ($params as &$p) {
        if ($p === 'true' || $p === true) $p = 1;
        elseif ($p === 'false' || $p === false) $p = 0;
    }
    unset($p);
    // MySQL no tiene RETURNING, lo quitamos y valor() regresa el último id insertado
    $sql = preg_replace('/\s+RETURNING\s+\w+\s*$/i', '', $sql, 1, $conRetorno);
    $st = db()->prepare($sql);
    $st->execute($params);
    if ($conRetorno) {
        $GLOBALS['__retorno_id'] = ultimo_id();
    }
    return $st;
}

function fila(string $sql, array $params = []): ?array
{
    $r = consulta($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function filas(string $sql, array $params = []): array
{
    return consulta($sql, $params)->fetchAll();
}

function valor(string $sql, array $params = []): mixed
{
    $GLOBALS['__retorno_id'] = null;
    $st = consulta($sql, $params);
    if ($GLOBALS['__retorno_id'] !== null) {
        return $GLOBALS['__retorno_id'];
    }
    $v = $st->fetchColumn();
    return $v === false ? null : $v;
}


function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_verificar(): void
{
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('La sesión del formulario expiró. Regresa y vuelve a intentarlo.');
    }
}


function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function mostrar_flash(): void
{
    $colores = [
        'ok'    => ['#E6F4F1', '#1F7A6B'],
        'error' => ['#FBE3E1', '#B23B2E'],
        'aviso' => ['#FFF4DB', '#8A6100'],
    ];
    foreach ($_SESSION['flash'] ?? [] as $f) {
        [$fondo, $texto] = $colores[$f['tipo']] ?? $colores['aviso'];
        echo '<div role="alert" style="background:' . $fondo . ';color:' . $texto
           . ';border:1px solid ' . $texto . '33;border-radius:10px;padding:10px 14px;margin:0 0 14px;font-size:14px">'
           . e($f['mensaje']) . '</div>';
    }
    unset($_SESSION['flash']);
}


function inicio_por_rol(string $rol): string
{
    return match ($rol) {
        'admin_global'    => 'admin_instituciones.php',
        'admin_centro'    => 'centro_panel.php',
        'empresa'         => 'empresa_panel.php',
        default           => 'alumno_panel.php',
    };
}

function usuario(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = empty($_SESSION['id_usuario']) ? null
           : fila('SELECT id_usuario, correo, rol, estatus_cuenta FROM usuario WHERE id_usuario = ?', [$_SESSION['id_usuario']]);
        if ($u && $u['estatus_cuenta'] !== 'activa') {
            $u = null;
        }
    }
    return $u;
}

function requerir_rol(string ...$roles): array
{
    $u = usuario();
    if (!$u) {
        flash('aviso', 'Inicia sesión para continuar.');
        redirigir('iniciar_sesion.php');
    }
    if ($roles && !in_array($u['rol'], $roles, true)) {
        http_response_code(403);
        redirigir(inicio_por_rol($u['rol']));
    }
    return $u;
}

function iniciar_sesion_usuario(array $u, bool $recordar = false): void
{
    session_regenerate_id(true);
    $_SESSION['id_usuario'] = (int)$u['id_usuario'];
    $_SESSION['rol']        = $u['rol'];
    if ($recordar) {
        // "recordarme": la sesión dura 30 días
        $p = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires' => time() + 60 * 60 * 24 * 30, 'path' => $p['path'] ?: '/',
            'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax',
        ]);
    }
    consulta('UPDATE usuario SET ultimo_acceso = now() WHERE id_usuario = ?', [$u['id_usuario']]);
}


function alumno_actual(): ?array
{
    static $a = false;
    if ($a === false) {
        $a = fila(
            "SELECT a.*, u.correo, p.carrera, p.anio_vigencia, p.id_centro,
                    c.nombre AS centro, c.siglas AS siglas_centro,
                    i.siglas AS siglas_institucion, i.nombre AS institucion,
                    cv.id_curriculum, cv.id_perfil, cv.estatus_academico, cv.anio_egreso,
                    cv.titulo_profesional, cv.objetivo_profesional, cv.url_linkedin,
                    cv.url_github_portafolio, cv.visibilidad_cv, cv.fecha_actualizacion
               FROM alumno_egresado a
               JOIN usuario u          ON u.id_usuario = a.id_usuario
               JOIN plan_estudios p    ON p.id_plan = a.id_plan
               JOIN centro_educativo c ON c.id_centro = p.id_centro
               JOIN institucion i      ON i.id_institucion = c.id_institucion
               LEFT JOIN curriculum cv ON cv.id_egresado = a.id_egresado
              WHERE a.id_usuario = ?",
            [$_SESSION['id_usuario'] ?? 0]
        );
    }
    return $a;
}

function empresa_actual(): ?array
{
    static $e = false;
    if ($e === false) {
        $e = fila(
            'SELECT em.*, u.correo, es.nombre AS estado
               FROM empresa em JOIN usuario u USING (id_usuario)
               JOIN estado es ON es.id_estado = em.id_estado
              WHERE em.id_usuario = ?',
            [$_SESSION['id_usuario'] ?? 0]
        );
    }
    return $e;
}

function admin_actual(): ?array
{
    static $a = false;
    if ($a === false) {
        $a = fila(
            'SELECT ad.*, u.correo, u.rol, c.nombre AS centro, c.siglas AS siglas_centro,
                    i.siglas AS siglas_institucion, i.nombre AS institucion
               FROM administrador ad JOIN usuario u USING (id_usuario)
               LEFT JOIN centro_educativo c ON c.id_centro = ad.id_centro
               LEFT JOIN institucion i      ON i.id_institucion = c.id_institucion
              WHERE ad.id_usuario = ?',
            [$_SESSION['id_usuario'] ?? 0]
        );
    }
    return $a;
}

function notificaciones_sin_leer(): int
{
    if (empty($_SESSION['id_usuario'])) {
        return 0;
    }
    return (int)valor('SELECT count(*) FROM notificacion WHERE id_usuario = ? AND NOT leida', [$_SESSION['id_usuario']]);
}


function notificar(int $id_usuario, string $tipo, string $mensaje, ?string $enlace = null): void
{
    consulta('INSERT INTO notificacion (id_usuario, tipo, mensaje, enlace) VALUES (?, ?, ?, ?)',
        [$id_usuario, $tipo, mb_substr($mensaje, 0, 320), $enlace]);
}

function bitacora(string $accion, string $tabla, int $id_registro, ?string $detalle = null): void
{
    consulta('INSERT INTO bitacora (id_usuario, accion, tabla_afectada, id_registro, detalle) VALUES (?, ?, ?, ?, ?)',
        [$_SESSION['id_usuario'], $accion, $tabla, $id_registro, $detalle]);
}


function iniciales(?string $nombre, ?string $apellido = ''): string
{
    $a = mb_substr(trim($nombre ?? ''), 0, 1);
    $b = mb_substr(trim($apellido ?? ''), 0, 1);
    return mb_strtoupper($a . $b) ?: 'NX';
}

function dinero($n): string
{
    return '$' . number_format((float)$n, 0, '.', ',');
}

function rango_sueldo($min, $max): string
{
    return dinero($min) . ' – ' . dinero($max);
}

const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

function fecha_corta(?string $f): string
{
    if (!$f) {
        return '—';
    }
    $t = strtotime($f);
    return date('j', $t) . ' ' . MESES[(int)date('n', $t) - 1] . ' ' . date('Y', $t);
}

function fecha_hora(?string $f): string
{
    if (!$f) {
        return '—';
    }
    $t = strtotime($f);
    return date('j', $t) . ' ' . MESES[(int)date('n', $t) - 1] . ' · ' . date('H:i', $t);
}

function hace(?string $f): string
{
    if (!$f) {
        return '';
    }
    $s = time() - strtotime($f);
    return match (true) {
        $s < 60        => 'hace un momento',
        $s < 3600      => 'hace ' . intdiv($s, 60) . ' min',
        $s < 86400     => 'hace ' . intdiv($s, 3600) . ' h',
        $s < 172800    => 'ayer',
        $s < 2592000   => 'hace ' . intdiv($s, 86400) . ' días',
        default        => fecha_corta($f),
    };
}

function dias_restantes(?string $f): ?int
{
    return $f ? (int)floor((strtotime($f . ' 23:59:59') - time()) / 86400) : null;
}

const ETIQUETAS = [
    'presencial' => 'Presencial', 'remoto' => 'Remoto', 'hibrido' => 'Híbrido', 'en_linea' => 'En línea',
    'practicas' => 'Prácticas', 'medio_tiempo' => 'Medio tiempo', 'tiempo_completo' => 'Tiempo completo', 'proyecto' => 'Por proyecto',
    'postulado' => 'Postulado', 'cv_visto' => 'CV visto', 'entrevista' => 'Entrevista',
    'seleccionado' => 'Seleccionado', 'no_seleccionado' => 'No seleccionado',
    'basico' => 'Básico', 'intermedio' => 'Intermedio', 'avanzado' => 'Avanzado', 'experto' => 'Experto',
    'borrador' => 'Borrador', 'publicada' => 'Publicada', 'pausada' => 'Pausada', 'cerrada' => 'Cerrada', 'baja' => 'Dada de baja',
    'pendiente' => 'Pendiente', 'aprobado' => 'Aprobado', 'rechazado' => 'Rechazado', 'suspendido' => 'Suspendido',
    'estudiante' => 'Estudiante', 'pasante' => 'Pasante', 'titulado' => 'Titulado',
    'empleo' => 'Empleo', 'servicio_social' => 'Servicio social', 'freelance' => 'Freelance',
    'micro' => 'Micro (1–10)', 'pequena' => 'Pequeña (11–50)', 'mediana' => 'Mediana (51–250)', 'grande' => 'Grande (más de 250)',
    'tecnico' => 'Técnico', 'licenciatura' => 'Licenciatura', 'posgrado' => 'Posgrado',
    'vigente' => 'Vigente', 'liquidacion' => 'En liquidación',
    'tecnica' => 'Técnica', 'herramienta' => 'Herramienta', 'blanda' => 'Blanda',
    'sueldo_distinto' => 'Sueldo distinto al publicado', 'cobro' => 'Cobro al candidato',
    'discriminacion' => 'Discriminación', 'informacion_falsa' => 'Información falsa', 'otro' => 'Otro',
];

function fecha_valida(?string $f, int $desde = 1970, int $anios_futuro = 0): bool
{
    if (!is_string($f) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f)) return false;
    $d = DateTime::createFromFormat('!Y-m-d', $f);
    if (!$d || $d->format('Y-m-d') !== $f) return false;
    return (int)$d->format('Y') >= $desde && $d <= new DateTime("+$anios_futuro years");
}


// quita espacios de las orillas y caracteres raros invisibles (los saltos de línea sí se quedan)
function limpiar(mixed $s): string
{
    if (!is_string($s)) return '';   // si mandan un arreglo en vez de texto, lo tomamos como vacío
    return trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '');
}

// nombres: solo letras (con acentos y ñ), espacios, apóstrofo, punto y guion
function nombre_valido(string $s, int $max): bool
{
    return $s !== '' && mb_strlen($s) <= $max && (bool)preg_match("/^\p{L}[\p{L}\p{M} .'-]*$/u", $s);
}

// texto normal: que no venga vacío si es obligatorio y que no se pase del largo de la columna
function texto_valido(string $s, int $max, bool $obligatorio = true): bool
{
    return ($s !== '' || !$obligatorio) && mb_strlen($s) <= $max;
}

function numero_valido($s, float $min, float $max): bool
{
    return is_numeric($s) && (float)$s >= $min && (float)$s <= $max;
}

function etiqueta(?string $clave): string
{
    return ETIQUETAS[$clave] ?? ucfirst((string)$clave);
}

function opciones(array $lista, $seleccionado = null): string
{
    $html = '';
    foreach ($lista as $valor => $texto) {
        $sel = ((string)$valor === (string)$seleccionado) ? ' selected' : '';
        $html .= '<option value="' . e((string)$valor) . '"' . $sel . '>' . e((string)$texto) . '</option>';
    }
    return $html;
}

function catalogo_estados(): array
{
    return array_column(filas('SELECT id_estado, nombre FROM estado ORDER BY nombre'), 'nombre', 'id_estado');
}

require_once __DIR__ . '/consultas.php';
