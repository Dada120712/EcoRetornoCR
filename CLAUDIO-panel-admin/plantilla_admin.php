<?php

function escaparAdmin(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function colonesAdmin(int|float $monto, int $decimales = 0): string
{
    return '₡' . number_format($monto, $decimales, ',', '.');
}

function enteroAdmin(mixed $valor, int $minimo = 1): ?int
{
    $numero = filter_var($valor, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => $minimo, 'max_range' => 2147483647],
    ]);
    return $numero === false ? null : $numero;
}

function textoAdmin(mixed $valor, int $maximo): ?string
{
    $texto = is_string($valor) ? trim($valor) : '';
    if ($texto === '' || !mb_check_encoding($texto, 'UTF-8') || mb_strlen($texto, 'UTF-8') > $maximo) {
        return null;
    }
    return $texto;
}

function confirmarCambioAdmin(string $pagina, string $mensaje): never
{
    $_SESSION['aviso_admin'][$pagina] = $mensaje;
    header('Location: ' . $pagina, true, 303);
    exit;
}

function abrirPaginaAdmin(string $titulo, string $pagina, string $error = ''): void
{
    $aviso = $_SESSION['aviso_admin'][$pagina] ?? '';
    unset($_SESSION['aviso_admin'][$pagina]);

    $enlaces = [
        'panel_admin.php' => 'Panel',
        'usuarios.php' => 'Usuarios',
        'maquinas.php' => 'Máquinas',
        'materiales.php' => 'Materiales',
        'recompensas.php' => 'Recompensas',
        'depositos.php' => 'Depósitos',
        'solicitudes.php' => 'Solicitudes',
    ];
    ?>
<!DOCTYPE html>
<html lang="es-CR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escaparAdmin($titulo) ?> | EcoRetorno CR</title>
    <link rel="stylesheet" href="../DANIELGV-inicio-registro-login/css/estilos.css">
    <link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="contenedor admin">
    <header>
        <div>
            <p>Administración municipal · EcoRetorno CR</p>
            <h1><?= escaparAdmin($titulo) ?></h1>
        </div>
        <form method="post" action="<?= escaparAdmin($pagina) ?>">
            <input type="hidden" name="token" value="<?= escaparAdmin($_SESSION['token_admin']) ?>">
            <button class="btn btn-cerrar" type="submit" name="accion" value="cerrar_sesion">Cerrar sesión</button>
        </form>
    </header>

    <nav aria-label="Menú del administrador">
        <ul>
            <?php foreach ($enlaces as $ruta => $nombre): ?>
                <li>
                    <a href="<?= escaparAdmin($ruta) ?>"<?= $pagina === $ruta ? ' aria-current="page"' : '' ?>>
                        <?= escaparAdmin($nombre) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <main>
        <?php if ($error !== ''): ?>
            <p class="alerta alerta-error" role="alert"><?= escaparAdmin($error) ?></p>
        <?php endif; ?>
        <?php if ($aviso !== ''): ?>
            <p class="alerta alerta-exito" role="status"><?= escaparAdmin($aviso) ?></p>
        <?php endif; ?>
    <?php
}

function cerrarPaginaAdmin(): void
{
    ?>
    </main>
</div>
</body>
</html>
    <?php
}
