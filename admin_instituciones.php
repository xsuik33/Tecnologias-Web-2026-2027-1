<?php
require_once __DIR__ . '/includes/app.php';
requerir_rol('admin_global');

$estatus_filtro = $_GET['estatus'] ?? 'activas';
if (!in_array($estatus_filtro, ['activas', 'inactivas'], true)) $estatus_filtro = 'activas';
$id_inst_sel = (int)($_GET['inst'] ?? 0);
$enlace_invitacion = null;

if (es_post()) {
    csrf_verificar();
    $acc = $_POST['accion'] ?? '';
    if ($acc === 'institucion') {
        $nom = limpiar($_POST['nombre'] ?? ''); $sig = mb_strtoupper(limpiar($_POST['siglas'] ?? ''));
        if ($nom === '' || $sig === '') flash('error', 'Escribe el nombre y las siglas de la institución.');
        elseif (mb_strlen($nom) > 150) flash('error', 'El nombre admite hasta 150 caracteres.');
        elseif (!preg_match('/^[\p{Lu}0-9][\p{Lu}0-9 .&-]{0,19}$/u', $sig)) flash('error', 'Las siglas llevan de 1 a 20 letras o números (ej. IPN, UAM-A).');
        elseif (valor('SELECT 1 FROM institucion WHERE upper(siglas) = ?', [$sig])) flash('error', "Ya existe una institución con las siglas $sig.");
        else {
            $id = (int)valor('INSERT INTO institucion (nombre, siglas) VALUES (?, ?) RETURNING id_institucion', [$nom, $sig]);
            bitacora('crear_institucion', 'institucion', $id, $sig);
            flash('ok', "Institución $sig registrada. Ahora agrégale sus centros.");
            redirigir("admin_instituciones.php?inst=$id");
        }
    } elseif ($acc === 'estatus_inst') {
        consulta("UPDATE institucion SET estatus = CASE estatus WHEN 'activa' THEN 'inactiva' ELSE 'activa' END WHERE id_institucion = ?", [(int)$_POST['id']]);
        flash('ok', 'Estatus de la institución actualizado.');
    } elseif ($acc === 'centro') {
        $d = array_map('limpiar', $_POST) + ['id_institucion' => '', 'nombre_centro' => '', 'siglas' => '', 'ciudad' => '', 'cp' => '',
                                              'id_estado' => '', 'dominio_correo' => '', 'correo_responsable' => ''];
        $err = [];
        if (mb_strlen($d['nombre_centro']) > 150 || mb_strlen($d['ciudad']) > 80) $err[] = 'El nombre del centro admite hasta 150 caracteres y la ciudad hasta 80.';
        if ($d['siglas'] !== '' && !preg_match('/^[\p{L}0-9][\p{L}0-9 .&-]{0,19}$/u', $d['siglas'])) $err[] = 'Las siglas del centro llevan de 1 a 20 letras o números (ej. ESCOM).';
        if (mb_strlen($d['dominio_correo']) > 80 || mb_strlen($d['correo_responsable']) > 120) $err[] = 'El dominio admite hasta 80 caracteres y el correo hasta 120.';
        if (!valor('SELECT 1 FROM institucion WHERE id_institucion = ?', [(int)$d['id_institucion']])) $err[] = 'Elige la institución.';
        if ($d['nombre_centro'] === '' || $d['siglas'] === '' || $d['ciudad'] === '') $err[] = 'Llena nombre, siglas y ciudad.';
        if (!preg_match('/^\d{5}$/', $d['cp'])) $err[] = 'El C.P. son 5 dígitos.';
        if (!valor('SELECT 1 FROM estado WHERE id_estado = ?', [(int)$d['id_estado']])) $err[] = 'Elige el estado.';
        $dom = ltrim(mb_strtolower($d['dominio_correo']), '@');
        if ($dom !== '' && !preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $dom)) $err[] = 'El dominio no es válido (ej. alumno.ipn.mx).';
        $correo = mb_strtolower($d['correo_responsable']);
        if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) $err[] = 'El correo del administrador no es válido.';
        if ($correo !== '' && valor('SELECT 1 FROM usuario WHERE correo = ?', [$correo])) $err[] = 'Ese correo ya tiene cuenta en nexo.';
        if (valor('SELECT 1 FROM centro_educativo WHERE id_institucion = ? AND upper(siglas) = upper(?)', [(int)$d['id_institucion'], $d['siglas']])) $err[] = 'Esa institución ya tiene un centro con esas siglas.';
        if ($err) {
            flash('error', implode(' ', $err));
            $_SESSION['form_centro'] = $d;
        } else {
            $pdo = db(); $pdo->beginTransaction();
            $idC = (int)valor('INSERT INTO centro_educativo (id_institucion, nombre, siglas, ciudad, id_estado, codigo_postal, dominio_correo)
                               VALUES (?, ?, ?, ?, ?, ?, ?) RETURNING id_centro',
                [(int)$d['id_institucion'], $d['nombre_centro'], mb_strtoupper($d['siglas']), $d['ciudad'], (int)$d['id_estado'], $d['cp'], $dom ?: null]);
            if ($correo !== '') {
                // se le crea la cuenta con contraseña random y un token para que ponga la suya
                $token = bin2hex(random_bytes(32));
                $idU = (int)valor("INSERT INTO usuario (correo, password_hash, rol, token_recuperacion, token_expira)
                                   VALUES (?, ?, 'admin_centro', ?, now() + INTERVAL 7 DAY) RETURNING id_usuario",
                    [$correo, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), hash('sha256', $token)]);
                consulta("INSERT INTO administrador (id_usuario, id_centro, nombre, apellido_paterno, cargo_departamento) VALUES (?, ?, 'Por', 'completar', 'Administración del centro')", [$idU, $idC]);
                $enlace_invitacion = 'recuperar_password.php?token=' . $token;
            }
            bitacora('crear_centro', 'centro_educativo', $idC, $d['siglas']);
            $pdo->commit();
            flash('ok', 'Centro ' . mb_strtoupper($d['siglas']) . ' guardado.' . ($enlace_invitacion ? ' Invitación creada (válida 7 días).' : ''));
            if ($enlace_invitacion) $_SESSION['enlace_invitacion'] = $enlace_invitacion;
        }
    }
    redirigir('admin_instituciones.php?estatus=' . $estatus_filtro . ($id_inst_sel ? "&inst=$id_inst_sel" : ''));
}

if (isset($_GET['exportar'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="instituciones.csv"');
    $f = fopen('php://output', 'w');
    fwrite($f, "\xEF\xBB\xBF");
    fputcsv($f, ['Institución', 'Centro', 'Ciudad', 'Dominio', 'Administrador', 'Alumnos', 'Estatus']);
    foreach (filas("SELECT i.siglas, c.siglas AS centro, c.ciudad, c.dominio_correo,
                           (SELECT GROUP_CONCAT(ad.nombre || ' ' || ad.apellido_paterno SEPARATOR ', ') FROM administrador ad WHERE ad.id_centro = c.id_centro) AS admin,
                           (SELECT count(*) FROM alumno_egresado a JOIN plan_estudios p USING (id_plan) WHERE p.id_centro = c.id_centro) AS alumnos, c.estatus
                      FROM institucion i LEFT JOIN centro_educativo c USING (id_institucion) ORDER BY 1, 2") as $r) fputcsv($f, $r);
    exit;
}

$resumen_global = [
    'total_instituciones' => (int)valor("SELECT count(*) FROM institucion WHERE estatus = 'activa'"),
    'detalle_inst'        => (int)valor("SELECT count(*) FROM institucion WHERE estatus = 'inactiva'") . ' inactivas',
    'total_centros'       => (int)valor('SELECT count(*) FROM centro_educativo'),
    'centros_sin_admin'   => (int)valor('SELECT count(*) FROM centro_educativo c WHERE NOT EXISTS (SELECT 1 FROM administrador a WHERE a.id_centro = c.id_centro)'),
    'total_admins'        => (int)valor("SELECT count(*) FROM usuario WHERE rol = 'admin_centro'"),
    'admins_nuevos_mes'   => (int)valor("SELECT count(*) FROM usuario WHERE rol = 'admin_centro' AND fecha_registro >= DATE_FORMAT(NOW(), '%Y-%m-01')"),
    'empleabilidad_pct'   => (int)valor("SELECT COALESCE(round(100.0 * COALESCE(SUM(CASE WHEN EXISTS (SELECT 1 FROM postulacion p WHERE p.id_egresado = a.id_egresado AND p.estatus = 'seleccionado') THEN 1 ELSE 0 END), 0) / NULLIF(count(*), 0)), 0)
                                         FROM alumno_egresado a JOIN curriculum cv USING (id_egresado) WHERE cv.estatus_academico = 'egresado'"),
];

$instituciones = [];
foreach (filas("SELECT i.id_institucion, i.nombre AS inst, i.siglas AS sig, i.logo_url, i.estatus AS est_inst,
                       c.id_centro, c.nombre, c.siglas, c.ciudad, c.dominio_correo, c.estatus,
                       (SELECT GROUP_CONCAT(ad.nombre || ' ' || ad.apellido_paterno SEPARATOR ', ') FROM administrador ad WHERE ad.id_centro = c.id_centro) AS admin,
                       (SELECT count(*) FROM alumno_egresado a JOIN plan_estudios p USING (id_plan) WHERE p.id_centro = c.id_centro) AS alumnos
                  FROM institucion i LEFT JOIN centro_educativo c USING (id_institucion)
                 WHERE i.estatus = ? ORDER BY i.siglas, c.siglas", [$estatus_filtro === 'activas' ? 'activa' : 'inactiva']) as $r) {
    $instituciones[] = [
        'id_institucion' => $r['id_institucion'], 'logo_ruta' => $r['logo_url'],
        'nombre' => $r['id_centro'] ? $r['siglas'] . ' · ' . $r['sig'] : $r['sig'] . ' (sin centros)',
        'subtitulo' => $r['id_centro'] ? $r['nombre'] . ' · ' . $r['ciudad'] . ($r['dominio_correo'] ? ' · @' . $r['dominio_correo'] : '') : $r['inst'],
        'administrador' => $r['admin'] ?: ($r['id_centro'] ? 'Sin administrador' : '—'),
        'alumnos' => (int)$r['alumnos'], 'estatus' => $r['id_centro'] ? etiqueta($r['estatus']) : etiqueta($r['est_inst']),
        'sin_admin' => $r['id_centro'] && !$r['admin'],
    ];
}
$lista_inst = filas("SELECT id_institucion, siglas, nombre, estatus FROM institucion ORDER BY siglas");
$estados = catalogo_estados();
$nuevo_centro = array_merge(['id_institucion' => $id_inst_sel, 'nombre_centro' => '', 'siglas' => '', 'cp' => '', 'ciudad' => '',
                             'id_estado' => '', 'dominio_correo' => '', 'correo_responsable' => ''], $_SESSION['form_centro'] ?? []);
unset($_SESSION['form_centro']);
$enlace_invitacion = $_SESSION['enlace_invitacion'] ?? null;
unset($_SESSION['enlace_invitacion']);
$logo_institucion_def = '';

$titulo_pagina = 'Instituciones y centros';
$breadcrumb_actual = 'Instituciones';
$menu_activo = 'instituciones';
include 'css/layout_admin_inicio.php';
?>
      <div class="view-header">
        <div>
          <div class="view-eyebrow">ADMINISTRADOR GLOBAL</div>
          <h1 class="view-title">Instituciones y centros</h1>
          <p class="view-subtitle">Da de alta escuelas, sus centros y a quién los administra. Una institución queda validada desde que la registras.</p>
        </div>

        <div style="display: flex; gap: 10px;">
          <a href="?exportar=1" class="btn btn-secondary">Exportar CSV</a>
          <button type="button" class="btn btn-primary" onclick="document.getElementById('dlg-inst').showModal()">+ Nueva institución</button>
        </div>
      </div>

      <section style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 18px;">
        <div class="card" style="margin-bottom: 0; border-left: 3px solid var(--marino);">
          <div style="font-size: 26px; font-weight: 700;"><?= (int)$resumen_global['total_instituciones'] ?></div>
          <div style="font-size: 13px; font-weight: 600;">Instituciones</div>
          <div style="font-size: 12px; color: var(--texto-sec);"><?= htmlspecialchars($resumen_global['detalle_inst']) ?></div>
        </div>
        <div class="card" style="margin-bottom: 0; border-left: 3px solid var(--turquesa);">
          <div style="font-size: 26px; font-weight: 700;"><?= (int)$resumen_global['total_centros'] ?></div>
          <div style="font-size: 13px; font-weight: 600;">Centros educativos</div>
          <div style="font-size: 12px; color: var(--texto-sec);"><?= (int)$resumen_global['centros_sin_admin'] ?> sin administrador</div>
        </div>
        <div class="card" style="margin-bottom: 0; border-left: 3px solid var(--marino);">
          <div style="font-size: 26px; font-weight: 700;"><?= (int)$resumen_global['total_admins'] ?></div>
          <div style="font-size: 13px; font-weight: 600;">Administradores</div>
          <div style="font-size: 12px; color: var(--texto-sec);">+<?= (int)$resumen_global['admins_nuevos_mes'] ?> este mes</div>
        </div>
        <div class="card" style="margin-bottom: 0; border-left: 3px solid var(--turquesa);">
          <div style="font-size: 26px; font-weight: 700;"><?= (int)$resumen_global['empleabilidad_pct'] ?>%</div>
          <div style="font-size: 13px; font-weight: 600;">Empleabilidad global</div>
          <div style="font-size: 12px; color: var(--texto-sec);">egresados con empleo a 6 meses</div>
        </div>
      </section>

      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
        <h2 class="card-title" style="margin-bottom: 0;">Instituciones registradas</h2>
        <nav class="filter-tabs" style="margin-bottom: 0;">
          <a href="?estatus=activas" class="tab-btn <?= $estatus_filtro === 'activas' ? 'active' : '' ?>">Activas</a>
          <a href="?estatus=inactivas" class="tab-btn <?= $estatus_filtro === 'inactivas' ? 'active' : '' ?>">Inactivas</a>
        </nav>
      </div>

      <?php if ($enlace_invitacion): ?>
        <div class="card" style="border-left:3px solid var(--turquesa);">
          <strong>Enlace de invitación para el administrador</strong>
          <p class="notif-desc">Mientras no haya envío de correos, cópialo y mándaselo. Con él define su contraseña (vence en 7 días).</p>
          <input readonly onclick="this.select()" value="<?= e((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . '/' . $enlace_invitacion) ?>" style="width: 100%; padding: 8px 10px; border: 1px solid var(--borde); border-radius: 6px;">
        </div>
      <?php endif; ?>

      <div class="two-col-grid">
        <section class="card table-card">
          <?php if (empty($instituciones)): ?>
            <div style="padding: 24px;">
              <p class="notif-desc">No hay instituciones <?= $estatus_filtro ?>.</p>
            </div>
          <?php else: ?>
            <table class="postulaciones-table">
              <thead>
                <tr>
                  <th>Institución / centro</th>
                  <th>Administrador</th>
                  <th>Alumnos</th>
                  <th>Estatus</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($instituciones as $inst): ?>
                  <?php $logo_row = !empty($inst['logo_ruta']) ? $inst['logo_ruta'] : $logo_institucion_def; ?>
                  <tr>
                    <td>
                      <div style="display: flex; align-items: center; gap: 10px;">
                        <div class="company-monogram sm">
                          <?php if ($logo_row !== ''): ?>
                            <img src="<?= htmlspecialchars($logo_row) ?>" alt="Logo" style="width: 100%; height: 100%; object-fit: cover; border-radius: 6px; display: block;">
                          <?php else: ?><?= e(mb_strtoupper(mb_substr(strtok((string)($inst['nombre'] ?? ''), ' ·'), 0, 2))) ?>
                          <?php endif; ?>
                        </div>
                        <div>
                          <strong style="display: block;"><?= htmlspecialchars($inst['nombre'] ?? '') ?></strong>
                          <span style="font-size: 12px; color: var(--texto-sec);"><?= htmlspecialchars($inst['subtitulo'] ?? '') ?></span>
                        </div>
                      </div>
                    </td>
                    <td style="<?= $inst['sin_admin'] ? 'color:var(--ambar); font-weight:600;' : '' ?>"><?= htmlspecialchars($inst['administrador'] ?? '') ?></td>
                    <td><?= htmlspecialchars((string)($inst['alumnos'] ?? 0)) ?></td>
                    <td><span class="badge-estado"><span class="status-dot"></span><?= htmlspecialchars($inst['estatus'] ?? '') ?></span></td>
                    <td><a href="?estatus=<?= $estatus_filtro ?>&inst=<?= (int)$inst['id_institucion'] ?>" class="btn btn-secondary btn-sm" title="Agregar centro a esta institución">+ Centro</a></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </section>

        <aside class="card">
          <h2 class="card-title" style="margin-bottom: 2px;">Nuevo centro educativo</h2>
          <p class="notif-desc" style="margin-bottom: 14px;">Queda activo al guardarlo.</p>

          <form method="post">
            <?= csrf_campo() ?>
            <input type="hidden" name="accion" value="centro">
            <div style="margin-bottom: 12px;">
              <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Institución *</label>
              <select name="id_institucion" required style="width: 100%; padding: 8px 10px; border: 1px solid var(--borde); border-radius: 6px;">
                <option value="">Elige…</option>
                <?php foreach ($lista_inst as $li): if ($li['estatus'] !== 'activa') continue; ?>
                  <option value="<?= $li['id_institucion'] ?>" <?= (int)$nuevo_centro['id_institucion'] === (int)$li['id_institucion'] ? 'selected' : '' ?>><?= e($li['siglas'] . ' · ' . $li['nombre']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div style="margin-bottom: 12px;">
              <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Nombre del centro *</label>
              <input type="text" name="nombre_centro" required maxlength="150" value="<?= htmlspecialchars($nuevo_centro['nombre_centro']) ?>" style="width: 100%; padding: 8px 10px; border: 1px solid var(--borde); border-radius: 6px;">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
              <div>
                <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Siglas *</label>
                <input type="text" name="siglas" required maxlength="20" value="<?= htmlspecialchars($nuevo_centro['siglas']) ?>" style="width: 100%; padding: 8px 10px; border: 1px solid var(--borde); border-radius: 6px;">
              </div>
              <div>
                <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">C.P. *</label>
                <input type="text" name="cp" required pattern="[0-9]{5}" maxlength="5" inputmode="numeric" value="<?= htmlspecialchars($nuevo_centro['cp']) ?>" style="width: 100%; padding: 8px 10px; border: 1px solid var(--borde); border-radius: 6px;">
              </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
              <div>
                <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Ciudad *</label>
                <input type="text" name="ciudad" required maxlength="80" value="<?= htmlspecialchars($nuevo_centro['ciudad']) ?>" style="width: 100%; padding: 8px 10px; border: 1px solid var(--borde); border-radius: 6px;">
              </div>
              <div>
                <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Estado *</label>
                <select name="id_estado" required style="width: 100%; padding: 8px 10px; border: 1px solid var(--borde); border-radius: 6px;"><option value="">Elige…</option><?= opciones($estados, $nuevo_centro['id_estado']) ?></select>
              </div>
            </div>

            <div style="margin-bottom: 12px;">
              <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Dominio de correo</label>
              <input type="text" name="dominio_correo" placeholder="alumno.ipn.mx" value="<?= htmlspecialchars($nuevo_centro['dominio_correo']) ?>" style="width: 100%; padding: 8px 10px; border: 1px solid var(--borde); border-radius: 6px;">
              <div style="font-size: 11px; color: var(--texto-sec); margin-top: 3px;">Los alumnos con este dominio se validan solos.</div>
            </div>

            <div style="margin-bottom: 14px;">
              <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Administrador del centro</label>
              <input type="email" name="correo_responsable" placeholder="opcional" value="<?= htmlspecialchars($nuevo_centro['correo_responsable']) ?>" style="width: 100%; padding: 8px 10px; border: 1px solid var(--borde); border-radius: 6px;">
              <div style="font-size: 11px; color: var(--texto-sec); margin-top: 3px;">Le enviaremos una invitación para crear su contraseña.</div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Guardar centro</button>
          </form>
        </aside>
      </div>

      <section class="card" style="margin-top:18px;">
        <h2 class="card-title">Estatus de las instituciones</h2>
        <p class="notif-desc" style="margin-bottom:10px;">Una institución inactiva deja de aparecer en el registro de alumnos y en la portada.</p>
        <div style="display:flex; flex-wrap:wrap; gap:8px;">
          <?php foreach ($lista_inst as $li): ?>
            <form method="post" style="margin:0;"><?= csrf_campo() ?><input type="hidden" name="accion" value="estatus_inst"><input type="hidden" name="id" value="<?= $li['id_institucion'] ?>">
              <button class="btn btn-secondary btn-sm" onclick="return confirm('¿Cambiar el estatus de <?= e($li['siglas']) ?>?')"><?= e($li['siglas']) ?> · <?= $li['estatus'] === 'activa' ? 'Desactivar' : 'Activar' ?></button></form>
          <?php endforeach; ?>
        </div>
      </section>

      <dialog id="dlg-inst" style="border:1px solid var(--borde); border-radius:10px; padding:22px; width:380px;">
        <form method="post">
          <?= csrf_campo() ?><input type="hidden" name="accion" value="institucion">
          <h2 class="card-title">Nueva institución</h2>
          <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Nombre *</label>
          <input name="nombre" required maxlength="150" style="width: 100%; padding: 8px 10px; border: 1px solid var(--borde); border-radius: 6px;">
          <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;" >Siglas *</label>
          <input name="siglas" required maxlength="20" style="width: 100%; padding: 8px 10px; border: 1px solid var(--borde); border-radius: 6px;">
          <div style="display:flex; gap:8px; justify-content:flex-end; margin-top:14px;">
            <button type="button" class="btn btn-secondary" onclick="this.closest('dialog').close()">Cancelar</button>
            <button class="btn btn-primary">Registrar</button>
          </div>
        </form>
      </dialog>
    <?php include 'css/layout_fin.php'; ?>
