<?php
/* Funciones compartidas del módulo de obligaciones */

function limpiar($dato) {
    return htmlspecialchars($dato ?? "", ENT_QUOTES, "UTF-8");
}

const MESES = [
    1 => "Enero", 2 => "Febrero", 3 => "Marzo", 4 => "Abril",
    5 => "Mayo", 6 => "Junio", 7 => "Julio", 8 => "Agosto",
    9 => "Septiembre", 10 => "Octubre", 11 => "Noviembre", 12 => "Diciembre"
];

const TIPOS = ["Comida", "Cerveza", "Artículo"];

function clase_tipo($tipo) {
    $mapa = ["Comida" => "comida", "Cerveza" => "cerveza", "Artículo" => "articulo"];
    return $mapa[$tipo] ?? "";
}

function nombre_completo($p) {
    return $p["apellido_paterno"] . " " . $p["apellido_materno"] . ", " . $p["nombres"];
}

/* Año de ingreso (null si no está registrado o no es válido) */
function anio_ingreso($p, $anioActual) {
    $a = (int) substr((string) ($p["fecha_ingreso"] ?? ""), 0, 4);
    return ($a >= 1900 && $a <= $anioActual) ? $a : null;
}

/* Años que se muestran de una persona: los que tiene registrados
   más el año en curso (para saber si ya puso o aún le falta).
   $registros está indexado por año. */
function anios_de($p, $registros, $anioActual) {
    $anios = array_keys($registros);
    $anios[] = $anioActual;
    $anios = array_unique($anios);
    rsort($anios);
    return $anios;
}

/* Texto con tipo, actividad, mes y lo que puso */
function detalle_obligacion($ob) {
    if (!$ob) {
        return "Aún sin registrar";
    }

    $html = "";

    if (!empty($ob["tipo"])) {
        $html .= '<span class="etiqueta etiqueta-' . clase_tipo($ob["tipo"]) . '">'
               . limpiar($ob["tipo"]) . '</span>';
    }

    $partes = [];

    if (!empty($ob["actividad"])) {
        $partes[] = limpiar($ob["actividad"]);
    }
    if (!empty($ob["mes"]) && isset(MESES[(int) $ob["mes"]])) {
        $partes[] = MESES[(int) $ob["mes"]];
    }
    if (!empty($ob["detalle"])) {
        $partes[] = limpiar($ob["detalle"]);
    }

    $html .= implode(" · ", $partes);

    return $html === "" ? "Sin detalles" : $html;
}
