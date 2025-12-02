<?php
session_start();
include 'conexion.php'; 

// --- Validación sesión y rol ---
if (!isset($_SESSION['usuario_id']) || !in_array($_SESSION['rol'], ['admin','tech'])) {
    header("Location: index.php");
    exit;
}

// --- Variables claves ---
$usuario_id   = $_SESSION['usuario_id'];
$rol          = $_SESSION['rol'];
$dashboard    = $rol === 'admin' ? 'dashboard_admin.php' : 'dashboard_tech.php'; //link retorno
$productoId   = intval($_GET['id'] ?? 0); //sino es valido corta el flujo
if ($productoId <= 0) die("❌ Producto no válido.");

// --- Traer nombre usuario ---
$stmt = $conn->prepare("SELECT nombre FROM helpdesk.usuarios WHERE id = ?");
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$stmt->bind_result($nombre_usuario);
$stmt->fetch();
$stmt->close();

// --- Procesar POST ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['descripcion'])) {
    $desc = trim($_POST['descripcion']);
    if (strlen($desc) > 300) die("❌ Texto demasiado largo.");
    //---SE GUARDA EL AVANCE EN LA BD---
    $stmt = $conn->prepare("INSERT INTO avances (producto_id, descripcion, usuario_id, nombre_usuario, fecha) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("isis", $productoId, $desc, $usuario_id, $nombre_usuario);
    $stmt->execute();
    header("Location: ?id=$productoId");
    exit;
}

// --- Traer historial  ----  Se obtiene la url con $_GET['id'] 
$historial = [];
$stmt = $conn->prepare("SELECT descripcion, nombre_usuario, fecha 
                        FROM avances 
                        WHERE producto_id = ?
                        ORDER BY fecha DESC");
$stmt->bind_param("i", $productoId);
$stmt->execute();
$stmt->bind_result($descripcion, $nombre_avance, $fecha);
while ($stmt->fetch()) {
    $historial[] = ['descripcion'=>$descripcion,'nombre_usuario'=>$nombre_avance,'fecha'=>$fecha];
}
$stmt->close();
?>


<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">

  <title>Registrar Avance</title>
</head>
<body>
  <h2>Avances para producto #<?= htmlspecialchars($productoId) ?></h2>
  <p><strong>Usuario:</strong> <?= htmlspecialchars($nombre_usuario) ?></p>

  <form method="POST">
    <textarea name="descripcion" rows="6" cols="60" maxlength="1000" required></textarea><br>
    <button type="submit">💾 Guardar avance</button>
    <a href="<?= htmlspecialchars($dashboard) ?>">← Volver al panel</a>
  </form>

  <hr>
  <h3>Historial</h3>
  <?php if (empty($historial)): ?>
    <p>No hay avances registrados.</p>
  <?php else: ?>
    <ul>
      <?php foreach ($historial as $item): ?>
        <li>
          <strong><?= htmlspecialchars($item['nombre_usuario']) ?></strong> — <em><?= htmlspecialchars($item['fecha']) ?></em><br>
          <?= nl2br(htmlspecialchars($item['descripcion'])) ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</body>
</html>
