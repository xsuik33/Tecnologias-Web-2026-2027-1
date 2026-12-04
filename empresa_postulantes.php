<?php
// Vista 17 · Revisión de postulantes

$filtro = $_GET['estado'] ?? 'todos';
$busca  = trim($_GET['q'] ?? '');
$sel    = (int)($_GET['c'] ?? 1);

// base de datos (entrega final): postulantes de la vacante ordenados por compatibilidad
// SELECT p.id_postulacion, a.nombre, a.apellido_paterno, c.siglas, p.compatibilidad, p.estatus
// FROM postulacion p JOIN alumno_egresado a USING (id_egresado) ... WHERE p.id_vacante = ? ORDER BY p.compatibilidad DESC
$vacante = ['titulo' => 'Frontend Jr.', 'total' => 18];
$candidatos = [
    1 => ['ini' => 'VM', 'nombre' => 'Valeria Mendoza', 'sub' => 'Estudiante · 7.º sem.', 'escuela' => 'ESCOM · IPN', 'compat' => 94, 'estado' => 'entrevista'],
    2 => ['ini' => 'EC', 'nombre' => 'Emilio Castro',   'sub' => 'Egresado 2025',         'escuela' => 'FI · UNAM',   'compat' => 89, 'estado' => 'nuevo'],
    3 => ['ini' => 'AR', 'nombre' => 'Andrea Rojas',    'sub' => 'Estudiante · 9.º sem.', 'escuela' => 'FI · UNAM',   'compat' => 85, 'estado' => 'cv_visto'],
    4 => ['ini' => 'MG', 'nombre' => 'Mauricio García', 'sub' => 'Estudiante · 8.º sem.', 'escuela' => 'ESCOM · IPN', 'compat' => 81, 'estado' => 'nuevo'],
    5 => ['ini' => 'PL', 'nombre' => 'Paola Luna',      'sub' => 'Egresada 2024',         'escuela' => 'ESCOM · IPN', 'compat' => 74, 'estado' => 'cv_visto'],
    6 => ['ini' => 'IS', 'nombre' => 'Iván Solís',      'sub' => 'Estudiante · 6.º sem.', 'escuela' => 'FI · UNAM',   'compat' => 62, 'estado' => 'no_seleccionado'],
];
$estados = [
    'nuevo'           => ['badge-blue', 'Nuevo'],
    'cv_visto'        => ['badge-neutral', 'CV visto'],
    'entrevista'      => ['badge-amber', 'Entrevista'],
    'seleccionado'    => ['badge-green', 'Seleccionado'],
    'no_seleccionado' => ['badge-neutral', 'No seleccionado'],
];

// Requisitos del candidato seleccionado frente a la vacante
$detalle = [
    ['React ★', 'Avanzado', 's'], ['JavaScript ★', 'Avanzado', 's'], ['HTML, CSS, Git, equipo', 'cumple', 's'], ['Inglés B2', 'B1', 'm'],
];

$lista = array_filter($candidatos, function ($c) use ($filtro, $busca) {
    if ($filtro === 'nuevo' && $c['estado'] !== 'nuevo') return false;
    if ($filtro === 'cv_visto' && $c['estado'] !== 'cv_visto') return false;
    if ($filtro === 'entrevista' && $c['estado'] !== 'entrevista') return false;
    if ($filtro === 'finalizados' && !in_array($c['estado'], ['seleccionado', 'no_seleccionado'])) return false;
    if ($busca !== '' && stripos($c['nombre'] . ' ' . $c['escuela'], $busca) === false) return false;
    return true;
});
$c = $candidatos[$sel] ?? reset($candidatos);

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // base de datos (entrega final): UPDATE postulacion SET estatus = ?; INSERT INTO entrevista ...;
    // INSERT INTO notificacion (avisar al alumno)
    $mensaje = 'Cambios guardados. Se notificó a ' . $c['nombre'] . '.';
}

$titulo_pagina = 'Revisión de postulantes';
$breadcrumb_actual = 'Reclutamiento / <span>Postulantes</span>';
$menu_activo = 'postulantes';

include 'css/layout_empresa_inicio.php';
?>

<div class="view-header">
    <div>
        <div class="eyebrow"><?php echo htmlspecialchars($vacante['titulo']); ?> · <?php echo $vacante['total']; ?> POSTULANTES</div>
        <h1>Revisión de postulantes</h1>
        <p class="view-subtitle">Ordenados por compatibilidad. Al abrir un CV, el alumno ve que su estado cambió a “CV visto”.</p>
    </div>
    <form class="header-actions" method="get">
        <select name="vacante" class="form-control" style="width:220px;" onchange="this.form.submit()">
            <option>Vacante: Frontend Jr.</option>
            <option>Vacante: QA Tester Jr.</option>
            <option>Vacante: Desarrollador/a Backend</option>
        </select>
    </form>
</div>

<?php if ($mensaje): ?><div class="callout callout-verde" style="margin-bottom:16px;">✓ <?php echo htmlspecialchars($mensaje); ?></div><?php endif; ?>

<div class="row-between" style="margin-bottom:16px;">
    <div class="pill-tabs" style="margin:0;">
        <?php foreach (['todos' => 'Todos · 18', 'nuevo' => 'Nuevos · 7', 'cv_visto' => 'CV visto · 6', 'entrevista' => 'Entrevista · 3', 'finalizados' => 'Finalizados · 2'] as $k => $t): ?>
            <a href="?estado=<?php echo $k; ?>" class="pill-tab <?php echo $filtro === $k ? 'active' : ''; ?>"><?php echo $t; ?></a>
        <?php endforeach; ?>
    </div>
    <form method="get"><input type="hidden" name="estado" value="<?php echo htmlspecialchars($filtro); ?>"><input type="text" name="q" class="form-control" style="width:240px;" placeholder="Buscar por nombre o escuela" value="<?php echo htmlspecialchars($busca); ?>"></form>
</div>

<div class="grid-master-detail">
    <div class="card" style="padding:0;">
        <table class="nexo-table">
            <thead><tr><th>#</th><th>Candidato</th><th>Escuela</th><th>Compat.</th><th>Estado</th></tr></thead>
            <tbody>
            <?php $pos = 0; foreach ($lista as $id => $p): $pos++; ?>
                <tr class="<?php echo $id === $sel ? 'selected-row' : ''; ?>" style="cursor:pointer;" onclick="location.href='?estado=<?php echo urlencode($filtro); ?>&c=<?php echo $id; ?>'">
                    <td><?php echo $pos; ?></td>
                    <td><div class="cand"><div class="avatar-circle"><?php echo $p['ini']; ?></div><div><strong><?php echo htmlspecialchars($p['nombre']); ?></strong><div class="muted"><?php echo htmlspecialchars($p['sub']); ?></div></div></div></td>
                    <td><?php echo htmlspecialchars($p['escuela']); ?></td>
                    <td>
                        <strong><?php echo $p['compat']; ?>%</strong>
                        <div class="progress-track" style="width:70px;"><div class="progress-fill" style="width:<?php echo $p['compat']; ?>%"></div></div>
                    </td>
                    <td><span class="badge-status <?php echo $estados[$p['estado']][0]; ?>"><?php echo $estados[$p['estado']][1]; ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$lista): ?><tr><td colspan="5" class="muted" style="text-align:center;">No hay candidatos con ese filtro.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <form class="card" method="post">
        <div class="row-between">
            <div class="cand">
                <div class="avatar-circle" style="width:44px;height:44px;"><?php echo $c['ini']; ?></div>
                <div><strong><?php echo htmlspecialchars($c['nombre']); ?></strong><div class="muted">ISC 2020 · <?php echo htmlspecialchars($c['escuela']); ?> · Desarrollador de software</div></div>
            </div>
            <div class="compat-box"><div class="compat-label">compatible</div><div class="compat-num"><?php echo $c['compat']; ?>%</div></div>
        </div>
        <span class="badge-status badge-green" style="margin:10px 0;">Validada por <?php echo htmlspecialchars(explode(' · ', $c['escuela'])[0]); ?></span>

        <?php foreach ($detalle as $d): ?>
            <div class="req-line"><span><span class="<?php echo $d[2]; ?>"><?php echo $d[2] === 's' ? '✓' : '½'; ?></span> <?php echo $d[0]; ?></span><span class="muted"><?php echo $d[1]; ?></span></div>
        <?php endforeach; ?>

        <div class="row" style="margin:14px 0;">
            <a href="#" class="btn btn-secondary btn-sm">Ver CV completo</a>
            <a href="#" class="btn btn-secondary btn-sm">PDF ⇩</a>
            <a href="#" class="btn btn-secondary btn-sm">LinkedIn ↗</a>
        </div>

        <div class="form-group">
            <label>Estado del proceso</label>
            <select name="estado" class="form-control" id="sel-estado">
                <?php foreach ($estados as $k => $e): ?><option value="<?php echo $k; ?>" <?php echo $c['estado'] === $k ? 'selected' : ''; ?>><?php echo $e[1]; ?></option><?php endforeach; ?>
            </select>
        </div>
        <div id="bloque-entrevista" style="<?php echo $c['estado'] === 'entrevista' ? '' : 'display:none;'; ?>">
            <div class="form-grid-2">
                <div class="form-group"><label>Fecha y hora</label><input type="datetime-local" name="fecha" class="form-control" value="2026-11-24T10:00"></div>
                <div class="form-group"><label>Modalidad</label><select name="modalidad" class="form-control"><option>En línea</option><option>Presencial</option></select></div>
                <div class="form-group full"><label>Lugar o enlace</label><input type="text" name="lugar" class="form-control" value="meet.google.com/abc-defg-hij"></div>
            </div>
        </div>
        <div class="form-group">
            <label>Retroalimentación para el candidato</label>
            <textarea name="retro" class="form-control">Nos gustó tu proyecto de asistencia. En la entrevista revisaremos un ejercicio corto de React.</textarea>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Guardar y notificar</button>
    </form>
</div>

<script>
// Mostrar los datos de la entrevista solo cuando se elige ese estado
document.getElementById('sel-estado').addEventListener('change', function () {
    document.getElementById('bloque-entrevista').style.display = this.value === 'entrevista' ? '' : 'none';
});
</script>

<?php include 'css/layout_fin.php'; ?>
