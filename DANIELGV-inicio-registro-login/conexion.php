<?php

$host = "localhost";
$user = "root";
$password = "";
$db = "ecoretorno_cr";

try {

    $conexion = new mysqli($host, $user, $password, $db);
    $conexion->set_charset("utf8mb4");

} catch (Exception $e) {

    exit("❌ Error de conexión con la base de datos: " . $e->getMessage()
        . "<br>Revise que MySQL esté encendido en XAMPP y que ya importó base_datos/ecoretorno.sql");
}
