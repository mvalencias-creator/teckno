<?php
/**
 * Archivo: includes/auth.php
 * Propósito: Restringir el acceso únicamente a usuarios autenticados.
 */

if (empty($_SESSION['id_usuario'])) {
    set_flash('warning', 'Debes iniciar sesión para acceder al sistema.');
    header('Location: login.php');
    exit;
}