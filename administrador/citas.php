<?php

require_once __DIR__ . '/../includes/seguridad.php';
requerir_rol('administrador', '../iniciar_sesion.php');

require_once __DIR__ . '/../conexion.php';

date_default_timezone_set('America/Costa_Rica');

$vista = $_GET['vista'] ?? 'agenda';

if (!in_array($vista, ['agenda', 'canceladas'], true)) {
    $vista = 'agenda';
}

$fecha = trim($_GET['fecha'] ?? '');

if ($vista === 'agenda' && $fecha === '') {
    $fecha = date('Y-m-d');
}

function fecha_filtro_valida(string $fecha): bool
{
    if ($fecha === '') {
        return true;
    }

    $partes = explode('-', $fecha);

    if (count($partes) !== 3) {
        return false;
    }

    return checkdate(
        (int) $partes[1],
        (int) $partes[2],
        (int) $partes[0]
    );
}

if (!fecha_filtro_valida($fecha)) {
    $fecha = $vista === 'agenda'
        ? date('Y-m-d')
        : '';
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['actualizar_estado'])
) {

    csrf_validar();

    $id_cita =
        (int) ($_POST['id_cita'] ?? 0);

    $estado =
        $_POST['estado'] ?? '';

    $vista_retorno =
        $_POST['vista'] ?? 'agenda';

    $fecha_retorno =
        trim($_POST['fecha'] ?? '');

    if (
        !in_array(
            $vista_retorno,
            ['agenda', 'canceladas'],
            true
        )
    ) {
        $vista_retorno = 'agenda';
    }

    if (
        $id_cita <= 0 ||
        !in_array(
            $estado,
            ESTADOS_CITA,
            true
        )
    ) {

        flash(
            'error',
            'Los datos de la cita no son válidos.'
        );

    } else {

        try {

            $conexion->begin_transaction();

            $consulta = $conexion->prepare(
                "SELECT
                    id_cita,
                    id_horario,
                    id_profesional,
                    fecha,
                    hora,
                    estado
                FROM citas
                WHERE id_cita = ?
                LIMIT 1
                FOR UPDATE"
            );

            $consulta->bind_param(
                "i",
                $id_cita
            );

            $consulta->execute();

            $cita =
                $consulta
                    ->get_result()
                    ->fetch_assoc();

            if (!$cita) {

                throw new Exception(
                    'La cita seleccionada no existe.'
                );
            }

            $id_horario =
                (int) ($cita['id_horario'] ?? 0);

            if (
                $cita['estado'] === 'Cancelada' &&
                $estado !== 'Cancelada' &&
                $id_horario > 0
            ) {

                $verificar = $conexion->prepare(
                    "SELECT id_cita
                    FROM citas
                    WHERE id_horario = ?
                    AND id_cita <> ?
                    AND estado <> 'Cancelada'
                    LIMIT 1
                    FOR UPDATE"
                );

                $verificar->bind_param(
                    "ii",
                    $id_horario,
                    $id_cita
                );

                $verificar->execute();

                if (
                    $verificar
                        ->get_result()
                        ->fetch_assoc()
                ) {

                    throw new Exception(
                        'No se puede reactivar la cita porque el horario ya fue reservado por otro cliente.'
                    );
                }
            }

            $actualizar = $conexion->prepare(
                "UPDATE citas
                SET estado = ?
                WHERE id_cita = ?"
            );

            $actualizar->bind_param(
                "si",
                $estado,
                $id_cita
            );

            $actualizar->execute();

            if ($id_horario > 0) {

                if ($estado === 'Cancelada') {

                    $liberar = $conexion->prepare(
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

                    $liberar->bind_param(
                        "i",
                        $id_horario
                    );

                    $liberar->execute();

                } else {

                    $ocupar = $conexion->prepare(
                        "UPDATE horarios
                        SET disponible = 0
                        WHERE id_horario = ?"
                    );

                    $ocupar->bind_param(
                        "i",
                        $id_horario
                    );

                    $ocupar->execute();
                }
            }

            $conexion->commit();

            flash(
                'exito',
                'Estado de la cita actualizado correctamente.'
            );

        } catch (Throwable $ex) {

            $conexion->rollback();

            error_log(
                'FilaCeroCR - actualizar estado cita: ' .
                $ex->getMessage()
            );

            flash(
                'error',
                $ex->getMessage()
            );
        }
    }

    $parametros = [
        'vista' => $vista_retorno
    ];

    if ($fecha_retorno !== '') {
        $parametros['fecha'] =
            $fecha_retorno;
    }

    header(
        'Location: citas.php?' .
        http_build_query($parametros)
    );

    exit;
}

$citas = [];

if ($vista === 'agenda') {

    $consultaCitas = $conexion->prepare(
        "SELECT
            c.id_cita,
            cl.nombre AS cliente,
            cl.correo AS correo_cliente,
            s.nombre_servicio,
            s.duracion,
            u.nombre AS profesional,
            c.fecha,
            c.hora,
            c.estado,
            c.nota
        FROM citas c
        INNER JOIN clientes cl
            ON c.id_cliente = cl.id_cliente
        INNER JOIN servicios s
            ON c.id_servicio = s.id_servicio
        INNER JOIN usuarios u
            ON c.id_profesional = u.id_usuario
        WHERE c.fecha = ?
        AND c.estado <> 'Cancelada'
        ORDER BY
            c.hora ASC,
            u.nombre ASC"
    );

    $consultaCitas->bind_param(
        "s",
        $fecha
    );

    $consultaCitas->execute();

    $resultado =
        $consultaCitas->get_result();

} else {

    if ($fecha !== '') {

        $consultaCitas = $conexion->prepare(
            "SELECT
                c.id_cita,
                cl.nombre AS cliente,
                cl.correo AS correo_cliente,
                s.nombre_servicio,
                s.duracion,
                u.nombre AS profesional,
                c.fecha,
                c.hora,
                c.estado,
                c.nota
            FROM citas c
            INNER JOIN clientes cl
                ON c.id_cliente = cl.id_cliente
            INNER JOIN servicios s
                ON c.id_servicio = s.id_servicio
            INNER JOIN usuarios u
                ON c.id_profesional = u.id_usuario
            WHERE c.estado = 'Cancelada'
            AND c.fecha = ?
            ORDER BY
                c.fecha DESC,
                c.hora ASC"
        );

        $consultaCitas->bind_param(
            "s",
            $fecha
        );

        $consultaCitas->execute();

        $resultado =
            $consultaCitas->get_result();

    } else {

        $resultado = $conexion->query(
            "SELECT
                c.id_cita,
                cl.nombre AS cliente,
                cl.correo AS correo_cliente,
                s.nombre_servicio,
                s.duracion,
                u.nombre AS profesional,
                c.fecha,
                c.hora,
                c.estado,
                c.nota
            FROM citas c
            INNER JOIN clientes cl
                ON c.id_cliente = cl.id_cliente
            INNER JOIN servicios s
                ON c.id_servicio = s.id_servicio
            INNER JOIN usuarios u
                ON c.id_profesional = u.id_usuario
            WHERE c.estado = 'Cancelada'
            ORDER BY
                c.fecha DESC,
                c.hora ASC"
        );
    }
}

while (
    $fila =
    $resultado->fetch_assoc()
) {

    $citas[] = $fila;
}

$total_agenda = 0;
$total_canceladas = 0;

$consultaResumen = $conexion->prepare(
    "SELECT
        SUM(
            CASE
                WHEN fecha = ?
                AND estado <> 'Cancelada'
                THEN 1
                ELSE 0
            END
        ) AS agenda,
        SUM(
            CASE
                WHEN estado = 'Cancelada'
                THEN 1
                ELSE 0
            END
        ) AS canceladas
    FROM citas"
);

$fechaResumen =
    $fecha !== ''
        ? $fecha
        : date('Y-m-d');

$consultaResumen->bind_param(
    "s",
    $fechaResumen
);

$consultaResumen->execute();

$resumen =
    $consultaResumen
        ->get_result()
        ->fetch_assoc();

$total_agenda =
    (int) ($resumen['agenda'] ?? 0);

$total_canceladas =
    (int) ($resumen['canceladas'] ?? 0);

?>
<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Gestión de Citas - FilaCeroCR
    </title>

    <link rel="stylesheet"
          href="../css/estilos_generales.css">

    <style>

        .resumen-citas {
            display: grid;
            grid-template-columns:
                repeat(2, minmax(180px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .resumen-card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 18px;
        }

        .resumen-card span {
            display: block;
            color: #666;
            font-size: 13px;
            margin-bottom: 5px;
        }

        .resumen-card strong {
            font-size: 28px;
            color: #0d6efd;
        }

        .pestanas {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
        }

        .pestanas a {
            padding: 10px 15px;
            text-decoration: none;
            color: #0d6efd;
            border-radius:
                6px 6px 0 0;
        }

        .pestanas a.activa {
            background: #0d6efd;
            color: white;
        }

        .filtros {
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 18px;
            margin-bottom: 20px;
        }

        .filtros form {
            display: flex;
            gap: 12px;
            align-items: end;
            flex-wrap: wrap;
        }

        .campo-filtro {
            flex: 1;
            min-width: 220px;
        }

        .campo-filtro label {
            display: block;
            margin-bottom: 6px;
            font-weight: bold;
        }

        .campo-filtro input {
            margin: 0;
        }

        .estado {
            display: inline-block;
            padding: 5px 8px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
        }

        .estado-pendiente {
            background: #fff3cd;
            color: #856404;
        }

        .estado-confirmada {
            background: #d1ecf1;
            color: #0c5460;
        }

        .estado-atencion {
            background: #e2d9f3;
            color: #4a2c72;
        }

        .estado-finalizada {
            background: #d4edda;
            color: #155724;
        }

        .estado-cancelada {
            background: #f8d7da;
            color: #721c24;
        }

        .sin-resultados {
            padding: 35px;
            text-align: center;
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        .nota-cita {
            max-width: 180px;
            white-space: normal;
        }

        @media (
            max-width: 700px
        ) {

            .resumen-citas {
                grid-template-columns: 1fr;
            }

            .pestanas {
                flex-direction: column;
                border-bottom: none;
            }

            .pestanas a {
                border-radius: 6px;
            }
        }

    </style>

</head>

<body>

<?php
include __DIR__ . '/../includes/nav_admin.php';
?>

<main class="contenedor">

    <div class="encabezado-flex">

        <div class="titulo-seccion">

            <h1>
                Gestión de Citas
            </h1>

            <p>
                Consulta la agenda por fecha
                y administra las citas canceladas.
            </p>

        </div>

        <a href="panel_admin.php"
           class="btn btn-outline">

            Volver al panel

        </a>

    </div>


    <?php flash_mostrar(); ?>


    <div class="resumen-citas">

        <div class="resumen-card">

            <span>
                Citas de la fecha seleccionada
            </span>

            <strong>
                <?= $total_agenda ?>
            </strong>

        </div>


        <div class="resumen-card">

            <span>
                Total de citas canceladas
            </span>

            <strong>
                <?= $total_canceladas ?>
            </strong>

        </div>

    </div>


    <nav class="pestanas">

        <a
            href="citas.php?vista=agenda&fecha=<?= e(
                $fecha !== ''
                    ? $fecha
                    : date('Y-m-d')
            ) ?>"
            class="<?= $vista === 'agenda'
                ? 'activa'
                : '' ?>"
        >
            Agenda por fecha
        </a>


        <a
            href="citas.php?vista=canceladas"
            class="<?= $vista === 'canceladas'
                ? 'activa'
                : '' ?>"
        >
            Citas canceladas
        </a>

    </nav>


    <section class="filtros">

        <form method="GET">

            <input
                type="hidden"
                name="vista"
                value="<?= e($vista) ?>"
            >


            <div class="campo-filtro">

                <label for="fecha">
                    Fecha
                </label>

                <input
                    type="date"
                    id="fecha"
                    name="fecha"
                    value="<?= e($fecha) ?>"
                >

            </div>


            <button
                type="submit"
                class="btn btn-primary"
            >
                Filtrar
            </button>


            <?php if (
                $vista === 'canceladas' &&
                $fecha !== ''
            ): ?>

                <a
                    href="citas.php?vista=canceladas"
                    class="btn btn-outline"
                >
                    Ver todas las canceladas
                </a>

            <?php endif; ?>

        </form>

    </section>


    <?php if (count($citas) === 0): ?>

        <div class="sin-resultados">

            <?php if ($vista === 'agenda'): ?>

                <h3>
                    No hay citas para esta fecha
                </h3>

                <p>
                    Seleccione otra fecha para
                    consultar la agenda.
                </p>

            <?php else: ?>

                <h3>
                    No hay citas canceladas
                </h3>

                <p>
                    No se encontraron registros
                    con los filtros seleccionados.
                </p>

            <?php endif; ?>

        </div>


    <?php else: ?>


        <div class="tabla-contenedor">

            <table>

                <thead>

                    <tr>

                        <th>ID</th>

                        <th>Cliente</th>

                        <th>Servicio</th>

                        <th>Profesional</th>

                        <th>Fecha</th>

                        <th>Hora</th>

                        <th>Estado</th>

                        <th>Nota</th>

                        <th>Actualizar</th>

                    </tr>

                </thead>


                <tbody>

                <?php foreach (
                    $citas as $row
                ): ?>

                    <?php

                    $estadoClase =
                        'estado-pendiente';

                    if (
                        $row['estado'] ===
                        'Confirmada'
                    ) {

                        $estadoClase =
                            'estado-confirmada';

                    } elseif (
                        $row['estado'] ===
                        'En atención'
                    ) {

                        $estadoClase =
                            'estado-atencion';

                    } elseif (
                        $row['estado'] ===
                        'Finalizada'
                    ) {

                        $estadoClase =
                            'estado-finalizada';

                    } elseif (
                        $row['estado'] ===
                        'Cancelada'
                    ) {

                        $estadoClase =
                            'estado-cancelada';
                    }

                    ?>


                    <tr>

                        <td>
                            <?= (int) $row['id_cita'] ?>
                        </td>


                        <td>

                            <strong>
                                <?= e($row['cliente']) ?>
                            </strong>

                            <br>

                            <small>
                                <?= e($row['correo_cliente']) ?>
                            </small>

                        </td>


                        <td>

                            <?= e($row['nombre_servicio']) ?>

                            <br>

                            <small>
                                <?= (int) $row['duracion'] ?>
                                min
                            </small>

                        </td>


                        <td>
                            <?= e($row['profesional']) ?>
                        </td>


                        <td>
                            <?= e($row['fecha']) ?>
                        </td>


                        <td>
                            <?= e(
                                substr(
                                    $row['hora'],
                                    0,
                                    5
                                )
                            ) ?>
                        </td>


                        <td>

                            <span
                                class="estado <?= e($estadoClase) ?>"
                            >
                                <?= e($row['estado']) ?>
                            </span>

                        </td>


                        <td class="nota-cita">

                            <?php if (
                                !empty($row['nota'])
                            ): ?>

                                <?= e($row['nota']) ?>

                            <?php else: ?>

                                <small>
                                    Sin nota
                                </small>

                            <?php endif; ?>

                        </td>


                        <td>

                            <form
                                method="POST"
                                class="form-inline"
                                style="
                                    display:flex;
                                    gap:7px;
                                    align-items:center;
                                    flex-wrap:wrap;
                                "
                            >

                                <?= csrf_campo(); ?>


                                <input
                                    type="hidden"
                                    name="id_cita"
                                    value="<?= (int) $row['id_cita'] ?>"
                                >


                                <input
                                    type="hidden"
                                    name="vista"
                                    value="<?= e($vista) ?>"
                                >


                                <input
                                    type="hidden"
                                    name="fecha"
                                    value="<?= e($fecha) ?>"
                                >


                                <select
                                    name="estado"
                                    style="
                                        margin:0;
                                        min-width:130px;
                                    "
                                >

                                    <?php foreach (
                                        ESTADOS_CITA
                                        as $estado
                                    ): ?>

                                        <option
                                            value="<?= e($estado) ?>"
                                            <?= $row['estado'] === $estado
                                                ? 'selected'
                                                : '' ?>
                                        >
                                            <?= e($estado) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>


                                <button
                                    type="submit"
                                    name="actualizar_estado"
                                    class="btn btn-primary btn-small"
                                >
                                    Cambiar
                                </button>

                            </form>

                        </td>

                    </tr>


                <?php endforeach; ?>

                </tbody>

            </table>

        </div>


    <?php endif; ?>

</main>

</body>

</html>