<?php
/**
 * Archivo: index.php
 * Propósito: Listado de productos, búsqueda/filtros y alertas visuales de bajo stock.
 */
require_once 'config/conexion.php';
require_once 'includes/auth.php';

// Capturar filtros enviados por GET
$busqueda     = trim($_GET['q'] ?? '');
$id_categoria = $_GET['categoria'] ?? '';
$filtro_estado = $_GET['estado'] ?? '1'; // Por defecto muestra productos activos
$solo_bajo    = isset($_GET['bajo_stock']) && $_GET['bajo_stock'] === '1';

// Cargar categorías para el selector de filtro
$categorias = $pdo->query("SELECT id_categoria, nombre FROM categorias ORDER BY nombre ASC")->fetchAll();

// Calcular indicadores generales (KPIs) sobre productos activos
$kpi = $pdo->query("
    SELECT
        COUNT(*) AS total_activos,
        COALESCE(SUM(stock_actual), 0) AS unidades_totales,
        SUM(CASE WHEN stock_actual < stock_minimo THEN 1 ELSE 0 END) AS total_bajo_stock
    FROM productos
    WHERE estado = 1
")->fetch();

// Construir consulta dinámica con parámetros preparados
$sql = "
    SELECT p.*, c.nombre AS nombre_categoria
    FROM productos p
    INNER JOIN categorias c ON p.id_categoria = c.id_categoria
    WHERE 1=1
";
$params = [];

if ($busqueda !== '') {
    $sql .= " AND (p.nombre LIKE :q1 OR p.codigo LIKE :q2)";
    $params[':q1'] = "%{$busqueda}%";
    $params[':q2'] = "%{$busqueda}%";
}

if ($id_categoria !== '' && ctype_digit($id_categoria)) {
    $sql .= " AND p.id_categoria = :id_categoria";
    $params[':id_categoria'] = (int)$id_categoria;
}

if ($filtro_estado === '1' || $filtro_estado === '0') {
    $sql .= " AND p.estado = :estado";
    $params[':estado'] = (int)$filtro_estado;
}

if ($solo_bajo) {
    $sql .= " AND p.stock_actual < p.stock_minimo AND p.estado = 1";
}

$sql .= " ORDER BY (p.stock_actual < p.stock_minimo) DESC, p.nombre ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$productos = $stmt->fetchAll();

$titulo_pagina = 'Inventario de Productos';
require_once 'includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-0 fw-bold">Catálogo de Productos</h1>
        <p class="text-muted small mb-0">Control de existencias y alertas de reposición</p>
    </div>
    <div class="d-flex gap-2">
        <a href="movimientos.php" class="btn btn-outline-primary">
            <i class="bi bi-arrow-left-right me-1"></i> Registrar Movimiento
        </a>
        <a href="producto_form.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Nuevo Producto
        </a>
    </div>
</div>

<!-- Tarjetas resumen -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Productos Activos</div>
                    <div class="h4 fw-bold mb-0"><?= (int)$kpi['total_activos'] ?></div>
                </div>
                <i class="bi bi-box-seam fs-2 text-primary"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Unidades en Stock</div>
                    <div class="h4 fw-bold mb-0"><?= (int)$kpi['unidades_totales'] ?></div>
                </div>
                <i class="bi bi-stack fs-2 text-success"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm <?= (int)$kpi['total_bajo_stock'] > 0 ? 'border-start border-danger border-4' : '' ?>">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Alertas de Stock Bajo</div>
                    <div class="h4 fw-bold mb-0 <?= (int)$kpi['total_bajo_stock'] > 0 ? 'text-danger' : '' ?>">
                        <?= (int)$kpi['total_bajo_stock'] ?>
                    </div>
                </div>
                <i class="bi bi-exclamation-triangle-fill fs-2 <?= (int)$kpi['total_bajo_stock'] > 0 ? 'text-danger' : 'text-secondary' ?>"></i>
            </div>
        </div>
    </div>
</div>

<!-- Alerta global cuando existen productos bajo el stock mínimo -->
<?php if ((int)$kpi['total_bajo_stock'] > 0): ?>
    <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2 shadow-sm" role="alert">
        <div>
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <strong>Atención:</strong> Hay <strong><?= (int)$kpi['total_bajo_stock'] ?></strong> producto(s) activo(s) con stock actual por debajo del stock mínimo definido.
        </div>
        <a href="index.php?bajo_stock=1&estado=1" class="btn btn-sm btn-warning fw-semibold">
            Ver productos con bajo stock
        </a>
    </div>
<?php endif; ?>

<!-- Barra de búsqueda y filtros -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="index.php" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="q" class="form-label small mb-1">Buscar por código o nombre</label>
                <input type="text" class="form-control" id="q" name="q"
                       value="<?= e($busqueda) ?>" placeholder="Ej: TS-001 o Cable USB-C">
            </div>

            <div class="col-md-3">
                <label for="categoria" class="form-label small mb-1">Categoría</label>
                <select class="form-select" id="categoria" name="categoria">
                    <option value="">Todas las categorías</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= (int)$cat['id_categoria'] ?>" <?= $id_categoria == $cat['id_categoria'] ? 'selected' : '' ?>>
                            <?= e($cat['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label for="estado" class="form-label small mb-1">Estado</label>
                <select class="form-select" id="estado" name="estado">
                    <option value="1" <?= $filtro_estado === '1' ? 'selected' : '' ?>>Activos</option>
                    <option value="0" <?= $filtro_estado === '0' ? 'selected' : '' ?>>Desactivados</option>
                    <option value="todos" <?= $filtro_estado === 'todos' ? 'selected' : '' ?>>Todos</option>
                </select>
            </div>

            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-dark flex-grow-1">
                    <i class="bi bi-search me-1"></i> Filtrar
                </button>
                <a href="index.php" class="btn btn-outline-secondary" title="Limpiar filtros">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Tabla de productos -->
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Código</th>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th class="text-end">Precio</th>
                    <th class="text-center">Stock Actual</th>
                    <th class="text-center">Stock Mín.</th>
                    <th class="text-center">Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($productos)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            No se encontraron productos con los filtros aplicados.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($productos as $prod): ?>
                        <?php
                            $esActivo   = (int)$prod['estado'] === 1;
                            $stockBajo  = $esActivo && ((int)$prod['stock_actual'] < (int)$prod['stock_minimo']);
                        ?>
                        <tr class="<?= $stockBajo ? 'table-warning' : (!$esActivo ? 'table-secondary text-muted' : '') ?>">
                            <td class="fw-semibold font-monospace"><?= e($prod['codigo']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($prod['nombre']) ?></div>
                                <?php if (!empty($prod['descripcion'])): ?>
                                    <div class="small text-muted text-truncate" style="max-width: 260px;">
                                        <?= e($prod['descripcion']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge text-bg-light border"><?= e($prod['nombre_categoria']) ?></span></td>
                            <td class="text-end">$<?= number_format((float)$prod['precio'], 0, ',', '.') ?></td>
                            <td class="text-center">
                                <span class="fw-bold <?= $stockBajo ? 'text-danger' : '' ?>">
                                    <?= (int)$prod['stock_actual'] ?>
                                </span>
                                <?php if ($stockBajo): ?>
                                    <div>
                                        <span class="badge text-bg-danger">
                                            <i class="bi bi-exclamation-circle"></i> Stock bajo
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><?= (int)$prod['stock_minimo'] ?></td>
                            <td class="text-center">
                                <?php if ($esActivo): ?>
                                    <span class="badge text-bg-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <!-- Botón Editar -->
                                <a href="producto_form.php?id=<?= (int)$prod['id_producto'] ?>"
                                   class="btn btn-sm btn-outline-primary" title="Editar producto">
                                    <i class="bi bi-pencil"></i>
                                </a>

                                <!-- Botón Desactivar / Reactivar (borrado lógico mediante POST) -->
                                <form method="POST" action="producto_estado.php" class="d-inline form-confirmar"
                                      data-mensaje="<?= $esActivo ? '¿Deseas desactivar este producto? No se eliminará del historial.' : '¿Deseas reactivar este producto?' ?>">
                                    <input type="hidden" name="id_producto" value="<?= (int)$prod['id_producto'] ?>">
                                    <input type="hidden" name="nuevo_estado" value="<?= $esActivo ? 0 : 1 ?>">
                                    <button type="submit"
                                            class="btn btn-sm <?= $esActivo ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                                            title="<?= $esActivo ? 'Desactivar producto' : 'Reactivar producto' ?>">
                                        <i class="bi <?= $esActivo ? 'bi-slash-circle' : 'bi-check-circle' ?>"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>