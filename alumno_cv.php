<?php
// conexion a base de datos?

$tab = $_GET['tab'] ?? 'datos';
if (!in_array($tab, ['datos', 'experiencia', 'idiomas'])) {
    $tab = 'datos';
}

$mensaje_guardado = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // base de datos para escribir?
    $mensaje_guardado = true;
}

// base de datos del alumno y su cv
$alumno = [
    'iniciales'       => '',
    'nombre_completo' => '',
    'telefono'        => '',
    'boleta'          => '',
    'ubicacion'       => '',
    'centro'          => '',
    'institucion'     => '',
    'plan'            => '',
    'estatus'         => '',
    'perfil'          => '',
    'objetivo'        => '',
    'linkedin'        => '',
    'github'          => '',
    'cv_porcentaje'   => 0,
    'cv_actualizado'  => 'Sin actualizar',
    'cv_visible'      => true,
];

$experiencias = [];

$habilidades_cv = [];

$idiomas_cv = [];

$certificaciones_cv = [];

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
        <!-- a vista previa -->
        <button type="button" class="btn btn-secondary">Vista previa</button>
        <button type="submit" form="form-cv" class="btn btn-primary">Guardar cambios</button>
    </div>
</div>

<?php if ($mensaje_guardado): ?>
    <div class="callout callout-verde" style="margin-bottom: 16px;">
        ✓ Cambios guardados correctamente.
    </div>
<?php endif; ?>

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
        <?php if ($tab === 'datos'): ?>
            <div class="card">
                <div class="card-title-row">
                    <div>
                        <h2>Datos personales</h2>
                        <p class="help-text">Los datos validados por tu escuela no se pueden editar aquí.</p>
                    </div>
                    <span class="badge-status badge-green">✓ Validado por escuela</span>
                </div>

                <div style="display:flex; align-items:center; gap:14px; margin-bottom:18px;">
                    <div class="avatar-circle" style="width:52px; height:52px; font-size:18px;">
                        <?php echo htmlspecialchars($alumno['iniciales'] ?: 'AL'); ?>
                    </div>
                    <button type="button" class="btn btn-secondary btn-sm">Cambiar foto</button>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Nombre completo</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($alumno['nombre_completo']); ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label>Teléfono</label>
                        <input type="text" name="telefono" class="form-control" value="<?php echo htmlspecialchars($alumno['telefono']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Boleta</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($alumno['boleta']); ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label>Ciudad y estado</label>
                        <input type="text" name="ubicacion" class="form-control" value="<?php echo htmlspecialchars($alumno['ubicacion']); ?>">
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
                            <!-- base de datos estatus academicos -->
                            <option value="">Seleccionar estatus...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Perfil de egreso <span class="req">*</span></label>
                        <select name="perfil" class="form-control">
                            <!-- base de datos perfiles de egreso -->
                            <option value="">Seleccionar perfil...</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Objetivo profesional</label>
                    <textarea name="objetivo" rows="2" maxlength="500" class="form-control"><?php echo htmlspecialchars($alumno['objetivo']); ?></textarea>
                    <div class="help-text">Máximo 500 caracteres</div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>LinkedIn</label>
                        <input type="text" name="linkedin" class="form-control" value="<?php echo htmlspecialchars($alumno['linkedin']); ?>">
                    </div>
                    <div class="form-group">
                        <label>GitHub o portafolio</label>
                        <input type="text" name="github" class="form-control" value="<?php echo htmlspecialchars($alumno['github']); ?>">
                    </div>
                </div>
            </div>

        <?php elseif ($tab === 'experiencia'): ?>
            <div class="card">
                <div class="card-title-row">
                    <h2>Experiencia</h2>
                    <button type="button" class="btn btn-secondary btn-sm">+ Agregar</button>
                </div>

                <?php if (empty($experiencias)): ?>
                    <p class="help-text">Aún no hay experiencias registradas en la base de datos.</p>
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
                                <p style="font-size:14px; margin-top:6px;"><?php echo htmlspecialchars($exp['descripcion']); ?></p>
                            </div>
                        </div>
                        <div>
                            <a href="#" style="font-size:13px; font-weight:600;">Editar</a>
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
                                <td colspan="4" class="help-text">Sin habilidades cargadas desde la base de datos.</td>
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
                                <td><span style="color:var(--texto-sec); cursor:pointer;">×</span></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div style="display:flex; gap:10px; margin-top:16px;">
                    <!-- base de datos catalogo_habilidades -->
                    <input type="text" name="nueva_habilidad" class="form-control" placeholder="Agregar habilidad del catálogo...">
                    <button type="button" class="btn btn-secondary">+ Agregar</button>
                </div>
            </div>

        <?php else: ?>
            <div class="card">
                <div class="card-title-row">
                    <h2>Idiomas</h2>
                    <button type="button" class="btn btn-secondary btn-sm">+ Agregar</button>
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
                                <td colspan="4" class="help-text">Sin idiomas registrados en la base de datos.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($idiomas_cv as $idio): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($idio['idioma']); ?></strong></td>
                                <td><span class="chip"><?php echo htmlspecialchars($idio['nivel']); ?></span></td>
                                <td><?php echo htmlspecialchars($idio['certificacion']); ?></td>
                                <td><a href="#" style="font-size:13px; font-weight:600;">Editar</a></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div class="callout">
                    <strong>ℹ Sugerencia de compatibilidad</strong><br>
                    <!-- base de datos idiomas a vacantes activas -->
                    Mantén actualizado tu nivel MCER para mejorar tu porcentaje de coincidencia.
                </div>
            </div>

            <div class="card">
                <div class="card-title-row">
                    <h2>Certificaciones y cursos</h2>
                    <button type="button" class="btn btn-secondary btn-sm">+ Agregar</button>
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
                            <a href="<?php echo htmlspecialchars($cert['url_credencial'] ?? '#'); ?>">Ver credencial</a> · <a href="#">Editar</a>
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
            <p class="help-text" style="margin-bottom:12px;">Se adjunta además de tus datos. Máximo 5 MB.</p>
            <label style="display:block; border:1px dashed var(--borde); border-radius:6px; padding:22px 14px; text-align:center; background-color:var(--fondo); cursor:pointer;">
                <input type="file" name="cv_pdf" form="form-cv" accept="application/pdf" style="display:none;">
                <div style="font-size:18px; margin-bottom:4px;">↑</div>
                <strong style="font-size:13px;">Arrastra tu PDF aquí</strong>
                <div class="help-text">o búscalo en tu equipo</div>
            </label>
        </div>

        <div class="callout">
            <strong>★ Captura tus habilidades e idiomas</strong><br>
            Las empresas comparan sus requisitos con tus datos, no con el PDF.
        </div>
    </div>
</div>

<?php include 'css/layout_fin.php'; ?>