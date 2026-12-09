
<?php

require_once __DIR__ . '/../includes/seguridad.php';

requerir_rol(
    'administrador',
    '../iniciar_sesion.php'
);

require_once __DIR__ . '/../conexion.php';

date_default_timezone_set(
    'America/Costa_Rica'
);


/*
|--------------------------------------------------------------------------
| Variables del resumen
|--------------------------------------------------------------------------
*/

$total_clientes = 0;

$total_servicios = 0;

$total_citas = 0;

$total_usuarios = 0;

$total_negocios = 0;

$horarios_disponibles = 0;

$horarios_ocupados = 0;

$citas_hoy = 0;

$citas_pendientes = 0;

$citas_confirmadas = 0;

$citas_atencion = 0;


/*
|--------------------------------------------------------------------------
| Consultas del panel
|--------------------------------------------------------------------------
*/

try {


    /*
    |--------------------------------------------------------------------------
    | Clientes
    |--------------------------------------------------------------------------
    */

    $resultado =
        $conexion->query(
            "SELECT COUNT(*) AS total
             FROM clientes"
        );


    $total_clientes =
        (int)
        $resultado
            ->fetch_assoc()['total'];



    /*
    |--------------------------------------------------------------------------
    | Servicios
    |--------------------------------------------------------------------------
    */

    $resultado =
        $conexion->query(
            "SELECT COUNT(*) AS total
             FROM servicios"
        );


    $total_servicios =
        (int)
        $resultado
            ->fetch_assoc()['total'];



    /*
    |--------------------------------------------------------------------------
    | Citas
    |--------------------------------------------------------------------------
    */

    $resultado =
        $conexion->query(
            "SELECT COUNT(*) AS total
             FROM citas"
        );


    $total_citas =
        (int)
        $resultado
            ->fetch_assoc()['total'];



    /*
    |--------------------------------------------------------------------------
    | Usuarios
    |--------------------------------------------------------------------------
    */

    $resultado =
        $conexion->query(
            "SELECT COUNT(*) AS total
             FROM usuarios"
        );


    $total_usuarios =
        (int)
        $resultado
            ->fetch_assoc()['total'];



    /*
    |--------------------------------------------------------------------------
    | Negocios
    |--------------------------------------------------------------------------
    */

    $resultado =
        $conexion->query(
            "SELECT COUNT(*) AS total
             FROM negocios"
        );


    $total_negocios =
        (int)
        $resultado
            ->fetch_assoc()['total'];



    /*
    |--------------------------------------------------------------------------
    | Horarios disponibles
    |--------------------------------------------------------------------------
    |
    | Se toma en cuenta tanto el campo disponible
    | como la existencia de una cita activa.
    |
    */

    $resultado =
        $conexion->query(
            "SELECT COUNT(*) AS total
             FROM horarios h

             WHERE
                h.disponible = 1

                AND TIMESTAMP(
                    h.fecha,
                    h.hora
                ) > NOW()

                AND NOT EXISTS (

                    SELECT 1

                    FROM citas c

                    WHERE
                        c.id_horario =
                            h.id_horario

                        AND c.estado <>
                            'Cancelada'
                )"
        );


    $horarios_disponibles =
        (int)
        $resultado
            ->fetch_assoc()['total'];



    /*
    |--------------------------------------------------------------------------
    | Horarios ocupados futuros
    |--------------------------------------------------------------------------
    */

    $resultado =
        $conexion->query(
            "SELECT COUNT(*) AS total
             FROM horarios h

             WHERE
                TIMESTAMP(
                    h.fecha,
                    h.hora
                ) > NOW()

                AND (

                    h.disponible = 0

                    OR EXISTS (

                        SELECT 1

                        FROM citas c

                        WHERE
                            c.id_horario =
                                h.id_horario

                            AND c.estado <>
                                'Cancelada'
                    )
                )"
        );


    $horarios_ocupados =
        (int)
        $resultado
            ->fetch_assoc()['total'];



    /*
    |--------------------------------------------------------------------------
    | Citas del día
    |--------------------------------------------------------------------------
    */

    $resultado =
        $conexion->query(
            "SELECT COUNT(*) AS total
             FROM citas

             WHERE
                fecha = CURDATE()

                AND estado <>
                    'Cancelada'"
        );


    $citas_hoy =
        (int)
        $resultado
            ->fetch_assoc()['total'];



    /*
    |--------------------------------------------------------------------------
    | Citas pendientes
    |--------------------------------------------------------------------------
    */

    $resultado =
        $conexion->query(
            "SELECT COUNT(*) AS total
             FROM citas

             WHERE estado =
                'Pendiente'"
        );


    $citas_pendientes =
        (int)
        $resultado
            ->fetch_assoc()['total'];



    /*
    |--------------------------------------------------------------------------
    | Citas confirmadas
    |--------------------------------------------------------------------------
    */

    $resultado =
        $conexion->query(
            "SELECT COUNT(*) AS total
             FROM citas

             WHERE estado =
                'Confirmada'"
        );


    $citas_confirmadas =
        (int)
        $resultado
            ->fetch_assoc()['total'];



    /*
    |--------------------------------------------------------------------------
    | Citas en atención
    |--------------------------------------------------------------------------
    */

    $resultado =
        $conexion->query(
            "SELECT COUNT(*) AS total
             FROM citas

             WHERE estado =
                'En atención'"
        );


    $citas_atencion =
        (int)
        $resultado
            ->fetch_assoc()['total'];


} catch (
    mysqli_sql_exception $ex
) {

    error_log(
        'FilaCeroCR - panel administrador: '
        .
        $ex->getMessage()
    );
}


/*
|--------------------------------------------------------------------------
| Porcentaje de disponibilidad
|--------------------------------------------------------------------------
*/

$total_horarios_futuros =
    $horarios_disponibles
    +
    $horarios_ocupados;


$porcentaje_disponibilidad =
    $total_horarios_futuros > 0

        ? round(
            (
                $horarios_disponibles
                /
                $total_horarios_futuros
            )
            *
            100
        )

        : 0;

?>
<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Panel Administrativo - FilaCeroCR
    </title>


    <link
        rel="stylesheet"
        href="../css/estilos_generales.css"
    >


    <style>

        .resumen-disponibilidad {

            margin-top:
                35px;

            margin-bottom:
                35px;

            background:
                #ffffff;

            border:
                1px solid #e3e3e3;

            border-radius:
                12px;

            padding:
                25px;

            box-shadow:
                0 4px 15px
                rgba(
                    0,
                    0,
                    0,
                    .04
                );
        }


        .resumen-disponibilidad h2 {

            margin-top:
                0;

            margin-bottom:
                5px;
        }


        .resumen-disponibilidad p {

            color:
                #666;

            margin-top:
                0;
        }


        .disponibilidad-grid {

            display:
                grid;

            grid-template-columns:
                repeat(
                    4,
                    minmax(
                        150px,
                        1fr
                    )
                );

            gap:
                15px;

            margin-top:
                22px;
        }


        .dato-disponibilidad {

            border:
                1px solid #e6e6e6;

            border-radius:
                10px;

            padding:
                18px;

            background:
                #fafafa;
        }


        .dato-disponibilidad span {

            display:
                block;

            color:
                #666;

            font-size:
                13px;

            margin-bottom:
                5px;
        }


        .dato-disponibilidad strong {

            display:
                block;

            font-size:
                28px;
        }


        .barra-contenedor {

            width:
                100%;

            height:
                14px;

            margin-top:
                25px;

            background:
                #e9ecef;

            border-radius:
                20px;

            overflow:
                hidden;
        }


        .barra-disponibilidad {

    height: 100%;

    background: #198754;

    transition: width .3s ease;
}


        .texto-porcentaje {

            margin-top:
                8px;

            font-size:
                14px;

            color:
                #555;
        }


        .estado-atencion {

            color:
                #6f42c1;
        }


        .acciones-rapidas {

            margin-top:
                35px;
        }


        .acciones-grid {

            display:
                grid;

            grid-template-columns:
                repeat(
                    3,
                    minmax(
                        180px,
                        1fr
                    )
                );

            gap:
                15px;

            margin-top:
                15px;
        }


        .accion-card {

            display:
                block;

            padding:
                20px;

            border:
                1px solid #e2e2e2;

            border-radius:
                10px;

            background:
                #ffffff;

            text-decoration:
                none;

            color:
                inherit;

            transition:
                transform .2s ease,
                box-shadow .2s ease;
        }


        .accion-card:hover {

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


        .accion-card strong {

            display:
                block;

            margin-bottom:
                5px;
        }


        .accion-card span {

            color:
                #666;

            font-size:
                14px;
        }


        @media (
            max-width: 900px
        ) {

            .disponibilidad-grid {

                grid-template-columns:
                    repeat(
                        2,
                        1fr
                    );
            }


            .acciones-grid {

                grid-template-columns:
                    1fr;
            }

        }


        @media (
            max-width: 500px
        ) {

            .disponibilidad-grid {

                grid-template-columns:
                    1fr;
            }

        }

    </style>

</head>


<body>


<?php

include
    __DIR__
    .
    '/../includes/nav_admin.php';

?>


<main
    class="contenedor"
>


    <div
        class="titulo-seccion"
    >


        <h1>
            Panel Administrativo
        </h1>


        <p>

            Bienvenido,

            <?= e(
                $_SESSION['nombre']
                ??
                'Administrador'
            ); ?>.

            Administra FilaCeroCR
            desde un solo lugar.

        </p>


    </div>



    <?php

    flash_mostrar();

    ?>



    <!--
    |--------------------------------------------------------------------------
    | Resumen general
    |--------------------------------------------------------------------------
    -->


    <div
        class="tarjetas"
    >


        <div
            class="tarjeta"
        >


            <h3>
                Clientes
            </h3>


            <div
                class="numero"
            >

                <?= $total_clientes; ?>

            </div>


            <p>
                Clientes registrados
                en la plataforma.
            </p>


            <a
                href="clientes.php"
                class="btn btn-outline"
            >

                Ver clientes

            </a>


        </div>



        <div
            class="tarjeta"
        >


            <h3>
                Servicios
            </h3>


            <div
                class="numero"
            >

                <?= $total_servicios; ?>

            </div>


            <p>
                Servicios disponibles
                actualmente.
            </p>


            <a
                href="servicios.php"
                class="btn btn-outline"
            >

                Gestionar servicios

            </a>


        </div>



        <div
            class="tarjeta"
        >


            <h3>
                Citas
            </h3>


            <div
                class="numero"
            >

                <?= $total_citas; ?>

            </div>


            <p>
                Citas registradas
                en el sistema.
            </p>


            <a
                href="citas.php"
                class="btn btn-outline"
            >

                Gestionar citas

            </a>


        </div>



        <div
            class="tarjeta"
        >


            <h3>
                Negocios
            </h3>


            <div
                class="numero"
            >

                <?= $total_negocios; ?>

            </div>


            <p>
                Negocios registrados
                en la plataforma.
            </p>


            <a
                href="negocios.php"
                class="btn btn-outline"
            >

                Gestionar negocios

            </a>


        </div>



        <div
            class="tarjeta"
        >


            <h3>
                Usuarios
            </h3>


            <div
                class="numero"
            >

                <?= $total_usuarios; ?>

            </div>


            <p>
                Usuarios registrados
                en FilaCeroCR.
            </p>


            <a
                href="usuarios.php"
                class="btn btn-outline"
            >

                Gestionar usuarios

            </a>


        </div>



        <div
            class="tarjeta"
        >


            <h3>
                Citas de hoy
            </h3>


            <div
                class="numero"
            >

                <?= $citas_hoy; ?>

            </div>


            <p>
                Citas activas programadas
                para el día de hoy.
            </p>


            <a
                href="citas.php?vista=agenda&fecha=<?= date(
                    'Y-m-d'
                ); ?>"
                class="btn btn-outline"
            >

                Ver agenda

            </a>


        </div>


    </div>



    <!--
    |--------------------------------------------------------------------------
    | Resumen de disponibilidad
    |--------------------------------------------------------------------------
    -->


    <section
        class="resumen-disponibilidad"
    >


        <h2>
            Resumen de disponibilidad
        </h2>


        <p>

            Estado actual de los horarios
            futuros y las citas activas.

        </p>



        <div
            class="disponibilidad-grid"
        >


            <div
                class="dato-disponibilidad"
            >


                <span>
                    Horarios disponibles
                </span>


                <strong>

                    <?= $horarios_disponibles; ?>

                </strong>


            </div>



            <div
                class="dato-disponibilidad"
            >


                <span>
                    Horarios ocupados
                </span>


                <strong>

                    <?= $horarios_ocupados; ?>

                </strong>


            </div>



            <div
                class="dato-disponibilidad"
            >


                <span>
                    Citas pendientes
                </span>


                <strong>

                    <?= $citas_pendientes; ?>

                </strong>


            </div>



            <div
                class="dato-disponibilidad"
            >


                <span>
                    Citas confirmadas
                </span>


                <strong>

                    <?= $citas_confirmadas; ?>

                </strong>


            </div>



            <div
                class="dato-disponibilidad"
            >


                <span>
                    En atención
                </span>


                <strong
                    class="estado-atencion"
                >

                    <?= $citas_atencion; ?>

                </strong>


            </div>


        </div>



        <div
            class="barra-contenedor"
        >


            <div
                class="barra-disponibilidad"
            ></div>


        </div>


        <div
            class="texto-porcentaje"
        >

            <?= (int)
                $porcentaje_disponibilidad;
            ?>%

            de los horarios futuros
            se encuentran disponibles.

        </div>


    </section>



    <!--
    |--------------------------------------------------------------------------
    | Acciones rápidas
    |--------------------------------------------------------------------------
    -->


    <section
        class="acciones-rapidas"
    >


        <div
            class="titulo-seccion"
        >


            <h2>
                Acciones rápidas
            </h2>


            <p>
                Accede a las funciones
                principales del sistema.
            </p>


        </div>



        <div
            class="acciones-grid"
        >


            <a
                href="citas.php"
                class="accion-card"
            >


                <strong>
                    Revisar agenda
                </strong>


                <span>
                    Consulta citas por fecha
                    y reservaciones canceladas.
                </span>


            </a>



            <a
                href="horarios.php"
                class="accion-card"
            >


                <strong>
                    Gestionar horarios
                </strong>


                <span>
                    Agrega disponibilidad
                    individual o recurrente.
                </span>


            </a>



            <a
                href="servicios.php"
                class="accion-card"
            >


                <strong>
                    Administrar servicios
                </strong>


                <span>
                    Consulta, crea o modifica
                    los servicios disponibles.
                </span>


            </a>


        </div>


    </section>


</main>


</body>

</html>