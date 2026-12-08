<?php
/**
 * Validaciones de formularios del panel administrativo.
 * Requiere includes/seguridad.php.
 */

/**
 * Valida los datos de un servicio recibidos por POST.
 * @param array $post          Normalmente $_POST.
 * @param array $ids_negocio   IDs de negocios existentes.
 * @return array [datos, errores]
 */
function validar_servicio(array $post, array $ids_negocio): array
{
    $errores = [];

    $nombre      = trim($post['nombre'] ?? '');
    $descripcion = trim($post['descripcion'] ?? '');
    $duracion    = filter_var($post['duracion'] ?? '', FILTER_VALIDATE_INT,
                              ['options' => ['min_range' => 1, 'max_range' => 600]]);
    $precio_txt  = str_replace(',', '.', trim($post['precio'] ?? '0'));
    $precio      = filter_var($precio_txt === '' ? '0' : $precio_txt, FILTER_VALIDATE_FLOAT);
    $negocio     = trim($post['id_negocio'] ?? '');

    if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 100) {
        $errores[] = "El nombre del servicio debe tener entre 2 y 100 caracteres.";
    }
    if (mb_strlen($descripcion) > 500) {
        $errores[] = "La descripción no puede superar los 500 caracteres.";
    }
    if ($duracion === false) {
        $errores[] = "La duración debe ser un número entero de minutos entre 1 y 600.";
    }
    if ($precio === false || $precio < 0 || $precio > 10000000) {
        $errores[] = "El precio debe ser un número igual o mayor que 0.";
    }

    $id_negocio = null;
    if ($negocio !== '') {
        if (!ctype_digit($negocio) || !in_array((int)$negocio, array_map('intval', $ids_negocio), true)) {
            $errores[] = "El negocio seleccionado no existe.";
        } else {
            $id_negocio = (int)$negocio;
        }
    }

    return [[
        'nombre'      => $nombre,
        'descripcion' => $descripcion,
        'duracion'    => $duracion === false ? 0 : $duracion,
        'precio'      => $precio === false ? 0.0 : (float)$precio,
        'id_negocio'  => $id_negocio,
    ], $errores];
}

/** true si $fecha es una fecha real con formato AAAA-MM-DD. */
function es_fecha_valida(string $fecha): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $fecha);
    return $d && $d->format('Y-m-d') === $fecha;
}

/** true si $hora es HH:MM (24 h). */
function es_hora_valida(string $hora): bool
{
    return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora);
}

/** Lista de negocios [id_negocio, nombre] para los <select>. */
function listar_negocios(mysqli $conexion): array
{
    return $conexion->query("SELECT id_negocio, nombre FROM negocios ORDER BY nombre")
                    ->fetch_all(MYSQLI_ASSOC);
}

/** Cuenta cuántos administradores hay (para no dejar el sistema sin ninguno). */
function contar_administradores(mysqli $conexion): int
{
    $r = $conexion->query("SELECT COUNT(*) AS t FROM usuarios WHERE rol = 'administrador'");
    return (int)$r->fetch_assoc()['t'];
}
