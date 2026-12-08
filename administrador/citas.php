<?php
require_once __DIR__ . '/../includes/seguridad.php';
requerir_rol('administrador', '../iniciar_sesion.php');
require_once __DIR__ . '/../conexion.php';

// ACTUALIZAR ESTADO DE LA CITA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_estado'])) {

    csrf_validar();
    $id_cita = (int)($_POST['id_cita'] ?? 0);
    $estado  = $_POST['estado'] ?? '';

    if (!in_array($estado, ESTADOS_CITA, true)) {
        flash('error', 'Estado no válido.');
    } else {
        $stmt = $conexion->prepare("UPDATE citas SET estado = ? WHERE id_cita = ?");
        $stmt->bind_param("si", $estado, $id_cita);
        $stmt->execute();
        flash('exito', 'Estado de la cita actualizado.');
    }

    header("Location: citas.php");
    exit();
}

// CONSULTAR TODAS LAS CITAS
$resultado = $conexion->query(
    "SELECT c.id_cita, cl.nombre AS cliente, s.nombre_servicio,
            u.nombre AS profesional, c.fecha, c.hora, c.estado
       FROM citas c
       JOIN clientes cl ON c.id_cliente = cl.id_cliente
       JOIN servicios s ON c.id_servicio = s.id_servicio
       JOIN usuarios u  ON c.id_profesional = u.id_usuario
      ORDER BY c.fecha ASC, c.hora ASC"
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Citas - FilaCeroCR</title>
    <link rel="stylesheet" href="../css/estilos_generales.css">
</head>
<body>
<?php include __DIR__ . '/../includes/nav_admin.php'; ?>

<div class="contenedor">
    <div class="encabezado-flex">
        <div class="titulo-seccion">
            <h1>Gestión de Citas</h1>
            <p>Consulta las citas programadas y actualiza su estado de atención.</p>
        </div>
        <a href="panel_admin.php" class="btn btn-outline">Volver al panel</a>
    </div>

    <?php flash_mostrar(); ?>

    <div class="tabla-contenedor">
        <table>
            <tr>
                <th>ID</th><th>Cliente</th><th>Servicio</th><th>Profesional</th>
                <th>Fecha</th><th>Hora</th><th>Estado actual</th><th>Actualizar</th>
            </tr>
            <?php if ($resultado->num_rows > 0): ?>
                <?php while ($row = $resultado->fetch_assoc()): ?>
                <tr>
                    <td><?php echo (int)$row['id_cita']; ?></td>
                    <td><?php echo e($row['cliente']); ?></td>
                    <td><?php echo e($row['nombre_servicio']); ?></td>
                    <td><?php echo e($row['profesional']); ?></td>
                    <td><?php echo e($row['fecha']); ?></td>
                    <td><?php echo e(substr($row['hora'], 0, 5)); ?></td>
                    <td><strong><?php echo e($row['estado']); ?></strong></td>
                    <td>
                        <form method="POST" class="form-inline" style="display:flex; gap:8px; align-items:center;">
                            <?php echo csrf_campo(); ?>
                            <input type="hidden" name="id_cita" value="<?php echo (int)$row['id_cita']; ?>">
                            <select name="estado" style="margin:0; min-width:130px;">
                                <?php foreach (ESTADOS_CITA as $estado): ?>
                                    <option value="<?php echo e($estado); ?>"
                                        <?php echo ($row['estado'] === $estado) ? 'selected' : ''; ?>>
                                        <?php echo e($estado); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" name="actualizar_estado" class="btn btn-primary btn-small">Cambiar</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="8">No hay citas registradas.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>
</body>
</html>
