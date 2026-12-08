<?php
// Vista 06 · Planes de estudio (administrador de centro).
// Estructura visual de vistas1.zip; lista, alta y edición conectadas a la base — Saúl.
require_once __DIR__ . '/includes/app.php';
requerir_rol('admin_centro');
$ad = admin_actual();
$idC = (int)$ad['id_centro'];
$NIVELES = ['tecnico' => 'Técnico', 'licenciatura' => 'Licenciatura', 'posgrado' => 'Posgrado'];

$estado_filtro = $_GET['estado'] ?? 'todos';
if (!in_array($estado_filtro, ['todos', 'vigentes', 'liquidacion'], true)) $estado_filtro = 'todos';
$buscar = trim($_GET['buscar_carrera'] ?? '');
$id_plan = (int)($_GET['id_plan'] ?? 0);
$nuevo = isset($_GET['nuevo']);

if (es_post()) {
    csrf_verificar();
    $id_plan = (int)($_POST['id_plan'] ?? 0);
    $carrera = trim($_POST['carrera'] ?? '');
    $anio = (int)($_POST['anio_vigencia'] ?? 0);
    $nivel = $_POST['nivel'] ?? '';
    $est = ($_POST['estatus_plan'] ?? $_POST['estatus_actual'] ?? 'vigente') === 'liquidacion' ? 'liquidacion' : 'vigente';
    $err = null;
    if ($carrera === '' || mb_strlen($carrera) > 120) $err = 'Escribe la carrera (máximo 120 caracteres).';
    elseif ($anio < 1950 || $anio > (int)date('Y') + 1) $err = 'El año de vigencia no es válido.';
    elseif (!isset($NIVELES[$nivel])) $err = 'Elige el nivel.';
    elseif (valor('SELECT 1 FROM plan_estudios WHERE id_centro = ? AND lower(carrera) = lower(?) AND anio_vigencia = ? AND id_plan <> ?', [$idC, $carrera, $anio, $id_plan]))
        $err = "Ya existe el plan $carrera $anio en tu centro.";
    elseif ($id_plan && !valor('SELECT 1 FROM plan_estudios WHERE id_plan = ? AND id_centro = ?', [$id_plan, $idC])) $err = 'Ese plan no es de tu centro.';
    if ($err) {
        flash('error', $err);
        redirigir('centro_planes.php?' . ($id_plan ? "id_plan=$id_plan" : 'nuevo=1'));
    }
    if ($id_plan) {
        consulta('UPDATE plan_estudios SET carrera = ?, anio_vigencia = ?, nivel_educativo = ?, estatus = ? WHERE id_plan = ?', [$carrera, $anio, $nivel, $est, $id_plan]);
        bitacora('editar_plan', 'plan_estudios', $id_plan, "estatus=$est");
        flash('ok', "Plan $carrera $anio actualizado.");
    } else {
        $id_plan = (int)valor('INSERT INTO plan_estudios (id_centro, carrera, anio_vigencia, nivel_educativo, estatus) VALUES (?, ?, ?, ?, ?) RETURNING id_plan', [$idC, $carrera, $anio, $nivel, $est]);
        bitacora('crear_plan', 'plan_estudios', $id_plan, $carrera);
        flash('ok', "Plan $carrera $anio creado. Ahora agrégale sus perfiles de egreso.");
    }
    redirigir("centro_planes.php?id_plan=$id_plan");
}

$planes = filas("SELECT p.id_plan, p.carrera, p.anio_vigencia AS anio_plan, p.nivel_educativo, p.estatus,
                        (SELECT count(*) FROM perfil f WHERE f.id_plan = p.id_plan) AS total_perfiles,
                        (SELECT count(*) FROM alumno_egresado a WHERE a.id_plan = p.id_plan) AS total_alumnos
                   FROM plan_estudios p
                  WHERE p.id_centro = :c
                    AND (:e = 'todos' OR (:e = 'vigentes' AND p.estatus = 'vigente') OR (:e = 'liquidacion' AND p.estatus = 'liquidacion'))
                    AND (:b = '' OR f_unaccent(lower(p.carrera)) LIKE f_unaccent(lower('%' || :b || '%')))
                  ORDER BY p.carrera, p.anio_vigencia DESC", ['c' => $idC, 'e' => $estado_filtro, 'b' => $buscar]);
foreach ($planes as &$pl) { $pl['nivel'] = $NIVELES[$pl['nivel_educativo']]; $pl['estatus'] = etiqueta($pl['estatus']); }
unset($pl);

if (!$id_plan && !$nuevo && $planes) $id_plan = (int)$planes[0]['id_plan'];
$sel = $id_plan ? fila('SELECT * FROM plan_estudios WHERE id_plan = ? AND id_centro = ?', [$id_plan, $idC]) : null;
$plan_edicion = $sel ? [
    'titulo' => 'Editar plan', 'subtitulo' => $sel['carrera'] . ' · plan ' . $sel['anio_vigencia'], 'carrera' => $sel['carrera'],
    'anio_vigencia' => $sel['anio_vigencia'], 'nivel' => $sel['nivel_educativo'], 'vigente' => $sel['estatus'] === 'vigente',
    'nota_duplicado' => 'Si la carrera cambió de plan, crea uno nuevo con «+ Nuevo plan» y pon este en liquidación: así sus alumnos y egresados conservan su plan.',
    'perfiles_egreso' => array_column(filas('SELECT nombre_perfil FROM perfil WHERE id_plan = ? ORDER BY 1', [$id_plan]), 'nombre_perfil'),
] : [
    'titulo' => 'Nuevo plan', 'subtitulo' => 'Se agrega a ' . $ad['siglas_centro'], 'carrera' => '', 'anio_vigencia' => date('Y'),
    'nivel' => 'licenciatura', 'vigente' => true, 'nota_duplicado' => '', 'perfiles_egreso' => [],
];

$titulo_pagina = 'Planes de estudio';
$breadcrumb_actual = 'Planes de estudio';
$menu_activo = 'planes';
include 'css/layout_admin_inicio.php';
?>
      <div class="view-header">
        <div>
          <div class="view-eyebrow">CONFIGURACIÓN ACADÉMICA</div>
          <h1 class="view-title">Planes de estudio</h1>
          <p class="view-subtitle">Cada carrera con su año de vigencia. Un plan en liquidación ya no acepta alumnos nuevos, pero conserva a sus egresados.</p>
        </div>

        <a href="?nuevo=1" class="btn btn-primary">+ Nuevo plan</a>
      </div>

      <form method="get" style="display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-bottom: 14px;">
        <input type="hidden" name="estado" value="<?= e($estado_filtro) ?>">
        <div style="min-width: 240px;">
          <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Buscar carrera</label>
          <input type="text" name="buscar_carrera" value="<?= e($buscar) ?>" placeholder="Buscar carrera..." style="width: 100%; padding: 8px 12px; border: 1px solid var(--borde); border-radius: 6px; background: var(--blanco);">
        </div>

        <nav class="filter-tabs" style="margin-bottom: 0; align-self: flex-end;">
          <a href="?estado=todos" class="tab-btn <?= $estado_filtro === 'todos' ? 'active' : '' ?>">Todos</a>
          <a href="?estado=vigentes" class="tab-btn <?= $estado_filtro === 'vigentes' ? 'active' : '' ?>">Vigentes</a>
          <a href="?estado=liquidacion" class="tab-btn <?= $estado_filtro === 'liquidacion' ? 'active' : '' ?>">En liquidación</a>
        </nav>
      </form>

      <div class="two-col-grid">
        <section class="card table-card">
          <?php if (empty($planes)): ?>
            <div style="padding: 24px;">
              <p class="notif-desc">No hay planes con ese filtro. Crea el primero con «+ Nuevo plan».</p>
            </div>
          <?php else: ?>
            <table class="postulaciones-table">
              <thead>
                <tr>
                  <th>Carrera</th>
                  <th>Plan</th>
                  <th>Nivel</th>
                  <th>Perfiles</th>
                  <th>Alumnos</th>
                  <th>Estatus</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($planes as $pl): ?>
                  <tr style="<?= (int)$pl['id_plan'] === $id_plan ? 'background:var(--marino-suave);' : '' ?>">
                    <td><strong><?= htmlspecialchars($pl['carrera'] ?? '') ?></strong></td>
                    <td><?= htmlspecialchars((string)($pl['anio_plan'] ?? '')) ?></td>
                    <td><?= htmlspecialchars($pl['nivel'] ?? '') ?></td>
                    <td><?= (int)($pl['total_perfiles'] ?? 0) ?></td>
                    <td><?= (int)($pl['total_alumnos'] ?? 0) ?></td>
                    <td><span class="badge-estado"><span class="status-dot"></span><?= htmlspecialchars($pl['estatus'] ?? '') ?></span></td>
                    <td><a href="?id_plan=<?= (int)($pl['id_plan'] ?? 0) ?>" style="font-size: 13px; font-weight: 600; color: var(--marino); text-decoration: none;">Editar</a></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </section>

        <aside class="card">
          <h2 class="card-title" style="margin-bottom: 2px;"><?= $plan_edicion['titulo'] ?></h2>
          <p class="notif-desc" style="margin-bottom: 14px;"><?= htmlspecialchars($plan_edicion['subtitulo']) ?></p>

          <form method="post" action="centro_planes.php">
            <?= csrf_campo() ?>
            <input type="hidden" name="id_plan" value="<?= $sel ? (int)$sel['id_plan'] : 0 ?>">
            <input type="hidden" name="estatus_actual" value="<?= $plan_edicion['vigente'] ? 'vigente' : 'liquidacion' ?>">
            <div style="margin-bottom: 12px;">
              <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Carrera *</label>
              <input type="text" name="carrera" required maxlength="120" value="<?= htmlspecialchars($plan_edicion['carrera']) ?>" style="width: 100%; padding: 8px 10px; border: 1px solid var(--borde); border-radius: 6px;">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
              <div>
                <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Año de vigencia *</label>
                <input type="number" name="anio_vigencia" required min="1950" max="<?= date('Y') + 1 ?>" value="<?= htmlspecialchars($plan_edicion['anio_vigencia']) ?>" style="width: 100%; padding: 8px 10px; border: 1px solid var(--borde); border-radius: 6px;">
              </div>
              <div>
                <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Nivel *</label>
                <select name="nivel" required style="width: 100%; padding: 8px 10px; border: 1px solid var(--borde); border-radius: 6px;"><?= opciones($NIVELES, $plan_edicion['nivel']) ?></select>
              </div>
            </div>

            <div style="display: flex; gap: 8px; margin-bottom: 12px;">
              <button type="submit" name="estatus_plan" value="vigente" class="btn <?= !empty($plan_edicion['vigente']) ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Vigente</button>
              <button type="submit" name="estatus_plan" value="liquidacion" class="btn <?= empty($plan_edicion['vigente']) ? 'btn-primary' : 'btn-secondary' ?> btn-sm">En liquidación</button>
            </div>

            <?php if ($plan_edicion['nota_duplicado'] !== ''): ?>
              <div style="background: var(--marino-suave); border-radius: 6px; padding: 10px; font-size: 12px; margin-bottom: 14px;">
                <?= htmlspecialchars($plan_edicion['nota_duplicado']) ?>
              </div>
            <?php endif; ?>

            <div style="font-size: 12px; font-weight: 600; margin-bottom: 8px;">Perfiles de egreso de este plan</div>
            <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 16px;">
              <?php if (!$plan_edicion['perfiles_egreso']): ?><span class="notif-desc">Sin perfiles todavía.</span><?php endif; ?>
              <?php foreach ($plan_edicion['perfiles_egreso'] as $perf): ?>
                <span class="chip chip-marino"><?= htmlspecialchars($perf) ?></span>
              <?php endforeach; ?>
            </div>

            <div style="display: flex; gap: 8px;">
              <button type="submit" class="btn btn-primary btn-sm"><?= $sel ? 'Guardar cambios' : 'Crear plan' ?></button>
              <?php if ($sel): ?><a href="centro_perfiles.php?plan=<?= (int)$sel['id_plan'] ?>" class="btn btn-secondary btn-sm">Editar perfiles →</a><?php endif; ?>
            </div>
          </form>
        </aside>
      </div>
    <?php include 'css/layout_fin.php'; ?>
