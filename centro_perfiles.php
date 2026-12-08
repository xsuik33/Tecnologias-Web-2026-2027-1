<?php
// Vista 07 · Perfiles y habilidades (administrador de centro).
// Estructura visual de vistas1.zip; perfiles y catálogo conectados a la base — Saúl.
require_once __DIR__ . '/includes/app.php';
requerir_rol('admin_centro');
$ad = admin_actual();
$idC = (int)$ad['id_centro'];

$categoria_cat = $_GET['cat'] ?? 'tecnicas';
if (!in_array($categoria_cat, ['tecnicas', 'herramientas', 'blandas'], true)) $categoria_cat = 'tecnicas';
$CAT = ['tecnicas' => 'tecnica', 'herramientas' => 'herramienta', 'blandas' => 'blanda'];

$planes = array_column(filas("SELECT id_plan, carrera || ' · plan ' || anio_vigencia || CASE WHEN estatus = 'liquidacion' THEN ' (en liquidación)' ELSE '' END AS t
                                FROM plan_estudios WHERE id_centro = ? ORDER BY carrera, anio_vigencia DESC", [$idC]), 't', 'id_plan');
$id_plan = (int)($_GET['plan'] ?? array_key_first($planes) ?? 0);
if (!isset($planes[$id_plan])) $id_plan = (int)array_key_first($planes);
$id_perfil = (int)($_GET['perfil'] ?? 0);
$nuevo = isset($_GET['nuevo_perfil']);

if (es_post()) {
    csrf_verificar();
    $id_perfil = (int)($_POST['id_perfil'] ?? 0);
    $plan_post = (int)($_POST['id_plan'] ?? 0);
    if (($_POST['accion'] ?? '') === 'borrar' && $id_perfil) {
        $ok = valor('SELECT 1 FROM perfil f JOIN plan_estudios p USING (id_plan) WHERE f.id_perfil = ? AND p.id_centro = ?', [$id_perfil, $idC]);
        $en_uso = valor('SELECT (SELECT count(*) FROM curriculum WHERE id_perfil = :f) + (SELECT count(*) FROM vacante_perfil WHERE id_perfil = :f)', ['f' => $id_perfil]);
        if ($ok && !$en_uso) {
            consulta('DELETE FROM perfil WHERE id_perfil = ?', [$id_perfil]);
            flash('ok', 'Perfil eliminado.');
        } else flash('error', 'No se puede eliminar: hay alumnos o vacantes que usan este perfil.');
        redirigir("centro_perfiles.php?plan=$plan_post");
    }
    $nombre = trim($_POST['nombre_perfil'] ?? '');
    $desc = trim($_POST['descripcion_perfil'] ?? '');
    $habs = array_unique(array_map('intval', $_POST['hab'] ?? []));
    $err = null;
    if (!isset($planes[$plan_post])) $err = 'Elige un plan de tu centro.';
    elseif ($nombre === '' || mb_strlen($nombre) > 100) $err = 'Escribe el nombre del perfil (máximo 100 caracteres).';
    elseif (count($habs) < 3) $err = 'Elige al menos 3 habilidades del catálogo.';
    elseif (valor('SELECT 1 FROM perfil WHERE id_plan = ? AND lower(nombre_perfil) = lower(?) AND id_perfil <> ?', [$plan_post, $nombre, $id_perfil])) $err = 'Ese plan ya tiene un perfil con ese nombre.';
    elseif ($id_perfil && !valor('SELECT 1 FROM perfil f JOIN plan_estudios p USING (id_plan) WHERE f.id_perfil = ? AND p.id_centro = ?', [$id_perfil, $idC])) $err = 'Ese perfil no es de tu centro.';
    if ($err) {
        flash('error', $err);
        redirigir("centro_perfiles.php?plan=$plan_post" . ($id_perfil ? "&perfil=$id_perfil" : '&nuevo_perfil=1'));
    }
    $pdo = db(); $pdo->beginTransaction();
    if ($id_perfil) {
        consulta('UPDATE perfil SET id_plan = ?, nombre_perfil = ?, descripcion = ? WHERE id_perfil = ?', [$plan_post, $nombre, $desc ?: null, $id_perfil]);
        consulta('DELETE FROM perfil_habilidad WHERE id_perfil = ?', [$id_perfil]);
    } else {
        $id_perfil = (int)valor('INSERT INTO perfil (id_plan, nombre_perfil, descripcion) VALUES (?, ?, ?) RETURNING id_perfil', [$plan_post, $nombre, $desc ?: null]);
    }
    foreach ($habs as $h) consulta('INSERT INTO perfil_habilidad (id_perfil, id_habilidad) SELECT ?, id_habilidad FROM habilidad WHERE id_habilidad = ?', [$id_perfil, $h]);
    bitacora('guardar_perfil', 'perfil', $id_perfil, count($habs) . ' habilidades');
    $pdo->commit();
    flash('ok', "Perfil «{$nombre}» guardado con " . count($habs) . ' habilidades.');
    redirigir("centro_perfiles.php?plan=$plan_post&perfil=$id_perfil");
}

$perfiles = filas("SELECT f.id_perfil, f.nombre_perfil AS nombre,
                          (SELECT count(*) FROM perfil_habilidad ph WHERE ph.id_perfil = f.id_perfil) || ' habilidades · ' ||
                          (SELECT count(*) FROM curriculum cv WHERE cv.id_perfil = f.id_perfil) || ' alumnos' AS resumen
                     FROM perfil f WHERE f.id_plan = ? ORDER BY f.nombre_perfil", [$id_plan]);
if (!$id_perfil && !$nuevo && $perfiles) $id_perfil = (int)$perfiles[0]['id_perfil'];
$pf = $id_perfil ? fila('SELECT f.* FROM perfil f JOIN plan_estudios p USING (id_plan) WHERE f.id_perfil = ? AND p.id_centro = ?', [$id_perfil, $idC]) : null;
if ($pf) $id_plan = (int)$pf['id_plan'];

$perfil_activo = ['nombre' => $pf['nombre_perfil'] ?? '', 'descripcion' => $pf['descripcion'] ?? ''];
$seleccion = $pf ? array_column(filas('SELECT id_habilidad FROM perfil_habilidad WHERE id_perfil = ?', [$id_perfil]), 'id_habilidad') : [];
$catalogo = filas('SELECT id_habilidad, nombre_habilidad, categoria FROM habilidad ORDER BY nombre_habilidad');
$habilidades_perfil = array_values(array_filter($catalogo, fn($h) => in_array($h['id_habilidad'], $seleccion)));

$encabezado_plan = ['eyebrow' => mb_strtoupper($ad['siglas_centro'] . ' · ' . ($planes[$id_plan] ?? 'sin planes')), 'badge' => count($perfiles) . ' perfiles en este plan'];

$titulo_pagina = 'Perfiles y habilidades';
$breadcrumb_actual = 'Perfiles y habilidades';
$menu_activo = 'perfiles';
include 'css/layout_admin_inicio.php';
?>
      <div class="view-header">
        <div>
          <div class="view-eyebrow"><?= htmlspecialchars($encabezado_plan['eyebrow']) ?></div>
          <h1 class="view-title">Perfiles y habilidades</h1>
          <p class="view-subtitle">Cada perfil de egreso se arma con habilidades del catálogo común de la plataforma. Así las vacantes de cualquier escuela pueden compararse con tus alumnos.</p>
        </div>

        <?php if ($encabezado_plan['badge'] !== ''): ?>
          <span class="btn btn-secondary"><?= htmlspecialchars($encabezado_plan['badge']) ?></span>
        <?php endif; ?>
      </div>

      <?php if (!$planes): ?>
        <div class="card"><p class="notif-desc">Primero registra un plan de estudios en <a href="centro_planes.php?nuevo=1">Planes de estudio</a>.</p></div>
      <?php else: ?>
      <form method="get" style="display:flex; gap:10px; align-items:center; margin-bottom:14px;">
        <label style="font-size:12px; font-weight:600;">Plan</label>
        <select name="plan" onchange="this.form.submit()" style="padding: 8px 12px; border: 1px solid var(--borde); border-radius: 6px; min-width:320px;"><?= opciones($planes, $id_plan) ?></select>
      </form>
      <form method="post" id="form-perfil" action="centro_perfiles.php">
        <?= csrf_campo() ?>
        <input type="hidden" name="id_perfil" value="<?= $pf ? (int)$pf['id_perfil'] : 0 ?>">
        <div style="display: grid; grid-template-columns: 260px 1fr; gap: 18px; align-items: start;">
          <aside class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
              <strong style="font-size: 14px;">Perfiles</strong>
              <a href="?plan=<?= $id_plan ?>&nuevo_perfil=1" style="font-size: 12px; font-weight: 600; color: var(--marino); text-decoration: none;">+ Nuevo</a>
            </div>

            <?php if (empty($perfiles)): ?>
              <p class="notif-desc">Este plan aún no tiene perfiles de egreso. Crea el primero con «+ Nuevo».</p>
            <?php else: ?>
              <?php foreach ($perfiles as $perf): ?>
                <a href="?plan=<?= $id_plan ?>&perfil=<?= (int)$perf['id_perfil'] ?>" style="display:block; text-decoration:none; color:inherit; padding: 10px 12px; border-radius: 6px; border: 1px solid <?= (int)$perf['id_perfil'] === $id_perfil ? 'var(--marino); background:var(--marino-suave)' : 'var(--borde)' ?>; margin-bottom: 8px;">
                  <strong style="display: block; font-size: 13px;"><?= htmlspecialchars($perf['nombre'] ?? '') ?></strong>
                  <span style="font-size: 11px; color: var(--texto-sec);"><?= htmlspecialchars($perf['resumen'] ?? '') ?></span>
                </a>
              <?php endforeach; ?>
            <?php endif; ?>
          </aside>

          <div>
            <section class="card">
              <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px;">
                <div>
                  <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 6px;">Nombre del perfil *</label>
                  <input type="text" name="nombre_perfil" required maxlength="100" value="<?= htmlspecialchars($perfil_activo['nombre']) ?>" style="width: 100%; padding: 8px 12px; border: 1px solid var(--borde); border-radius: 6px;">
                </div>
                <div>
                  <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 6px;">Plan</label>
                  <select name="id_plan" style="width: 100%; padding: 8px 12px; border: 1px solid var(--borde); border-radius: 6px;"><?= opciones($planes, $id_plan) ?></select>
                </div>
              </div>

              <div>
                <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 6px;">Descripción</label>
                <input type="text" name="descripcion_perfil" maxlength="500" value="<?= htmlspecialchars($perfil_activo['descripcion']) ?>" style="width: 100%; padding: 8px 12px; border: 1px solid var(--borde); border-radius: 6px;">
              </div>
            </section>

            <section class="card">
              <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <h2 class="card-title" style="margin-bottom: 0;">Habilidades del perfil</h2>
                <span style="font-size: 12px; color: var(--texto-sec);"><span id="n-sel"><?= count($habilidades_perfil) ?></span> seleccionadas (mínimo 3)</span>
              </div>

              <div id="sel-habs" style="display: flex; flex-wrap: wrap; gap: 8px; padding-bottom: 16px; border-bottom: 1px solid var(--borde); margin-bottom: 16px; min-height: 30px;"></div>

              <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <strong style="font-size: 13px;">Catálogo común</strong>
                <nav class="filter-tabs" style="margin-bottom: 0;">
                  <?php foreach (['tecnicas' => 'Técnicas', 'herramientas' => 'Herramientas', 'blandas' => 'Blandas'] as $k => $t): ?>
                    <a href="#" data-cat="<?= $CAT[$k] ?>" class="tab-btn <?= $categoria_cat === $k ? 'active' : '' ?>"><?= $t ?></a>
                  <?php endforeach; ?>
                </nav>
              </div>

              <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Buscar en catálogo de habilidades</label>
                <input type="text" id="buscar-hab" placeholder="Escribe para filtrar…" style="width: 100%; padding: 8px 12px; border: 1px solid var(--borde); border-radius: 6px;">
              </div>

              <div id="cat-habs" style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 10px;">
                <?php foreach ($catalogo as $h): $on = in_array($h['id_habilidad'], $seleccion); ?>
                  <label class="chip <?= $on ? 'chip-marino' : 'chip-turquesa' ?>" data-cat="<?= $h['categoria'] ?>" data-nombre="<?= e(mb_strtolower($h['nombre_habilidad'])) ?>" style="cursor:pointer;">
                    <input type="checkbox" name="hab[]" value="<?= (int)$h['id_habilidad'] ?>" hidden <?= $on ? 'checked' : '' ?>>
                    <span class="signo"><?= $on ? '' : '+ ' ?></span><?= e($h['nombre_habilidad']) ?><span class="x"><?= $on ? ' ×' : '' ?></span>
                  </label>
                <?php endforeach; ?>
              </div>

              <p style="font-size: 11px; color: var(--texto-sec);">
                ¿No está la que buscas? Solicita al administrador global que la agregue al catálogo; así evitamos duplicados como “SQL” y “sql”.
              </p>
            </section>

            <div style="display: flex; gap: 10px;">
              <button type="submit" class="btn btn-primary"><?= $pf ? 'Guardar perfil' : 'Crear perfil' ?></button>
              <a href="centro_planes.php?id_plan=<?= $id_plan ?>" class="btn btn-secondary">Cancelar</a>
              <?php if ($pf): ?><button type="submit" name="accion" value="borrar" formnovalidate class="btn btn-secondary" style="margin-left:auto; color:var(--rojo);" onclick="return confirm('¿Eliminar este perfil? Solo se puede si ningún alumno ni vacante lo usa.')">Eliminar perfil</button><?php endif; ?>
            </div>
          </div>
        </div>
      </form>
      <?php endif; ?>

      <script>
      // Chips del catálogo: un clic las pasa a "Habilidades del perfil" y otro las regresa.
      (function () {
        var sel = document.getElementById('sel-habs'), cat = document.getElementById('cat-habs');
        if (!sel) return;
        var catActiva = '<?= $CAT[$categoria_cat] ?>';
        function pintar() {
          var q = document.getElementById('buscar-hab').value.trim().toLowerCase(), n = 0;
          document.querySelectorAll('label[data-cat]').forEach(function (l) {
            var on = l.querySelector('input').checked;
            l.className = 'chip ' + (on ? 'chip-marino' : 'chip-turquesa');
            l.querySelector('.signo').textContent = on ? '' : '+ ';
            l.querySelector('.x').textContent = on ? ' ×' : '';
            if (on) { n++; sel.appendChild(l); l.style.display = ''; }
            else { cat.appendChild(l); l.style.display = (l.dataset.cat === catActiva && (q === '' || l.dataset.nombre.indexOf(q) !== -1)) ? '' : 'none'; }
          });
          document.getElementById('n-sel').textContent = n;
        }
        document.addEventListener('change', function (e) { if (e.target.name === 'hab[]') pintar(); });
        document.getElementById('buscar-hab').addEventListener('input', pintar);
        document.querySelectorAll('a[data-cat]').forEach(function (a) {
          a.addEventListener('click', function (e) {
            e.preventDefault(); catActiva = a.dataset.cat;
            document.querySelectorAll('a[data-cat]').forEach(function (o) { o.classList.toggle('active', o === a); });
            pintar();
          });
        });
        document.getElementById('form-perfil').addEventListener('submit', function (e) {
          if (e.submitter && e.submitter.value === 'borrar') return;
          if (document.querySelectorAll('input[name="hab[]"]:checked').length < 3) { e.preventDefault(); alert('Elige al menos 3 habilidades del catálogo.'); }
        });
        pintar();
      })();
      </script>
    <?php include 'css/layout_fin.php'; ?>
