<?php

require_once __DIR__ . "/../DANIELGV-inicio-registro-login/funciones.php";
date_default_timezone_set("America/Costa_Rica");


// lee los materiales desde mysql con lo que paga cada uno por unidad

function leerMaterialesSimulador()
{
    global $conexion;

    $materiales = array();
    $resultado = $conexion->query("SELECT nombre, valor FROM materiales ORDER BY id");

    while ($fila = $resultado->fetch_assoc()) {
        array_push($materiales, array(
            "Nombre" => $fila["nombre"],
            "Valor"  => (int)$fila["valor"]
        ));
    }

    return $materiales;
}


// aca la maquina identifica al ciudadano con su codigo

function buscarCiudadanoPorCodigo($codigo, $usuarios = null)
{
    global $conexion;

    $stmt = $conexion->prepare("SELECT * FROM usuarios WHERE codigo_qr = ? AND rol = 'ciudadano'");
    $stmt->bind_param("s", $codigo);
    $stmt->execute();

    $fila = $stmt->get_result()->fetch_assoc();

    return $fila ? filaAUsuario($fila) : null;
}


// registra el deposito y suma la recompensa al saldo en una sola transaccion

function registrarDepositoSimulador($codigo, $material, $cantidad)
{
    global $conexion;

    if (!is_int($cantidad) || $cantidad <= 0) {
        throw new Exception("La cantidad debe ser un número entero mayor que cero.");
    }

    $conexion->begin_transaction();

    try {
        // busca el material que eligieron
        $stmt = $conexion->prepare("SELECT id, valor FROM materiales WHERE nombre = ?");
        $stmt->bind_param("s", $material);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();

        if (!$fila) {
            throw new Exception("El material seleccionado no es válido.");
        }

        $materialId = (int)$fila["id"];
        $valor = (int)$fila["valor"];

        // busca al ciudadano por el codigo
        $stmt = $conexion->prepare("SELECT id, correo FROM usuarios WHERE codigo_qr = ? AND rol = 'ciudadano' FOR UPDATE");
        $stmt->bind_param("s", $codigo);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();

        if (!$fila) {
            throw new Exception("No se encontró ningún ciudadano con ese código.");
        }

        $usuarioId = (int)$fila["id"];
        $correo = $fila["correo"];

        // la recompensa es el valor del material por la cantidad
        $recompensa = $cantidad * $valor;

        $stmt = $conexion->prepare(
            "INSERT INTO depositos (usuario_id, maquina_id, material_id, cantidad, recompensa)
             VALUES (?, NULL, ?, ?, ?)"
        );
        $stmt->bind_param("iiii", $usuarioId, $materialId, $cantidad, $recompensa);
        $stmt->execute();

        $stmt = $conexion->prepare("UPDATE usuarios SET saldo = saldo + ? WHERE id = ?");
        $stmt->bind_param("ii", $recompensa, $usuarioId);
        $stmt->execute();

        $stmt = $conexion->prepare("SELECT saldo FROM usuarios WHERE id = ?");
        $stmt->bind_param("i", $usuarioId);
        $stmt->execute();
        $saldo = (int)$stmt->get_result()->fetch_assoc()["saldo"];

        $conexion->commit();

    } catch (Exception $e) {
        $conexion->rollback();
        throw $e;
    }

    return array(
        "Recompensa" => $recompensa,
        "Saldo"      => $saldo,
        "Correo"     => $correo
    );
}


// lee todas las solicitudes de retiro desde mysql

function leerSolicitudes()
{
    global $conexion;

    $solicitudes = array();

    $resultado = $conexion->query(
        "SELECT r.id, r.fecha, u.correo, r.metodo, r.destino, r.monto, r.estado
         FROM solicitudes_retiro r
         INNER JOIN usuarios u ON u.id = r.usuario_id
         ORDER BY r.id"
    );

    while ($fila = $resultado->fetch_assoc()) {
        array_push($solicitudes, array(
            "Id"      => (int)$fila["id"],
            "Fecha"   => $fila["fecha"],
            "Correo"  => $fila["correo"],
            "Metodo"  => $fila["metodo"],
            "Destino" => $fila["destino"],
            "Monto"   => (int)$fila["monto"],
            "Estado"  => $fila["estado"]
        ));
    }

    return $solicitudes;
}


// historial de un ciudadano, mas nuevas primero

function solicitudesDeUsuario($correo)
{
    global $conexion;

    $lista = array();

    $stmt = $conexion->prepare(
        "SELECT r.id, r.fecha, u.correo, r.metodo, r.destino, r.monto, r.estado
         FROM solicitudes_retiro r
         INNER JOIN usuarios u ON u.id = r.usuario_id
         WHERE u.correo = ?
         ORDER BY r.fecha DESC, r.id DESC"
    );
    $stmt->bind_param("s", $correo);
    $stmt->execute();

    $resultado = $stmt->get_result();

    while ($fila = $resultado->fetch_assoc()) {
        array_push($lista, array(
            "Id"      => (int)$fila["id"],
            "Fecha"   => $fila["fecha"],
            "Correo"  => $fila["correo"],
            "Metodo"  => $fila["metodo"],
            "Destino" => $fila["destino"],
            "Monto"   => (int)$fila["monto"],
            "Estado"  => $fila["estado"]
        ));
    }

    return $lista;
}


// saldo disponible es el saldo menos lo que ya esta pendiente de retiro

function saldoDisponible($correo, $saldo)
{
    global $conexion;

    $stmt = $conexion->prepare(
        "SELECT COALESCE(SUM(r.monto), 0) AS pendiente
         FROM solicitudes_retiro r
         INNER JOIN usuarios u ON u.id = r.usuario_id
         WHERE u.correo = ? AND r.estado = 'Pendiente'"
    );
    $stmt->bind_param("s", $correo);
    $stmt->execute();

    $pendiente = (int)$stmt->get_result()->fetch_assoc()["pendiente"];

    return max(0, $saldo - $pendiente);
}


// valida y guarda la solicitud de retiro (ficticia).

function registrarSolicitudRetiro($correo, $metodo, $destino, $monto)
{
    global $conexion;

    if ($metodo !== "SINPE Móvil" && $metodo !== "Transferencia bancaria") {
        throw new Exception("Debe seleccionar un método de retiro.");
    }

    $destino = trim($destino);

    if ($destino === "" || strlen($destino) > 40) {
        throw new Exception("Ingrese un destino válido.");
    }

    if ($metodo === "SINPE Móvil" && !preg_match('/^[0-9]{8}$/', $destino)) {
        throw new Exception("Para SINPE Móvil digite un número de 8 dígitos.");
    }

    if ($metodo === "Transferencia bancaria" && !preg_match('/^CR[0-9]{20}$/i', $destino)) {
        throw new Exception("Digite un IBAN de Costa Rica válido.");
    }

    if (!is_int($monto) || $monto <= 0) {
        throw new Exception("El monto debe ser un número entero mayor que cero.");
    }

    $usuario = buscarUsuarioPorCorreo($correo);

    if ($usuario === null) {
        throw new Exception("No se encontró el usuario.");
    }

    $disponible = saldoDisponible($correo, $usuario["Saldo"]);

    if ($monto > $disponible) {
        throw new Exception("El saldo disponible es insuficiente.");
    }

    // queda guardada como pendiente
    $destino = strtoupper($destino);

    $stmt = $conexion->prepare(
        "INSERT INTO solicitudes_retiro (usuario_id, metodo, destino, monto, estado)
         SELECT id, ?, ?, ?, 'Pendiente' FROM usuarios WHERE correo = ?"
    );
    $stmt->bind_param("ssis", $metodo, $destino, $monto, $correo);
    $stmt->execute();

    if ($stmt->affected_rows !== 1) {
        throw new Exception("No se pudo guardar la solicitud.");
    }
}
