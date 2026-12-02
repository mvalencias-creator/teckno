<?php
/**
 * Archivo: categorias.php
 * Propósito: Administración (CRUD lógico) de categorías de productos.
 */
require_once 'config/conexion.php';
require_once 'includes/auth.php';

$errores = [];
$editando = null;

// Si se solicita editar una categoría por GET
if (isset($_GET['editar']) && ctype_digit($_GET['editar'])) {
    $stmt = $pdo->prepare("SELECT * FROM categorias WHERE id_categoria = ?");
    $stmt->execute([(int)$_GET['editar']]);
    $editando = $stmt->fetch() ?: null;
}

// Procesar formularios POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    // 1. Cambiar estado (activar/desactivar)
    if ($accion === 'estado') {
        $id_cat = $_POST['id_categoria'] ?? '';
        $estado = $_POST['nuevo_estado'] ?? '';

        if (ctype_digit($id_cat) && in_array($estado, ['0', '1'], true)) {
            $stmt = $pdo->prepare("UPDATE categorias SET estado = ? WHERE id_categoria = ?");
            $stmt->execute([(int)$estado, (int)$id_cat]);
            set_flash('success', 'Estado de la categoría actualizado.');
        }
        header('Location: categorias.php');
        exit;
    }

    // 2. Crear o actualizar categoría
    if ($accion === 'guardar') {
        $id_cat      = $_POST['id_categoria'] ?? '';
        $nombre      = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');

        if ($nombre === '' || strlen($nombre) > 80) {
            $errores[] = 'El nombre de la categoría es obligatorio (máximo 80 caracteres).';
        }

        // Verificar nombre duplicado
        if ($nombre !== '') {
            if (ctype_digit($id_cat)) {
                $stmtDup = $pdo->prepare("SELECT id_categoria FROM categorias WHERE nombre = ? AND id_categoria != ?");
                $stmtDup->execute([$nombre, (int)$id_cat]);
            } else {
                $stmtDup = $pdo->prepare("SELECT id_categoria FROM categorias WHERE nombre = ?");
                $stmtDup->execute([$nombre]);
            }

            if ($stmtDup->fetch()) {
                $errores[] = 'Ya existe una categoría con ese nombre.';
            }
        }

        if (empty($errores)) {
            if (ctype_digit($id_cat)) {
                $stmt = $pdo->prepare("UPDATE categorias SET nombre = ?, descripcion = ? WHERE id_categoria = ?");
                $stmt->execute([$nombre, $descripcion !== '' ? $descripcion : null, (int)$id_cat]);
                set_flash('success', 'Categoría actualizada correctamente.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO categorias (nombre, descripcion) VALUES (?, ?)");
                $stmt->execute([$nombre, $descripcion !== '' ? $descripcion : null]);
                set_flash('success', 'Categoría creada correctamente.');
            }
            header('Location: categorias.php');
            exit;
        }
    }
}

// Listar categorías junto con la cantidad de productos asociados
$categorias = $pdo->query("
    SELECT c.*, COUNT(p.id_producto) AS total_productos
    FROM categorias c
    LEFT JOIN productos p ON p.id_categoria = c.id_categoria
    GROUP BY c.id_categoria
    ORDER BY c.nombre ASC
")->fetchAll();

$titulo_pagina = 'Categorías';
require_once 'includes/header.php';
?>

<h1 class="h3 fw-bold mb-4">Gestión de Categorías</h1>

<div class="row g-4">
    <!-- Formulario de creación/edición -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">
                <?= $editando ? 'Editar Categoría' : 'Nueva Categoría' ?>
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

                <form id="formCategoria" method="POST" action="categorias.php" novalidate>
                    <input type="hidden" name="accion" value="guardar">
                    <?php if ($editando): ?>
                        <input type="hidden" name="id_categoria" value="<?= (int)$editando['id_categoria'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="cat_nombre" class="form-label">Nombre *</label>
                        <input type="text" class="form-control" id="cat_nombre" name="nombre"
                               maxlength="80" value="<?= e($editando['nombre'] ?? ($_POST['nombre'] ?? '')) ?>" required>
                        <div class="invalid-feedback">Ingresa el nombre de la categoría.</div>
                    </div>

                    <div class="mb-3">
                        <label for="cat_descripcion" class="form-label">Descripción</label>
                        <textarea class="form-control" id="cat_descripcion" name="descripcion" rows="3"><?= e($editando['descripcion'] ?? ($_POST['descripcion'] ?? '')) ?></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <i class="bi bi-save me-1"></i> <?= $editando ? 'Actualizar' : 'Guardar' ?>
                        </button>
                        <?php if ($editando): ?>
                            <a href="categorias.php" class="btn btn-outline-secondary">Cancelar</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Listado de categorías -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Categoría</th>
                            <th class="text-center">Productos</th>
                            <th class="text-center">Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categorias as $cat): ?>
                            <?php $activa = (int)$cat['estado'] === 1; ?>
                            <tr class="<?= !$activa ? 'table-secondary text-muted' : '' ?>">
                                <td>
                                    <div class="fw-semibold"><?= e($cat['nombre']) ?></div>
                                    <div class="small text-muted"><?= e($cat['descripcion']) ?></div>
                                </td>
                                <td class="text-center">
                                    <span class="badge text-bg-light border"><?= (int)$cat['total_productos'] ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= $activa ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                        <?= $activa ? 'Activa' : 'Inactiva' ?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="categorias.php?editar=<?= (int)$cat['id_categoria'] ?>"
                                       class="btn btn-sm btn-outline-primary" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="categorias.php" class="d-inline form-confirmar"
                                          data-mensaje="<?= $activa ? '¿Desactivar esta categoría?' : '¿Reactivar esta categoría?' ?>">
                                        <input type="hidden" name="accion" value="estado">
                                        <input type="hidden" name="id_categoria" value="<?= (int)$cat['id_categoria'] ?>">
                                        <input type="hidden" name="nuevo_estado" value="<?= $activa ? 0 : 1 ?>">
                                        <button type="submit"
                                                class="btn btn-sm <?= $activa ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                                                title="<?= $activa ? 'Desactivar' : 'Reactivar' ?>">
                                            <i class="bi <?= $activa ? 'bi-slash-circle' : 'bi-check-circle' ?>"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>