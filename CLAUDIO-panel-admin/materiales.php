<?php

require_once __DIR__ . '/proteger_admin.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $id = enteroAdmin($_POST['id'] ?? null);

    try {
        if ($accion === 'eliminar' && $id !== null) {
            $consulta = $conexion->prepare('DELETE FROM materiales WHERE id = ?');
            $consulta->bind_param('i', $id);
            $consulta->execute();
            if ($consulta->affected_rows === 0) {
                throw new DomainException('El material ya no está registrado.');
            }
            confirmarCambioAdmin('materiales.php', 'Material eliminado.');
        }

        if ($accion !== 'agregar' && ($accion !== 'editar' || $id === null)) {
            throw new DomainException('Seleccione una acción válida para el material.');
        }

        $valor = enteroAdmin($_POST['valor'] ?? null, 0);
        if ($valor === null) {
            throw new DomainException('Ingrese un valor entero en colones mayor o igual a cero, de hasta 2.147.483.647.');
        }

        if ($accion === 'agregar') {
            $nombre = textoAdmin($_POST['nombre'] ?? null, 50);
            if ($nombre === null) {
                throw new DomainException('Ingrese un nombre de hasta 50 caracteres.');
            }
            $consulta = $conexion->prepare('INSERT INTO materiales (nombre, valor) VALUES (?, ?)');
            $consulta->bind_param('si', $nombre, $valor);
            $consulta->execute();
            confirmarCambioAdmin('materiales.php', 'Material registrado.');
        }

        $consulta = $conexion->prepare('UPDATE materiales SET valor = ? WHERE id = ?');
        $consulta->bind_param('ii', $valor, $id);
        $consulta->execute();
        if ($consulta->affected_rows === 0) {
            confirmarCambioAdmin('materiales.php', 'Sin cambios en la recompensa.');
        }
        confirmarCambioAdmin('materiales.php', 'Recompensa actualizada.');
    } catch (DomainException $e) {
        $error = $e->getMessage();
    } catch (mysqli_sql_exception $e) {
        $error = match ($e->getCode()) {
            1062 => 'Ya existe un material con ese nombre.',
            1451 => 'Este material tiene depósitos asociados. Se conserva para mantener el historial.',
            default => 'No se pudo guardar el cambio en el material. Inténtelo de nuevo.',
        };
        if (!in_array($e->getCode(), [1062, 1451], true)) {
            error_log($e->getMessage());
        }
    }
}

$materiales = $conexion->query(
    'SELECT id, nombre, valor FROM materiales ORDER BY nombre, id'
)->fetch_all(MYSQLI_ASSOC);

$idEdicion = enteroAdmin($_GET['editar'] ?? null);
$materialEdicion = $idEdicion === null ? null : (array_column($materiales, null, 'id')[$idEdicion] ?? null);
if (isset($_GET['editar']) && $materialEdicion === null && $error === '') {
    $error = 'No se encontró el material seleccionado.';
}

$accionFormulario = $materialEdicion ? 'materiales.php?editar=' . (int) $materialEdicion['id'] : 'materiales.php';
abrirPaginaAdmin('Materiales', 'materiales.php', $error);
?>

<section class="tarjeta" id="formulario-material">
    <h2><?= $materialEdicion ? 'Editar recompensa' : 'Registrar material' ?></h2>

    <form method="post" action="<?= escaparAdmin($accionFormulario) ?>">
        <input type="hidden" name="token" value="<?= escaparAdmin($_SESSION['token_admin']) ?>">
        <?php if ($materialEdicion): ?>
            <p>Material seleccionado <strong><?= escaparAdmin($materialEdicion['nombre']) ?></strong></p>
            <input type="hidden" name="id" value="<?= (int) $materialEdicion['id'] ?>">
        <?php endif; ?>
        <div class="campos-admin">
            <?php if (!$materialEdicion): ?>
                <div>
                    <label for="nombre">Nombre</label>
                    <input id="nombre" name="nombre" type="text" maxlength="50" required>
                </div>
            <?php endif; ?>
            <div>
                <label for="valor">Recompensa por unidad (₡)</label>
                <input id="valor" name="valor" type="number" min="0" max="2147483647" step="1"
                       value="<?= escaparAdmin((string) ($materialEdicion['valor'] ?? '')) ?>" required>
            </div>
        </div>
        <div class="fila-botones">
            <button class="btn btn-primario" type="submit" name="accion" value="<?= $materialEdicion ? 'editar' : 'agregar' ?>">
                <?= $materialEdicion ? 'Guardar cambios' : 'Registrar material' ?>
            </button>
            <?php if ($materialEdicion): ?>
                <a class="btn btn-secundario" href="materiales.php">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="tarjeta">
    <h2>Materiales registrados</h2>

    <?php if (!$materiales): ?>
        <p class="vacio">Aún no hay materiales registrados.</p>
    <?php else: ?>
        <div class="tabla-scroll">
            <table>
                <thead>
                    <tr><th scope="col">Material</th><th scope="col" class="numero">Recompensa por unidad</th><th scope="col">Acciones</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($materiales as $material): ?>
                        <tr>
                            <td><?= escaparAdmin($material['nombre']) ?></td>
                            <td class="numero"><?= colonesAdmin((int) $material['valor']) ?></td>
                            <td>
                                <div class="acciones-tabla">
                                    <a class="btn btn-secundario" href="materiales.php?editar=<?= (int) $material['id'] ?>#formulario-material">Editar</a>
                                    <form method="post" action="materiales.php" onsubmit="return confirm('¿Eliminar este material?');">
                                        <input type="hidden" name="token" value="<?= escaparAdmin($_SESSION['token_admin']) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $material['id'] ?>">
                                        <button class="btn btn-peligro" type="submit" name="accion" value="eliminar">Eliminar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php cerrarPaginaAdmin(); ?>
