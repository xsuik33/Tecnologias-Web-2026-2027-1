<?php

const BUCKET = 'constancias';

function storage_activo(): bool
{
    return (bool)getenv('SUPABASE_URL') && (bool)getenv('SUPABASE_SERVICE_KEY');
}

// revisa que sea un PDF de máximo 5 MB; regresa el error o null
function validar_pdf(?array $archivo, int $max_mb = 5): ?string
{
    if (!$archivo || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return 'Adjunta el archivo PDF.';
    }
    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        return 'No se pudo subir el archivo. Intenta de nuevo.';
    }
    if ($archivo['size'] > $max_mb * 1024 * 1024) {
        return "El PDF no debe pasar de $max_mb MB.";
    }
    $inicio = file_get_contents($archivo['tmp_name'], false, null, 0, 5);
    if ($inicio !== '%PDF-') {
        return 'El archivo debe ser un PDF.';
    }
    return null;
}

function guardar_pdf(array $archivo, string $prefijo): string
{
    $nombre = $prefijo . '_' . bin2hex(random_bytes(8)) . '.pdf';

    if (storage_activo()) {
        $url = rtrim(getenv('SUPABASE_URL'), '/') . '/storage/v1/object/' . BUCKET . '/' . $nombre;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => file_get_contents($archivo['tmp_name']),
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . getenv('SUPABASE_SERVICE_KEY'), 'apikey: ' . getenv('SUPABASE_SERVICE_KEY'),
                'Content-Type: application/pdf',
                'x-upsert: false',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
        ]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code >= 300) {
            error_log("Supabase Storage respondió $code: $resp");
            throw new RuntimeException('No se pudo guardar la constancia.');
        }
        return 'supabase:' . $nombre;
    }

    $dir = __DIR__ . '/../storage/constancias';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    if (!move_uploaded_file($archivo['tmp_name'], "$dir/$nombre")) {
        throw new RuntimeException('No se pudo guardar la constancia.');
    }
    return 'local:' . $nombre;
}

// manda el PDF al navegador (antes hay que checar permisos)
function enviar_pdf(string $ruta): void
{
    [$origen, $nombre] = array_pad(explode(':', $ruta, 2), 2, '');
    // los datos de prueba guardan solo "constancias/ejemplo.pdf" (sin "local:"), también vale
    if ($nombre === '') { $nombre = $origen; $origen = 'local'; }
    $nombre = basename($nombre);
    $datos = null;

    if ($origen === 'supabase' && storage_activo()) {
        $url = rtrim(getenv('SUPABASE_URL'), '/') . '/storage/v1/object/' . BUCKET . '/' . rawurlencode($nombre);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . getenv('SUPABASE_SERVICE_KEY'), 'apikey: ' . getenv('SUPABASE_SERVICE_KEY')],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
        ]);
        $datos = curl_exec($ch);
        if (curl_getinfo($ch, CURLINFO_HTTP_CODE) >= 300) {
            $datos = null;
        }
        curl_close($ch);
    } elseif ($origen === 'local' && is_file(__DIR__ . '/../storage/constancias/' . $nombre)) {
        $datos = file_get_contents(__DIR__ . '/../storage/constancias/' . $nombre);
    }

    if ($datos === null || $datos === false) {
        http_response_code(404);
        exit('La constancia no está disponible (los datos de prueba no traen archivo).');
    }
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="constancia.pdf"');
    header('X-Content-Type-Options: nosniff');
    echo $datos;
}


function guardar_logo(array $archivo, int $id_empresa): string
{
    if ($archivo['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('No se pudo subir el logotipo.');
    if ($archivo['size'] > 2 * 1024 * 1024) throw new RuntimeException('El logotipo no debe pasar de 2 MB.');
    $info = @getimagesize($archivo['tmp_name']);
    $ext = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg'][$info[2] ?? 0] ?? null;
    if (!$ext) throw new RuntimeException('El logotipo debe ser PNG o JPG.');
    $nombre = 'empresa_' . $id_empresa . '_' . bin2hex(random_bytes(4)) . '.' . $ext;

    if (storage_activo()) {
        $base = rtrim(getenv('SUPABASE_URL'), '/');
        $ch = curl_init("$base/storage/v1/object/logos/$nombre");
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => file_get_contents($archivo['tmp_name']),
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . getenv('SUPABASE_SERVICE_KEY'), 'apikey: ' . getenv('SUPABASE_SERVICE_KEY'), 'Content-Type: ' . $info['mime']],
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30,
        ]);
        curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code >= 300) throw new RuntimeException('No se pudo guardar el logotipo.');
        return "$base/storage/v1/object/public/logos/$nombre";
    }
    $dir = __DIR__ . '/../imagenes/logos';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    if (!move_uploaded_file($archivo['tmp_name'], "$dir/$nombre")) throw new RuntimeException('No se pudo guardar el logotipo.');
    return "imagenes/logos/$nombre";
}
