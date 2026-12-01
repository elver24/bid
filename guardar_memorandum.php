<?php
require_once "auth.php";
require_once "conexion.php";
require_once "memorandums_lib.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: lista.php");
    exit;
}

$integrante = (int) ($_POST["integrante_id"] ?? $_GET["id"] ?? 0);

if ($integrante <= 0) {
    die("Integrante no válido. Si el archivo es muy grande, revisa upload_max_filesize y post_max_size en php.ini.");
}

function fallar($integrante, $mensaje) {
    $_SESSION["memo_error"] = $mensaje;
    header("Location: memorandums_integrante.php?id=" . (int) $integrante);
    exit;
}

/* Integrante existente */
$stmt = $conexion->prepare("SELECT id FROM integrantes WHERE id = ?");
$stmt->bind_param("i", $integrante);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    die("El integrante no existe.");
}
$stmt->close();

/* Campos de texto */
$titulo = trim($_POST["titulo"] ?? "");
$fecha = trim($_POST["fecha"] ?? "");

if (mb_strlen($titulo) > 150) {
    fallar($integrante, "El título es demasiado largo (máximo 150 caracteres).");
}
$titulo = ($titulo === "") ? null : $titulo;

if ($fecha === "") {
    $fecha = null;
} else {
    $d = DateTime::createFromFormat("Y-m-d", $fecha);
    if (!$d || $d->format("Y-m-d") !== $fecha) {
        fallar($integrante, "La fecha no es válida.");
    }
}

/* Archivo */
$f = $_FILES["archivo"] ?? null;

if (!$f || $f["error"] === UPLOAD_ERR_NO_FILE) {
    fallar($integrante, "Seleccione un archivo.");
}
if ($f["error"] === UPLOAD_ERR_INI_SIZE || $f["error"] === UPLOAD_ERR_FORM_SIZE) {
    fallar($integrante, "El archivo supera el límite del servidor. Aumenta upload_max_filesize y post_max_size en php.ini.");
}
if ($f["error"] !== UPLOAD_ERR_OK) {
    fallar($integrante, "No se pudo subir el archivo (código " . (int) $f["error"] . ").");
}
if ($f["size"] > MEMO_MAX_BYTES) {
    fallar($integrante, "El archivo pesa más de " . peso_legible(MEMO_MAX_BYTES) . ".");
}
if (!is_uploaded_file($f["tmp_name"])) {
    fallar($integrante, "Archivo no válido.");
}
if (!class_exists("finfo")) {
    die("Active la extensión fileinfo de PHP (extension=fileinfo en php.ini).");
}

/* Tipo REAL según el contenido */
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f["tmp_name"]);

if (!isset(MEMO_TIPOS[$mime])) {
    fallar($integrante, "Formato no permitido. Solo PDF, JPG, PNG o WebP.");
}
if (strpos($mime, "image/") === 0 && @getimagesize($f["tmp_name"]) === false) {
    fallar($integrante, "La imagen está dañada o no es válida.");
}

/* Nombre original (solo para mostrar) */
$original = basename(str_replace("\\", "/", $f["name"]));
$original = preg_replace('/[\x00-\x1F\x7F]/u', "", $original) ?? "";
$original = mb_substr($original, 0, 200);
if ($original === "") {
    $original = "documento." . MEMO_TIPOS[$mime];
}

/* Carpeta del integrante */
$dir = MEMO_DIR . "/" . $integrante;

if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
    fallar($integrante, "No se pudo crear la carpeta de almacenamiento. Revise los permisos de 'almacen'.");
}

/* Garantiza que la carpeta siga bloqueada por URL */
$bloqueo = __DIR__ . "/almacen/.htaccess";
if (!file_exists($bloqueo)) {
    @file_put_contents($bloqueo, "Require all denied\n");
}

/* Guardar con nombre aleatorio */
$nombre = bin2hex(random_bytes(8)) . "." . MEMO_TIPOS[$mime];
$destino = $dir . "/" . $nombre;

if (!move_uploaded_file($f["tmp_name"], $destino)) {
    fallar($integrante, "No se pudo guardar el archivo en el servidor.");
}

$ruta = $integrante . "/" . $nombre;
$tamanio = (int) filesize($destino);

$stmt = $conexion->prepare(
    "INSERT INTO memorandums (integrante_id, titulo, fecha, nombre_original, ruta, tipo, tamanio)
     VALUES (?, ?, ?, ?, ?, ?, ?)"
);

if (!$stmt) {
    @unlink($destino);
    fallar($integrante, "Falta la tabla 'memorandums'. Ejecuta primero crear_tabla_memorandums.sql.");
}

$stmt->bind_param("isssssi", $integrante, $titulo, $fecha, $original, $ruta, $mime, $tamanio);

if (!$stmt->execute()) {
    @unlink($destino);
    fallar($integrante, "No se pudo registrar el documento.");
}

header("Location: memorandums_integrante.php?id=" . $integrante . "&ok=1");
exit;
