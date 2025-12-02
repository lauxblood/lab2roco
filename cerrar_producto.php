<?php
session_start();
include 'conexion.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    die("ID inválido.");
}

// --- Actualizar estado del producto a 'entregado' ---
$stmt = $conn->prepare("
  UPDATE productos
     SET estado              = 'entregado',
         fecha_modificacion   = NOW(),
         usuario_modificacion = ?
   WHERE id = ?
");
$stmt->bind_param("ii", $_SESSION['usuario_id'], $id);

if ($stmt->execute()) {
    $stmt->close();

    // Redirigir según el rol del usuario
    if ($_SESSION['rol'] === 'admin') {
        header("Location: dashboard_admin.php");
    } else {
        header("Location: dashboard_tech.php");
    }
    exit;
} else {
    echo "❌ Error al cerrar producto: " . $stmt->error;
}
