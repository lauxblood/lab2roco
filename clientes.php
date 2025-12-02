<?php
include 'conexion.php';

// Inicializar variable de búsqueda
$dniBuscado = $_GET['dni'] ?? '';

// Si se ingresó un DNI, preparar consulta filtrada
if (!empty($dniBuscado)) {
    $stmt = $conn->prepare("SELECT id, nombre, dni, email, telefono FROM clientes WHERE dni = ?");
    $stmt->bind_param("s", $dniBuscado);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    // Consulta general
    $result = $conn->query("SELECT id, nombre, dni, email, telefono FROM clientes ORDER BY nombre ASC");
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Clientes</title>
    <link rel="stylesheet" href="assets/css/estilos.css?v=2">
</head>
<body>

<h1>Clientes</h1>

<!-- Formulario de busqueda por DNI -->
<form method="get" action="">
    <label for="dni"><h2>Buscar por DNI</h2></label>
    <input type="text" name="dni" id="dni" value="<?= htmlspecialchars($dniBuscado) ?>">
    <button type="submit">Buscar</button>
    <a href="clientes.php">Mostrar todos</a>
</form>

<table border="1" cellpadding="8">
<tr>
    <th>Nombre</th>
    <th>DNI</th>
    <th>Email</th>
    <th>Teléfono</th>
    <th>Acciones</th>
</tr>

<?php while($c = $result->fetch_assoc()): ?>
<tr>
    <td><?= htmlspecialchars($c['nombre']) ?></td>
    <td><?= htmlspecialchars($c['dni']) ?></td>
    <td><?= htmlspecialchars($c['email']) ?></td>
    <td><?= htmlspecialchars($c['telefono']) ?></td>
    <td>
        <a href="cliente_detalle.php?id=<?= $c['id'] ?>">👁️ Ver detalle</a>
    </td>
</tr>
<?php endwhile; ?>
</table>

</body>
</html>
