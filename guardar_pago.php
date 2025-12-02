<?php
include 'conexion.php';
session_start();

// recibir datos del formulario que se envía por POST
$cliente_id = (int) $_POST['cliente_id'];
$monto      = (float) $_POST['monto'];
$forma_pago = trim($_POST['forma_pago'] ?? '');
$asunto     = trim($_POST['asunto'] ?? '');
$info_extra = trim($_POST['info_extra'] ?? '');

$tarjeta_nombre = $_POST['tarjeta_nombre'] ?? null;
$tarjeta_cuotas = $_POST['tarjeta_cuotas'] ?? null;

//validar datos básicos
if ($cliente_id <= 0 || $monto <= 0 || $forma_pago === '') {
    die("❌ Datos inválidos para registrar el pago.");
}

// insertar pago en la base de datos
$query = "INSERT INTO pagos (
    cliente_id, monto, forma_pago, tarjeta_nombre, tarjeta_cuotas, asunto, info_extra
) VALUES (?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($query);
$stmt->bind_param(
    "idsssss",
    $cliente_id, $monto, $forma_pago,
    $tarjeta_nombre, $tarjeta_cuotas,
    $asunto, $info_extra
);
$stmt->execute();



if (!empty($_SERVER['HTTP_REFERER'])) {
    // Volver a la página del botón
    header("Location: " . $_SERVER['HTTP_REFERER']);
} else {
    // Si no hay referer, usar el rol
    if ($_SESSION['rol'] === 'admin') {
        header("Location: dashboard_admin.php");
    } else {
        header("Location: dashboard_tech.php");
    }
}
exit;

