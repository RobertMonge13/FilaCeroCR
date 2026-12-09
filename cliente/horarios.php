<?php

require_once __DIR__ . '/../includes/seguridad.php';

requerir_rol(
    'cliente',
    '../iniciar_sesion.php'
);

require_once __DIR__ . '/../conexion.php';


/*
|--------------------------------------------------------------------------
| Servicio seleccionado
|--------------------------------------------------------------------------
*/

$idServicio =
    isset($_GET['servicio'])
        ? (int) $_GET['servicio']
        : 0;


$idProfesional =
    isset($_GET['profesional'])
        ? (int) $_GET['profesional']
        : 0;


/*
|--------------------------------------------------------------------------
| Consultar todos los servicios
|--------------------------------------------------------------------------
*/

$servicios = [];


$consultaServicios =
    $conexion->query(
        "SELECT
            s.id_servicio,
            s.id_negocio,
            s.nombre_servicio,
            s.descripcion,
            s.duracion,
            s.precio,
            n.nombre AS negocio
         FROM servicios s
         LEFT JOIN negocios n
            ON s.id_negocio = n.id_negocio
         ORDER BY
            n.nombre ASC,
            s.nombre_servicio ASC"
    );


while (
    $fila =
    $consultaServicios->fetch_assoc()
) {

    $servicios[] =
        $fila;
}


/*
|--------------------------------------------------------------------------
| Consultar información del servicio seleccionado
|--------------------------------------------------------------------------
*/

$servicioSeleccionado = null;


if ($idServicio > 0) {

    $stmtServicio =
        $conexion->prepare(
            "SELECT
                s.id_servicio,
                s.id_negocio,
                s.nombre_servicio,
                s.descripcion,
                s.duracion,
                s.precio,
                n.nombre AS negocio
             FROM servicios s
             LEFT JOIN negocios n
                ON s.id_negocio = n.id_negocio
             WHERE s.id_servicio = ?
             LIMIT 1"
        );


    $stmtServicio->bind_param(
        "i",
        $idServicio
    );


    $stmtServicio->execute();


    $servicioSeleccionado =
        $stmtServicio
            ->get_result()
            ->fetch_assoc();


    $stmtServicio->close();
}


/*
|--------------------------------------------------------------------------
| Profesionales disponibles para ese negocio
|--------------------------------------------------------------------------
*/

$profesionales = [];


if ($servicioSeleccionado) {

    $idNegocio =
        $servicioSeleccionado[
            'id_negocio'
        ];


    if ($idNegocio !== null) {

        $stmtProfesionales =
            $conexion->prepare(
                "SELECT
                    id_usuario,
                    nombre
                 FROM usuarios
                 WHERE rol = 'profesional'
                 AND id_negocio = ?
                 ORDER BY nombre ASC"
            );


        $stmtProfesionales->bind_param(
            "i",
            $idNegocio
        );


        $stmtProfesionales->execute();


        $resultadoProfesionales =
            $stmtProfesionales->get_result();


        while (
            $fila =
            $resultadoProfesionales
                ->fetch_assoc()
        ) {

            $profesionales[] =
                $fila;
        }


        $stmtProfesionales->close();

    } else {

        /*
         * Si el servicio no tiene negocio asociado,
         * se muestran todos los profesionales.
         */

        $resultadoProfesionales =
            $conexion->query(
                "SELECT
                    id_usuario,
                    nombre
                 FROM usuarios
                 WHERE rol = 'profesional'
                 ORDER BY nombre ASC"
            );


        while (
            $fila =
            $resultadoProfesionales
                ->fetch_assoc()
        ) {

            $profesionales[] =
                $fila;
        }
    }
}


/*
|--------------------------------------------------------------------------
| Validar profesional seleccionado
|--------------------------------------------------------------------------
*/

$profesionalSeleccionado = null;


if (
    $idProfesional > 0 &&
    $servicioSeleccionado
) {

    foreach (
        $profesionales
        as $profesional
    ) {

        if (
            (int)
            $profesional['id_usuario']
            === $idProfesional
        ) {

            $profesionalSeleccionado =
                $profesional;

            break;
        }
    }
}


/*
|--------------------------------------------------------------------------
| Consultar horarios reales
|--------------------------------------------------------------------------
*/

$horarios = [];


if (
    $servicioSeleccionado &&
    $profesionalSeleccionado
) {

    $stmtHorarios =
        $conexion->prepare(
            "SELECT
                h.id_horario,
                h.fecha,
                h.hora,
                h.disponible,

                CASE

                    WHEN h.disponible = 0
                    THEN 0

                    WHEN EXISTS (
                        SELECT 1
                        FROM citas c
                        WHERE
                            c.id_profesional =
                                h.id_profesional
                            AND c.fecha =
                                h.fecha
                            AND c.hora =
                                h.hora
                            AND c.estado <>
                                'Cancelada'
                    )
                    THEN 0

                    ELSE 1

                END
                AS realmente_disponible

             FROM horarios h

             WHERE
                h.id_profesional = ?

                AND TIMESTAMP(
                    h.fecha,
                    h.hora
                ) > NOW()

             ORDER BY
                h.fecha ASC,
                h.hora ASC"
        );


    $stmtHorarios->bind_param(
        "i",
        $idProfesional
    );


    $stmtHorarios->execute();


    $resultadoHorarios =
        $stmtHorarios->get_result();


    while (
        $fila =
        $resultadoHorarios
            ->fetch_assoc()
    ) {

        $horarios[] =
            $fila;
    }


    $stmtHorarios->close();
}


/*
|--------------------------------------------------------------------------
| Nombre del cliente
|--------------------------------------------------------------------------
*/

$nombreCliente =
    $_SESSION['nombre']
    ?? 'Cliente';

?>
<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>
        Horarios - FilaCeroCR
    </title>


    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <link
        href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;800&family=Figtree:wght@400;500;600&display=swap"
        rel="stylesheet"
    >


    <link
        rel="stylesheet"
        href="../css/cliente.css"
    >


    <style>

        .encabezado-pagina {
            padding:
                40px 0 25px;
        }


        .selector-card {
            border: 0;

            border-radius:
                14px;
        }


        .horarios-grid {

            display: grid;

            grid-template-columns:
                repeat(
                    auto-fit,
                    minmax(
                        165px,
                        1fr
                    )
                );

            gap: 14px;

            margin-top: 20px;
        }


        .horario-card {

            border:
                2px solid #dee2e6;

            border-radius:
                12px;

            padding:
                17px;

            text-align: center;

            transition:
                transform .2s ease,
                box-shadow .2s ease;
        }


        .horario-disponible {

            border-color:
                #198754;

            background:
                #f3fff8;
        }


        .horario-disponible:hover {

            transform:
                translateY(-3px);

            box-shadow:
                0 7px 18px
                rgba(
                    0,
                    0,
                    0,
                    .08
                );
        }


        .horario-ocupado {

            background:
                #f1f1f1;

            border-color:
                #d6d6d6;

            color:
                #8a8a8a;

            opacity:
                .75;
        }


        .hora-grande {

            font-size:
                1.35rem;

            font-weight:
                800;
        }


        .fecha-horario {

            font-size:
                .9rem;

            color:
                #6c757d;
        }


        .leyenda {

            display: flex;

            flex-wrap: wrap;

            gap: 20px;

            margin-top: 15px;
        }


        .leyenda-item {

            display: flex;

            align-items: center;

            gap: 8px;

            font-size:
                .9rem;
        }


        .circulo {

            width: 13px;

            height: 13px;

            border-radius:
                50%;
        }


        .circulo-disponible {

            background:
                #198754;
        }


        .circulo-ocupado {

            background:
                #adb5bd;
        }


        .informacion-servicio {

            background:
                #f8f9fa;

            padding:
                18px;

            border-radius:
                10px;

            margin-top:
                20px;
        }

    </style>

</head>


<body>


<nav
    class="navbar navbar-expand-md navbar-dark bg-dark sticky-top"
>

    <div class="container">


        <a
            class="navbar-brand fw-bold"
            href="cliente.php"
        >

            <b>0</b>FilaCeroCR

        </a>


        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#menuCliente"
            aria-controls="menuCliente"
            aria-expanded="false"
            aria-label="Abrir menú"
        >

            <span
                class="navbar-toggler-icon"
            ></span>

        </button>


        <div
            class="collapse navbar-collapse"
            id="menuCliente"
        >


            <ul
                class="navbar-nav ms-auto align-items-md-center"
            >


                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="cliente.php"
                    >
                        Inicio
                    </a>

                </li>


                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="negocios.php"
                    >
                        Negocios
                    </a>

                </li>


                <li class="nav-item">

                    <a
                        class="nav-link active"
                        href="horarios.php"
                    >
                        Horarios
                    </a>

                </li>


                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="../reservas/mis_citas.php"
                    >
                        Mis citas
                    </a>

                </li>


                <li
                    class="nav-item ms-md-2"
                >

                    <a
                        class="btn btn-outline-light btn-sm"
                        href="../cerrar_sesion.php"
                    >
                        Cerrar sesión
                    </a>

                </li>


            </ul>


        </div>

    </div>

</nav>



<main
    class="container pb-5"
>


    <section
        class="encabezado-pagina"
    >


        <span
            class="badge text-bg-warning mb-2"
        >
            Disponibilidad
        </span>


        <h1
            class="fw-bold mb-2"
        >
            Consulta de horarios
        </h1>


        <p
            class="text-secondary mb-0"
        >

            Selecciona el servicio y
            profesional para consultar
            los espacios disponibles.

        </p>


    </section>



    <section
        class="card shadow-sm selector-card mb-4"
    >

        <div
            class="card-body p-4"
        >


            <form
                method="GET"
                action="horarios.php"
            >


                <div
                    class="row g-3"
                >


                    <div
                        class="col-md-6"
                    >


                        <label
                            for="servicio"
                            class="form-label fw-bold"
                        >
                            Servicio
                        </label>


                        <select
                            class="form-select"
                            id="servicio"
                            name="servicio"
                            required
                            onchange="this.form.submit();"
                        >


                            <option
                                value=""
                            >
                                Selecciona un servicio
                            </option>


                            <?php foreach (
                                $servicios
                                as $servicio
                            ): ?>


                                <option

                                    value="<?= (int)
                                        $servicio[
                                            'id_servicio'
                                        ];
                                    ?>"

                                    <?= $idServicio ===
                                        (int)
                                        $servicio[
                                            'id_servicio'
                                        ]
                                        ? 'selected'
                                        : '';
                                    ?>

                                >

                                    <?= e(
                                        $servicio[
                                            'nombre_servicio'
                                        ]
                                    ); ?>

                                    <?php if (
                                        !empty(
                                            $servicio[
                                                'negocio'
                                            ]
                                        )
                                    ): ?>

                                        -
                                        <?= e(
                                            $servicio[
                                                'negocio'
                                            ]
                                        ); ?>

                                    <?php endif; ?>

                                </option>


                            <?php endforeach; ?>


                        </select>


                    </div>



                    <div
                        class="col-md-6"
                    >


                        <label
                            for="profesional"
                            class="form-label fw-bold"
                        >
                            Profesional
                        </label>


                        <select
                            class="form-select"
                            id="profesional"
                            name="profesional"

                            <?= !$servicioSeleccionado
                                ? 'disabled'
                                : '';
                            ?>

                            required
                        >


                            <option
                                value=""
                            >
                                Selecciona un profesional
                            </option>


                            <?php foreach (
                                $profesionales
                                as $profesional
                            ): ?>


                                <option

                                    value="<?= (int)
                                        $profesional[
                                            'id_usuario'
                                        ];
                                    ?>"

                                    <?= $idProfesional ===
                                        (int)
                                        $profesional[
                                            'id_usuario'
                                        ]
                                        ? 'selected'
                                        : '';
                                    ?>

                                >

                                    <?= e(
                                        $profesional[
                                            'nombre'
                                        ]
                                    ); ?>

                                </option>


                            <?php endforeach; ?>


                        </select>


                    </div>


                </div>



                <?php if (
                    $servicioSeleccionado &&
                    count(
                        $profesionales
                    ) === 0
                ): ?>


                    <div
                        class="alert alert-warning mt-3 mb-0"
                    >

                        Actualmente este negocio
                        no tiene profesionales
                        registrados.

                    </div>


                <?php endif; ?>



                <button
                    type="submit"
                    class="btn btn-primary mt-3"

                    <?= !$servicioSeleccionado
                        ? 'disabled'
                        : '';
                    ?>
                >

                    Consultar horarios

                </button>


            </form>



            <?php if (
                $servicioSeleccionado
            ): ?>


                <div
                    class="informacion-servicio"
                >


                    <strong>

                        <?= e(
                            $servicioSeleccionado[
                                'nombre_servicio'
                            ]
                        ); ?>

                    </strong>


                    <?php if (
                        !empty(
                            $servicioSeleccionado[
                                'negocio'
                            ]
                        )
                    ): ?>

                        <div
                            class="text-secondary"
                        >

                            <?= e(
                                $servicioSeleccionado[
                                    'negocio'
                                ]
                            ); ?>

                        </div>

                    <?php endif; ?>



                    <div
                        class="small text-secondary mt-1"
                    >

                        Duración:

                        <?= (int)
                            $servicioSeleccionado[
                                'duracion'
                            ];
                        ?>

                        minutos

                        · Precio:

                        ₡<?= number_format(
                            (float)
                            $servicioSeleccionado[
                                'precio'
                            ],
                            0,
                            ',',
                            '.'
                        ); ?>

                    </div>


                </div>


            <?php endif; ?>


        </div>

    </section>



    <?php if (
        $servicioSeleccionado &&
        $profesionalSeleccionado
    ): ?>


        <section>


            <div
                class="d-flex justify-content-between align-items-center flex-wrap gap-2"
            >


                <div>


                    <h2
                        class="h4 fw-bold mb-1"
                    >
                        Horarios del profesional
                    </h2>


                    <p
                        class="text-secondary mb-0"
                    >

                        <?= e(
                            $profesionalSeleccionado[
                                'nombre'
                            ]
                        ); ?>

                    </p>


                </div>


            </div>



            <div
                class="leyenda"
            >


                <div
                    class="leyenda-item"
                >

                    <span
                        class="circulo circulo-disponible"
                    ></span>

                    Disponible

                </div>


                <div
                    class="leyenda-item"
                >

                    <span
                        class="circulo circulo-ocupado"
                    ></span>

                    Ocupado

                </div>


            </div>



            <?php if (
                count($horarios) === 0
            ): ?>


                <div
                    class="alert alert-info mt-4"
                >

                    Este profesional no tiene
                    horarios futuros registrados.

                </div>


            <?php else: ?>


                <div
                    class="horarios-grid"
                >


                    <?php foreach (
                        $horarios
                        as $horario
                    ): ?>


                        <?php

                        $disponible =
                            (int)
                            $horario[
                                'realmente_disponible'
                            ] === 1;

                        ?>


                        <div
                            class="horario-card
                            <?= $disponible
                                ? 'horario-disponible'
                                : 'horario-ocupado';
                            ?>"
                        >


                            <div
                                class="fecha-horario"
                            >

                                <?= e(
                                    date(
                                        'd/m/Y',
                                        strtotime(
                                            $horario[
                                                'fecha'
                                            ]
                                        )
                                    )
                                ); ?>

                            </div>



                            <div
                                class="hora-grande"
                            >

                                <?= e(
                                    substr(
                                        $horario[
                                            'hora'
                                        ],
                                        0,
                                        5
                                    )
                                ); ?>

                            </div>



                            <?php if (
                                $disponible
                            ): ?>


                                <span
                                    class="badge text-bg-success mt-2"
                                >
                                    Disponible
                                </span>


                            <?php else: ?>


                                <span
                                    class="badge text-bg-secondary mt-2"
                                >
                                    Ocupado
                                </span>


                            <?php endif; ?>


                        </div>


                    <?php endforeach; ?>


                </div>


            <?php endif; ?>


        </section>


    <?php elseif (
        $servicioSeleccionado &&
        $idProfesional > 0
    ): ?>


        <div
            class="alert alert-danger"
        >

            El profesional seleccionado
            no corresponde al negocio
            de este servicio.

        </div>


    <?php else: ?>


        <div
            class="alert alert-light border"
        >

            Selecciona un servicio y un
            profesional para ver los
            horarios disponibles y ocupados.

        </div>


    <?php endif; ?>


</main>



<footer
    class="border-top py-4 bg-white"
>

    <div
        class="container text-center text-secondary small"
    >

        FilaCeroCR · Gestión de citas y reservaciones

    </div>

</footer>



<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>