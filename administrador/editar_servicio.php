<?php

require_once __DIR__ . '/../includes/seguridad.php';

requerir_rol(
    'administrador',
    '../iniciar_sesion.php'
);

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../includes/validaciones_admin.php';


/*
|--------------------------------------------------------------------------
| Negocios disponibles
|--------------------------------------------------------------------------
*/

$negocios =
    listar_negocios(
        $conexion
    );

$ids_negocio =
    array_column(
        $negocios,
        'id_negocio'
    );


/*
|--------------------------------------------------------------------------
| Obtener servicio
|--------------------------------------------------------------------------
*/

$id_servicio =
    (int) (
        $_POST['id_servicio']
        ??
        $_GET['id']
        ??
        0
    );


$stmt =
    $conexion->prepare(
        "SELECT *
         FROM servicios
         WHERE id_servicio = ?"
    );


$stmt->bind_param(
    "i",
    $id_servicio
);


$stmt->execute();


$servicio =
    $stmt
        ->get_result()
        ->fetch_assoc();


$stmt->close();


if (!$servicio) {

    flash(
        'error',
        'El servicio solicitado no existe.'
    );


    header(
        'Location: servicios.php'
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| Actualizar servicio
|--------------------------------------------------------------------------
*/

if (
    $_SERVER['REQUEST_METHOD']
    === 'POST'
) {

    csrf_validar();


    [
        $datos,
        $errores
    ] =
        validar_servicio(
            $_POST,
            $ids_negocio
        );


    if ($errores) {

        foreach (
            $errores
            as $mensaje
        ) {

            flash(
                'error',
                $mensaje
            );
        }


        /*
         * Se conservan los valores escritos
         * para no obligar al usuario a
         * ingresarlos nuevamente.
         */

        $servicio['nombre_servicio'] =
            $datos['nombre'];

        $servicio['descripcion'] =
            $datos['descripcion'];

        $servicio['duracion'] =
            $datos['duracion'];

        $servicio['precio'] =
            $datos['precio'];

        $servicio['id_negocio'] =
            $datos['id_negocio'];


    } else {

        try {

            $stmt =
                $conexion->prepare(
                    "UPDATE servicios
                     SET
                        id_negocio = ?,
                        nombre_servicio = ?,
                        descripcion = ?,
                        duracion = ?,
                        precio = ?
                     WHERE id_servicio = ?"
                );


            $stmt->bind_param(
                "issidi",
                $datos['id_negocio'],
                $datos['nombre'],
                $datos['descripcion'],
                $datos['duracion'],
                $datos['precio'],
                $id_servicio
            );


            $stmt->execute();

            $stmt->close();


            flash(
                'exito',
                'Servicio actualizado correctamente.'
            );


            header(
                'Location: servicios.php'
            );

            exit;


        } catch (
            mysqli_sql_exception
            $ex
        ) {

            error_log(
                'FilaCeroCR - editar servicio: '
                .
                $ex->getMessage()
            );


            flash(
                'error',
                'No fue posible actualizar el servicio.'
            );
        }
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
        Editar Servicio - FilaCeroCR
    </title>


    <link
        rel="stylesheet"
        href="../css/estilos_generales.css"
    >


    <style>

        .editar-contenedor {

            max-width: 850px;

            margin:
                0 auto;
        }


        .servicio-info {

            background:
                #f8f9fa;

            border:
                1px solid #e2e2e2;

            border-radius:
                10px;

            padding:
                16px;

            margin-bottom:
                22px;
        }


        .servicio-info span {

            display:
                block;

            color:
                #666;

            font-size:
                13px;

            margin-bottom:
                3px;
        }


        .servicio-info strong {

            font-size:
                18px;
        }


        .form-card {

            background:
                #ffffff;

            border:
                1px solid #e2e2e2;

            border-radius:
                12px;

            padding:
                28px;

            box-shadow:
                0 5px 20px
                rgba(
                    0,
                    0,
                    0,
                    .05
                );
        }


        .form-card label {

            display:
                block;

            font-weight:
                600;

            margin-bottom:
                6px;

            margin-top:
                16px;
        }


        .form-card input,
        .form-card textarea,
        .form-card select {

            width:
                100%;

            padding:
                11px;

            border:
                1px solid #ccc;

            border-radius:
                7px;

            box-sizing:
                border-box;
        }


        .form-card textarea {

            min-height:
                110px;

            resize:
                vertical;
        }


        .form-grid {

            display:
                grid;

            grid-template-columns:
                repeat(
                    2,
                    1fr
                );

            gap:
                18px;
        }


        .acciones-form {

            display:
                flex;

            flex-wrap:
                wrap;

            gap:
                10px;

            margin-top:
                25px;
        }


        .ayuda {

            color:
                #777;

            font-size:
                12px;

            margin-top:
                5px;
        }


        @media (
            max-width: 700px
        ) {

            .form-grid {

                grid-template-columns:
                    1fr;
            }


            .form-card {

                padding:
                    20px;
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
        class="editar-contenedor"
    >


        <div
            class="encabezado-flex"
        >


            <div
                class="titulo-seccion"
            >

                <h1>
                    Editar Servicio
                </h1>


                <p>

                    Modifica la información
                    del servicio seleccionado.

                </p>

            </div>


            <a
                href="servicios.php"
                class="btn btn-outline"
            >

                Volver a servicios

            </a>


        </div>



        <?php

        flash_mostrar();

        ?>



        <div
            class="servicio-info"
        >


            <span>
                Servicio seleccionado
            </span>


            <strong>

                <?= e(
                    $servicio[
                        'nombre_servicio'
                    ]
                ); ?>

            </strong>


            <div
                class="ayuda"
            >

                ID del servicio:

                #<?= (int)
                    $servicio[
                        'id_servicio'
                    ];
                ?>

            </div>


        </div>



        <section
            class="form-card"
        >


            <form
                method="POST"
            >


                <?= csrf_campo(); ?>


                <input
                    type="hidden"
                    name="id_servicio"
                    value="<?= (int)
                        $servicio[
                            'id_servicio'
                        ];
                    ?>"
                >



                <label
                    for="nombre"
                >
                    Nombre del servicio
                </label>


                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    maxlength="100"
                    value="<?= e(
                        $servicio[
                            'nombre_servicio'
                        ]
                    ); ?>"
                    required
                >


                <div
                    class="ayuda"
                >
                    Máximo 100 caracteres.
                </div>



                <label
                    for="descripcion"
                >
                    Descripción
                </label>


                <textarea
                    id="descripcion"
                    name="descripcion"
                    maxlength="500"
                    placeholder="Describe brevemente el servicio"
                ><?= e(
                    $servicio[
                        'descripcion'
                    ]
                ); ?></textarea>


                <div
                    class="ayuda"
                >
                    Máximo 500 caracteres.
                </div>



                <div
                    class="form-grid"
                >


                    <div>


                        <label
                            for="duracion"
                        >
                            Duración
                        </label>


                        <input
                            type="number"
                            id="duracion"
                            name="duracion"
                            min="1"
                            max="600"
                            value="<?= (int)
                                $servicio[
                                    'duracion'
                                ];
                            ?>"
                            required
                        >


                        <div
                            class="ayuda"
                        >
                            Duración en minutos.
                        </div>


                    </div>



                    <div>


                        <label
                            for="precio"
                        >
                            Precio (₡)
                        </label>


                        <input
                            type="number"
                            id="precio"
                            name="precio"
                            min="0"
                            step="0.01"
                            value="<?= e(
                                $servicio[
                                    'precio'
                                ]
                            ); ?>"
                        >


                        <div
                            class="ayuda"
                        >
                            Precio del servicio
                            en colones.
                        </div>


                    </div>


                </div>



                <label
                    for="id_negocio"
                >
                    Negocio
                </label>


                <select
                    id="id_negocio"
                    name="id_negocio"
                >


                    <option
                        value=""
                    >
                        Sin asignar
                    </option>


                    <?php foreach (
                        $negocios
                        as $negocio
                    ): ?>


                        <option

                            value="<?= (int)
                                $negocio[
                                    'id_negocio'
                                ];
                            ?>"

                            <?= (
                                (int)
                                $servicio[
                                    'id_negocio'
                                ]
                                ===
                                (int)
                                $negocio[
                                    'id_negocio'
                                ]
                            )
                                ? 'selected'
                                : '';
                            ?>

                        >

                            <?= e(
                                $negocio[
                                    'nombre'
                                ]
                            ); ?>

                        </option>


                    <?php endforeach; ?>


                </select>



                <div
                    class="acciones-form"
                >


                    <button
                        type="submit"
                        class="btn btn-primary"
                    >

                        Guardar cambios

                    </button>


                    <a
                        href="servicios.php"
                        class="btn btn-outline"
                    >

                        Cancelar

                    </a>


                </div>


            </form>


        </section>


    </div>


</main>


</body>

</html>