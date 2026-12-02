<?php
/**
 * Archivo: login.php
 * Propósito: Inicio de sesión seguro con PHP y PDO.
 */
require_once 'config/conexion.php';

// Si ya tiene sesión activa, redirigir al inventario
if (!empty($_SESSION['id_usuario'])) {
    header('Location: index.php');
    exit;
}

// Inicialización segura de contraseña para el usuario de prueba de database.sql
// Convierte la marca 'INIT_ADMIN_123' en un hash bcrypt real al primer uso.
$stmtInit = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE correo = ? AND clave = 'INIT_ADMIN_123'");
$stmtInit->execute(['admin@tecnostock.cl']);
if ($usuarioInit = $stmtInit->fetch()) {
    $hashSeguro = password_hash('admin123', PASSWORD_DEFAULT);
    $stmtUpd = $pdo->prepare("UPDATE usuarios SET clave = ? WHERE id_usuario = ?");
    $stmtUpd->execute([$hashSeguro, $usuarioInit['id_usuario']]);
}

$errores = [];
$correo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $clave  = $_POST['clave'] ?? '';

    // Validaciones del lado del servidor
    if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'Ingresa un correo electrónico válido.';
    }
    if ($clave === '') {
        $errores[] = 'Ingresa tu contraseña.';
    }

    if (empty($errores)) {
        // Consulta preparada para buscar usuario activo por correo
        $stmt = $pdo->prepare("SELECT id_usuario, nombre, correo, clave, estado FROM usuarios WHERE correo = ? LIMIT 1");
        $stmt->execute([$correo]);
        $usuario = $stmt->fetch();

        if ($usuario && (int)$usuario['estado'] === 1 && password_verify($clave, $usuario['clave'])) {
            // Regenerar ID de sesión para prevenir fijación de sesión
            session_regenerate_id(true);
            $_SESSION['id_usuario']     = $usuario['id_usuario'];
            $_SESSION['nombre_usuario'] = $usuario['nombre'];
            $_SESSION['correo_usuario'] = $usuario['correo'];

            set_flash('success', 'Bienvenido/a, ' . $usuario['nombre'] . '.');
            header('Location: index.php');
            exit;
        } else {
            $errores[] = 'Correo o contraseña incorrectos, o cuenta desactivada.';
        }
    }
}

$titulo_pagina = 'Iniciar Sesión';
require_once 'includes/header.php';
?>

<div class="row justify-content-center align-items-center" style="min-height: 75vh;">
    <div class="col-md-5 col-lg-4">
        <div class="card shadow border-0">
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <i class="bi bi-box-seam-fill text-primary display-5"></i>
                    <h1 class="h4 fw-bold mt-2 mb-0">TecnoStock</h1>
                    <p class="text-muted small">Acceso al sistema de inventario</p>
                </div>

                <?php if (!empty($errores)): ?>
                    <div class="alert alert-danger py-2">
                        <ul class="mb-0 ps-3 small">
                            <?php foreach ($errores as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="formLogin" method="POST" action="login.php" novalidate>
                    <div class="mb-3">
                        <label for="correo" class="form-label">Correo electrónico</label>
                        <input type="email" class="form-control" id="correo" name="correo"
                               value="<?= e($correo) ?>" placeholder="admin@tecnostock.cl" required>
                        <div class="invalid-feedback">Ingresa un correo electrónico válido.</div>
                    </div>

                    <div class="mb-3">
                        <label for="clave" class="form-label">Contraseña</label>
                        <input type="password" class="form-control" id="clave" name="clave"
                               placeholder="••••••••" required>
                        <div class="invalid-feedback">Ingresa tu contraseña.</div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Ingresar
                    </button>
                </form>

                <hr class="my-3">
                <p class="text-muted small text-center mb-0">
                    Usuario de prueba:<br>
                    <strong>admin@tecnostock.cl</strong> / <strong>admin123</strong>
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>