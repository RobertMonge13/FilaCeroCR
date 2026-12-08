<?php

require_once __DIR__ . '/../includes/seguridad.php';
requerir_rol('cliente', '../iniciar_sesion.php');

require_once __DIR__ . '/../conexion.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);

    echo json_encode([
        'estado' => false,
        'mensaje' => 'Método no permitido.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

csrf_validar();

$id_usuario = (int) ($_SESSION['id_usuario'] ?? 0);

$id_cita = isset($_POST['id_cita'])
    ? (int) $_POST['id_cita']
    : 0;

if ($id_usuario <= 0 || $id_cita <= 0) {

    http_response_code(400);

    echo json_encode([
        'estado' => false,
        'mensaje' => 'No se pudo identificar la cita.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

try {

    $conexion->begin_transaction();


    $consultaCliente = $conexion->prepare(
        "SELECT id_cliente
        FROM clientes
        WHERE id_usuario = ?
        LIMIT 1"
    );

    $consultaCliente->bind_param(
        "i",
        $id_usuario
    );

    $consultaCliente->execute();

    $cliente =
        $consultaCliente
            ->get_result()
            ->fetch_assoc();


    if (!$cliente) {

        throw new Exception(
            'No se encontró el cliente asociado a esta cuenta.'
        );
    }


    $id_cliente =
        (int) $cliente['id_cliente'];


    $consultaCita = $conexion->prepare(
        "SELECT
            id_cita,
            id_cliente,
            id_horario,
            fecha,
            hora,
            estado
        FROM citas
        WHERE id_cita = ?
        AND id_cliente = ?
        LIMIT 1
        FOR UPDATE"
    );

    $consultaCita->bind_param(
        "ii",
        $id_cita,
        $id_cliente
    );

    $consultaCita->execute();

    $cita =
        $consultaCita
            ->get_result()
            ->fetch_assoc();


    if (!$cita) {

        throw new Exception(
            'La cita no existe o no pertenece a este cliente.'
        );
    }


    if ($cita['estado'] === 'Cancelada') {

        throw new Exception(
            'La cita ya se encuentra cancelada.'
        );
    }


    if ($cita['estado'] === 'Finalizada') {

        throw new Exception(
            'No se puede cancelar una cita que ya fue finalizada.'
        );
    }


    if ($cita['estado'] === 'En atención') {

        throw new Exception(
            'No se puede cancelar una cita que ya está en atención.'
        );
    }


    $fechaHoraCita =
        strtotime(
            $cita['fecha'] .
            ' ' .
            $cita['hora']
        );


    if ($fechaHoraCita === false) {

        throw new Exception(
            'No fue posible validar la fecha de la cita.'
        );
    }


    if ($fechaHoraCita <= time()) {

        throw new Exception(
            'No se puede cancelar una cita cuya fecha ya pasó.'
        );
    }


    $dosHorasAntes =
        time() + (2 * 60 * 60);


    if ($fechaHoraCita < $dosHorasAntes) {

        throw new Exception(
            'La cita solo puede cancelarse hasta 2 horas antes de la hora reservada.'
        );
    }


    $actualizarCita = $conexion->prepare(
        "UPDATE citas
        SET estado = 'Cancelada'
        WHERE id_cita = ?
        AND id_cliente = ?"
    );

    $actualizarCita->bind_param(
        "ii",
        $id_cita,
        $id_cliente
    );

    $actualizarCita->execute();


    if ($actualizarCita->affected_rows !== 1) {

        throw new Exception(
            'No fue posible cancelar la cita.'
        );
    }


    $id_horario =
        (int) ($cita['id_horario'] ?? 0);


    if ($id_horario > 0) {

        $liberarHorario = $conexion->prepare(
            "UPDATE horarios h
            SET h.disponible = 1
            WHERE h.id_horario = ?
            AND NOT EXISTS (
                SELECT 1
                FROM citas c
                WHERE c.id_horario = h.id_horario
                AND c.estado <> 'Cancelada'
            )"
        );

        $liberarHorario->bind_param(
            "i",
            $id_horario
        );

        $liberarHorario->execute();
    }


    $conexion->commit();


    echo json_encode([
        'estado' => true,

        'mensaje' =>
            'La cita fue cancelada correctamente y el horario volvió a quedar disponible.',

        'cita' => [
            'id_cita' =>
                $id_cita,

            'fecha' =>
                $cita['fecha'],

            'hora' =>
                $cita['hora'],

            'estado' =>
                'Cancelada'
        ]

    ], JSON_UNESCAPED_UNICODE);


} catch (Throwable $ex) {

    $conexion->rollback();

    error_log(
        'FilaCeroCR - cancelar cita: ' .
        $ex->getMessage()
    );

    http_response_code(400);

    echo json_encode([
        'estado' => false,
        'mensaje' => $ex->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}