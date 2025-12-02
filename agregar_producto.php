<?php
session_start();
include('conexion.php');

// --- Validar extensiones ---
function esExtensionValida($ext, $tipo) {
    $permitidas = [
        'image' => ['jpg','jpeg','png','gif','webp'],
        'file'  => ['pdf','doc','docx','txt']
    ];
    return in_array(strtolower($ext), $permitidas[$tipo] ?? []);
}
$maxSize = 5 * 1024 * 1024; // 5 MB
$mensaje = '';

// --- Obtener nombre del usuario que agrega el producto ---
$usuario_id     = $_SESSION['usuario_id']; 
$nombre_usuario = '';
$stmtUser = $conn->prepare("SELECT nombre FROM helpdesk.usuarios WHERE id = ?"); 
$stmtUser->bind_param("i", $usuario_id);
$stmtUser->execute(); 
$stmtUser->bind_result($nombre_usuario);
$stmtUser->fetch(); // trae el valor y lo guarda en $nombre_usuario
$stmtUser->close();

// --- Procesar formulario ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre       = trim($_POST['nombre']);
    $marca_modelo = trim($_POST['marca']);
    $descripcion  = trim($_POST['descripcion']);
    $precio       = (float) $_POST['precio'];
    $cliente_id   = (int) $_POST['cliente_id'];

    // --- Insertar producto ---
    $sql = "INSERT INTO productos 
     (nombre, marca_modelo, descripcion, precio, cliente_id,
      usuario_modificacion, nombre_usuario_modificacion, fecha_modificacion)
     VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";

    $stmt = $conn->prepare($sql);

    // corregido: usuario_id es entero, no string
    $stmt->bind_param("ssdiiis",
        $nombre,
        $marca_modelo,
        $descripcion,
        $precio,
        $cliente_id,
        $usuario_id,
        $nombre_usuario
    );

    // --- Ejecutar inserción ---
    if ($stmt->execute()) {
        $productoId = $conn->insert_id; // ID recién insertado

        // --- Subir archivos ---
        if (!empty($_FILES['archivos']['name'][0])) {
            $destinos = ['image' => 'uploads/images/', 'file' => 'uploads/files/'];

            foreach ($_FILES['archivos']['error'] as $i => $error) {
                if ($error !== UPLOAD_ERR_OK) continue;

                $tmpName  = $_FILES['archivos']['tmp_name'][$i];
                $origName = basename($_FILES['archivos']['name'][$i]);
                $mimeType = mime_content_type($tmpName);
                $ext      = pathinfo($origName, PATHINFO_EXTENSION);

                $tipo = strpos($mimeType, 'image/') === 0 ? 'image' : 'file';
                if (!esExtensionValida($ext, $tipo)) {
                    echo "❌ Archivo no permitido: $origName<br>";
                    continue;
                }
                if (filesize($tmpName) > $maxSize) {
                    echo "❌ Archivo demasiado grande: $origName<br>";
                    continue;
                }

                $unique = uniqid('file_') . ".$ext";
                $target = $destinos[$tipo] . $unique;

                if (move_uploaded_file($tmpName, $target)) {
                    $ins = $conn->prepare("INSERT INTO archivos (producto_id, nombre_original, nombre_almacen, tipo) VALUES (?, ?, ?, ?)");
                    $ins->bind_param("isss", $productoId, $origName, $unique, $mimeType);
                    $ins->execute();
                } else {
                    echo "❌ Error al mover el archivo $origName<br>";
                }
            }
        }

        $mensaje = "✅ Producto y archivos subidos correctamente. <a href='dashboard_admin.php'>Volver al panel</a>";
    } else {
        $mensaje = "❌ Error al guardar producto: " . $stmt->error;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Agregar Producto</title>
  <link rel="stylesheet" href="assets/css/estilos.css">
</head>
<body>

<h1>Agregar nuevo producto ⚡</h1>
<p><strong>Usuario que agrega el producto:</strong> <?= htmlspecialchars($nombre_usuario) ?></p>

<?php if ($mensaje): ?>
  <p><?= $mensaje ?></p>
<?php endif; ?>

<form method="POST" action="agregar_producto.php" enctype="multipart/form-data">
  <label>Nombre:</label><br>
  <input type="text" name="nombre" required><br><br>

  <label>Marca y Modelo:</label><br>
  <input type="text" name="marca" required><br><br>

  <label>Descripción:</label><br>
  <textarea name="descripcion" required></textarea><br><br>

  <label>Precio:</label><br>
  <input type="number" step="0.01" name="precio" required><br><br>

  <label>Cliente:</label><br>
  <select name="cliente_id" required>
    <option value="">-- Seleccionar cliente --</option>
    <?php
    $clientes = $conn->query("SELECT id, nombre, dni FROM clientes ORDER BY nombre ASC");
    while ($c = $clientes->fetch_assoc()):
    ?>
      <option value="<?= $c['id'] ?>">
        <?= htmlspecialchars($c['nombre']) ?> (Código: <?= htmlspecialchars($c['dni']) ?>)
      </option>
    <?php endwhile; ?>
  </select><br><br>

  <label>Archivos (imágenes o documentos):</label><br>
  <input type="file" name="archivos[]" multiple><br><br>

  <input type="submit" value="Agregar Producto">
</form>

</body>
</html>
