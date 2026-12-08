<?php
// Vista 08 · Validación de cuentas (admin de centro: sus alumnos y empresas; admin global: todo).
// Estructura visual de vistas1.zip; aprobación individual, masiva y rechazo con motivo — Saúl.
require_once __DIR__ . '/includes/app.php';
$u = requerir_rol('admin_centro', 'admin_global');
$ad = admin_actual();
$global = $u['rol'] === 'admin_global';
$idC = (int)$ad['id_centro'];

$tab = $_GET['tab'] ?? ($global ? 'empresas' : 'alumnos');
if (!in_array($tab, ['alumnos', 'empresas', 'historial'], true)) $tab = 'alumnos';
$q = trim($_GET['q'] ?? '');
$sel = (int)($_GET['sel'] ?? 0);

// Alumnos que este administrador puede validar
$ALUMNOS = "alumno_egresado a JOIN usuario u ON u.id_usuario = a.id_usuario JOIN plan_estudios p ON p.id_plan = a.id_plan
            JOIN centro_educativo c ON c.id_centro = p.id_centro LEFT JOIN curriculum cv ON cv.id_egresado = a.id_egresado";
$DE_MI_CENTRO = $global ? 'TRUE' : 'p.id_centro = ' . $idC;

if (es_post()) {
    csrf_verificar();
    $tipo = $_POST['tipo'] === 'empresas' ? 'empresas' : 'alumnos';
    $decision = $_POST['decision'] ?? '';
    $ids = array_map('intval', (array)($_POST['ids'] ?? []));
    $motivo = mb_substr(trim($_POST['motivo_rechazo'] ?? ''), 0, 500);
    if ($decision === 'rechazar' && $motivo === '') {
        flash('error', 'Escribe el motivo del rechazo: se le envía al solicitante.');
        redirigir("centro_validacion.php?tab=$tipo&sel=" . ($ids[0] ?? 0));
    }
    if (!in_array($decision, ['aprobar', 'rechazar'], true) || !$ids) {
        flash('error', 'Selecciona al menos una solicitud.');
        redirigir("centro_validacion.php?tab=$tipo");
    }
    $nuevo = $decision === 'aprobar' ? 'aprobado' : 'rechazado';
    $n = 0;
    $pdo = db(); $pdo->beginTransaction();
    foreach ($ids as $id) {
        if ($tipo === 'alumnos') {
            $r = fila("SELECT a.id_usuario, a.nombre FROM $ALUMNOS WHERE a.id_egresado = ? AND $DE_MI_CENTRO AND a.estatus_validacion = 'pendiente'", [$id]);
            if (!$r) continue;
            consulta('UPDATE alumno_egresado SET estatus_validacion = ?, motivo_rechazo = ?, validado_por = ?, fecha_validacion = now() WHERE id_egresado = ?',
                [$nuevo, $nuevo === 'rechazado' ? $motivo : null, $ad['id_admin'], $id]);
            notificar((int)$r['id_usuario'], 'validacion', $nuevo === 'aprobado'
                ? 'Tu cuenta fue validada por ' . ($ad['siglas_centro'] ?: 'nexo') . '. Ya puedes postularte a vacantes.'
                : 'Tu cuenta fue rechazada. Motivo: ' . $motivo, $nuevo === 'aprobado' ? 'alumno_vacantes.php' : 'cuenta.php');
            bitacora("validar_alumno_$nuevo", 'alumno_egresado', $id, $motivo ?: null);
        } else {
            $r = fila("SELECT id_usuario, nombre_comercial FROM empresa WHERE id_empresa = ? AND estatus_validacion = 'pendiente'", [$id]);
            if (!$r) continue;
            consulta('UPDATE empresa SET estatus_validacion = ?, motivo_rechazo = ?, validado_por = ?, fecha_validacion = now() WHERE id_empresa = ?',
                [$nuevo, $nuevo === 'rechazado' ? $motivo : null, $ad['id_admin'], $id]);
            notificar((int)$r['id_usuario'], 'validacion', $nuevo === 'aprobado'
                ? 'Tu empresa fue aprobada. Ya puedes publicar vacantes.'
                : 'Tu empresa fue rechazada. Motivo: ' . $motivo . ' Corrige tus datos en el perfil.', $nuevo === 'aprobado' ? 'empresa_vacante.php?nueva=1' : 'empresa_perfil.php');
            bitacora("validar_empresa_$nuevo", 'empresa', $id, $motivo ?: null);
        }
        $n++;
    }
    $pdo->commit();
    flash($n ? 'ok' : 'error', $n ? ($n === 1 ? 'Solicitud ' . ($nuevo === 'aprobado' ? 'aprobada' : 'rechazada') . '. Se notificó al solicitante.' : "$n solicitudes aprobadas. Se notificó a cada solicitante.") : 'Esas solicitudes ya no están pendientes.');
    redirigir("centro_validacion.php?tab=$tipo");
}

$filtroQ = $q !== '' ? " AND f_unaccent(lower(%s)) LIKE f_unaccent(lower(:q))" : '';
$pq = $q !== '' ? ['q' => "%$q%"] : [];

$contadores_tabs = [
    'alumnos'  => (int)valor("SELECT count(*) FROM $ALUMNOS WHERE $DE_MI_CENTRO AND a.estatus_validacion = 'pendiente'"),
    'empresas' => (int)valor("SELECT count(*) FROM empresa WHERE estatus_validacion = 'pendiente'"),
];

$solicitudes = [];
if ($tab === 'alumnos') {
    foreach (filas("SELECT a.id_egresado AS id, a.nombre || ' ' || a.apellido_paterno || COALESCE(' ' || a.apellido_materno, '') AS nombre,
                           a.boleta_matricula AS boleta, p.carrera || ' ' || p.anio_vigencia AS plan, u.correo, u.fecha_registro,
                           cv.estatus_academico, cv.anio_egreso, c.siglas, c.dominio_correo
                      FROM $ALUMNOS WHERE $DE_MI_CENTRO AND a.estatus_validacion = 'pendiente'"
                   . sprintf($filtroQ, "a.nombre || ' ' || a.apellido_paterno || ' ' || a.boleta_matricula || ' ' || u.correo") . ' ORDER BY u.fecha_registro', $pq) as $r) {
        $institucional = $r['dominio_correo'] && str_ends_with($r['correo'], '@' . $r['dominio_correo']);
        $solicitudes[] = $r + [
            'situacion' => etiqueta($r['estatus_academico']) . ($r['anio_egreso'] ? ' · egreso ' . $r['anio_egreso'] : '') . ($global ? ' · ' . $r['siglas'] : ''),
            'tipo_correo' => $institucional ? 'Institucional' : 'Personal', 'registro' => hace($r['fecha_registro']),
        ];
    }
} elseif ($tab === 'empresas') {
    foreach (filas("SELECT em.id_empresa AS id, em.nombre_comercial AS nombre, em.razon_social, em.rfc, em.sector, em.tamanio_empresa,
                           em.correo_corporativo AS correo, em.sitio_web, em.ciudad, es.nombre AS estado, u.fecha_registro,
                           em.nombre_contacto_rh || ' ' || em.apellidos_contacto_rh AS contacto, em.telefono_contacto
                      FROM empresa em JOIN usuario u USING (id_usuario) JOIN estado es ON es.id_estado = em.id_estado
                     WHERE em.estatus_validacion = 'pendiente'" . sprintf($filtroQ, "em.nombre_comercial || ' ' || em.razon_social || ' ' || em.rfc") . ' ORDER BY u.fecha_registro', $pq) as $r) {
        $solicitudes[] = $r + ['situacion' => $r['razon_social'], 'boleta' => $r['rfc'], 'plan' => $r['sector'], 'tipo_correo' => etiqueta($r['tamanio_empresa']), 'registro' => hace($r['fecha_registro'])];
    }
} else {
    $historial = filas("SELECT * FROM (
        SELECT 'Alumno' AS tipo, a.nombre || ' ' || a.apellido_paterno AS nombre, a.estatus_validacion AS estatus, a.motivo_rechazo, a.fecha_validacion AS fecha,
               ad.nombre || ' ' || ad.apellido_paterno AS por
          FROM $ALUMNOS LEFT JOIN administrador ad ON ad.id_admin = a.validado_por
         WHERE $DE_MI_CENTRO AND a.estatus_validacion <> 'pendiente'
        UNION ALL
        SELECT 'Empresa', em.nombre_comercial, em.estatus_validacion, em.motivo_rechazo, em.fecha_validacion, ad.nombre || ' ' || ad.apellido_paterno
          FROM empresa em LEFT JOIN administrador ad ON ad.id_admin = em.validado_por
         WHERE em.estatus_validacion <> 'pendiente'" . ($global ? '' : ' AND em.validado_por = ' . (int)$ad['id_admin']) . "
    ) h ORDER BY fecha DESC NULLS LAST LIMIT 50");
}

$ids_lista = array_column($solicitudes, 'id');
if (!in_array($sel, $ids_lista)) $sel = $ids_lista[0] ?? 0;
$s = $sel ? $solicitudes[array_search($sel, $ids_lista)] : null;
$seleccion_actual = $s ? [
    'iniciales' => iniciales(...explode(' ', $s['nombre'] . ' ', 2)), 'nombre' => $s['nombre'],
    'subtitulo' => $s['correo'],
    'boleta' => $s['boleta'], 'plan' => $s['plan'], 'estatus_alumno' => $s['situacion'],
    'aviso_revision' => $tab === 'alumnos'
        ? ($s['tipo_correo'] === 'Personal' ? 'Se registró con correo personal: confirma la boleta en control escolar antes de aprobar.' : '')
        : 'Revisa que el RFC coincida con la constancia de situación fiscal.',
    'motivo_rechazo' => '',
] : null;

$titulo_pagina = 'Validación de cuentas';
$breadcrumb_actual = 'Validación';
$menu_activo = 'validacion';
include 'css/layout_admin_inicio.php';
?>
      <div class="view-header">
        <div>
          <div class="view-eyebrow">CUENTAS POR REVISAR</div>
          <h1 class="view-title">Validación de cuentas</h1>
          <p class="view-subtitle">Aprueba a los alumnos de tu centro y a las empresas que quieren publicar en él. Si rechazas, el motivo se envía al solicitante.</p>
        </div>
      </div>

      <nav class="filter-tabs">
        <a href="?tab=alumnos" class="tab-btn <?= $tab === 'alumnos' ? 'active' : '' ?>"><?= $global ? 'Alumnos (todos los centros)' : '' ?><?= $global ? '' : 'Alumnos' ?> · <?= (int)$contadores_tabs['alumnos'] ?></a>
        <a href="?tab=empresas" class="tab-btn <?= $tab === 'empresas' ? 'active' : '' ?>">Empresas · <?= (int)$contadores_tabs['empresas'] ?></a>
        <a href="?tab=historial" class="tab-btn <?= $tab === 'historial' ? 'active' : '' ?>">Historial</a>
      </nav>
      <?php if ($tab !== 'historial'): ?>
      <form method="get" style="margin-bottom:12px;"><input type="hidden" name="tab" value="<?= $tab ?>">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="<?= $tab === 'alumnos' ? 'Buscar por nombre, boleta o correo' : 'Buscar por nombre o RFC' ?>" style="width:320px; padding:8px 12px; border:1px solid var(--borde); border-radius:6px;">
      </form>
      <?php endif; ?>

      <?php if ($tab === 'historial'): ?>
        <section class="card table-card">
          <?php if (!$historial): ?><div style="padding:24px;"><p class="notif-desc">Todavía no hay validaciones registradas.</p></div><?php else: ?>
          <table class="postulaciones-table">
            <thead><tr><th>Solicitante</th><th>Tipo</th><th>Decisión</th><th>Motivo</th><th>Por</th><th>Cuándo</th></tr></thead>
            <tbody>
            <?php foreach ($historial as $h): ?>
              <tr><td><strong><?= e($h['nombre']) ?></strong></td><td><span class="chip chip-marino"><?= $h['tipo'] ?></span></td>
                  <td><span class="badge-estado"><span class="status-dot"></span><?= e(etiqueta($h['estatus'])) ?></span></td>
                  <td style="font-size:12px;"><?= e($h['motivo_rechazo'] ?? '—') ?></td><td><?= e($h['por'] ?? 'Automática') ?></td><td><?= e($h['fecha'] ? hace($h['fecha']) : '—') ?></td></tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          <?php endif; ?>
        </section>
      <?php else: ?>

      <div class="two-col-grid">
        <section class="card table-card">
          <?php if (empty($solicitudes)): ?>
            <div style="padding: 24px;">
              <p class="notif-desc"><?= $q !== '' ? 'Nadie coincide con la búsqueda.' : 'No hay solicitudes pendientes. ¡Todo al día!' ?></p>
            </div>
          <?php else: ?>
            <table class="postulaciones-table">
              <thead>
                <tr>
                  <th></th>
                  <?php if ($tab === 'alumnos'): ?><th>Alumno</th><th>Boleta</th><th>Plan</th><th>Correo</th><?php else: ?><th>Empresa</th><th>RFC</th><th>Sector</th><th>Tamaño</th><?php endif; ?>
                  <th>Registro</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($solicitudes as $sol): ?>
                  <tr style="cursor:pointer; <?= (int)$sol['id'] === $sel ? 'background:var(--marino-suave);' : '' ?>" onclick="if (event.target.type !== 'checkbox') location.href='?tab=<?= $tab ?>&q=<?= urlencode($q) ?>&sel=<?= (int)$sol['id'] ?>'">
                    <td><input type="checkbox" name="ids[]" form="f-masivo" value="<?= (int)($sol['id'] ?? 0) ?>"></td>
                    <td>
                      <strong style="display: block;"><?= htmlspecialchars($sol['nombre'] ?? '') ?></strong>
                      <span style="font-size: 12px; color: var(--texto-sec);"><?= htmlspecialchars($sol['situacion'] ?? '') ?></span>
                    </td>
                    <td><?= htmlspecialchars($sol['boleta'] ?? '') ?></td>
                    <td><?= htmlspecialchars($sol['plan'] ?? '') ?></td>
                    <td><span class="chip chip-turquesa"><?= htmlspecialchars($sol['tipo_correo'] ?? '') ?></span></td>
                    <td><?= htmlspecialchars($sol['registro'] ?? '') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>

          <div style="padding: 12px 16px; border-top: 1px solid var(--borde); display: flex; justify-content: space-between; align-items: center; background: var(--fondo);">
            <span style="font-size: 12px; color: var(--texto-sec);"><span id="n-marcados">0</span> seleccionados</span>
            <form method="post" id="f-masivo" style="margin:0;" onsubmit="return document.querySelectorAll('input[name=&quot;ids[]&quot;]:checked').length > 0 || (alert('Marca al menos una solicitud.'), false)">
              <?= csrf_campo() ?><input type="hidden" name="tipo" value="<?= $tab ?>">
              <button type="submit" name="decision" value="aprobar" class="btn btn-primary btn-sm">✓ Aprobar seleccionados</button>
            </form>
          </div>
        </section>

        <?php if (!$seleccion_actual): ?>
        <aside class="card"><p class="notif-desc">Elige una solicitud para ver sus datos.</p></aside>
        <?php else: ?>
        <aside class="card">
          <div class="company-card-top" style="margin-bottom: 14px;">
            <div class="user-avatar"><?= htmlspecialchars($seleccion_actual['iniciales']) ?></div>
            <div>
              <strong style="display: block; font-size: 15px;"><?= htmlspecialchars($seleccion_actual['nombre']) ?></strong>
              <span style="font-size: 12px; color: var(--texto-sec);"><?= htmlspecialchars($seleccion_actual['subtitulo']) ?></span>
            </div>
          </div>

          <div style="border-top: 1px solid var(--borde); padding-top: 12px; margin-bottom: 14px; font-size: 13px;">
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
              <span style="color: var(--texto-sec);"><?= $tab === 'alumnos' ? 'Boleta' : 'RFC' ?></span>
              <strong><?= htmlspecialchars($seleccion_actual['boleta']) ?></strong>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
              <span style="color: var(--texto-sec);"><?= $tab === 'alumnos' ? 'Plan' : 'Sector' ?></span>
              <strong><?= htmlspecialchars($seleccion_actual['plan']) ?></strong>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--texto-sec);"><?= $tab === 'alumnos' ? 'Estatus' : 'Razón social' ?></span>
              <strong><?= htmlspecialchars($seleccion_actual['estatus_alumno']) ?></strong>
            </div>
            <?php if ($tab === 'empresas'): ?>
              <div style="display:flex; justify-content:space-between; margin-top:8px;"><span style="color:var(--texto-sec);">Ubicación</span><strong><?= e($s['ciudad'] . ', ' . $s['estado']) ?></strong></div>
              <div style="display:flex; justify-content:space-between; margin-top:8px;"><span style="color:var(--texto-sec);">Contacto RH</span><strong><?= e($s['contacto'] . ' · ' . $s['telefono_contacto']) ?></strong></div>
              <div style="display:flex; gap:8px; margin-top:12px;">
                <a href="ver_constancia.php?id=<?= (int)$s['id'] ?>" target="_blank" class="btn btn-secondary btn-sm">Ver constancia fiscal</a>
                <?php if ($s['sitio_web']): ?><a href="<?= e($s['sitio_web']) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">Sitio web ↗</a><?php endif; ?>
              </div>
            <?php endif; ?>
          </div>

          <?php if ($seleccion_actual['aviso_revision'] !== ''): ?>
            <div style="background: #FFF9EB; border: 1px solid #F3DC9B; border-radius: 6px; padding: 10px 12px; font-size: 12px; margin-bottom: 14px;">
              <?= htmlspecialchars($seleccion_actual['aviso_revision']) ?>
            </div>
          <?php endif; ?>

          <form method="post">
            <?= csrf_campo() ?>
            <input type="hidden" name="tipo" value="<?= $tab ?>">
            <input type="hidden" name="ids[]" value="<?= (int)$s['id'] ?>">
            <div style="margin-bottom: 12px;">
              <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Motivo de rechazo</label>
              <input type="text" name="motivo_rechazo" maxlength="500" placeholder="Ej. La boleta no aparece en control escolar" value="<?= htmlspecialchars($seleccion_actual['motivo_rechazo']) ?>" style="width: 100%; padding: 8px 10px; border: 1px solid var(--borde); border-radius: 6px;">
              <div style="font-size: 11px; color: var(--texto-sec); margin-top: 4px;">Obligatorio si rechazas</div>
            </div>

            <div style="display: flex; gap: 8px;">
              <button type="submit" name="decision" value="aprobar" class="btn btn-primary btn-sm">✓ Aprobar</button>
              <button type="submit" name="decision" value="rechazar" class="btn btn-secondary btn-sm" onclick="if (!this.form.motivo_rechazo.value.trim()) { alert('Escribe el motivo del rechazo.'); return false; }">✕ Rechazar</button>
            </div>
          </form>
        </aside>
        <?php endif; ?>
      </div>
      <?php endif; ?>
      <script>
      document.addEventListener('change', function (e) {
        if (e.target.name === 'ids[]') document.getElementById('n-marcados').textContent = document.querySelectorAll('input[name="ids[]"][form]:checked').length;
      });
      </script>
    <?php include 'css/layout_fin.php'; ?>
