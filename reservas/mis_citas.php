<?php

require_once __DIR__ . '/../includes/seguridad.php';

requerir_rol(
    'cliente',
    '../iniciar_sesion.php'
);

require_once __DIR__ . '/../conexion.php';


/*
|--------------------------------------------------------------------------
| Datos recibidos desde otras pantallas
|--------------------------------------------------------------------------
*/

$servicioPreseleccionado =
    isset($_GET['servicio'])
        ? (int) $_GET['servicio']
        : 0;

$profesionalPreseleccionado =
    isset($_GET['profesional'])
        ? (int) $_GET['profesional']
        : 0;

$horarioPreseleccionado =
    isset($_GET['horario'])
        ? (int) $_GET['horario']
        : 0;


/*
|--------------------------------------------------------------------------
| Consultar servicios reales
|--------------------------------------------------------------------------
*/

$servicios = [];

$resultadoServicios =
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
            ON n.id_negocio = s.id_negocio
        ORDER BY
            n.nombre ASC,
            s.nombre_servicio ASC"
    );


while (
    $fila =
    $resultadoServicios->fetch_assoc()
) {

    $servicios[] = $fila;
}


/*
|--------------------------------------------------------------------------
| Consultar profesionales reales
|--------------------------------------------------------------------------
*/

$profesionales = [];

$resultadoProfesionales =
    $conexion->query(
        "SELECT
            id_usuario,
            id_negocio,
            nombre
        FROM usuarios
        WHERE rol = 'profesional'
        ORDER BY nombre ASC"
    );


while (
    $fila =
    $resultadoProfesionales->fetch_assoc()
) {

    $profesionales[] = $fila;
}


$token = csrf_token();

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
        Reservar cita - FilaCeroCR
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


        .reserva-card {
            max-width:
                850px;

            margin:
                0 auto;
        }


        .horarios-grid {

            display: grid;

            grid-template-columns:
                repeat(
                    auto-fit,
                    minmax(
                        150px,
                        1fr
                    )
                );

            gap:
                12px;

            margin-top:
                15px;
        }


        .horario-btn {

            background:
                white;

            border:
                2px solid #198754;

            color:
                #198754;

            border-radius:
                10px;

            padding:
                14px;

            cursor:
                pointer;

            transition:
                .2s ease;

            width:
                100%;
        }


        .horario-btn:hover {

            background:
                #f1fff6;

            transform:
                translateY(-2px);
        }


        .horario-btn.seleccionado {

            background:
                #198754;

            color:
                white;
        }


        .horario-fecha {

            display:
                block;

            font-size:
                .82rem;

            margin-bottom:
                4px;
        }


        .horario-hora {

            display:
                block;

            font-size:
                1.15rem;

            font-weight:
                700;
        }


        .resumen-seleccion {

            background:
                #f8f9fa;

            border-radius:
                10px;

            padding:
                18px;

            margin-top:
                20px;
        }


        .confirmacion {

            display:
                none;

            max-width:
                700px;

            margin:
                35px auto;

            text-align:
                center;
        }


        .confirmacion.activa {
            display:
                block;
        }


        .icono-confirmacion {

            width:
                70px;

            height:
                70px;

            margin:
                0 auto 20px;

            display:
                flex;

            align-items:
                center;

            justify-content:
                center;

            border-radius:
                50%;

            background:
                #d1e7dd;

            color:
                #0f5132;

            font-size:
                35px;
        }


        .oculto {
            display:
                none !important;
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
            href="../cliente/cliente.php"
        >

            <b>0</b>FilaCeroCR

        </a>


        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#menuCliente"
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
                        href="../cliente/cliente.php"
                    >
                        Inicio
                    </a>

                </li>


                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="../cliente/negocios.php"
                    >
                        Negocios
                    </a>

                </li>


                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="../cliente/horarios.php"
                    >
                        Horarios
                    </a>

                </li>


                <li class="nav-item">

                    <a
                        class="nav-link active"
                        href="reservar.php"
                    >
                        Reservar
                    </a>

                </li>


                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="mis_citas.php"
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
            Nueva reservación
        </span>


        <h1
            class="fw-bold mb-2"
        >
            Reserva tu cita
        </h1>


        <p
            class="text-secondary mb-0"
        >

            Hola,
            <?= e($nombreCliente); ?>.
            Selecciona el servicio,
            profesional y horario
            que prefieras.

        </p>


    </section>



    <section
        id="zonaReserva"
        class="card shadow-sm reserva-card"
    >

        <div
            class="card-body p-4"
        >


            <form
                id="formReserva"
            >


                <div
                    class="mb-3"
                >


                    <label
                        for="servicio"
                        class="form-label fw-bold"
                    >
                        Servicio
                    </label>


                    <select
                        id="servicio"
                        name="id_servicio"
                        class="form-select"
                        required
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

                                data-negocio="<?= (int)
                                    (
                                        $servicio[
                                            'id_negocio'
                                        ]
                                        ?? 0
                                    );
                                ?>"

                                data-nombre="<?= e(
                                    $servicio[
                                        'nombre_servicio'
                                    ]
                                ); ?>"

                                data-duracion="<?= (int)
                                    $servicio[
                                        'duracion'
                                    ];
                                ?>"

                                data-precio="<?= (float)
                                    $servicio[
                                        'precio'
                                    ];
                                ?>"

                                <?= $servicioPreseleccionado ===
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

                                -
                                <?= (int)
                                    $servicio[
                                        'duracion'
                                    ];
                                ?>
                                min

                                -
                                ₡<?= number_format(
                                    (float)
                                    $servicio[
                                        'precio'
                                    ],
                                    0,
                                    ',',
                                    '.'
                                ); ?>

                            </option>


                        <?php endforeach; ?>


                    </select>


                </div>



                <div
                    class="mb-3"
                >


                    <label
                        for="profesional"
                        class="form-label fw-bold"
                    >
                        Profesional
                    </label>


                    <select
                        id="profesional"
                        name="id_profesional"
                        class="form-select"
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

                                data-negocio="<?= (int)
                                    (
                                        $profesional[
                                            'id_negocio'
                                        ]
                                        ?? 0
                                    );
                                ?>"

                                <?= $profesionalPreseleccionado ===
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



                <div
                    class="d-grid d-md-block mb-3"
                >


                    <button
                        type="button"
                        id="buscarHorarios"
                        class="btn btn-outline-primary"
                    >

                        Buscar horarios disponibles

                    </button>


                </div>



                <div
                    id="mensajeHorarios"
                ></div>



                <div
                    id="horarios"
                    class="horarios-grid"
                ></div>



                <input
                    type="hidden"
                    id="idHorario"
                    name="id_horario"
                >



                <div
                    id="resumenSeleccion"
                    class="resumen-seleccion oculto"
                >


                    <h2
                        class="h6 fw-bold mb-2"
                    >
                        Horario seleccionado
                    </h2>


                    <div
                        id="textoResumen"
                        class="text-secondary"
                    ></div>


                </div>



                <div
                    class="mt-4"
                >


                    <label
                        for="nota"
                        class="form-label fw-bold"
                    >
                        Nota para el negocio
                    </label>


                    <textarea
                        id="nota"
                        name="nota"
                        class="form-control"
                        maxlength="255"
                        rows="3"
                        placeholder="Opcional"
                    ></textarea>


                    <div
                        class="form-text"
                    >
                        Máximo 255 caracteres.
                    </div>


                </div>



                <div
                    id="mensajeReserva"
                    class="mt-3"
                ></div>



                <div
                    class="d-grid mt-4"
                >


                    <button
                        type="submit"
                        id="confirmarReserva"
                        class="btn btn-primary btn-lg"
                        disabled
                    >

                        Confirmar reservación

                    </button>


                </div>


            </form>


        </div>

    </section>



    <section
        id="confirmacion"
        class="card shadow-sm confirmacion"
    >


        <div
            class="card-body p-5"
        >


            <div
                class="icono-confirmacion"
            >
                ✓
            </div>


            <h2
                class="fw-bold"
            >
                ¡Cita reservada!
            </h2>


            <p
                class="text-secondary"
            >

                Tu reservación fue registrada
                correctamente.

            </p>


            <div
                id="datosConfirmacion"
                class="alert alert-success text-start"
            ></div>


            <div
                class="d-flex flex-wrap justify-content-center gap-2"
            >


                <a
                    href="mis_citas.php"
                    class="btn btn-primary"
                >
                    Ver mis citas
                </a>


                <a
                    href="reservar.php"
                    class="btn btn-outline-primary"
                >
                    Hacer otra reservación
                </a>


            </div>


        </div>


    </section>


</main>



<script>

const tokenCSRF =
    <?= json_encode($token); ?>;

const horarioInicial =
    <?= (int) $horarioPreseleccionado; ?>;


const servicio =
    document.getElementById(
        'servicio'
    );


const profesional =
    document.getElementById(
        'profesional'
    );


const buscarHorarios =
    document.getElementById(
        'buscarHorarios'
    );


const contenedorHorarios =
    document.getElementById(
        'horarios'
    );


const mensajeHorarios =
    document.getElementById(
        'mensajeHorarios'
    );


const idHorario =
    document.getElementById(
        'idHorario'
    );


const resumenSeleccion =
    document.getElementById(
        'resumenSeleccion'
    );


const textoResumen =
    document.getElementById(
        'textoResumen'
    );


const confirmarReserva =
    document.getElementById(
        'confirmarReserva'
    );


const formReserva =
    document.getElementById(
        'formReserva'
    );


const mensajeReserva =
    document.getElementById(
        'mensajeReserva'
    );


/*
|--------------------------------------------------------------------------
| Filtrar profesionales según negocio
|--------------------------------------------------------------------------
*/

function filtrarProfesionales() {

    const opcionServicio =
        servicio.options[
            servicio.selectedIndex
        ];


    const negocioServicio =
        parseInt(
            opcionServicio
                ?.dataset
                ?.negocio
            || 0
        );


    let seleccionadoValido =
        false;


    Array.from(
        profesional.options
    ).forEach(
        function (opcion) {

            if (
                opcion.value === ''
            ) {

                opcion.hidden = false;

                return;
            }


            const negocioProfesional =
                parseInt(
                    opcion.dataset.negocio
                    || 0
                );


            const mostrar =
                negocioServicio === 0
                ||
                negocioProfesional === 0
                ||
                negocioProfesional ===
                    negocioServicio;


            opcion.hidden =
                !mostrar;


            if (
                mostrar &&
                opcion.selected
            ) {

                seleccionadoValido =
                    true;
            }
        }
    );


    if (
        profesional.value !== ''
        &&
        !seleccionadoValido
    ) {

        profesional.value = '';
    }


    limpiarHorarios();
}



/*
|--------------------------------------------------------------------------
| Limpiar selección de horario
|--------------------------------------------------------------------------
*/

function limpiarHorarios() {

    contenedorHorarios.innerHTML =
        '';

    mensajeHorarios.innerHTML =
        '';

    idHorario.value =
        '';

    confirmarReserva.disabled =
        true;

    resumenSeleccion.classList.add(
        'oculto'
    );

}



/*
|--------------------------------------------------------------------------
| Consultar horarios disponibles
|--------------------------------------------------------------------------
*/

async function cargarHorarios() {

    limpiarHorarios();


    const idServicio =
        parseInt(
            servicio.value
            || 0
        );


    const idProfesional =
        parseInt(
            profesional.value
            || 0
        );


    if (
        idServicio <= 0 ||
        idProfesional <= 0
    ) {

        mensajeHorarios.innerHTML =
            `
            <div class="alert alert-warning">
                Selecciona un servicio
                y un profesional.
            </div>
            `;

        return;
    }


    buscarHorarios.disabled =
        true;

    buscarHorarios.textContent =
        'Consultando...';


    try {

        const respuesta =
            await fetch(
                'horarios_disponibles.php'
                + '?servicio='
                + encodeURIComponent(
                    idServicio
                )
                + '&profesional='
                + encodeURIComponent(
                    idProfesional
                )
            );


        const datos =
            await respuesta.json();


        if (
            !datos.estado
        ) {

            throw new Error(
                datos.mensaje
                ||
                'No fue posible consultar los horarios.'
            );
        }


        if (
            datos.horarios.length === 0
        ) {

            mensajeHorarios.innerHTML =
                `
                <div class="alert alert-info">
                    ${escapeHtml(
                        datos.mensaje
                    )}
                </div>
                `;

            return;
        }


        mensajeHorarios.innerHTML =
            `
            <div class="alert alert-success">
                Selecciona uno de los
                horarios disponibles.
            </div>
            `;


        datos.horarios.forEach(
            function (horario) {

                const boton =
                    document.createElement(
                        'button'
                    );


                boton.type =
                    'button';


                boton.className =
                    'horario-btn';


                boton.dataset.id =
                    horario.id_horario;


                boton.dataset.fecha =
                    horario.fecha;


                boton.dataset.hora =
                    horario.hora;


                boton.innerHTML =
                    `
                    <span class="horario-fecha">
                        ${formatearFecha(
                            horario.fecha
                        )}
                    </span>

                    <span class="horario-hora">
                        ${horario.hora.substring(
                            0,
                            5
                        )}
                    </span>
                    `;


                boton.addEventListener(
                    'click',
                    function () {

                        seleccionarHorario(
                            boton
                        );
                    }
                );


                contenedorHorarios.appendChild(
                    boton
                );


                if (
                    horarioInicial > 0 &&
                    parseInt(
                        horario.id_horario
                    ) === horarioInicial
                ) {

                    seleccionarHorario(
                        boton
                    );
                }

            }
        );


    } catch (error) {

        mensajeHorarios.innerHTML =
            `
            <div class="alert alert-danger">
                ${escapeHtml(
                    error.message
                )}
            </div>
            `;


    } finally {

        buscarHorarios.disabled =
            false;

        buscarHorarios.textContent =
            'Buscar horarios disponibles';
    }
}



/*
|--------------------------------------------------------------------------
| Seleccionar horario
|--------------------------------------------------------------------------
*/

function seleccionarHorario(
    boton
) {

    document
        .querySelectorAll(
            '.horario-btn'
        )
        .forEach(
            function (item) {

                item.classList.remove(
                    'seleccionado'
                );
            }
        );


    boton.classList.add(
        'seleccionado'
    );


    idHorario.value =
        boton.dataset.id;


    confirmarReserva.disabled =
        false;


    resumenSeleccion.classList.remove(
        'oculto'
    );


    const opcionServicio =
        servicio.options[
            servicio.selectedIndex
        ];


    const opcionProfesional =
        profesional.options[
            profesional.selectedIndex
        ];


    textoResumen.innerHTML =
        `
        <strong>Servicio:</strong>
        ${escapeHtml(
            opcionServicio.dataset.nombre
            ||
            opcionServicio.text
        )}

        <br>

        <strong>Profesional:</strong>
        ${escapeHtml(
            opcionProfesional.text
        )}

        <br>

        <strong>Fecha:</strong>
        ${formatearFecha(
            boton.dataset.fecha
        )}

        <br>

        <strong>Hora:</strong>
        ${escapeHtml(
            boton.dataset.hora.substring(
                0,
                5
            )
        )}
        `;

}



/*
|--------------------------------------------------------------------------
| Enviar reserva
|--------------------------------------------------------------------------
*/

formReserva.addEventListener(
    'submit',
    async function (evento) {

        evento.preventDefault();


        if (
            parseInt(
                idHorario.value
                || 0
            ) <= 0
        ) {

            mensajeReserva.innerHTML =
                `
                <div class="alert alert-warning">
                    Debes seleccionar
                    un horario.
                </div>
                `;

            return;
        }


        confirmarReserva.disabled =
            true;

        confirmarReserva.textContent =
            'Reservando...';


        const datosFormulario =
            new FormData(
                formReserva
            );


        datosFormulario.append(
            'csrf_token',
            tokenCSRF
        );


        try {

            const respuesta =
                await fetch(
                    'crear_cita.php',
                    {
                        method:
                            'POST',

                        body:
                            datosFormulario
                    }
                );


            const datos =
                await respuesta.json();


            if (
                !datos.estado
            ) {

                throw new Error(
                    datos.mensaje
                    ||
                    'No fue posible registrar la cita.'
                );
            }


            document
                .getElementById(
                    'zonaReserva'
                )
                .classList.add(
                    'oculto'
                );


            const confirmacion =
                document.getElementById(
                    'confirmacion'
                );


            confirmacion.classList.add(
                'activa'
            );


            document
                .getElementById(
                    'datosConfirmacion'
                )
                .innerHTML =
                    `
                    <strong>Servicio:</strong>
                    ${escapeHtml(
                        datos.servicio
                        || ''
                    )}

                    <br>

                    <strong>Profesional:</strong>
                    ${escapeHtml(
                        datos.profesional
                        || ''
                    )}

                    <br>

                    <strong>Fecha:</strong>
                    ${escapeHtml(
                        datos.fecha
                        || ''
                    )}

                    <br>

                    <strong>Hora:</strong>
                    ${escapeHtml(
                        datos.hora
                        || ''
                    )}

                    <br>

                    <strong>Estado:</strong>
                    ${escapeHtml(
                        datos.estado_cita
                        ||
                        'Pendiente'
                    )}
                    `;


            window.scrollTo(
                {
                    top:
                        0,

                    behavior:
                        'smooth'
                }
            );


        } catch (error) {

            mensajeReserva.innerHTML =
                `
                <div class="alert alert-danger">
                    ${escapeHtml(
                        error.message
                    )}
                </div>
                `;


            confirmarReserva.disabled =
                false;


        } finally {

            confirmarReserva.textContent =
                'Confirmar reservación';
        }

    }
);



/*
|--------------------------------------------------------------------------
| Eventos
|--------------------------------------------------------------------------
*/

servicio.addEventListener(
    'change',
    filtrarProfesionales
);


profesional.addEventListener(
    'change',
    limpiarHorarios
);


buscarHorarios.addEventListener(
    'click',
    cargarHorarios
);



/*
|--------------------------------------------------------------------------
| Funciones auxiliares
|--------------------------------------------------------------------------
*/

function formatearFecha(
    fecha
) {

    const partes =
        fecha.split(
            '-'
        );


    if (
        partes.length !== 3
    ) {

        return fecha;
    }


    return (
        partes[2]
        + '/'
        + partes[1]
        + '/'
        + partes[0]
    );
}


function escapeHtml(
    texto
) {

    const div =
        document.createElement(
            'div'
        );


    div.textContent =
        texto ?? '';


    return div.innerHTML;
}



/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

filtrarProfesionales();


if (
    servicio.value !== ''
    &&
    profesional.value !== ''
) {

    cargarHorarios();
}

</script>



<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>