<?php
// Vista 19 · Notificaciones (común a todos los roles) — Saúl. Conectada a la base.
// El layout se elige según el rol de la sesión (el parámetro ?rol ya no hace falta).
require_once __DIR__ . '/includes/app.php';
$u = requerir_rol();
$rol = $u['rol'] === 'alumno_egresado' ? 'alumno' : ($u['rol'] === 'empresa' ? 'empresa' : 'admin');
$filtro = $_GET['filtro'] ?? 'todas';

// Abrir una notificación: se marca como leída y lleva a su enlace
if (isset($_GET['abrir'])) {
    $n = fila('SELECT enlace FROM notificacion WHERE id_notificacion = ? AND id_usuario = ?', [(int)$_GET['abrir'], $u['id_usuario']]);
    consulta('UPDATE notificacion SET leida = TRUE WHERE id_notificacion = ? AND id_usuario = ?', [(int)$_GET['abrir'], $u['id_usuario']]);
    $destino = $n['enlace'] ?? '';
    redirigir(preg_match('/^[a-z_]+\.php(\?[\w=&%.-]*)?(#[a-z]+)?$/', $destino) ? $destino : 'notificaciones.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    if (isset($_POST['guardar_pref'])) {
        $pref = array_map('intval', $_POST['pref'] ?? []);
        consulta('UPDATE usuario SET correo_procesos = ?, correo_vacantes = ?, correo_resumen = ?, correo_escuela = ? WHERE id_usuario = ?',
            array_merge(array_map(fn($i) => in_array($i, $pref, true) ? 'true' : 'false', [0, 1, 2, 3]), [$u['id_usuario']]));
        flash('ok', 'Preferencias guardadas.');
    } else {
        consulta('UPDATE notificacion SET leida = TRUE WHERE id_usuario = ? AND NOT leida', [$u['id_usuario']]);
        flash('ok', 'Marcaste todas como leídas.');
    }
    redirigir('notificaciones.php?filtro=' . urlencode($filtro));
}

// tipo en la base: validacion | postulacion | entrevista | sistema
$ICONOS = ['validacion' => ['✓', 'verde'], 'postulacion' => ['☺', ''], 'entrevista' => ['◷', ''], 'sistema' => ['★', 'ambar']];
$TITULOS = ['validacion' => 'Cuenta', 'postulacion' => 'Postulación', 'entrevista' => 'Entrevista', 'sistema' => 'Aviso'];
$notificaciones = [];
foreach (filas('SELECT * FROM notificacion WHERE id_usuario = ? ORDER BY fecha DESC LIMIT 100', [$u['id_usuario']]) as $r) {
    $t = strtotime($r['fecha']);
    $rojo = preg_match('/rechaz|baja|cerró/i', $r['mensaje']);
    $notificaciones[] = [
        'id'      => $r['id_notificacion'],
        'grupo'   => date('Y-m-d', $t) === date('Y-m-d') ? 'Hoy' : ($t >= strtotime('-7 days') ? 'Esta semana' : 'Anteriores'),
        'tipo'    => $r['tipo'] === 'validacion' ? 'cuenta' : $r['tipo'],
        'icono'   => $rojo ? '!' : $ICONOS[$r['tipo']][0],
        'color'   => $rojo ? 'rojo' : $ICONOS[$r['tipo']][1],
        'leida'   => $r['leida'],
        'titulo'  => $TITULOS[$r['tipo']],
        'texto'   => $r['mensaje'],
        'enlace'  => $r['enlace'],
        'cuando'  => hace($r['fecha']),
    ];
}
$prefs = fila('SELECT correo_procesos, correo_vacantes, correo_resumen, correo_escuela FROM usuario WHERE id_usuario = ?', [$u['id_usuario']]);
$prefs = array_values($prefs);

$sin_leer = count(array_filter($notificaciones, fn($n) => !$n['leida']));
$visibles = array_filter($notificaciones, function ($n) use ($filtro) {
    if ($filtro === 'sin_leer') return !$n['leida'];
    if ($filtro === 'todas') return true;
    return $n['tipo'] === $filtro;
});
$filtros = ['todas' => 'Todas', 'sin_leer' => 'Sin leer · ' . $sin_leer, 'postulacion' => 'Postulaciones', 'entrevista' => 'Entrevistas', 'cuenta' => 'Cuenta'];

$titulo_pagina = 'Notificaciones';
$menu_activo = 'notificaciones';
if ($rol === 'empresa') {
    $breadcrumb_actual = 'Reclutamiento / <span>Notificaciones</span>';
    include 'css/layout_empresa_inicio.php';
} elseif ($rol === 'admin') {
    $breadcrumb_actual = 'Administración / <span>Notificaciones</span>';
    $admin_css_app = true;
    include 'css/layout_admin_inicio.php';
} else {
    $breadcrumb_actual = 'Mi espacio / <span>Notificaciones</span>';
    include 'css/layout_inicio.php';
    echo '<link rel="stylesheet" href="css/empresa.css">';
}
?>

<div class="view-header">
    <div>
        <div class="eyebrow">CENTRO DE AVISOS</div>
        <h1>Notificaciones</h1>
        <p class="view-subtitle">Validaciones, cambios de estado y entrevistas. También te llegan por correo.</p>
    </div>
    <form method="post" class="header-actions">
        <?php echo csrf_campo(); ?>
        <button type="submit" class="btn btn-secondary">Marcar todas como leídas</button>
    </form>
</div>

<div class="pill-tabs">
    <?php foreach ($filtros as $k => $t): ?>
        <a href="?filtro=<?php echo $k; ?>" class="pill-tab <?php echo $filtro === $k ? 'active' : ''; ?>"><?php echo $t; ?></a>
    <?php endforeach; ?>
</div>

<div class="grid-2-1">
    <div>
        <?php $grupo = null; foreach ($visibles as $n): ?>
            <?php if ($n['grupo'] !== $grupo): $grupo = $n['grupo']; ?>
                <?php if ($grupo !== $visibles[array_key_first($visibles)]['grupo']): ?></div><?php endif; ?>
                <div class="notif-grupo"><?php echo $grupo; ?></div>
                <div class="card" style="padding:0; margin-bottom:14px;">
            <?php endif; ?>
            <div class="notif-item <?php echo $n['leida'] ? '' : 'unread'; ?>">
                <div class="notif-icon <?php echo $n['color']; ?>"><?php echo $n['icono']; ?></div>
                <div class="notif-body">
                    <strong><?php echo htmlspecialchars($n['texto']); ?></strong>
                    <div class="muted"><?php echo htmlspecialchars($n['titulo']); ?></div>
                    <?php if ($n['enlace'] || !$n['leida']): ?>
                        <div class="row" style="margin-top:8px;">
                            <a href="notificaciones.php?abrir=<?php echo (int)$n['id']; ?>" class="btn <?php echo $n['leida'] ? 'btn-secondary' : 'btn-primary'; ?> btn-sm"><?php echo $n['enlace'] ? 'Ver' : 'Marcar como leída'; ?></a>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="notif-time"><?php echo $n['cuando']; ?></div>
            </div>
        <?php endforeach; ?>
        <?php if ($visibles): ?></div><?php else: ?><div class="card muted" style="text-align:center;">No hay notificaciones con ese filtro.</div><?php endif; ?>
    </div>

    <form class="card" method="post" action="notificaciones.php">
        <?php echo csrf_campo(); ?>
        <h3>Cómo quieres recibirlas</h3>
        <p class="muted" style="margin-bottom:10px;">Elige qué avisos te llegan también por correo</p>
        <?php foreach (($rol === 'alumno'
            ? ['Entrevistas y cambios de estado', 'Vacantes nuevas para mi perfil', 'Resumen semanal', 'Avisos de mi escuela']
            : ($rol === 'empresa' ? ['Postulaciones nuevas', 'Confirmaciones de entrevista', 'Resumen semanal', 'Avisos de la plataforma']
                                  : ['Cuentas por validar', 'Reportes de vacantes', 'Resumen semanal', 'Avisos de la plataforma'])) as $i => $op): ?>
            <label class="switch-row"><?php echo $op; ?> <input type="checkbox" name="pref[]" value="<?php echo $i; ?>" <?php echo $prefs[$i] ? 'checked' : ''; ?>></label>
        <?php endforeach; ?>
        <button type="submit" name="guardar_pref" value="1" class="btn btn-secondary btn-sm" style="margin-top:10px;">Guardar preferencias</button>
    </form>
</div>

<?php include 'css/layout_fin.php'; ?>
