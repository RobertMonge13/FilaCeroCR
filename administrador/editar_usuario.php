<?php
require_once __DIR__ . '/../includes/seguridad.php';
requerir_rol('administrador', '../iniciar_sesion.php');
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../includes/validaciones_admin.php';

$roles_personal = ['administrador', 'profesional'];
$negocios    = listar_negocios($conexion);
$ids_negocio = array_map('intval', array_column($negocios, 'id_negocio'));

$id = (int)($_POST['id_usuario'] ?? $_GET['id'] ?? 0);

$stmt = $conexion->prepare("SELECT * FROM usuarios WHERE id_usuario = ? AND rol IN ('administrador','profesional')");
$stmt->bind_param("i", $id);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();

if (!$usuario) {
    flash('error', 'El usuario solicitado no existe.');
    header("Location: usuarios.php");
    exit();
}

$es_propio = ($id === (int)$_SESSION['id_usuario']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_validar();

    $nombre  = trim($_POST['nombre'] ?? '');
    $correo  = trim($_POST['correo'] ?? '');
    $rol     = $es_propio ? $usuario['rol'] : ($_POST['rol'] ?? '');   // no puede cambiarse su propio rol
    $clave   = (string)($_POST['clave'] ?? '');
    $negocio = trim($_POST['id_negocio'] ?? '');
    $errores = [];

    if ($m = validar_nombre($nombre)) $errores[] = $m;
    if ($m = validar_correo($correo)) $errores[] = $m;
    if (!in_array($rol, $roles_personal, true)) $errores[] = "Seleccione un rol válido.";
    if ($clave !== '' && ($m = validar_contrasena($clave))) $errores[] = $m;

    if ($usuario['rol'] === 'administrador' && $rol !== 'administrador' && contar_administradores($conexion) <= 1) {
        $errores[] = "No se puede quitar el rol al único administrador.";
    }

    $id_negocio = null;
    if ($rol === 'profesional' && $negocio !== '') {
        if (ctype_digit($negocio) && in_array((int)$negocio, $ids_negocio, true)) {
            $id_negocio = (int)$negocio;
        } else {
            $errores[] = "El negocio seleccionado no existe.";
        }
    }

    if ($errores) {
        foreach ($errores as $m) flash('error', $m);
        $usuario['nombre'] = $nombre; $usuario['correo'] = $correo;
        $usuario['rol'] = $rol;       $usuario['id_negocio'] = $id_negocio;
    } else {
        try {
            if ($clave !== '') {
                $hash = hash_contrasena($clave);
                $stmt = $conexion->prepare(
                    "UPDATE usuarios SET nombre = ?, correo = ?, rol = ?, id_negocio = ?, contrasena = ? WHERE id_usuario = ?"
                );
                $stmt->bind_param("sssisi", $nombre, $correo, $rol, $id_negocio, $hash, $id);
            } else {
                $stmt = $conexion->prepare(
                    "UPDATE usuarios SET nombre = ?, correo = ?, rol = ?, id_negocio = ? WHERE id_usuario = ?"
                );
                $stmt->bind_param("sssii", $nombre, $correo, $rol, $id_negocio, $id);
            }
            $stmt->execute();

            if ($es_propio) {
                $_SESSION['nombre'] = $nombre;
            }
            flash('exito', 'Usuario actualizado correctamente.');
            header("Location: usuarios.php");
            exit();

        } catch (mysqli_sql_exception $ex) {
            if (es_error_duplicado($ex)) {
                flash('error', 'Ya existe un usuario con ese correo.');
            } else {
                error_log("FilaCeroCR - editar usuario: " . $ex->getMessage());
                flash('error', 'No se pudo actualizar el usuario.');
            }
            $usuario['nombre'] = $nombre; $usuario['correo'] = $correo;
            $usuario['rol'] = $rol;       $usuario['id_negocio'] = $id_negocio;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Usuario - FilaCeroCR</title>
    <link rel="stylesheet" href="../css/estilos_generales.css">
</head>
<body>
<?php include __DIR__ . '/../includes/nav_admin.php'; ?>

<div class="contenedor">
    <div class="encabezado-flex">
        <div class="titulo-seccion"><h1>Editar Usuario</h1></div>
        <a href="usuarios.php" class="btn btn-outline">Cancelar y volver</a>
    </div>

    <?php flash_mostrar(); ?>

    <div class="form-card">
        <form method="POST" autocomplete="off">
            <?php echo csrf_campo(); ?>
            <input type="hidden" name="id_usuario" value="<?php echo (int)$usuario['id_usuario']; ?>">

            <div class="form-grid">
                <div>
                    <label>Nombre completo</label>
                    <input type="text" name="nombre" maxlength="100" value="<?php echo e($usuario['nombre']); ?>" required>
                </div>
                <div>
                    <label>Correo electrónico</label>
                    <input type="email" name="correo" maxlength="100" value="<?php echo e($usuario['correo']); ?>" required>
                </div>
                <div>
                    <label>Rol</label>
                    <select name="rol" <?php echo $es_propio ? 'disabled' : ''; ?>>
                        <?php foreach ($roles_personal as $r): ?>
                            <option value="<?php echo e($r); ?>" <?php echo ($usuario['rol'] === $r) ? 'selected' : ''; ?>>
                                <?php echo e(ucfirst($r)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($es_propio): ?>
                        <p style="font-size:13px; color:#6b7280; margin:-10px 0 15px;">No puede cambiar su propio rol.</p>
                    <?php endif; ?>
                </div>
                <div>
                    <label>Negocio (solo profesionales)</label>
                    <select name="id_negocio">
                        <option value="">Sin asignar</option>
                        <?php foreach ($negocios as $n): ?>
                            <option value="<?php echo (int)$n['id_negocio']; ?>"
                                <?php echo ((int)$usuario['id_negocio'] === (int)$n['id_negocio']) ? 'selected' : ''; ?>>
                                <?php echo e($n['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Nueva contraseña (opcional)</label>
                    <input type="password" name="clave" minlength="8" maxlength="72" autocomplete="new-password"
                           placeholder="Dejar vacío para no cambiarla">
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Guardar cambios</button>
        </form>
    </div>
</div>
</body>
</html>
