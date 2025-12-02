<?php
include 'conexion.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function h($s){ return nl2br(htmlspecialchars($s)); }

$dni = trim($_GET['dni'] ?? '');
if ($dni===''){
  ?>
  <!DOCTYPE html>
  <html lang="es">
  <head>
    <meta charset="UTF-8">
    <title>Consulta de Producto</title>
    <link rel="stylesheet" href="assets/css/estilos.css?v=2">
  </head>
  <body>
    <div class="container">
      <h2>Consulta de Producto</h2>
      <form method="get">
        <p>Ingresá tu <strong>DNI</strong>:</p>
        <input type="text" name="dni" placeholder="Ej: 30123456" required>
        <br><br>
        <input type="submit" value="Consultar">
      </form>
    </div>
  </body>
  </html>
  <?php
  exit;
}

$stmt=$conn->prepare("SELECT id,nombre FROM clientes WHERE dni=? LIMIT 1");
$stmt->bind_param("s",$dni);
$stmt->execute();
$cliente=$stmt->get_result()->fetch_assoc();
if(!$cliente) exit("❌ DNI no encontrado.");
$cliente_id=(int)$cliente['id']; $cliente_nombre=$cliente['nombre'];

$stmt=$conn->prepare("SELECT id,nombre,descripcion,marca_modelo,estado FROM productos WHERE cliente_id=? ORDER BY id");
$stmt->bind_param("i",$cliente_id);
$stmt->execute();
$productos=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
if(!$productos) exit("❌ No hay productos asociados.");

$pid=(int)($_GET['producto_id']??0);
if($pid===0 && count($productos)===1) $pid=$productos[0]['id'];

$producto=null; $avances=[];
if($pid>0){
  $stmt=$conn->prepare("SELECT id,nombre,descripcion,marca_modelo,estado FROM productos WHERE id=? AND cliente_id=? LIMIT 1");
  $stmt->bind_param("ii",$pid,$cliente_id);
  $stmt->execute();
  $producto=$stmt->get_result()->fetch_assoc();
  if(!$producto) exit("❌ Ese producto no pertenece a este cliente.");

  $stmt=$conn->prepare("SELECT descripcion,fecha FROM avances WHERE producto_id=? ORDER BY fecha");
  $stmt->bind_param("i",$pid);
  $stmt->execute();
  $avances=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Seguimiento de Producto</title>
  <link rel="stylesheet" href="assets/css/estilos.css?v=2">
</head>
<body>
<div class="container">
  <h2>Seguimiento de tus productos</h2>
  <p><strong>DNI:</strong> <?=h($dni)?></p>
  <p><strong>Cliente:</strong> <?=h($cliente_nombre)?></p>

  <?php if(!$producto): ?>
    <?php if(count($productos)>1): ?>
      <p>Encontramos <strong><?=count($productos)?></strong> productos asociados. Elegí uno:</p>
      <?php foreach($productos as $p): ?>
        <div class="producto-item">
          <strong>#<?=h($p['id'])?> — <?=h($p['nombre'])?></strong><br>
          Marca/Modelo: <?=h($p['marca_modelo'])?><br>
          Estado: <?=h($p['estado'])?><br>
          <form method="get">
            <input type="hidden" name="dni" value="<?=h($dni)?>">
            <input type="hidden" name="producto_id" value="<?=$p['id']?>">
            <button type="submit">Ver avances</button>
          </form>
        </div>
      <?php endforeach; ?>
    <?php else: header("Location:?dni=".urlencode($dni)."&producto_id=".$productos[0]['id']); exit; ?>
    <?php endif; ?>
  <?php else: ?>
    <h3>Datos del Producto</h3>
    <p><strong>Nombre:</strong> <?=h($producto['nombre'])?></p>
    <p><strong>Marca y Modelo:</strong> <?=h($producto['marca_modelo'])?></p>
    <p><strong>Estado:</strong> <?=h($producto['estado'])?></p>
    <p><strong>Diagnóstico:</strong><br><?=h($producto['descripcion'])?></p>

    <h3>Historial de Avances</h3>
    <?php if($avances): foreach($avances as $a): ?>
      <div class="avance">
        <strong><?=date("d/m/Y H:i",strtotime($a['fecha']))?>:</strong><br>
        <?=h($a['descripcion'])?>
      </div>
    <?php endforeach; else: ?>
      <p>No hay avances registrados aún.</p>
    <?php endif; ?>
  <?php endif; ?>
</div>
</body>
</html>
