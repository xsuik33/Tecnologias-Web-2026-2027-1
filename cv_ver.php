<?php
/* CV visto por la empresa (nuevo). Lo usan "Vista previa" (vista 11) y
   "Ver CV" (vista 17). Permisos:
   - el propio alumno;
   - una empresa a cuya vacante se postuló el alumno;
   - el administrador del centro del alumno o el administrador global. */
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/archivos.php';
$u = requerir_rol();
$id = (int)($_GET['id'] ?? 0);

$a = fila('SELECT a.*, u.correo, cv.*, p.carrera, p.anio_vigencia, p.id_centro, c.nombre AS centro, c.siglas AS siglas_centro,
                  i.siglas AS siglas_institucion, pf.nombre_perfil, es.nombre AS estado
             FROM alumno_egresado a JOIN usuario u USING (id_usuario) JOIN curriculum cv USING (id_egresado)
             JOIN plan_estudios p ON p.id_plan = a.id_plan JOIN centro_educativo c ON c.id_centro = p.id_centro
             JOIN institucion i ON i.id_institucion = c.id_institucion
             LEFT JOIN perfil pf ON pf.id_perfil = cv.id_perfil LEFT JOIN estado es ON es.id_estado = a.id_estado
            WHERE a.id_egresado = ?', [$id]);

$permitido = false;
if ($a) {
    $permitido = match ($u['rol']) {
        'alumno_egresado' => (int)$a['id_usuario'] === (int)$u['id_usuario'],
        'empresa'         => (bool)valor('SELECT 1 FROM postulacion p JOIN vacante v USING (id_vacante) JOIN empresa em USING (id_empresa)
                                          WHERE p.id_egresado = ? AND em.id_usuario = ?', [$id, $u['id_usuario']]),
        'admin_centro'    => (int)valor('SELECT id_centro FROM administrador WHERE id_usuario = ?', [$u['id_usuario']]) === (int)$a['id_centro'],
        'admin_global'    => true,
        default           => false,
    };
}
if (!$permitido) {
    http_response_code(403);
    exit('No tienes permiso para ver este currículum.');
}

// La empresa marca el CV como visto la primera vez que lo abre.
if ($u['rol'] === 'empresa' && isset($_GET['p'])) {
    $post = fila("SELECT p.id_postulacion, p.estatus FROM postulacion p JOIN vacante v USING (id_vacante) JOIN empresa em USING (id_empresa)
                   WHERE p.id_postulacion = ? AND p.id_egresado = ? AND em.id_usuario = ?", [(int)$_GET['p'], $id, $u['id_usuario']]);
    if ($post && $post['estatus'] === 'postulado') {
        consulta("UPDATE postulacion SET estatus = 'cv_visto' WHERE id_postulacion = ?", [$post['id_postulacion']]);
        consulta("INSERT INTO postulacion_historial (id_postulacion, estatus, cambiado_por, comentario) VALUES (?, 'cv_visto', ?, 'La empresa revisó tu CV')",
            [$post['id_postulacion'], $u['id_usuario']]);
    }
}

if (isset($_GET['pdf'])) {
    if ($a['archivo_cv_pdf_url']) enviar_pdf($a['archivo_cv_pdf_url']);
    exit('El alumno no adjuntó PDF.');
}

$exp  = filas('SELECT * FROM experiencia_laboral WHERE id_curriculum = ? ORDER BY actualmente_activo DESC, fecha_inicio DESC', [$a['id_curriculum']]);
$hab  = filas('SELECT h.nombre_habilidad, ch.nivel_dominio, ch.anios_experiencia FROM curriculum_habilidad ch JOIN habilidad h USING (id_habilidad)
                WHERE ch.id_curriculum = ? ORDER BY array_position(ARRAY[\'experto\',\'avanzado\',\'intermedio\',\'basico\']::text[], ch.nivel_dominio), 1', [$a['id_curriculum']]);
$idi  = filas('SELECT i.nombre, ci.nivel_mcer, ci.certificacion_oficial FROM curriculum_idioma ci JOIN idioma i USING (id_idioma) WHERE ci.id_curriculum = ?', [$a['id_curriculum']]);
$cert = filas('SELECT * FROM curriculum_certificacion WHERE id_curriculum = ? ORDER BY fecha_obtencion DESC', [$a['id_curriculum']]);
$nombre = trim($a['nombre'] . ' ' . $a['apellido_paterno'] . ' ' . $a['apellido_materno']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CV · <?php echo e($nombre); ?> — nexo.</title>
    <link rel="stylesheet" href="css/nexo.css">
    <style>
        body { background: var(--fondo); }
        .hoja { max-width: 820px; margin: 28px auto; background: #fff; border: 1px solid var(--borde); border-radius: 10px; padding: 36px 42px; }
        .hoja h2 { font-size: 15px; letter-spacing: .06em; color: var(--marino); border-bottom: 2px solid var(--turquesa, #2A9D9F); padding-bottom: 4px; margin: 22px 0 10px; }
        .fila { display: flex; justify-content: space-between; gap: 12px; font-size: 14px; margin-bottom: 8px; }
        .acciones { max-width: 820px; margin: 18px auto 0; display: flex; gap: 8px; justify-content: flex-end; }
        @media print { .acciones { display: none; } .hoja { border: 0; margin: 0; } body { background: #fff; } }
    </style>
</head>
<body>
<div class="acciones">
    <?php if ($a['archivo_cv_pdf_url']): ?><a class="btn btn-secondary btn-sm" href="cv_ver.php?id=<?php echo $id; ?>&pdf=1" target="_blank">Ver PDF adjunto</a><?php endif; ?>
    <button class="btn btn-primary btn-sm" onclick="window.print()">Imprimir o guardar PDF</button>
</div>
<article class="hoja">
    <div style="display:flex; gap:16px; align-items:center;">
        <div class="avatar-circle" style="width:58px; height:58px; font-size:20px;"><?php echo e(iniciales($a['nombre'], $a['apellido_paterno'])); ?></div>
        <div>
            <h1 style="font-size:24px;"><?php echo e($nombre); ?></h1>
            <div class="help-text"><?php echo e(($a['nombre_perfil'] ?: $a['carrera']) . ' · ' . etiqueta($a['estatus_academico']) . ($a['anio_egreso'] ? ' · egreso ' . $a['anio_egreso'] : '')); ?></div>
            <div class="help-text"><?php echo e(implode(' · ', array_filter([$a['correo'], $a['telefono'], $a['ciudad'], $a['estado']]))); ?></div>
            <div class="help-text">
                <?php if ($a['url_linkedin']): ?><a href="<?php echo e($a['url_linkedin']); ?>" target="_blank" rel="noopener">LinkedIn</a><?php endif; ?>
                <?php if ($a['url_github_portafolio']): ?> · <a href="<?php echo e($a['url_github_portafolio']); ?>" target="_blank" rel="noopener">Portafolio</a><?php endif; ?>
            </div>
        </div>
        <span class="badge-status <?php echo $a['estatus_validacion'] === 'aprobado' ? 'badge-green' : 'badge-amber'; ?>" style="margin-left:auto;">
            <?php echo $a['estatus_validacion'] === 'aprobado' ? '✓ Validado por ' . e($a['siglas_centro']) : 'En revisión'; ?>
        </span>
    </div>

    <?php if ($a['objetivo_profesional']): ?>
        <h2>OBJETIVO PROFESIONAL</h2>
        <p style="font-size:14px;"><?php echo nl2br(e($a['objetivo_profesional'])); ?></p>
    <?php endif; ?>

    <h2>FORMACIÓN</h2>
    <div class="fila"><strong><?php echo e($a['carrera'] . ' · plan ' . $a['anio_vigencia']); ?></strong><span><?php echo e($a['siglas_centro'] . ' · ' . $a['siglas_institucion']); ?></span></div>
    <div class="help-text"><?php echo e($a['centro']); ?> · boleta <?php echo e($a['boleta_matricula']); ?></div>

    <h2>EXPERIENCIA</h2>
    <?php if (!$exp): ?><p class="help-text">Sin experiencia registrada.</p><?php endif; ?>
    <?php foreach ($exp as $x): ?>
        <div class="fila"><strong><?php echo e($x['puesto_rol'] . ' · ' . $x['empresa_organizacion']); ?></strong>
            <span class="help-text"><?php echo e(fecha_corta($x['fecha_inicio']) . ' – ' . ($x['actualmente_activo'] ? 'actual' : fecha_corta($x['fecha_fin']))); ?></span></div>
        <p style="font-size:13px; margin:-4px 0 10px;"><span class="badge-status badge-neutral"><?php echo e(etiqueta($x['tipo_experiencia'])); ?></span> <?php echo e($x['descripcion_logros']); ?></p>
    <?php endforeach; ?>

    <h2>HABILIDADES</h2>
    <div style="display:flex; flex-wrap:wrap; gap:6px;">
        <?php if (!$hab): ?><p class="help-text">Sin habilidades registradas.</p><?php endif; ?>
        <?php foreach ($hab as $h): ?>
            <span class="chip"><?php echo e($h['nombre_habilidad'] . ' · ' . mb_strtolower(etiqueta($h['nivel_dominio'])) . ($h['anios_experiencia'] !== null ? ' · ' . (float)$h['anios_experiencia'] . ' a' : '')); ?></span>
        <?php endforeach; ?>
    </div>

    <h2>IDIOMAS</h2>
    <?php if (!$idi): ?><p class="help-text">Sin idiomas registrados.</p><?php endif; ?>
    <?php foreach ($idi as $i): ?>
        <div class="fila"><span><?php echo e($i['nombre']); ?></span><strong><?php echo e($i['nivel_mcer'] . ($i['certificacion_oficial'] ? ' · ' . $i['certificacion_oficial'] : '')); ?></strong></div>
    <?php endforeach; ?>

    <?php if ($cert): ?>
        <h2>CERTIFICACIONES Y CURSOS</h2>
        <?php foreach ($cert as $c): ?>
            <div class="fila"><span><strong><?php echo e($c['nombre_certificacion']); ?></strong> · <?php echo e($c['entidad_emisora']); ?></span>
                <span class="help-text"><?php echo e(fecha_corta($c['fecha_obtencion'])); ?><?php if ($c['folio_url_credencial']): ?> · <a href="<?php echo e($c['folio_url_credencial']); ?>" target="_blank" rel="noopener">credencial</a><?php endif; ?></span></div>
        <?php endforeach; ?>
    <?php endif; ?>
</article>
</body>
</html>
