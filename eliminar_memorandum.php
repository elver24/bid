<?php
require_once "auth.php";
require_once "conexion.php";
require_once "memorandums_lib.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: lista.php");
    exit;
}

$id = (int) ($_POST["id"] ?? 0);

$stmt = $conexion->prepare("SELECT integrante_id, ruta FROM memorandums WHERE id = ?");
if (!$stmt) {
    die("Falta la tabla 'memorandums'. Ejecuta primero crear_tabla_memorandums.sql.");
}
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    header("Location: lista.php");
    exit;
}
$d = $res->fetch_assoc();
$stmt->close();

$stmt = $conexion->prepare("DELETE FROM memorandums WHERE id = ?");
$stmt->bind_param("i", $id);

if (!$stmt->execute()) {
    die("No se pudo eliminar el documento.");
}

/* Borra también el archivo del disco */
$archivo = ruta_fisica($d["ruta"]);
if ($archivo !== null) {
    @unlink($archivo);
}

header("Location: memorandums_integrante.php?id=" . (int) $d["integrante_id"] . "&eliminado=1");
exit;
