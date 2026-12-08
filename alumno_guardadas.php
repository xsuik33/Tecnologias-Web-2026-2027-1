<?php
/* Vacantes guardadas (nuevo; el menú del alumno ya la enlazaba como "Guardadas").
   Usa el layout y las clases de Andrés. */
require_once __DIR__ . '/includes/app.php';
requerir_rol('alumno_egresado');
$al = alumno_actual();

$guardadas = filas("SELECT v.*, em.nombre_comercial AS empresa, em.sector, g.fecha AS fecha_guardada,
                           fn_porcentaje_match(v.id_vacante, :e) AS porcentaje,
                           EXISTS (SELECT 1 FROM postulacion p WHERE p.id_vacante = v.id_vacante AND p.id_egresado = :e) AS postulado
                      FROM vacante_guardada g JOIN vacante v USING (id_vacante) JOIN empresa em USING (id_empresa)
                     WHERE g.id_egresado = :e ORDER BY g.fecha DESC", ['e' => $al['id_egresado']]);

$titulo_pagina = 'Guardadas';
$breadcrumb_actual = 'Mi espacio / <span>Guardadas</span>';
$menu_activo = 'guardadas';
include 'css/layout_inicio.php';
?>

<div class="view-header">
    <div>
        <div class="eyebrow"><?php echo count($guardadas); ?> VACANTES</div>
        <h1>Vacantes guardadas</h1>
        <p class="view-subtitle">Las que marcaste con ☆ para revisarlas después. Si una cierra, aquí te lo indicamos.</p>
    </div>
</div>

<?php if (!$guardadas): ?>
    <div class="card">
        <h3>Aún no guardas vacantes</h3>
        <p class="help-text" style="margin-top:6px;">En la <a href="alumno_vacantes.php">bolsa de vacantes</a> presiona ☆ para guardar las que te interesen.</p>
    </div>
<?php endif; ?>

<?php foreach ($guardadas as $v):
    $vigente = $v['estatus'] === 'publicada' && (!$v['fecha_cierre'] || $v['fecha_cierre'] >= date('Y-m-d'));
    $dias = dias_restantes($v['fecha_cierre']); ?>
<article class="card" style="display:flex; justify-content:space-between; align-items:center; gap:16px;">
    <div style="display:flex; gap:14px; align-items:flex-start;">
        <div class="company-logo" style="background:<?php echo color_empresa((int)$v['id_empresa']); ?>; color:#fff;"><?php echo e(siglas_empresa($v['empresa'])); ?></div>
        <div>
            <div style="display:flex; align-items:center; gap:8px;">
                <a href="alumno_vacante_detalle.php?id=<?php echo (int)$v['id_vacante']; ?>" style="font-size:16px; font-weight:700; color:var(--texto);"><?php echo e($v['titulo']); ?></a>
                <?php if (!$vigente): ?><span class="badge-status badge-neutral">Cerrada</span>
                <?php elseif ($dias !== null && $dias <= 3): ?><span class="badge-status badge-amber">Cierra en <?php echo $dias; ?> d</span><?php endif; ?>
                <?php if ($v['postulado']): ?><span class="badge-status badge-green">✓ Postulado</span><?php endif; ?>
            </div>
            <div style="font-size:13px; color:var(--texto-sec); margin-top:2px;"><?php echo e($v['empresa'] . ' · ' . $v['sector']); ?></div>
            <div style="font-size:13px; color:var(--texto-sec); margin-top:6px;">
                📍 <?php echo e($v['ubicacion']); ?> · 💼 <?php echo e(etiqueta($v['modalidad']) . ' · ' . mb_strtolower(etiqueta($v['tipo_contrato']))); ?> ·
                <strong><?php echo rango_sueldo($v['sueldo_min'], $v['sueldo_max']); ?></strong> · guardada <?php echo e(hace($v['fecha_guardada'])); ?>
            </div>
        </div>
    </div>
    <div style="display:flex; align-items:center; gap:12px;">
        <div class="compat-box">
            <div class="compat-num"><?php echo (int)$v['porcentaje']; ?>%</div>
            <div class="compat-label">compatible</div>
            <div class="progress-track"><div class="progress-fill" style="width:<?php echo (int)$v['porcentaje']; ?>%;"></div></div>
        </div>
        <form method="post" action="alumno_guardar.php" style="margin:0">
            <?php echo csrf_campo(); ?>
            <input type="hidden" name="id_vacante" value="<?php echo (int)$v['id_vacante']; ?>">
            <input type="hidden" name="volver" value="alumno_guardadas.php">
            <button class="btn btn-secondary btn-sm" title="Quitar de guardadas">★ Quitar</button>
        </form>
    </div>
</article>
<?php endforeach; ?>

<?php include 'css/layout_fin.php'; ?>
