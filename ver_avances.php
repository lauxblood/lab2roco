// ver_avances.php
include 'conexion.php';
$id = $_GET['id'] ?? '';
if (!$id) die("❌ Código no válido.");

$stmt = $conn->prepare("
  SELECT p.id, p.nombre
    FROM productos p
   WHERE p.cliente_id = ?
");
$stmt->bind_param("s", $id);
$stmt->execute();
$producto = $stmt->get_result()->fetch_assoc();
if (!$producto) die("❌ ID incorrecto.");

$avQ = $conn->prepare("
  SELECT descripcion, fecha
    FROM avances
   WHERE producto_id = ?
   ORDER BY fecha ASC
");
$avQ->bind_param("i", $producto['id']);
$avQ->execute();
$avances = $avQ->get_result();

<h2>Avances de: <?= htmlspecialchars($producto['nombre']) ?></h2>
<ul>
  <?php while ($a = $avances->fetch_assoc()): ?>
    <li>
      <strong><?= date("d/m/Y H:i", strtotime($a['fecha'])) ?>:</strong><br>
      <?= nl2br(htmlspecialchars($a['descripcion'])) ?>
    </li>
  <?php endwhile; ?>
</ul>
