<?php
// DEPOSITOS Y RECOMPENSAS

require_once __DIR__ . "/../DANIELGV-inicio-registro-login/funciones.php";
require_once __DIR__ . "/maquinas.php";

date_default_timezone_set("America/Costa_Rica");

// Consultar historial de depósitos del ciudadano
function historialUsuario($correo)
{
    global $conexion;

    $historial = array();

    $stmt = $conexion->prepare(
        "SELECT d.fecha AS Fecha,
                u.correo AS Correo,
                u.codigo_qr AS CodigoQR,
                COALESCE(m.ubicacion, 'Simulador de máquina') AS Maquina,
                mt.nombre AS Material,
                d.cantidad AS Cantidad,
                d.recompensa / NULLIF(d.cantidad, 0) AS Valor,
                d.recompensa AS Recompensa
         FROM depositos d
         INNER JOIN usuarios u ON d.usuario_id = u.id
         INNER JOIN materiales mt ON d.material_id = mt.id
         LEFT JOIN maquinas m ON d.maquina_id = m.id
         WHERE u.correo = ?
         ORDER BY d.fecha DESC, d.id DESC"
    );

    $stmt->bind_param("s", $correo);
    $stmt->execute();

    $resultado = $stmt->get_result();

    while ($fila = $resultado->fetch_assoc()) {
        array_push($historial, $fila);
    }

    $stmt->close();

    return $historial;
}

// Obtener información actualizada del ciudadano
function obtenerUsuarioActual($correo)
{
    return buscarUsuarioPorCorreo($correo);
}

// Consultar solicitudes de retiro del ciudadano
function retirosUsuario($correo)
{
    global $conexion;

    $retiros = array();

    $stmt = $conexion->prepare(
        "SELECT r.fecha AS Fecha,
                u.correo AS Correo,
                r.metodo AS Metodo,
                r.destino AS Destino,
                r.monto AS Monto,
                r.estado AS Estado
         FROM solicitudes_retiro r
         INNER JOIN usuarios u ON r.usuario_id = u.id
         WHERE u.correo = ?
         ORDER BY r.fecha DESC, r.id DESC"
    );

    $stmt->bind_param("s", $correo);
    $stmt->execute();

    $resultado = $stmt->get_result();

    while ($fila = $resultado->fetch_assoc()) {
        array_push($retiros, $fila);
    }

    $stmt->close();

    return $retiros;
}

// Calcular saldo disponible para solicitar retiro
function saldoDisponibleParaRetiro($correo, $saldo)
{
    $pendiente = 0;

    foreach (retirosUsuario($correo) as $retiro) {
        if ($retiro["Estado"] === "Pendiente") {
            $pendiente = $pendiente + $retiro["Monto"];
        }
    }

    return max(0, $saldo - $pendiente);
}