<?php
// conexion a base de datos?

$q           = trim($_GET['q'] ?? '');
$modalidades = $_GET['modalidad'] ?? [];
$contrato    = $_GET['contrato'] ?? '';
$sueldo_min  = isset($_GET['sueldo']) ? (int)$_GET['sueldo'] : 0;
$solo_perfil = isset($_GET['solo_perfil']);
$compat_70   = isset($_GET['compat_70']);
$orden       = $_GET['orden'] ?? 'compatibilidad';

// base de datos pa leer y guardar?
// y vista 15 de Vacantes guardadas

$total_vacantes_centro = 0;
$resultados = [];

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
                <input type="range" name="sueldo" min="0" max="40000" step="2000" value="<?php echo $sueldo_min; ?>" style="width:100%; accent-color:var(--marino);">
                <div style="display:flex; justify-content:space-between; font-size:11px; color:var(--texto-sec);">
                    <span>$0</span><span>$12,000</span><span>$40,000+</span>
                </div>
            </div>

            <div class="form-group">
                <label>Habilidades</label>
                <div style="display:flex; flex-wrap:wrap; gap:6px;">
                    <!-- base de datos habilidades filtradas -->
                    <span class="badge-status badge-neutral">+ agregar</span>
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
                <span class="chip"><?php echo htmlspecialchars($m); ?> ×</span>
            <?php endforeach; ?>
            <?php if ($contrato !== ''): ?>
                <span class="chip"><?php echo htmlspecialchars($contrato); ?> ×</span>
            <?php endif; ?>
            <?php if ($sueldo_min > 0): ?>
                <span class="chip">≥ $<?php echo number_format($sueldo_min); ?> ×</span>
            <?php endif; ?>
            <span class="help-text">· <?php echo count($resultados); ?> resultados</span>
        </div>

        <?php if (empty($resultados)): ?>
            <div class="card">
                <h3>Sin vacantes cargadas</h3>
                <p class="help-text" style="margin-top:6px;">
                    Conecta la consulta SQL en <code>alumno_vacantes.php</code> para listar las vacantes activas.
                </p>
            </div>
        <?php else: ?>
            <?php foreach ($resultados as $vac): ?>
            <article class="card" style="display:flex; justify-content:space-between; align-items:center; gap:16px;">
                <div style="display:flex; gap:14px; align-items:flex-start;">
                    <div class="company-logo <?php echo htmlspecialchars($vac['color_logo'] ?? ''); ?>">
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
                    <span style="font-size:18px; color:var(--texto-sec); cursor:pointer;" title="Guardar vacante">☆</span>
                </div>
            </article>
            <?php endforeach; ?>
        <?php endif; ?>

        <div style="display:flex; justify-content:center; gap:6px; margin-top:20px;">
            <span class="pill-tab">←</span>
            <span class="pill-tab active">1</span>
            <span class="pill-tab">2</span>
            <span class="pill-tab">3</span>
            <span class="pill-tab">→</span>
        </div>
    </div>
</div>

<?php include 'css/layout_fin.php'; ?>