<?php
/* VISTA 12 · BOLSA DE VACANTES — Andrés. Conectada a la base por Kukulkán Nexus.
   Modelo de búsqueda del alumno: solo vacantes publicadas dirigidas a su centro. */
require_once __DIR__ . '/includes/app.php';
requerir_rol('alumno_egresado');
$al = alumno_actual();

$MODALIDADES = ['Presencial' => 'presencial', 'Híbrido' => 'hibrido', 'Remoto' => 'remoto'];
$CONTRATOS   = ['Prácticas' => 'practicas', 'Medio tiempo' => 'medio_tiempo', 'Proyecto' => 'proyecto', 'Tiempo completo' => 'tiempo_completo'];

$q           = trim($_GET['q'] ?? '');
$modalidades = array_values(array_intersect((array)($_GET['modalidad'] ?? []), array_keys($MODALIDADES)));
$contrato    = isset($CONTRATOS[$_GET['contrato'] ?? '']) ? $_GET['contrato'] : '';
$sueldo_min  = isset($_GET['sueldo']) ? (int)$_GET['sueldo'] : 0;
$id_hab      = (int)($_GET['habilidad'] ?? 0);
$id_empresa  = (int)($_GET['empresa'] ?? 0);
$solo_perfil = isset($_GET['solo_perfil']);
$compat_70   = isset($_GET['compat_70']);
$orden       = in_array($_GET['orden'] ?? '', ['compatibilidad', 'sueldo', 'recientes'], true) ? $_GET['orden'] : 'compatibilidad';
$pagina      = max(1, (int)($_GET['p'] ?? 1));
$POR_PAGINA  = 8;

$habilidades = filas('SELECT id_habilidad, nombre_habilidad FROM habilidad ORDER BY nombre_habilidad');
$guardadas   = array_column(filas('SELECT id_vacante FROM vacante_guardada WHERE id_egresado = ?', [$al['id_egresado']]), 'id_vacante');

$total_vacantes_centro = 0;
$resultados = [];
$total_filtrado = 0;
if ($al['estatus_validacion'] === 'aprobado') {
    $total_vacantes_centro = buscar_vacantes(['id_centro' => $al['id_centro']], 1)['total'];
    $r = buscar_vacantes([
        'id_centro'     => $al['id_centro'],
        'id_egresado'   => $al['id_egresado'],
        'texto'         => $q,
        'modalidad'     => array_map(fn($m) => $MODALIDADES[$m], $modalidades),
        'tipo_contrato' => $contrato ? $CONTRATOS[$contrato] : null,
        'sueldo_min'    => $sueldo_min,
        'id_habilidad'  => $id_hab,
        'id_empresa'    => $id_empresa,
        'id_perfil'     => $solo_perfil ? $al['id_perfil'] : null,
        'match_min'     => $compat_70 ? 70 : null,
        'orden'         => ['compatibilidad' => 'match', 'sueldo' => 'sueldo', 'recientes' => 'recientes'][$orden],
    ], $POR_PAGINA, ($pagina - 1) * $POR_PAGINA);
    $total_filtrado = $r['total'];
    foreach ($r['filas'] as $v) {
        $resultados[] = [
            'id'             => $v['id_vacante'],
            'titulo'         => $v['titulo'],
            'nueva'          => $v['fecha_publicacion'] && strtotime($v['fecha_publicacion']) >= strtotime('-3 days'),
            'empresa'        => $v['empresa'],
            'sector'         => $v['sector'],
            'siglas'         => siglas_empresa($v['empresa']),
            'color'          => color_empresa((int)$v['id_empresa']),
            'ubicacion'      => $v['ubicacion'],
            'modalidad'      => etiqueta($v['modalidad']),
            'contrato'       => etiqueta($v['tipo_contrato']),
            'sueldo_texto'   => rango_sueldo($v['sueldo_min'], $v['sueldo_max']),
            'publicada'      => 'publicada ' . hace($v['fecha_publicacion']),
            'tags'           => array_slice($v['lista_habilidades'], 0, 4),
            'compatibilidad' => (int)$v['porcentaje'],
        ];
    }
}
$paginas = max(1, (int)ceil($total_filtrado / $POR_PAGINA));

/** URL con los filtros actuales cambiando o quitando uno. */
function url_filtros(array $cambios): string
{
    $q = array_merge($_GET, $cambios);
    foreach ($q as $k => $v) {
        if ($v === null || $v === '' || $v === []) unset($q[$k]);
    }
    return 'alumno_vacantes.php' . ($q ? '?' . http_build_query($q) : '');
}

$titulo_pagina = 'Bolsa de vacantes';
$breadcrumb_actual = 'Mi espacio / <span>Bolsa de vacantes</span>';
$menu_activo = 'vacantes';

include 'css/layout_inicio.php';
?>

<div class="view-header">
    <div>
        <div class="eyebrow"><?php echo (int)$total_vacantes_centro; ?> VACANTES DISPONIBLES</div>
        <h1>Bolsa de vacantes</h1>
        <p class="view-subtitle">Ordenadas por tu compatibilidad. Solo ves las vacantes dirigidas a tu centro o a tu perfil.</p>
    </div>
    <form method="get" action="alumno_vacantes.php" class="header-actions">
        <?php foreach (array_diff_key($_GET, ['orden' => 1, 'p' => 1]) as $k => $val): foreach ((array)$val as $vv): ?>
            <input type="hidden" name="<?php echo e($k) . (is_array($val) ? '[]' : ''); ?>" value="<?php echo e($vv); ?>">
        <?php endforeach; endforeach; ?>
        <select name="orden" class="form-control" onchange="this.form.submit()" style="width:240px;">
            <option value="compatibilidad" <?php echo ($orden === 'compatibilidad') ? 'selected' : ''; ?>>Ordenar: mayor compatibilidad</option>
            <option value="sueldo" <?php echo ($orden === 'sueldo') ? 'selected' : ''; ?>>Ordenar: mayor sueldo</option>
            <option value="recientes" <?php echo ($orden === 'recientes') ? 'selected' : ''; ?>>Ordenar: más recientes</option>
        </select>
    </form>
</div>

<div class="grid-sidebar-left">
    <aside class="card">
        <form method="get" action="alumno_vacantes.php">
            <input type="hidden" name="orden" value="<?php echo e($orden); ?>">
            <div class="card-title-row">
                <h3>Filtros</h3>
                <a href="alumno_vacantes.php" style="font-size:12px; color:var(--texto-sec);">Limpiar</a>
            </div>

            <div class="form-group">
                <label>Puesto o palabra clave</label>
                <input type="text" name="q" class="form-control" value="<?php echo htmlspecialchars($q); ?>" placeholder="Ej. frontend, SQL">
            </div>

            <div class="form-group">
                <label>Modalidad</label>
                <?php foreach (['Presencial', 'Híbrido', 'Remoto'] as $mod): ?>
                    <label style="font-weight:400; display:flex; align-items:center; gap:8px; margin-bottom:6px;">
                        <input type="checkbox" name="modalidad[]" value="<?php echo $mod; ?>"
                            <?php echo in_array($mod, $modalidades) ? 'checked' : ''; ?>
                            style="accent-color:var(--marino);">
                        <?php echo $mod; ?>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="form-group">
                <label>Tipo de contratación</label>
                <div style="display:flex; flex-wrap:wrap; gap:6px;">
                    <?php foreach (['Prácticas', 'Medio tiempo', 'Proyecto', 'Tiempo completo'] as $tipo): ?>
                        <label style="cursor:pointer;">
                            <input type="radio" name="contrato" value="<?php echo $tipo; ?>" <?php echo ($contrato === $tipo) ? 'checked' : ''; ?> style="display:none;">
                            <span class="pill-tab <?php echo ($contrato === $tipo) ? 'active' : ''; ?>" style="display:inline-block; padding:5px 10px;">
                                <?php echo $tipo; ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-group">
                <label>Sueldo mínimo mensual: <strong>$<?php echo number_format($sueldo_min); ?></strong></label>
                <input type="range" name="sueldo" min="0" max="40000" step="2000" value="<?php echo $sueldo_min; ?>" style="width:100%; accent-color:var(--marino);" oninput="this.previousElementSibling.querySelector('strong').textContent = '$' + Number(this.value).toLocaleString('en-US')">
                <div style="display:flex; justify-content:space-between; font-size:11px; color:var(--texto-sec);">
                    <span>$0</span><span>$12,000</span><span>$40,000+</span>
                </div>
            </div>

            <div class="form-group">
                <label>Habilidades</label>
                <div style="display:flex; flex-wrap:wrap; gap:6px;">
                    <select name="habilidad" class="form-control">
                        <option value="">Cualquier habilidad</option>
                        <?php foreach ($habilidades as $h): ?>
                            <option value="<?php echo $h['id_habilidad']; ?>" <?php echo $id_hab == $h['id_habilidad'] ? 'selected' : ''; ?>><?php echo e($h['nombre_habilidad']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group" style="border-top:1px solid var(--borde); padding-top:12px;">
                <label style="display:flex; justify-content:space-between; align-items:center; font-weight:500;">
                    <span>Solo de mi perfil</span>
                    <input type="checkbox" name="solo_perfil" <?php echo $solo_perfil ? 'checked' : ''; ?> style="accent-color:var(--marino);">
                </label>
                <label style="display:flex; justify-content:space-between; align-items:center; font-weight:500; margin-top:8px;">
                    <span>Compatibilidad ≥ 70%</span>
                    <input type="checkbox" name="compat_70" <?php echo $compat_70 ? 'checked' : ''; ?> style="accent-color:var(--marino);">
                </label>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">Aplicar filtros</button>
        </form>
    </aside>

    <div>
        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin-bottom:14px;">
            <?php foreach ($modalidades as $m): ?>
                <a class="chip" href="<?php echo e(url_filtros(['modalidad' => array_values(array_diff($modalidades, [$m])), 'p' => null])); ?>"><?php echo htmlspecialchars($m); ?> ×</a>
            <?php endforeach; ?>
            <?php if ($contrato !== ''): ?>
                <a class="chip" href="<?php echo e(url_filtros(['contrato' => null, 'p' => null])); ?>"><?php echo htmlspecialchars($contrato); ?> ×</a>
            <?php endif; ?>
            <?php if ($sueldo_min > 0): ?>
                <a class="chip" href="<?php echo e(url_filtros(['sueldo' => null, 'p' => null])); ?>">≥ $<?php echo number_format($sueldo_min); ?> ×</a>
            <?php endif; ?>
            <?php if ($q !== ''): ?><a class="chip" href="<?php echo e(url_filtros(['q' => null, 'p' => null])); ?>">“<?php echo e($q); ?>” ×</a><?php endif; ?>
            <?php if ($id_hab): ?><a class="chip" href="<?php echo e(url_filtros(['habilidad' => null, 'p' => null])); ?>"><?php echo e(valor('SELECT nombre_habilidad FROM habilidad WHERE id_habilidad = ?', [$id_hab])); ?> ×</a><?php endif; ?>
            <?php if ($id_empresa): ?><a class="chip" href="<?php echo e(url_filtros(['empresa' => null, 'p' => null])); ?>"><?php echo e(valor('SELECT nombre_comercial FROM empresa WHERE id_empresa = ?', [$id_empresa])); ?> ×</a><?php endif; ?>
            <?php if ($solo_perfil): ?><a class="chip" href="<?php echo e(url_filtros(['solo_perfil' => null, 'p' => null])); ?>">Mi perfil ×</a><?php endif; ?>
            <?php if ($compat_70): ?><a class="chip" href="<?php echo e(url_filtros(['compat_70' => null, 'p' => null])); ?>">≥ 70% ×</a><?php endif; ?>
            <span class="help-text">· <?php echo $total_filtrado; ?> resultado<?php echo $total_filtrado == 1 ? '' : 's'; ?></span>
        </div>

        <?php if (empty($resultados)): ?>
            <div class="card">
                <?php if ($al['estatus_validacion'] !== 'aprobado'): ?>
                    <h3>Tu cuenta aún no está validada</h3>
                    <p class="help-text" style="margin-top:6px;">Verás las vacantes de tu centro cuando tu escuela apruebe tu cuenta.</p>
                <?php else: ?>
                    <h3>No hay vacantes con esos filtros</h3>
                    <p class="help-text" style="margin-top:6px;">Quita algún filtro o <a href="alumno_vacantes.php">limpia la búsqueda</a>.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($resultados as $vac): ?>
            <article class="card" style="display:flex; justify-content:space-between; align-items:center; gap:16px;">
                <div style="display:flex; gap:14px; align-items:flex-start;">
                    <div class="company-logo" style="background:<?php echo $vac['color']; ?>;color:#fff">
                        <?php echo htmlspecialchars($vac['siglas'] ?? 'EM'); ?>
                    </div>
                    <div>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <!-- vista 13 de Detalle de vacante -->
                            <a href="alumno_vacante_detalle.php?id=<?php echo (int)$vac['id']; ?>" style="font-size:16px; font-weight:700; color:var(--texto);">
                                <?php echo htmlspecialchars($vac['titulo']); ?>
                            </a>
                            <?php if (!empty($vac['nueva'])): ?>
                                <span class="badge-status badge-green">• Nueva</span>
                            <?php endif; ?>
                        </div>
                        <div style="font-size:13px; color:var(--texto-sec); margin-top:2px;">
                            <?php echo htmlspecialchars($vac['empresa'] . ' · ' . $vac['sector']); ?>
                        </div>
                        <div style="font-size:13px; color:var(--texto-sec); margin-top:6px;">
                            📍 <?php echo htmlspecialchars($vac['ubicacion']); ?> ·
                            💼 <?php echo htmlspecialchars($vac['modalidad'] . ' · ' . strtolower($vac['contrato'])); ?> ·
                            <strong><?php echo htmlspecialchars($vac['sueldo_texto']); ?></strong> ·
                            <span><?php echo htmlspecialchars($vac['publicada']); ?></span>
                        </div>
                        <div style="display:flex; flex-wrap:wrap; gap:6px; margin-top:10px;">
                            <?php foreach (($vac['tags'] ?? []) as $tag): ?>
                                <span class="badge-status badge-neutral"><?php echo htmlspecialchars($tag); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div style="display:flex; align-items:center; gap:12px;">
                    <!-- vista 13 de Detalle de vacante -->
                    <a href="alumno_vacante_detalle.php?id=<?php echo (int)$vac['id']; ?>" class="compat-box">
                        <div class="compat-num"><?php echo (int)$vac['compatibilidad']; ?>%</div>
                        <div class="compat-label">compatible</div>
                        <div class="progress-track">
                            <div class="progress-fill" style="width:<?php echo (int)$vac['compatibilidad']; ?>%;"></div>
                        </div>
                    </a>
                    <!-- vista 15 de Guardar vacante -->
                    <form method="post" action="alumno_guardar.php" style="margin:0">
                        <?php echo csrf_campo(); ?>
                        <input type="hidden" name="id_vacante" value="<?php echo (int)$vac['id']; ?>">
                        <input type="hidden" name="volver" value="<?php echo e(url_filtros([])); ?>">
                        <?php $g = in_array($vac['id'], $guardadas); ?>
                        <button title="<?php echo $g ? 'Quitar de guardadas' : 'Guardar vacante'; ?>" style="border:0;background:none;font-size:18px;color:var(--texto-sec);cursor:pointer;"><?php echo $g ? '★' : '☆'; ?></button>
                    </form>
                </div>
            </article>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($paginas > 1): ?>
        <div style="display:flex; justify-content:center; gap:6px; margin-top:20px;">
            <?php if ($pagina > 1): ?><a class="pill-tab" href="<?php echo e(url_filtros(['p' => $pagina - 1])); ?>">←</a><?php endif; ?>
            <?php for ($n = 1; $n <= $paginas; $n++): ?>
                <a class="pill-tab <?php echo $n === $pagina ? 'active' : ''; ?>" href="<?php echo e(url_filtros(['p' => $n])); ?>"><?php echo $n; ?></a>
            <?php endfor; ?>
            <?php if ($pagina < $paginas): ?><a class="pill-tab" href="<?php echo e(url_filtros(['p' => $pagina + 1])); ?>">→</a><?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'css/layout_fin.php'; ?>