<?php
session_start();
include 'conexion.php';

// VALIDACION DE SESION
if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}
$usuario_id = $_SESSION['usuario_id'];
$rol        = $_SESSION['rol'];
$productoId = isset($_GET['id']) ? intval($_GET['id']) : 0; 
if ($productoId <= 0) {
    die("❌ Producto no válido.");
}

// CARGAR DATOS DEL PRODUCTO Y DEL CLIENTE
$stmt = $conn->prepare("
    SELECT p.*, c.nombre AS nombre_cliente, c.dni AS dni
    FROM productos p
    LEFT JOIN clientes c ON p.cliente_id = c.id
    
    WHERE p.id = ?
");
$stmt->bind_param("i", $productoId);
$stmt->execute();
$producto = $stmt->get_result()->fetch_assoc();

if (!$producto) {
    die("❌ Producto no encontrado.");
}

// CARGAR IMAGEN PRINCIPAL
$fQ = $conn->prepare("
  SELECT nombre_almacen, nombre_original, tipo
  FROM archivos
  WHERE producto_id = ?
    AND tipo LIKE 'image/%'
  ORDER BY id ASC
  LIMIT 1
");
$fQ->bind_param("i", $productoId);
$fQ->execute();
$imagen = $fQ->get_result()->fetch_assoc();

// CARGAR HISTORIAL DE AVANCES
$avQ = $conn->prepare("
  SELECT descripcion, fecha
  FROM avances
  WHERE producto_id = ?
  ORDER BY fecha ASC
");
$avQ->bind_param("i", $productoId);
$avQ->execute();
$avances = $avQ->get_result();
?>



<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Detalle de Producto</title>
  <link rel="stylesheet" href="assets/css/estilos.css">
</head>
<body>
<div class="container">

  <h2><?= htmlspecialchars($producto['nombre']) ?></h2>

  <div class="producto-detalle">
    <?php if ($imagen): ?>
      <img
        src="uploads/images/<?= htmlspecialchars($imagen['nombre_almacen']) ?>"
        alt="<?= htmlspecialchars($imagen['nombre_original']) ?>"
        class="img-producto"
      >
    <?php else: ?>
      <div class="img-producto placeholder">Sin imagen</div>
    <?php endif; ?>

    <div class="producto-info">
      <p><strong>Descripción:</strong><br>
        <?= nl2br(htmlspecialchars($producto['descripcion'])) ?></p>
      <p><strong>Marca y Modelo:</strong> <?= htmlspecialchars($producto['marca_modelo']) ?></p>
      <p><strong>Estado:</strong> <?= htmlspecialchars($producto['estado']) ?></p>
      <p><strong>Precio:</strong> $<?= number_format($producto['precio'], 2) ?></p>
    </div>
  </div>

  <h3>Datos del Cliente</h3>
  <p><strong>Cliente:</strong> <?= htmlspecialchars($producto['nombre_cliente']) ?></p>
  <p><strong>DNI del Cliente:</strong> <?= htmlspecialchars($producto['dni']) ?></p>


  <h3>Historial de Avances</h3>
  <?php if ($avances->num_rows): ?>
    <ul style="list-style: none; padding-left: 0;">
      <?php while ($a = $avances->fetch_assoc()): ?>
        <li class="avance-item">
          <strong><?= date("d/m/Y H:i", strtotime($a['fecha'])) ?>:</strong><br>
          <?= nl2br(htmlspecialchars($a['descripcion'])) ?>
        </li>
      <?php endwhile; ?>
    </ul>
  <?php else: ?>
    <p>No hay avances registrados aún.</p>
  <?php endif; ?>

  <p>
    <a href="<?= $rol === 'admin' ? 'dashboard_admin.php' : ($rol === 'recepcionista' ? 'dashboard_recepcionista.php' : 'dashboard_user.php') ?>" class="btn-back">
      ← Volver al panel
    </a>
  </p>

</div>
</body>
</html>
