<?php

require_once __DIR__ . '/../includes/seguridad.php';

requerir_rol(
    'cliente',
    '../iniciar_sesion.php'
);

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
        Cliente - FilaCeroCR
    </title>


    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <link
        href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;800&family=Figtree:wght@400;500;600&display=swap"
        rel="stylesheet"
    >


    <!--
        La ruta correcta debe subir desde
        cliente/ hacia la carpeta css/
    -->
    <link
        rel="stylesheet"
        href="../css/cliente.css"
    >


    <style>

        .bienvenida {
            padding: 55px 0 35px;
        }

        .bienvenida h1 {
            font-size: clamp(
                2rem,
                5vw,
                3.5rem
            );
        }

        .opcion-card {
            transition:
                transform .2s ease,
                box-shadow .2s ease;
        }

        .opcion-card:hover {
            transform:
                translateY(-4px);

            box-shadow:
                0 8px 25px
                rgba(0, 0, 0, .10);
        }

        .icono-opcion {
            width: 52px;
            height: 52px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: #e8f3f2;
            font-size: 25px;
            margin-bottom: 18px;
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
                        class="nav-link active"
                        href="cliente.php"
                    >
                        Inicio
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


                <li class="nav-item ms-md-2">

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



<main>


    <section
        class="bienvenida"
    >

        <div class="container">


            <div
                class="row align-items-center g-4"
            >


                <div
                    class="col-lg-8"
                >


                    <span
                        class="badge text-bg-warning mb-3"
                    >
                        Área del cliente
                    </span>


                    <h1
                        class="fw-bold mb-3"
                    >

                        Hola,
                        <?= e($nombreCliente); ?>

                    </h1>


                    <p
                        class="lead text-secondary mb-4"
                    >

                        Desde FilaCeroCR puedes consultar
                        disponibilidad, reservar una cita
                        y administrar tus reservaciones
                        desde un solo lugar.

                    </p>


                    <div
                        class="d-flex flex-wrap gap-2"
                    >


                        <a
                            href="../reservas/reservar.php"
                            class="btn btn-primary btn-lg"
                        >

                            Reservar una cita

                        </a>


                        <a
                            href="../reservas/mis_citas.php"
                            class="btn btn-outline-primary btn-lg"
                        >

                            Ver mis citas

                        </a>


                    </div>


                </div>


            </div>


        </div>

    </section>



    <section
        class="pb-5"
    >

        <div class="container">


            <div
                class="mb-4"
            >

                <h2
                    class="fw-bold mb-1"
                >
                    ¿Qué deseas hacer?
                </h2>

                <p
                    class="text-secondary"
                >
                    Selecciona una opción para continuar.
                </p>

            </div>


            <div
                class="row g-4"
            >


                <div
                    class="col-md-6"
                >

                    <article
                        class="card h-100 shadow-sm opcion-card"
                    >

                        <div
                            class="card-body p-4"
                        >


                            <div
                                class="icono-opcion"
                            >
                                📅
                            </div>


                            <h3
                                class="h4 fw-bold"
                            >
                                Reservar cita
                            </h3>


                            <p
                                class="text-secondary"
                            >

                                Consulta los servicios,
                                profesionales y horarios
                                disponibles antes de realizar
                                tu reservación.

                            </p>


                            <a
                                href="../reservas/reservar.php"
                                class="btn btn-primary"
                            >

                                Buscar disponibilidad

                            </a>


                        </div>

                    </article>

                </div>



                <div
                    class="col-md-6"
                >

                    <article
                        class="card h-100 shadow-sm opcion-card"
                    >

                        <div
                            class="card-body p-4"
                        >


                            <div
                                class="icono-opcion"
                            >
                                🗓️
                            </div>


                            <h3
                                class="h4 fw-bold"
                            >
                                Mis citas
                            </h3>


                            <p
                                class="text-secondary"
                            >

                                Consulta tus reservaciones,
                                revisa su estado y administra
                                las citas que todavía pueden
                                modificarse.

                            </p>


                            <a
                                href="../reservas/mis_citas.php"
                                class="btn btn-outline-primary"
                            >

                                Ver mis citas

                            </a>


                        </div>

                    </article>

                </div>


            </div>


        </div>

    </section>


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