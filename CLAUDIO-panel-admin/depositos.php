<?php

require_once __DIR__ . '/proteger_admin.php';

$depositos = $conexion->query(
    "SELECT d.fecha, u.nombre, u.correo, u.codigo_qr,
            COALESCE(m.ubicacion, 'Simulador de máquina') AS maquina,
            mt.nombre AS material, d.cantidad, d.recompensa
     FROM depositos d
     INNER JOIN usuarios u ON u.id = d.usuario_id
     INNER JOIN materiales mt ON mt.id = d.material_id
     LEFT JOIN maquinas m ON m.id = d.maquina_id
     ORDER BY d.fecha DESC, d.id DESC"
)->fetch_all(MYSQLI_ASSOC);

$totalUnidades = array_sum(array_column($depositos, 'cantidad'));
$totalRecompensas = array_sum(array_column($depositos, 'recompensa'));

abrirPaginaAdmin('Depósitos', 'depositos.php');
?>

<section class="tarjeta">
    <h2>Resumen de depósitos</h2>
    <dl class="resumen">
        <div><dt>Depósitos registrados</dt><dd><?= count($depositos) ?></dd></div>
        <div><dt>Unidades recicladas</dt><dd><?= $totalUnidades ?></dd></div>
        <div><dt>Recompensas generadas</dt><dd><?= colonesAdmin($totalRecompensas) ?></dd></div>
    </dl>
</section>

<section class="tarjeta">
    <h2>Historial de depósitos</h2>

    <?php if (!$depositos): ?>
        <p class="vacio">Aún no hay depósitos registrados en la base de datos.</p>
    <?php else: ?>
        <div class="tabla-scroll">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Fecha</th><th scope="col">Ciudadano</th>
                        <th scope="col">Código QR</th><th scope="col">Máquina</th>
                        <th scope="col">Material</th><th scope="col" class="numero">Cantidad</th>
                        <th scope="col" class="numero">Valor unitario</th><th scope="col" class="numero">Recompensa</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($depositos as $deposito): ?>
                        <?php $valorUnitario = $deposito['cantidad'] > 0 ? $deposito['recompensa'] / $deposito['cantidad'] : null; ?>
                        <tr>
                            <td><?= escaparAdmin($deposito['fecha']) ?></td>
                            <td>
                                <?= escaparAdmin($deposito['nombre']) ?>
                                <span class="secundario"><?= escaparAdmin($deposito['correo']) ?></span>
                            </td>
                            <td><?= escaparAdmin($deposito['codigo_qr']) ?></td>
                            <td><?= escaparAdmin($deposito['maquina']) ?></td>
                            <td><?= escaparAdmin($deposito['material']) ?></td>
                            <td class="numero"><?= (int) $deposito['cantidad'] ?></td>
                            <td class="numero"><?= $valorUnitario === null ? '—' : colonesAdmin($valorUnitario, 2) ?></td>
                            <td class="numero"><?= colonesAdmin((int) $deposito['recompensa']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php cerrarPaginaAdmin(); ?>
