<?php
/**
 * Archivo: config/conexion.php
 * Propósito: Conexión segura a MySQL mediante PDO y funciones auxiliares.
 */

// Iniciar la sesión si aún no está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Parámetros de conexión para XAMPP por defecto
$db_host = 'localhost';
$db_name = 'tecnostock_db';
$db_user = 'root';
$db_pass = ''; // En XAMPP suele venir vacía

try {
    $dsn = "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4";
    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lanza excepciones ante errores SQL
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Devuelve arreglos asociativos
        PDO::ATTR_EMULATE_PREPARES   => false                   // Usa consultas preparadas nativas
    ];

    $pdo = new PDO($dsn, $db_user, $db_pass, $opciones);
} catch (PDOException $e) {
    // En producción no se muestran detalles internos; aquí ayuda al diagnóstico local
    die("Error de conexión a la base de datos: " . htmlspecialchars($e->getMessage()));
}

/**
 * Escapa texto para imprimirlo de forma segura en HTML (previene XSS).
 */
function e(?string $texto): string
{
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

/**
 * Guarda un mensaje temporal (flash) en la sesión para mostrarlo tras una redirección.
 * $tipo puede ser: success, danger, warning, info.
 */
function set_flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'] = [
        'tipo'    => $tipo,
        'mensaje' => $mensaje
    ];
}

/**
 * Recupera y elimina el mensaje flash de la sesión.
 */
function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}