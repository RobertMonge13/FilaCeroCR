<?php
require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/conexion.php';

if (!empty($_SESSION['id_usuario']) && !empty($_SESSION['rol'])) {
    header("Location: " . ruta_por_rol($_SESSION['rol']));
    exit();
}

$errores = [];
$v = ['nombre' => '', 'apellidos' => '', 'correo' => '', 'telefono' => ''];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    csrf_validar();

    $v['nombre']    = trim($_POST['nombre'] ?? '');
    $v['apellidos'] = trim($_POST['apellidos'] ?? '');
    $v['correo']    = trim($_POST['correo'] ?? '');
    $v['telefono']  = trim($_POST['telefono'] ?? '');
    $clave          = (string)($_POST['clave'] ?? '');
    $clave2         = (string)($_POST['clave2'] ?? '');
    $terminos       = isset($_POST['terminos']);

    // ---------- Validación en servidor ----------
    if ($m = validar_nombre($v['nombre'], 'El nombre'))        $errores[] = $m;
    if ($m = validar_nombre($v['apellidos'], 'Los apellidos')) $errores[] = $m;
    if ($m = validar_correo($v['correo']))                     $errores[] = $m;
    if ($m = validar_telefono($v['telefono']))                 $errores[] = $m;
    if ($m = validar_contrasena($clave))                       $errores[] = $m;
    if ($clave !== $clave2)                                    $errores[] = "Las contraseñas no coinciden.";
    if (!$terminos)                                            $errores[] = "Debe aceptar los términos y la política de privacidad.";

    if (!$errores) {

        $nombre_completo = $v['nombre'] . ' ' . $v['apellidos'];
        $telefono        = normalizar_telefono($v['telefono']);
        $hash            = hash_contrasena($clave);

        try {
            $conexion->begin_transaction();

            // 1) Cuenta de acceso (rol cliente; el rol NUNCA viene del formulario)
            $stmt = $conexion->prepare(
                "INSERT INTO usuarios (nombre, correo, contrasena, rol) VALUES (?, ?, ?, 'cliente')"
            );
            $stmt->bind_param("sss", $nombre_completo, $v['correo'], $hash);
            $stmt->execute();
            $id_usuario = $conexion->insert_id;

            // 2) Registro de cliente: si el administrador ya había creado uno con este
            //    correo y sin cuenta, se enlaza; si no, se crea uno nuevo.
            $stmt = $conexion->prepare(
                "SELECT id_cliente FROM clientes WHERE correo = ? AND id_usuario IS NULL LIMIT 1 FOR UPDATE"
            );
            $stmt->bind_param("s", $v['correo']);
            $stmt->execute();
            $existente = $stmt->get_result()->fetch_assoc();

            if ($existente) {
                $stmt = $conexion->prepare(
                    "UPDATE clientes SET id_usuario = ?, nombre = ?, telefono = ? WHERE id_cliente = ?"
                );
                $stmt->bind_param("issi", $id_usuario, $nombre_completo, $telefono, $existente['id_cliente']);
            } else {
                $stmt = $conexion->prepare(
                    "INSERT INTO clientes (id_usuario, nombre, correo, telefono) VALUES (?, ?, ?, ?)"
                );
                $stmt->bind_param("isss", $id_usuario, $nombre_completo, $v['correo'], $telefono);
            }
            $stmt->execute();

            $conexion->commit();

            flash('exito', 'Cuenta creada correctamente. Ya puede iniciar sesión.');
            header("Location: iniciar_sesion.php");
            exit();

        } catch (mysqli_sql_exception $ex) {
            $conexion->rollback();
            if ($ex->getCode() === 1062) {
                $errores[] = "Ya existe una cuenta registrada con ese correo.";
            } else {
                error_log("FilaCeroCR - registro: " . $ex->getMessage());
                $errores[] = "No se pudo crear la cuenta. Intente de nuevo más tarde.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta - FilaCeroCR</title>
    <link rel="stylesheet" href="css/estilos_generales.css">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="logo">FilaCeroCR</a>
    <div class="nav-links">
        <a href="index.php">Inicio</a>
        <a href="iniciar_sesion.php">Iniciar sesión</a>
    </div>
</nav>

<div class="login-contenedor">
    <div class="login-card" style="max-width:520px;">

        <h1>Crea tu cuenta</h1>
        <p class="subtitulo">Reserva tus citas sin llamadas ni mensajes.</p>

        <?php
        foreach ($errores as $m) {
            echo "<div class='error'>" . e($m) . "</div>";
        }
        ?>

        <form method="POST" action="registro.php">
            <?php echo csrf_campo(); ?>

            <label>Nombre</label>
            <input type="text" name="nombre" maxlength="50" value="<?php echo e($v['nombre']); ?>" required>

            <label>Apellidos</label>
            <input type="text" name="apellidos" maxlength="50" value="<?php echo e($v['apellidos']); ?>" required>

            <label>Correo electrónico</label>
            <input type="email" name="correo" maxlength="100" value="<?php echo e($v['correo']); ?>" required>

            <label>Teléfono</label>
            <input type="tel" name="telefono" placeholder="8888 0000" maxlength="20"
                   value="<?php echo e($v['telefono']); ?>" required>

            <label>Contraseña</label>
            <input type="password" name="clave" minlength="8" maxlength="72" required>
            <p style="font-size:13px; color:#6b7280; margin:-10px 0 15px;">
                Mínimo 8 caracteres, con al menos una letra y un número.
            </p>

            <label>Confirmar contraseña</label>
            <input type="password" name="clave2" minlength="8" maxlength="72" required>

            <label style="display:flex; gap:10px; align-items:flex-start; font-weight:normal;">
                <input type="checkbox" name="terminos" style="width:auto; margin:4px 0 0;" required>
                <span>Acepto los términos y la política de privacidad.</span>
            </label>

            <button type="submit" class="btn btn-primary" style="margin-top:18px;">Crear cuenta</button>
        </form>

        <p style="margin-top:18px; text-align:center; font-size:14px;">
            ¿Ya tienes cuenta? <a href="iniciar_sesion.php">Inicia sesión</a>
        </p>

    </div>
</div>

</body>
</html>
