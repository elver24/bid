<?php
require_once "auth.php";
require_once "conexion.php";
require_once "memorandums_lib.php";
require_once "asistencias_lib.php";

function limpiar($dato) {
    return htmlspecialchars($dato ?? "", ENT_QUOTES, "UTF-8");
}

function mostrar($dato) {
    return ($dato === null || $dato === "") ? "—" : limpiar($dato);
}

$id = (int) ($_GET["id"] ?? 0);

$stmt = $conexion->prepare("SELECT * FROM integrantes WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows === 0) {
    die("Integrante no encontrado.");
}

$p = $resultado->fetch_assoc();

$nombreCompleto = $p["apellido_paterno"] . " " .
                  $p["apellido_materno"] . ", " . $p["nombres"];

$secciones = [
    "Datos personales" => [
        "Apellido paterno"   => $p["apellido_paterno"],
        "Apellido materno"   => $p["apellido_materno"],
        "Nombres"            => $p["nombres"],
        "Fecha de nacimiento"=> $p["fecha_nacimiento"],
    ],
    "Lugar de procedencia" => [
        "Ciudad"    => $p["ciudad"],
        "Provincia" => $p["provincia"],
        "Región"    => $p["region"],
        "Distrito"  => $p["distrito"],
    ],
    "Estado civil" => [
        "Estado civil" => $p["estado_civil"],
    ],
    "Datos de identificación y contacto" => [
        "DNI"       => $p["dni"],
        "Dirección" => $p["direccion"],
        "Celular"   => $p["celular"],
    ],
    "Información institucional" => [
        "Año de ingreso" => $p["fecha_ingreso"],
    ],
];

if (!empty($p["nombre_pareja"])) {
    $secciones["Estado civil"]["Nombre de la pareja"] = $p["nombre_pareja"];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ficha del Integrante</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<div class="pagina">

    <a href="lista.php" class="volver">← Volver a la lista</a>

    <h1><?php echo limpiar($nombreCompleto); ?></h1>
    <span class="solo-lectura">Solo consulta</span>

    <?php
    $nMemos = contar_memorandums($conexion, $id);
    $resAsist = asist_resumen_integrante($conexion, $id);
    ?>

    <div class="acciones">
        <a class="btn-sec" href="obligaciones_integrante.php?id=<?php echo $id; ?>">📅 Ver obligaciones</a>
        <a class="btn-sec" href="memorandums_integrante.php?id=<?php echo $id; ?>">📄 Memorándums<?php echo $nMemos !== null ? " (" . $nMemos . ")" : ""; ?></a>
        <a class="btn-sec" href="asistencias_integrante.php?id=<?php echo $id; ?>">📋 Asistencias<?php echo ($resAsist && $resAsist["porcentaje"] !== null) ? " (" . $resAsist["porcentaje"] . "%)" : ""; ?></a>
    </div>

    <?php foreach ($secciones as $titulo => $datos) { ?>

        <h3><?php echo limpiar($titulo); ?></h3>

        <?php foreach ($datos as $etiqueta => $valor) { ?>
            <div class="ficha-dato">
                <span><?php echo limpiar($etiqueta); ?></span>
                <strong><?php echo mostrar($valor); ?></strong>
            </div>
        <?php } ?>

    <?php } ?>

</div>

</body>
</html>
