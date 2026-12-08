<?php

require_once __DIR__ . '/../includes/seguridad.php';
requerir_rol('cliente', '../iniciar_sesion.php');

require_once __DIR__ . '/../conexion.php';

$servicios = [];

$consultaServicios = $conexion->query(
    "SELECT
        id_servicio,
        nombre_servicio,
        duracion,
        precio
    FROM servicios
    ORDER BY nombre_servicio"
);

while ($fila = $consultaServicios->fetch_assoc()) {
    $servicios[] = $fila;
}

$profesionales = [];

$consultaProfesionales = $conexion->query(
    "SELECT
        id_usuario,
        nombre
    FROM usuarios
    WHERE rol = 'profesional'
    ORDER BY nombre"
);

while ($fila = $consultaProfesionales->fetch_assoc()) {
    $profesionales[] = $fila;
}

$token = csrf_token();

?>
<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Reservar cita - FilaCeroCR</title>

    <link rel="stylesheet"
          href="../css/estilos_generales.css">

    <style>

        .reserva-card {
            max-width: 750px;
            margin: 40px auto;
        }

        .horarios-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(130px, 1fr));
            gap: 10px;
            margin-top: 15px;
            margin-bottom: 25px;
        }

        .horario-btn {
            padding: 12px;
            border: 1px solid #0d6efd;
            background-color: white;
            color: #0d6efd;
            border-radius: 6px;
            cursor: pointer;
        }

        .horario-btn:hover {
            background-color: #eef5ff;
        }

        .horario-btn.seleccionado {
            background-color: #0d6efd;
            color: white;
        }

        .info-horario {
            font-size: 13px;
            display: block;
            margin-top: 4px;
        }

        .mensaje-reserva {
            margin-top: 20px;
        }

        .oculto {
            display: none;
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

            <a href="../cliente/">
                Cliente
            </a>

            <a href="../cerrar_sesion.php">
                Cerrar sesión
            </a>

        </div>

    </nav>


    <main class="contenedor">

        <div class="titulo-seccion">

            <h1>Reservar una cita</h1>

            <p>
                Seleccione un servicio, un profesional
                y uno de los horarios disponibles.
            </p>

        </div>


        <section class="form-card reserva-card">

            <form id="formReserva">

                <label for="servicio">
                    Servicio
                </label>

                <select id="servicio"
                        name="id_servicio"
                        required>

                    <option value="">
                        Seleccione un servicio
                    </option>

                    <?php foreach ($servicios as $servicio): ?>

                        <option
                            value="<?= (int) $servicio['id_servicio'] ?>"
                        >
                            <?= e($servicio['nombre_servicio']) ?>
                            -
                            <?= (int) $servicio['duracion'] ?> min
                            -
                            ₡<?= number_format((float) $servicio['precio'], 0, ',', '.') ?>
                        </option>

                    <?php endforeach; ?>

                </select>


                <label for="profesional">
                    Profesional
                </label>

                <select id="profesional"
                        name="id_profesional"
                        required>

                    <option value="">
                        Seleccione un profesional
                    </option>

                    <?php foreach ($profesionales as $profesional): ?>

                        <option
                            value="<?= (int) $profesional['id_usuario'] ?>"
                        >
                            <?= e($profesional['nombre']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>


                <button
                    type="button"
                    id="buscarHorarios"
                    class="btn btn-outline"
                >
                    Buscar horarios disponibles
                </button>


                <div id="mensajeHorarios"
                     class="mensaje-reserva">
                </div>


                <div id="horarios"
                     class="horarios-grid">
                </div>


                <input
                    type="hidden"
                    id="idHorario"
                    name="id_horario"
                >


                <label for="nota">
                    Nota para el negocio
                </label>

                <textarea
                    id="nota"
                    name="nota"
                    maxlength="255"
                    rows="3"
                    placeholder="Opcional"
                ></textarea>


                <button
                    type="submit"
                    id="confirmarReserva"
                    class="btn btn-primary"
                    disabled
                >
                    Confirmar reserva
                </button>


                <div id="resultado"
                     class="mensaje-reserva">
                </div>

            </form>

        </section>

    </main>


    <script>

        const servicio =
            document.getElementById("servicio");

        const profesional =
            document.getElementById("profesional");

        const buscarHorarios =
            document.getElementById("buscarHorarios");

        const horarios =
            document.getElementById("horarios");

        const mensajeHorarios =
            document.getElementById("mensajeHorarios");

        const idHorario =
            document.getElementById("idHorario");

        const confirmarReserva =
            document.getElementById("confirmarReserva");

        const formReserva =
            document.getElementById("formReserva");

        const resultado =
            document.getElementById("resultado");


        buscarHorarios.addEventListener(
            "click",
            async function () {

                horarios.innerHTML = "";

                resultado.innerHTML = "";

                idHorario.value = "";

                confirmarReserva.disabled = true;


                const idServicio =
                    servicio.value;

                const idProfesional =
                    profesional.value;


                if (
                    idServicio === "" ||
                    idProfesional === ""
                ) {

                    mensajeHorarios.innerHTML =
                        '<div class="error">' +
                        'Seleccione un servicio y un profesional.' +
                        '</div>';

                    return;
                }


                mensajeHorarios.innerHTML =
                    "Consultando horarios...";


                try {

                    const respuesta =
                        await fetch(
                            "horarios_disponibles.php" +
                            "?servicio=" +
                            encodeURIComponent(idServicio) +
                            "&profesional=" +
                            encodeURIComponent(idProfesional)
                        );


                    const datos =
                        await respuesta.json();


                    if (!datos.estado) {

                        mensajeHorarios.innerHTML =
                            '<div class="error">' +
                            datos.mensaje +
                            '</div>';

                        return;
                    }


                    if (
                        datos.horarios.length === 0
                    ) {

                        mensajeHorarios.innerHTML =
                            '<div class="error">' +
                            datos.mensaje +
                            '</div>';

                        return;
                    }


                    mensajeHorarios.innerHTML =
                        '<div class="exito">' +
                        datos.mensaje +
                        '</div>';


                    datos.horarios.forEach(
                        function (horario) {

                            const boton =
                                document.createElement(
                                    "button"
                                );


                            boton.type = "button";

                            boton.className =
                                "horario-btn";


                            boton.innerHTML =
                                horario.fecha +
                                '<span class="info-horario">' +
                                horario.hora +
                                '</span>';


                            boton.addEventListener(
                                "click",
                                function () {

                                    document
                                        .querySelectorAll(
                                            ".horario-btn"
                                        )
                                        .forEach(
                                            function (elemento) {

                                                elemento.classList.remove(
                                                    "seleccionado"
                                                );

                                            }
                                        );


                                    boton.classList.add(
                                        "seleccionado"
                                    );


                                    idHorario.value =
                                        horario.id_horario;


                                    confirmarReserva.disabled =
                                        false;

                                }
                            );


                            horarios.appendChild(
                                boton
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


        formReserva.addEventListener(
            "submit",
            async function (evento) {

                evento.preventDefault();


                if (
                    idHorario.value === ""
                ) {

                    resultado.innerHTML =
                        '<div class="error">' +
                        'Debe seleccionar un horario.' +
                        '</div>';

                    return;
                }


                confirmarReserva.disabled =
                    true;


                resultado.innerHTML =
                    "Procesando reservación...";


                const datosFormulario =
                    new FormData();


                datosFormulario.append(
                    "csrf_token",
                    <?= json_encode($token) ?>
                );


                datosFormulario.append(
                    "id_servicio",
                    servicio.value
                );


                datosFormulario.append(
                    "id_profesional",
                    profesional.value
                );


                datosFormulario.append(
                    "id_horario",
                    idHorario.value
                );


                datosFormulario.append(
                    "nota",
                    document.getElementById(
                        "nota"
                    ).value
                );


                try {

                    const respuesta =
                        await fetch(
                            "crear_cita.php",
                            {
                                method: "POST",
                                body: datosFormulario
                            }
                        );


                    const datos =
                        await respuesta.json();


                    if (!datos.estado) {

                        resultado.innerHTML =
                            '<div class="error">' +
                            datos.mensaje +
                            '</div>';


                        confirmarReserva.disabled =
                            false;


                        return;
                    }


                    resultado.innerHTML =
                        '<div class="exito">' +
                        '<strong>' +
                        datos.mensaje +
                        '</strong><br><br>' +

                        'Servicio: ' +
                        datos.cita.servicio +
                        '<br>' +

                        'Profesional: ' +
                        datos.cita.profesional +
                        '<br>' +

                        'Fecha: ' +
                        datos.cita.fecha +
                        '<br>' +

                        'Hora: ' +
                        datos.cita.hora +
                        '<br>' +

                        'Estado: ' +
                        datos.cita.estado +

                        '</div>';


                    horarios.innerHTML = "";

                    mensajeHorarios.innerHTML = "";

                    idHorario.value = "";


                } catch (error) {

                    resultado.innerHTML =
                        '<div class="error">' +
                        'Ocurrió un error al crear la cita.' +
                        '</div>';


                    confirmarReserva.disabled =
                        false;

                }

            }
        );

    </script>

</body>

</html>