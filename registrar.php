<?php
require_once "auth.php";
require_once "conexion.php";
require_once "cargos_lib.php";
require_once "memorandums_lib.php";
require_once "asistencias_lib.php";

function limpiar($dato) {
    return htmlspecialchars($dato ?? "", ENT_QUOTES, "UTF-8");
}

$persona = [
    "id" => "", "apellido_paterno" => "", "apellido_materno" => "",
    "nombres" => "", "fecha_nacimiento" => "", "ciudad" => "",
    "provincia" => "", "region" => "", "distrito" => "",
    "estado_civil" => "", "nombre_pareja" => "", "dni" => "",
    "direccion" => "", "celular" => "", "fecha_ingreso" => ""
];

/* Si viene un id, se carga el integrante para editarlo */
$id = (int) ($_GET["id"] ?? 0);

if ($id > 0) {
    $stmt = $conexion->prepare("SELECT * FROM integrantes WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 0) {
        die("Integrante no encontrado.");
    }

    $persona = $resultado->fetch_assoc();
}

$editando = $id > 0;

/* Se muestra el formulario solo al editar o al crear uno nuevo;
   si no, se muestra la tabla de integrantes. */
$modoForm = $editando || isset($_GET["nuevo"]);

$todos = null;
if (!$modoForm) {
    $todos = $conexion->query(
        "SELECT id, apellido_paterno, apellido_materno, nombres, dni, celular, fecha_ingreso
         FROM integrantes
         ORDER BY " . sql_orden_integrantes()
    );
    if (!$todos) {
        die("Error al consultar integrantes.");
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $editando ? "Editar integrante" : ($modoForm ? "Nuevo integrante" : "Integrantes"); ?></title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<div class="pagina<?php echo $modoForm ? "" : " pagina-ancha"; ?>">

    <?php if ($modoForm) { ?>
        <a href="registrar.php" class="volver">← Volver a la lista de integrantes</a>
        <h1><?php echo $editando ? "Editar integrante" : "Nuevo integrante"; ?></h1>
    <?php } else { ?>
        <a href="index.php" class="volver">← Volver al inicio</a>
        <div class="cabecera-modulo">
            <h1>Integrantes</h1>
            <a href="registrar.php?nuevo=1" class="nuevo">+ Nuevo integrante</a>
        </div>
    <?php } ?>

    <div class="acciones">
        <a href="obligaciones.php" class="btn-sec">📋 Ir a Obligaciones</a>
        <?php if ($editando) { ?>
            <a href="obligaciones_integrante.php?id=<?php echo (int) $persona["id"]; ?>" class="btn-sec">📅 Ver obligaciones de esta persona</a>
            <?php $nMemos = contar_memorandums($conexion, (int) $persona["id"]); ?>
            <a href="memorandums_integrante.php?id=<?php echo (int) $persona["id"]; ?>" class="btn-sec">📄 Memorándums<?php echo $nMemos !== null ? " (" . $nMemos . ")" : ""; ?></a>
            <?php $resAsist = asist_resumen_integrante($conexion, (int) $persona["id"]); ?>
            <a href="asistencias_integrante.php?id=<?php echo (int) $persona["id"]; ?>" class="btn-sec">📋 Asistencias<?php echo ($resAsist && $resAsist["porcentaje"] !== null) ? " (" . $resAsist["porcentaje"] . "%)" : ""; ?></a>
        <?php } ?>
    </div>

    <?php if (isset($_GET["guardado"])) { ?>
        <div class="mensaje-exito">
            ✔ Integrante registrado correctamente.
            <a href="lista.php">Ver lista</a>
        </div>
    <?php } ?>

    <?php if (isset($_GET["actualizado"]) && $editando) { ?>
        <div class="mensaje-exito">
            ✔ Los datos de
            <strong><?php echo limpiar($persona["apellido_paterno"] . " " . $persona["apellido_materno"] . ", " . $persona["nombres"]); ?></strong>
            se actualizaron correctamente.
        </div>
    <?php } ?>

    <?php if (!$modoForm) {
        $total = $todos->num_rows;
    ?>

        <div class="barra-tabla">
            <input type="text" id="buscador"
                   placeholder="Buscar por apellidos, nombres o DNI...">
            <span class="contador-tabla">
                Mostrando <b id="n-visibles"><?php echo $total; ?></b> de <b><?php echo $total; ?></b>
            </span>
        </div>

        <?php if ($total === 0) { ?>
            <div class="vacio">Aún no hay integrantes. Usa «+ Nuevo integrante» para registrar el primero.</div>
        <?php } else { ?>

            <div class="tabla-scroll">
                <table class="tabla-int" id="tabla-int">
                    <thead>
                        <tr>
                            <th class="c-n">N.º</th>
                            <th>Apellidos y nombres</th>
                            <th class="c-dni">DNI</th>
                            <th class="c-cel">Celular</th>
                            <th class="c-ing">Ingreso</th>
                            <th class="c-acc"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $n = 0; while ($p = $todos->fetch_assoc()) {
                            $n++;
                            $pid = (int) $p["id"];
                            $ingreso = substr((string) $p["fecha_ingreso"], 0, 4);
                        ?>
                            <tr>
                                <td class="c-n"><?php echo $n; ?></td>
                                <td class="c-nombre">
                                    <a href="registrar.php?id=<?php echo $pid; ?>" title="Editar">
                                        <?php echo limpiar($p["apellido_paterno"] . " " . $p["apellido_materno"] . ", " . $p["nombres"]); ?>
                                    </a>
                                    <?php echo etiqueta_cargo(cargo_de($p)); ?>
                                </td>
                                <td class="c-dni"><?php echo $p["dni"] ? limpiar($p["dni"]) : '<span class="sin-dato-int">—</span>'; ?></td>
                                <td class="c-cel"><?php echo $p["celular"] ? limpiar($p["celular"]) : '<span class="sin-dato-int">—</span>'; ?></td>
                                <td class="c-ing"><?php echo $ingreso !== "" ? limpiar($ingreso) : '<span class="sin-dato-int">—</span>'; ?></td>
                                <td class="c-acc">
                                    <a href="registrar.php?id=<?php echo $pid; ?>">✏️ Editar</a>
                                    <a href="ver.php?id=<?php echo $pid; ?>">Ficha</a>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

        <?php } ?>

    <?php } ?>

    <?php if ($modoForm) { ?>
    <form action="guardar.php" method="POST">

        <input type="hidden" name="id" value="<?php echo (int) $persona["id"]; ?>">

        <h3>Datos personales</h3>

        <label>Apellido paterno</label>
        <input type="text" name="apellido_paterno"
               value="<?php echo limpiar($persona["apellido_paterno"]); ?>" required>

        <label>Apellido materno</label>
        <input type="text" name="apellido_materno"
               value="<?php echo limpiar($persona["apellido_materno"]); ?>" required>

        <label>Nombres</label>
        <input type="text" name="nombres"
               value="<?php echo limpiar($persona["nombres"]); ?>" required>

        <label>Fecha de nacimiento</label>
        <input type="date" name="fecha_nacimiento"
               value="<?php echo limpiar($persona["fecha_nacimiento"]); ?>">

        <h3>Lugar de procedencia</h3>

        <label>Ciudad</label>
        <input type="text" name="ciudad"
               value="<?php echo limpiar($persona["ciudad"]); ?>">

        <label>Provincia</label>
        <input type="text" name="provincia"
               value="<?php echo limpiar($persona["provincia"]); ?>">

        <label>Región</label>
        <input type="text" name="region"
               value="<?php echo limpiar($persona["region"]); ?>">

        <label>Distrito</label>
        <input type="text" name="distrito"
               value="<?php echo limpiar($persona["distrito"]); ?>">

        <h3>Estado civil</h3>

        <label>Seleccionar estado civil</label>

        <select name="estado_civil" id="estado_civil">
            <option value="">Seleccione una opción</option>
            <?php
            foreach (["Soltero", "Casado", "Conviviente", "Viudo", "Divorciado"] as $estado) {
                $sel = ($persona["estado_civil"] === $estado) ? "selected" : "";
                echo "<option value='$estado' $sel>$estado</option>";
            }
            ?>
        </select>

        <div id="pareja-contenedor" style="display:none;">
            <label>Nombre de la pareja</label>
            <input type="text" name="nombre_pareja"
                   value="<?php echo limpiar($persona["nombre_pareja"]); ?>">
        </div>

        <h3>Datos de identificación y contacto</h3>

        <label>DNI</label>
        <input type="text" name="dni" maxlength="8"
               pattern="[0-9]{8}"
               title="Ingrese exactamente 8 dígitos"
               value="<?php echo limpiar($persona["dni"]); ?>">

        <label>Dirección</label>
        <input type="text" name="direccion"
               value="<?php echo limpiar($persona["direccion"]); ?>">

        <label>Número de celular</label>
        <input type="tel" name="celular"
               value="<?php echo limpiar($persona["celular"]); ?>">

        <h3>Información institucional</h3>

        <label>Año de ingreso a la entidad</label>
        <input type="number" name="fecha_ingreso"
               min="1900" max="2100"
               placeholder="Ejemplo: 2020"
               value="<?php echo limpiar($persona["fecha_ingreso"]); ?>">

        <button type="submit" class="guardar">
            <?php echo $editando ? "Guardar cambios" : "Guardar información"; ?>
        </button>

    </form>

    <?php } ?>

</div>

<script>
const estadoCivil = document.getElementById("estado_civil");
const pareja = document.getElementById("pareja-contenedor");

if (estadoCivil && pareja) {
    function mostrarPareja() {
        pareja.style.display =
            ["Casado", "Conviviente", "Viudo", "Divorciado"].includes(estadoCivil.value)
            ? "block" : "none";
    }
    estadoCivil.addEventListener("change", mostrarPareja);
    mostrarPareja();
}

const buscador = document.getElementById("buscador");
if (buscador) {
    const filas = document.querySelectorAll("#tabla-int tbody tr");
    const visibles = document.getElementById("n-visibles");

    buscador.addEventListener("input", function () {
        const texto = this.value.toLowerCase().trim();
        let n = 0;

        filas.forEach(tr => {
            const coincide = tr.textContent.toLowerCase().includes(texto);
            tr.style.display = coincide ? "" : "none";
            if (coincide) n++;
        });

        visibles.textContent = n;
    });
}
</script>

</body>
</html>
