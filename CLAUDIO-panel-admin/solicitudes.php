<?php

require_once __DIR__ . '/proteger_admin.php';
require_once __DIR__ . '/../DANIELGV-inicio-registro-login/funciones.php';

function resolverRetiroAdmin(mysqli $conexion, int $id, string $nuevoEstado): void
{
    $conexion->begin_transaction();
    try {
        $consulta = $conexion->prepare(
            'SELECT r.monto, r.estado, u.correo
             FROM solicitudes_retiro r
             INNER JOIN usuarios u ON u.id = r.usuario_id
             WHERE r.id = ? FOR UPDATE'
        );
        $consulta->bind_param('i', $id);
        $consulta->execute();
        $retiro = $consulta->get_result()->fetch_assoc();
        $consulta->close();

        if (!$retiro || $retiro['estado'] !== 'Pendiente') {
            throw new DomainException('La solicitud ya fue procesada o no existe.');
        }

        if ($nuevoEstado === 'Aprobada') {
            $monto = (int) $retiro['monto'];
            if ($monto <= 0) {
                throw new DomainException('La solicitud debe tener un monto mayor que cero.');
            }
            descontarSaldo($retiro['correo'], $monto);
        }

        $consulta = $conexion->prepare('UPDATE solicitudes_retiro SET estado = ? WHERE id = ?');
        $consulta->bind_param('si', $nuevoEstado, $id);
        $consulta->execute();

        $conexion->commit();
    } catch (Throwable $e) {
        $conexion->rollback();
        throw $e;
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $id = enteroAdmin($_POST['id'] ?? null);

    try {
        if ($id === null || !in_array($accion, ['aprobar', 'rechazar'], true)) {
            throw new DomainException('Seleccione una solicitud y una acción válida.');
        }

        $nuevoEstado = $accion === 'aprobar' ? 'Aprobada' : 'Rechazada';
        resolverRetiroAdmin($conexion, $id, $nuevoEstado);
        confirmarCambioAdmin('solicitudes.php', 'Solicitud ' . strtolower($nuevoEstado) . '.');
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        $error = 'No se pudo actualizar la solicitud. Inténtelo de nuevo.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$solicitudes = $conexion->query(
    'SELECT r.id, r.fecha, r.metodo, r.destino, r.monto, r.estado, u.nombre, u.correo
     FROM solicitudes_retiro r
     INNER JOIN usuarios u ON u.id = r.usuario_id
     ORDER BY r.fecha DESC, r.id DESC'
)->fetch_all(MYSQLI_ASSOC);

$totales = array_count_values(array_column($solicitudes, 'estado'));

abrirPaginaAdmin('Solicitudes de retiro', 'solicitudes.php', $error);
?>

<section class="tarjeta">
    <h2>Resumen de solicitudes</h2>
    <dl class="resumen">
        <div><dt>Total</dt><dd><?= count($solicitudes) ?></dd></div>
        <div><dt>Pendientes</dt><dd><?= $totales['Pendiente'] ?? 0 ?></dd></div>
        <div><dt>Aprobadas</dt><dd><?= $totales['Aprobada'] ?? 0 ?></dd></div>
        <div><dt>Rechazadas</dt><dd><?= $totales['Rechazada'] ?? 0 ?></dd></div>
    </dl>
</section>

<section class="tarjeta">
    <h2>Solicitudes registradas</h2>

    <?php if (!$solicitudes): ?>
        <p class="vacio">Aún no hay solicitudes de retiro en la base de datos.</p>
    <?php else: ?>
        <div class="tabla-scroll">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Solicitud</th><th scope="col">Ciudadano</th><th scope="col">Método</th>
                        <th scope="col">Destino</th><th scope="col" class="numero">Monto</th>
                        <th scope="col">Estado</th><th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($solicitudes as $solicitud): ?>
                        <tr>
                            <td>
                                #<?= (int) $solicitud['id'] ?>
                                <span class="secundario"><?= escaparAdmin($solicitud['fecha']) ?></span>
                            </td>
                            <td>
                                <?= escaparAdmin($solicitud['nombre']) ?>
                                <span class="secundario"><?= escaparAdmin($solicitud['correo']) ?></span>
                            </td>
                            <td><?= escaparAdmin($solicitud['metodo']) ?></td>
                            <td><?= escaparAdmin($solicitud['destino']) ?></td>
                            <td class="numero"><?= colonesAdmin((int) $solicitud['monto']) ?></td>
                            <td>
                                <span class="etiqueta <?= $solicitud['estado'] === 'Aprobada' ? 'etiqueta-ok' : 'etiqueta-no' ?>">
                                    <?= escaparAdmin($solicitud['estado']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($solicitud['estado'] === 'Pendiente'): ?>
                                    <form class="acciones-tabla" method="post" action="solicitudes.php">
                                        <input type="hidden" name="token" value="<?= escaparAdmin($_SESSION['token_admin']) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $solicitud['id'] ?>">
                                        <button class="btn btn-primario" type="submit" name="accion" value="aprobar"
                                                onclick="return confirm('¿Aprobar este retiro y descontar el monto del saldo?');">Aprobar</button>
                                        <button class="btn btn-peligro" type="submit" name="accion" value="rechazar"
                                                onclick="return confirm('¿Rechazar este retiro?');">Rechazar</button>
                                    </form>
                                <?php else: ?>
                                    <span class="secundario">Procesada</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php cerrarPaginaAdmin(); ?>
