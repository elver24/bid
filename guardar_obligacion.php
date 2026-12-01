<?php
require_once "auth.php";
require_once "conexion.php";
require_once "funciones.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: obligaciones.php");
    exit;
}

$id = (int) ($_POST["id"] ?? 0);
$integrante = (int) ($_POST["integrante_id"] ?? 0);
$anio = (int) ($_POST["anio"] ?? 0);
$mes = trim($_POST["mes"] ?? "");
$actividad = trim($_POST["actividad"] ?? "");
$tipo = trim($_POST["tipo"] ?? "");
$detalle = trim($_POST["detalle"] ?? "");
$cumplido = ((int) ($_POST["cumplido"] ?? 0) === 1) ? 1 : 0;

/* Validaciones */
if ($integrante <= 0) {
    die("Seleccione un integrante.");
}

$stmt = $conexion->prepare("SELECT id FROM integrantes WHERE id = ?");
$stmt->bind_param("i", $integrante);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    die("El integrante seleccionado no existe.");
}

if ($anio < 1900 || $anio > 2100) {
    die("Año no válido.");
}

if ($mes === "") {
    $mes = null;
} else {
    $mes = (int) $mes;
    if ($mes < 1 || $mes > 12) {
        die("Mes no válido.");
    }
}

foreach (["actividad" => 150, "tipo" => 30, "detalle" => 255] as $campo => $max) {
    if (mb_strlen($$campo) > $max) {
        die("El campo $campo es demasiado largo.");
    }
    if ($$campo === "") {
        $$campo = null;
    }
}

/* Guardar */
if ($id > 0) {
    $stmt = $conexion->prepare(
        "UPDATE obligaciones SET integrante_id=?, anio=?, mes=?,
         actividad=?, tipo=?, detalle=?, cumplido=? WHERE id=?"
    );
    if (!$stmt) {
        die("Falta la tabla 'obligaciones'. Ejecuta primero crear_tabla_obligaciones.sql.");
    }
    $stmt->bind_param("iiisssii", $integrante, $anio, $mes, $actividad, $tipo, $detalle, $cumplido, $id);
} else {
    $stmt = $conexion->prepare(
        "INSERT INTO obligaciones (integrante_id, anio, mes, actividad, tipo, detalle, cumplido)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    if (!$stmt) {
        die("Falta la tabla 'obligaciones'. Ejecuta primero crear_tabla_obligaciones.sql.");
    }
    $stmt->bind_param("iiisssi", $integrante, $anio, $mes, $actividad, $tipo, $detalle, $cumplido);
}

if ($stmt->execute()) {
    header("Location: obligaciones.php?anio=$anio&ok=1");
    exit;
}

if ($stmt->errno === 1062) {
    die("Esa persona ya tiene una obligación registrada en ese año. Búscala en la lista y edítala.");
}

die("No se pudo guardar la obligación.");
