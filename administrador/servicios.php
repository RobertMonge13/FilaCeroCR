<?php
require_once __DIR__ . '/../includes/seguridad.php';
requerir_rol('administrador', '../iniciar_sesion.php');
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../includes/validaciones_admin.php';

$negocios = listar_negocios($conexion);
$ids_negocio = array_column($negocios, 'id_negocio');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_validar();
    $accion = $_POST['accion'] ?? '';

    // AGREGAR SERVICIO
    if ($accion === 'agregar') {
        [$d, $errores] = validar_servicio($_POST, $ids_negocio);

        if ($errores) {
            foreach ($errores as $m) flash('error', $m);
        } else {
            $stmt = $conexion->prepare(
                "INSERT INTO servicios (id_negocio, nombre_servicio, descripcion, duracion, precio)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("issid", $d['id_negocio'], $d['nombre'], $d['descripcion'], $d['duracion'], $d['precio']);
            $stmt->execute();
            flash('exito', 'Servicio agregado correctamente.');
        }
    }

    // ELIMINAR SERVICIO
    if ($accion === 'eliminar') {
        $id = (int)($_POST['id_servicio'] ?? 0);
        try {
            $stmt = $conexion->prepare("DELETE FROM servicios WHERE id_servicio = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            flash('exito', 'Servicio eliminado.');
        } catch (mysqli_sql_exception $ex) {
            if (es_error_fk($ex)) {
                flash('error', 'No se puede eliminar: el servicio tiene citas asociadas.');
            } else {
                error_log("FilaCeroCR - eliminar servicio: " . $ex->getMessage());
                flash('error', 'No se pudo eliminar el servicio.');
            }
        }
    }

    header("Location: servicios.php");
    exit();
}

$resultado = $conexion->query(
    "SELECT s.*, n.nombre AS negocio
       FROM servicios s
       LEFT JOIN negocios n ON n.id_negocio = s.id_negocio
      ORDER BY s.id_servicio ASC"
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Servicios - FilaCeroCR</title>
    <link rel="stylesheet" href="../css/estilos_generales.css">
</head>
<body>
<?php include __DIR__ . '/../includes/nav_admin.php'; ?>

<div class="contenedor">
    <div class="encabezado-flex">
        <div class="titulo-seccion">
            <h1>Gestión de Servicios</h1>
            <p>Agrega, modifica y administra los servicios disponibles en FilaCeroCR.</p>
        </div>
        <a href="panel_admin.php" class="btn btn-outline">Volver al panel</a>
    </div>

    <?php flash_mostrar(); ?>

    <div class="form-card">
        <h2>Agregar nuevo servicio</h2>
        <form method="POST">
            <?php echo csrf_campo(); ?>
            <input type="hidden" name="accion" value="agregar">

            <label>Nombre del servicio</label>
            <input type="text" name="nombre" maxlength="100" placeholder="Ejemplo: Corte de cabello" required>

            <label>Descripción</label>
            <textarea name="descripcion" maxlength="500" placeholder="Describe brevemente el servicio"></textarea>

            <div class="form-grid">
                <div>
                    <label>Duración en minutos</label>
                    <input type="number" name="duracion" min="1" max="600" placeholder="Ejemplo: 30" required>
                </div>
                <div>
                    <label>Precio (₡)</label>
                    <input type="number" name="precio" min="0" step="0.01" value="0">
                </div>
                <div>
                    <label>Negocio</label>
                    <select name="id_negocio">
                        <option value="">Sin asignar</option>
                        <?php foreach ($negocios as $n): ?>
                            <option value="<?php echo (int)$n['id_negocio']; ?>"><?php echo e($n['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Agregar servicio</button>
        </form>
    </div>

    <div class="titulo-seccion">
        <h2>Servicios registrados</h2>
        <p>Consulta y administra los servicios registrados actualmente.</p>
    </div>

    <div class="tabla-contenedor">
        <table>
            <tr>
                <th>ID</th><th>Servicio</th><th>Negocio</th><th>Descripción</th>
                <th>Duración</th><th>Precio</th><th>Acciones</th>
            </tr>
            <?php if ($resultado->num_rows > 0): ?>
                <?php while ($row = $resultado->fetch_assoc()): ?>
                <tr>
                    <td><?php echo (int)$row['id_servicio']; ?></td>
                    <td><?php echo e($row['nombre_servicio']); ?></td>
                    <td><?php echo e($row['negocio'] ?? '—'); ?></td>
                    <td><?php echo e($row['descripcion']); ?></td>
                    <td><?php echo (int)$row['duracion']; ?> min</td>
                    <td>₡<?php echo number_format((float)$row['precio'], 0, ',', ' '); ?></td>
                    <td>
                        <div class="acciones-tabla">
                            <a class="btn btn-outline btn-small"
                               href="editar_servicio.php?id=<?php echo (int)$row['id_servicio']; ?>">Editar</a>
                            <form method="POST" class="form-inline"
                                  onsubmit="return confirm('¿Deseas eliminar este servicio?');">
                                <?php echo csrf_campo(); ?>
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="id_servicio" value="<?php echo (int)$row['id_servicio']; ?>">
                                <button type="submit" class="btn btn-danger btn-small">Eliminar</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7">No hay servicios registrados.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>
</body>
</html>
