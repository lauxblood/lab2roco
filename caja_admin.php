<?php
include 'conexion.php';

// --- fecha actual y mes actual ---
$hoy = date('Y-m-d');
$mesActual = date('Y-m');

// --- Pagos Totales ---
$resTotal = $conn->query("SELECT SUM(monto) AS total FROM pagos");
$totalHistorico = $resTotal->fetch_assoc()['total'] ?? 0;

$resMes = $conn->query("SELECT SUM(monto) AS total FROM pagos WHERE DATE_FORMAT(fecha, '%Y-%m') = '$mesActual'");
$totalMes = $resMes->fetch_assoc()['total'] ?? 0;

$resDia = $conn->query("SELECT SUM(monto) AS total FROM pagos WHERE DATE(fecha) = '$hoy'");
$totalDia = $resDia->fetch_assoc()['total'] ?? 0;

// Productos con cliente aca cambia el id  
// por el nombre real que esta en su tabla
$productos = $conn->query("
  SELECT productos.*, clientes.nombre AS cliente_nombre
  FROM productos
  JOIN clientes ON productos.cliente_id = clientes.id 
  ORDER BY productos.id DESC
");

// 💰 Pagos con cliente
$pagos = $conn->query("
  SELECT pagos.*, clientes.nombre AS cliente_nombre
  FROM pagos
  JOIN clientes ON pagos.cliente_id = clientes.id
  ORDER BY pagos.fecha DESC
");

// 📈 Avances FIJARME
$avances = $conn->query("
  SELECT avances.*, productos.nombre AS producto_nombre, productos.id AS producto_id,
         usuarios.nombre AS nombre_usuario,
         DATEDIFF(NOW(), productos.fecha_creacion) AS dias_transcurridos
  FROM avances
  JOIN productos ON avances.producto_id = productos.id
  JOIN usuarios ON avances.usuario_id = usuarios.id
  WHERE productos.estado IN ('diagnostico', 'reparación', 'terminado', 'entregado')
  ORDER BY avances.fecha DESC
");


?>

<!DOCTYPE html>
<html>
<head>
  <title>Caja - Admin</title>
  <link rel="stylesheet" href="assets/css/estilos.css">
</head>
<body>

<p style="margin-top:30px;"><a href="dashboard_admin.php">← Volver al panel</a></p>

<h2>💵 Totales de ingresos</h2>
<ul style="font-size:1.1rem;">
  <li><strong>Total histórico:</strong> $<?= number_format($totalHistorico, 2) ?></li>
  <li><strong>Total del mes (<?= date('m/Y') ?>):</strong> $<?= number_format($totalMes, 2) ?></li>
  <li><strong>Total del día (<?= date('d/m/Y') ?>):</strong> $<?= number_format($totalDia, 2) ?></li>
</ul>

<h2>📦 Productos ingresados</h2>
<table>
  <tr>
    <th>ID</th>
    <th>Nombre</th>
    <th>Marca/Modelo</th>
    <th>Estado</th>
    <th>Precio</th>
    <th>Fecha creación</th>
    <th>Usuario</th>
    <th>Fecha modificación</th>
    <th>Cliente</th>
  </tr>
  <?php while ($row = $productos->fetch_assoc()) { ?>
    <tr>
      <td><?= $row['id'] ?></td>
      <td><?= htmlspecialchars($row['nombre']) ?></td>
      <td><?= htmlspecialchars($row['marca_modelo']) ?></td>
      <td><?= htmlspecialchars($row['estado']) ?></td>
      <td>$<?= number_format($row['precio'], 2) ?></td>
      <td><?= $row['fecha_creacion'] ?></td>
      <td><?= htmlspecialchars($row['nombre_usuario_modificacion']) ?></td>
      <td><?= $row['fecha_modificacion'] ?></td>
      <td><?= htmlspecialchars($row['cliente_nombre']) ?></td>
    </tr>
  <?php } ?>
</table>

<h2>💰 Pagos registrados</h2>
<table>
  <tr>
    <th>ID</th>
    <th>Fecha</th>
    <th>Cliente</th>
    <th>Monto</th>
    <th>Forma de pago</th>
    <th>Asunto</th>
    <th>Info extra</th>
  </tr>
  <?php while ($pago = $pagos->fetch_assoc()) { ?>
    <tr>
      <td><?= $pago['id'] ?></td>
      <td><?= $pago['fecha'] ?></td>
      <td><?= htmlspecialchars($pago['cliente_nombre']) ?></td>
      <td>$<?= number_format($pago['monto'], 2) ?></td>
      <td><?= htmlspecialchars($pago['forma_pago']) ?></td>
      <td><?= htmlspecialchars($pago['asunto']) ?></td>
      <td><?= nl2br(htmlspecialchars($pago['info_extra'])) ?></td>
    </tr>
  <?php } ?>
</table>

<h2>📈 Avances de productos abiertos o en curso</h2>
<table>
  <tr>
    <th>ID avance</th>
    <th>Producto</th>
    <th>Descripción</th>
    <th>Fecha del avance</th>
    <th>Usuario</th>
    <th>Días desde ingreso</th>
  </tr>
  <?php while ($row = $avances->fetch_assoc()) { ?>
    <tr>
      <td><?= $row['id'] ?></td>
      <td><?= htmlspecialchars($row['producto_nombre']) ?> (ID <?= $row['producto_id'] ?>)</td>
      <td><?= nl2br(htmlspecialchars($row['descripcion'])) ?></td>
      <td><?= $row['fecha'] ?></td>
      <td><?= htmlspecialchars($row['nombre_usuario']) ?></td>
      <td><?= $row['dias_transcurridos'] ?> días</td>
    </tr>
  <?php } ?>
</table>

</body>
</html>
