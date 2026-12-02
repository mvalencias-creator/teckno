<?php
/**
 * Archivo: includes/header.php
 * Propósito: Cabecera HTML5 común y barra de navegación responsiva con Bootstrap 5.
 */
$pagina_actual = basename($_SERVER['PHP_SELF']);
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($titulo_pagina) ? e($titulo_pagina) . ' | ' : '' ?>TecnoStock</title>
    <!-- Bootstrap 5 CSS vía CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons vía CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column min-vh-100">

<?php if (!empty($_SESSION['id_usuario'])): ?>
    <!-- Barra de navegación principal -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="bi bi-box-seam-fill text-info me-1"></i> TecnoStock
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="menuPrincipal">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link <?= $pagina_actual === 'index.php' ? 'active' : '' ?>" href="index.php">
                            <i class="bi bi-grid"></i> Inventario
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $pagina_actual === 'producto_form.php' ? 'active' : '' ?>" href="producto_form.php">
                            <i class="bi bi-plus-circle"></i> Nuevo Producto
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $pagina_actual === 'movimientos.php' ? 'active' : '' ?>" href="movimientos.php">
                            <i class="bi bi-arrow-left-right"></i> Movimientos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $pagina_actual === 'categorias.php' ? 'active' : '' ?>" href="categorias.php">
                            <i class="bi bi-tags"></i> Categorías
                        </a>
                    </li>
                </ul>

                <div class="d-flex align-items-center text-light gap-3">
                    <span class="small">
                        <i class="bi bi-person-circle me-1"></i><?= e($_SESSION['nombre_usuario']) ?>
                    </span>
                    <a href="logout.php" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-box-arrow-right"></i> Salir
                    </a>
                </div>
            </div>
        </div>
    </nav>
<?php endif; ?>

<main class="container my-4 flex-grow-1">
    <!-- Mensajes de retroalimentación (éxito, error, advertencia) -->
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['tipo']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['mensaje']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>