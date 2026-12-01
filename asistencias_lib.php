<?php
/* Utilidades del módulo de asistencias (no define limpiar() para no chocar
   con ver.php y registrar.php, que tienen la suya). */

const ASIST_ESTADOS = [
    "presente" => ["etiqueta" => "Presente", "corto" => "P"],
    "tardanza" => ["etiqueta" => "Tardanza", "corto" => "T"],
    "falta"    => ["etiqueta" => "Falta",    "corto" => "F"],
    "permiso"  => ["etiqueta" => "Permiso",  "corto" => "Pm"]
];

const ASIST_TIPOS = ["Ordinaria", "Extraordinaria", "Actividad"];

/* Por debajo de este % de asistencia, el porcentaje se pinta en rojo */
const ASIST_UMBRAL_BAJO = 60;

/* REGLA DEL PORCENTAJE:
   - Presente y Tardanza cuentan como que asistió.
   - Falta cuenta en contra.
   - Permiso NO cuenta (ni a favor ni en contra).
   % = (presentes + tardanzas) / (presentes + tardanzas + faltas) */
function asist_porcentaje($presentes, $tardanzas, $faltas) {
    $validas = $presentes + $tardanzas + $faltas;
    if ($validas === 0) {
        return null;
    }
    return (int) round(($presentes + $tardanzas) * 100 / $validas);
}

function asist_clase_pct($pct) {
    if ($pct === null) return "";
    return $pct < ASIST_UMBRAL_BAJO ? "pct-bajo" : ($pct >= 85 ? "pct-alto" : "");
}

/* Resumen de un integrante (null si las tablas aún no existen) */
function asist_resumen_integrante($conexion, $integranteId) {
    $stmt = $conexion->prepare(
        "SELECT estado, COUNT(*) FROM asistencias WHERE integrante_id = ? GROUP BY estado"
    );
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param("i", $integranteId);
    $stmt->execute();
    $stmt->bind_result($estado, $n);

    $r = ["presente" => 0, "tardanza" => 0, "falta" => 0, "permiso" => 0];
    while ($stmt->fetch()) {
        if (isset($r[$estado])) {
            $r[$estado] = (int) $n;
        }
    }
    $stmt->close();

    $r["total"] = array_sum($r);
    $r["porcentaje"] = asist_porcentaje($r["presente"], $r["tardanza"], $r["falta"]);
    return $r;
}

function asist_fecha($fecha) {
    return $fecha ? date("d/m/Y", strtotime($fecha)) : "—";
}

function asist_titulo($r) {
    return (!empty($r["titulo"])) ? $r["titulo"] : ($r["tipo"] ?? "Reunión");
}
