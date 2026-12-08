<?php
/* ==========================================================================
   includes/consultas.php — consultas que usan varias vistas.
   Aquí viven los modelos de búsqueda de vacantes para no repetir SQL.
   ========================================================================== */

/**
 * Modelo de búsqueda de vacantes. Todos los filtros son opcionales y se
 * combinan con AND. Solo devuelve vacantes publicadas y vigentes.
 *
 *  texto         puesto, descripción o habilidad (sin distinguir acentos)
 *  id_institucion vacantes dirigidas a algún centro de esa institución
 *  ubicacion     ciudad o estado escrito libremente
 *  id_centro     solo vacantes dirigidas a ese centro (bolsa del alumno)
 *  modalidad, tipo_contrato, sueldo_min, id_habilidad, id_perfil
 *  id_egresado   si viene, calcula el % de coincidencia con su CV
 *  orden         recientes | sueldo | match
 */
function buscar_vacantes(array $f, int $limite = 20, int $desde = 0): array
{
    $donde = ["v.estatus = 'publicada'", '(v.fecha_cierre IS NULL OR v.fecha_cierre >= CURRENT_DATE)'];
    $p = [];

    if (($t = trim($f['texto'] ?? '')) !== '') {
        $donde[] = "(f_unaccent(lower(v.titulo || ' ' || v.descripcion)) LIKE f_unaccent(lower(:texto))
                     OR EXISTS (SELECT 1 FROM requisito_habilidad rh JOIN habilidad h USING (id_habilidad)
                                 WHERE rh.id_vacante = v.id_vacante
                                   AND f_unaccent(lower(h.nombre_habilidad)) LIKE f_unaccent(lower(:texto))))";
        $p['texto'] = '%' . $t . '%';
    }
    if (!empty($f['id_institucion'])) {
        $donde[] = 'EXISTS (SELECT 1 FROM vacante_centro vc JOIN centro_educativo c USING (id_centro)
                             WHERE vc.id_vacante = v.id_vacante AND c.id_institucion = :inst)';
        $p['inst'] = (int)$f['id_institucion'];
    }
    if (($u = trim($f['ubicacion'] ?? '')) !== '') {
        $donde[] = "(f_unaccent(lower(v.ubicacion)) LIKE f_unaccent(lower(:ubic)) OR f_unaccent(lower(es.nombre)) LIKE f_unaccent(lower(:ubic)))";
        $p['ubic'] = '%' . $u . '%';
    }
    if (!empty($f['id_centro'])) {
        $donde[] = 'EXISTS (SELECT 1 FROM vacante_centro vc WHERE vc.id_vacante = v.id_vacante AND vc.id_centro = :centro)';
        $p['centro'] = (int)$f['id_centro'];
    }
    if (!empty($f['modalidad'])) {
        $donde[] = 'v.modalidad = ANY (string_to_array(:modalidad, \',\'))';
        $p['modalidad'] = implode(',', (array)$f['modalidad']);
    }
    if (!empty($f['tipo_contrato'])) {
        $donde[] = 'v.tipo_contrato = ANY (string_to_array(:contrato, \',\'))';
        $p['contrato'] = implode(',', (array)$f['tipo_contrato']);
    }
    if (!empty($f['sueldo_min'])) {
        $donde[] = 'v.sueldo_max >= :sueldo';
        $p['sueldo'] = (float)$f['sueldo_min'];
    }
    if (!empty($f['id_habilidad'])) {
        $donde[] = 'EXISTS (SELECT 1 FROM requisito_habilidad rh WHERE rh.id_vacante = v.id_vacante AND rh.id_habilidad = :hab)';
        $p['hab'] = (int)$f['id_habilidad'];
    }
    if (!empty($f['id_empresa'])) {
        $donde[] = 'v.id_empresa = :empresa';
        $p['empresa'] = (int)$f['id_empresa'];
    }
    if (!empty($f['id_perfil'])) {
        $donde[] = 'EXISTS (SELECT 1 FROM vacante_perfil vp WHERE vp.id_vacante = v.id_vacante AND vp.id_perfil = :perfil)';
        $p['perfil'] = (int)$f['id_perfil'];
    }

    $match = '';
    if (!empty($f['id_egresado'])) {
        $match = ', fn_porcentaje_match(v.id_vacante, :egr) AS porcentaje';
        $p['egr'] = (int)$f['id_egresado'];
        if (!empty($f['match_min'])) {
            $donde[] = 'fn_porcentaje_match(v.id_vacante, :egr) >= ' . (int)$f['match_min'];
        }
    }

    $orden = match ($f['orden'] ?? 'recientes') {
        'sueldo' => 'v.sueldo_max DESC, v.fecha_publicacion DESC',
        'match'  => $match ? 'porcentaje DESC, v.fecha_publicacion DESC' : 'v.fecha_publicacion DESC',
        default  => 'v.fecha_publicacion DESC, v.id_vacante DESC',
    };

    $where = implode(' AND ', $donde);
    $base = "FROM vacante v
             JOIN empresa em ON em.id_empresa = v.id_empresa
             JOIN estado es  ON es.id_estado = em.id_estado
            WHERE $where";

    $pTotal = empty($f['match_min']) ? array_diff_key($p, ['egr' => 1]) : $p;
    $total = (int)valor("SELECT count(*) $base", $pTotal);

    $sql = "SELECT v.*, em.nombre_comercial AS empresa, em.logo_url, em.sector,
                   (SELECT string_agg(h.nombre_habilidad, '|' ORDER BY rh.es_excluyente DESC, h.nombre_habilidad)
                      FROM requisito_habilidad rh JOIN habilidad h USING (id_habilidad)
                     WHERE rh.id_vacante = v.id_vacante) AS habilidades,
                   (SELECT string_agg(c.siglas, ' · ' ORDER BY c.siglas)
                      FROM vacante_centro vc JOIN centro_educativo c USING (id_centro)
                     WHERE vc.id_vacante = v.id_vacante) AS centros
                   $match
            $base
            ORDER BY $orden
            LIMIT $limite OFFSET $desde";

    $filas = filas($sql, $p);
    foreach ($filas as &$r) {
        $r['lista_habilidades'] = $r['habilidades'] ? explode('|', $r['habilidades']) : [];
    }
    return ['total' => $total, 'filas' => $filas];
}

/** Siglas de la empresa para el cuadro de color de las tarjetas. */
function siglas_empresa(string $nombre): string
{
    $palabras = preg_split('/\s+/', trim($nombre));
    $s = '';
    foreach (array_slice($palabras, 0, 2) as $p) {
        $s .= mb_substr($p, 0, 1);
    }
    return mb_strtoupper($s);
}

/** Color estable por empresa (paleta del proyecto). */
function color_empresa(int $id): string
{
    $paleta = ['#1B2B48', '#2A9D9F', '#3B5B8C', '#1F7A6B', '#6B4E9B', '#B5643C', '#2F6F8F', '#8A6100'];
    return $paleta[$id % count($paleta)];
}

/** Requisitos de una vacante frente al CV del alumno (vista 13). */
function requisitos_frente_cv(int $id_vacante, ?int $id_curriculum): array
{
    $hab = filas(
        "SELECT h.nombre_habilidad AS nombre, rh.nivel_requerido AS pedido, rh.es_excluyente,
                ch.nivel_dominio AS tiene, 'habilidad' AS tipo,
                array_position(ARRAY['basico','intermedio','avanzado','experto']::text[], rh.nivel_requerido) AS np,
                array_position(ARRAY['basico','intermedio','avanzado','experto']::text[], ch.nivel_dominio) AS nt
           FROM requisito_habilidad rh JOIN habilidad h USING (id_habilidad)
           LEFT JOIN curriculum_habilidad ch ON ch.id_habilidad = rh.id_habilidad AND ch.id_curriculum = :cv
          WHERE rh.id_vacante = :v
          ORDER BY rh.es_excluyente DESC, h.nombre_habilidad",
        ['v' => $id_vacante, 'cv' => $id_curriculum ?? 0]
    );
    $idi = filas(
        "SELECT i.nombre, ri.nivel_minimo AS pedido, ri.es_excluyente, ci.nivel_mcer AS tiene, 'idioma' AS tipo,
                array_position(ARRAY['A1','A2','B1','B2','C1','C2','nativo']::text[], ri.nivel_minimo) AS np,
                array_position(ARRAY['A1','A2','B1','B2','C1','C2','nativo']::text[], ci.nivel_mcer) AS nt
           FROM requisito_idioma ri JOIN idioma i USING (id_idioma)
           LEFT JOIN curriculum_idioma ci ON ci.id_idioma = ri.id_idioma AND ci.id_curriculum = :cv
          WHERE ri.id_vacante = :v",
        ['v' => $id_vacante, 'cv' => $id_curriculum ?? 0]
    );
    $todos = array_merge($hab, $idi);
    foreach ($todos as &$r) {
        $r['cumple'] = $r['nt'] === null ? 'no' : ($r['nt'] >= $r['np'] ? 'si' : ($r['np'] - $r['nt'] == 1 ? 'parcial' : 'no'));
    }
    return $todos;
}
