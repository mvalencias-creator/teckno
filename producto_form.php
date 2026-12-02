<?php
/**
 * Archivo: producto_form.php
 * Propósito: Registrar y modificar productos con validaciones en servidor y cliente.
 */
require_once 'config/conexion.php';
require_once 'includes/auth.php';

// Cargar categorías activas (y si editamos, incluir la actual aunque esté inactiva)
$id_producto = isset($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : null;
$modo_edicion = false;

// Valores por defecto del formulario
$producto = [
    'codigo'       => '',
    'nombre'       => '',
    'id_categoria' => '',
    'descripcion'  => '',
    'precio'       => '',
    'stock_actual' => 0,
    'stock_minimo' => 0
];

// Si viene un ID por GET o POST, cargar datos existentes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['id_producto']) && ctype_digit($_POST['id_producto'])) {
    $id_producto = (int)$_POST['id_producto'];
}

if ($id_producto !== null) {
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id_producto = ?");
    $stmt->execute([$id_producto]);
    $existente = $stmt->fetch();

    if (!$existente) {
        set_flash('danger', 'El producto solicitado no existe.');
        header('Location: index.php');
        exit;
    }

    $producto = $existente;
    $modo_edicion = true;
}

// Obtener categorías disponibles
$stmtCat = $pdo->prepare("SELECT id_categoria, nombre FROM categorias WHERE estado = 1 OR id_categoria = ? ORDER BY nombre ASC");
$stmtCat->execute([(int)($producto['id_categoria'] ?: 0)]);
$categorias = $stmtCat->fetchAll();

$errores = [];

// Procesar envío del formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo       = strtoupper(trim($_POST['codigo'] ?? ''));
    $nombre       = trim($_POST['nombre'] ?? '');
    $id_categoria = $_POST['id_categoria'] ?? '';
    $descripcion  = trim($_POST['descripcion'] ?? '');
    $precio       = $_POST['precio'] ?? '';
    $stock_actual = $_POST['stock_actual'] ?? '';
    $stock_minimo = $_POST['stock_minimo'] ?? '';

    // Conservar datos ingresados en caso de error
    $producto = compact('codigo', 'nombre', 'id_categoria', 'descripcion', 'precio', 'stock_actual', 'stock_minimo');

    // --- VALIDACIONES DEL LADO DEL SERVIDOR ---
    if ($codigo === '' || strlen($codigo) > 50) {
        $errores[] = 'El código es obligatorio (máximo 50 caracteres).';
    }
    if ($nombre === '' || strlen($nombre) > 120) {
        $errores[] = 'El nombre del producto es obligatorio (máximo 120 caracteres).';
    }
    if (!ctype_digit((string)$id_categoria)) {
        $errores[] = 'Debes seleccionar una categoría válida.';
    }
    if (!is_numeric($precio) || (float)$precio < 0) {
        $errores[] = 'El precio debe ser un número mayor o igual a 0.';
    }
    if (filter_var($stock_actual, FILTER_VALIDATE_INT) === false || (int)$stock_actual < 0) {
        $errores[] = 'El stock actual debe ser un número entero mayor o igual a 0.';
    }
    if (filter_var($stock_minimo, FILTER_VALIDATE_INT) === false || (int)$stock_minimo < 0) {
        $errores[] = 'El stock mínimo debe ser un número entero mayor o igual a 0.';
    }

    // Regla de negocio: el código de producto no puede repetirse
    if ($codigo !== '') {
        if ($modo_edicion) {
            $stmtDup = $pdo->prepare("SELECT id_producto FROM productos WHERE codigo = ? AND id_producto != ?");
            $stmtDup->execute([$codigo, $id_producto]);
        } else {
            $stmtDup = $pdo->prepare("SELECT id_producto FROM productos WHERE codigo = ?");
            $stmtDup->execute([$codigo]);
        }

        if ($stmtDup->fetch()) {
            $errores[] = "El código '{$codigo}' ya está registrado en otro producto.";
        }
    }

    // Guardar en la base de datos si no hay errores
    if (empty($errores)) {
        try {
            if ($modo_edicion) {
                $sql = "UPDATE productos
                        SET codigo = ?, nombre = ?, descripcion = ?, precio = ?,
                            stock_actual = ?, stock_minimo = ?, id_categoria = ?
                        WHERE id_producto = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $codigo,
                    $nombre,
                    $descripcion !== '' ? $descripcion : null,
                    (float)$precio,
                    (int)$stock_actual,
                    (int)$stock_minimo,
                    (int)$id_categoria,
                    $id_producto
                ]);
                set_flash('success', 'Producto actualizado correctamente.');
            } else {
                $sql = "INSERT INTO productos (codigo, nombre, descripcion, precio, stock_actual, stock_minimo, id_categoria)
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $codigo,
                    $nombre,
                    $descripcion !== '' ? $descripcion : null,
                    (float)$precio,
                    (int)$stock_actual,
                    (int)$stock_minimo,
                    (int)$id_categoria
                ]);
                set_flash('success', 'Producto registrado correctamente.');
            }

            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            $errores[] = 'Error al guardar en la base de datos: ' . $e->getMessage();
        }
    }
}

$titulo_pagina = $modo_edicion ? 'Editar Producto' : 'Registrar Producto';
require_once 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h3 fw-bold mb-0"><?= e($titulo_pagina) ?></h1>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i> Volver al listado
            </a>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <?php if (!empty($errores)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errores as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="formProducto" method="POST" action="producto_form.php<?= $modo_edicion ? '?id=' . $id_producto : '' ?>" novalidate>
                    <?php if ($modo_edicion): ?>
                        <input type="hidden" name="id_producto" value="<?= (int)$id_producto ?>">
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="codigo" class="form-label">Código *</label>
                            <input type="text" class="form-control text-uppercase" id="codigo" name="codigo"
                                   maxlength="50" value="<?= e($producto['codigo']) ?>" placeholder="Ej: TS-006" required>
                            <div class="invalid-feedback">El código es obligatorio y único.</div>
                        </div>

                        <div class="col-md-8">
                            <label for="nombre" class="form-label">Nombre del producto *</label>
                            <input type="text" class="form-control" id="nombre" name="nombre"
                                   maxlength="120" value="<?= e($producto['nombre']) ?>" required>
                            <div class="invalid-feedback">Ingresa el nombre del producto.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="id_categoria" class="form-label">Categoría *</label>
                            <select class="form-select" id="id_categoria" name="id_categoria" required>
                                <option value="">Seleccione una categoría...</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?= (int)$cat['id_categoria'] ?>"
                                        <?= (string)$producto['id_categoria'] === (string)$cat['id_categoria'] ? 'selected' : '' ?>>
                                        <?= e($cat['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Selecciona una categoría.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="precio" class="form-label">Precio *</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" id="precio" name="precio"
                                       step="0.01" min="0" value="<?= e((string)$producto['precio']) ?>" required>
                                <div class="invalid-feedback">El precio no puede ser negativo.</div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="stock_actual" class="form-label">Stock actual *</label>
                            <input type="number" class="form-control" id="stock_actual" name="stock_actual"
                                   step="1" min="0" value="<?= e((string)$producto['stock_actual']) ?>" required>
                            <div class="invalid-feedback">El stock actual debe ser 0 o mayor.</div>
                            <?php if ($modo_edicion): ?>
                                <div class="form-text">Para registrar ingresos o ventas con historial, usa el módulo <strong>Movimientos</strong>.</div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <label for="stock_minimo" class="form-label">Stock mínimo *</label>
                            <input type="number" class="form-control" id="stock_minimo" name="stock_minimo"
                                   step="1" min="0" value="<?= e((string)$producto['stock_minimo']) ?>" required>
                            <div class="invalid-feedback">El stock mínimo debe ser 0 o mayor.</div>
                            <div class="form-text">Se mostrará una alerta si el stock actual baja de este valor.</div>
                        </div>

                        <div class="col-12">
                            <label for="descripcion" class="form-label">Descripción</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="3"
                                      placeholder="Detalles técnicos, compatibilidad, color..."><?= e($producto['descripcion']) ?></textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>
                            <?= $modo_edicion ? 'Guardar Cambios' : 'Registrar Producto' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>