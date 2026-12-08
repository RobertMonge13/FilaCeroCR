<?php
require_once __DIR__ . '/../includes/seguridad.php';
requerir_rol('administrador', '../iniciar_sesion.php');
require_once __DIR__ . '/../conexion.php';

// ELIMINAR CLIENTE (y su cuenta de acceso, si la tiene)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {

    csrf_validar();
    $id = (int)($_POST['id_cliente'] ?? 0);

    try {
        $conexion->begin_transaction();

        $stmt = $conexion->prepare("SELECT id_usuario FROM clientes WHERE id_cliente = ? FOR UPDATE");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $cliente = $stmt->get_result()->fetch_assoc();

        if (!$cliente) {
            $conexion->rollback();
            flash('error', 'El cliente no existe.');
        } else {
            $stmt = $conexion->prepare("DELETE FROM clientes WHERE id_cliente = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();                       // falla si tiene citas

            if ($cliente['id_usuario']) {
                $stmt = $conexion->prepare("DELETE FROM usuarios WHERE id_usuario = ? AND rol = 'cliente'");
                $stmt->bind_param("i", $cliente['id_usuario']);
                $stmt->execute();
            }
            $conexion->commit();
            flash('exito', 'Cliente eliminado correctamente.');
        }
    } catch (mysqli_sql_exception $ex) {
        $conexion->rollback();
        if (es_error_fk($ex)) {
            flash('error', 'No se puede eliminar: el cliente tiene citas registradas.');
        } else {
            error_log("FilaCeroCR - eliminar cliente: " . $ex->getMessage());
            flash('error', 'No se pudo eliminar el cliente.');
        }
    }

    header("Location: clientes.php");
    exit();
}

$resultado = $conexion->query("SELECT * FROM clientes ORDER BY nombre ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Clientes - FilaCeroCR</title>
    <link rel="stylesheet" href="../css/estilos_generales.css">
</head>
<body>
<?php include __DIR__ . '/../includes/nav_admin.php'; ?>

<div class="contenedor">
    <div class="encabezado-flex">
        <div class="titulo-seccion">
            <h1>Gestión de Clientes</h1>
            <p>Consulta y administra los clientes registrados en FilaCeroCR.</p>
        </div>
        <a href="panel_admin.php" class="btn btn-outline">Volver al panel</a>
    </div>

    <?php flash_mostrar(); ?>

    <div class="tabla-contenedor">
        <table>
            <tr>
                <th>ID</th><th>Nombre</th><th>Correo electrónico</th>
                <th>Teléfono</th><th>Cuenta</th><th>Acciones</th>
            </tr>
            <?php if ($resultado->num_rows > 0): ?>
                <?php while ($row = $resultado->fetch_assoc()): ?>
                <tr>
                    <td><?php echo (int)$row['id_cliente']; ?></td>
                    <td><?php echo e($row['nombre']); ?></td>
                    <td><?php echo e($row['correo']); ?></td>
                    <td><?php echo e($row['telefono']); ?></td>
                    <td><?php echo $row['id_usuario'] ? 'Sí' : 'Sin cuenta'; ?></td>
                    <td>
                        <div class="acciones-tabla">
                            <a class="btn btn-outline btn-small"
                               href="editar_cliente.php?id=<?php echo (int)$row['id_cliente']; ?>">Editar</a>
                            <form method="POST" class="form-inline"
                                  onsubmit="return confirm('¿Eliminar este cliente y su cuenta de acceso?');">
                                <?php echo csrf_campo(); ?>
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="id_cliente" value="<?php echo (int)$row['id_cliente']; ?>">
                                <button type="submit" class="btn btn-danger btn-small">Eliminar</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6">No hay clientes registrados.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>
</body>
</html>
