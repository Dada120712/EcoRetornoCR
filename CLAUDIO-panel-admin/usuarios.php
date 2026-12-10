<?php

require_once __DIR__ . '/proteger_admin.php';

$usuarios = $conexion->query(
    'SELECT nombre, correo, telefono, codigo_qr, rol, saldo FROM usuarios ORDER BY nombre, id'
)->fetch_all(MYSQLI_ASSOC);

abrirPaginaAdmin('Usuarios', 'usuarios.php');
?>

<section class="tarjeta">
    <h2>Usuarios registrados (<?= count($usuarios) ?>)</h2>

    <?php if (!$usuarios): ?>
        <p class="vacio">Aún no hay usuarios registrados.</p>
    <?php else: ?>
        <div class="tabla-scroll">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Nombre</th><th scope="col">Correo</th><th scope="col">Teléfono</th>
                        <th scope="col">Código QR</th><th scope="col">Rol</th><th scope="col" class="numero">Saldo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $usuario): ?>
                        <tr>
                            <td><?= escaparAdmin($usuario['nombre']) ?></td>
                            <td><?= escaparAdmin($usuario['correo']) ?></td>
                            <td><?= escaparAdmin($usuario['telefono']) ?></td>
                            <td><?= escaparAdmin($usuario['codigo_qr']) ?></td>
                            <td><?= escaparAdmin($usuario['rol']) ?></td>
                            <td class="numero"><?= colonesAdmin((int) $usuario['saldo']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php cerrarPaginaAdmin(); ?>
