<?php
require_once "auth.php";
require_once "conexion.php";
require_once "memorandums_lib.php";

$id = (int) ($_GET["id"] ?? 0);
$bajar = (($_GET["modo"] ?? "") === "bajar");

$stmt = $conexion->prepare("SELECT ruta, tipo, nombre_original FROM memorandums WHERE id = ?");
if (!$stmt) {
    die("Falta la tabla 'memorandums'. Ejecuta primero crear_tabla_memorandums.sql.");
}
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    http_response_code(404);
    die("Documento no encontrado.");
}
$d = $res->fetch_assoc();

if (!isset(MEMO_TIPOS[$d["tipo"]])) {
    http_response_code(403);
    die("Tipo de archivo no permitido.");
}

$archivo = ruta_fisica($d["ruta"]);
if ($archivo === null) {
    http_response_code(404);
    die("El archivo ya no está en el servidor.");
}

/* Nombre con el que se descarga */
$ext = MEMO_TIPOS[$d["tipo"]];
$nombre = $d["nombre_original"];
if (strtolower(pathinfo($nombre, PATHINFO_EXTENSION)) !== $ext) {
    $nombre .= "." . $ext;
}
$ascii = preg_replace('/[^\x20-\x7E]/', "_", $nombre);
$ascii = str_replace(['"', "\\"], "_", $ascii);

if (ob_get_level()) {
    ob_end_clean();
}

header("Content-Type: " . $d["tipo"]);
header("Content-Length: " . filesize($archivo));
header("Content-Disposition: " . ($bajar ? "attachment" : "inline")
    . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($nombre));
header("X-Content-Type-Options: nosniff");

session_write_close();
readfile($archivo);
exit;
