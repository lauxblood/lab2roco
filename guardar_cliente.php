<?php 
include 'conexion.php';

$nombre    = $_POST['nombre'] ?? null; 
$dni       = $_POST['dni'] ?? null;
$email     = $_POST['email'] ?? null;
$telefono  = $_POST['telefono'] ?? null; 
$direccion = $_POST['direccion'] ?? null; 

if (empty($nombre) || empty($dni)) {
    die("❌ Error: faltan datos obligatorios (nombre y DNI).");
}

// --- Verificar si ya existe el DNI ---
$check = $conn->prepare("SELECT id FROM clientes WHERE dni = ?");
$check->bind_param("s", $dni);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    die("⚠️ Error: ya existe un cliente con ese DNI.");
}

// --- Insertar si no existe ---
$stmt = $conn->prepare("INSERT INTO clientes (nombre, dni, email, telefono, direccion) 
                        VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $nombre, $dni, $email, $telefono, $direccion);

if ($stmt->execute()) {
    header("Location: clientes.php?ok=1");
    exit;
} else {
    die("❌ Error al guardar cliente: " . $stmt->error);
}
?>
