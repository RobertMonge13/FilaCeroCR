<?php
require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/conexion.php';

// Si ya hay una sesión activa, enviar al panel que corresponde.
if (!empty($_SESSION['id_usuario']) && !empty($_SESSION['rol'])) {
    header("Location: " . ruta_por_rol($_SESSION['rol']));
    exit();
}

$error  = "";
$correo = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    csrf_validar();

    $correo     = trim($_POST['correo'] ?? '');
    $contrasena = (string)($_POST['contrasena'] ?? '');   // la contraseña no se recorta

    $espera = login_segundos_bloqueo();

    if ($espera > 0) {
        $error = "Demasiados intentos fallidos. Intente de nuevo en "
               . ceil($espera / 60) . " minuto(s).";
    } else {

        $stmt = $conexion->prepare(
            "SELECT id_usuario, nombre, contrasena, rol
               FROM usuarios
              WHERE correo = ?
              LIMIT 1"
        );
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        $valido = false;

        if ($row) {
            $almacenada = $row['contrasena'];

            if (password_get_info($almacenada)['algo'] !== null) {
                // Contraseña ya guardada con hash
                $valido = password_verify($contrasena, $almacenada);
                $migrar = $valido && password_needs_rehash($almacenada, PASSWORD_DEFAULT);
            } else {
                // Cuenta antigua con contraseña en texto plano: se valida y,
                // si es correcta, se convierte a hash en este mismo momento.
                $valido = hash_equals($almacenada, $contrasena);
                $migrar = $valido;
            }

            if ($valido && $migrar) {
                $nuevo = hash_contrasena($contrasena);
                $upd = $conexion->prepare("UPDATE usuarios SET contrasena = ? WHERE id_usuario = ?");
                $upd->bind_param("si", $nuevo, $row['id_usuario']);
                $upd->execute();
            }
        } else {
            // Correo inexistente: se gasta el mismo tiempo para no revelar si la cuenta existe.
            password_verify($contrasena, '$2y$10$goHA7wOf5WtfB647yCBY0ub2yMbjwh0R99rGiX4qBnlSzhdYGCCXi');
        }

        if ($valido && in_array($row['rol'], ROLES_VALIDOS, true)) {

            session_regenerate_id(true);          // evita fijación de sesión
            login_limpiar_fallos();

            $_SESSION['id_usuario'] = (int)$row['id_usuario'];
            $_SESSION['nombre']     = $row['nombre'];
            $_SESSION['rol']        = $row['rol'];

            header("Location: " . ruta_por_rol($row['rol']));
            exit();
        }

        login_registrar_fallo();
        // Mensaje genérico: no indica si falló el correo o la contraseña.
        $error = "Correo o contraseña incorrectos.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión - FilaCeroCR</title>
    <link rel="stylesheet" href="css/estilos_generales.css">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="logo">FilaCeroCR</a>
    <div class="nav-links">
        <a href="index.php">Inicio</a>
        <a href="registro.php">Crear cuenta</a>
    </div>
</nav>

<div class="login-contenedor">
    <div class="login-card">

        <h1>Iniciar sesión</h1>
        <p class="subtitulo">Accede a tu cuenta de FilaCeroCR.</p>

        <?php
        flash_mostrar();
        if ($error !== "") {
            echo "<div class='error'>" . e($error) . "</div>";
        }
        ?>

        <form method="POST" action="iniciar_sesion.php">
            <?php echo csrf_campo(); ?>

            <label>Correo electrónico</label>
            <input type="email" name="correo" placeholder="correo@ejemplo.com"
                   value="<?php echo e($correo); ?>" maxlength="100" required>

            <label>Contraseña</label>
            <input type="password" name="contrasena" placeholder="Ingresa tu contraseña" required>

            <button type="submit" class="btn btn-primary">Ingresar</button>
        </form>

        <p style="margin-top:18px; text-align:center; font-size:14px;">
            ¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a>
        </p>

    </div>
</div>

</body>
</html>
