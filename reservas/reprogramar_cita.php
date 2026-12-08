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

$id_horario_nuevo = isset($_POST['id_horario'])
    ? (int) $_POST['id_horario']
    : 0;

if (
    $id_usuario <= 0 ||
    $id_cita <= 0 ||
    $id_horario_nuevo <= 0
) {

    http_response_code(400);

    echo json_encode([
        'estado' => false,
        'mensaje' => 'Faltan datos para reprogramar la cita.'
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
            id_servicio,
            id_profesional,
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


    if (
        in_array(
            $cita['estado'],
            [
                'Cancelada',
                'Finalizada',
                'En atención'
            ],
            true
        )
    ) {

        throw new Exception(
            'Esta cita ya no puede ser reprogramada.'
        );
    }


    $fechaHoraActual =
        strtotime(
            $cita['fecha'] .
            ' ' .
            $cita['hora']
        );


    if ($fechaHoraActual === false) {

        throw new Exception(
            'No fue posible validar la fecha actual de la cita.'
        );
    }


    if (
        $fechaHoraActual <
        time() + (2 * 60 * 60)
    ) {

        throw new Exception(
            'La cita solo puede reprogramarse hasta 2 horas antes de la hora reservada.'
        );
    }


    $consultaHorarioNuevo = $conexion->prepare(
        "SELECT
            id_horario,
            id_profesional,
            fecha,
            hora,
            disponible
        FROM horarios
        WHERE id_horario = ?
        LIMIT 1
        FOR UPDATE"
    );

    $consultaHorarioNuevo->bind_param(
        "i",
        $id_horario_nuevo
    );

    $consultaHorarioNuevo->execute();

    $horarioNuevo =
        $consultaHorarioNuevo
            ->get_result()
            ->fetch_assoc();


    if (!$horarioNuevo) {

        throw new Exception(
            'El nuevo horario seleccionado no existe.'
        );
    }


    if (
        (int) $horarioNuevo['id_horario'] ===
        (int) $cita['id_horario']
    ) {

        throw new Exception(
            'Debe seleccionar un horario diferente al actual.'
        );
    }


    if (
        (int) $horarioNuevo['disponible'] !== 1
    ) {

        throw new Exception(
            'El nuevo horario ya no se encuentra disponible.'
        );
    }


    $fechaHoraNueva =
        strtotime(
            $horarioNuevo['fecha'] .
            ' ' .
            $horarioNuevo['hora']
        );


    if (
        $fechaHoraNueva === false ||
        $fechaHoraNueva <= time()
    ) {

        throw new Exception(
            'El nuevo horario debe ser una fecha futura.'
        );
    }


    $consultaOcupado = $conexion->prepare(
        "SELECT id_cita
        FROM citas
        WHERE (
            id_horario = ?
            OR (
                id_profesional = ?
                AND fecha = ?
                AND hora = ?
            )
        )
        AND estado <> 'Cancelada'
        AND id_cita <> ?
        LIMIT 1
        FOR UPDATE"
    );

    $consultaOcupado->bind_param(
        "iissi",
        $id_horario_nuevo,
        $horarioNuevo['id_profesional'],
        $horarioNuevo['fecha'],
        $horarioNuevo['hora'],
        $id_cita
    );

    $consultaOcupado->execute();

    $ocupado =
        $consultaOcupado
            ->get_result()
            ->fetch_assoc();


    if ($ocupado) {

        throw new Exception(
            'El nuevo horario acaba de ser reservado por otro cliente.'
        );
    }


    $consultaServicio = $conexion->prepare(
        "SELECT id_negocio
        FROM servicios
        WHERE id_servicio = ?
        LIMIT 1"
    );

    $consultaServicio->bind_param(
        "i",
        $cita['id_servicio']
    );

    $consultaServicio->execute();

    $servicio =
        $consultaServicio
            ->get_result()
            ->fetch_assoc();


    $consultaProfesional = $conexion->prepare(
        "SELECT
            id_usuario,
            id_negocio
        FROM usuarios
        WHERE id_usuario = ?
        AND rol = 'profesional'
        LIMIT 1"
    );

    $consultaProfesional->bind_param(
        "i",
        $horarioNuevo['id_profesional']
    );

    $consultaProfesional->execute();

    $profesional =
        $consultaProfesional
            ->get_result()
            ->fetch_assoc();


    if (!$profesional) {

        throw new Exception(
            'El profesional asociado al nuevo horario no existe.'
        );
    }


    if (
        $servicio &&
        !empty($servicio['id_negocio']) &&
        !empty($profesional['id_negocio']) &&
        (int) $servicio['id_negocio'] !==
        (int) $profesional['id_negocio']
    ) {

        throw new Exception(
            'El nuevo profesional no pertenece al negocio que ofrece este servicio.'
        );
    }


    $id_horario_anterior =
        (int) ($cita['id_horario'] ?? 0);


    $actualizarCita = $conexion->prepare(
        "UPDATE citas
        SET
            id_profesional = ?,
            id_horario = ?,
            fecha = ?,
            hora = ?
        WHERE id_cita = ?
        AND id_cliente = ?"
    );

    $actualizarCita->bind_param(
        "iissii",
        $horarioNuevo['id_profesional'],
        $id_horario_nuevo,
        $horarioNuevo['fecha'],
        $horarioNuevo['hora'],
        $id_cita,
        $id_cliente
    );

    $actualizarCita->execute();


    if (
        $actualizarCita->affected_rows !== 1
    ) {

        throw new Exception(
            'No fue posible reprogramar la cita.'
        );
    }


    $ocuparHorarioNuevo = $conexion->prepare(
        "UPDATE horarios
        SET disponible = 0
        WHERE id_horario = ?
        AND disponible = 1"
    );

    $ocuparHorarioNuevo->bind_param(
        "i",
        $id_horario_nuevo
    );

    $ocuparHorarioNuevo->execute();


    if (
        $ocuparHorarioNuevo->affected_rows !== 1
    ) {

        throw new Exception(
            'El nuevo horario dejó de estar disponible.'
        );
    }


    if (
        $id_horario_anterior > 0 &&
        $id_horario_anterior !==
        $id_horario_nuevo
    ) {

        $liberarAnterior = $conexion->prepare(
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

        $liberarAnterior->bind_param(
            "i",
            $id_horario_anterior
        );

        $liberarAnterior->execute();
    }


    $conexion->commit();


    echo json_encode([
        'estado' => true,

        'mensaje' =>
            'La cita fue reprogramada correctamente.',

        'cita' => [
            'id_cita' =>
                $id_cita,

            'id_profesional' =>
                (int) $horarioNuevo['id_profesional'],

            'id_horario' =>
                (int) $id_horario_nuevo,

            'fecha' =>
                $horarioNuevo['fecha'],

            'hora' =>
                $horarioNuevo['hora']
        ]

    ], JSON_UNESCAPED_UNICODE);


} catch (Throwable $ex) {

    $conexion->rollback();

    error_log(
        'FilaCeroCR - reprogramar cita: ' .
        $ex->getMessage()
    );

    http_response_code(400);

    echo json_encode([
        'estado' => false,
        'mensaje' => $ex->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}