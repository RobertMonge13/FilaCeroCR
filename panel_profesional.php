<?php

require_once __DIR__ . '/includes/seguridad.php';

requerir_rol(
    'profesional',
    'iniciar_sesion.php'
);

require_once __DIR__ . '/conexion.php';

date_default_timezone_set(
    'America/Costa_Rica'
);


/*
|--------------------------------------------------------------------------
| Profesional conectado
|--------------------------------------------------------------------------
*/

$idProfesional =
    (int) (
        $_SESSION['id_usuario']
        ?? 0
    );


$nombreProfesional =
    $_SESSION['nombre']
    ?? 'Profesional';


/*
|--------------------------------------------------------------------------
| Estados que puede manejar el profesional
|--------------------------------------------------------------------------
|
| El profesional administra el proceso de atención.
| La cancelación se mantiene en cliente/administrador.
|
*/

$estadosProfesional = [
    'Pendiente',
    'Confirmada',
    'En atención',
    'Finalizada'
];


/*
|--------------------------------------------------------------------------
| Cambiar estado de una cita
|--------------------------------------------------------------------------
*/

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    &&
    isset($_POST['cambiar_estado'])
) {

    csrf_validar();


    $idCita =
        (int) (
            $_POST['id_cita']
            ?? 0
        );


    $nuevoEstado =
        trim(
            $_POST['estado']
            ?? ''
        );


    if (
        $idCita <= 0
        ||
        !in_array(
            $nuevoEstado,
            $estadosProfesional,
            true
        )
    ) {

        flash(
            'error',
            'Los datos enviados no son válidos.'
        );


        header(
            'Location: panel_profesional.php'
        );

        exit;
    }


    try {

        /*
        |--------------------------------------------------------------------------
        | Verificar que la cita pertenezca al profesional conectado
        |--------------------------------------------------------------------------
        */

        $stmtCita =
            $conexion->prepare(
                "SELECT
                    id_cita,
                    estado
                FROM citas
                WHERE id_cita = ?
                AND id_profesional = ?
                LIMIT 1"
            );


        $stmtCita->bind_param(
            "ii",
            $idCita,
            $idProfesional
        );


        $stmtCita->execute();


        $cita =
            $stmtCita
                ->get_result()
                ->fetch_assoc();


        $stmtCita->close();


        if (!$cita) {

            flash(
                'error',
                'La cita seleccionada no existe o no pertenece a este profesional.'
            );


            header(
                'Location: panel_profesional.php'
            );

            exit;
        }


        /*
        |--------------------------------------------------------------------------
        | Una cita cancelada no puede ser modificada por el profesional
        |--------------------------------------------------------------------------
        */

        if (
            $cita['estado'] ===
            'Cancelada'
        ) {

            flash(
                'error',
                'No se puede modificar una cita cancelada.'
            );


            header(
                'Location: panel_profesional.php'
            );

            exit;
        }


        /*
        |--------------------------------------------------------------------------
        | Validar transición de estados
        |--------------------------------------------------------------------------
        |
        | Pendiente   -> Confirmada
        | Confirmada  -> En atención
        | En atención -> Finalizada
        |
        */

        $transicionesPermitidas = [

            'Pendiente' => [
                'Pendiente',
                'Confirmada'
            ],

            'Confirmada' => [
                'Confirmada',
                'En atención'
            ],

            'En atención' => [
                'En atención',
                'Finalizada'
            ],

            'Finalizada' => [
                'Finalizada'
            ]
        ];


        $estadoActual =
            $cita['estado'];


        if (
            !isset(
                $transicionesPermitidas[
                    $estadoActual
                ]
            )
            ||
            !in_array(
                $nuevoEstado,
                $transicionesPermitidas[
                    $estadoActual
                ],
                true
            )
        ) {

            flash(
                'error',
                'El cambio de estado seleccionado no está permitido.'
            );


            header(
                'Location: panel_profesional.php'
            );

            exit;
        }


        /*
        |--------------------------------------------------------------------------
        | Actualizar estado
        |--------------------------------------------------------------------------
        */

        $stmtActualizar =
            $conexion->prepare(
                "UPDATE citas
                SET estado = ?
                WHERE id_cita = ?
                AND id_profesional = ?"
            );


        $stmtActualizar->bind_param(
            "sii",
            $nuevoEstado,
            $idCita,
            $idProfesional
        );


        $stmtActualizar->execute();


        $stmtActualizar->close();


        flash(
            'exito',
            'El estado de la cita fue actualizado correctamente.'
        );


    } catch (
        mysqli_sql_exception $ex
    ) {

        error_log(
            'FilaCeroCR - panel profesional: '
            . $ex->getMessage()
        );


        flash(
            'error',
            'No fue posible actualizar el estado de la cita.'
        );
    }


    header(
        'Location: panel_profesional.php'
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| Filtro por fecha
|--------------------------------------------------------------------------
*/

$fechaFiltro =
    trim(
        $_GET['fecha']
        ?? ''
    );


/*
|--------------------------------------------------------------------------
| Consultar citas del profesional
|--------------------------------------------------------------------------
*/

if ($fechaFiltro !== '') {

    $stmt =
        $conexion->prepare(
            "SELECT
                c.id_cita,

                cl.nombre
                    AS cliente,

                cl.telefono
                    AS telefono_cliente,

                s.nombre_servicio,

                s.duracion,

                c.fecha,

                c.hora,

                c.estado,

                c.nota

            FROM citas c

            INNER JOIN clientes cl
                ON cl.id_cliente =
                   c.id_cliente

            INNER JOIN servicios s
                ON s.id_servicio =
                   c.id_servicio

            WHERE
                c.id_profesional = ?

                AND c.fecha = ?

            ORDER BY
                c.hora ASC"
        );


    $stmt->bind_param(
        "is",
        $idProfesional,
        $fechaFiltro
    );

} else {

    $stmt =
        $conexion->prepare(
            "SELECT
                c.id_cita,

                cl.nombre
                    AS cliente,

                cl.telefono
                    AS telefono_cliente,

                s.nombre_servicio,

                s.duracion,

                c.fecha,

                c.hora,

                c.estado,

                c.nota

            FROM citas c

            INNER JOIN clientes cl
                ON cl.id_cliente =
                   c.id_cliente

            INNER JOIN servicios s
                ON s.id_servicio =
                   c.id_servicio

            WHERE
                c.id_profesional = ?

            ORDER BY
                c.fecha ASC,
                c.hora ASC"
        );


    $stmt->bind_param(
        "i",
        $idProfesional
    );
}


$stmt->execute();


$resultado =
    $stmt->get_result();


$citas = [];


while (
    $fila =
    $resultado->fetch_assoc()
) {

    $citas[] =
        $fila;
}


/*
|--------------------------------------------------------------------------
| Resumen del profesional
|--------------------------------------------------------------------------
*/

$totalPendientes = 0;

$totalConfirmadas = 0;

$totalEnAtencion = 0;

$totalFinalizadas = 0;


foreach (
    $citas as $cita
) {

    if (
        $cita['estado'] ===
        'Pendiente'
    ) {

        $totalPendientes++;

    } elseif (
        $cita['estado'] ===
        'Confirmada'
    ) {

        $totalConfirmadas++;

    } elseif (
        $cita['estado'] ===
        'En atención'
    ) {

        $totalEnAtencion++;

    } elseif (
        $cita['estado'] ===
        'Finalizada'
    ) {

        $totalFinalizadas++;
    }
}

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
        Panel Profesional - FilaCeroCR
    </title>


    <link
        rel="stylesheet"
        href="css/estilos_generales.css"
    >


    <style>

        .resumen-profesional {

            display: grid;

            grid-template-columns:
                repeat(
                    4,
                    minmax(
                        150px,
                        1fr
                    )
                );

            gap: 15px;

            margin-bottom: 30px;
        }


        .resumen-card {

            background: #ffffff;

            border:
                1px solid #e4e4e4;

            border-radius: 10px;

            padding: 18px;

            box-shadow:
                0 3px 12px
                rgba(
                    0,
                    0,
                    0,
                    .04
                );
        }


        .resumen-card span {

            display: block;

            color: #666;

            font-size: 13px;

            margin-bottom: 5px;
        }


        .resumen-card strong {

            font-size: 30px;
        }


        .filtros {

            background: #ffffff;

            border:
                1px solid #e4e4e4;

            border-radius: 10px;

            padding: 18px;

            margin-bottom: 25px;
        }


        .filtros form {

            display: flex;

            align-items: end;

            flex-wrap: wrap;

            gap: 12px;
        }


        .campo-filtro {

            min-width: 220px;

            flex: 1;
        }


        .campo-filtro label {

            display: block;

            margin-bottom: 6px;

            font-weight: bold;
        }


        .estado {

            display: inline-block;

            padding:
                5px 9px;

            border-radius:
                20px;

            font-size:
                12px;

            font-weight:
                bold;

            white-space:
                nowrap;
        }


        .estado-pendiente {

            background:
                #fff3cd;

            color:
                #856404;
        }


        .estado-confirmada {

            background:
                #cff4fc;

            color:
                #055160;
        }


        .estado-atencion {

            background:
                #e2d9f3;

            color:
                #432874;
        }


        .estado-finalizada {

            background:
                #d1e7dd;

            color:
                #0f5132;
        }


        .estado-cancelada {

            background:
                #f8d7da;

            color:
                #842029;
        }


        .form-estado {

            display: flex;

            align-items: center;

            gap: 7px;

            flex-wrap: wrap;
        }


        .form-estado select {

            min-width: 135px;

            margin: 0;
        }


        .nota-cita {

            max-width: 200px;

            white-space: normal;
        }


        .mensaje-atencion {

            font-weight: bold;

            color: #6f42c1;
        }


        @media (
            max-width: 850px
        ) {

            .resumen-profesional {

                grid-template-columns:
                    repeat(
                        2,
                        1fr
                    );
            }
        }


        @media (
            max-width: 500px
        ) {

            .resumen-profesional {

                grid-template-columns:
                    1fr;
            }
        }

    </style>

</head>


<body>


<nav
    class="navbar"
>

    <a
        href="panel_profesional.php"
        class="logo"
    >

        FilaCeroCR

    </a>


    <div
        class="nav-links"
    >

        <a
            href="panel_profesional.php"
        >
            Mi agenda
        </a>


        <a
            href="index.php"
        >
            Inicio
        </a>


        <a
            href="cerrar_sesion.php"
        >
            Cerrar sesión
        </a>

    </div>

</nav>



<main
    class="contenedor"
>


    <div
        class="titulo-seccion"
    >

        <h1>
            Panel Profesional
        </h1>


        <p>

            Bienvenido,
            <?= e(
                $nombreProfesional
            ); ?>.

            Desde aquí puedes consultar
            tus citas y actualizar el
            proceso de atención.

        </p>

    </div>



    <?php

    flash_mostrar();

    ?>



    <section
        class="resumen-profesional"
    >


        <div
            class="resumen-card"
        >

            <span>
                Pendientes
            </span>

            <strong>
                <?= $totalPendientes; ?>
            </strong>

        </div>



        <div
            class="resumen-card"
        >

            <span>
                Confirmadas
            </span>

            <strong>
                <?= $totalConfirmadas; ?>
            </strong>

        </div>



        <div
            class="resumen-card"
        >

            <span>
                En atención
            </span>

            <strong>
                <?= $totalEnAtencion; ?>
            </strong>

        </div>



        <div
            class="resumen-card"
        >

            <span>
                Finalizadas
            </span>

            <strong>
                <?= $totalFinalizadas; ?>
            </strong>

        </div>


    </section>



    <section
        class="filtros"
    >


        <form
            method="GET"
            action="panel_profesional.php"
        >


            <div
                class="campo-filtro"
            >

                <label
                    for="fecha"
                >
                    Consultar agenda por fecha
                </label>


                <input
                    type="date"
                    id="fecha"
                    name="fecha"
                    value="<?= e(
                        $fechaFiltro
                    ); ?>"
                >

            </div>


            <button
                type="submit"
                class="btn btn-primary"
            >

                Filtrar

            </button>


            <?php if (
                $fechaFiltro !== ''
            ): ?>


                <a
                    href="panel_profesional.php"
                    class="btn btn-outline"
                >

                    Ver todas

                </a>


            <?php endif; ?>


        </form>


    </section>



    <div
        class="titulo-seccion"
    >

        <h2>
            Agenda de citas asignadas
        </h2>


        <p>

            Consulta tus reservaciones
            y actualiza el estado conforme
            avanza la atención.

        </p>

    </div>



    <div
        class="tabla-contenedor"
    >


        <table>


            <thead>


                <tr>

                    <th>
                        ID
                    </th>

                    <th>
                        Cliente
                    </th>

                    <th>
                        Servicio
                    </th>

                    <th>
                        Fecha
                    </th>

                    <th>
                        Hora
                    </th>

                    <th>
                        Estado
                    </th>

                    <th>
                        Nota
                    </th>

                    <th>
                        Atención
                    </th>

                </tr>


            </thead>


            <tbody>


            <?php if (
                count(
                    $citas
                ) === 0
            ): ?>


                <tr>

                    <td
                        colspan="8"
                    >

                        No hay citas asignadas
                        para mostrar.

                    </td>

                </tr>


            <?php else: ?>


                <?php foreach (
                    $citas as $cita
                ): ?>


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
                        'En atención'
                    ) {

                        $estadoClase =
                            'estado-atencion';

                    } elseif (
                        $cita['estado'] ===
                        'Finalizada'
                    ) {

                        $estadoClase =
                            'estado-finalizada';

                    } elseif (
                        $cita['estado'] ===
                        'Cancelada'
                    ) {

                        $estadoClase =
                            'estado-cancelada';
                    }


                    /*
                     * Opciones disponibles según
                     * el estado actual.
                     */

                    $opcionesEstado = [];


                    switch (
                        $cita['estado']
                    ) {

                        case 'Pendiente':

                            $opcionesEstado = [
                                'Pendiente',
                                'Confirmada'
                            ];

                            break;


                        case 'Confirmada':

                            $opcionesEstado = [
                                'Confirmada',
                                'En atención'
                            ];

                            break;


                        case 'En atención':

                            $opcionesEstado = [
                                'En atención',
                                'Finalizada'
                            ];

                            break;


                        case 'Finalizada':

                            $opcionesEstado = [
                                'Finalizada'
                            ];

                            break;


                        default:

                            $opcionesEstado = [];
                    }

                    ?>


                    <tr>


                        <td>

                            #<?= (int)
                                $cita[
                                    'id_cita'
                                ];
                            ?>

                        </td>



                        <td>

                            <strong>

                                <?= e(
                                    $cita[
                                        'cliente'
                                    ]
                                ); ?>

                            </strong>


                            <?php if (
                                !empty(
                                    $cita[
                                        'telefono_cliente'
                                    ]
                                )
                            ): ?>


                                <br>


                                <small>

                                    <?= e(
                                        $cita[
                                            'telefono_cliente'
                                        ]
                                    ); ?>

                                </small>


                            <?php endif; ?>


                        </td>



                        <td>

                            <?= e(
                                $cita[
                                    'nombre_servicio'
                                ]
                            ); ?>


                            <br>


                            <small>

                                <?= (int)
                                    $cita[
                                        'duracion'
                                    ];
                                ?>

                                min

                            </small>

                        </td>



                        <td>

                            <?= e(
                                date(
                                    'd/m/Y',
                                    strtotime(
                                        $cita[
                                            'fecha'
                                        ]
                                    )
                                )
                            ); ?>

                        </td>



                        <td>

                            <?= e(
                                substr(
                                    $cita[
                                        'hora'
                                    ],
                                    0,
                                    5
                                )
                            ); ?>

                        </td>



                        <td>


                            <span
                                class="estado <?= e(
                                    $estadoClase
                                ); ?>"
                            >

                                <?= e(
                                    $cita[
                                        'estado'
                                    ]
                                ); ?>

                            </span>


                            <?php if (
                                $cita['estado'] ===
                                'En atención'
                            ): ?>


                                <br>


                                <small
                                    class="mensaje-atencion"
                                >

                                    Atendiendo actualmente

                                </small>


                            <?php endif; ?>


                        </td>



                        <td
                            class="nota-cita"
                        >


                            <?php if (
                                !empty(
                                    $cita['nota']
                                )
                            ): ?>


                                <?= e(
                                    $cita[
                                        'nota'
                                    ]
                                ); ?>


                            <?php else: ?>


                                <small>
                                    Sin nota
                                </small>


                            <?php endif; ?>


                        </td>



                        <td>


                            <?php if (
                                $cita['estado'] ===
                                'Cancelada'
                            ): ?>


                                <span
                                    class="text-secondary"
                                >

                                    Cita cancelada

                                </span>


                            <?php elseif (
                                $cita['estado'] ===
                                'Finalizada'
                            ): ?>


                                <span
                                    class="text-secondary"
                                >

                                    Atención terminada

                                </span>


                            <?php else: ?>


                                <form
                                    method="POST"
                                    class="form-estado"
                                >


                                    <?= csrf_campo(); ?>


                                    <input
                                        type="hidden"
                                        name="id_cita"
                                        value="<?= (int)
                                            $cita[
                                                'id_cita'
                                            ];
                                        ?>"
                                    >


                                    <select
                                        name="estado"
                                        required
                                    >


                                        <?php foreach (
                                            $opcionesEstado
                                            as $estado
                                        ): ?>


                                            <option

                                                value="<?= e(
                                                    $estado
                                                ); ?>"

                                                <?= $estado ===
                                                    $cita[
                                                        'estado'
                                                    ]
                                                    ? 'selected'
                                                    : '';
                                                ?>

                                            >

                                                <?= e(
                                                    $estado
                                                ); ?>

                                            </option>


                                        <?php endforeach; ?>


                                    </select>


                                    <button
                                        type="submit"
                                        name="cambiar_estado"
                                        class="btn btn-primary btn-small"
                                    >

                                        Actualizar

                                    </button>


                                </form>


                            <?php endif; ?>


                        </td>


                    </tr>


                <?php endforeach; ?>


            <?php endif; ?>


            </tbody>


        </table>


    </div>


</main>


</body>

</html>

<?php

$stmt->close();

$conexion->close();

?>