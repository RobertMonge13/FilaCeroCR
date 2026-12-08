<?php



require_once __DIR__ . '/../includes/seguridad.php';
requerir_rol('cliente', '../iniciar_sesion.php');

require_once __DIR__ . '/../conexion.php';

$id_usuario = (int) ($_SESSION['id_usuario'] ?? 0);

$consultaCliente = $conexion->prepare(
    "SELECT
        id_cliente,
        nombre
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

$citas = [];

if ($cliente) {

    $id_cliente =
        (int) $cliente['id_cliente'];

    $consultaCitas = $conexion->prepare(
        "SELECT
            c.id_cita,
            c.id_servicio,
            c.id_profesional,
            c.id_horario,
            c.fecha,
            c.hora,
            c.estado,
            c.nota,
            s.nombre_servicio,
            s.duracion,
            u.nombre AS profesional
        FROM citas c
        INNER JOIN servicios s
            ON s.id_servicio = c.id_servicio
        INNER JOIN usuarios u
            ON u.id_usuario = c.id_profesional
        WHERE c.id_cliente = ?
        ORDER BY
            c.fecha DESC,
            c.hora DESC"
    );

    $consultaCitas->bind_param(
        "i",
        $id_cliente
    );

    $consultaCitas->execute();

    $resultadoCitas =
        $consultaCitas->get_result();

    while (
        $fila =
        $resultadoCitas->fetch_assoc()
    ) {

        $citas[] = $fila;
    }
}

$token = csrf_token();

?>
<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Mis citas - FilaCeroCR</title>

    <link rel="stylesheet"
          href="../css/estilos_generales.css">

    <style>

        .citas-contenedor {
            max-width: 950px;
            margin: 40px auto;
        }

        .cita-card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 18px;
        }

        .cita-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }

        .cita-header h3 {
            margin: 0;
        }

        .cita-datos {
            display: grid;
            grid-template-columns:
                repeat(2, 1fr);
            gap: 10px;
            margin-bottom: 15px;
        }

        .estado {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 13px;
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

        .estado-cancelada {
            background: #f8d7da;
            color: #721c24;
        }

        .estado-finalizada {
            background: #d4edda;
            color: #155724;
        }

        .estado-atencion {
            background: #e2d9f3;
            color: #4a2c72;
        }

        .acciones {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 15px;
        }

        .btn-reprogramar {
            background: white;
            color: #0d6efd;
            border: 1px solid #0d6efd;
            padding: 9px 16px;
            border-radius: 5px;
            cursor: pointer;
        }

        .btn-reprogramar:hover {
            background: #0d6efd;
            color: white;
        }

        .btn-cancelar {
            background: white;
            color: #dc3545;
            border: 1px solid #dc3545;
            padding: 9px 16px;
            border-radius: 5px;
            cursor: pointer;
        }

        .btn-cancelar:hover {
            background: #dc3545;
            color: white;
        }

        .zona-reprogramacion {
            display: none;
            margin-top: 20px;
            padding: 18px;
            background: #f8f9fa;
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        .zona-reprogramacion.activa {
            display: block;
        }

        .horarios-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(130px, 1fr));
            gap: 10px;
            margin-top: 15px;
        }

        .horario-btn {
            padding: 10px;
            background: white;
            color: #0d6efd;
            border: 1px solid #0d6efd;
            border-radius: 6px;
            cursor: pointer;
        }

        .horario-btn:hover {
            background: #eef5ff;
        }

        .horario-btn.seleccionado {
            background: #0d6efd;
            color: white;
        }

        .hora {
            display: block;
            margin-top: 4px;
            font-size: 13px;
        }

        .btn-confirmar-reprogramacion {
            margin-top: 15px;
            background: #198754;
            color: white;
            border: none;
            padding: 10px 18px;
            border-radius: 5px;
            cursor: pointer;
        }

        .btn-confirmar-reprogramacion:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .sin-citas {
            background: white;
            padding: 30px;
            border-radius: 8px;
            text-align: center;
            border: 1px solid #ddd;
        }

        #mensajeAccion {
            margin-bottom: 20px;
        }

        @media (max-width: 650px) {

            .cita-datos {
                grid-template-columns: 1fr;
            }

            .cita-header {
                align-items: flex-start;
                flex-direction: column;
            }
        }

    </style>

</head>

<body>

    <nav class="navbar">

        <a href="../index.php"
           class="logo">
            FilaCeroCR
        </a>

        <div class="nav-links">

            <a href="reservar.php">
                Reservar
            </a>

            <a href="../cliente/">
                Cliente
            </a>

            <a href="../cerrar_sesion.php">
                Cerrar sesión
            </a>

        </div>

    </nav>


    <main class="contenedor citas-contenedor">

        <div class="titulo-seccion">

            <h1>Mis citas</h1>

            <p>
                Consulte, reprograme o cancele sus reservaciones.
            </p>

        </div>


        <div id="mensajeAccion">
        </div>


        <?php if (!$cliente): ?>

            <div class="error">

                No se encontró el cliente asociado
                a esta cuenta.

            </div>


        <?php elseif (count($citas) === 0): ?>

            <div class="sin-citas">

                <h3>No tiene citas registradas</h3>

                <p>
                    Puede realizar una reservación
                    desde la sección Reservar.
                </p>

                <br>

                <a href="reservar.php"
                   class="btn btn-primary">
                    Reservar una cita
                </a>

            </div>


        <?php else: ?>


            <?php foreach ($citas as $cita): ?>

                <?php

                $estadoClase =
                    'estado-pendiente';

                if (
                    $cita['estado'] ===
                    'Confirmada'
                ) {

                    $estadoClase =
                        'estado-confirmada';

                } elseif (
                    $cita['estado'] ===
                    'Cancelada'
                ) {

                    $estadoClase =
                        'estado-cancelada';

                } elseif (
                    $cita['estado'] ===
                    'Finalizada'
                ) {

                    $estadoClase =
                        'estado-finalizada';

                } elseif (
                    $cita['estado'] ===
                    'En atención'
                ) {

                    $estadoClase =
                        'estado-atencion';
                }


                $fechaHora =
                    strtotime(
                        $cita['fecha'] .
                        ' ' .
                        $cita['hora']
                    );


                $puedeModificar =
                    $fechaHora !== false &&
                    $fechaHora >=
                    time() + (2 * 60 * 60) &&
                    !in_array(
                        $cita['estado'],
                        [
                            'Cancelada',
                            'Finalizada',
                            'En atención'
                        ],
                        true
                    );

                ?>


                <article class="cita-card">

                    <div class="cita-header">

                        <h3>
                            <?= e($cita['nombre_servicio']) ?>
                        </h3>


                        <span class="estado <?= e($estadoClase) ?>">

                            <?= e($cita['estado']) ?>

                        </span>

                    </div>


                    <div class="cita-datos">

                        <div>

                            <strong>
                                Profesional:
                            </strong>

                            <?= e($cita['profesional']) ?>

                        </div>


                        <div>

                            <strong>
                                Duración:
                            </strong>

                            <?= (int) $cita['duracion'] ?>
                            minutos

                        </div>


                        <div>

                            <strong>
                                Fecha:
                            </strong>

                            <?= e($cita['fecha']) ?>

                        </div>


                        <div>

                            <strong>
                                Hora:
                            </strong>

                            <?= e(
                                substr(
                                    $cita['hora'],
                                    0,
                                    5
                                )
                            ) ?>

                        </div>


                        <?php if (
                            !empty($cita['nota'])
                        ): ?>

                            <div>

                                <strong>
                                    Nota:
                                </strong>

                                <?= e($cita['nota']) ?>

                            </div>

                        <?php endif; ?>

                    </div>


                    <?php if ($puedeModificar): ?>

                        <div class="acciones">

                            <button
                                type="button"
                                class="btn-reprogramar"
                                data-cita="<?= (int) $cita['id_cita'] ?>"
                                data-servicio="<?= (int) $cita['id_servicio'] ?>"
                                data-profesional="<?= (int) $cita['id_profesional'] ?>"
                            >
                                Reprogramar cita
                            </button>


                            <button
                                type="button"
                                class="btn-cancelar"
                                data-id="<?= (int) $cita['id_cita'] ?>"
                            >
                                Cancelar cita
                            </button>

                        </div>


                        <div
                            class="zona-reprogramacion"
                            id="reprogramar-<?= (int) $cita['id_cita'] ?>"
                        >

                            <strong>
                                Seleccione un nuevo horario:
                            </strong>


                            <div
                                class="mensaje-horarios"
                                id="mensaje-horarios-<?= (int) $cita['id_cita'] ?>"
                            >
                            </div>


                            <div
                                class="horarios-grid"
                                id="horarios-<?= (int) $cita['id_cita'] ?>"
                            >
                            </div>


                            <button
                                type="button"
                                class="btn-confirmar-reprogramacion"
                                id="confirmar-<?= (int) $cita['id_cita'] ?>"
                                disabled
                            >
                                Confirmar nuevo horario
                            </button>

                        </div>


                    <?php elseif (
                        $cita['estado'] !==
                        'Cancelada' &&
                        $cita['estado'] !==
                        'Finalizada'
                    ): ?>

                        <p>

                            <small>
                                Esta cita ya no puede cancelarse
                                ni reprogramarse porque faltan
                                menos de 2 horas para la hora reservada.
                            </small>

                        </p>

                    <?php endif; ?>


                </article>

            <?php endforeach; ?>


        <?php endif; ?>

    </main>


    <script>

        const csrfToken =
            <?= json_encode($token) ?>;

        const mensajeAccion =
            document.getElementById(
                "mensajeAccion"
            );


        document
            .querySelectorAll(
                ".btn-cancelar"
            )
            .forEach(
                function (boton) {

                    boton.addEventListener(
                        "click",
                        async function () {

                            const idCita =
                                boton.dataset.id;


                            if (
                                !window.confirm(
                                    "¿Está seguro de que desea cancelar esta cita?"
                                )
                            ) {

                                return;
                            }


                            boton.disabled = true;


                            const datos =
                                new FormData();


                            datos.append(
                                "csrf_token",
                                csrfToken
                            );


                            datos.append(
                                "id_cita",
                                idCita
                            );


                            try {

                                const respuesta =
                                    await fetch(
                                        "cancelar_cita.php",
                                        {
                                            method: "POST",
                                            body: datos
                                        }
                                    );


                                const resultado =
                                    await respuesta.json();


                                if (!resultado.estado) {

                                    mensajeAccion.innerHTML =
                                        '<div class="error">' +
                                        resultado.mensaje +
                                        '</div>';


                                    boton.disabled =
                                        false;


                                    return;
                                }


                                mensajeAccion.innerHTML =
                                    '<div class="exito">' +
                                    resultado.mensaje +
                                    '</div>';


                                setTimeout(
                                    function () {

                                        window.location.reload();

                                    },
                                    900
                                );


                            } catch (error) {

                                mensajeAccion.innerHTML =
                                    '<div class="error">' +
                                    'No fue posible cancelar la cita.' +
                                    '</div>';


                                boton.disabled =
                                    false;
                            }

                        }
                    );

                }
            );


        document
            .querySelectorAll(
                ".btn-reprogramar"
            )
            .forEach(
                function (boton) {

                    boton.addEventListener(
                        "click",
                        async function () {

                            const idCita =
                                boton.dataset.cita;

                            const idServicio =
                                boton.dataset.servicio;

                            const idProfesional =
                                boton.dataset.profesional;


                            const zona =
                                document.getElementById(
                                    "reprogramar-" +
                                    idCita
                                );


                            const contenedorHorarios =
                                document.getElementById(
                                    "horarios-" +
                                    idCita
                                );


                            const mensajeHorarios =
                                document.getElementById(
                                    "mensaje-horarios-" +
                                    idCita
                                );


                            const confirmar =
                                document.getElementById(
                                    "confirmar-" +
                                    idCita
                                );


                            zona.classList.toggle(
                                "activa"
                            );


                            if (
                                !zona.classList.contains(
                                    "activa"
                                )
                            ) {

                                return;
                            }


                            contenedorHorarios.innerHTML =
                                "";

                            confirmar.disabled =
                                true;

                            confirmar.dataset.horario =
                                "";


                            mensajeHorarios.innerHTML =
                                "<p>Consultando horarios disponibles...</p>";


                            try {

                                const respuesta =
                                    await fetch(
                                        "horarios_disponibles.php" +
                                        "?servicio=" +
                                        encodeURIComponent(
                                            idServicio
                                        ) +
                                        "&profesional=" +
                                        encodeURIComponent(
                                            idProfesional
                                        )
                                    );


                                const resultado =
                                    await respuesta.json();


                                if (
                                    !resultado.estado ||
                                    resultado.horarios.length === 0
                                ) {

                                    mensajeHorarios.innerHTML =
                                        '<div class="error">' +
                                        resultado.mensaje +
                                        '</div>';

                                    return;
                                }


                                mensajeHorarios.innerHTML =
                                    '<div class="exito">' +
                                    resultado.mensaje +
                                    '</div>';


                                resultado.horarios.forEach(
                                    function (horario) {

                                        const horarioBoton =
                                            document.createElement(
                                                "button"
                                            );


                                        horarioBoton.type =
                                            "button";


                                        horarioBoton.className =
                                            "horario-btn";


                                        horarioBoton.innerHTML =
                                            horario.fecha +
                                            '<span class="hora">' +
                                            horario.hora +
                                            '</span>';


                                        horarioBoton.addEventListener(
                                            "click",
                                            function () {

                                                contenedorHorarios
                                                    .querySelectorAll(
                                                        ".horario-btn"
                                                    )
                                                    .forEach(
                                                        function (elemento) {

                                                            elemento
                                                                .classList
                                                                .remove(
                                                                    "seleccionado"
                                                                );

                                                        }
                                                    );


                                                horarioBoton
                                                    .classList
                                                    .add(
                                                        "seleccionado"
                                                    );


                                                confirmar.dataset.horario =
                                                    horario.id_horario;


                                                confirmar.disabled =
                                                    false;

                                            }
                                        );


                                        contenedorHorarios.appendChild(
                                            horarioBoton
                                        );

                                    }
                                );


                            } catch (error) {

                                mensajeHorarios.innerHTML =
                                    '<div class="error">' +
                                    'No fue posible consultar los horarios.' +
                                    '</div>';
                            }

                        }
                    );

                }
            );


        document
            .querySelectorAll(
                ".btn-confirmar-reprogramacion"
            )
            .forEach(
                function (boton) {

                    boton.addEventListener(
                        "click",
                        async function () {

                            const idHorario =
                                boton.dataset.horario;


                            if (!idHorario) {

                                return;
                            }


                            const idCita =
                                boton.id.replace(
                                    "confirmar-",
                                    ""
                                );


                            if (
                                !window.confirm(
                                    "¿Desea cambiar la cita al horario seleccionado?"
                                )
                            ) {

                                return;
                            }


                            boton.disabled =
                                true;


                            const datos =
                                new FormData();


                            datos.append(
                                "csrf_token",
                                csrfToken
                            );


                            datos.append(
                                "id_cita",
                                idCita
                            );


                            datos.append(
                                "id_horario",
                                idHorario
                            );


                            try {

                                const respuesta =
                                    await fetch(
                                        "reprogramar_cita.php",
                                        {
                                            method: "POST",
                                            body: datos
                                        }
                                    );


                                const resultado =
                                    await respuesta.json();


                                if (!resultado.estado) {

                                    mensajeAccion.innerHTML =
                                        '<div class="error">' +
                                        resultado.mensaje +
                                        '</div>';


                                    boton.disabled =
                                        false;


                                    return;
                                }


                                mensajeAccion.innerHTML =
                                    '<div class="exito">' +
                                    resultado.mensaje +
                                    '</div>';


                                setTimeout(
                                    function () {

                                        window.location.reload();

                                    },
                                    900
                                );


                            } catch (error) {

                                mensajeAccion.innerHTML =
                                    '<div class="error">' +
                                    'No fue posible reprogramar la cita.' +
                                    '</div>';


                                boton.disabled =
                                    false;
                            }

                        }
                    );

                }
            );

    </script>

</body>

</html>