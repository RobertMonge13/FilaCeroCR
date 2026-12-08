<?php
require_once __DIR__ . '/../includes/seguridad.php';
requerir_rol('administrador', '../iniciar_sesion.php');
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../includes/validaciones_admin.php';

const ROLES_PERSONAL = ['administrador', 'profesional'];   // los clientes se gestionan en clientes.php

$negocios    = listar_negocios($conexion);
$ids_negocio = array_map('intval', array_column($negocios, 'id_negocio'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_validar();
    $accion = $_POST['accion'] ?? '';

    // CREAR USUARIO DEL PERSONAL
    if ($accion === 'agregar') {
        $nombre  = trim($_POST['nombre'] ?? '');
        $correo  = trim($_POST['correo'] ?? '');
        $rol     = $_POST['rol'] ?? '';
        $clave   = (string)($_POST['clave'] ?? '');
        $negocio = trim($_POST['id_negocio'] ?? '');
        $errores = [];

        if ($m = validar_nombre($nombre))   $errores[] = $m;
        if ($m = validar_correo($correo))   $errores[] = $m;
        if ($m = validar_contrasena($clave)) $errores[] = $m;
        if (!in_array($rol, ROLES_PERSONAL, true)) $errores[] = "Seleccione un rol válido.";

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
        } else {
            try {
                $hash = hash_contrasena($clave);
                $stmt = $conexion->prepare(
                    "INSERT INTO usuarios (nombre, correo, contrasena, rol, id_negocio) VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->bind_param("ssssi", $nombre, $correo, $hash, $rol, $id_negocio);
                $stmt->execute();
                flash('exito', 'Usuario creado correctamente.');
            } catch (mysqli_sql_exception $ex) {
                if (es_error_duplicado($ex)) {
                    flash('error', 'Ya existe un usuario con ese correo.');
                } else {
                    error_log("FilaCeroCR - crear usuario: " . $ex->getMessage());
                    flash('error', 'No se pudo crear el usuario.');
                }
            }
        }
    }

    // ELIMINAR USUARIO DEL PERSONAL
    if ($accion === 'eliminar') {
        $id = (int)($_POST['id_usuario'] ?? 0);

        $stmt = $conexion->prepare("SELECT rol FROM usuarios WHERE id_usuario = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $objetivo = $stmt->get_result()->fetch_assoc();

        if (!$objetivo || !in_array($objetivo['rol'], ROLES_PERSONAL, true)) {
            flash('error', 'El usuario no existe.');
        } elseif ($id === (int)$_SESSION['id_usuario']) {
            flash('error', 'No puede eliminar su propia cuenta.');
        } elseif ($objetivo['rol'] === 'administrador' && contar_administradores($conexion) <= 1) {
            flash('error', 'No se puede eliminar al único administrador.');
        } else {
            try {
                $stmt = $conexion->prepare("DELETE FROM usuarios WHERE id_usuario = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                flash('exito', 'Usuario eliminado.');
            } catch (mysqli_sql_exception $ex) {
                if (es_error_fk($ex)) {
                    flash('error', 'No se puede eliminar: el profesional tiene citas asociadas.');
                } else {
                    error_log("FilaCeroCR - eliminar usuario: " . $ex->getMessage());
                    flash('error', 'No se pudo eliminar el usuario.');
                }
            }
        }
    }

    header("Location: usuarios.php");
    exit();
}

$resultado = $conexion->query(
    "SELECT u.id_usuario, u.nombre, u.correo, u.rol, n.nombre AS negocio
       FROM usuarios u
       LEFT JOIN negocios n ON n.id_negocio = u.id_negocio
      WHERE u.rol IN ('administrador','profesional')
      ORDER BY u.rol, u.nombre"
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - FilaCeroCR</title>
    <link rel="stylesheet" href="../css/estilos_generales.css">
</head>
<body>
<?php include __DIR__ . '/../includes/nav_admin.php'; ?>

<div class="contenedor">
    <div class="encabezado-flex">
        <div class="titulo-seccion">
            <h1>Gestión de Usuarios</h1>
            <p>Administra las cuentas del personal (administradores y profesionales).
               Los clientes se gestionan en la sección Clientes.</p>
        </div>
        <a href="panel_admin.php" class="btn btn-outline">Volver al panel</a>
    </div>

    <?php flash_mostrar(); ?>

    <div class="form-card">
        <h2>Crear usuario del personal</h2>
        <form method="POST" autocomplete="off">
            <?php echo csrf_campo(); ?>
            <input type="hidden" name="accion" value="agregar">

            <div class="form-grid">
                <div>
                    <label>Nombre completo</label>
                    <input type="text" name="nombre" maxlength="100" required>
                </div>
                <div>
                    <label>Correo electrónico</label>
                    <input type="email" name="correo" maxlength="100" required>
                </div>
                <div>
                    <label>Rol</label>
                    <select name="rol" required>
                        <option value="">Seleccione</option>
                        <option value="profesional">Profesional</option>
                        <option value="administrador">Administrador</option>
                    </select>
                </div>
                <div>
                    <label>Negocio (solo profesionales)</label>
                    <select name="id_negocio">
                        <option value="">Sin asignar</option>
                        <?php foreach ($negocios as $n): ?>
                            <option value="<?php echo (int)$n['id_negocio']; ?>"><?php echo e($n['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Contraseña temporal</label>
                    <input type="password" name="clave" minlength="8" maxlength="72" autocomplete="new-password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Crear usuario</button>
        </form>
    </div>

    <div class="tabla-contenedor">
        <table>
            <tr>
                <th>ID</th><th>Nombre</th><th>Correo</th><th>Rol</th><th>Negocio</th><th>Acciones</th>
            </tr>
            <?php while ($row = $resultado->fetch_assoc()): ?>
            <tr>
                <td><?php echo (int)$row['id_usuario']; ?></td>
                <td><?php echo e($row['nombre']); ?><?php echo ((int)$row['id_usuario'] === (int)$_SESSION['id_usuario']) ? ' <em>(usted)</em>' : ''; ?></td>
                <td><?php echo e($row['correo']); ?></td>
                <td><?php echo e(ucfirst($row['rol'])); ?></td>
                <td><?php echo e($row['negocio'] ?? '—'); ?></td>
                <td>
                    <div class="acciones-tabla">
                        <a class="btn btn-outline btn-small"
                           href="editar_usuario.php?id=<?php echo (int)$row['id_usuario']; ?>">Editar</a>
                        <?php if ((int)$row['id_usuario'] !== (int)$_SESSION['id_usuario']): ?>
                        <form method="POST" class="form-inline"
                              onsubmit="return confirm('¿Eliminar este usuario?');">
                            <?php echo csrf_campo(); ?>
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id_usuario" value="<?php echo (int)$row['id_usuario']; ?>">
                            <button type="submit" class="btn btn-danger btn-small">Eliminar</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>
</body>
</html>
