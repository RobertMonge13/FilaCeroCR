<?php
require_once __DIR__ . '/../includes/seguridad.php';
requerir_rol('administrador', '../iniciar_sesion.php');
require_once __DIR__ . '/../conexion.php';

$id = (int)($_POST['id_cliente'] ?? $_GET['id'] ?? 0);

$stmt = $conexion->prepare("SELECT * FROM clientes WHERE id_cliente = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$cliente = $stmt->get_result()->fetch_assoc();

if (!$cliente) {
    flash('error', 'El cliente solicitado no existe.');
    header("Location: clientes.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_validar();

    $nombre   = trim($_POST['nombre'] ?? '');
    $correo   = trim($_POST['correo'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $errores  = [];

    if ($m = validar_nombre($nombre))     $errores[] = $m;
    if ($m = validar_correo($correo))     $errores[] = $m;
    if ($m = validar_telefono($telefono)) $errores[] = $m;

    if ($errores) {
        foreach ($errores as $m) flash('error', $m);
        $cliente['nombre'] = $nombre; $cliente['correo'] = $correo; $cliente['telefono'] = $telefono;
    } else {
        $tel = normalizar_telefono($telefono);
        try {
            $conexion->begin_transaction();

            $stmt = $conexion->prepare("UPDATE clientes SET nombre = ?, correo = ?, telefono = ? WHERE id_cliente = ?");
            $stmt->bind_param("sssi", $nombre, $correo, $tel, $id);
            $stmt->execute();

            // Si el cliente tiene cuenta de acceso, se mantiene sincronizada.
            if ($cliente['id_usuario']) {
                $stmt = $conexion->prepare("UPDATE usuarios SET nombre = ?, correo = ? WHERE id_usuario = ?");
                $stmt->bind_param("ssi", $nombre, $correo, $cliente['id_usuario']);
                $stmt->execute();
            }

            $conexion->commit();
            flash('exito', 'Cliente actualizado correctamente.');
            header("Location: clientes.php");
            exit();

        } catch (mysqli_sql_exception $ex) {
            $conexion->rollback();
            if (es_error_duplicado($ex)) {
                flash('error', 'Ya existe una cuenta con ese correo.');
            } else {
                error_log("FilaCeroCR - editar cliente: " . $ex->getMessage());
                flash('error', 'No se pudo actualizar el cliente.');
            }
            $cliente['nombre'] = $nombre; $cliente['correo'] = $correo; $cliente['telefono'] = $telefono;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Cliente - FilaCeroCR</title>
    <link rel="stylesheet" href="../css/estilos_generales.css">
</head>
<body>
<?php include __DIR__ . '/../includes/nav_admin.php'; ?>

<div class="contenedor">
    <div class="encabezado-flex">
        <div class="titulo-seccion"><h1>Editar Cliente</h1></div>
        <a href="clientes.php" class="btn btn-outline">Cancelar y volver</a>
    </div>

    <?php flash_mostrar(); ?>

    <div class="form-card">
        <form method="POST">
            <?php echo csrf_campo(); ?>
            <input type="hidden" name="id_cliente" value="<?php echo (int)$cliente['id_cliente']; ?>">

            <label>Nombre completo</label>
            <input type="text" name="nombre" maxlength="100" value="<?php echo e($cliente['nombre']); ?>" required>

            <label>Correo electrónico</label>
            <input type="email" name="correo" maxlength="100" value="<?php echo e($cliente['correo']); ?>" required>

            <label>Teléfono</label>
            <input type="tel" name="telefono" maxlength="20" value="<?php echo e($cliente['telefono']); ?>" required>

            <?php if ($cliente['id_usuario']): ?>
                <p style="color:#6b7280; font-size:14px; margin-bottom:15px;">
                    Este cliente tiene cuenta de acceso: el nombre y el correo también se actualizan en su cuenta.
                </p>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary">Guardar cambios</button>
        </form>
    </div>
</div>
</body>
</html>
