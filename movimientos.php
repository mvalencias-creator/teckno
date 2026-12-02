<?php
/**
 * Archivo: movimientos.php
 * Propósito: Registrar entradas y salidas de inventario con actualización automática de stock.
 */
require_once 'config/conexion.php';
require_once 'includes/auth.php';

$errores = [];

// Procesar registro de movimiento
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_producto = $_POST['id_producto'] ?? '';
    $tipo        = $_POST['tipo'] ?? '';
    $cantidad    = $_POST['cantidad'] ?? '';
    $observacion = trim($_POST['observacion'] ?? '');

    // --- VALIDACIONES DEL LADO DEL SERVIDOR ---
    if (!ctype_digit($id_producto)) {
        $errores[] = 'Debes seleccionar un producto válido.';
    }
    if (!in_array($tipo, ['entrada', 'salida'], true)) {
        $errores[] = 'El tipo de movimiento debe ser entrada o salida.';
    }
    if (filter_var($cantidad, FILTER_VALIDATE_INT) === false || (int)$cantidad <= 0) {
        $errores[] = 'La cantidad debe ser un número entero mayor que 0.';
    }

    if (empty($errores)) {
        try {
            // Iniciar transacción para garantizar integridad entre movimiento y stock
            $pdo->beginTransaction();

            // Bloquear fila del producto (FOR UPDATE) para evitar inconsistencias concurrentes
            $stmtProd = $pdo->prepare("SELECT nombre, stock_actual, estado FROM productos WHERE id_producto = ? FOR UPDATE");
            $stmtProd->execute([(int)$id_producto]);
            $prod = $stmtProd->fetch();

            if (!$prod || (int)$prod['estado'] !== 1) {
                throw new Exception('El producto seleccionado no existe o está desactivado.');
            }

            $stockActual = (int)$prod['stock_actual'];
            $cantInt     = (int)$cantidad;

            // Regla de negocio: una salida no puede dejar el stock bajo cero
            if ($tipo === 'salida' && $cantInt > $stockActual) {
                throw new Exception("Stock insuficiente para '{$prod['nombre']}'. Disponible: {$stockActual} unidades.");
            }

            // Calcular el nuevo stock
            $nuevoStock = ($tipo === 'entrada')
                ? ($stockActual + $cantInt)
                : ($stockActual - $cantInt);

            // 1. Insertar registro en la tabla movimientos (con usuario responsable de la sesión)
            $stmtMov = $pdo->prepare("
                INSERT INTO movimientos (tipo, cantidad, observacion, id_producto, id_usuario)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmtMov->execute([
                $tipo,
                $cantInt,
                $observacion !== '' ? $observacion : null,
                (int)$id_producto,
                (int)$_SESSION['id_usuario']
            ]);

            // 2. Actualizar stock del producto automáticamente
            $stmtUpd = $pdo->prepare("UPDATE productos SET stock_actual = ? WHERE id_producto = ?");
            $stmtUpd->execute([$nuevoStock, (int)$id_producto]);

            // Confirmar ambas operaciones juntas
            $pdo->commit();

            set_flash('success', "Movimiento de {$tipo} registrado. Stock actual de '{$prod['nombre']}': {$nuevoStock}.");
            header('Location: movimientos.php');
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errores[] = $e->getMessage();
        }
    }
}

// Obtener solo productos activos para nuevos movimientos
$productosActivos = $pdo->query("
    SELECT id_producto, codigo, nombre, stock_actual, stock_minimo
    FROM productos
    WHERE estado = 1
    ORDER BY nombre ASC
")->fetchAll();

// Obtener historial de los últimos 50 movimientos
$movimientos = $pdo->query("
    SELECT m.*, p.codigo, p.nombre AS nombre_producto, u.nombre AS nombre_usuario
    FROM movimientos m
    INNER JOIN productos p ON m.id_producto = p.id_producto
    INNER JOIN usuarios u  ON m.id_usuario = u.id_usuario
    ORDER BY m.fecha_hora DESC, m.id_movimiento DESC
    LIMIT 50
")->fetchAll();

$titulo_pagina = 'Movimientos de Inventario';
require_once 'includes/header.php';
?>

<h1 class="h3 fw-bold mb-4">Movimientos de Existencias</h1>

<div class="row g-4">
    <!-- Formulario de registro de entrada / salida -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">
                Registrar Entrada o Salida
            </div>
            <div class="card-body">
                <?php if (!empty($errores)): ?>
                    <div class="alert alert-danger py-2 small">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errores as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="formMovimiento" method="POST" action="movimientos.php" novalidate>
                    <div class="mb-3">
                        <label for="mov_producto" class="form-label">Producto *</label>
                        <select class="form-select" id="mov_producto" name="id_producto" required>
                            <option value="" data-stock="">Seleccione un producto activo...</option>
                            <?php foreach ($productosActivos as $p): ?>
                                <option value="<?= (int)$p['id_producto'] ?>"
                                        data-stock="<?= (int)$p['stock_actual'] ?>"
                                        <?= (($_POST['id_producto'] ?? '') == $p['id_producto']) ? 'selected' : '' ?>>
                                    [<?= e($p['codigo']) ?>] <?= e($p['nombre']) ?> (Stock: <?= (int)$p['stock_actual'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Selecciona un producto.</div>
                        <div id="infoStockDisponible" class="form-text fw-semibold text-primary d-none"></div>
                    </div>

                    <div class="mb-3">
                        <label for="mov_tipo" class="form-label">Tipo de movimiento *</label>
                        <select class="form-select" id="mov_tipo" name="tipo" required>
                            <option value="entrada" <?= (($_POST['tipo'] ?? '') === 'entrada') ? 'selected' : '' ?>>
                                Entrada (Suma al stock)
                            </option>
                            <option value="salida" <?= (($_POST['tipo'] ?? '') === 'salida') ? 'selected' : '' ?>>
                                Salida (Resta al stock)
                            </option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="mov_cantidad" class="form-label">Cantidad *</label>
                        <input type="number" class="form-control" id="mov_cantidad" name="cantidad"
                               min="1" step="1" value="<?= e($_POST['cantidad'] ?? '1') ?>" required>
                        <div id="errorCantidad" class="invalid-feedback">La cantidad debe ser mayor a 0.</div>
                    </div>

                    <div class="mb-3">
                        <label for="mov_observacion" class="form-label">Observación</label>
                        <textarea class="form-control" id="mov_observacion" name="observacion" rows="2"
                                  maxlength="255" placeholder="Ej: Reposición proveedor, venta boleta #105..."><?= e($_POST['observacion'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-check-lg me-1"></i> Registrar Movimiento
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Tabla de historial -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">
                Historial Reciente de Movimientos
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha y Hora</th>
                            <th>Tipo</th>
                            <th>Producto</th>
                            <th class="text-center">Cantidad</th>
                            <th>Observación</th>
                            <th>Responsable</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($movimientos)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    Aún no hay movimientos registrados.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($movimientos as $mov): ?>
                                <?php $esEntrada = $mov['tipo'] === 'entrada'; ?>
                                <tr>
                                    <td class="text-nowrap"><?= date('d/m/Y H:i', strtotime($mov['fecha_hora'])) ?></td>
                                    <td>
                                        <span class="badge <?= $esEntrada ? 'text-bg-success' : 'text-bg-danger' ?>">
                                            <i class="bi <?= $esEntrada ? 'bi-arrow-down-circle' : 'bi-arrow-up-circle' ?>"></i>
                                            <?= $esEntrada ? 'Entrada' : 'Salida' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="font-monospace text-muted"><?= e($mov['codigo']) ?></span>
                                        <div class="fw-semibold"><?= e($mov['nombre_producto']) ?></div>
                                    </td>
                                    <td class="text-center fw-bold">
                                        <?= $esEntrada ? '+' : '-' ?><?= (int)$mov['cantidad'] ?>
                                    </td>
                                    <td><?= e($mov['observacion'] ?: '—') ?></td>
                                    <td><?= e($mov['nombre_usuario']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>