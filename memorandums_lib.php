<?php
/* Utilidades del módulo de memorándums (no define limpiar() para no chocar
   con ver.php y registrar.php, que tienen la suya). */

const MEMO_DIR = __DIR__ . "/almacen/memorandums";
const MEMO_MAX_BYTES = 5 * 1024 * 1024; /* 5 MB por archivo */

/* Tipos permitidos (se validan por su contenido real, no por la extensión) */
const MEMO_TIPOS = [
    "application/pdf" => "pdf",
    "image/jpeg"      => "jpg",
    "image/png"       => "png",
    "image/webp"      => "webp"
];

function peso_legible($bytes) {
    $bytes = (int) $bytes;
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . " MB";
    }
    return max(1, (int) round($bytes / 1024)) . " KB";
}

/* Cantidad de memorándums de un integrante (null si la tabla aún no existe) */
function contar_memorandums($conexion, $integranteId) {
    $stmt = $conexion->prepare("SELECT COUNT(*) FROM memorandums WHERE integrante_id = ?");
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param("i", $integranteId);
    $stmt->execute();
    $stmt->bind_result($n);
    $stmt->fetch();
    $stmt->close();
    return (int) $n;
}

/* Ruta real en disco de un archivo guardado, o null si no existe o
   queda fuera de la carpeta de memorándums. */
function ruta_fisica($rutaRelativa) {
    $base = realpath(MEMO_DIR);
    $real = realpath(MEMO_DIR . "/" . $rutaRelativa);

    if ($base === false || $real === false) {
        return null;
    }
    if (strpos($real, $base . DIRECTORY_SEPARATOR) !== 0 || !is_file($real)) {
        return null;
    }
    return $real;
}
