<?php
include 'conexion.php';

$id = intval($_GET['id'] ?? 0);

// --- Obtener datos del cliente ---
$stmt = $conn->prepare("SELECT * FROM clientes WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$cliente = $stmt->get_result()->fetch_assoc();

// --- Obtener productos (TABLA productos) ---
$stmtProd = $conn->prepare("
    SELECT id, nombre, marca_modelo, estado, precio, fecha_creacion
    FROM productos
    WHERE cliente_id = ?
    ORDER BY fecha_creacion DESC
");
$stmtProd->bind_param("i", $id);
$stmtProd->execute();
$productos = $stmtProd->get_result();

// Obtener pagos del cliente (TABLA pagos)
$stmtPagos = $conn->prepare("
    SELECT id, monto, forma_pago, asunto, info_extra, fecha
    FROM pagos
    WHERE cliente_id = ?
    ORDER BY fecha DESC
");
$stmtPagos->bind_param("i", $id);
$stmtPagos->execute();
$pagos = $stmtPagos->get_result();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Detalle del Cliente</title>
    <link rel="stylesheet" href="assets/css/estilos.css?v=2">
</head>
<body>
<h2>Datos personales de:</h2>
<h1><?= htmlspecialchars($cliente['nombre']) ?></h1>
<h1>Email: <?= htmlspecialchars($cliente['email']) ?></h1>
<h1>Teléfono: <?= htmlspecialchars($cliente['telefono']) ?></h1>
<hr>

<h2>Productos a su nombre</h2>

<?php if ($productos->num_rows === 0): ?>
<p>No tiene productos registrados.</p>
<?php else: ?>
<table border="1" cellpadding="8">
<tr>
    <th>Nombre</th>
    <th>Modelo</th>
    <th>Estado</th>
    <th>Precio</th>
    <th>Fecha</th>
    <th>Ver</th>
</tr>

<?php while ($p = $productos->fetch_assoc()): ?>
<tr>
    <td><?= htmlspecialchars($p['nombre']) ?></td>
    <td><?= htmlspecialchars($p['marca_modelo']) ?></td>
    <td><?= htmlspecialchars($p['estado']) ?></td>
    <td>$<?= number_format($p['precio'], 2) ?></td>
    <td><?= htmlspecialchars($p['fecha_creacion']) ?></td>
    <td><a href="ver_producto.php?id=<?= $p['id'] ?>">👁️</a></td>
</tr>
<?php endwhile; ?>
</table>
<?php endif; ?>


<h2>Pagos realizados</h2>

<?php if ($pagos->num_rows === 0): ?>
<p>No tiene pagos registrados.</p>
<?php else: ?>
<table border="1" cellpadding="8">
<tr>
    <th>Monto</th>
    <th>Forma de pago</th>
    <th>Asunto</th>
    <th>Extra</th>
    <th>Fecha</th>
</tr>

<?php while ($pg = $pagos->fetch_assoc()): ?>
<tr>
    <td>$<?= number_format($pg['monto'], 2) ?></td>
    <td><?= htmlspecialchars($pg['forma_pago']) ?></td>
    <td><?= htmlspecialchars($pg['asunto']) ?></td>
    <td><?= htmlspecialchars($pg['info_extra']) ?></td>
    <td><?= htmlspecialchars($pg['fecha']) ?></td>
</tr>
<?php endwhile; ?>
</table>
<?php endif; ?>

</body>
</html>
