<?php
require_once "auth.php";
require_once "conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: asistencias.php");
    exit;
}

$id = (int) ($_POST["id"] ?? 0);

if ($id <= 0) {
    header("Location: asistencias.php");
    exit;
}

$conexion->begin_transaction();

$stmt = $conexion->prepare("DELETE FROM asistencias WHERE reunion_id = ?");
if (!$stmt) {
    $conexion->rollback();
    die("Faltan las tablas de asistencias. Ejecuta primero crear_tablas_asistencias.sql.");
}
$stmt->bind_param("i", $id);
$ok1 = $stmt->execute();
$stmt->close();

$stmt = $conexion->prepare("DELETE FROM reuniones WHERE id = ?");
$stmt->bind_param("i", $id);
$ok2 = $stmt->execute();

if (!$ok1 || !$ok2) {
    $conexion->rollback();
    die("No se pudo eliminar la reunión.");
}

$conexion->commit();

header("Location: asistencias.php?eliminada=1");
exit;
