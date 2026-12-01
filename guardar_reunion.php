<?php
require_once "auth.php";
require_once "conexion.php";
require_once "asistencias_lib.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: asistencias.php");
    exit;
}

function abortar($conexion, $mensaje) {
    $conexion->rollback();
    die($mensaje);
}

$id = (int) ($_POST["id"] ?? 0);
$fecha = trim($_POST["fecha"] ?? "");
$tipo = trim($_POST["tipo"] ?? "");
$titulo = trim($_POST["titulo"] ?? "");
$observacion = trim($_POST["observacion"] ?? "");
$estados = $_POST["estado"] ?? [];

/* Validaciones */
$d = DateTime::createFromFormat("Y-m-d", $fecha);
if (!$d || $d->format("Y-m-d") !== $fecha) {
    die("La fecha no es válida.");
}

if ($tipo === "" || mb_strlen($tipo) > 30) {
    die("Tipo de reunión no válido.");
}
if (mb_strlen($titulo) > 150) {
    die("El título es demasiado largo (máximo 150 caracteres).");
}
if (mb_strlen($observacion) > 255) {
    die("La observación es demasiado larga (máximo 255 caracteres).");
}
$titulo = ($titulo === "") ? null : $titulo;
$observacion = ($observacion === "") ? null : $observacion;

if (!is_array($estados) || count($estados) === 0) {
    die("No hay integrantes para registrar asistencia.");
}

/* Integrantes que existen */
$existentes = [];
$res = $conexion->query("SELECT id FROM integrantes");
while ($f = $res->fetch_assoc()) {
    $existentes[(int) $f["id"]] = true;
}

$limpios = [];
foreach ($estados as $integranteId => $estado) {
    $integranteId = (int) $integranteId;
    if (!isset($existentes[$integranteId])) {
        die("Integrante no válido.");
    }
    if (!is_string($estado) || !isset(ASIST_ESTADOS[$estado])) {
        die("Estado de asistencia no válido.");
    }
    $limpios[$integranteId] = $estado;
}

/* Guardar todo junto: o se guarda completo o nada */
$conexion->begin_transaction();

if ($id > 0) {
    $stmt = $conexion->prepare("SELECT id FROM reuniones WHERE id = ?");
    if (!$stmt) {
        abortar($conexion, "Faltan las tablas de asistencias. Ejecuta primero crear_tablas_asistencias.sql.");
    }
    $stmt->bind_param("i", $id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        abortar($conexion, "La reunión no existe.");
    }
    $stmt->close();

    $stmt = $conexion->prepare(
        "UPDATE reuniones SET fecha=?, tipo=?, titulo=?, observacion=? WHERE id=?"
    );
    $stmt->bind_param("ssssi", $fecha, $tipo, $titulo, $observacion, $id);
    $reunionId = $id;
} else {
    $stmt = $conexion->prepare(
        "INSERT INTO reuniones (fecha, tipo, titulo, observacion) VALUES (?, ?, ?, ?)"
    );
    if (!$stmt) {
        abortar($conexion, "Faltan las tablas de asistencias. Ejecuta primero crear_tablas_asistencias.sql.");
    }
    $stmt->bind_param("ssss", $fecha, $tipo, $titulo, $observacion);
}

if (!$stmt->execute()) {
    $errno = $stmt->errno;
    $conexion->rollback();
    if ($errno === 1062) {
        die("Ya existe una reunión de tipo «" . htmlspecialchars($tipo, ENT_QUOTES, "UTF-8")
            . "» en esa fecha. Búscala en el panel de asistencias y edítala.");
    }
    die("No se pudo guardar la reunión.");
}

if ($id === 0) {
    $reunionId = (int) $conexion->insert_id;
}
$stmt->close();

$stmt = $conexion->prepare(
    "INSERT INTO asistencias (reunion_id, integrante_id, estado) VALUES (?, ?, ?)
     ON DUPLICATE KEY UPDATE estado = ?"
);
if (!$stmt) {
    abortar($conexion, "No se pudo preparar el guardado de asistencias.");
}

foreach ($limpios as $integranteId => $estado) {
    $stmt->bind_param("iiss", $reunionId, $integranteId, $estado, $estado);
    if (!$stmt->execute()) {
        abortar($conexion, "No se pudo guardar la asistencia.");
    }
}

$conexion->commit();

header("Location: asistencias.php?ok=1");
exit;
