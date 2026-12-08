# FilaCeroCR
Proyecto Ambiente Web Cliente Servidor - SC502

Aplicación web para la gestión de citas de pequeños negocios (PHP + MySQL/MariaDB).

## Instalación

1. Copie la carpeta del proyecto a `htdocs` de XAMPP y encienda Apache y MySQL.
2. Cree la base de datos:
   - **Base nueva:** importe `database/filacerocr.sql` (phpMyAdmin > Importar).
   - **Ya tiene la base con datos:** haga un respaldo e importe `database/migracion.sql`.
3. Si su MySQL no usa el puerto 3307, copie `config.local.example.php` como
   `config.local.php` y ajuste puerto/usuario/contraseña (ese archivo no se sube a Git).
4. Abra `http://localhost/FilaCeroCR/`.

### Cuentas de prueba (contraseña `1234`)
| Rol | Correo |
|---|---|
| Administrador | admin@filacero.com |
| Profesional | pro@filacero.com |
| Cliente | cliente@filacero.com |

Los clientes nuevos se crean desde `registro.php`.

## Guía para el equipo (cómo usar lo que ya existe)

Toda página que use sesión empieza así (ajustar la ruta según la carpeta):

```php
require_once __DIR__ . '/../includes/seguridad.php';
requerir_rol('cliente', '../iniciar_sesion.php');   // 'administrador' | 'profesional' | 'cliente'
require_once __DIR__ . '/../conexion.php';
```

| Necesito... | Uso |
|---|---|
| Imprimir un dato en HTML | `<?php echo e($valor); ?>` (nunca imprimir datos sin `e()`) |
| Formulario POST | poner `<?php echo csrf_campo(); ?>` dentro y `csrf_validar();` al inicio del procesamiento |
| Mostrar mensaje tras una acción | `flash('exito', '...')` / `flash('error', '...')` y `flash_mostrar();` en la vista |
| Saber quién es el usuario | `$_SESSION['id_usuario']`, `$_SESSION['nombre']`, `$_SESSION['rol']` |
| Validar datos | `validar_nombre`, `validar_correo`, `validar_telefono`, `validar_contrasena` |
| Cuenta de cliente -> su registro | `SELECT id_cliente FROM clientes WHERE id_usuario = ?` con `$_SESSION['id_usuario']` |
| Detectar error de llave única / FK | `es_error_duplicado($ex)` / `es_error_fk($ex)` dentro de `catch (mysqli_sql_exception $ex)` |

Reglas del proyecto:
- **Nada de borrar o modificar por enlace (GET).** Siempre formulario POST con token CSRF.
- Consultas siempre con `prepare()` y parámetros.
- Contraseñas siempre con `hash_contrasena()` / `password_verify()`.
- Los errores de MySQL lanzan excepciones (`mysqli_sql_exception`): use `try/catch` en operaciones que puedan fallar.

## Modelo de datos (resumen de cambios)
- `negocios` (nueva) · `usuarios.id_negocio` · `clientes.id_usuario` (cuenta ↔ cliente)
- `servicios.id_negocio` y `servicios.precio`
- `horarios`: llave única (profesional, fecha, hora)
- `citas.id_horario` y `citas.nota`; el estado es `ENUM('Pendiente','Confirmada','En atención','Finalizada','Cancelada')`
- Contraseñas en `VARCHAR(255)` con hash bcrypt.
