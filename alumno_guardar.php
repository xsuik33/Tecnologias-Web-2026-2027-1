<?php
require_once __DIR__ . '/includes/app.php';
requerir_rol('alumno_egresado');
if (!es_post()) {
    redirigir('alumno_guardadas.php');
}
csrf_verificar();

$a  = alumno_actual();
$id = (int)($_POST['id_vacante'] ?? 0);
$volver = $_POST['volver'] ?? 'alumno_guardadas.php';
if (!preg_match('/^alumno_[a-z_]+\.php(\?[\w=&]*)?$/', $volver)) {
    $volver = 'alumno_guardadas.php';   // solo dejamos regresar a páginas del alumno, nada raro
}

$borradas = consulta('DELETE FROM vacante_guardada WHERE id_egresado = ? AND id_vacante = ?', [$a['id_egresado'], $id])->rowCount();
if ($borradas) {
    flash('ok', 'Quitaste la vacante de tus guardadas.');
} elseif (valor("SELECT 1 FROM vacante_centro vc JOIN vacante v USING (id_vacante)
                  WHERE vc.id_vacante = ? AND vc.id_centro = ? AND v.estatus = 'publicada'", [$id, $a['id_centro']])) {
    consulta('INSERT IGNORE INTO vacante_guardada (id_egresado, id_vacante) VALUES (?, ?)', [$a['id_egresado'], $id]);
    flash('ok', 'Guardaste la vacante. La encuentras en "Guardadas".');
}
redirigir($volver);
