<?php
include 'conexion.php';
session_start();

// Validar que el usuario logueado sea admin
if ($_SESSION['rol'] !== 'admin') {
    die("Acceso denegado: solo admin puede gestionar roles.");
}

// Inicializar variable de búsqueda
$NombreBuscado = $_GET['nombre'] ?? '';

// Si se ingreso el nombre, preparar consulta filtrada
if (!empty($NombreBuscado)) {
    $stmt = $conn->prepare("SELECT id, nombre, email, rol FROM usuarios WHERE nombre = ?");
    $stmt->bind_param("s", $NombreBuscado);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    // Consulta general
    $result = $conn->query("SELECT id, nombre, email, rol FROM usuarios ORDER BY nombre ASC");
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Usuarios</title>
    <link rel="stylesheet" href="assets/css/estilos.css?v=2">
</head>
<body>

<h1>Gestión de Usuarios</h1>

<!-- Formulario de busqueda por Nombre -->
<form method="get" action="">
    <label for="nombre"><h2>Buscar por Nombre</h2></label>
    <input type="text" name="nombre" id="nombre" value="<?= htmlspecialchars($NombreBuscado) ?>">
    <button type="submit">Buscar</button>
    <a href="ver_usuarios.php">Mostrar todos</a>
</form>

<table border="1" cellpadding="8">
<tr>
    <th>Nombre</th>
    <th>Email</th>
    <th>Rol actual</th>
    <th>Acciones</th>
</tr>

<?php while($u = $result->fetch_assoc()): ?>
<tr>
    <td><?= htmlspecialchars($u['nombre']) ?></td>
    <td><?= htmlspecialchars($u['email']) ?></td>
    <td><?= htmlspecialchars($u['rol']) ?></td>
    <td>
        <!-- Formulario para cambiar rol -->
        <form method="post" action="cambiar_rol.php" style="display:inline;">
            <input type="hidden" name="id_usuario" value="<?= $u['id'] ?>">
            <select name="nuevo_rol">
                <option value="admin" <?= $u['rol'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                <option value="tech" <?= $u['rol'] === 'tech' ? 'selected' : '' ?>>Tech</option>
            </select>
            <button type="submit">Actualizar</button>
        </form>
    </td>
</tr>
<?php endwhile; ?>
</table>

</body>
</html>
