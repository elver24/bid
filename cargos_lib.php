<?php
/* ORDEN OFICIAL DE LAS LISTAS (no toca la base de datos)

   1.º Guía Mayor · 2.º Guía Menor · 3.º Integrantes (A-Z) · 4.º Novillos (A-Z)

   Se reconoce a cada persona por su nombre, escrito como:
   APELLIDO PATERNO  APELLIDO MATERNO  NOMBRES
   (no importan mayúsculas, tildes ni espacios de más).
   Si algún día cambia un guía o un novillo, solo edita estas listas. */

const GUIA_MAYOR = [
    "Incarroca Chipana Santos"
];

const GUIA_MENOR = [
    "Galicia Molina Antonio"
];

const NOVILLOS = [
    "Baca Ochoa Jharol",
    "Cardenas Uscamayta Cristobal Habran",
    "Nina Alagon Gabriel Omar",
    "Nina Quispe Antony Braulio",
    "Suarez Molleda Luis Norman",
    "Valdeiglesias Moreano Jose Antonio",
    "Zuñiga Lopez Luis Sebastian"
];

const CARGOS = [
    "guia_mayor" => "Guía Mayor",
    "guia_menor" => "Guía Menor",
    "integrante" => "Integrante",
    "novillo"    => "Novillo"
];

/* Minúsculas, sin tildes y con un solo espacio entre palabras */
function norm_nombre($texto) {
    $t = mb_strtolower(trim((string) $texto), "UTF-8");
    $t = strtr($t, [
        "á" => "a", "é" => "e", "í" => "i", "ó" => "o", "ú" => "u",
        "ü" => "u", "ñ" => "n"
    ]);
    return preg_replace('/\s+/', " ", $t);
}

/* Cargo de una persona: guia_mayor, guia_menor, novillo o integrante.
   $p debe traer apellido_paterno, apellido_materno y nombres. */
function cargo_de($p) {
    static $mapa = null;

    if ($mapa === null) {
        $mapa = [];
        foreach (GUIA_MAYOR as $n) { $mapa[norm_nombre($n)] = "guia_mayor"; }
        foreach (GUIA_MENOR as $n) { $mapa[norm_nombre($n)] = "guia_menor"; }
        foreach (NOVILLOS as $n)   { $mapa[norm_nombre($n)] = "novillo"; }
    }

    $completo = norm_nombre(
        ($p["apellido_paterno"] ?? "") . " " .
        ($p["apellido_materno"] ?? "") . " " .
        ($p["nombres"] ?? "")
    );

    return $mapa[$completo] ?? "integrante";
}

/* Etiqueta pequeña junto al nombre (los integrantes comunes no llevan) */
function etiqueta_cargo($cargo) {
    if (!isset(CARGOS[$cargo]) || $cargo === "integrante") {
        return "";
    }
    return '<span class="tag-cargo tag-' . $cargo . '">' . CARGOS[$cargo] . '</span>';
}

/* Para usar en: "... FROM integrantes ORDER BY " . sql_orden_integrantes() */
function sql_orden_integrantes() {
    $nombre = "TRIM(REPLACE(CONCAT_WS(' ', apellido_paterno, apellido_materno, nombres), '  ', ' '))";

    $lista = function ($nombres) {
        $q = [];
        foreach ($nombres as $n) {
            $n = preg_replace('/\s+/', " ", trim($n));
            $q[] = "'" . str_replace(["\\", "'"], ["\\\\", "''"], $n) . "'";
        }
        return implode(", ", $q);
    };

    return "CASE
                WHEN $nombre IN (" . $lista(GUIA_MAYOR) . ") THEN 1
                WHEN $nombre IN (" . $lista(GUIA_MENOR) . ") THEN 2
                WHEN $nombre IN (" . $lista(NOVILLOS) . ") THEN 4
                ELSE 3
            END, apellido_paterno, apellido_materno, nombres";
}
