<?php
// Vista 05 · Panel del centro (administrador de centro).
// Estructura visual de vistas1.zip; datos reales del centro de la sesión — Saúl.
require_once __DIR__ . '/includes/app.php';
requerir_rol('admin_centro');
$ad = admin_actual();
$idC = (int)$ad['id_centro'];

// Alumnos del centro = los que están en algún plan de estudios del centro
$ALUMNOS = "alumno_egresado a JOIN plan_estudios p USING (id_plan) JOIN usuario u ON u.id_usuario = a.id_usuario";

// Reporte del centro en CSV
if (isset($_GET['reporte'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="reporte_' . $ad['siglas_centro'] . '.csv"');
    $f = fopen('php://output', 'w');
    fwrite($f, "\xEF\xBB\xBF");
    fputcsv($f, ['Boleta', 'Nombre', 'Correo', 'Carrera', 'Validación', 'Postulaciones', 'Seleccionado']);
    foreach (filas("SELECT a.boleta_matricula, a.nombre || ' ' || a.apellido_paterno, u.correo, p.carrera || ' ' || p.anio_vigencia, a.estatus_validacion,
                           (SELECT count(*) FROM postulacion x WHERE x.id_egresado = a.id_egresado),
                           CASE WHEN EXISTS (SELECT 1 FROM postulacion x WHERE x.id_egresado = a.id_egresado AND x.estatus = 'seleccionado') THEN 'Sí' ELSE 'No' END
                      FROM $ALUMNOS WHERE p.id_centro = ? ORDER BY 2", [$idC]) as $r) fputcsv($f, $r);
    exit;
}

$pend_alumnos = (int)valor("SELECT count(*) FROM $ALUMNOS WHERE p.id_centro = ? AND a.estatus_validacion = 'pendiente'", [$idC]);
$egresados = filas("SELECT p.carrera, count(*) AS total,
                           count(*) FILTER (WHERE EXISTS (SELECT 1 FROM postulacion x WHERE x.id_egresado = a.id_egresado AND x.estatus = 'seleccionado')) AS empleados
                      FROM $ALUMNOS WHERE p.id_centro = ? AND a.estatus_validacion = 'aprobado' GROUP BY p.carrera ORDER BY p.carrera", [$idC]);
$tot = array_sum(array_column($egresados, 'total'));
$emp = array_sum(array_column($egresados, 'empleados'));

$kpis = [
    'validaciones'         => $pend_alumnos,
    'detalle_validaciones' => $pend_alumnos ? 'alumnos sin validación automática' : 'todo al día',
    'alumnos_validados'    => (int)valor("SELECT count(*) FROM $ALUMNOS WHERE p.id_centro = ? AND a.estatus_validacion = 'aprobado'", [$idC]),
    'alumnos_mes'          => (int)valor("SELECT count(*) FROM $ALUMNOS WHERE p.id_centro = ? AND a.estatus_validacion = 'aprobado'
                                          AND COALESCE(a.fecha_validacion, u.fecha_registro) >= date_trunc('month', now())", [$idC]),
    'vacantes_activas'     => (int)valor("SELECT count(*) FROM vacante v JOIN vacante_centro vc USING (id_vacante)
                                          WHERE vc.id_centro = ? AND v.estatus = 'publicada' AND (v.fecha_cierre IS NULL OR v.fecha_cierre >= CURRENT_DATE)", [$idC]),
    'empleabilidad_pct'    => $tot ? (int)round(100 * $emp / $tot) : 0,
    'empleabilidad_delta'  => "$emp de $tot alumnos validados ya fueron seleccionados",
];

$pendientes_validacion = [];
foreach (filas("SELECT a.id_egresado, a.nombre, a.apellido_paterno, a.boleta_matricula, u.correo, u.fecha_registro, p.carrera
                  FROM $ALUMNOS WHERE p.id_centro = ? AND a.estatus_validacion = 'pendiente' ORDER BY u.fecha_registro LIMIT 6", [$idC]) as $r) {
    $pendientes_validacion[] = [
        'id' => $r['id_egresado'], 'nombre' => $r['nombre'] . ' ' . $r['apellido_paterno'], 'subtexto' => $r['carrera'],
        'tipo' => 'Alumno', 'dato_revisar' => 'Boleta ' . $r['boleta_matricula'] . ' · ' . $r['correo'], 'espera' => hace($r['fecha_registro']),
    ];
}
$empleabilidad_carreras = array_map(fn($r) => ['carrera' => $r['carrera'] . ' (' . $r['total'] . ')', 'porcentaje' => $r['total'] ? round(100 * $r['empleados'] / $r['total']) : 0], $egresados);

$rep = fila("SELECT count(DISTINCT r.id_vacante) AS n, string_agg(DISTINCT v.titulo, ', ') AS titulos
               FROM reporte_vacante r JOIN vacante v USING (id_vacante) JOIN vacante_centro vc USING (id_vacante)
              WHERE r.estatus = 'pendiente' AND vc.id_centro = ?", [$idC]);
$reporte_vacantes = ['cantidad' => (int)$rep['n'], 'descripcion' => $rep['n'] ? 'Reportadas por tus alumnos: ' . $rep['titulos'] . '.' : 'Ningún alumno ha reportado vacantes dirigidas a tu centro.'];

$admin_usuario = ['nombre_saludo' => 'Hola, ' . $ad['nombre']];
$centro = ['nombre_centro' => $ad['siglas_centro']];

$titulo_pagina = 'Panel del centro';
$breadcrumb_actual = 'Panel';
$menu_activo = 'panel';
include 'css/layout_admin_inicio.php';
?>
      <div class="view-header">
        <div>
          <div class="view-eyebrow">ADMINISTRADOR DE CENTRO</div>
          <h1 class="view-title"><?= htmlspecialchars($admin_usuario['nombre_saludo']) ?></h1>
          <p class="view-subtitle">
            <?= $centro['nombre_centro'] !== '' ? 'Esto es lo que necesita tu atención hoy en ' . htmlspecialchars($centro['nombre_centro']) . '.' : '' ?>
          </p>
        </div>

        <a href="?reporte=1" class="btn btn-secondary">Descargar reporte (CSV)</a>
      </div>

      <section style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 18px;">
        <div class="card" style="margin-bottom: 0; border-left: 3px solid var(--marino);">
          <div style="font-size: 26px; font-weight: 700;"><?= (int)$kpis['validaciones'] ?></div>
          <div style="font-size: 13px; font-weight: 600;">Validaciones pendientes</div>
          <div style="font-size: 12px; color: var(--texto-sec);"><?= htmlspecialchars($kpis['detalle_validaciones']) ?></div>
        </div>
        <div class="card" style="margin-bottom: 0; border-left: 3px solid var(--turquesa);">
          <div style="font-size: 26px; font-weight: 700;"><?= (int)$kpis['alumnos_validados'] ?></div>
          <div style="font-size: 13px; font-weight: 600;">Alumnos validados</div>
          <div style="font-size: 12px; color: var(--texto-sec);">+<?= (int)$kpis['alumnos_mes'] ?> este mes</div>
        </div>
        <div class="card" style="margin-bottom: 0; border-left: 3px solid var(--marino);">
          <div style="font-size: 26px; font-weight: 700;"><?= (int)$kpis['vacantes_activas'] ?></div>
          <div style="font-size: 13px; font-weight: 600;">Vacantes activas</div>
          <div style="font-size: 12px; color: var(--texto-sec);">dirigidas a <?= htmlspecialchars($centro['nombre_centro']) ?></div>
        </div>
        <div class="card" style="margin-bottom: 0; border-left: 3px solid var(--turquesa);">
          <div style="font-size: 26px; font-weight: 700;"><?= (int)$kpis['empleabilidad_pct'] ?>%</div>
          <div style="font-size: 13px; font-weight: 600;">Empleabilidad</div>
          <div style="font-size: 12px; color: var(--texto-sec);"><?= htmlspecialchars($kpis['empleabilidad_delta']) ?></div>
        </div>
      </section>

      <div class="two-col-grid">
        <section class="card">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <h2 class="card-title" style="margin-bottom: 0;">Pendientes de validación</h2>
            <a href="centro_validacion.php" style="font-size: 13px; font-weight: 600; color: var(--marino); text-decoration: none;">Ver todos →</a>
          </div>

          <?php if (empty($pendientes_validacion)): ?>
            <p class="notif-desc">Sin solicitudes pendientes. Los alumnos con correo institucional se validan solos.</p>
          <?php else: ?>
            <table class="req-table">
              <thead>
                <tr style="border-top: none; font-size: 12px; color: var(--texto-sec); text-align: left;">
                  <th style="padding-bottom: 8px;">Solicitante</th>
                  <th style="padding-bottom: 8px;">Tipo</th>
                  <th style="padding-bottom: 8px;">Dato a revisar</th>
                  <th style="padding-bottom: 8px;">Espera</th>
                  <th style="padding-bottom: 8px;"></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($pendientes_validacion as $item): ?>
                  <tr>
                    <td>
                      <strong style="display: block;"><?= htmlspecialchars($item['nombre'] ?? '') ?></strong>
                      <span style="font-size: 12px; color: var(--texto-sec);"><?= htmlspecialchars($item['subtexto'] ?? '') ?></span>
                    </td>
                    <td><span class="chip chip-marino"><?= htmlspecialchars($item['tipo'] ?? '') ?></span></td>
                    <td><?= htmlspecialchars($item['dato_revisar'] ?? '') ?></td>
                    <td><?= htmlspecialchars($item['espera'] ?? '') ?></td>
                    <td>
                      <a href="centro_validacion.php?sel=<?= (int)($item['id'] ?? 0) ?>" class="btn btn-secondary btn-sm">Revisar</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </section>

        <div>
          <section class="card">
            <h2 class="card-title" style="margin-bottom: 2px;">Empleabilidad por carrera</h2>
            <p class="notif-desc" style="margin-bottom: 14px;">Alumnos validados que ya fueron seleccionados en alguna vacante</p>

            <?php if (empty($empleabilidad_carreras)): ?>
              <p class="notif-desc">Aún no hay alumnos validados en tus planes.</p>
            <?php else: ?>
              <?php foreach ($empleabilidad_carreras as $car): ?>
                <div class="compat-breakdown-row">
                  <div class="compat-breakdown-head">
                    <span><?= htmlspecialchars($car['carrera'] ?? '') ?></span>
                    <strong><?= (int)($car['porcentaje'] ?? 0) ?>%</strong>
                  </div>
                  <div class="progress-track">
                    <div class="progress-fill" style="width: <?= (int)($car['porcentaje'] ?? 0) ?>%;"></div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </section>

          <section class="card" style="background-color: #FFF9EB; border-color: #F3DC9B;">
            <div style="font-weight: 700; font-size: 13px; color: var(--texto); margin-bottom: 4px;">
              ! <?= (int)$reporte_vacantes['cantidad'] ?> vacantes reportadas
            </div>
            <p class="notif-desc" style="margin-bottom: 12px;"><?= htmlspecialchars($reporte_vacantes['descripcion']) ?></p>
            <a href="centro_moderacion.php" class="btn btn-secondary btn-sm">Ir a moderación →</a>
          </section>
        </div>
      </div>
    <?php include 'css/layout_fin.php'; ?>
