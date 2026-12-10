<?php

require_once __DIR__ . '/proteger_admin.php';

$materiales = $conexion->query('SELECT nombre, valor FROM materiales ORDER BY nombre, id')
    ->fetch_all(MYSQLI_ASSOC);

abrirPaginaAdmin('Recompensas', 'recompensas.php');
?>

<section class="tarjeta">
    <h2>Recompensas por material</h2>

    <?php if (!$materiales): ?>
        <p class="vacio">Aún no hay materiales registrados.</p>
    <?php else: ?>
        <div class="tabla-scroll">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Material</th>
                        <th scope="col" class="numero">Valor por unidad</th>
                        <th scope="col" class="numero">Total por 10 unidades</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($materiales as $material): ?>
                        <tr>
                            <td><?= escaparAdmin($material['nombre']) ?></td>
                            <td class="numero"><?= colonesAdmin((int) $material['valor']) ?></td>
                            <td class="numero"><?= colonesAdmin((int) $material['valor'] * 10) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <div class="fila-botones">
        <a class="btn btn-primario" href="materiales.php">Administrar recompensas</a>
    </div>
</section>

<?php cerrarPaginaAdmin(); ?>
