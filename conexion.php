<?php
$servidor = "localhost";
$usuario = "root";
$password = "";
$base_datos = "bd_integrantes";

/* Los errores de MySQL se manejan con errno (ej. DNI duplicado) */
mysqli_report(MYSQLI_REPORT_OFF);

$conexion = new mysqli(
    $servidor,
    $usuario,
    $password,
    $base_datos
);

if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

$conexion->set_charset("utf8mb4");
