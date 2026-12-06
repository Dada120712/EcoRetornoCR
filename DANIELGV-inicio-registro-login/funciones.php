<?php

//1. En esta va el manejador de errores que es persoalizado

set_error_handler(function ($nivel, $mensaje, $archivo, $linea) {
    throw new ErrorException($mensaje, 0, $nivel, $archivo, $linea);
});


// 2. Aqui van las contantes con las rutas


// Los usuarios ahora están en MySQL. Los .txt de depósitos y retiros siguen en datos/.
define("DIR_DATOS", __DIR__ . "/datos");

// conexion a la base de datos (queda en la variable $conexion)
require_once __DIR__ . "/conexion.php";


//3.Aqui validamos el correo

function validarCorreo($correo)
{
    return filter_var($correo, FILTER_VALIDATE_EMAIL) !== false;
}


//4.En esta parte LO QUE HICIMOS FUE GUARDAR UN MENSAJE EN LA SESIÓN

function mensaje($tipo, $texto)
{
    $_SESSION["mensaje"] = array("tipo" => $tipo, "texto" => $texto);
}


//5. en esta función lo que hacemos el codigo qr, para cada persona o usuario.


function generarCodigoUsuario($correo)
{
   
    return "ECR-" . strtoupper(substr(md5($correo . uniqid()), 0, 8));
}


//6.En este punto lo que se hace es validar toda la info de cada persona que vaya a registrarse

function validarRegistro($datos)
{
    $nombre     = trim($datos["nombre"] ?? "");
    $correo     = trim($datos["correo"] ?? "");
    $telefono   = trim($datos["telefono"] ?? "");
    $contraseña = trim($datos["contraseña"] ?? "");

    //el nombre tiene que tener x lo menos 6 caracteres, si no es un error
    if (strlen($nombre) < 6) {
        throw new Exception("El nombre no puede tener menos de 6 caracteres!!");
    }

    // en este el correo tiene que tener un formato valido y real, con el @
    if (!validarCorreo($correo)) {
        throw new Exception("El formato de correo no es valido");
    }

    //en el telefono, solo puede tener numeros y guiones, y que este entre 8 y 15 caracteres.
    if (!preg_match('/^[0-9\-\s]{8,15}$/', $telefono)) {
        throw new Exception("El teléfono debe tener entre 8 y 15 dígitos.");
    }

    // la contraseña por su parte tiene que ser fuerte entonces mínimo 10carac.
    if (strlen($contraseña) < 10) {
        throw new Exception("La contraseña debe tener al menos 10 caracteres., ya que debe de ser una contraseña fuerte.");
    }

    // Función de la flecha.
    $formatear = fn($t) => mb_convert_case($t, MB_CASE_TITLE, "UTF-8");

    
    return array(
        "Nombre"     => $formatear($nombre),
        "Correo"     => strtolower($correo),
        "Telefono"   => $telefono,
        "Contraseña" => $contraseña,
        "Saldo"      => 0
    );
}


//7. aqui hacemos lo mismo que el de registrase, pero para los datos de incio de sesión.

function validarLogin($datos)
{
    $correo     = trim($datos["correo"] ?? "");
    $contraseña = trim($datos["contraseña"] ?? "");

    if ($correo === "" || $contraseña === "") {
        throw new Exception("Debe completar correo y contraseña.");
    }

    return array("Correo" => strtolower($correo), "Contraseña" => $contraseña);
}


//8. Convierte una fila de la tabla usuarios al arreglo que usan todos los módulos.
function filaAUsuario($fila)
{
    return array(
        "Nombre"     => $fila["nombre"],
        "Correo"     => $fila["correo"],
        "Telefono"   => $fila["telefono"],
        "Contraseña" => $fila["contrasena"],
        "CodigoQR"   => $fila["codigo_qr"],
        "Saldo"      => (int)$fila["saldo"],
        "Rol"        => $fila["rol"]
    );
}


//9. Lee todos los usuarios desde MySQL.
function leerUsuarios()
{
    global $conexion;

    $usuarios = array();
    $resultado = $conexion->query("SELECT * FROM usuarios ORDER BY id");

    while ($fila = $resultado->fetch_assoc()) {
        array_push($usuarios, filaAUsuario($fila));
    }

    return $usuarios;
}


//10. Busca un usuario por correo (consulta con ? para que sea seguro).
function buscarUsuarioPorCorreo($correo, $usuarios = null)
{
    global $conexion;

    $stmt = $conexion->prepare("SELECT * FROM usuarios WHERE correo = ?");
    $stmt->bind_param("s", $correo);
    $stmt->execute();

    $fila = $stmt->get_result()->fetch_assoc();

    return $fila ? filaAUsuario($fila) : null;
}


//11. Guarda un usuario nuevo (la contraseña se guarda encriptada, nunca en texto normal).
function registrarUsuario($u)
{
    global $conexion;

    $hash = password_hash($u["Contraseña"], PASSWORD_DEFAULT);
    $rol = "ciudadano";

    $stmt = $conexion->prepare(
        "INSERT INTO usuarios (nombre, correo, telefono, contrasena, codigo_qr, saldo, rol)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("sssssis", $u["Nombre"], $u["Correo"], $u["Telefono"],
        $hash, $u["CodigoQR"], $u["Saldo"], $rol);
    $stmt->execute();
}


//12. Guarda los saldos. La usa el simulador de Sebastián (mismo nombre que antes).
function guardarUsuarios($usuarios)
{
    global $conexion;

    $stmt = $conexion->prepare("UPDATE usuarios SET saldo = ? WHERE correo = ?");

    foreach ($usuarios as $u) {
        $stmt->bind_param("is", $u["Saldo"], $u["Correo"]);
        $stmt->execute();
    }
}


//13. Descuenta saldo cuando el admin aprueba un retiro (la usa el panel de Claudio).
function descontarSaldo($correo, $monto)
{
    global $conexion;

    $stmt = $conexion->prepare(
        "UPDATE usuarios SET saldo = saldo - ? WHERE correo = ? AND saldo >= ?"
    );
    $stmt->bind_param("isi", $monto, $correo, $monto);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        throw new Exception("El ciudadano no tiene saldo suficiente.");
    }
}


//14. Revisa si la contraseña escrita coincide con la guardada.
function contrasenaCorrecta($escrita, $guardada)
{
    return password_verify($escrita, $guardada);
}


//15. Lee las máquinas desde MySQL (con el nombre del cantón de su municipalidad).
function leerMaquinasBD()
{
    global $conexion;

    $maquinas = array();
    $resultado = $conexion->query(
        "SELECT m.id, mu.nombre AS municipalidad, m.ubicacion, m.estado
         FROM maquinas m
         INNER JOIN municipalidades mu ON mu.id = m.municipalidad_id
         ORDER BY m.id"
    );

    while ($fila = $resultado->fetch_assoc()) {
        array_push($maquinas, array(
            "Canton"    => str_replace("Municipalidad de ", "", $fila["municipalidad"]),
            "Ubicacion" => $fila["ubicacion"],
            "Estado"    => $fila["estado"]
        ));
    }

    return $maquinas;
}
