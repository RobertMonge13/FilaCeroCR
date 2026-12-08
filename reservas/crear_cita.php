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

$id_servicio = isset($_POST['id_servicio'])
    ? (int) $_POST['id_servicio']
    : 0;

$id_profesional = isset($_POST['id_profesional'])
    ? (int) $_POST['id_profesional']
    : 0;

$id_horario = isset($_POST['id_horario'])
    ? (int) $_POST['id_horario']
    : 0;

$nota = trim($_POST['nota'] ?? '');

if (
    $id_usuario <= 0 ||
    $id_servicio <= 0 ||
    $id_profesional <= 0 ||
    $id_horario <= 0
) {

    http_response_code(400);

    echo json_encode([
        'estado' => false,
        'mensaje' => 'Faltan datos necesarios para realizar la reservación.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

if (mb_strlen($nota) > 255) {

    http_response_code(400);

    echo json_encode([
        'estado' => false,
        'mensaje' => 'La nota no puede superar los 255 caracteres.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

try {

    $conexion->begin_transaction();


    $consultaCliente = $conexion->prepare(
        "SELECT
            id_cliente,
            nombre,
            correo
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
            'No se encontró el registro del cliente asociado a esta cuenta.'
        );
    }


    $consultaServicio = $conexion->prepare(
        "SELECT
            id_servicio,
            id_negocio,
            nombre_servicio,
            duracion
        FROM servicios
        WHERE id_servicio = ?
        LIMIT 1"
    );

    $consultaServicio->bind_param(
        "i",
        $id_servicio
    );

    $consultaServicio->execute();

    $servicio =
        $consultaServicio
            ->get_result()
            ->fetch_assoc();

    if (!$servicio) {

        throw new Exception(
            'El servicio seleccionado no existe.'
        );
    }


    $consultaProfesional = $conexion->prepare(
        "SELECT
            id_usuario,
            nombre,
            id_negocio
        FROM usuarios
        WHERE id_usuario = ?
        AND rol = 'profesional'
        LIMIT 1"
    );

    $consultaProfesional->bind_param(
        "i",
        $id_profesional
    );

    $consultaProfesional->execute();

    $profesional =
        $consultaProfesional
            ->get_result()
            ->fetch_assoc();

    if (!$profesional) {

        throw new Exception(
            'El profesional seleccionado no existe.'
        );
    }


    if (
        !empty($servicio['id_negocio']) &&
        !empty($profesional['id_negocio']) &&
        (int) $servicio['id_negocio'] !==
        (int) $profesional['id_negocio']
    ) {

        throw new Exception(
            'El profesional seleccionado no pertenece al negocio que ofrece este servicio.'
        );
    }


    $consultaHorario = $conexion->prepare(
        "SELECT
            id_horario,
            id_profesional,
            fecha,
            hora,
            disponible
        FROM horarios
        WHERE id_horario = ?
        FOR UPDATE"
    );

    $consultaHorario->bind_param(
        "i",
        $id_horario
    );

    $consultaHorario->execute();

    $horario =
        $consultaHorario
            ->get_result()
            ->fetch_assoc();

    if (!$horario) {

        throw new Exception(
            'El horario seleccionado no existe.'
        );
    }


    if (
        (int) $horario['id_profesional'] !==
        $id_profesional
    ) {

        throw new Exception(
            'El horario seleccionado no pertenece al profesional indicado.'
        );
    }


    if ((int) $horario['disponible'] !== 1) {

        throw new Exception(
            'El horario seleccionado ya no se encuentra disponible.'
        );
    }


    $fechaHora =
        $horario['fecha'] .
        ' ' .
        $horario['hora'];

    if (
        strtotime($fechaHora) <= time()
    ) {

        throw new Exception(
            'No se puede reservar un horario que ya pasó.'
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
        LIMIT 1
        FOR UPDATE"
    );

    $consultaOcupado->bind_param(
        "iiss",
        $id_horario,
        $id_profesional,
        $horario['fecha'],
        $horario['hora']
    );

    $consultaOcupado->execute();

    $ocupado =
        $consultaOcupado
            ->get_result()
            ->fetch_assoc();

    if ($ocupado) {

        throw new Exception(
            'El horario acaba de ser reservado por otro cliente. Seleccione otro horario.'
        );
    }


    $estado = 'Pendiente';

    $insertarCita = $conexion->prepare(
        "INSERT INTO citas (
            id_cliente,
            id_profesional,
            id_servicio,
            id_horario,
            fecha,
            hora,
            estado,
            nota
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );

    $insertarCita->bind_param(
        "iiiissss",
        $cliente['id_cliente'],
        $id_profesional,
        $id_servicio,
        $id_horario,
        $horario['fecha'],
        $horario['hora'],
        $estado,
        $nota
    );

    $insertarCita->execute();

    $id_cita =
        $conexion->insert_id;


    $actualizarHorario = $conexion->prepare(
        "UPDATE horarios
        SET disponible = 0
        WHERE id_horario = ?
        AND disponible = 1"
    );

    $actualizarHorario->bind_param(
        "i",
        $id_horario
    );

    $actualizarHorario->execute();

    if (
        $actualizarHorario->affected_rows !== 1
    ) {

        throw new Exception(
            'El horario ya no se encuentra disponible.'
        );
    }


    $conexion->commit();


    echo json_encode([
        'estado' => true,

        'mensaje' =>
            'La cita fue reservada correctamente.',

        'cita' => [
            'id_cita' =>
                (int) $id_cita,

            'cliente' =>
                $cliente['nombre'],

            'profesional' =>
                $profesional['nombre'],

            'servicio' =>
                $servicio['nombre_servicio'],

            'fecha' =>
                $horario['fecha'],

            'hora' =>
                $horario['hora'],

            'estado' =>
                $estado
        ]

    ], JSON_UNESCAPED_UNICODE);


} catch (Throwable $ex) {

    $conexion->rollback();

    error_log(
        'FilaCeroCR - crear cita: ' .
        $ex->getMessage()
    );

    http_response_code(400);

    echo json_encode([
        'estado' => false,
        'mensaje' => $ex->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}