<?php
include 'conexion.php';
session_start();

// --- SOLO ADMIN ---
if ($_SESSION['rol'] !== 'admin') {
    die("Acceso denegado.");
}

$id_usuario = intval($_POST['id_usuario']);
$nuevo_rol = $_POST['nuevo_rol'];

// --- Validar que el rol sea válido ---
$roles_permitidos = ['admin','tech'];
if (!in_array($nuevo_rol, $roles_permitidos)) {
    die("Rol inválido.");
}

// --- Actualizar rol en la base de datos ---
$stmt = $conn->prepare("UPDATE usuarios SET rol = ? WHERE id = ?");
$stmt->bind_param("si", $nuevo_rol, $id_usuario);

if ($stmt->execute()) {
    header("Location: ver_usuarios.php"); // redirige de nuevo al listado
    exit;
} else {
    echo "Error al actualizar el rol.";
}
?>
