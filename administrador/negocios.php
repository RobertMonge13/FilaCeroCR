<?php
require_once __DIR__ . '/../includes/seguridad.php';
requerir_rol('administrador', '../iniciar_sesion.php');
require_once __DIR__ . '/../conexion.php';

$tipos      = ['Barbería', 'Salón de belleza', 'Salón de uñas', 'Clínica dental', 'Centro de estética', 'Otro'];
$provincias = ['San José', 'Alajuela', 'Cartago', 'Heredia', 'Guanacaste', 'Puntarenas', 'Limón'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_validar();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'agregar') {
        $nombre    = trim($_POST['nombre'] ?? '');
        $tipo      = $_POST['tipo'] ?? '';
        $provincia = $_POST['provincia'] ?? '';
        $direccion = trim($_POST['direccion'] ?? '');
        $telefono  = trim($_POST['telefono'] ?? '');
        $errores   = [];

        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 100) $errores[] = "El nombre del negocio debe tener entre 2 y 100 caracteres.";
        if (!in_array($tipo, $tipos, true))                     $errores[] = "Seleccione un tipo de negocio válido.";
        if (!in_array($provincia, $provincias, true))           $errores[] = "Seleccione una provincia válida.";
        if (mb_strlen($direccion) > 150)                        $errores[] = "La dirección no puede superar los 150 caracteres.";
        if ($telefono !== '' && ($m = validar_telefono($telefono))) $errores[] = $m;

        if ($errores) {
            foreach ($errores as $m) flash('error', $m);
        } else {
            $tel = ($telefono === '') ? null : normalizar_telefono($telefono);
            $stmt = $conexion->prepare(
                "INSERT INTO negocios (nombre, tipo, provincia, direccion, telefono) VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("sssss", $nombre, $tipo, $provincia, $direccion, $tel);
            $stmt->execute();
            flash('exito', 'Negocio agregado correctamente.');
        }
    }

    if ($accion === 'eliminar') {
        $id = (int)($_POST['id_negocio'] ?? 0);
        $stmt = $conexion->prepare("DELETE FROM negocios WHERE id_negocio = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        flash('exito', 'Negocio eliminado. Sus servicios y profesionales quedaron sin negocio asignado.');
    }

    header("Location: negocios.php");
    exit();
}

$resultado = $conexion->query(
    "SELECT n.*,
            (SELECT COUNT(*) FROM servicios s WHERE s.id_negocio = n.id_negocio) AS total_servicios,
            (SELECT COUNT(*) FROM usuarios u  WHERE u.id_negocio = n.id_negocio) AS total_profesionales
       FROM negocios n
      ORDER BY n.nombre"
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Negocios - FilaCeroCR</title>
    <link rel="stylesheet" href="../css/estilos_generales.css">
</head>
<body>
<?php include __DIR__ . '/../includes/nav_admin.php'; ?>

<div class="contenedor">
    <div class="encabezado-flex">
        <div class="titulo-seccion">
            <h1>Gestión de Negocios</h1>
            <p>Registra los negocios que ofrecen servicios en la plataforma.</p>
        </div>
        <a href="panel_admin.php" class="btn btn-outline">Volver al panel</a>
    </div>

    <?php flash_mostrar(); ?>

    <div class="form-card">
        <h2>Agregar negocio</h2>
        <form method="POST">
            <?php echo csrf_campo(); ?>
            <input type="hidden" name="accion" value="agregar">

            <div class="form-grid">
                <div>
                    <label>Nombre</label>
                    <input type="text" name="nombre" maxlength="100" required>
                </div>
                <div>
                    <label>Tipo</label>
                    <select name="tipo" required>
                        <option value="">Seleccione</option>
                        <?php foreach ($tipos as $t) echo "<option>" . e($t) . "</option>"; ?>
                    </select>
                </div>
                <div>
                    <label>Provincia</label>
                    <select name="provincia" required>
                        <option value="">Seleccione</option>
                        <?php foreach ($provincias as $p) echo "<option>" . e($p) . "</option>"; ?>
                    </select>
                </div>
                <div>
                    <label>Teléfono (opcional)</label>
                    <input type="tel" name="telefono" maxlength="20" placeholder="2222 0000">
                </div>
            </div>

            <label>Dirección (opcional)</label>
            <input type="text" name="direccion" maxlength="150">

            <button type="submit" class="btn btn-primary">Agregar negocio</button>
        </form>
    </div>

    <div class="tabla-contenedor">
        <table>
            <tr>
                <th>ID</th><th>Nombre</th><th>Tipo</th><th>Provincia</th>
                <th>Servicios</th><th>Profesionales</th><th>Acciones</th>
            </tr>
            <?php if ($resultado->num_rows > 0): ?>
                <?php while ($row = $resultado->fetch_assoc()): ?>
                <tr>
                    <td><?php echo (int)$row['id_negocio']; ?></td>
                    <td><?php echo e($row['nombre']); ?></td>
                    <td><?php echo e($row['tipo']); ?></td>
                    <td><?php echo e($row['provincia']); ?></td>
                    <td><?php echo (int)$row['total_servicios']; ?></td>
                    <td><?php echo (int)$row['total_profesionales']; ?></td>
                    <td>
                        <form method="POST" class="form-inline"
                              onsubmit="return confirm('¿Eliminar este negocio? Sus servicios y profesionales quedarán sin negocio asignado.');">
                            <?php echo csrf_campo(); ?>
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id_negocio" value="<?php echo (int)$row['id_negocio']; ?>">
                            <button type="submit" class="btn btn-danger btn-small">Eliminar</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7">No hay negocios registrados.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>
</body>
</html>
