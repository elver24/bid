<?php
require_once "auth.php";
require_once "conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: registrar.php");
    exit;
}

$id = (int) ($_POST["id"] ?? 0);

$campos = [
    "apellido_paterno", "apellido_materno", "nombres", "fecha_nacimiento",
    "ciudad", "provincia", "region", "distrito", "estado_civil",
    "nombre_pareja", "dni", "direccion", "celular", "fecha_ingreso"
];

$datos = [];

foreach ($campos as $campo) {
    $datos[$campo] = trim($_POST[$campo] ?? "");
}

if (
    $datos["apellido_paterno"] === "" ||
    $datos["apellido_materno"] === "" ||
    $datos["nombres"] === ""
) {
    die("Complete los apellidos y nombres.");
}

$estadosValidos = ["Soltero", "Casado", "Conviviente", "Viudo", "Divorciado"];

if (
    $datos["estado_civil"] !== "" &&
    !in_array($datos["estado_civil"], $estadosValidos, true)
) {
    die("Estado civil no válido.");
}

if (
    $datos["dni"] !== "" &&
    !preg_match('/^[0-9]{8}$/', $datos["dni"])
) {
    die("El DNI debe tener exactamente 8 dígitos.");
}

if ($datos["estado_civil"] === "Soltero" || $datos["estado_civil"] === "") {
    $datos["nombre_pareja"] = "";
}

foreach (["fecha_nacimiento", "fecha_ingreso", "dni", "celular"] as $campo) {
    if ($datos[$campo] === "") {
        $datos[$campo] = null;
    }
}

if ($id > 0) {

    /* EDITAR integrante existente */
    $sql = "UPDATE integrantes SET
        apellido_paterno=?, apellido_materno=?, nombres=?,
        fecha_nacimiento=?, ciudad=?, provincia=?, region=?,
        distrito=?, estado_civil=?, nombre_pareja=?,
        dni=?, direccion=?, celular=?, fecha_ingreso=?
        WHERE id=?";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param(str_repeat("s", 14) . "i", ...array_merge(array_values($datos), [$id]));

} else {

    /* REGISTRAR integrante nuevo */
    $sql = "INSERT INTO integrantes (
        apellido_paterno, apellido_materno, nombres,
        fecha_nacimiento, ciudad, provincia, region,
        distrito, estado_civil, nombre_pareja,
        dni, direccion, celular, fecha_ingreso
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param(str_repeat("s", 14), ...array_values($datos));
}

if ($stmt->execute()) {
    if ($id > 0) {
        header("Location: registrar.php?id=$id&actualizado=1");
    } else {
        header("Location: registrar.php?guardado=1");
    }
    exit;
}

if ($stmt->errno === 1062) {
    die("Este DNI ya está registrado.");
}

die("No se pudo guardar la información.");
