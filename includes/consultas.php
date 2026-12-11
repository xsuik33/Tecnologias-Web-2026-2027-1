<?php

/* Búsqueda de vacantes. Todos los filtros son opcionales y se juntan con AND.
   Solo salen vacantes publicadas y que no han cerrado. Si mandas id_egresado
   también calcula el % de match con su CV. */
function buscar_vacantes(array $f, int $limite = 20, int $desde = 0): array
{
    $donde = ["v.estatus = 'publicada'", '(v.fecha_cierre IS NULL OR v.fecha_cierre >= CURRENT_DATE)'];
    $p = [];

    if (($t = trim($f['texto'] ?? '')) !== '') {
        $donde[] = "(lower(v.titulo || ' ' || v.descripcion) LIKE lower(:texto)
                     OR EXISTS (SELECT 1 FROM requisito_habilidad rh JOIN habilidad h USING (id_habilidad)
                                 WHERE rh.id_vacante = v.id_vacante
                                   AND lower(h.nombre_habilidad) LIKE lower(:texto)))";
        $p['texto'] = '%' . $t . '%';
    }
    if (!empty($f['id_institucion'])) {
        $donde[] = 'EXISTS (SELECT 1 FROM vacante_centro vc JOIN centro_educativo c USING (id_centro)
                             WHERE vc.id_vacante = v.id_vacante AND c.id_institucion = :inst)';
        $p['inst'] = (int)$f['id_institucion'];
    }
    if (($u = trim($f['ubicacion'] ?? '')) !== '') {
        $donde[] = "(lower(v.ubicacion) LIKE lower(:ubic) OR lower(es.nombre) LIKE lower(:ubic))";
        $p['ubic'] = '%' . $u . '%';
    }
    if (!empty($f['id_centro'])) {
        $donde[] = 'EXISTS (SELECT 1 FROM vacante_centro vc WHERE vc.id_vacante = v.id_vacante AND vc.id_centro = :centro)';
        $p['centro'] = (int)$f['id_centro'];
    }
    if (!empty($f['modalidad'])) {
        $donde[] = 'FIND_IN_SET(v.modalidad, :modalidad) > 0';
        $p['modalidad'] = implode(',', (array)$f['modalidad']);
    }
    if (!empty($f['tipo_contrato'])) {
        $donde[] = 'FIND_IN_SET(v.tipo_contrato, :contrato) > 0';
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
        $match = ', ' . sql_match('v.id_vacante', ':egr') . ' AS porcentaje';
        $p['egr'] = (int)$f['id_egresado'];
        if (!empty($f['match_min'])) {
            $donde[] = sql_match('v.id_vacante', ':egr') . ' >= ' . (int)$f['match_min'];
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
                   (SELECT GROUP_CONCAT(h.nombre_habilidad ORDER BY rh.es_excluyente DESC, h.nombre_habilidad SEPARATOR '|')
                      FROM requisito_habilidad rh JOIN habilidad h USING (id_habilidad)
                     WHERE rh.id_vacante = v.id_vacante) AS habilidades,
                   (SELECT GROUP_CONCAT(c.siglas ORDER BY c.siglas SEPARATOR ' · ')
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

function siglas_empresa(string $nombre): string
{
    $palabras = preg_split('/\s+/', trim($nombre));
    $s = '';
    foreach (array_slice($palabras, 0, 2) as $p) {
        $s .= mb_substr($p, 0, 1);
    }
    return mb_strtoupper($s);
}

function color_empresa(int $id): string
{
    $paleta = ['#1B2B48', '#2A9D9F', '#3B5B8C', '#1F7A6B', '#6B4E9B', '#B5643C', '#2F6F8F', '#8A6100'];
    return $paleta[$id % count($paleta)];
}

function requisitos_frente_cv(int $id_vacante, ?int $id_curriculum): array
{
    $hab = filas(
        "SELECT h.nombre_habilidad AS nombre, rh.nivel_requerido AS pedido, rh.es_excluyente,
                ch.nivel_dominio AS tiene, 'habilidad' AS tipo,
                NULLIF(FIELD(rh.nivel_requerido, 'basico','intermedio','avanzado','experto'), 0) AS np,
                NULLIF(FIELD(ch.nivel_dominio, 'basico','intermedio','avanzado','experto'), 0) AS nt
           FROM requisito_habilidad rh JOIN habilidad h USING (id_habilidad)
           LEFT JOIN curriculum_habilidad ch ON ch.id_habilidad = rh.id_habilidad AND ch.id_curriculum = :cv
          WHERE rh.id_vacante = :v
          ORDER BY rh.es_excluyente DESC, h.nombre_habilidad",
        ['v' => $id_vacante, 'cv' => $id_curriculum ?? 0]
    );
    $idi = filas(
        "SELECT i.nombre, ri.nivel_minimo AS pedido, ri.es_excluyente, ci.nivel_mcer AS tiene, 'idioma' AS tipo,
                NULLIF(FIELD(ri.nivel_minimo, 'A1','A2','B1','B2','C1','C2','nativo'), 0) AS np,
                NULLIF(FIELD(ci.nivel_mcer, 'A1','A2','B1','B2','C1','C2','nativo'), 0) AS nt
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

/* % de match vacante-alumno, pero como SQL.
   Antes era una función de PostgreSQL; el MySQL de la escuela no deja crear
   funciones, así que la armamos aquí. Cada requisito vale 1 si lo cumple,
   0.5 si le falta un nivel y 0 si no; los excluyentes valen doble.
   Si la vacante no pide nada, da 100. */
function sql_match(string|int $v, string|int $e): string
{
    $v = is_int($v) ? (string)$v : $v;
    $e = is_int($e) ? (string)$e : $e;
    $nh = "'basico','intermedio','avanzado','experto'";
    $ni = "'A1','A2','B1','B2','C1','C2','nativo'";
    $cv = "(SELECT cvm.id_curriculum FROM curriculum cvm WHERE cvm.id_egresado = $e)";
    $p  = fn($nulo, $tiene, $pedido) => "CASE WHEN $nulo IS NULL THEN 0 WHEN $tiene >= $pedido THEN 1 WHEN $pedido - $tiene = 1 THEN 0.5 ELSE 0 END";
    return "COALESCE(ROUND(100 * (
        COALESCE((SELECT SUM((1 + rhm.es_excluyente) * " . $p("chm.nivel_dominio", "FIELD(chm.nivel_dominio, $nh)", "FIELD(rhm.nivel_requerido, $nh)") . ")
                    FROM requisito_habilidad rhm
                    LEFT JOIN curriculum_habilidad chm ON chm.id_habilidad = rhm.id_habilidad AND chm.id_curriculum = $cv
                   WHERE rhm.id_vacante = $v), 0)
      + COALESCE((SELECT SUM((1 + rim.es_excluyente) * " . $p("cim.nivel_mcer", "FIELD(cim.nivel_mcer, $ni)", "FIELD(rim.nivel_minimo, $ni)") . ")
                    FROM requisito_idioma rim
                    LEFT JOIN curriculum_idioma cim ON cim.id_idioma = rim.id_idioma AND cim.id_curriculum = $cv
                   WHERE rim.id_vacante = $v), 0)
      ) / NULLIF(COALESCE((SELECT SUM(1 + es_excluyente) FROM requisito_habilidad WHERE id_vacante = $v), 0)
               + COALESCE((SELECT SUM(1 + es_excluyente) FROM requisito_idioma    WHERE id_vacante = $v), 0), 0)), 100)";
}
