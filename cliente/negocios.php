<?php

require_once __DIR__ . '/../includes/seguridad.php';

requerir_rol(
    'cliente',
    '../iniciar_sesion.php'
);

require_once __DIR__ . '/../conexion.php';


/*
|--------------------------------------------------------------------------
| Obtener negocios registrados
|--------------------------------------------------------------------------
*/

$consultaNegocios = $conexion->query(
    "SELECT
        id_negocio,
        nombre,
        tipo,
        provincia,
        direccion,
        telefono
     FROM negocios
     ORDER BY nombre ASC"
);


$negocios = [];


while (
    $negocio =
    $consultaNegocios->fetch_assoc()
) {

    /*
    |--------------------------------------------------------------------------
    | Obtener servicios de cada negocio
    |--------------------------------------------------------------------------
    */

    $stmtServicios =
        $conexion->prepare(
            "SELECT
                id_servicio,
                nombre_servicio,
                descripcion,
                duracion,
                precio
             FROM servicios
             WHERE id_negocio = ?
             ORDER BY nombre_servicio ASC"
        );


    $stmtServicios->bind_param(
        "i",
        $negocio['id_negocio']
    );


    $stmtServicios->execute();


    $resultadoServicios =
        $stmtServicios->get_result();


    $negocio['servicios'] = [];


    while (
        $servicio =
        $resultadoServicios->fetch_assoc()
    ) {

        $negocio['servicios'][] =
            $servicio;
    }


    $stmtServicios->close();


    $negocios[] =
        $negocio;
}


$nombreCliente =
    $_SESSION['nombre'] ?? 'Cliente';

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
        Negocios - FilaCeroCR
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
            padding: 40px 0 25px;
        }

        .negocio-card {
            transition:
                transform .2s ease,
                box-shadow .2s ease;
        }

        .negocio-card:hover {
            transform:
                translateY(-4px);

            box-shadow:
                0 10px 30px
                rgba(0, 0, 0, .10);
        }

        .servicio-item {
            border-bottom:
                1px solid #ececec;

            padding:
                14px 0;
        }

        .servicio-item:last-child {
            border-bottom: 0;
        }

        .precio-servicio {
            font-weight: 700;
            white-space: nowrap;
        }

        .datos-negocio {
            min-height: 55px;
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
                        class="nav-link active"
                        href="negocios.php"
                    >
                        Negocios
                    </a>

                </li>


                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="../reservas/reservar.php"
                    >
                        Reservar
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


        <div
            class="d-flex justify-content-between align-items-center flex-wrap gap-3"
        >


            <div>


                <span
                    class="badge text-bg-warning mb-2"
                >
                    Negocios disponibles
                </span>


                <h1
                    class="fw-bold mb-2"
                >
                    Encuentra tu negocio
                </h1>


                <p
                    class="text-secondary mb-0"
                >

                    Consulta los negocios
                    registrados y revisa los
                    servicios disponibles antes
                    de reservar.

                </p>


            </div>



            <div>

                <span
                    class="badge text-bg-light p-2"
                >

                    Hola,
                    <?= e($nombreCliente); ?>

                </span>

            </div>


        </div>


    </section>



    <?php if (
        count($negocios) === 0
    ): ?>


        <div
            class="alert alert-info"
        >

            Actualmente no hay negocios
            registrados en el sistema.

        </div>


    <?php else: ?>


        <div
            class="row g-4"
        >


            <?php foreach (
                $negocios as $negocio
            ): ?>


                <div
                    class="col-md-6 col-lg-4"
                >


                    <article
                        class="card h-100 negocio-card shadow-sm"
                    >


                        <div
                            class="card-body d-flex flex-column p-4"
                        >


                            <span
                                class="badge text-bg-primary align-self-start"
                            >

                                <?= e(
                                    $negocio['tipo']
                                ); ?>

                            </span>



                            <h2
                                class="h4 fw-bold mt-3 mb-1"
                            >

                                <?= e(
                                    $negocio['nombre']
                                ); ?>

                            </h2>



                            <div
                                class="datos-negocio text-secondary small mb-3"
                            >


                                <?php if (
                                    !empty(
                                        $negocio['provincia']
                                    )
                                ): ?>

                                    <div>

                                        <?= e(
                                            $negocio['provincia']
                                        ); ?>

                                    </div>

                                <?php endif; ?>



                                <?php if (
                                    !empty(
                                        $negocio['direccion']
                                    )
                                ): ?>

                                    <div>

                                        <?= e(
                                            $negocio['direccion']
                                        ); ?>

                                    </div>

                                <?php endif; ?>



                                <?php if (
                                    !empty(
                                        $negocio['telefono']
                                    )
                                ): ?>

                                    <div>

                                        Tel:
                                        <?= e(
                                            $negocio['telefono']
                                        ); ?>

                                    </div>

                                <?php endif; ?>


                            </div>



                            <h3
                                class="h6 fw-bold"
                            >

                                Servicios disponibles

                            </h3>



                            <?php if (
                                count(
                                    $negocio['servicios']
                                ) === 0
                            ): ?>


                                <p
                                    class="text-secondary small"
                                >

                                    Este negocio todavía
                                    no tiene servicios
                                    registrados.

                                </p>


                            <?php else: ?>


                                <div
                                    class="mb-3"
                                >


                                    <?php foreach (
                                        $negocio['servicios']
                                        as $servicio
                                    ): ?>


                                        <div
                                            class="servicio-item"
                                        >


                                            <div
                                                class="d-flex justify-content-between gap-3"
                                            >


                                                <div>


                                                    <strong>

                                                        <?= e(
                                                            $servicio[
                                                                'nombre_servicio'
                                                            ]
                                                        ); ?>

                                                    </strong>



                                                    <div
                                                        class="text-secondary small"
                                                    >

                                                        <?= (int)
                                                            $servicio[
                                                                'duracion'
                                                            ];
                                                        ?>
                                                        minutos

                                                    </div>


                                                </div>



                                                <div
                                                    class="precio-servicio"
                                                >

                                                    ₡<?= number_format(
                                                        (float)
                                                        $servicio[
                                                            'precio'
                                                        ],
                                                        0,
                                                        ',',
                                                        '.'
                                                    ); ?>

                                                </div>


                                            </div>



                                            <?php if (
                                                !empty(
                                                    $servicio[
                                                        'descripcion'
                                                    ]
                                                )
                                            ): ?>


                                                <p
                                                    class="text-secondary small mt-2 mb-2"
                                                >

                                                    <?= e(
                                                        $servicio[
                                                            'descripcion'
                                                        ]
                                                    ); ?>

                                                </p>


                                            <?php endif; ?>



                                            <a
                                                href="horarios.php?servicio=<?= (int)
                                                    $servicio[
                                                        'id_servicio'
                                                    ];
                                                ?>"
                                                class="btn btn-outline-primary btn-sm mt-1"
                                            >

                                                Ver horarios

                                            </a>


                                        </div>


                                    <?php endforeach; ?>


                                </div>


                            <?php endif; ?>



                            <div
                                class="mt-auto"
                            >


                                <a
                                    href="../reservas/reservar.php"
                                    class="btn btn-primary w-100"
                                >

                                    Reservar cita

                                </a>


                            </div>


                        </div>


                    </article>


                </div>


            <?php endforeach; ?>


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