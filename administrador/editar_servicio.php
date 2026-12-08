<?php
require_once __DIR__ . '/../includes/seguridad.php';
requerir_rol('administrador', '../iniciar_sesion.php');
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../includes/validaciones_admin.php';

$negocios = listar_negocios($conexion);
$ids_negocio = array_column($negocios, 'id_negocio');

$id_servicio = (int)($_POST['id_servicio'] ?? $_GET['id'] ?? 0);

$stmt = $conexion->prepare("SELECT * FROM servicios WHERE id_servicio = ?");
$stmt->bind_param("i", $id_servicio);
$stmt->execute();
$servicio = $stmt->get_result()->fetch_assoc();

if (!$servicio) {
    flash('error', 'El servicio solicitado no existe.');
    header("Location: servicios.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_validar();
    [$d, $errores] = validar_servicio($_POST, $ids_negocio);

    if ($errores) {
        foreach ($errores as $m) flash('error', $m);
        // Se conservan los valores escritos para no obligar a repetirlos.
        $servicio['nombre_servicio'] = $d['nombre'];
        $servicio['descripcion']     = $d['descripcion'];
        $servicio['duracion']        = $d['duracion'];
        $servicio['precio']          = $d['precio'];
        $servicio['id_negocio']      = $d['id_negocio'];
    } else {
        $stmt = $conexion->prepare(
            "UPDATE servicios
                SET id_negocio = ?, nombre_servicio = ?, descripcion = ?, duracion = ?, precio = ?
              WHERE id_servicio = ?"
        );
        $stmt->bind_param("issidi", $d['id_negocio'], $d['nombre'], $d['descripcion'],
                          $d['duracion'], $d['precio'], $id_servicio);
        $stmt->execute();
        flash('exito', 'Servicio actualizado correctamente.');
        header("Location: servicios.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Servicio - FilaCeroCR</title>
    <link rel="stylesheet" href="../css/estilos_generales.css">
</head>
<body>
<?php include __DIR__ . '/../includes/nav_admin.php'; ?>

<div class="contenedor">
    <div class="encabezado-flex">
        <div class="titulo-seccion"><h1>Editar Servicio</h1></div>
        <a href="servicios.php" class="btn btn-outline">Cancelar y volver</a>
    </div>

    <?php flash_mostrar(); ?>

    <div class="form-card">
        <form method="POST">
            <?php echo csrf_campo(); ?>
            <input type="hidden" name="id_servicio" value="<?php echo (int)$servicio['id_servicio']; ?>">

            <label>Nombre del servicio</label>
            <input type="text" name="nombre" maxlength="100" value="<?php echo e($servicio['nombre_servicio']); ?>" required>

            <label>Descripción</label>
            <textarea name="descripcion" maxlength="500"><?php echo e($servicio['descripcion']); ?></textarea>

            <div class="form-grid">
                <div>
                    <label>Duración en minutos</label>
                    <input type="number" name="duracion" min="1" max="600" value="<?php echo (int)$servicio['duracion']; ?>" required>
                </div>
                <div>
                    <label>Precio (₡)</label>
                    <input type="number" name="precio" min="0" step="0.01" value="<?php echo e($servicio['precio']); ?>">
                </div>
                <div>
                    <label>Negocio</label>
                    <select name="id_negocio">
                        <option value="">Sin asignar</option>
                        <?php foreach ($negocios as $n): ?>
                            <option value="<?php echo (int)$n['id_negocio']; ?>"
                                <?php echo ((int)$servicio['id_negocio'] === (int)$n['id_negocio']) ? 'selected' : ''; ?>>
                                <?php echo e($n['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Guardar cambios</button>
        </form>
    </div>
</div>
</body>
</html>
