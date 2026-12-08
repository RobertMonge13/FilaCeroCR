<?php
require_once __DIR__ . '/../includes/seguridad.php';
requerir_rol('administrador', '../iniciar_sesion.php');
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../includes/validaciones_admin.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_validar();
    $accion = $_POST['accion'] ?? '';

    // AGREGAR HORARIO
    if ($accion === 'agregar') {
        $id_profesional = (int)($_POST['id_profesional'] ?? 0);
        $fecha = trim($_POST['fecha'] ?? '');
        $hora  = trim($_POST['hora'] ?? '');
        $errores = [];

        $stmt = $conexion->prepare("SELECT 1 FROM usuarios WHERE id_usuario = ? AND rol = 'profesional'");
        $stmt->bind_param("i", $id_profesional);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_row()) $errores[] = "Seleccione un profesional válido.";

        if (!es_fecha_valida($fecha))               $errores[] = "La fecha no es válida.";
        elseif ($fecha < date('Y-m-d'))             $errores[] = "No se pueden crear horarios en fechas pasadas.";
        if (!es_hora_valida($hora))                 $errores[] = "La hora no es válida.";

        if ($errores) {
            foreach ($errores as $m) flash('error', $m);
        } else {
            try {
                $hora_sql = $hora . ':00';
                $stmt = $conexion->prepare(
                    "INSERT INTO horarios (id_profesional, fecha, hora, disponible) VALUES (?, ?, ?, 1)"
                );
                $stmt->bind_param("iss", $id_profesional, $fecha, $hora_sql);
                $stmt->execute();
                flash('exito', 'Horario agregado correctamente.');
            } catch (mysqli_sql_exception $ex) {
                if (es_error_duplicado($ex)) {
                    flash('error', 'Ese profesional ya tiene registrado un horario en esa fecha y hora.');
                } else {
                    error_log("FilaCeroCR - agregar horario: " . $ex->getMessage());
                    flash('error', 'No se pudo agregar el horario.');
                }
            }
        }
    }

    // CAMBIAR DISPONIBILIDAD
    if ($accion === 'cambiar') {
        $id = (int)($_POST['id_horario'] ?? 0);
        $stmt = $conexion->prepare("UPDATE horarios SET disponible = NOT disponible WHERE id_horario = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        flash('exito', 'Disponibilidad actualizada.');
    }

    // ELIMINAR HORARIO
    if ($accion === 'eliminar') {
        $id = (int)($_POST['id_horario'] ?? 0);
        $stmt = $conexion->prepare("DELETE FROM horarios WHERE id_horario = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        flash('exito', 'Horario eliminado.');
    }

    header("Location: horarios.php");
    exit();
}

$profesionales = $conexion->query(
    "SELECT id_usuario, nombre FROM usuarios WHERE rol = 'profesional' ORDER BY nombre ASC"
)->fetch_all(MYSQLI_ASSOC);

$horarios = $conexion->query(
    "SELECT h.id_horario, u.nombre AS profesional, h.fecha, h.hora, h.disponible
       FROM horarios h
       JOIN usuarios u ON h.id_profesional = u.id_usuario
      ORDER BY h.fecha ASC, h.hora ASC"
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Horarios - FilaCeroCR</title>
    <link rel="stylesheet" href="../css/estilos_generales.css">
</head>
<body>
<?php include __DIR__ . '/../includes/nav_admin.php'; ?>

<div class="contenedor">
    <div class="encabezado-flex">
        <div class="titulo-seccion">
            <h1>Gestión de Horarios</h1>
            <p>Administra la disponibilidad de los profesionales de FilaCeroCR.</p>
        </div>
        <a href="panel_admin.php" class="btn btn-outline">Volver al panel</a>
    </div>

    <?php flash_mostrar(); ?>

    <div class="form-card">
        <h2>Agregar nuevo horario</h2>
        <form method="POST">
            <?php echo csrf_campo(); ?>
            <input type="hidden" name="accion" value="agregar">

            <label>Profesional</label>
            <select name="id_profesional" required>
                <option value="">Seleccione un profesional</option>
                <?php foreach ($profesionales as $p): ?>
                    <option value="<?php echo (int)$p['id_usuario']; ?>"><?php echo e($p['nombre']); ?></option>
                <?php endforeach; ?>
            </select>

            <label>Fecha</label>
            <input type="date" name="fecha" min="<?php echo date('Y-m-d'); ?>" required>

            <label>Hora</label>
            <input type="time" name="hora" required>

            <button type="submit" class="btn btn-primary">Agregar horario</button>
        </form>
    </div>

    <div class="titulo-seccion">
        <h2>Horarios registrados</h2>
        <p>Consulta y controla la disponibilidad de los horarios registrados.</p>
    </div>

    <div class="tabla-contenedor">
        <table>
            <tr>
                <th>ID</th><th>Profesional</th><th>Fecha</th><th>Hora</th>
                <th>Disponibilidad</th><th>Acciones</th>
            </tr>
            <?php if ($horarios->num_rows > 0): ?>
                <?php while ($row = $horarios->fetch_assoc()): ?>
                <tr>
                    <td><?php echo (int)$row['id_horario']; ?></td>
                    <td><?php echo e($row['profesional']); ?></td>
                    <td><?php echo e($row['fecha']); ?></td>
                    <td><?php echo e(substr($row['hora'], 0, 5)); ?></td>
                    <td><?php echo $row['disponible'] ? '<strong>Disponible</strong>' : 'No disponible'; ?></td>
                    <td>
                        <div class="acciones-tabla">
                            <form method="POST" class="form-inline">
                                <?php echo csrf_campo(); ?>
                                <input type="hidden" name="accion" value="cambiar">
                                <input type="hidden" name="id_horario" value="<?php echo (int)$row['id_horario']; ?>">
                                <button type="submit" class="btn btn-outline btn-small">Cambiar disponibilidad</button>
                            </form>
                            <form method="POST" class="form-inline"
                                  onsubmit="return confirm('¿Deseas eliminar este horario?');">
                                <?php echo csrf_campo(); ?>
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="id_horario" value="<?php echo (int)$row['id_horario']; ?>">
                                <button type="submit" class="btn btn-danger btn-small">Eliminar</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6">No hay horarios registrados.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>
</body>
</html>
