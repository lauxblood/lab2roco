<?php
session_start();
include 'conexion.php';

$hoy = date('Y-m-d');

// PAGOS REALIZADOS HOY
$pagosHoy = $conn->query("
  SELECT pagos.*, clientes.nombre AS cliente_nombre
  FROM pagos
  JOIN clientes ON pagos.cliente_id = clientes.id
  ORDER BY pagos.fecha DESC
");

$totalHoy = 0;
$pagos = [];
while ($pago = $pagosHoy->fetch_assoc()) {
    $totalHoy += $pago['monto'];
    $pagos[] = $pago;
}

// PRODUCTOS INGRESADOS HOY
$productosHoy = $conn->query("
  SELECT 
    productos.*, 
    productos.nombre,
    productos.marca_modelo,
    productos.precio,
    clientes.nombre AS cliente_nombre
  FROM productos
  JOIN clientes ON productos.cliente_id = clientes.id
  WHERE DATE(productos.`fecha_creacion`) = '$hoy'
");


// AVANCES REGISTRADOS HOY
$avancesHoy = $conn->query("
  SELECT a.descripcion, a.nombre_usuario, p.nombre AS producto_nombre
  FROM avances a
  INNER JOIN productos p ON a.producto_id = p.id
  WHERE DATE(a.fecha) = '$hoy'
");

?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Caja del Día</title>
  <link rel="stylesheet" href="assets/css/estilos.css">
</head>
<body>

<h1>📅 Caja del Día - <?= date('d/m/Y') ?></h1>
<p style="margin-top:30px;"><a href="dashboard_admin.php">← Volver al panel</a></p>

<h2 style="background:#2ecc71; color:white; padding:15px; border-radius:8px;">
  💰 Total recaudado hoy: $<?= number_format($totalHoy, 2) ?>
</h2>


<h3>Pagos registrados</h3>
<table>
  <tr>
    <th>Cliente</th>
    <th>Forma de pago</th>
    <th>Monto</th>
  </tr>
  <?php foreach ($pagos as $p): ?>
    <tr>
      <td><?= htmlspecialchars($p['cliente_nombre']) ?></td>
      <td><?= htmlspecialchars($p['forma_pago']) ?></td>
      <td>$<?= number_format($p['monto'], 2) ?></td>
    </tr>
  <?php endforeach; ?>
</table>

<h3>Productos ingresados</h3>
<table>
  <tr>
    <th>Nombre</th>
    <th>Marca/Modelo</th>
    <th>Cliente</th>
    <th>Precio</th>
  </tr>
  <?php while ($prod = $productosHoy->fetch_assoc()): ?>
    <tr>
      <td><?= htmlspecialchars($prod['nombre']) ?></td>
      <td><?= htmlspecialchars($prod['marca_modelo']) ?></td>
      <td><?= htmlspecialchars($prod['cliente_nombre']) ?></td>
      <td>$<?= number_format($prod['precio'], 2) ?></td>
    </tr>
  <?php endwhile; ?>
</table>

<h3>Avances registrados</h3>
<table>
  <tr>
    <th>Producto</th>
    <th>Descripción</th>
    <th>Usuario</th>
  </tr>
  <?php while ($avance = $avancesHoy->fetch_assoc()): ?>
    <tr>
      <td><?= htmlspecialchars($avance['producto_nombre']) ?></td>
      <td><?= htmlspecialchars($avance['descripcion']) ?></td>
      <td><?= htmlspecialchars($avance['nombre_usuario']) ?></td>
    </tr>
  <?php endwhile; ?>
</table>

</body>
</html>
