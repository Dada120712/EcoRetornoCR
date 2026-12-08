<?php

// Consultar las máquinas de reciclaje desde MySQL

require_once __DIR__ . "/../DANIELGV-inicio-registro-login/funciones.php";

function obtenerMaquinas()
{
    return leerMaquinasBD();
}