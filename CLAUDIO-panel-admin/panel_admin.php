<?php

require_once __DIR__ . '/proteger_admin.php';

abrirPaginaAdmin('Panel del administrador', 'panel_admin.php');
?>

<section class="tarjeta">
    <h2>Bienvenido, <?= escaparAdmin($usuarioSesion['Nombre'] ?? 'administrador') ?></h2>
    <p>
        Este es el panel de administración municipal de EcoRetorno CR. Desde aquí puede registrar
        municipalidades y máquinas de reciclaje, configurar las recompensas por material, consultar
        los depósitos y resolver las solicitudes de retiro.
    </p>
</section>

<?php cerrarPaginaAdmin(); ?>
