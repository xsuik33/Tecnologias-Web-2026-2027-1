<?php
// Vista 09 · Moderación de vacantes (admin de centro: las dirigidas a su centro; admin global: todas).
// Estructura visual de vistas1.zip; pausar, reactivar, dar de baja y atender reportes — Saúl.
require_once __DIR__ . '/includes/app.php';
$u = requerir_rol('admin_centro', 'admin_global');
$ad = admin_actual();
$global = $u['rol'] === 'admin_global';
$idC = (int)$ad['id_centro'];

$filtro_mod = $_GET['filtro'] ?? 'reportadas';
if (!in_array($filtro_mod, ['todas', 'reportadas', 'pausadas', 'baja'], true)) $filtro_mod = 'reportadas';
$id_baja = (int)($_GET['baja'] ?? 0);

// Vacantes que este administrador puede moderar
$MIAS = $global ? "v.estatus <> 'borrador'"
                : "v.estatus <> 'borrador' AND EXISTS (SELECT 1 FROM vacante_centro vc WHERE vc.id_vacante = v.id_vacante AND vc.id_centro = $idC)";
$MOTIVOS = ['cobro' => 'Solicita pagos a los candidatos', 'sueldo_distinto' => 'El sueldo real no coincide con el publicado',
            'discriminacion' => 'Contiene requisitos discriminatorios', 'informacion_falsa' => 'Información falsa o engañosa',
            'duplicada' => 'Vacante duplicada', 'otro' => 'Otro motivo'];

if (es_post()) {
    csrf_verificar();
    $id = (int)($_POST['id_vacante'] ?? 0);
    $acc = $_POST['accion'] ?? '';
    $v = fila("SELECT v.*, em.id_usuario AS usuario_empresa FROM vacante v JOIN empresa em USING (id_empresa) WHERE v.id_vacante = ? AND $MIAS", [$id]);
    if (!$v) { flash('error', 'No puedes moderar esa vacante.'); redirigir('centro_moderacion.php'); }
    $pdo = db(); $pdo->beginTransaction();
    if ($acc === 'pausar' && $v['estatus'] === 'publicada') {
        consulta("UPDATE vacante SET estatus = 'pausada' WHERE id_vacante = ?", [$id]);
        notificar((int)$v['usuario_empresa'], 'sistema', "Un administrador pausó «{$v['titulo']}» para revisión. Revisa que cumpla las reglas de publicación.", "empresa_vacante.php?id=$id");
        bitacora('moderar_pausar', 'vacante', $id);
        flash('ok', "«{$v['titulo']}» quedó pausada. La empresa fue notificada.");
    } elseif ($acc === 'reactivar' && $v['estatus'] === 'pausada') {
        consulta("UPDATE vacante SET estatus = 'publicada' WHERE id_vacante = ?", [$id]);
        consulta("UPDATE reporte_vacante SET estatus = 'atendido', atendido_por = ? WHERE id_vacante = ? AND estatus = 'pendiente'", [$ad['id_admin'], $id]);
        notificar((int)$v['usuario_empresa'], 'sistema', "«{$v['titulo']}» se publicó de nuevo tras la revisión.", "empresa_vacante.php?id=$id");
        bitacora('moderar_reactivar', 'vacante', $id);
        flash('ok', "«{$v['titulo']}» volvió a publicarse.");
    } elseif ($acc === 'descartar') {
        consulta("UPDATE reporte_vacante SET estatus = 'descartado', atendido_por = ? WHERE id_vacante = ? AND estatus = 'pendiente'", [$ad['id_admin'], $id]);
        bitacora('moderar_descartar_reportes', 'vacante', $id);
        flash('ok', 'Reportes descartados: la vacante sigue igual.');
    } elseif ($acc === 'baja' && $v['estatus'] !== 'baja') {
        $motivo = $MOTIVOS[$_POST['motivo_baja'] ?? ''] ?? '';
        $coment = mb_substr(trim($_POST['comentario_empresa'] ?? ''), 0, 300);
        if ($motivo === '') {
            $pdo->rollBack();
            flash('error', 'Elige el motivo de la baja.');
            redirigir("centro_moderacion.php?filtro=$filtro_mod&baja=$id");
        }
        $texto = $motivo . ($coment !== '' ? '. ' . $coment : '');
        consulta("UPDATE vacante SET estatus = 'baja', motivo_baja = ? WHERE id_vacante = ?", [mb_substr($texto, 0, 500), $id]);
        consulta("UPDATE reporte_vacante SET estatus = 'atendido', atendido_por = ? WHERE id_vacante = ? AND estatus = 'pendiente'", [$ad['id_admin'], $id]);
        // Las postulaciones en curso se cierran y se avisa a cada alumno
        foreach (filas("SELECT p.id_postulacion, a.id_usuario FROM postulacion p JOIN alumno_egresado a USING (id_egresado)
                         WHERE p.id_vacante = ? AND p.estatus IN ('postulado','cv_visto','entrevista')", [$id]) as $p) {
            consulta("UPDATE postulacion SET estatus = 'no_seleccionado', retroalimentacion = ? WHERE id_postulacion = ?", ['La vacante fue dada de baja. Motivo: ' . $motivo, $p['id_postulacion']]);
            consulta("INSERT INTO postulacion_historial (id_postulacion, estatus, cambiado_por, comentario) VALUES (?, 'no_seleccionado', ?, ?)", [$p['id_postulacion'], $u['id_usuario'], 'Vacante dada de baja']);
            consulta("UPDATE entrevista SET estatus = 'cancelada' WHERE id_postulacion = ? AND estatus = 'agendada'", [$p['id_postulacion']]);
            notificar((int)$p['id_usuario'], 'postulacion', "La vacante «{$v['titulo']}» fue dada de baja y tu postulación se cerró. Motivo: $motivo.", 'alumno_postulaciones.php?tab=todas&sel=' . $p['id_postulacion']);
        }
        notificar((int)$v['usuario_empresa'], 'sistema', "Tu vacante «{$v['titulo']}» fue dada de baja. Motivo: $texto", 'empresa_panel.php#vacantes');
        bitacora('moderar_baja', 'vacante', $id, $texto);
        flash('ok', "«{$v['titulo']}» fue dada de baja. Se avisó a la empresa y a los postulantes.");
    }
    $pdo->commit();
    redirigir("centro_moderacion.php?filtro=$filtro_mod");
}

$REP = "(SELECT count(*) FROM reporte_vacante r WHERE r.id_vacante = v.id_vacante AND r.estatus = 'pendiente')";
$contadores_tabs = [
    'todas'      => (int)valor("SELECT count(*) FROM vacante v WHERE $MIAS AND v.estatus <> 'baja'"),
    'reportadas' => (int)valor("SELECT count(*) FROM vacante v WHERE $MIAS AND v.estatus <> 'baja' AND $REP > 0"),
    'pausadas'   => (int)valor("SELECT count(*) FROM vacante v WHERE $MIAS AND v.estatus = 'pausada'"),
];
$donde = match ($filtro_mod) {
    'reportadas' => "v.estatus <> 'baja' AND $REP > 0",
    'pausadas'   => "v.estatus = 'pausada'",
    'baja'       => "v.estatus = 'baja'",
    default      => "v.estatus <> 'baja'",
};
$vacantes_moderacion = [];
foreach (filas("SELECT v.id_vacante, v.titulo, v.estatus, v.modalidad, v.sueldo_min, v.sueldo_max, v.fecha_publicacion, v.motivo_baja,
                       em.nombre_comercial AS empresa, em.logo_url, $REP AS reportes,
                       (SELECT string_agg(DISTINCT r.motivo, ',') FROM reporte_vacante r WHERE r.id_vacante = v.id_vacante AND r.estatus = 'pendiente') AS motivos,
                       (SELECT r.detalle FROM reporte_vacante r WHERE r.id_vacante = v.id_vacante AND r.estatus = 'pendiente' AND r.detalle IS NOT NULL ORDER BY r.fecha DESC LIMIT 1) AS detalle,
                       (SELECT count(*) FROM postulacion p WHERE p.id_vacante = v.id_vacante) AS postulantes
                  FROM vacante v JOIN empresa em USING (id_empresa)
                 WHERE $MIAS AND $donde ORDER BY $REP DESC, v.fecha_publicacion DESC NULLS LAST") as $r) {
    $vacantes_moderacion[] = [
        'id_vacante' => $r['id_vacante'], 'titulo' => $r['titulo'], 'logo_ruta' => $r['logo_url'], 'empresa' => $r['empresa'],
        'meta_vacante' => etiqueta($r['modalidad']) . ' · ' . rango_sueldo($r['sueldo_min'], $r['sueldo_max']),
        'motivo_reporte' => $r['estatus'] === 'baja' ? ($r['motivo_baja'] ?? '') : ($r['motivos'] ? implode(', ', array_map('etiqueta', explode(',', $r['motivos']))) : '—'),
        'conteo_reportes' => $r['reportes'] ? $r['reportes'] . ($r['reportes'] == 1 ? ' reporte' : ' reportes') . ($r['detalle'] ? ': «' . mb_strimwidth($r['detalle'], 0, 70, '…') . '»' : '') : '',
        'postulantes' => $r['postulantes'], 'estado' => etiqueta($r['estatus']), 'estatus' => $r['estatus'], 'reportes' => (int)$r['reportes'],
    ];
}

$vb = $id_baja ? fila("SELECT v.id_vacante, v.titulo, em.nombre_comercial, (SELECT count(*) FROM postulacion p WHERE p.id_vacante = v.id_vacante AND p.estatus IN ('postulado','cv_visto','entrevista')) AS en_curso
                         FROM vacante v JOIN empresa em USING (id_empresa) WHERE v.id_vacante = ? AND $MIAS AND v.estatus <> 'baja'", [$id_baja]) : null;
$baja_vacante = $vb ? ['titulo_vacante' => $vb['titulo'], 'subtitulo_baja' => $vb['nombre_comercial'] . ' · se cerrarán ' . $vb['en_curso'] . ' postulaciones en curso y se avisará a cada alumno.'] : null;

$reglas_publicacion = [
    'El sueldo publicado es el que realmente se paga',
    'No se cobra nada al candidato (cursos, exámenes, uniformes)',
    'Los requisitos no discriminan por género, edad, estado civil o apariencia',
    'La empresa existe y está validada (RFC y constancia)',
    'La descripción corresponde al puesto y no es una vacante duplicada',
];
$logo_empresa_default = '';
$centro = ['nombre_centro' => $global ? 'TODOS LOS CENTROS' : $ad['siglas_centro']];

$titulo_pagina = 'Moderación de vacantes';
$breadcrumb_actual = 'Moderación';
$menu_activo = 'moderacion';
include 'css/layout_admin_inicio.php';
?>
      <div class="view-header">
        <div>
          <div class="view-eyebrow">VACANTES DIRIGIDAS A <?= htmlspecialchars($centro['nombre_centro']) ?></div>
          <h1 class="view-title">Moderación de vacantes</h1>
          <p class="view-subtitle">Puedes pausar una vacante mientras la empresa la corrige, o darla de baja si incumple las reglas. Ambas acciones quedan en la bitácora.</p>
        </div>
      </div>

      <nav class="filter-tabs">
        <a href="?filtro=todas" class="tab-btn <?= $filtro_mod === 'todas' ? 'active' : '' ?>">Todas · <?= (int)$contadores_tabs['todas'] ?></a>
        <a href="?filtro=reportadas" class="tab-btn <?= $filtro_mod === 'reportadas' ? 'active' : '' ?>">Reportadas · <?= (int)$contadores_tabs['reportadas'] ?></a>
        <a href="?filtro=pausadas" class="tab-btn <?= $filtro_mod === 'pausadas' ? 'active' : '' ?>">Pausadas · <?= (int)$contadores_tabs['pausadas'] ?></a>
        <a href="?filtro=baja" class="tab-btn <?= $filtro_mod === 'baja' ? 'active' : '' ?>">Dadas de baja</a>
      </nav>

      <section class="card table-card">
        <?php if (empty($vacantes_moderacion)): ?>
          <div style="padding: 24px;">
            <p class="notif-desc"><?= ['reportadas' => 'Ninguna vacante tiene reportes pendientes.', 'pausadas' => 'No hay vacantes pausadas.', 'baja' => 'No se ha dado de baja ninguna vacante.', 'todas' => 'No hay vacantes dirigidas a tu centro.'][$filtro_mod] ?></p>
          </div>
        <?php else: ?>
          <table class="postulaciones-table">
            <thead>
              <tr>
                <th>Vacante</th>
                <th>Empresa</th>
                <th>Reporte</th>
                <th>Postulantes</th>
                <th>Estado</th>
                <th>Acción</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($vacantes_moderacion as $vm): ?>
                <?php $logo_emp = !empty($vm['logo_ruta']) ? $vm['logo_ruta'] : $logo_empresa_default; ?>
                <tr>
                  <td>
                    <strong style="display: block;"><?= htmlspecialchars($vm['titulo'] ?? '') ?></strong>
                    <span style="font-size: 12px; color: var(--texto-sec);"><?= htmlspecialchars($vm['meta_vacante'] ?? '') ?></span>
                  </td>
                  <td>
                    <div style="display: flex; align-items: center; gap: 8px;">
                      <div class="company-monogram sm">
                        <?php if ($logo_emp !== ''): ?>
                          <img src="<?= htmlspecialchars($logo_emp) ?>" alt="Logo" style="width: 100%; height: 100%; object-fit: cover; border-radius: 6px; display: block;">
                        <?php endif; ?>
                      </div>
                      <span><?= htmlspecialchars($vm['empresa'] ?? '') ?></span>
                    </div>
                  </td>
                  <td>
                    <div style="font-size: 13px;"><?= htmlspecialchars($vm['motivo_reporte'] ?? '') ?></div>
                    <span style="font-size: 11px; color: var(--texto-sec);"><?= htmlspecialchars($vm['conteo_reportes'] ?? '') ?></span>
                  </td>
                  <td><?= (int)($vm['postulantes'] ?? 0) ?></td>
                  <td><span class="badge-estado"><span class="status-dot"></span><?= htmlspecialchars($vm['estado'] ?? '') ?></span></td>
                  <td>
                    <?php if ($vm['estatus'] !== 'baja'): ?>
                    <form method="post" style="display: flex; gap: 6px; flex-wrap: wrap; margin:0;">
                      <?= csrf_campo() ?><input type="hidden" name="id_vacante" value="<?= (int)$vm['id_vacante'] ?>">
                      <?php if ($vm['estatus'] === 'publicada'): ?><button name="accion" value="pausar" class="btn btn-secondary btn-sm">Pausar</button><?php endif; ?>
                      <?php if ($vm['estatus'] === 'pausada'): ?><button name="accion" value="reactivar" class="btn btn-secondary btn-sm">Reactivar</button><?php endif; ?>
                      <?php if ($vm['reportes']): ?><button name="accion" value="descartar" class="btn btn-secondary btn-sm" title="Los reportes no proceden">Descartar reportes</button><?php endif; ?>
                      <a href="?filtro=<?= $filtro_mod ?>&baja=<?= (int)$vm['id_vacante'] ?>#baja" class="btn btn-secondary btn-sm" style="color:var(--rojo);">Dar de baja</a>
                    </form>
                    <?php else: ?><span class="notif-desc">—</span><?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </section>

      <div class="two-col-grid">
        <section class="card" id="baja">
          <?php if (!$baja_vacante): ?>
          <h2 class="card-title" style="margin-bottom: 2px;">Dar de baja</h2>
          <p class="notif-desc">Presiona «Dar de baja» en una vacante de la tabla. La baja no se puede deshacer: cierra las postulaciones y avisa a la empresa y a los alumnos.</p>
          <?php else: ?>
          <h2 class="card-title" style="margin-bottom: 2px;">Dar de baja: <?= htmlspecialchars($baja_vacante['titulo_vacante']) ?></h2>
          <p class="notif-desc" style="margin-bottom: 14px;"><?= htmlspecialchars($baja_vacante['subtitulo_baja']) ?></p>

          <form method="post" onsubmit="return confirm('¿Dar de baja la vacante? No se puede deshacer.')">
            <?= csrf_campo() ?><input type="hidden" name="accion" value="baja"><input type="hidden" name="id_vacante" value="<?= (int)$vb['id_vacante'] ?>">
            <div style="margin-bottom: 12px;">
              <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Motivo *</label>
              <select name="motivo_baja" required style="width: 100%; padding: 8px 10px; border: 1px solid var(--borde); border-radius: 6px;"><option value="">Elige…</option><?= opciones($MOTIVOS) ?></select>
            </div>

            <div style="margin-bottom: 14px;">
              <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Comentario para la empresa</label>
              <input type="text" name="comentario_empresa" maxlength="300" placeholder="Opcional: qué debe corregir" style="width: 100%; padding: 8px 10px; border: 1px solid var(--borde); border-radius: 6px;">
            </div>

            <div style="display: flex; gap: 8px;">
              <button type="submit" class="btn btn-primary btn-sm">Confirmar baja</button>
              <a href="centro_moderacion.php?filtro=<?= $filtro_mod ?>" class="btn btn-secondary btn-sm">Cancelar</a>
            </div>
          </form>
          <?php endif; ?>
        </section>

        <section class="card">
          <h2 class="card-title" style="margin-bottom: 2px;">Reglas de publicación</h2>
          <p class="notif-desc" style="margin-bottom: 14px;">Lo que se revisa al moderar</p>

          <?php if (empty($reglas_publicacion)): ?>
            <p class="notif-desc">Sin reglas.</p>
          <?php else: ?>
            <ul style="list-style: none; font-size: 13px; display: flex; flex-direction: column; gap: 10px;">
              <?php foreach ($reglas_publicacion as $regla): ?>
                <li>✓ <?= htmlspecialchars($regla) ?></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </section>
      </div>
    <?php include 'css/layout_fin.php'; ?>
