<?php
require_once "auth.php";
require_once "conexion.php";
require_once "cargos_lib.php";
require_once "funciones.php";
require_once "asistencias_lib.php";

$anioActual = (int) date("Y");

$r = [
    "id" => 0,
    "fecha" => date("Y-m-d"),
    "tipo" => "Ordinaria",
    "titulo" => "",
    "observacion" => ""
];

$id = (int) ($_GET["id"] ?? 0);
$estados = [];   /* integrante_id => estado ya guardado */

if ($id > 0) {
    $stmt = $conexion->prepare("SELECT * FROM reuniones WHERE id = ?");
    if (!$stmt) {
        die("Faltan las tablas de asistencias. Ejecuta primero crear_tablas_asistencias.sql.");
    }
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 0) {
        die("Reunión no encontrada.");
    }
    $r = $res->fetch_assoc();
    $stmt->close();

    $stmt = $conexion->prepare("SELECT integrante_id, estado FROM asistencias WHERE reunion_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($f = $res->fetch_assoc()) {
        $estados[(int) $f["integrante_id"]] = $f["estado"];
    }
    $stmt->close();
}

$editando = $id > 0;
$anioReunion = (int) substr($r["fecha"], 0, 4);

$integrantes = $conexion->query(
    "SELECT id, apellido_paterno, apellido_materno, nombres, fecha_ingreso
     FROM integrantes
     ORDER BY " . sql_orden_integrantes()
);
if (!$integrantes) {
    die("Error al consultar integrantes.");
}

$tipos = ASIST_TIPOS;
if (!in_array($r["tipo"], $tipos, true)) {
    $tipos[] = $r["tipo"];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $editando ? "Editar reunión" : "Nueva reunión"; ?></title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<div class="pagina pagina-ancha">

    <a href="asistencias.php" class="volver">← Volver a asistencias</a>

    <h1><?php echo $editando ? "Editar reunión" : "Nueva reunión"; ?></h1>

    <form action="guardar_reunion.php" method="POST" id="form-reunion">

        <input type="hidden" name="id" value="<?php echo (int) $r["id"]; ?>">

        <h3>Datos de la reunión</h3>

        <div class="filtros" style="padding-bottom:0">
            <div>
                <label>Fecha</label>
                <input type="date" name="fecha" id="fecha" required
                       value="<?php echo limpiar($r["fecha"]); ?>">
            </div>

            <div>
                <label>Tipo</label>
                <select name="tipo">
                    <?php foreach ($tipos as $t) { ?>
                        <option value="<?php echo limpiar($t); ?>"
                            <?php echo ($r["tipo"] === $t) ? "selected" : ""; ?>>
                            <?php echo limpiar($t); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <div>
                <label>Título o motivo (opcional)</label>
                <input type="text" name="titulo" maxlength="150"
                       placeholder="Ejemplo: Reunión de enero"
                       value="<?php echo limpiar($r["titulo"]); ?>">
            </div>
        </div>

        <label>Observación (opcional)</label>
        <input type="text" name="observacion" maxlength="255"
               value="<?php echo limpiar($r["observacion"]); ?>">

        <h3>Asistencia</h3>

        <p class="subtitulo" style="margin-top:0">
            Todos empiezan en <strong>F</strong>: marca a quienes llegaron.
            <strong>P</strong> Presente · <strong>T</strong> Tardanza · <strong>F</strong> Falta · <strong>Pm</strong> Permiso.
            El permiso no baja el porcentaje y la tardanza cuenta como asistencia.
        </p>

        <div class="barra-acciones">
            <button type="button" class="btn-sec" id="todos-presentes">✔ Marcar todos presentes</button>
            <button type="button" class="btn-sec" id="todos-falta">↺ Reiniciar todos a falta</button>
        </div>

        <input type="text" id="buscador" placeholder="Buscar por apellidos o nombres...">

        <div class="contadores">
            <span class="chip-as as-presente">Presentes <b id="n-presente">0</b></span>
            <span class="chip-as as-tardanza">Tardanzas <b id="n-tardanza">0</b></span>
            <span class="chip-as as-falta">Faltas <b id="n-falta">0</b></span>
            <span class="chip-as as-permiso">Permisos <b id="n-permiso">0</b></span>
            <span class="contador-total">Total <b id="n-total">0</b></span>
        </div>

        <div class="lista-asist" id="lista-asist">
            <?php
            $n = 0;
            while ($p = $integrantes->fetch_assoc()) {
                $pid = (int) $p["id"];
                $ing = anio_ingreso($p, $anioActual);
                $fijo = isset($estados[$pid]);
                $oculto = (!$fijo && $ing !== null && $ing > $anioReunion);
                $actual = $estados[$pid] ?? "falta";
                $n++;
            ?>
                <div class="fila-asist"
                     data-ingreso="<?php echo (int) $ing; ?>"
                     data-fijo="<?php echo $fijo ? 1 : 0; ?>"
                     <?php echo $oculto ? "hidden" : ""; ?>>

                    <span class="num"><?php echo $n; ?></span>
                    <span class="nombre"><?php echo limpiar(nombre_completo($p)); ?><?php echo etiqueta_cargo(cargo_de($p)); ?></span>

                    <div class="opciones">
                        <?php foreach (ASIST_ESTADOS as $clave => $e) { ?>
                            <label class="opt as-<?php echo $clave; ?>" title="<?php echo limpiar($e["etiqueta"]); ?>">
                                <input type="radio" name="estado[<?php echo $pid; ?>]"
                                       value="<?php echo $clave; ?>"
                                       aria-label="<?php echo limpiar($e["etiqueta"]); ?>"
                                       <?php echo ($actual === $clave) ? "checked" : ""; ?>
                                       <?php echo $oculto ? "disabled" : ""; ?>>
                                <span><?php echo limpiar($e["corto"]); ?></span>
                            </label>
                        <?php } ?>
                    </div>
                </div>
            <?php } ?>
        </div>

        <button type="submit" class="guardar">
            <?php echo $editando ? "Guardar cambios" : "Guardar reunión"; ?>
        </button>

    </form>

    <?php if ($editando) { ?>
        <form action="eliminar_reunion.php" method="POST" style="margin-top:30px"
              onsubmit="return confirm('¿Eliminar esta reunión y toda su asistencia? Esta acción no se puede deshacer.');">
            <input type="hidden" name="id" value="<?php echo (int) $r["id"]; ?>">
            <button type="submit" class="btn-peligro">🗑 Eliminar esta reunión</button>
        </form>
    <?php } ?>

</div>

<script>
const fecha = document.getElementById("fecha");
const filas = Array.from(document.querySelectorAll(".fila-asist"));
const ESTADOS = ["presente", "tardanza", "falta", "permiso"];

/* Cuenta solo a quienes corresponden a la reunión (no ocultos por fecha) */
function contar() {
    const t = { presente: 0, tardanza: 0, falta: 0, permiso: 0 };
    let total = 0;

    filas.forEach(f => {
        if (f.hidden) return;
        const marcado = f.querySelector("input:checked");
        if (marcado) { t[marcado.value]++; total++; }
    });

    ESTADOS.forEach(e => document.getElementById("n-" + e).textContent = t[e]);
    document.getElementById("n-total").textContent = total;
}

/* Quien ingresó DESPUÉS del año de la reunión no aparece ni cuenta */
function actualizarSegunFecha() {
    const anio = parseInt((fecha.value || "").substr(0, 4), 10) || 0;

    filas.forEach(f => {
        const ingreso = parseInt(f.dataset.ingreso, 10) || 0;
        const oculto = f.dataset.fijo !== "1" && ingreso > 0 && anio > 0 && ingreso > anio;
        f.hidden = oculto;
        f.querySelectorAll("input").forEach(i => i.disabled = oculto);
    });
    contar();
}

function marcarTodos(estado) {
    filas.forEach(f => {
        if (f.hidden) return;
        f.querySelector('input[value="' + estado + '"]').checked = true;
    });
    contar();
}

document.getElementById("todos-presentes").addEventListener("click", () => marcarTodos("presente"));
document.getElementById("todos-falta").addEventListener("click", () => marcarTodos("falta"));

document.getElementById("lista-asist").addEventListener("change", contar);
fecha.addEventListener("change", actualizarSegunFecha);
fecha.addEventListener("input", actualizarSegunFecha);

document.getElementById("buscador").addEventListener("input", function () {
    const texto = this.value.toLowerCase();
    filas.forEach(f => {
        const nombre = f.querySelector(".nombre").textContent.toLowerCase();
        f.classList.toggle("oculto-busqueda", !nombre.includes(texto));
    });
});

actualizarSegunFecha();
</script>

</body>
</html>
