<?php
require_once "auth.php";
require_once "conexion.php";
require_once "cargos_lib.php";
require_once "funciones.php";

$ob = [
    "id" => 0,
    "integrante_id" => (int) ($_GET["integrante"] ?? 0),
    "anio" => (int) ($_GET["anio"] ?? date("Y")),
    "mes" => "",
    "actividad" => "",
    "tipo" => "",
    "detalle" => "",
    "cumplido" => 0
];

$id = (int) ($_GET["id"] ?? 0);

if ($id > 0) {
    $stmt = $conexion->prepare("SELECT * FROM obligaciones WHERE id = ?");
    if (!$stmt) {
        die("Falta la tabla 'obligaciones'. Ejecuta primero crear_tabla_obligaciones.sql.");
    }
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 0) {
        die("Obligación no encontrada.");
    }
    $ob = $res->fetch_assoc();
}

$editando = $id > 0;

$integrantes = $conexion->query(
    "SELECT id, apellido_paterno, apellido_materno, nombres
     FROM integrantes
     ORDER BY " . sql_orden_integrantes()
);

$tipos = TIPOS;
if (!empty($ob["tipo"]) && !in_array($ob["tipo"], $tipos, true)) {
    $tipos[] = $ob["tipo"];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $editando ? "Editar obligación" : "Nueva obligación"; ?></title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<div class="pagina">

    <a href="obligaciones.php?anio=<?php echo (int) $ob["anio"]; ?>" class="volver">← Volver a obligaciones</a>

    <h1><?php echo $editando ? "Editar obligación" : "Nueva obligación"; ?></h1>

    <form action="guardar_obligacion.php" method="POST">

        <input type="hidden" name="id" value="<?php echo (int) $ob["id"]; ?>">

        <label>Integrante</label>
        <select name="integrante_id" required>
            <option value="">Seleccione un integrante</option>
            <?php while ($p = $integrantes->fetch_assoc()) { ?>
                <option value="<?php echo (int) $p["id"]; ?>"
                    <?php echo ((int) $p["id"] === (int) $ob["integrante_id"]) ? "selected" : ""; ?>>
                    <?php echo limpiar(nombre_completo($p)); ?>
                </option>
            <?php } ?>
        </select>

        <label>Año</label>
        <input type="number" name="anio" min="1900" max="2100" required
               value="<?php echo (int) $ob["anio"]; ?>">

        <label>Mes aproximado</label>
        <select name="mes">
            <option value="">Sin definir</option>
            <?php foreach (MESES as $n => $nombre) { ?>
                <option value="<?php echo $n; ?>"
                    <?php echo ((int) $ob["mes"] === $n) ? "selected" : ""; ?>>
                    <?php echo $nombre; ?>
                </option>
            <?php } ?>
        </select>

        <label>Nombre de la actividad</label>
        <input type="text" name="actividad" maxlength="150"
               value="<?php echo limpiar($ob["actividad"]); ?>">

        <label>Tipo de aporte</label>
        <select name="tipo">
            <option value="">Sin definir</option>
            <?php foreach ($tipos as $t) { ?>
                <option value="<?php echo limpiar($t); ?>"
                    <?php echo ($ob["tipo"] === $t) ? "selected" : ""; ?>>
                    <?php echo limpiar($t); ?>
                </option>
            <?php } ?>
        </select>

        <label>¿Qué puso? (artículo, comida o cerveza)</label>
        <input type="text" name="detalle" maxlength="255"
               value="<?php echo limpiar($ob["detalle"]); ?>">

        <label>Estado</label>
        <select name="cumplido">
            <option value="0" <?php echo ((int) $ob["cumplido"] === 0) ? "selected" : ""; ?>>✘ Pendiente (aún falta poner)</option>
            <option value="1" <?php echo ((int) $ob["cumplido"] === 1) ? "selected" : ""; ?>>✔ Cumplido (ya puso)</option>
        </select>

        <button type="submit" class="guardar">
            <?php echo $editando ? "Guardar cambios" : "Guardar obligación"; ?>
        </button>

    </form>

</div>

</body>
</html>
