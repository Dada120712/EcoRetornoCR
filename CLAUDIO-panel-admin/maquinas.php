<?php

require_once __DIR__ . '/proteger_admin.php';

function obtenerMunicipalidadAdmin(mysqli $conexion, string $nombre, string $provincia): int
{
    $consulta = $conexion->prepare(
        'SELECT id FROM municipalidades WHERE nombre = ? AND provincia = ? ORDER BY id LIMIT 1'
    );
    $consulta->bind_param('ss', $nombre, $provincia);
    $consulta->execute();
    $municipalidad = $consulta->get_result()->fetch_assoc();
    if ($municipalidad) {
        return (int) $municipalidad['id'];
    }

    $consulta = $conexion->prepare('INSERT INTO municipalidades (nombre, provincia) VALUES (?, ?)');
    $consulta->bind_param('ss', $nombre, $provincia);
    $consulta->execute();

    return (int) $consulta->insert_id;
}

$estados = ['Activa', 'Inactiva', 'Próximamente'];
$error = '';
$municipalidadElegida = $_POST['municipalidad_id'] ?? null;
$nuevaMunicipalidad = $municipalidadElegida === 'nueva';
$municipalidadId = enteroAdmin($municipalidadElegida);
$nombreMunicipalidad = textoAdmin($_POST['nombre_municipalidad'] ?? null, 60);
$provinciaMunicipalidad = textoAdmin($_POST['provincia_municipalidad'] ?? null, 30);
$ubicacion = textoAdmin($_POST['ubicacion'] ?? null, 100);
$estadoIngresado = $_POST['estado'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $id = enteroAdmin($_POST['id'] ?? null);

    try {
        if ($accion === 'eliminar' && $id !== null) {
            $consulta = $conexion->prepare('DELETE FROM maquinas WHERE id = ?');
            $consulta->bind_param('i', $id);
            $consulta->execute();
            if ($consulta->affected_rows === 0) {
                throw new DomainException('La máquina ya no está registrada.');
            }
            confirmarCambioAdmin('maquinas.php', 'Máquina eliminada.');
        }

        if ($accion !== 'agregar' && ($accion !== 'editar' || $id === null)) {
            throw new DomainException('Seleccione una acción válida para la máquina.');
        }

        if ((!$nuevaMunicipalidad && $municipalidadId === null) || $ubicacion === null || !in_array($estadoIngresado, $estados, true)) {
            throw new DomainException('Seleccione la municipalidad y el estado e indique una ubicación de hasta 100 caracteres.');
        }

        if ($nuevaMunicipalidad && ($nombreMunicipalidad === null || $provinciaMunicipalidad === null)) {
            throw new DomainException('Escriba el nombre y la provincia de la nueva municipalidad.');
        }

        // Serializa el alta de municipalidades porque el catálogo admite nombres repetidos.
        $bloqueo = 'ecoretorno_cr.catalogo_municipalidades';
        if ($nuevaMunicipalidad) {
            $resultado = $conexion->query("SELECT GET_LOCK('$bloqueo', 5)")->fetch_row();
            if ((int) $resultado[0] !== 1) {
                throw new DomainException('El catálogo está ocupado. Inténtelo de nuevo.');
            }
        }

        try {
            $conexion->begin_transaction();

            if ($nuevaMunicipalidad) {
                $municipalidadId = obtenerMunicipalidadAdmin($conexion, $nombreMunicipalidad, $provinciaMunicipalidad);
            }

            if ($accion === 'agregar') {
                $consulta = $conexion->prepare(
                    'INSERT INTO maquinas (municipalidad_id, ubicacion, estado) VALUES (?, ?, ?)'
                );
                $consulta->bind_param('iss', $municipalidadId, $ubicacion, $estadoIngresado);
                $aviso = 'Máquina registrada.';
            } else {
                $consulta = $conexion->prepare(
                    'UPDATE maquinas SET municipalidad_id = ?, ubicacion = ?, estado = ? WHERE id = ?'
                );
                $consulta->bind_param('issi', $municipalidadId, $ubicacion, $estadoIngresado, $id);
                $aviso = 'Máquina actualizada.';
            }

            $consulta->execute();
            if ($consulta->affected_rows === 0) {
                $conexion->rollback();
                $aviso = 'Sin cambios en la máquina.';
            } else {
                $conexion->commit();
            }
        } catch (Throwable $e) {
            $conexion->rollback();
            throw $e;
        } finally {
            if ($nuevaMunicipalidad) {
                $conexion->query("DO RELEASE_LOCK('$bloqueo')");
            }
        }

        confirmarCambioAdmin('maquinas.php', $aviso);
    } catch (DomainException $e) {
        $error = $e->getMessage();
    } catch (mysqli_sql_exception $e) {
        $error = match ($e->getCode()) {
            1451 => 'Esta máquina tiene depósitos asociados. Puede cambiar su estado a Inactiva para conservar el historial.',
            1452 => 'Seleccione una municipalidad registrada.',
            default => 'No se pudo guardar el cambio en la máquina. Inténtelo de nuevo.',
        };
        if (!in_array($e->getCode(), [1451, 1452], true)) {
            error_log($e->getMessage());
        }
    }
}

$municipalidades = $conexion->query(
    'SELECT id, nombre, provincia FROM municipalidades ORDER BY nombre, provincia, id'
)->fetch_all(MYSQLI_ASSOC);

$maquinas = $conexion->query(
    'SELECT m.id, m.municipalidad_id, mu.nombre AS municipalidad, m.ubicacion, m.estado
     FROM maquinas m
     INNER JOIN municipalidades mu ON mu.id = m.municipalidad_id
     ORDER BY mu.nombre, m.ubicacion, m.id'
)->fetch_all(MYSQLI_ASSOC);

$idEdicion = enteroAdmin($_GET['editar'] ?? null);
$maquinaEdicion = $idEdicion === null ? null : (array_column($maquinas, null, 'id')[$idEdicion] ?? null);
if (isset($_GET['editar']) && $maquinaEdicion === null && $error === '') {
    $error = 'No se encontró la máquina seleccionada.';
}

$accionFormulario = $maquinaEdicion ? 'maquinas.php?editar=' . (int) $maquinaEdicion['id'] : 'maquinas.php';
$municipalidadFormulario = enteroAdmin($municipalidadElegida) ?? (int) ($maquinaEdicion['municipalidad_id'] ?? 0);
$ubicacionFormulario = $ubicacion ?? ($maquinaEdicion['ubicacion'] ?? '');
$estadoFormulario = in_array($estadoIngresado, $estados, true)
    ? $estadoIngresado : ($maquinaEdicion['estado'] ?? 'Activa');
abrirPaginaAdmin('Máquinas', 'maquinas.php', $error);
?>

<section class="tarjeta" id="formulario-maquina">
    <h2><?= $maquinaEdicion ? 'Editar máquina' : 'Registrar máquina' ?></h2>

    <form method="post" action="<?= escaparAdmin($accionFormulario) ?>">
        <input type="hidden" name="token" value="<?= escaparAdmin($_SESSION['token_admin']) ?>">
        <?php if ($maquinaEdicion): ?>
            <input type="hidden" name="id" value="<?= (int) $maquinaEdicion['id'] ?>">
        <?php endif; ?>
        <div class="campos-admin">
            <div>
                <label for="municipalidad">Municipalidad</label>
                <select id="municipalidad" name="municipalidad_id" aria-controls="nueva-municipalidad" required>
                    <option value="">Seleccione una municipalidad</option>
                    <option value="nueva"<?= $nuevaMunicipalidad || !$municipalidades ? ' selected' : '' ?>>Agregar nueva municipalidad</option>
                    <?php foreach ($municipalidades as $municipalidad): ?>
                        <option value="<?= (int) $municipalidad['id'] ?>"<?= !$nuevaMunicipalidad && $municipalidadFormulario === (int) $municipalidad['id'] ? ' selected' : '' ?>>
                            <?= escaparAdmin($municipalidad['nombre']) ?> (<?= escaparAdmin($municipalidad['provincia']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="ubicacion">Ubicación</label>
                <input id="ubicacion" name="ubicacion" type="text" maxlength="100" value="<?= escaparAdmin($ubicacionFormulario) ?>" required>
            </div>
            <div>
                <label for="estado">Estado</label>
                <select id="estado" name="estado" required>
                    <?php foreach ($estados as $estado): ?>
                        <option value="<?= escaparAdmin($estado) ?>"<?= $estadoFormulario === $estado ? ' selected' : '' ?>>
                            <?= escaparAdmin($estado) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <fieldset id="nueva-municipalidad" class="nueva-municipalidad">
            <legend>Nueva municipalidad</legend>
            <div class="campos-admin">
                <div>
                    <label for="nombre-municipalidad">Nombre de la municipalidad</label>
                    <input id="nombre-municipalidad" name="nombre_municipalidad" type="text" maxlength="60"
                           value="<?= escaparAdmin($nombreMunicipalidad ?? '') ?>">
                </div>
                <div>
                    <label for="provincia-municipalidad">Provincia</label>
                    <input id="provincia-municipalidad" name="provincia_municipalidad" type="text" maxlength="30"
                           value="<?= escaparAdmin($provinciaMunicipalidad ?? '') ?>">
                </div>
            </div>
        </fieldset>
        <div class="fila-botones">
            <button class="btn btn-primario" type="submit" name="accion" value="<?= $maquinaEdicion ? 'editar' : 'agregar' ?>">
                <?= $maquinaEdicion ? 'Guardar cambios' : 'Registrar máquina' ?>
            </button>
            <?php if ($maquinaEdicion): ?>
                <a class="btn btn-secundario" href="maquinas.php">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<script>
    const selectorMunicipalidad = document.getElementById('municipalidad');
    const camposMunicipalidad = document.getElementById('nueva-municipalidad');

    function actualizarCamposMunicipalidad() {
        const agregar = selectorMunicipalidad.value === 'nueva';
        camposMunicipalidad.hidden = !agregar;
        camposMunicipalidad.disabled = !agregar;
        camposMunicipalidad.querySelectorAll('input').forEach(input => { input.required = agregar; });
    }

    selectorMunicipalidad.addEventListener('change', actualizarCamposMunicipalidad);
    actualizarCamposMunicipalidad();
</script>

<section class="tarjeta">
    <h2>Máquinas registradas</h2>

    <?php if (!$maquinas): ?>
        <p class="vacio">Aún no hay máquinas registradas.</p>
    <?php else: ?>
        <div class="tabla-scroll">
            <table>
                <thead>
                    <tr><th scope="col">Municipalidad</th><th scope="col">Ubicación</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($maquinas as $maquina): ?>
                        <tr>
                            <td><?= escaparAdmin($maquina['municipalidad']) ?></td>
                            <td><?= escaparAdmin($maquina['ubicacion']) ?></td>
                            <td>
                                <span class="etiqueta <?= $maquina['estado'] === 'Activa' ? 'etiqueta-ok' : 'etiqueta-no' ?>">
                                    <?= escaparAdmin($maquina['estado']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="acciones-tabla">
                                    <a class="btn btn-secundario" href="maquinas.php?editar=<?= (int) $maquina['id'] ?>#formulario-maquina">Editar</a>
                                    <form method="post" action="maquinas.php" onsubmit="return confirm('¿Eliminar esta máquina?');">
                                        <input type="hidden" name="token" value="<?= escaparAdmin($_SESSION['token_admin']) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $maquina['id'] ?>">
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
