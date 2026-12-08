<?php
/* Muestra la constancia fiscal en PDF. Solo la ven la propia empresa, el
   administrador global y los administradores de centro (que validan empresas). */
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/archivos.php';
$u = requerir_rol('empresa', 'admin_global', 'admin_centro');
$em = fila('SELECT id_usuario, constancia_fiscal_url FROM empresa WHERE id_empresa = ?', [(int)($_GET['id'] ?? 0)]);
if (!$em || ($u['rol'] === 'empresa' && (int)$em['id_usuario'] !== (int)$u['id_usuario'])) {
    http_response_code(403);
    exit('No tienes permiso para ver esta constancia.');
}
enviar_pdf($em['constancia_fiscal_url']);
