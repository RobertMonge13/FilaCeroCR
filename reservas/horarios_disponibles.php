<?php

require_once __DIR__ . '/../includes/seguridad.php';
requerir_rol('cliente', '../iniciar_sesion.php');

require_once __DIR__ . '/../conexion.php';

header('Content-Type: application/json; charset=utf-8');

$id_servicio = isset($_GET['servicio'])
    ? (int) $_GET['servicio']
    : 0;

$id_profesional = isset($_GET['profesional'])
    ? (int) $_GET['profesional']
    : 0;

if ($id_servicio <= 0 || $id_profesional <= 0) {

    http_response_code(400);

    echo json_encode([
        'estado' => false,
        'mensaje' => 'Debe seleccionar un servicio y un profesional.',
        'horarios' => []
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

try {

    $consultaServicio = $conexion->prepare(
        "SELECT
            id_servicio,
            nombre_servicio,
            duracion
        FROM servicios
        WHERE id_servicio = ?"
    );

    $consultaServicio->bind_param(
        "i",
        $id_servicio
    );

    $consultaServicio->execute();

    $resultadoServicio =
        $consultaServicio->get_result();

    if ($resultadoServicio->num_rows === 0) {

        http_response_code(404);

        echo json_encode([
            'estado' => false,
            'mensaje' => 'El servicio seleccionado no existe.',
            'horarios' => []
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    $servicio =
        $resultadoServicio->fetch_assoc();


    $consultaProfesional = $conexion->prepare(
        "SELECT
            id_usuario,
            nombre
        FROM usuarios
        WHERE id_usuario = ?
        AND rol = 'profesional'"
    );

    $consultaProfesional->bind_param(
        "i",
        $id_profesional
    );

    $consultaProfesional->execute();

    $resultadoProfesional =
        $consultaProfesional->get_result();

    if ($resultadoProfesional->num_rows === 0) {

        http_response_code(404);

        echo json_encode([
            'estado' => false,
            'mensaje' => 'El profesional seleccionado no existe.',
            'horarios' => []
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    $profesional =
        $resultadoProfesional->fetch_assoc();


    $consultaHorarios = $conexion->prepare(
        "SELECT
            h.id_horario,
            h.fecha,
            h.hora
        FROM horarios h
        WHERE h.id_profesional = ?
        AND h.disponible = 1
        AND TIMESTAMP(h.fecha, h.hora) > NOW()
        AND NOT EXISTS (
            SELECT 1
            FROM citas c
            WHERE c.id_profesional = h.id_profesional
            AND c.fecha = h.fecha
            AND c.hora = h.hora
            AND c.estado <> 'Cancelada'
        )
        ORDER BY
            h.fecha ASC,
            h.hora ASC"
    );

    $consultaHorarios->bind_param(
        "i",
        $id_profesional
    );

    $consultaHorarios->execute();

    $resultadoHorarios =
        $consultaHorarios->get_result();

    $horarios = [];

    while (
        $fila =
        $resultadoHorarios->fetch_assoc()
    ) {

        $horarios[] = [
            'id_horario' =>
                (int) $fila['id_horario'],

            'fecha' =>
                $fila['fecha'],

            'hora' =>
                $fila['hora']
        ];
    }


    echo json_encode([
        'estado' => true,

        'mensaje' =>
            count($horarios) > 0
                ? 'Horarios disponibles encontrados.'
                : 'No hay horarios disponibles para esta selección.',

        'servicio' => [
            'id_servicio' =>
                (int) $servicio['id_servicio'],

            'nombre' =>
                $servicio['nombre_servicio'],

            'duracion' =>
                (int) $servicio['duracion']
        ],

        'profesional' => [
            'id_profesional' =>
                (int) $profesional['id_usuario'],

            'nombre' =>
                $profesional['nombre']
        ],

        'horarios' =>
            $horarios

    ], JSON_UNESCAPED_UNICODE);


} catch (mysqli_sql_exception $ex) {

    error_log(
        'FilaCeroCR - error al consultar horarios: ' .
        $ex->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        'estado' => false,
        'mensaje' => 'No fue posible consultar los horarios disponibles.',
        'horarios' => []
    ], JSON_UNESCAPED_UNICODE);
}