<?php
// Vista 19 · Notificaciones (común a alumno y empresa)
// Con ?rol=empresa usa el layout de la empresa; si no, el del alumno.

$rol    = ($_GET['rol'] ?? 'alumno') === 'empresa' ? 'empresa' : 'alumno';
$filtro = $_GET['filtro'] ?? 'todas';

// base de datos: SELECT * FROM notificacion WHERE id_usuario = ? ORDER BY fecha DESC
// tipo: postulacion | entrevista | cuenta | vacante
$notificaciones = $rol === 'alumno' ? [
    ['grupo' => 'Hoy', 'tipo' => 'entrevista', 'icono' => '◷', 'color' => '', 'leida' => false, 'titulo' => 'Nubia Digital agendó tu entrevista',
     'texto' => 'Frontend Jr. · lunes 24 de noviembre a las 10:00 · en línea', 'acciones' => ['Ver detalles', 'Agregar al calendario'], 'cuando' => 'hace 2 h'],
    ['grupo' => 'Hoy', 'tipo' => 'postulacion', 'icono' => '☺', 'color' => '', 'leida' => false, 'titulo' => 'Kora Analytics vio tu CV',
     'texto' => 'Desarrollador web Trainee · tu estado cambió a “CV visto”', 'acciones' => [], 'cuando' => 'hace 5 h'],
    ['grupo' => 'Hoy', 'tipo' => 'vacante', 'icono' => '★', 'color' => 'ambar', 'leida' => false, 'titulo' => '3 vacantes nuevas para tu perfil',
     'texto' => 'La mejor: Practicante UI en Cuarzo Studio, 79% compatible', 'acciones' => ['Ver vacantes'], 'cuando' => 'hace 7 h'],
    ['grupo' => 'Esta semana', 'tipo' => 'postulacion', 'icono' => '!', 'color' => 'rojo', 'leida' => true, 'titulo' => 'La vacante “Becario de ventas” fue dada de baja',
     'texto' => 'Tu postulación se cerró. Motivo: la vacante solicitaba pagos a los candidatos.', 'acciones' => [], 'cuando' => 'mar'],
    ['grupo' => 'Esta semana', 'tipo' => 'postulacion', 'icono' => '✕', 'color' => 'rojo', 'leida' => true, 'titulo' => 'Tlali Energía cerró el proceso de Soporte de TI',
     'texto' => '“Buscamos a alguien con experiencia en redes. ¡Gracias por postularte!”', 'acciones' => [], 'cuando' => 'lun'],
    ['grupo' => 'Anteriores', 'tipo' => 'cuenta', 'icono' => '✓', 'color' => 'verde', 'leida' => true, 'titulo' => 'Tu cuenta fue validada',
     'texto' => 'Validación automática por correo institucional alumno.ipn.mx', 'acciones' => [], 'cuando' => '12 nov'],
] : [
    ['grupo' => 'Hoy', 'tipo' => 'postulacion', 'icono' => '★', 'color' => 'ambar', 'leida' => false, 'titulo' => '7 candidatos nuevos con más de 80%',
     'texto' => 'En Frontend Jr. y QA Tester Jr.', 'acciones' => ['Revisar candidatos'], 'cuando' => 'hace 1 h'],
    ['grupo' => 'Hoy', 'tipo' => 'entrevista', 'icono' => '◷', 'color' => '', 'leida' => false, 'titulo' => 'Valeria Mendoza confirmó su entrevista',
     'texto' => 'Frontend Jr. · lunes 24 de noviembre a las 10:00 · en línea', 'acciones' => ['Ver postulante'], 'cuando' => 'hace 3 h'],
    ['grupo' => 'Esta semana', 'tipo' => 'vacante', 'icono' => '!', 'color' => 'ambar', 'leida' => false, 'titulo' => 'QA Tester Jr. cierra mañana',
     'texto' => 'Amplía la fecha de cierre si aún buscas candidatos.', 'acciones' => ['Editar vacante'], 'cuando' => 'mié'],
    ['grupo' => 'Anteriores', 'tipo' => 'cuenta', 'icono' => '✓', 'color' => 'verde', 'leida' => true, 'titulo' => 'Tu empresa fue aprobada',
     'texto' => 'El administrador revisó tu RFC y tu constancia. Ya puedes publicar vacantes.', 'acciones' => [], 'cuando' => '9 nov'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // base de datos: UPDATE notificacion SET leida = 1 WHERE id_usuario = ?
    foreach ($notificaciones as &$n) $n['leida'] = true;
    unset($n);
}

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
        <button type="submit" class="btn btn-secondary">Marcar todas como leídas</button>
    </form>
</div>

<div class="pill-tabs">
    <?php foreach ($filtros as $k => $t): ?>
        <a href="?rol=<?php echo $rol; ?>&filtro=<?php echo $k; ?>" class="pill-tab <?php echo $filtro === $k ? 'active' : ''; ?>"><?php echo $t; ?></a>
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
                    <strong><?php echo htmlspecialchars($n['titulo']); ?></strong>
                    <div class="muted"><?php echo htmlspecialchars($n['texto']); ?></div>
                    <?php if ($n['acciones']): ?>
                        <div class="row" style="margin-top:8px;">
                            <?php foreach ($n['acciones'] as $i => $a): ?><a href="#" class="btn <?php echo $i ? 'btn-secondary' : 'btn-primary'; ?> btn-sm"><?php echo $a; ?></a><?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="notif-time"><?php echo $n['cuando']; ?></div>
            </div>
        <?php endforeach; ?>
        <?php if ($visibles): ?></div><?php else: ?><div class="card muted" style="text-align:center;">No hay notificaciones con ese filtro.</div><?php endif; ?>
    </div>

    <form class="card" method="post" action="?rol=<?php echo $rol; ?>">
        <h3>Cómo quieres recibirlas</h3>
        <p class="muted" style="margin-bottom:10px;">Elige qué avisos te llegan también por correo</p>
        <?php foreach (($rol === 'alumno'
            ? ['Entrevistas y cambios de estado', 'Vacantes nuevas para mi perfil', 'Resumen semanal', 'Avisos de mi escuela']
            : ['Postulaciones nuevas', 'Confirmaciones de entrevista', 'Vacantes por cerrar', 'Resumen semanal']) as $i => $op): ?>
            <label class="switch-row"><?php echo $op; ?> <input type="checkbox" name="pref[]" value="<?php echo $i; ?>" <?php echo $i !== 2 ? 'checked' : ''; ?>></label>
        <?php endforeach; ?>
        <!-- base de datos: guardar preferencias (entrega final) -->
    </form>
</div>

<?php include 'css/layout_fin.php'; ?>
