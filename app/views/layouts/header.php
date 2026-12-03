<?php
// Layout superior compartido: título, navegación y acciones de sesión del usuario autenticado.
$pageTitle = $pageTitle ?? 'Sistema de préstamo de equipos';
$estaAutenticado = isset($_SESSION['usuario']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e($baseUrl) ?>/css/estilos.css">
</head>
<body>
<div class="site-shell">
    <header class="site-header">
        <a class="brand" href="<?= e($baseUrl) ?>/index.php<?= $estaAutenticado ? '?pagina=equipos' : '' ?>">
            <span class="brand-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                    <path d="M7 4.5h10a1.5 1.5 0 0 1 1.5 1.5v13H5.5V6A1.5 1.5 0 0 1 7 4.5Z"></path>
                    <path d="M9 4.5v-1h6v1M8.5 8h7M8.5 11h7"></path>
                </svg>
            </span>
            <span>Centro de Teletrabajo Barrial</span>
        </a>

        <?php if ($estaAutenticado): ?>
            <div class="header-user">
                <span class="header-user-name"><?= e($_SESSION['usuario']['nombre']) ?></span>
                <form method="post" action="<?= e($baseUrl) ?>/index.php">
                    <input type="hidden" name="accion" value="logout">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <button class="button button-quiet" type="submit">Cerrar sesión</button>
                </form>
            </div>
        <?php endif; ?>
    </header>
    <?php if ($estaAutenticado): ?>
        <?php
        $modulosSidebar = [
            'equipos' => 'Equipos',
            'usuarios' => 'Usuarios',
            'prestamos' => 'Préstamos',
            'devoluciones' => 'Devoluciones',
            'multas' => 'Multas',
        ];
        $moduloActivo = match ($paginaActual) {
            'importar_equipos' => 'equipos',
            'importar_usuarios' => 'usuarios',
            'solicitar_prestamo' => 'prestamos',
            'registrar_devolucion' => 'devoluciones',
            default => $paginaActual,
        };
        // Las subpáginas conservan resaltado el módulo principal al que pertenecen.
        ?>
        <div class="app-layout">
            <aside class="sidebar" aria-label="Módulos del sistema">
                <p class="sidebar-heading">Módulos</p>
                <nav class="sidebar-nav">
                    <?php foreach ($modulosSidebar as $rutaModulo => $nombreModulo): ?>
                        <a
                            class="sidebar-link<?= $moduloActivo === $rutaModulo ? ' is-active' : '' ?>"
                            href="<?= e($baseUrl) ?>/index.php?pagina=<?= e($rutaModulo) ?>"
                            <?= $moduloActivo === $rutaModulo ? 'aria-current="page"' : '' ?>
                        >
                            <span class="sidebar-link-icon" aria-hidden="true"><?= e(mb_substr($nombreModulo, 0, 1)) ?></span>
                            <span><?= e($nombreModulo) ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </aside>
            <div class="app-content">
    <?php endif; ?>