<?php
require_once "auth.php";
require_once "conexion.php";
require_once "funciones.php";

$anioActual = (int) date("Y");
$id = (int) ($_GET["id"] ?? 0);

$stmt = $conexion->prepare(
    "SELECT id, apellido_paterno, apellido_materno, nombres, fecha_ingreso
     FROM integrantes WHERE id = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    die("Integrante no encontrado.");
}
$p = $res->fetch_assoc();

$stmt = $conexion->prepare("SELECT * FROM obligaciones WHERE integrante_id = ?");
if (!$stmt) {
    die("Falta la tabla 'obligaciones'. Ejecuta primero crear_tabla_obligaciones.sql en phpMyAdmin.");
}
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();

$registros = [];
while ($f = $res->fetch_assoc()) {
    $registros[(int) $f["anio"]] = $f;
}

$fEstado = $_GET["estado"] ?? "todos";
if (!in_array($fEstado, ["todos", "cumplido", "pendiente"], true)) {
    $fEstado = "todos";
}

$todas = [];
$cumplidos = 0;

foreach (anios_de($p, $registros, $anioActual) as $anio) {
    $ob = $registros[$anio] ?? null;
    $ok = ($ob && (int) $ob["cumplido"] === 1);
    if ($ok) {
        $cumplidos++;
    }
    $todas[] = ["anio" => $anio, "ob" => $ob, "ok" => $ok];
}

$total = count($todas);
$pendientes = $total - $cumplidos;
$porcentaje = $total > 0 ? round($cumplidos * 100 / $total) : 0;

$filas = array_filter($todas, function ($f) use ($fEstado) {
    if ($fEstado === "cumplido") return $f["ok"];
    if ($fEstado === "pendiente") return !$f["ok"];
    return true;
});

$ingreso = anio_ingreso($p, $anioActual);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Obligaciones del integrante</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<div class="pagina">

    <a href="ver.php?id=<?php echo $id; ?>" class="volver">← Volver a la ficha</a>

    <h1><?php echo limpiar(nombre_completo($p)); ?></h1>
    <p class="subtitulo">
        Obligaciones por año
        <?php echo $ingreso ? "· Ingresó en " . $ingreso : "· Año de ingreso sin registrar"; ?>
    </p>

    <div class="stats">
        <div class="stat stat-verde">
            <span>✔ Cumplidas</span>
            <strong><?php echo $cumplidos; ?></strong>
        </div>
        <div class="stat stat-rojo">
            <span>✘ Pendientes</span>
            <strong><?php echo $pendientes; ?></strong>
        </div>
        <div class="stat">
            <span>Cumplimiento</span>
            <strong><?php echo $porcentaje; ?>%</strong>
            <div class="barra"><div style="width:<?php echo $porcentaje; ?>%"></div></div>
        </div>
    </div>

    <div class="pills">
        <a class="pill <?php echo $fEstado === "todos" ? "activo" : ""; ?>"
           href="?id=<?php echo $id; ?>&estado=todos">Todos (<?php echo $total; ?>)</a>
        <a class="pill pill-verde <?php echo $fEstado === "cumplido" ? "activo" : ""; ?>"
           href="?id=<?php echo $id; ?>&estado=cumplido">✔ Cumplidas (<?php echo $cumplidos; ?>)</a>
        <a class="pill pill-rojo <?php echo $fEstado === "pendiente" ? "activo" : ""; ?>"
           href="?id=<?php echo $id; ?>&estado=pendiente">✘ Faltan (<?php echo $pendientes; ?>)</a>
    </div>

    <?php if (empty($filas)) { ?>
        <div class="vacio">No hay obligaciones para mostrar.</div>
    <?php } ?>

    <?php foreach ($filas as $fila) { ?>
        <div class="fila">
            <div class="anio-badge"><?php echo (int) $fila["anio"]; ?></div>

            <div class="estado <?php echo $fila["ok"] ? "ok" : "falta"; ?>">
                <?php echo $fila["ok"] ? "✔" : "✘"; ?>
            </div>

            <div class="fila-info">
                <strong><?php echo $fila["ok"] ? "Cumplido" : "Pendiente"; ?>
                    <?php if ($fila["anio"] === $anioActual) { ?>
                        <span class="etiqueta">Este año</span>
                    <?php } ?>
                </strong>
                <small><?php echo detalle_obligacion($fila["ob"]); ?></small>
            </div>
        </div>
    <?php } ?>

</div>

</body>
</html>
