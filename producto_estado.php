<?php
/**
 * Archivo: producto_estado.php
 * Propósito: Desactivar o reactivar productos (borrado lógico, nunca eliminación física).
 */
require_once 'config/conexion.php';
require_once 'includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id_producto  = $_POST['id_producto'] ?? '';
$nuevo_estado = $_POST['nuevo_estado'] ?? '';

if (!ctype_digit($id_producto) || !in_array($nuevo_estado, ['0', '1'], true)) {
    set_flash('danger', 'Solicitud inválida.');
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("UPDATE productos SET estado = ? WHERE id_producto = ?");
$stmt->execute([(int)$nuevo_estado, (int)$id_producto]);

if ($stmt->rowCount() > 0) {
    $accion = $nuevo_estado === '0' ? 'desactivado' : 'reactivado';
    set_flash('success', "El producto fue {$accion} correctamente.");
} else {
    set_flash('warning', 'No se realizaron cambios en el producto.');
}

header('Location: index.php');
exit;