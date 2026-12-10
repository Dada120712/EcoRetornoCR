<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Cache-Control: no-store');

$usuarioSesion = $_SESSION['usuario'] ?? null;
$correoSesion = $usuarioSesion['Correo'] ?? null;
if (!is_string($correoSesion) || $correoSesion === '') {
    header('Location: ../DANIELGV-inicio-registro-login/login.php');
    exit;
}

function denegarAccesoAdmin(): void
{
    http_response_code(403);
    exit('Acceso denegado. Se requiere el rol de administrador.');
}

if (($usuarioSesion['Rol'] ?? null) !== 'admin') {
    denegarAccesoAdmin();
}

$_SESSION['token_admin'] ??= bin2hex(random_bytes(32));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $token = $_POST['token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['token_admin'], $token)) {
        http_response_code(403);
        exit('El formulario venció. Recargue la página y vuelva a intentarlo.');
    }

    if (($_POST['accion'] ?? '') === 'cerrar_sesion') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $cookie['path'],
                $cookie['domain'], $cookie['secure'], $cookie['httponly']);
        }
        session_destroy();
        header('Location: ../DANIELGV-inicio-registro-login/index.php', true, 303);
        exit;
    }
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../DANIELGV-inicio-registro-login/conexion.php';

// El correo identifica al usuario de la sesión. El rol vigente se confirma en MySQL.
$consultaRol = $conexion->prepare('SELECT rol FROM usuarios WHERE correo = ?');
$consultaRol->bind_param('s', $correoSesion);
$consultaRol->execute();
$cuentaActual = $consultaRol->get_result()->fetch_assoc();
$consultaRol->close();

if (($cuentaActual['rol'] ?? null) !== 'admin') {
    denegarAccesoAdmin();
}

require_once __DIR__ . '/plantilla_admin.php';
