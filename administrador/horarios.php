<?php

require_once __DIR__ . '/../includes/seguridad.php';
requerir_rol('administrador', '../iniciar_sesion.php');

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../includes/validaciones_admin.php';

date_default_timezone_set('America/Costa_Rica');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_validar();

    $accion = $_POST['accion'] ?? '';


    if ($accion === 'agregar_individual') {

        $id_profesional =
            (int) ($_POST['id_profesional'] ?? 0);

        $fecha =
            trim($_POST['fecha'] ?? '');

        $hora =
            trim($_POST['hora'] ?? '');

        $errores = [];


        $stmt = $conexion->prepare(
            "SELECT id_usuario
             FROM usuarios
             WHERE id_usuario = ?
             AND rol = 'profesional'"
        );

        $stmt->bind_param(
            "i",
            $id_profesional
        );

        $stmt->execute();


        if (
            !$stmt
                ->get_result()
                ->fetch_assoc()
        ) {

            $errores[] =
                "Seleccione un profesional válido.";
        }


        if (!es_fecha_valida($fecha)) {

            $errores[] =
                "La fecha seleccionada no es válida.";

        } elseif (
            $fecha < date('Y-m-d')
        ) {

            $errores[] =
                "No se pueden crear horarios en fechas pasadas.";
        }


        if (!es_hora_valida($hora)) {

            $errores[] =
                "La hora seleccionada no es válida.";
        }


        if (
            es_fecha_valida($fecha) &&
            es_hora_valida($hora)
        ) {

            $fechaHora =
                strtotime(
                    $fecha .
                    ' ' .
                    $hora
                );


            if (
                $fechaHora !== false &&
                $fechaHora <= time()
            ) {

                $errores[] =
                    "El horario debe ser una fecha y hora futura.";
            }
        }


        if ($errores) {

            foreach ($errores as $mensaje) {

                flash(
                    'error',
                    $mensaje
                );
            }

        } else {

            try {

                $horaSql =
                    $hora . ':00';


                $stmt = $conexion->prepare(
                    "INSERT INTO horarios (
                        id_profesional,
                        fecha,
                        hora,
                        disponible
                    )
                    VALUES (?, ?, ?, 1)"
                );


                $stmt->bind_param(
                    "iss",
                    $id_profesional,
                    $fecha,
                    $horaSql
                );


                $stmt->execute();


                flash(
                    'exito',
                    'Horario agregado correctamente.'
                );


            } catch (mysqli_sql_exception $ex) {

                if (
                    (int) $ex->getCode() === 1062
                ) {

                    flash(
                        'error',
                        'Ese profesional ya tiene registrado ese mismo horario.'
                    );

                } else {

                    error_log(
                        'FilaCeroCR - agregar horario: ' .
                        $ex->getMessage()
                    );


                    flash(
                        'error',
                        'No se pudo agregar el horario.'
                    );
                }
            }
        }
    }


    if ($accion === 'agregar_recurrente') {

        $id_profesional =
            (int) ($_POST['id_profesional'] ?? 0);

        $fecha_inicio =
            trim($_POST['fecha_inicio'] ?? '');

        $fecha_fin =
            trim($_POST['fecha_fin'] ?? '');

        $hora_inicio =
            trim($_POST['hora_inicio'] ?? '');

        $hora_fin =
            trim($_POST['hora_fin'] ?? '');

        $intervalo =
            (int) ($_POST['intervalo'] ?? 0);

        $dias =
            $_POST['dias'] ?? [];

        $dias =
            array_map(
                'intval',
                (array) $dias
            );

        $dias =
            array_values(
                array_unique(
                    array_filter(
                        $dias,
                        function ($dia) {

                            return
                                $dia >= 1 &&
                                $dia <= 7;
                        }
                    )
                )
            );


        $errores = [];


        $stmt = $conexion->prepare(
            "SELECT id_usuario
             FROM usuarios
             WHERE id_usuario = ?
             AND rol = 'profesional'"
        );

        $stmt->bind_param(
            "i",
            $id_profesional
        );

        $stmt->execute();


        if (
            !$stmt
                ->get_result()
                ->fetch_assoc()
        ) {

            $errores[] =
                "Seleccione un profesional válido.";
        }


        if (
            !es_fecha_valida(
                $fecha_inicio
            )
        ) {

            $errores[] =
                "La fecha inicial no es válida.";
        }


        if (
            !es_fecha_valida(
                $fecha_fin
            )
        ) {

            $errores[] =
                "La fecha final no es válida.";
        }


        if (
            es_fecha_valida(
                $fecha_inicio
            ) &&
            $fecha_inicio <
            date('Y-m-d')
        ) {

            $errores[] =
                "La fecha inicial no puede estar en el pasado.";
        }


        if (
            es_fecha_valida(
                $fecha_inicio
            ) &&
            es_fecha_valida(
                $fecha_fin
            ) &&
            $fecha_fin <
            $fecha_inicio
        ) {

            $errores[] =
                "La fecha final debe ser igual o posterior a la fecha inicial.";
        }


        if (
            es_fecha_valida(
                $fecha_inicio
            ) &&
            es_fecha_valida(
                $fecha_fin
            )
        ) {

            $inicioRango =
                new DateTime(
                    $fecha_inicio
                );

            $finRango =
                new DateTime(
                    $fecha_fin
                );

            $diferencia =
                $inicioRango
                    ->diff(
                        $finRango
                    )
                    ->days;


            if ($diferencia > 90) {

                $errores[] =
                    "El rango máximo permitido es de 90 días.";
            }
        }


        if (!es_hora_valida($hora_inicio)) {

            $errores[] =
                "La hora inicial no es válida.";
        }


        if (!es_hora_valida($hora_fin)) {

            $errores[] =
                "La hora final no es válida.";
        }


        if (
            es_hora_valida(
                $hora_inicio
            ) &&
            es_hora_valida(
                $hora_fin
            ) &&
            $hora_fin <
            $hora_inicio
        ) {

            $errores[] =
                "La hora final debe ser posterior a la hora inicial.";
        }


        if (
            $intervalo < 15 ||
            $intervalo > 240
        ) {

            $errores[] =
                "El intervalo debe estar entre 15 y 240 minutos.";
        }


        if (count($dias) === 0) {

            $errores[] =
                "Seleccione al menos un día de la semana.";
        }


        if ($errores) {

            foreach ($errores as $mensaje) {

                flash(
                    'error',
                    $mensaje
                );
            }

        } else {

            $creados = 0;
            $duplicados = 0;
            $pasados = 0;


            try {

                $conexion
                    ->begin_transaction();


                $insertar =
                    $conexion->prepare(
                        "INSERT INTO horarios (
                            id_profesional,
                            fecha,
                            hora,
                            disponible
                        )
                        VALUES (?, ?, ?, 1)"
                    );


                $fechaActual =
                    new DateTimeImmutable(
                        $fecha_inicio
                    );


                $fechaFinal =
                    new DateTimeImmutable(
                        $fecha_fin
                    );


                while (
                    $fechaActual <=
                    $fechaFinal
                ) {

                    $numeroDia =
                        (int)
                        $fechaActual
                            ->format('N');


                    if (
                        in_array(
                            $numeroDia,
                            $dias,
                            true
                        )
                    ) {

                        $horaActual =
                            strtotime(
                                $hora_inicio
                            );


                        $horaLimite =
                            strtotime(
                                $hora_fin
                            );


                        while (
                            $horaActual <=
                            $horaLimite
                        ) {

                            $horaTexto =
                                date(
                                    'H:i:s',
                                    $horaActual
                                );


                            $fechaTexto =
                                $fechaActual
                                    ->format(
                                        'Y-m-d'
                                    );


                            $fechaHoraCompleta =
                                strtotime(
                                    $fechaTexto .
                                    ' ' .
                                    $horaTexto
                                );


                            if (
                                $fechaHoraCompleta <=
                                time()
                            ) {

                                $pasados++;

                            } else {

                                try {

                                    $insertar
                                        ->bind_param(
                                            "iss",
                                            $id_profesional,
                                            $fechaTexto,
                                            $horaTexto
                                        );


                                    $insertar
                                        ->execute();


                                    $creados++;


                                } catch (
                                    mysqli_sql_exception
                                    $ex
                                ) {

                                    if (
                                        (int)
                                        $ex->getCode()
                                        === 1062
                                    ) {

                                        $duplicados++;

                                    } else {

                                        throw $ex;
                                    }
                                }
                            }


                            $horaActual =
                                strtotime(
                                    '+' .
                                    $intervalo .
                                    ' minutes',
                                    $horaActual
                                );
                        }
                    }


                    $fechaActual =
                        $fechaActual
                            ->modify(
                                '+1 day'
                            );
                }


                $conexion->commit();


                $mensaje =
                    'Se crearon ' .
                    $creados .
                    ' horarios correctamente.';


                if ($duplicados > 0) {

                    $mensaje .=
                        ' Se omitieron ' .
                        $duplicados .
                        ' horarios duplicados.';
                }


                if ($pasados > 0) {

                    $mensaje .=
                        ' Se omitieron ' .
                        $pasados .
                        ' horarios que ya habían pasado.';
                }


                if ($creados > 0) {

                    flash(
                        'exito',
                        $mensaje
                    );

                } else {

                    flash(
                        'error',
                        $mensaje
                    );
                }


            } catch (
                mysqli_sql_exception
                $ex
            ) {

                $conexion
                    ->rollback();


                error_log(
                    'FilaCeroCR - horarios recurrentes: ' .
                    $ex->getMessage()
                );


                flash(
                    'error',
                    'No fue posible crear los horarios recurrentes.'
                );
            }
        }
    }


    if ($accion === 'cambiar') {

        $id =
            (int) ($_POST['id_horario'] ?? 0);


        if ($id > 0) {

            $stmt =
                $conexion->prepare(
                    "UPDATE horarios
                     SET disponible =
                         NOT disponible
                     WHERE id_horario = ?"
                );


            $stmt->bind_param(
                "i",
                $id
            );


            $stmt->execute();


            flash(
                'exito',
                'Disponibilidad actualizada.'
            );
        }
    }


    if ($accion === 'eliminar') {

        $id =
            (int) ($_POST['id_horario'] ?? 0);


        if ($id > 0) {

            try {

                $stmt =
                    $conexion->prepare(
                        "DELETE FROM horarios
                         WHERE id_horario = ?"
                    );


                $stmt->bind_param(
                    "i",
                    $id
                );


                $stmt->execute();


                flash(
                    'exito',
                    'Horario eliminado.'
                );


            } catch (
                mysqli_sql_exception
                $ex
            ) {

                error_log(
                    'FilaCeroCR - eliminar horario: ' .
                    $ex->getMessage()
                );


                flash(
                    'error',
                    'No fue posible eliminar el horario.'
                );
            }
        }
    }


    header(
        "Location: horarios.php"
    );

    exit;
}


$profesionales =
    $conexion->query(
        "SELECT
            id_usuario,
            nombre
         FROM usuarios
         WHERE rol = 'profesional'
         ORDER BY nombre ASC"
    )
    ->fetch_all(
        MYSQLI_ASSOC
    );


$horarios =
    $conexion->query(
        "SELECT
            h.id_horario,
            u.nombre AS profesional,
            h.fecha,
            h.hora,
            h.disponible
         FROM horarios h
         INNER JOIN usuarios u
            ON h.id_profesional =
               u.id_usuario
         ORDER BY
            h.fecha ASC,
            h.hora ASC,
            u.nombre ASC"
    );

?>
<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Gestión de Horarios - FilaCeroCR
    </title>

    <link rel="stylesheet"
          href="../css/estilos_generales.css">


    <style>

        .opciones-horario {
            display: grid;
            grid-template-columns:
                repeat(2, 1fr);
            gap: 25px;
            margin-bottom: 35px;
        }

        .dias-semana {
            display: grid;
            grid-template-columns:
                repeat(4, 1fr);
            gap: 10px;
            margin: 10px 0 20px;
        }

        .dia-opcion {
            display: flex;
            align-items: center;
            gap: 7px;
            padding: 9px;
            border: 1px solid #ddd;
            border-radius: 6px;
            background: #fafafa;
        }

        .dia-opcion input {
            width: auto;
            margin: 0;
        }

        .fila-doble {
            display: grid;
            grid-template-columns:
                repeat(2, 1fr);
            gap: 15px;
        }

        .nota-ayuda {
            color: #666;
            font-size: 13px;
            margin-top: -5px;
            margin-bottom: 15px;
        }

        @media (
            max-width: 800px
        ) {

            .opciones-horario {
                grid-template-columns:
                    1fr;
            }

            .dias-semana {
                grid-template-columns:
                    repeat(2, 1fr);
            }

            .fila-doble {
                grid-template-columns:
                    1fr;
            }
        }

    </style>

</head>

<body>


<?php
include __DIR__ .
    '/../includes/nav_admin.php';
?>


<div class="contenedor">


    <div class="encabezado-flex">

        <div class="titulo-seccion">

            <h1>
                Gestión de Horarios
            </h1>

            <p>
                Administra horarios individuales
                o crea disponibilidad recurrente
                para los profesionales.
            </p>

        </div>


        <a href="panel_admin.php"
           class="btn btn-outline">

            Volver al panel

        </a>

    </div>


    <?php flash_mostrar(); ?>


    <div class="opciones-horario">


        <div class="form-card">

            <h2>
                Agregar horario individual
            </h2>


            <form method="POST">

                <?= csrf_campo(); ?>


                <input
                    type="hidden"
                    name="accion"
                    value="agregar_individual"
                >


                <label>
                    Profesional
                </label>


                <select
                    name="id_profesional"
                    required
                >

                    <option value="">
                        Seleccione un profesional
                    </option>


                    <?php foreach (
                        $profesionales
                        as $profesional
                    ): ?>

                        <option
                            value="<?= (int) $profesional['id_usuario'] ?>"
                        >

                            <?= e($profesional['nombre']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>


                <label>
                    Fecha
                </label>


                <input
                    type="date"
                    name="fecha"
                    min="<?= date('Y-m-d') ?>"
                    required
                >


                <label>
                    Hora
                </label>


                <input
                    type="time"
                    name="hora"
                    required
                >


                <button
                    type="submit"
                    class="btn btn-primary"
                >

                    Agregar horario

                </button>

            </form>

        </div>



        <div class="form-card">

            <h2>
                Crear horarios recurrentes
            </h2>


            <p class="nota-ayuda">

                Permite generar varios horarios
                automáticamente según los días
                seleccionados.

            </p>


            <form method="POST">

                <?= csrf_campo(); ?>


                <input
                    type="hidden"
                    name="accion"
                    value="agregar_recurrente"
                >


                <label>
                    Profesional
                </label>


                <select
                    name="id_profesional"
                    required
                >

                    <option value="">
                        Seleccione un profesional
                    </option>


                    <?php foreach (
                        $profesionales
                        as $profesional
                    ): ?>

                        <option
                            value="<?= (int) $profesional['id_usuario'] ?>"
                        >

                            <?= e($profesional['nombre']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>


                <div class="fila-doble">

                    <div>

                        <label>
                            Fecha inicial
                        </label>


                        <input
                            type="date"
                            name="fecha_inicio"
                            min="<?= date('Y-m-d') ?>"
                            required
                        >

                    </div>


                    <div>

                        <label>
                            Fecha final
                        </label>


                        <input
                            type="date"
                            name="fecha_fin"
                            min="<?= date('Y-m-d') ?>"
                            required
                        >

                    </div>

                </div>


                <label>
                    Días de la semana
                </label>


                <div class="dias-semana">

                    <label class="dia-opcion">

                        <input
                            type="checkbox"
                            name="dias[]"
                            value="1"
                        >

                        Lunes

                    </label>


                    <label class="dia-opcion">

                        <input
                            type="checkbox"
                            name="dias[]"
                            value="2"
                        >

                        Martes

                    </label>


                    <label class="dia-opcion">

                        <input
                            type="checkbox"
                            name="dias[]"
                            value="3"
                        >

                        Miércoles

                    </label>


                    <label class="dia-opcion">

                        <input
                            type="checkbox"
                            name="dias[]"
                            value="4"
                        >

                        Jueves

                    </label>


                    <label class="dia-opcion">

                        <input
                            type="checkbox"
                            name="dias[]"
                            value="5"
                        >

                        Viernes

                    </label>


                    <label class="dia-opcion">

                        <input
                            type="checkbox"
                            name="dias[]"
                            value="6"
                        >

                        Sábado

                    </label>


                    <label class="dia-opcion">

                        <input
                            type="checkbox"
                            name="dias[]"
                            value="7"
                        >

                        Domingo

                    </label>

                </div>


                <div class="fila-doble">

                    <div>

                        <label>
                            Hora inicial
                        </label>


                        <input
                            type="time"
                            name="hora_inicio"
                            required
                        >

                    </div>


                    <div>

                        <label>
                            Hora final
                        </label>


                        <input
                            type="time"
                            name="hora_fin"
                            required
                        >

                    </div>

                </div>


                <label>
                    Intervalo entre horarios
                </label>


                <select
                    name="intervalo"
                    required
                >

                    <option value="15">
                        Cada 15 minutos
                    </option>

                    <option value="30"
                            selected>
                        Cada 30 minutos
                    </option>

                    <option value="45">
                        Cada 45 minutos
                    </option>

                    <option value="60">
                        Cada 60 minutos
                    </option>

                    <option value="90">
                        Cada 90 minutos
                    </option>

                    <option value="120">
                        Cada 2 horas
                    </option>

                </select>


                <button
                    type="submit"
                    class="btn btn-primary"
                >

                    Crear horarios recurrentes

                </button>

            </form>

        </div>

    </div>



    <div class="titulo-seccion">

        <h2>
            Horarios registrados
        </h2>

        <p>
            Consulta y controla la disponibilidad
            de los horarios registrados.
        </p>

    </div>


    <div class="tabla-contenedor">

        <table>

            <tr>

                <th>ID</th>

                <th>Profesional</th>

                <th>Fecha</th>

                <th>Hora</th>

                <th>Disponibilidad</th>

                <th>Acciones</th>

            </tr>


            <?php if (
                $horarios->num_rows > 0
            ): ?>


                <?php while (
                    $row =
                    $horarios->fetch_assoc()
                ): ?>


                    <tr>

                        <td>
                            <?= (int) $row['id_horario'] ?>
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

                            <?php if (
                                (int)
                                $row['disponible']
                                === 1
                            ): ?>

                                <strong>
                                    Disponible
                                </strong>

                            <?php else: ?>

                                No disponible

                            <?php endif; ?>

                        </td>


                        <td>

                            <div class="acciones-tabla">


                                <form
                                    method="POST"
                                    class="form-inline"
                                >

                                    <?= csrf_campo(); ?>


                                    <input
                                        type="hidden"
                                        name="accion"
                                        value="cambiar"
                                    >


                                    <input
                                        type="hidden"
                                        name="id_horario"
                                        value="<?= (int) $row['id_horario'] ?>"
                                    >


                                    <button
                                        type="submit"
                                        class="btn btn-outline btn-small"
                                    >

                                        Cambiar disponibilidad

                                    </button>

                                </form>



                                <form
                                    method="POST"
                                    class="form-inline"
                                    onsubmit="return confirm('¿Desea eliminar este horario?');"
                                >

                                    <?= csrf_campo(); ?>


                                    <input
                                        type="hidden"
                                        name="accion"
                                        value="eliminar"
                                    >


                                    <input
                                        type="hidden"
                                        name="id_horario"
                                        value="<?= (int) $row['id_horario'] ?>"
                                    >


                                    <button
                                        type="submit"
                                        class="btn btn-danger btn-small"
                                    >

                                        Eliminar

                                    </button>

                                </form>


                            </div>

                        </td>

                    </tr>


                <?php endwhile; ?>


            <?php else: ?>


                <tr>

                    <td colspan="6">
                        No hay horarios registrados.
                    </td>

                </tr>


            <?php endif; ?>

        </table>

    </div>

</div>


</body>

</html>