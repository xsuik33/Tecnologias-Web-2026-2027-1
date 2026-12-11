<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/archivos.php';
requerir_rol('alumno_egresado');
$al = alumno_actual();

$tab = $_GET['tab'] ?? 'datos';
if (!in_array($tab, ['datos', 'experiencia', 'idiomas'])) {
    $tab = 'datos';
}

// todo alumno debe tener CV; si no hay, se crea
$idCv = (int)($al['id_curriculum'] ?: valor("INSERT INTO curriculum (id_egresado, estatus_academico) VALUES (?, 'estudiante') RETURNING id_curriculum", [$al['id_egresado']]));
$volver = "alumno_cv.php?tab=$tab";

$NIVELES   = ['basico' => 'Básico', 'intermedio' => 'Intermedio', 'avanzado' => 'Avanzado', 'experto' => 'Experto'];
$MCER      = ['A1' => 'A1', 'A2' => 'A2', 'B1' => 'B1', 'B2' => 'B2', 'C1' => 'C1', 'C2' => 'C2', 'nativo' => 'Nativo'];
$TIPOS_EXP = ['empleo' => 'Empleo', 'practicas' => 'Prácticas', 'servicio_social' => 'Servicio social', 'freelance' => 'Freelance', 'proyecto' => 'Proyecto'];
$ESTATUS   = ['estudiante' => 'Estudiante', 'pasante' => 'Pasante', 'titulado' => 'Titulado'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $accion = $_POST['accion'] ?? 'guardar';
    $txt = fn($k, $max = 200) => mb_substr(limpiar($_POST[$k] ?? ''), 0, $max) ?: null;
    $errores = [];
    // largo máximo de cada campo del CV (igual que en la base)
    $LARGOS = ['puesto' => 100, 'organizacion' => 120, 'ubicacion_exp' => 80, 'logros' => 1000, 'certificacion' => 100,
               'nombre_cert' => 120, 'emisor' => 100, 'url_cert' => 300, 'linkedin' => 150, 'github' => 200];
    foreach ($LARGOS as $k => $max) {
        if (isset($_POST[$k]) && mb_strlen(limpiar($_POST[$k])) > $max) $errores[] = "Uno de los campos pasa de $max caracteres; acórtalo.";
    }
    if ($errores) $accion = 'nada';   // si algo se pasa del límite no se guarda nada

    switch ($accion) {
        case 'guardar':
            if ($tab === 'datos') {
                $perfil = (int)($_POST['perfil'] ?? 0);
                if (!valor('SELECT 1 FROM perfil WHERE id_perfil = ? AND id_plan = ?', [$perfil, $al['id_plan']])) $perfil = null;
                $estatus = isset($ESTATUS[$_POST['estatus'] ?? '']) ? $_POST['estatus'] : 'estudiante';
                $tel = (preg_match('/^[0-9 ()+-]*$/', limpiar($_POST['telefono'] ?? '')) ? preg_replace('/\D/', '', limpiar($_POST['telefono'] ?? '')) : 'x');
                if ($tel !== '' && strlen($tel) !== 10) $errores[] = 'El teléfono debe tener 10 dígitos.';
                $anio = trim((string)($_POST['anio_egreso'] ?? ''));
                if ($anio !== '' && (!ctype_digit($anio) || (int)$anio < 1950 || (int)$anio > (int)date('Y') + 6))
                    $errores[] = 'El año de egreso va de 1950 a ' . ((int)date('Y') + 6) . '.';
                if (mb_strlen(limpiar($_POST['objetivo'] ?? '')) > 500) $errores[] = 'El objetivo profesional admite hasta 500 caracteres.';
                if (mb_strlen(limpiar($_POST['ubicacion'] ?? '')) > 80) $errores[] = 'La ubicación admite hasta 80 caracteres.';
                foreach (['linkedin', 'github'] as $k) {
                    if (($u = $txt($k)) && !filter_var($u, FILTER_VALIDATE_URL)) $errores[] = 'El enlace de ' . ($k === 'linkedin' ? 'LinkedIn' : 'GitHub o portafolio') . ' debe empezar con https://';
                }
                if (!$errores) {
                    consulta('UPDATE alumno_egresado SET telefono = ?, ciudad = ? WHERE id_egresado = ?',
                        [$tel ?: null, $txt('ubicacion', 80), $al['id_egresado']]);
                    consulta('UPDATE curriculum SET estatus_academico = ?, id_perfil = ?, objetivo_profesional = ?,
                                     url_linkedin = ?, url_github_portafolio = ?, anio_egreso = ? WHERE id_curriculum = ?',
                        [$estatus, $perfil, $txt('objetivo', 500), $txt('linkedin', 150), $txt('github', 200),
                         ((int)($_POST['anio_egreso'] ?? 0)) ?: null, $idCv]);
                }
            }
            if (!$errores) {
                consulta('UPDATE curriculum SET visibilidad_cv = ? WHERE id_curriculum = ?',
                    [isset($_POST['cv_visible']) ? 'true' : 'false', $idCv]);
                if (!empty($_FILES['cv_pdf']['name'])) {
                    if ($err = validar_pdf($_FILES['cv_pdf'])) {
                        $errores[] = $err;
                    } else {
                        consulta('UPDATE curriculum SET archivo_cv_pdf_url = ?, nombre_archivo_original = ? WHERE id_curriculum = ?',
                            [guardar_pdf($_FILES['cv_pdf'], 'cv_' . $al['id_egresado']), mb_substr($_FILES['cv_pdf']['name'], 0, 150), $idCv]);
                    }
                }
            }
            break;

        case 'agregar_exp':
            $ini = $_POST['fecha_inicio'] ?? '';
            $fin = !empty($_POST['actual']) ? null : (($_POST['fecha_fin'] ?? '') ?: null);
            if (!isset($TIPOS_EXP[$_POST['tipo'] ?? '']) || !$txt('puesto') || !$txt('organizacion') || !$ini) $errores[] = 'Llena tipo, puesto, organización y fecha de inicio.';
            elseif (!fecha_valida($ini, 1970, 0) || ($fin && !fecha_valida($fin, 1970, 0))) $errores[] = 'Las fechas de la experiencia deben estar entre 1970 y hoy.';
            elseif ($fin && $fin < $ini) $errores[] = 'La fecha de fin no puede ser anterior al inicio.';
            else consulta('INSERT INTO experiencia_laboral (id_curriculum, tipo_experiencia, puesto_rol, empresa_organizacion, ubicacion,
                                  fecha_inicio, fecha_fin, actualmente_activo, descripcion_logros) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$idCv, $_POST['tipo'], $txt('puesto', 100), $txt('organizacion', 120), $txt('ubicacion_exp', 80), $ini, $fin,
                 $fin ? 'false' : 'true', $txt('logros', 1000)]);
            break;

        case 'borrar_exp':
            consulta('DELETE FROM experiencia_laboral WHERE id_experiencia = ? AND id_curriculum = ?', [(int)$_POST['id'], $idCv]);
            break;

        case 'agregar_hab':
            if (!isset($NIVELES[$_POST['nivel'] ?? '']) || !(int)($_POST['id_habilidad'] ?? 0)) $errores[] = 'Elige la habilidad y su nivel.';
            else consulta('INSERT INTO curriculum_habilidad (id_curriculum, id_habilidad, nivel_dominio, anios_experiencia) VALUES (?, ?, ?, ?)
                           ON DUPLICATE KEY UPDATE nivel_dominio = VALUES(nivel_dominio), anios_experiencia = VALUES(anios_experiencia)',
                [$idCv, (int)$_POST['id_habilidad'], $_POST['nivel'], ($_POST['anios'] ?? '') !== '' ? min(50, max(0, (float)$_POST['anios'])) : null]);
            break;

        case 'borrar_hab':
            consulta('DELETE FROM curriculum_habilidad WHERE id_curriculum = ? AND id_habilidad = ?', [$idCv, (int)$_POST['id']]);
            break;

        case 'agregar_idi':
            if (!isset($MCER[$_POST['nivel_mcer'] ?? '']) || !(int)($_POST['id_idioma'] ?? 0)) $errores[] = 'Elige el idioma y su nivel.';
            else consulta('INSERT INTO curriculum_idioma (id_curriculum, id_idioma, nivel_mcer, certificacion_oficial) VALUES (?, ?, ?, ?)
                           ON DUPLICATE KEY UPDATE nivel_mcer = VALUES(nivel_mcer), certificacion_oficial = VALUES(certificacion_oficial)',
                [$idCv, (int)$_POST['id_idioma'], $_POST['nivel_mcer'], $txt('certificacion', 100)]);
            break;

        case 'borrar_idi':
            consulta('DELETE FROM curriculum_idioma WHERE id_idioma_cv = ? AND id_curriculum = ?', [(int)$_POST['id'], $idCv]);
            break;

        case 'agregar_cert':
            $ob = $_POST['fecha_obtencion'] ?? ''; $ex = ($_POST['fecha_expiracion'] ?? '') ?: null;
            if (!$txt('nombre_cert') || !$txt('emisor') || !$ob) $errores[] = 'Llena nombre, entidad emisora y fecha de obtención.';
            elseif (!fecha_valida($ob, 1970, 0)) $errores[] = 'La fecha de obtención debe estar entre 1970 y hoy.';
            elseif ($ex && !fecha_valida($ex, 1970, 30)) $errores[] = 'La fecha de vencimiento no es válida (máximo 30 años a futuro).';
            elseif ($ex && $ex < $ob) $errores[] = 'La fecha de expiración no puede ser anterior a la de obtención.';
            elseif (($u = $txt('url_cert', 300)) && !filter_var($u, FILTER_VALIDATE_URL)) $errores[] = 'La URL de la credencial no es válida.';
            else consulta('INSERT INTO curriculum_certificacion (id_curriculum, nombre_certificacion, entidad_emisora, fecha_obtencion, fecha_expiracion, folio_url_credencial)
                           VALUES (?, ?, ?, ?, ?, ?)', [$idCv, $txt('nombre_cert', 120), $txt('emisor', 100), $ob, $ex, $txt('url_cert', 300)]);
            break;

        case 'borrar_cert':
            consulta('DELETE FROM curriculum_certificacion WHERE id_certificacion = ? AND id_curriculum = ?', [(int)$_POST['id'], $idCv]);
            break;
    }

    if ($errores) {
        foreach ($errores as $er) flash('error', $er);
    } else {
        consulta('UPDATE curriculum SET fecha_actualizacion = now() WHERE id_curriculum = ?', [$idCv]);
        flash('ok', '✓ Cambios guardados correctamente.');
    }
    redirigir($volver);   // redirigimos para que al recargar no se repita lo que hizo
}

$al = fila('SELECT a.*, cv.*, p.carrera, p.anio_vigencia, c.nombre AS centro, i.nombre AS institucion
              FROM alumno_egresado a JOIN curriculum cv USING (id_egresado)
              JOIN plan_estudios p ON p.id_plan = a.id_plan JOIN centro_educativo c ON c.id_centro = p.id_centro
              JOIN institucion i ON i.id_institucion = c.id_institucion
             WHERE a.id_egresado = ?', [$al['id_egresado']]) + $al;

$experiencias = array_map(fn($x) => [
    'id'           => $x['id_experiencia'],
    'icono'        => mb_strtoupper(mb_substr($x['empresa_organizacion'], 0, 1)),
    'puesto'       => $x['puesto_rol'],
    'tipo'         => etiqueta($x['tipo_experiencia']),
    'organizacion' => $x['empresa_organizacion'] . ($x['ubicacion'] ? ' · ' . $x['ubicacion'] : ''),
    'periodo'      => fecha_corta($x['fecha_inicio']) . ' – ' . ($x['actualmente_activo'] ? 'actual' : fecha_corta($x['fecha_fin'])),
    'descripcion'  => $x['descripcion_logros'],
], filas('SELECT * FROM experiencia_laboral WHERE id_curriculum = ? ORDER BY actualmente_activo DESC, fecha_inicio DESC', [$idCv]));

$habilidades_cv = array_map(fn($h) => [
    'id'        => $h['id_habilidad'],
    'nombre'    => $h['nombre_habilidad'],
    'categoria' => etiqueta($h['categoria']),
    'nivel'     => etiqueta($h['nivel_dominio']),
    'nivel_num' => array_search($h['nivel_dominio'], array_keys($NIVELES)) + 1,
    'anios'     => $h['anios_experiencia'] !== null ? (float)$h['anios_experiencia'] . ' años' : '—',
], filas('SELECT ch.*, h.nombre_habilidad, h.categoria FROM curriculum_habilidad ch JOIN habilidad h USING (id_habilidad)
           WHERE ch.id_curriculum = ? ORDER BY h.nombre_habilidad', [$idCv]));

$idiomas_cv = array_map(fn($i) => [
    'id' => $i['id_idioma_cv'], 'idioma' => $i['nombre'], 'nivel' => $MCER[$i['nivel_mcer']], 'certificacion' => $i['certificacion_oficial'] ?: '—',
], filas('SELECT ci.*, i.nombre FROM curriculum_idioma ci JOIN idioma i USING (id_idioma) WHERE ci.id_curriculum = ? ORDER BY i.nombre', [$idCv]));

$certificaciones_cv = array_map(fn($c) => [
    'id' => $c['id_certificacion'], 'siglas' => siglas_empresa($c['entidad_emisora']), 'nombre' => $c['nombre_certificacion'],
    'emisor' => $c['entidad_emisora'] . ' · ' . fecha_corta($c['fecha_obtencion']) . ($c['fecha_expiracion'] ? ' – vence ' . fecha_corta($c['fecha_expiracion']) : ''),
    'url_credencial' => $c['folio_url_credencial'],
], filas('SELECT * FROM curriculum_certificacion WHERE id_curriculum = ? ORDER BY fecha_obtencion DESC', [$idCv]));

$catalogo_hab = filas('SELECT id_habilidad, nombre_habilidad FROM habilidad
                        WHERE id_habilidad NOT IN (SELECT id_habilidad FROM curriculum_habilidad WHERE id_curriculum = ?)
                        ORDER BY nombre_habilidad', [$idCv]);
$catalogo_idi = filas('SELECT id_idioma, nombre FROM idioma ORDER BY nombre');
$perfiles = array_column(filas('SELECT id_perfil, nombre_perfil FROM perfil WHERE id_plan = ? ORDER BY nombre_perfil', [$al['id_plan']]), 'nombre_perfil', 'id_perfil');

$sugerencia = fila("SELECT i.nombre, ri.nivel_minimo, count(*) AS n FROM requisito_idioma ri JOIN idioma i USING (id_idioma)
                      JOIN vacante v USING (id_vacante) JOIN vacante_centro vc USING (id_vacante)
                     WHERE v.estatus = 'publicada' AND vc.id_centro = ? GROUP BY 1, 2 ORDER BY n DESC LIMIT 1", [$al['id_centro']]);

$secciones = [$al['telefono'] && $al['id_perfil'] && $al['objetivo_profesional'], (bool)$experiencias, (bool)$habilidades_cv, (bool)$idiomas_cv, (bool)$certificaciones_cv];

$alumno = [
    'iniciales'       => iniciales($al['nombre'], $al['apellido_paterno']),
    'nombre_completo' => trim($al['nombre'] . ' ' . $al['apellido_paterno'] . ' ' . $al['apellido_materno']),
    'telefono'        => $al['telefono'],
    'boleta'          => $al['boleta_matricula'],
    'ubicacion'       => $al['ciudad'],
    'centro'          => $al['centro'],
    'institucion'     => $al['institucion'],
    'plan'            => $al['carrera'] . ' · plan ' . $al['anio_vigencia'],
    'estatus'         => $al['estatus_academico'],
    'perfil'          => $al['id_perfil'],
    'anio_egreso'     => $al['anio_egreso'],
    'objetivo'        => $al['objetivo_profesional'],
    'linkedin'        => $al['url_linkedin'],
    'github'          => $al['url_github_portafolio'],
    'cv_porcentaje'   => round(count(array_filter($secciones)) * 100 / 5),
    'cv_actualizado'  => 'Actualizado ' . hace($al['fecha_actualizacion']),
    'cv_visible'      => $al['visibilidad_cv'],
    'pdf'             => $al['nombre_archivo_original'],
    'validado'        => $al['estatus_validacion'] === 'aprobado',
];

$titulo_pagina = 'Mi currículum';
$breadcrumb_actual = 'Mi espacio / <span>Mi currículum</span>';
$menu_activo = 'cv';

include 'css/layout_inicio.php';
?>

<div class="view-header">
    <div>
        <div class="eyebrow">CURRÍCULUM HÍBRIDO</div>
        <h1>Mi currículum</h1>
        <p class="view-subtitle">Lo que captures aquí es lo que se usa para calcular tu compatibilidad con cada vacante.</p>
    </div>
    <div class="header-actions">
        <a href="cv_ver.php?id=<?php echo (int)$al['id_egresado']; ?>" target="_blank" class="btn btn-secondary">Vista previa</a>
        <button type="submit" form="form-cv" class="btn btn-primary">Guardar cambios</button>
    </div>
</div>

<!-- truco: los campos de "+ Agregar" y "Quitar" usan form="..." para apuntar a estos formularios (no se pueden anidar forms) -->
<?php foreach (['f-exp' => 'agregar_exp', 'f-hab' => 'agregar_hab', 'f-idi' => 'agregar_idi', 'f-cert' => 'agregar_cert'] as $fid => $acc): ?>
    <form id="<?php echo $fid; ?>" method="post" action="<?php echo e($volver); ?>"><?php echo csrf_campo(); ?><input type="hidden" name="accion" value="<?php echo $acc; ?>"></form>
<?php endforeach; ?>
<form id="f-borrar" method="post" action="<?php echo e($volver); ?>" onsubmit="return confirm('¿Quitar este elemento de tu CV?');"><?php echo csrf_campo(); ?><input type="hidden" name="id" id="borrar-id"></form>

<nav class="tabs-bar">
    <a href="alumno_cv.php?tab=datos" class="tab-link <?php echo ($tab === 'datos') ? 'active' : ''; ?>">
        Datos personales y académicos
    </a>
    <a href="alumno_cv.php?tab=experiencia" class="tab-link <?php echo ($tab === 'experiencia') ? 'active' : ''; ?>">
        Experiencia y habilidades
    </a>
    <a href="alumno_cv.php?tab=idiomas" class="tab-link <?php echo ($tab === 'idiomas') ? 'active' : ''; ?>">
        Idiomas y certificaciones
    </a>
</nav>

<div class="grid-2-1">
    <div>
        <form id="form-cv" method="post" action="alumno_cv.php?tab=<?php echo htmlspecialchars($tab); ?>" enctype="multipart/form-data">
        <?php echo csrf_campo(); ?>
        <input type="hidden" name="accion" value="guardar">
        <?php if ($tab === 'datos'): ?>
            <div class="card">
                <div class="card-title-row">
                    <div>
                        <h2>Datos personales</h2>
                        <p class="help-text">Los datos validados por tu escuela no se pueden editar aquí.</p>
                    </div>
                    <?php if ($alumno['validado']): ?>
                        <span class="badge-status badge-green">✓ Validado por escuela</span>
                    <?php else: ?>
                        <span class="badge-status badge-amber">En revisión por la escuela</span>
                    <?php endif; ?>
                </div>

                <div style="display:flex; align-items:center; gap:14px; margin-bottom:18px;">
                    <div class="avatar-circle" style="width:52px; height:52px; font-size:18px;">
                        <?php echo htmlspecialchars($alumno['iniciales'] ?: 'AL'); ?>
                    </div>
                    <span class="help-text">Tus iniciales se muestran a las empresas</span>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Nombre completo</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($alumno['nombre_completo']); ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label>Teléfono</label>
                        <input type="tel" name="telefono" class="form-control" maxlength="14" placeholder="10 dígitos" value="<?php echo htmlspecialchars($alumno['telefono'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Boleta</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($alumno['boleta']); ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label>Ciudad y estado</label>
                        <input type="text" name="ubicacion" class="form-control" maxlength="80" placeholder="Ej. Tlalpan, CDMX" value="<?php echo htmlspecialchars($alumno['ubicacion'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-title-row">
                    <h2>Formación</h2>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Institución y centro</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars(trim($alumno['centro'] . ' · ' . $alumno['institucion'], ' ·')); ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label>Plan de estudios</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($alumno['plan']); ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label>Estatus académico <span class="req">*</span></label>
                        <select name="estatus" class="form-control">
                            <?php echo opciones($ESTATUS, $alumno['estatus']); ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Perfil de egreso <span class="req">*</span></label>
                        <select name="perfil" class="form-control">
                            <option value="">Seleccionar perfil...</option>
                            <?php echo opciones($perfiles, $alumno['perfil']); ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Año de egreso</label>
                        <input type="number" name="anio_egreso" min="1950" max="<?php echo (int)date('Y') + 6; ?>" class="form-control" placeholder="2027" value="<?php echo e((string)$alumno['anio_egreso']); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Objetivo profesional</label>
                    <textarea name="objetivo" rows="2" maxlength="500" class="form-control"><?php echo htmlspecialchars($alumno['objetivo'] ?? ''); ?></textarea>
                    <div class="help-text">Máximo 500 caracteres</div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>LinkedIn</label>
                        <input type="url" name="linkedin" class="form-control" placeholder="https://www.linkedin.com/in/tu-perfil" value="<?php echo htmlspecialchars($alumno['linkedin'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>GitHub o portafolio</label>
                        <input type="url" name="github" class="form-control" placeholder="https://github.com/usuario" value="<?php echo htmlspecialchars($alumno['github'] ?? ''); ?>">
                    </div>
                </div>
            </div>

        <?php elseif ($tab === 'experiencia'): ?>
            <div class="card">
                <div class="card-title-row">
                    <h2>Experiencia</h2>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="alternar('nueva-exp')">+ Agregar</button>
                </div>
                <div id="nueva-exp" hidden style="background:var(--fondo); border:1px solid var(--borde); border-radius:6px; padding:14px; margin-bottom:12px;">
                    <div class="form-grid-2">
                        <div class="form-group"><label>Tipo <span class="req">*</span></label>
                            <select name="tipo" form="f-exp" class="form-control"><?php echo opciones($TIPOS_EXP); ?></select></div>
                        <div class="form-group"><label>Puesto o rol <span class="req">*</span></label>
                            <input name="puesto" form="f-exp" maxlength="100" class="form-control" placeholder="Desarrollador web"></div>
                        <div class="form-group"><label>Empresa u organización <span class="req">*</span></label>
                            <input name="organizacion" form="f-exp" maxlength="120" class="form-control"></div>
                        <div class="form-group"><label>Ubicación</label>
                            <input name="ubicacion_exp" form="f-exp" maxlength="80" class="form-control" placeholder="CDMX o remoto"></div>
                        <div class="form-group"><label>Inicio <span class="req">*</span></label>
                            <input type="date" name="fecha_inicio" form="f-exp" class="form-control" min="1970-01-01" max="<?php echo date('Y-m-d'); ?>"></div>
                        <div class="form-group"><label>Fin</label>
                            <input type="date" name="fecha_fin" form="f-exp" class="form-control" min="1970-01-01" max="<?php echo date('Y-m-d'); ?>">
                            <label style="font-weight:400; display:flex; gap:6px; margin-top:6px;"><input type="checkbox" name="actual" value="1" form="f-exp"> Actualmente aquí</label></div>
                    </div>
                    <div class="form-group"><label>Logros</label>
                        <textarea name="logros" form="f-exp" rows="2" maxlength="1000" class="form-control"></textarea></div>
                    <button type="submit" form="f-exp" class="btn btn-primary btn-sm">Agregar experiencia</button>
                </div>

                <?php if (empty($experiencias)): ?>
                    <p class="help-text">Aún no registras experiencia. Cuenta también prácticas, servicio social y proyectos escolares.</p>
                <?php else: ?>
                    <?php foreach ($experiencias as $exp): ?>
                    <div style="display:flex; justify-content:space-between; gap:14px; padding:14px 0; border-bottom:1px solid var(--borde);">
                        <div style="display:flex; gap:12px;">
                            <div class="company-logo"><?php echo htmlspecialchars($exp['icono'] ?? 'E'); ?></div>
                            <div>
                                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                    <strong><?php echo htmlspecialchars($exp['puesto']); ?></strong>
                                    <span class="badge-status badge-neutral"><?php echo htmlspecialchars($exp['tipo']); ?></span>
                                </div>
                                <div class="help-text"><?php echo htmlspecialchars($exp['organizacion'] . ' · ' . $exp['periodo']); ?></div>
                                <p style="font-size:14px; margin-top:6px;"><?php echo e($exp['descripcion']); ?></p>
                            </div>
                        </div>
                        <div>
                            <button type="submit" form="f-borrar" name="accion" value="borrar_exp" onclick="document.getElementById('borrar-id').value=<?php echo (int)$exp['id']; ?>" style="border:0; background:none; font-size:13px; font-weight:600; color:var(--texto-sec); cursor:pointer;">Quitar</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-title-row">
                    <h2>Habilidades</h2>
                    <span class="help-text">del catálogo común · <?php echo count($habilidades_cv); ?></span>
                </div>

                <table class="nexo-table">
                    <thead>
                        <tr>
                            <th>Habilidad</th>
                            <th>Nivel</th>
                            <th>Años</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($habilidades_cv)): ?>
                            <tr>
                                <td colspan="4" class="help-text">Aún no agregas habilidades. Son lo que más pesa en tu compatibilidad.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($habilidades_cv as $hab): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($hab['nombre']); ?></strong>
                                    <span class="badge-status badge-neutral" style="margin-left:6px;"><?php echo htmlspecialchars($hab['categoria']); ?></span>
                                </td>
                                <td>
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <div style="display:flex; gap:3px;">
                                            <?php for ($i = 1; $i <= 4; $i++): ?>
                                                <span style="width:14px; height:5px; border-radius:2px; background:<?php echo ($i <= ($hab['nivel_num'] ?? 0)) ? 'var(--marino)' : 'var(--borde)'; ?>;"></span>
                                            <?php endfor; ?>
                                        </div>
                                        <span style="font-size:13px;"><?php echo htmlspecialchars($hab['nivel']); ?></span>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($hab['anios']); ?></td>
                                <td><button type="submit" form="f-borrar" name="accion" value="borrar_hab" title="Quitar" onclick="document.getElementById('borrar-id').value=<?php echo (int)$hab['id']; ?>" style="border:0; background:none; color:var(--texto-sec); cursor:pointer; font-size:16px;">×</button></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div style="display:flex; gap:10px; margin-top:16px;">
                    <select name="id_habilidad" form="f-hab" class="form-control" required>
                        <option value="">Agregar habilidad del catálogo...</option>
                        <?php foreach ($catalogo_hab as $h): ?><option value="<?php echo $h['id_habilidad']; ?>"><?php echo e($h['nombre_habilidad']); ?></option><?php endforeach; ?>
                    </select>
                    <select name="nivel" form="f-hab" class="form-control" style="max-width:140px;"><?php echo opciones($NIVELES, 'intermedio'); ?></select>
                    <input type="number" name="anios" form="f-hab" min="0" max="50" step="0.5" class="form-control" placeholder="Años" style="max-width:90px;">
                    <button type="submit" form="f-hab" class="btn btn-secondary">+ Agregar</button>
                </div>
            </div>

        <?php else: ?>
            <div class="card">
                <div class="card-title-row">
                    <h2>Idiomas</h2>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="alternar('nuevo-idi')">+ Agregar</button>
                </div>
                <div id="nuevo-idi" hidden style="gap:10px; margin-bottom:12px;">
                    <select name="id_idioma" form="f-idi" class="form-control" required>
                        <option value="">Idioma...</option>
                        <?php foreach ($catalogo_idi as $i): ?><option value="<?php echo $i['id_idioma']; ?>"><?php echo e($i['nombre']); ?></option><?php endforeach; ?>
                    </select>
                    <select name="nivel_mcer" form="f-idi" class="form-control" style="max-width:110px;"><?php echo opciones($MCER, 'B1'); ?></select>
                    <input name="certificacion" form="f-idi" maxlength="100" class="form-control" placeholder="Certificación (opcional)">
                    <button type="submit" form="f-idi" class="btn btn-primary btn-sm">Agregar</button>
                </div>

                <table class="nexo-table" style="margin-bottom:16px;">
                    <thead>
                        <tr>
                            <th>Idioma</th>
                            <th>Nivel MCER</th>
                            <th>Certificación</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($idiomas_cv)): ?>
                            <tr>
                                <td colspan="4" class="help-text">Aún no agregas idiomas.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($idiomas_cv as $idio): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($idio['idioma']); ?></strong></td>
                                <td><span class="chip"><?php echo htmlspecialchars($idio['nivel']); ?></span></td>
                                <td><?php echo htmlspecialchars($idio['certificacion']); ?></td>
                                <td><button type="submit" form="f-borrar" name="accion" value="borrar_idi" onclick="document.getElementById('borrar-id').value=<?php echo (int)$idio['id']; ?>" style="border:0; background:none; font-size:13px; font-weight:600; color:var(--texto-sec); cursor:pointer;">Quitar</button></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div class="callout">
                    <strong>ℹ Sugerencia de compatibilidad</strong><br>
                    <?php if ($sugerencia): ?>
                        Las vacantes de tu centro piden sobre todo <strong><?php echo e($sugerencia['nombre'] . ' ' . $sugerencia['nivel_minimo']); ?></strong> (<?php echo (int)$sugerencia['n']; ?> vacantes). Mantén actualizado tu nivel MCER para mejorar tu porcentaje de coincidencia.
                    <?php else: ?>
                        Mantén actualizado tu nivel MCER para mejorar tu porcentaje de coincidencia.
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-title-row">
                    <h2>Certificaciones y cursos</h2>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="alternar('nueva-cert')">+ Agregar</button>
                </div>
                <div id="nueva-cert" hidden style="background:var(--fondo); border:1px solid var(--borde); border-radius:6px; padding:14px; margin-bottom:12px;">
                    <div class="form-grid-2">
                        <div class="form-group"><label>Nombre <span class="req">*</span></label><input name="nombre_cert" form="f-cert" maxlength="120" class="form-control"></div>
                        <div class="form-group"><label>Entidad emisora <span class="req">*</span></label><input name="emisor" form="f-cert" maxlength="100" class="form-control"></div>
                        <div class="form-group"><label>Obtenida <span class="req">*</span></label><input type="date" name="fecha_obtencion" form="f-cert" class="form-control" min="1970-01-01" max="<?php echo date('Y-m-d'); ?>"></div>
                        <div class="form-group"><label>Vence</label><input type="date" name="fecha_expiracion" form="f-cert" class="form-control" min="1970-01-01" max="<?php echo (date('Y') + 30) . date('-m-d'); ?>"></div>
                    </div>
                    <div class="form-group"><label>URL de la credencial</label><input type="url" name="url_cert" form="f-cert" maxlength="300" class="form-control" placeholder="https://"></div>
                    <button type="submit" form="f-cert" class="btn btn-primary btn-sm">Agregar certificación</button>
                </div>

                <?php if (empty($certificaciones_cv)): ?>
                    <p class="help-text">Aún no hay certificaciones registradas.</p>
                <?php else: ?>
                    <?php foreach ($certificaciones_cv as $cert): ?>
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:12px 0; border-bottom:1px solid var(--borde);">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <div class="school-badge"><?php echo htmlspecialchars($cert['siglas']); ?></div>
                            <div>
                                <strong><?php echo htmlspecialchars($cert['nombre']); ?></strong>
                                <div class="help-text"><?php echo htmlspecialchars($cert['emisor']); ?></div>
                            </div>
                        </div>
                        <div style="font-size:13px; font-weight:600;">
                            <?php if ($cert['url_credencial']): ?><a href="<?php echo htmlspecialchars($cert['url_credencial']); ?>" target="_blank" rel="noopener">Ver credencial</a> · <?php endif; ?>
                            <button type="submit" form="f-borrar" name="accion" value="borrar_cert" onclick="document.getElementById('borrar-id').value=<?php echo (int)$cert['id']; ?>" style="border:0; background:none; font-size:13px; font-weight:600; color:var(--texto-sec); cursor:pointer;">Quitar</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        </form>
    </div>

    <div>
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                <div>
                    <h3>Tu CV</h3>
                    <div class="help-text"><?php echo htmlspecialchars($alumno['cv_actualizado']); ?></div>
                </div>
                <div class="compat-box">
                    <div class="compat-num"><?php echo (int)$alumno['cv_porcentaje']; ?>%</div>
                    <div class="compat-label">completado</div>
                    <div class="progress-track">
                        <div class="progress-fill" style="width:<?php echo (int)$alumno['cv_porcentaje']; ?>%;"></div>
                    </div>
                </div>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; padding-top:12px; border-top:1px solid var(--borde);">
                <div>
                    <strong style="font-size:13px;">Visible para empresas</strong>
                    <div class="help-text">Solo las que tienen vacantes en tu centro</div>
                </div>
                <input type="checkbox" name="cv_visible" form="form-cv" <?php echo !empty($alumno['cv_visible']) ? 'checked' : ''; ?> style="width:18px; height:18px; accent-color:var(--marino);">
            </div>
        </div>

        <div class="card">
            <h3>CV en PDF (opcional)</h3>
            <p class="help-text" style="margin-bottom:12px;">Se adjunta además de tus datos. Máximo 5 MB.<?php if ($alumno['pdf']): ?><br>Actual: <strong><?php echo e($alumno['pdf']); ?></strong><?php endif; ?></p>
            <label style="display:block; border:1px dashed var(--borde); border-radius:6px; padding:22px 14px; text-align:center; background-color:var(--fondo); cursor:pointer;">
                <input type="file" name="cv_pdf" form="form-cv" accept="application/pdf" style="display:none;" onchange="elegirPdf(this)">
                <div style="font-size:18px; margin-bottom:4px;">↑</div>
                <strong style="font-size:13px;" id="pdf-nombre">Arrastra tu PDF aquí</strong>
                <div class="help-text">o búscalo en tu equipo</div>
            </label>
        </div>

        <div class="callout">
            <strong>★ Captura tus habilidades e idiomas</strong><br>
            Las empresas comparan sus requisitos con tus datos, no con el PDF.
        </div>
    </div>
</div>

<script>
function alternar(id) {
  const el = document.getElementById(id);
  el.hidden = !el.hidden;
  if (id === 'nuevo-idi') el.style.display = el.hidden ? 'none' : 'flex';
}
function elegirPdf(input) {
  const a = input.files[0];
  if (!a) return;
  if (a.size > 5 * 1024 * 1024) { alert('El PDF no debe pasar de 5 MB.'); input.value = ''; return; }
  document.getElementById('pdf-nombre').textContent = a.name + ' · presiona Guardar cambios';
}
</script>

<?php include 'css/layout_fin.php'; ?>