<?php

require_once __DIR__ . '/../includes/seguridad.php';
requerir_rol('administrador', '../iniciar_sesion.php');

require_once __DIR__ . '/../conexion.php';

$total_clientes = 0;
$total_servicios = 0;
$total_citas = 0;
$total_usuarios = 0;
$total_negocios = 0;
$total_horarios = 0;

try {

    $resultado = $conexion->query(
        "SELECT COUNT(*) AS total
         FROM clientes"
    );

    $total_clientes =
        (int) $resultado->fetch_assoc()['total'];


    $resultado = $conexion->query(
        "SELECT COUNT(*) AS total
         FROM servicios"
    );

    $total_servicios =
        (int) $resultado->fetch_assoc()['total'];


    $resultado = $conexion->query(
        "SELECT COUNT(*) AS total
         FROM citas"
    );

    $total_citas =
        (int) $resultado->fetch_assoc()['total'];


    $resultado = $conexion->query(
        "SELECT COUNT(*) AS total
         FROM usuarios"
    );

    $total_usuarios =
        (int) $resultado->fetch_assoc()['total'];


    $resultado = $conexion->query(
        "SELECT COUNT(*) AS total
         FROM negocios"
    );

    $total_negocios =
        (int) $resultado->fetch_assoc()['total'];


    $resultado = $conexion->query(
        "SELECT COUNT(*) AS total
         FROM horarios
         WHERE disponible = 1"
    );

    $total_horarios =
        (int) $resultado->fetch_assoc()['total'];

} catch (mysqli_sql_exception $ex) {

    error_log(
        'FilaCeroCR - panel administrador: ' .
        $ex->getMessage()
    );
}

?>
<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Panel Administrativo - FilaCeroCR
    </title>

    <link rel="stylesheet"
          href="../css/estilos_generales.css">

</head>

<body>

<?php
include __DIR__ . '/../includes/nav_admin.php';
?>

<main class="contenedor">

    <div class="titulo-seccion">

        <h1>
            Panel Administrativo
        </h1>

        <p>
            Bienvenido,
            <?= e($_SESSION['nombre'] ?? 'Administrador') ?>.
            Administra FilaCeroCR desde un solo lugar.
        </p>

    </div>


    <?php flash_mostrar(); ?>


    <div class="tarjetas">

        <div class="tarjeta">

            <h3>
                Clientes
            </h3>

            <div class="numero">
                <?= $total_clientes ?>
            </div>

            <p>
                Clientes registrados en la plataforma.
            </p>

            <a href="clientes.php"
               class="btn btn-outline">
                Ver clientes
            </a>

        </div>


        <div class="tarjeta">

            <h3>
                Servicios
            </h3>

            <div class="numero">
                <?= $total_servicios ?>
            </div>

            <p>
                Servicios disponibles actualmente.
            </p>

            <a href="servicios.php"
               class="btn btn-outline">
                Gestionar servicios
            </a>

        </div>


        <div class="tarjeta">

            <h3>
                Citas
            </h3>

            <div class="numero">
                <?= $total_citas ?>
            </div>

            <p>
                Citas registradas en el sistema.
            </p>

            <a href="citas.php"
               class="btn btn-outline">
                Gestionar citas
            </a>

        </div>


        <div class="tarjeta">

            <h3>
                Horarios disponibles
            </h3>

            <div class="numero">
                <?= $total_horarios ?>
            </div>

            <p>
                Horarios disponibles para reservación.
            </p>

            <a href="horarios.php"
               class="btn btn-outline">
                Gestionar horarios
            </a>

        </div>


        <div class="tarjeta">

            <h3>
                Usuarios
            </h3>

            <div class="numero">
                <?= $total_usuarios ?>
            </div>

            <p>
                Usuarios registrados en FilaCeroCR.
            </p>

            <a href="usuarios.php"
               class="btn btn-outline">
                Gestionar usuarios
            </a>

        </div>


        <div class="tarjeta">

            <h3>
                Negocios
            </h3>

            <div class="numero">
                <?= $total_negocios ?>
            </div>

            <p>
                Negocios registrados en la plataforma.
            </p>

            <a href="negocios.php"
               class="btn btn-outline">
                Gestionar negocios
            </a>

        </div>

    </div>


    <div style="margin-top: 40px;">

        <div class="tarjeta">

            <h3>
                Administración de FilaCeroCR
            </h3>

            <p>
                Desde este panel puede administrar
                negocios, servicios, usuarios,
                clientes, citas y horarios.
            </p>

        </div>

    </div>

</main>

</body>

</html>
