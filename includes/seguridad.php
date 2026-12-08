<?php
/**
 * includes/seguridad.php
 * Funciones compartidas de sesión, seguridad y validación de FilaCeroCR.
 * Se incluye al inicio de TODA página que use sesión:
 *     require_once __DIR__ . '/includes/seguridad.php';
 */

// ---------------------------------------------------------------
// Sesión segura
// ---------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,      // JavaScript no puede leer la cookie de sesión
        'samesite' => 'Lax',     // frena envíos cruzados desde otros sitios
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

date_default_timezone_set('America/Costa_Rica');

// Respaldo por si el servidor no tiene la extensión mbstring (XAMPP sí la trae).
if (!function_exists('mb_strlen')) {
    function mb_strlen($texto, $codificacion = null): int
    {
        return (int)preg_match_all('/./us', (string)$texto);
    }
}

const ROLES_VALIDOS  = ['administrador', 'profesional', 'cliente'];
const ESTADOS_CITA   = ['Pendiente', 'Confirmada', 'En atención', 'Finalizada', 'Cancelada'];

// ---------------------------------------------------------------
// Salida segura
// ---------------------------------------------------------------
/** Escapa cualquier valor (incluido NULL) para imprimirlo en HTML. */
function e($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

// ---------------------------------------------------------------
// Control de acceso por rol
// ---------------------------------------------------------------
/**
 * Exige sesión iniciada con alguno de los roles indicados.
 * @param string|array $roles       Rol o lista de roles permitidos.
 * @param string       $ruta_login  Ruta relativa a iniciar_sesion.php desde la página actual.
 */
function requerir_rol($roles, string $ruta_login): void
{
    $roles = (array)$roles;
    if (empty($_SESSION['id_usuario']) || !in_array($_SESSION['rol'] ?? '', $roles, true)) {
        header("Location: $ruta_login");
        exit();
    }
}

/** Ruta (desde la raíz del proyecto) a la que va cada rol después de iniciar sesión. */
function ruta_por_rol(string $rol): string
{
    switch ($rol) {
        case 'administrador': return 'administrador/panel_admin.php';
        case 'profesional':   return 'panel_profesional.php';
        case 'cliente':       return 'cliente/';
        default:              return 'iniciar_sesion.php';
    }
}

// ---------------------------------------------------------------
// Protección CSRF
// ---------------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Campo oculto que debe ir dentro de TODO formulario POST. */
function csrf_campo(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Detiene la petición si el token del formulario no coincide con el de la sesión. */
function csrf_validar(): void
{
    $enviado = $_POST['csrf_token'] ?? '';
    if (!is_string($enviado) || !hash_equals($_SESSION['csrf_token'] ?? '', $enviado)) {
        http_response_code(403);
        die('Solicitud no válida (token de seguridad incorrecto o vencido). '
          . 'Regrese a la página anterior, recárguela e intente de nuevo.');
    }
}

// ---------------------------------------------------------------
// Mensajes flash (se muestran una sola vez)
// ---------------------------------------------------------------
function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

/** Imprime y limpia los mensajes pendientes. tipo: 'exito' | 'error' */
function flash_mostrar(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    foreach ($_SESSION['flash'] as $f) {
        $clase = ($f['tipo'] === 'exito') ? 'exito' : 'error';
        echo "<div class='$clase'>" . e($f['mensaje']) . "</div>";
    }
    unset($_SESSION['flash']);
}

// ---------------------------------------------------------------
// Validación en servidor (cada función devuelve '' si es válido,
// o el texto del error)
// ---------------------------------------------------------------
function validar_nombre(string $nombre, string $campo = 'El nombre'): string
{
    $largo = mb_strlen($nombre);
    if ($largo < 2 || $largo > 100) {
        return "$campo debe tener entre 2 y 100 caracteres.";
    }
    if (!preg_match('/^[\p{L}\p{M}][\p{L}\p{M}\s.\'-]*$/u', $nombre)) {
        return "$campo solo puede contener letras, espacios, punto, guion y apóstrofe.";
    }
    return '';
}

function validar_correo(string $correo): string
{
    if ($correo === '' || mb_strlen($correo) > 100 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        return 'Ingrese un correo electrónico válido (máximo 100 caracteres).';
    }
    return '';
}

/** Teléfono de Costa Rica: 8 dígitos, con prefijo +506 opcional. */
function validar_telefono(string $telefono): string
{
    $limpio = preg_replace('/[\s\-]/', '', $telefono);
    if (!preg_match('/^(\+?506)?\d{8}$/', $limpio)) {
        return 'Ingrese un teléfono válido de 8 dígitos (ej.: 8888 0000).';
    }
    return '';
}

/** Deja solo los 8 dígitos del teléfono para guardarlo de forma uniforme. */
function normalizar_telefono(string $telefono): string
{
    $limpio = preg_replace('/[\s\-]/', '', $telefono);
    return substr(preg_replace('/^\+?506/', '', $limpio), -8);
}

function validar_contrasena(string $clave): string
{
    if (strlen($clave) < 8) {
        return 'La contraseña debe tener al menos 8 caracteres.';
    }
    if (strlen($clave) > 72) {
        return 'La contraseña no puede superar los 72 caracteres.';
    }
    if (!preg_match('/[A-Za-z]/', $clave) || !preg_match('/\d/', $clave)) {
        return 'La contraseña debe incluir al menos una letra y un número.';
    }
    return '';
}

function hash_contrasena(string $clave): string
{
    return password_hash($clave, PASSWORD_DEFAULT);
}

// ---------------------------------------------------------------
// Límite de intentos de inicio de sesión (por sesión de navegador)
// ---------------------------------------------------------------
const LOGIN_MAX_INTENTOS = 5;
const LOGIN_BLOQUEO_SEG  = 300;

/** Segundos que faltan para poder reintentar (0 = no bloqueado). */
function login_segundos_bloqueo(): int
{
    $hasta = $_SESSION['login_bloqueo_hasta'] ?? 0;
    return max(0, $hasta - time());
}

function login_registrar_fallo(): void
{
    $_SESSION['login_intentos'] = ($_SESSION['login_intentos'] ?? 0) + 1;
    if ($_SESSION['login_intentos'] >= LOGIN_MAX_INTENTOS) {
        $_SESSION['login_bloqueo_hasta'] = time() + LOGIN_BLOQUEO_SEG;
        $_SESSION['login_intentos'] = 0;
    }
}

function login_limpiar_fallos(): void
{
    unset($_SESSION['login_intentos'], $_SESSION['login_bloqueo_hasta']);
}

// ---------------------------------------------------------------
// Errores de base de datos frecuentes
// ---------------------------------------------------------------
/** true si el error es "valor duplicado" (llave única). */
function es_error_duplicado(mysqli_sql_exception $ex): bool
{
    return (int)$ex->getCode() === 1062;
}

/** true si no se pudo borrar/cambiar porque otros registros dependen de este. */
function es_error_fk(mysqli_sql_exception $ex): bool
{
    return in_array((int)$ex->getCode(), [1451, 1452], true);
}
