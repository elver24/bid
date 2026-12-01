<?php
require_once "auth.php";
require_once "conexion.php";
require_once "funciones.php";
require_once "asistencias_lib.php";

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
$stmt->close();

$stmt = $conexion->prepare(
    "SELECT r.id, r.fecha, r.titulo, r.tipo, a.estado
     FROM asistencias a
     JOIN reuniones r ON r.id = a.reunion_id
     WHERE a.integrante_id = ?
     ORDER BY r.fecha DESC, r.id DESC"
);
if (!$stmt) {
    die("Faltan las tablas de asistencias. Ejecuta primero crear_tablas_asistencias.sql en phpMyAdmin.");
}
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();

$todas = [];
$anios = [];
while ($f = $res->fetch_assoc()) {
    $todas[] = $f;
    $anios[(int) substr($f["fecha"], 0, 4)] = true;
}
$anios = array_keys($anios);
rsort($anios);

/* Filtro por año */
$fAnio = $_GET["anio"] ?? "todos";
$todos = ($fAnio === "todos");
$anioSel = (int) $fAnio;

$filas = array_values(array_filter($todas, function ($f) use ($todos, $anioSel) {
    return $todos || (int) substr($f["fecha"], 0, 4) === $anioSel;
}));

$c = ["presente" => 0, "tardanza" => 0, "falta" => 0, "permiso" => 0];
foreach ($filas as $f) {
    if (isset($c[$f["estado"]])) {
        $c[$f["estado"]]++;
    }
}
$pct = asist_porcentaje($c["presente"], $c["tardanza"], $c["falta"]);

$anioActual = (int) date("Y");
$ingreso = anio_ingreso($p, $anioActual);

function url_est($id, $a) {
    return "asistencias_integrante.php?id=" . (int) $id . "&anio=" . urlencode((string) $a);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asistencias del integrante</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<div class="pagina">

    <a href="ver.php?id=<?php echo $id; ?>" class="volver">← Volver a la ficha</a>

    <h1><?php echo limpiar(nombre_completo($p)); ?></h1>
    <p class="subtitulo">
        Historial de asistencias
        <?php echo $ingreso ? "· Ingresó en " . $ingreso : ""; ?>
    </p>

    <div class="stats">
        <div class="stat stat-verde">
            <span>Presentes</span>
            <strong><?php echo $c["presente"]; ?></strong>
        </div>
        <div class="stat">
            <span>Tardanzas</span>
            <strong><?php echo $c["tardanza"]; ?></strong>
        </div>
        <div class="stat stat-rojo">
            <span>Faltas</span>
            <strong><?php echo $c["falta"]; ?></strong>
        </div>
        <div class="stat">
            <span>Permisos</span>
            <strong><?php echo $c["permiso"]; ?></strong>
        </div>
        <div class="stat">
            <span>Asistencia</span>
            <strong class="<?php echo asist_clase_pct($pct); ?>"><?php echo $pct === null ? "—" : $pct . "%"; ?></strong>
            <div class="barra"><div style="width:<?php echo (int) $pct; ?>%"></div></div>
        </div>
    </div>

    <?php if (!empty($anios)) { ?>
        <div class="pills">
            <a class="pill <?php echo $todos ? "activo" : ""; ?>"
               href="<?php echo limpiar(url_est($id, "todos")); ?>">Todos los años</a>
            <?php foreach ($anios as $a) { ?>
                <a class="pill <?php echo (!$todos && $a === $anioSel) ? "activo" : ""; ?>"
                   href="<?php echo limpiar(url_est($id, $a)); ?>"><?php echo $a; ?></a>
            <?php } ?>
        </div>
    <?php } ?>

    <?php if (empty($filas)) { ?>
        <div class="vacio">Esta persona aún no tiene asistencias registradas.</div>
    <?php } ?>

    <?php foreach ($filas as $f) {
        $e = ASIST_ESTADOS[$f["estado"]] ?? null;
    ?>
        <div class="fila">
            <div class="fecha-badge"><?php echo asist_fecha($f["fecha"]); ?></div>

            <div class="fila-info">
                <strong><?php echo limpiar(asist_titulo($f)); ?></strong>
                <small><span class="etiqueta"><?php echo limpiar($f["tipo"]); ?></span></small>
            </div>

            <?php if ($e) { ?>
                <span class="chip-as as-<?php echo limpiar($f["estado"]); ?>"><?php echo limpiar($e["etiqueta"]); ?></span>
            <?php } ?>
        </div>
    <?php } ?>

</div>

</body>
</html>
