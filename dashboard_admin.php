<?php
session_start();
include 'conexion.php';

// SOLO ADMIN
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// Filtro por estado
$estadosPermitidos = ['diagnostico', 'reparación', 'terminado', 'entregado']; // se validan estos estados
$filtro = $_GET['estado'] ?? ''; // recibido por GET el estado a filtrar

$where = ''; //si es valdio se arma una cláusula WHERE
$params = []; // parámetros de la consulta
$types  = ''; // tipos de datos para bind_param


if (in_array($filtro, $estadosPermitidos)) {
    $where  = 'WHERE p.estado = ?';
    $params = [$filtro];
    $types  = 's';
}

// Consulta SQL de productos
//la p es un alias para productos
$sql = "
    SELECT 
        p.id, 
        p.nombre, 
        p.marca_modelo, 
        p.estado,
        p.precio, 
        p.cliente_id,
        p.fecha_creacion,
        c.nombre AS cliente_nombre,
        MIN(a.nombre_almacen) AS thumb
    FROM productos p
    LEFT JOIN clientes c ON c.id = p.cliente_id
    LEFT JOIN archivos a ON a.producto_id = p.id AND a.tipo LIKE 'image/%'
    $where
    GROUP BY p.id
    ORDER BY p.fecha_creacion DESC
";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$resultado = $stmt->get_result();
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Administración HELP-DESK</title>
    <link rel="stylesheet" href="assets/css/estilos.css?v=2">
</head>

<body>

<header>
    <h1>Panel de Administración HELP-DESK</h1>

    <nav class="botones">
        <a href="agregar_producto.php" class="btn btn-upload">＋ Agregar</a>
        <a href="clientes.php" class="btn btn-upload">Ver Clientes</a>
        <a href="ver_usuarios.php" class="btn btn-upload">Ver Usuarios</a>
        <a href="caja_admin.php" class="btn btn-upload">Caja Historia 💰</a>
        <a href="caja_dia.php" class="btn btn-upload">Caja Día 📅</a>
        <a href="logout.php" class="btn btn-back">🔒 Salir</a>
    </nav>
</header>


<main class="contenedor-flex">

    <!-- Registrar cliente -->
    <section class="caja">
        <h2>🧑‍💼 Registrar nuevo cliente</h2>

        <?php if (isset($_GET['error']) && $_GET['error'] === 'dni'): ?>
            <div class="alert error">⚠️ Ya existe un cliente con ese DNI.</div>
        <?php endif; ?>

        <?php if (isset($_GET['ok'])): ?>
            <div class="alert success">✅ Cliente registrado correctamente.</div>
        <?php endif; ?>

        <form action="guardar_cliente.php" method="POST" class="form-cliente">
            <label>Nombre completo:</label>
            <input type="text" name="nombre" required maxlength="100">

            <label>DNI:</label>
            <input type="number" name="dni" required>

            <label>Email:</label>
            <input type="email" name="email" maxlength="100">

            <label>Teléfono:</label>
            <input type="text" name="telefono" maxlength="20" pattern="\d{6,20}">

            <label>Dirección:</label>
            <textarea name="direccion" rows="2" maxlength="255"></textarea>

            <button class="btn btn-primary">Registrar cliente</button>
        </form>
    </section>


    <!-- Registrar pago -->
    <section class="caja">
        <h2>💳 Registrar nuevo pago</h2>

        <form action="guardar_pago.php" method="POST" class="form-pago">
            
            <!-- Cliente -->
            <label>Cliente:</label>
            <select name="cliente_id" required>
                <option value="">-- Seleccionar cliente --</option>
                <?php
                    $clientes = $conn->query("SELECT id, nombre FROM clientes ORDER BY nombre");
                    while ($c = $clientes->fetch_assoc()):
                ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                <?php endwhile; ?>
            </select>

            <!-- Monto -->
            <label>Monto:</label>
            <input type="number" name="monto" step="0.01" required>

            <!-- Forma de pago -->
            <label>Forma de pago:</label>
            <select name="forma_pago" onchange="toggleTarjeta()">
                <option>Efectivo</option>
                <option>Transferencia</option>
                <option>Tarjeta</option>
            </select>

            <!-- Campos de tarjeta -->
            <div id="tarjeta_campos" style="display:none;">
                <label>Nombre de la tarjeta:</label>
                <input type="text" name="tarjeta_nombre" maxlength="50">

                <label>Cuotas:</label>
                <select name="tarjeta_cuotas">
                    <option>1</option>
                    <option>2</option>
                    <option>3</option>
                </select>
            </div>

            <!-- Asunto + extra -->
            <label>Asunto:</label>
            <input type="text" name="asunto">

            <label>Info extra:</label>
            <textarea name="info_extra" rows="3"></textarea>

            <button class="btn btn-primary">Registrar pago</button>
        </form>
    </section>

</main>


<!-- Filtro de productos por estado -->
<section class="filtro">
    <form method="GET" action="">
        <label for="estado">Filtrar por estado:</label>
        <select name="estado" id="estado">
            <option value="">-- Todos --</option>
            <option value="diagnostico">Diagnóstico</option>
            <option value="reparación">Reparación</option>
            <option value="terminado">Terminado</option>
            <option value="entregado">Entregado</option>
        </select>

        <button type="submit" class="btn btn-primary">Filtrar</button>
    </form>
</section>


<!-- LISTADO DE PRODUCTOS -->
<section>
    <h2>📋 Listado de productos</h2>

    <table class="tabla">
        <thead>
            <tr>
                <th>Imagen</th>
                <th>Nombre</th>
                <th>Marca/Modelo</th>
                <th>Estado</th>
                <th>Precio</th>
                <th>Cliente</th>
                <th>Acciones</th>
            </tr>
        </thead>

        <tbody>
        <?php while ($p = $resultado->fetch_assoc()): ?>
            <tr>
                <td>
                    <?php if ($p['thumb']): ?>
                        <img src="uploads/images/<?= htmlspecialchars($p['thumb']) ?>" 
                             alt="<?= htmlspecialchars($p['nombre']) ?>" 
                             class="thumb">
                    <?php else: ?>
                        <div class="thumb placeholder">Sin foto</div>
                    <?php endif; ?>
                </td>

                <td><?= htmlspecialchars($p['nombre']) ?></td>
                <td><?= htmlspecialchars($p['marca_modelo']) ?></td>
                <td><?= htmlspecialchars($p['estado']) ?></td>
                <td>$<?= number_format($p['precio'], 2) ?></td>
                <td><?= htmlspecialchars($p['cliente_nombre']) ?></td>

                <td class="acciones">
                    <a href="ver_producto.php?id=<?= $p['id'] ?>">👁️ Ver</a>
                     <a href="editar_producto.php?id=<?= $p['id'] ?>">🗡️ Editar</a>
                     <a href="registrar_avance.php?id=<?= $p['id'] ?>">📄 Avance</a>
                     <a href="cerrar_producto.php?id=<?= $p['id'] ?>" 
                        class="btn btn-upload" 
                          onclick="return confirm('¿Seguro que quieres cerrar este producto?');">
                           ❌ Cerrar Producto
                    </a>

</td>

            </tr>  
        <?php endwhile; ?>
        </tbody>
    </table>
</section>


<!-- LISTADO DE PAGOS -->
<section>
    <h2>📋 Pagos registrados</h2>

    <table class="tabla">
        <thead>
            <tr>
                <th>ID</th>
                <th>Cliente</th>
                <th>Monto</th>
                <th>Forma</th>
                <th>Tarjeta</th>
                <th>Cuotas</th>
                <th>Asunto</th>
                <th>Info</th>
                <th>Fecha</th>
            </tr>
        </thead>

        <tbody>
        <?php
            $pagos = $conn->query("
                SELECT p.*, c.nombre AS cliente
                FROM pagos p
                JOIN clientes c ON p.cliente_id = c.id
                ORDER BY p.id DESC
            ");

            while ($p = $pagos->fetch_assoc()):
                $tarjeta = ($p['forma_pago'] === 'Tarjeta');
        ?>
            <tr>
                <td><?= $p['id'] ?></td>
                <td><?= htmlspecialchars($p['cliente']) ?></td>
                <td>$<?= number_format($p['monto'], 2) ?></td>
                <td><?= htmlspecialchars($p['forma_pago']) ?></td>
                <td><?= $tarjeta ? htmlspecialchars($p['tarjeta_nombre']) : '-' ?></td>
                <td><?= $tarjeta ? $p['tarjeta_cuotas'] : '-' ?></td>
                <td><?= htmlspecialchars($p['asunto'] ?? '-') ?></td>
                <td><?= nl2br(htmlspecialchars($p['info_extra'] ?? '-')) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($p['fecha'])) ?></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</section>


<!-- Script -->
<script>
function toggleTarjeta() {
    const tarjetaCampos = document.getElementById('tarjeta_campos');
    const forma = document.querySelector('[name="forma_pago"]').value;
    tarjetaCampos.style.display = (forma === 'Tarjeta') ? 'block' : 'none';
}
</script>

</body>
</html>
