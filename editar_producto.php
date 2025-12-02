<?php
session_start();
include 'conexion.php';

// se valida el el id del producto a editar
$id = intval($_GET['id'] ?? 0);
if ($id <= 0) die("❌ ID inválido");
$producto = $conn->query("SELECT * FROM productos WHERE id=$id")->fetch_assoc();
if (!$producto) die("❌ Producto no encontrado");

// Bloquear si entregado
if ($producto['estado'] === 'entregado') {
    echo "<p style='color:orange'>Este producto está entregado y no puede editarse.</p>";
    $volver = ($_SESSION['rol'] === 'admin') ? 'dashboard_admin.php' :
              (($_SESSION['rol'] === 'tech') ? 'dashboard_tech.php' : 'index.php');
    echo "<a href='$volver'>← Volver</a>";
    exit;
};

// Procesar formulario SI se envió el POST del boton "Actualizar Producto"
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sql = "UPDATE productos SET nombre=?, marca_modelo=?, descripcion=?,
            estado=?, precio=?, cliente_id=?, usuario_modificacion=? WHERE id=?";

    $upd = $conn->prepare($sql);
    //se capturan los datos del formulario
    $nombre       = $_POST['nombre'];
    $marca_modelo = $_POST['marcamodelo'];
    $descripcion  = $_POST['descripcion'];
    $estado       = $_POST['estado'];
    $precio       = floatval($_POST['precio']);
    $cliente_id   = intval($_POST['cliente_id']);
    $usuario_mod  = $_SESSION['usuario_id'];
    $id_post      = intval($_POST['id']);
  // se llean los parametros 
    $upd->bind_param("ssssdiii",
        $nombre, $marca_modelo, $descripcion,
        $estado, $precio, $cliente_id, $usuario_mod, $id_post
    );

    if ($upd->execute()) {
        // ✅ Redirigir al dashboard según el rol
        if ($_SESSION['rol'] === 'admin') {
            header("Location: dashboard_admin.php");
        } else {
            header("Location: dashboard_tech.php");
        }
        exit;
    } else {
        echo "❌ Error: " . $upd->error;
    }   
}


?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Editar Producto</title>
  <link rel="stylesheet" href="assets/css/estilos.css">
</head>

<body>

  <h2>Editar Producto</h2>

 <form method="POST" action="editar_producto.php?id=<?= $producto['id'] ?>">

    <input type="hidden" name="id" value="<?= htmlspecialchars($producto['id']) ?>">

    <label>Nombre:</label><br>
    <input type="text" name="nombre" value="<?= htmlspecialchars($producto['nombre']) ?>" required><br><br>

    <label>Marca y Modelo:</label><br>
    <input type="text" name="marcamodelo" value="<?= htmlspecialchars($producto['marca_modelo']) ?>" required><br><br>

    <label>Descripción:</label><br>
    <textarea name="descripcion" required><?= htmlspecialchars($producto['descripcion']) ?></textarea><br><br>

    <label>Estado:</label><br>
    <select name="estado" required>
      <option value="diagnostico"  <?= $producto['estado']==='diagnostico'    ? 'selected':'' ?>>diagnostico</option>
      <option value="reparación"   <?= $producto['estado']==='reparación'   ? 'selected':'' ?>>reparación</option>
      <option value="terminado"    <?= $producto['estado']==='terminado'    ? 'selected':'' ?>>terminado</option>
      <option value="entregado"    <?= $producto['estado']==='entregado'    ? 'selected':'' ?>>entregado</option>
    </select><br><br>

    <label>Precio:</label><br>
    <input type="number" step="0.01" name="precio" value="<?= htmlspecialchars($producto['precio']) ?>" required><br><br>

    <label>Cliente:</label><br>
    <select name="cliente_id" required>
    <option value="">-- Seleccionar cliente --</option>
    <?php
    $resClientes = $conn->query("SELECT id, nombre FROM clientes ORDER BY nombre ASC");
    while ($c = $resClientes->fetch_assoc()):
    ?>
        <option value="<?= $c['id'] ?>" 
            <?= $c['id'] == $producto['cliente_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['nombre']) ?>
        </option>
    <?php endwhile; ?>
 </select>
<br><br>
    <input type="submit" class="btn btn-upload" value="Actualizar Producto">
</form>

</body>
</html>
